<?php
Auth::need('payments.view');
$tab = in_array(req('tab'), ['pending', 'reconcile'], true) ? req('tab') : 'all';
$br = (int) req('branch'); $q = req('q'); $df = req('date_from'); $dt = req('date_to'); $mt = (int) req('method');
$shiftDate = req('shift_date', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $shiftDate)) $shiftDate = date('Y-m-d');

if (is_post() && req('action') === 'close_shift') {
    if (!Auth::canManageBranches() && Auth::role() !== 'accountant') {
        http_response_code(403); render('errors/403'); exit;
    }
    try {
        $uid = (int) req('user_id');
        $bid = Auth::resolveBranch(req('branch_id'));
        $sDate = req('shift_date', date('Y-m-d'));
        $notes = trim(req('notes'));
        if (!$uid || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sDate)) throw new RuntimeException('Invalid cashier or date.');

        $msTot = (float) DB::val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE received_by=? AND branch_id=? AND DATE(payment_date)=?", [$uid, $bid, $sDate]);
        $msCnt = (int) DB::val("SELECT COUNT(*) FROM payments WHERE received_by=? AND branch_id=? AND DATE(payment_date)=?", [$uid, $bid, $sDate]);
        $posTot = (float) DB::val("SELECT COALESCE(SUM(total_amount),0) FROM pos_sales WHERE sold_by=? AND branch_id=? AND DATE(sold_at)=?", [$uid, $bid, $sDate]);
        $posCnt = (int) DB::val("SELECT COUNT(*) FROM pos_sales WHERE sold_by=? AND branch_id=? AND DATE(sold_at)=?", [$uid, $bid, $sDate]);

        $existing = DB::one("SELECT id, status FROM cashier_shifts WHERE branch_id=? AND user_id=? AND shift_date=?", [$bid, $uid, $sDate]);
        if ($existing && $existing['status'] === 'closed') {
            throw new RuntimeException('This cashier shift is already closed and locked.');
        }
        $data = [
            'branch_id'        => $bid,
            'user_id'          => $uid,
            'shift_date'       => $sDate,
            'membership_total' => $msTot,
            'pos_total'        => $posTot,
            'tx_count'         => $msCnt + $posCnt,
            'notes'            => $notes ?: null,
            'status'           => 'closed',
            'closed_by'        => Auth::id(),
            'closed_at'        => date('Y-m-d H:i:s'),
        ];
        if ($existing) {
            DB::update('cashier_shifts', $data, 'id=?', [$existing['id']]);
        } else {
            DB::insert('cashier_shifts', $data);
        }
        audit('cashier_shift_closed', 'cashier_shift', $uid, "Locked shift $sDate at branch #$bid: " . money($msTot + $posTot));
        flash('success', "Cashier shift locked for $sDate (" . money($msTot + $posTot) . " reconciled). No further edits allowed.");
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    redirect('payments', ['tab' => 'reconcile', 'shift_date' => $shiftDate, 'branch' => $br]);
}

$methods = DB::cacheGet('pay_methods_all', 120);
if (!is_array($methods)) {
    $methods = DB::all('SELECT id, name FROM payment_methods ORDER BY id');
    DB::cacheSet('pay_methods_all', $methods);
}

if ($tab === 'reconcile') {
    [$scB, $spB] = scope_branch('b.id', $br);
    // Aggregate every cashier's Membership + POS collections for $shiftDate
    $cashiers = DB::all("
        SELECT u.id AS user_id, u.full_name, u.username, r.label AS role_label,
               b.id AS branch_id, b.code AS branch_code, b.name AS branch_name,
               COALESCE(p.ms_amt, 0) AS ms_amt, COALESCE(p.ms_cnt, 0) AS ms_cnt,
               COALESCE(s.pos_amt, 0) AS pos_amt, COALESCE(s.pos_cnt, 0) AS pos_cnt,
               cs.status AS shift_status, cs.closed_at, cu.full_name AS closed_by_name, cs.notes
        FROM users u
        JOIN roles r ON r.id=u.role_id
        JOIN branches b ON b.id = COALESCE(u.branch_id, (SELECT id FROM branches ORDER BY id LIMIT 1))
        LEFT JOIN (
            SELECT received_by, branch_id, SUM(amount) AS ms_amt, COUNT(*) AS ms_cnt
            FROM payments WHERE DATE(payment_date)=? GROUP BY received_by, branch_id
        ) p ON p.received_by=u.id AND p.branch_id=b.id
        LEFT JOIN (
            SELECT sold_by, branch_id, SUM(total_amount) AS pos_amt, COUNT(*) AS pos_cnt
            FROM pos_sales WHERE DATE(sold_at)=? GROUP BY sold_by, branch_id
        ) s ON s.sold_by=u.id AND s.branch_id=b.id
        LEFT JOIN cashier_shifts cs ON cs.user_id=u.id AND cs.branch_id=b.id AND cs.shift_date=?
        LEFT JOIN users cu ON cu.id=cs.closed_by
        WHERE u.status='active' AND (COALESCE(p.ms_cnt,0) > 0 OR COALESCE(s.pos_cnt,0) > 0 OR cs.id IS NOT NULL OR r.name IN ('receptionist','branch_manager','accountant'))
        $scB
        ORDER BY (COALESCE(p.ms_amt,0)+COALESCE(s.pos_amt,0)) DESC, b.id, u.full_name
    ", array_merge([$shiftDate, $shiftDate, $shiftDate], $spB));

    $totDay = array_sum(array_map(fn($x) => (float) $x['ms_amt'] + (float) $x['pos_amt'], $cashiers));
    $totTx  = array_sum(array_map(fn($x) => (int) $x['ms_cnt'] + (int) $x['pos_cnt'], $cashiers));
    render('payments', [
        'pageTitle' => 'Cashier Audit & Shift Closing',
        'tab'       => $tab,
        'cashiers'  => $cashiers,
        'shiftDate' => $shiftDate,
        'sum'       => $totDay,
        'totTx'     => $totTx,
        'methods'   => $methods,
        'br'        => $br, 'q' => $q, 'df' => $df, 'dt' => $dt, 'mt' => $mt,
        'rows'      => [], 'pg' => null, 'outstanding' => 0,
    ]);
    return;
}
if ($tab === 'pending') {
    [$sc, $sp] = scope_branch('m.branch_id', $br);
    $w = " WHERE m.status='pending' $sc"; $p = $sp;
    if ($q !== '') {
        $w .= ' AND (c.full_name LIKE ? OR c.customer_code LIKE ? OR c.phone LIKE ?)';
        array_push($p, "%$q%", "%$q%", "%$q%");
    }
    $rows = DB::all("SELECT m.id, m.price, m.amount_paid, m.created_at, c.id AS cid, c.full_name, c.customer_code, c.phone, pl.name AS plan_name, b.name AS branch_name
        FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id JOIN branches b ON b.id=m.branch_id
        $w ORDER BY m.id DESC LIMIT 200", $p);
    $outstanding = array_sum(array_map(fn($r) => $r['price'] - $r['amount_paid'], $rows));
    render('payments', ['pageTitle' => 'Payments', 'tab' => $tab, 'rows' => $rows, 'outstanding' => $outstanding, 'methods' => $methods, 'br' => $br, 'q' => $q, 'df' => $df, 'dt' => $dt, 'mt' => $mt, 'pg' => null, 'sum' => 0]);
    return;
}
[$sc, $sp] = scope_branch('p.branch_id', $br);
$w = " WHERE 1=1 $sc"; $p = $sp;
if ($q !== '') { $w .= ' AND (p.receipt_no LIKE ? OR p.reference LIKE ? OR c.full_name LIKE ? OR c.customer_code LIKE ? OR c.phone LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%"); }
if ($df !== '') { $w .= ' AND DATE(p.payment_date)>=?'; $p[] = $df; }
if ($dt !== '') { $w .= ' AND DATE(p.payment_date)<=?'; $p[] = $dt; }
if ($mt) { $w .= ' AND p.method_id=?'; $p[] = $mt; }
$from = ' FROM payments p JOIN customers c ON c.id=p.customer_id JOIN branches b ON b.id=p.branch_id JOIN payment_methods pm ON pm.id=p.method_id JOIN memberships m ON m.id=p.membership_id JOIN membership_plans pl ON pl.id=m.plan_id';
$agg = DB::one('SELECT COALESCE(SUM(p.amount),0) AS s, COUNT(*) AS c' . $from . $w, $p) ?: [];
$sum = (float) ($agg['s'] ?? 0);
$pg = paginate((int) ($agg['c'] ?? 0), 15);
$rows = DB::all('SELECT p.*, c.full_name, c.customer_code, b.name AS branch_name, pm.name AS method, pl.name AS plan_name' . $from . $w . ' ORDER BY p.id DESC LIMIT 15 OFFSET ' . $pg['offset'], $p);
render('payments', ['pageTitle' => 'Payments', 'tab' => $tab, 'rows' => $rows, 'pg' => $pg, 'sum' => $sum, 'methods' => $methods, 'br' => $br, 'q' => $q, 'df' => $df, 'dt' => $dt, 'mt' => $mt, 'outstanding' => 0]);
