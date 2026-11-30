<?php
[$sc, $sp] = Auth::canManageBranches() ? ['', []] : [' AND (branch_id IS NULL OR branch_id=?)', [Auth::branchId() ?? 0]];
if (is_post()) {
    $act = req('action');
    if ($act === 'clear_read') {
        DB::exec('DELETE FROM notifications WHERE is_read=1' . $sc, $sp);
        unset($_SESSION['_notif_cache'], $_SESSION['_notif_ts']);
        flash('success', 'All read notifications cleared.');
    } elseif ($act === 'run_auto_alerts') {
        $st = Membership::sync(true);
        unset($_SESSION['_notif_cache'], $_SESSION['_notif_ts']);
        flash('success', "Auto-Alert Engine executed: {$st['expired_alerts']} expired alerts, {$st['warning_5d_alerts']} 5-day warnings, {$st['emails_sent']} auto-emails dispatched.");
    } else {
        DB::exec('UPDATE notifications SET is_read=1 WHERE is_read=0' . $sc, $sp);
        unset($_SESSION['_notif_cache'], $_SESSION['_notif_ts']);
        flash('success', 'All notifications marked as read.');
    }
    redirect('notifications');
}
$type = req('type');
$w = ' WHERE 1=1' . $sc; $p = $sp;
if ($type !== '') { $w .= ' AND type=?'; $p[] = $type; }
$pg = paginate((int) DB::val('SELECT COUNT(*) FROM notifications' . $w, $p), 20);
$rows = DB::all('SELECT n.*, c.full_name AS customer_name, c.phone AS customer_phone, c.customer_code,
                 (SELECT m.end_date FROM memberships m WHERE m.customer_id=n.customer_id ORDER BY m.id DESC LIMIT 1) AS ms_end_date,
                 (SELECT pl.name FROM memberships m JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.customer_id=n.customer_id ORDER BY m.id DESC LIMIT 1) AS ms_plan_name
                 FROM notifications n LEFT JOIN customers c ON c.id=n.customer_id' . str_replace('branch_id', 'n.branch_id', $w) . ' ORDER BY n.id DESC LIMIT 20 OFFSET ' . $pg['offset'], $p);
render('notifications', ['pageTitle' => 'Real-Time Notification & Auto-Message Hub', 'rows' => $rows, 'pg' => $pg, 'type' => $type]);
