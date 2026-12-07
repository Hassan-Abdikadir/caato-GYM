<?php
Auth::need('dashboard.view');
$B = Auth::canManageBranches() ? (int) req('branch') : (int) (Auth::branchId() ?: -1);
$days = (int) setting('expiry_warning_days', '5');
$showMoney = Auth::can('payments.view');
$curRole = Auth::role();

$fullDashKey = 'dash_v5_' . $curRole . '_' . $B . '_' . ($showMoney ? '1' : '0');
if (empty($_GET['refresh'])) {
    $cachedPayload = DB::cacheGet($fullDashKey, 45);
    if (is_array($cachedPayload)) {
        render('dashboard', $cachedPayload);
        return;
    }
}

$cw = $B ? " AND c.registered_branch_id=$B" : '';
$pw = $B ? " AND p.branch_id=$B" : '';
$aw = $B ? " AND a.branch_id=$B" : '';
$xw = $B ? " AND x.branch_id=$B" : '';
$sw = $B ? " AND s.branch_id=$B" : '';

// Mega single-roundtrip KPI query combining Payments, POS, Expenses, Customers, Memberships, Attendance & Organization counts
$kpiRow = DB::one("SELECT
    (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE 1=1$pw) AS ms_rev_total,
    (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.payment_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$pw) AS ms_rev_month,
    (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE DATE(p.payment_date)=CURDATE()$pw) AS ms_rev_today,
    (SELECT COALESCE(SUM(s.total_amount),0) FROM pos_sales s WHERE 1=1$sw) AS pos_rev_total,
    (SELECT COALESCE(SUM(s.total_amount),0) FROM pos_sales s WHERE s.sold_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$sw) AS pos_rev_month,
    (SELECT COALESCE(SUM(s.total_amount),0) FROM pos_sales s WHERE DATE(s.sold_at)=CURDATE()$sw) AS pos_rev_today,
    (SELECT COALESCE(SUM(x.amount),0) FROM expenses x WHERE 1=1$xw) AS exp_total,
    (SELECT COALESCE(SUM(x.amount),0) FROM expenses x WHERE x.expense_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$xw) AS exp_month,
    (SELECT COUNT(*) FROM customers c WHERE 1=1$cw) AS cust_total,
    (SELECT COUNT(*) FROM customers c WHERE c.gender='male'$cw) AS cust_male,
    (SELECT COUNT(*) FROM customers c WHERE c.gender='female'$cw) AS cust_female,
    (SELECT COUNT(*) FROM customers c WHERE c.fingerprint_id IS NOT NULL AND c.fingerprint_id<>''$cw) AS cust_bio,
    (SELECT COUNT(*) FROM customers c WHERE c.assigned_trainer_id IS NOT NULL$cw) AS cust_trainees,
    (SELECT COUNT(DISTINCT m.customer_id) FROM memberships m JOIN customers c ON c.id=m.customer_id WHERE m.status='active' AND m.end_date>=CURDATE()$cw) AS ms_active,
    (SELECT COUNT(*) FROM memberships m JOIN customers c ON c.id=m.customer_id WHERE m.status='pending'$cw) AS ms_pending_n,
    (SELECT COALESCE(SUM(m.price-m.amount_paid),0) FROM memberships m JOIN customers c ON c.id=m.customer_id WHERE m.status='pending'$cw) AS ms_pending_amt,
    (SELECT COUNT(*) FROM memberships m JOIN customers c ON c.id=m.customer_id WHERE m.status='active' AND m.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL $days DAY$cw) AS ms_expiring,
    (SELECT COUNT(*) FROM attendance a WHERE a.attendance_date=CURDATE()$aw) AS att_today,
    (SELECT COUNT(*) FROM attendance a WHERE a.attendance_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$aw) AS att_month,
    (SELECT COUNT(*) FROM branches WHERE status='active'" . ($B ? " AND id=$B" : '') . ") AS branches_cnt,
    (SELECT COUNT(*) FROM employees WHERE status='active'" . ($B ? " AND branch_id=$B" : '') . ") AS employees_cnt,
    (SELECT COUNT(*) FROM trainers WHERE status='active'" . ($B ? " AND branch_id=$B" : '') . ") AS trainers_cnt,
    (SELECT COUNT(*) FROM body_metrics bm JOIN customers c ON c.id=bm.customer_id WHERE 1=1$cw) AS bmi_cnt,
    (SELECT COUNT(*) FROM customers c WHERE c.status='active'$cw AND EXISTS(SELECT 1 FROM memberships x WHERE x.customer_id=c.id AND x.status='expired') AND NOT EXISTS(SELECT 1 FROM memberships y WHERE y.customer_id=c.id AND y.status='active' AND y.end_date>=CURDATE())) AS expired_cnt
") ?: [];

$msRevTotal = (float) ($kpiRow['ms_rev_total'] ?? 0);
$msRevMonth = (float) ($kpiRow['ms_rev_month'] ?? 0);
$msRevToday = (float) ($kpiRow['ms_rev_today'] ?? 0);
$posRevTotal = (float) ($kpiRow['pos_rev_total'] ?? 0);
$posRevMonth = (float) ($kpiRow['pos_rev_month'] ?? 0);
$posRevToday = (float) ($kpiRow['pos_rev_today'] ?? 0);
$expMonth = (float) ($kpiRow['exp_month'] ?? 0);
$expTotal = (float) ($kpiRow['exp_total'] ?? 0);

$eqAlertList = DB::all("SELECT e.*, b.code AS branch_code FROM equipment e JOIN branches b ON b.id=e.branch_id WHERE e.condition_status<>'operational'" . ($B ? " AND e.branch_id=$B" : '') . " ORDER BY e.condition_status DESC LIMIT 5");
$eqAlert = count($eqAlertList);
$lowStockList = DB::all("SELECT * FROM pos_products WHERE status='active' AND stock_qty <= 15 ORDER BY stock_qty ASC LIMIT 5");
$activeClasses = DB::all("SELECT c.*, b.code AS branch_code, t.full_name AS trainer_name FROM gym_classes c JOIN branches b ON b.id=c.branch_id LEFT JOIN trainers t ON t.id=c.trainer_id WHERE c.status='active'" . ($B ? " AND c.branch_id=$B" : '') . " ORDER BY c.start_time LIMIT 6");
$classesCount = count($activeClasses);

// Payment Channel Split (EVC Plus / Salaam Bank / E-Dahab) for This Month
$channelSplit = [];
if ($showMoney) {
    $channelSplit = DB::all("SELECT pm.id, pm.name,
        (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.method_id=pm.id AND p.payment_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$pw) +
        (SELECT COALESCE(SUM(s.total_amount),0) FROM pos_sales s WHERE s.method_id=pm.id AND s.sold_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$sw) AS month_amount,
        (SELECT COUNT(*) FROM payments p WHERE p.method_id=pm.id AND p.payment_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$pw) +
        (SELECT COUNT(*) FROM pos_sales s WHERE s.method_id=pm.id AND s.sold_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')$sw) AS month_txns
        FROM payment_methods pm WHERE pm.status='active' ORDER BY month_amount DESC, pm.id");
}

$S = [
 'customers' => (int) ($kpiRow['cust_total'] ?? 0),
 'male' => (int) ($kpiRow['cust_male'] ?? 0),
 'female' => (int) ($kpiRow['cust_female'] ?? 0),
 'biometric' => (int) ($kpiRow['cust_bio'] ?? 0),
 'assigned_trainees' => (int) ($kpiRow['cust_trainees'] ?? 0),
 'bmi_checks' => (int) ($kpiRow['bmi_cnt'] ?? 0),
 'active' => (int) ($kpiRow['ms_active'] ?? 0),
 'expired' => (int) ($kpiRow['expired_cnt'] ?? 0),
 'today' => (int) ($kpiRow['att_today'] ?? 0),
 'month_visits' => (int) ($kpiRow['att_month'] ?? 0),
 'revenue' => $msRevTotal + $posRevTotal,
 'month' => $msRevMonth + $posRevMonth,
 'today_rev' => $msRevToday + $posRevToday,
 'pos_month' => $posRevMonth,
 'expenses_month' => $expMonth,
 'net_month' => ($msRevMonth + $posRevMonth) - $expMonth,
 'branches' => (int) ($kpiRow['branches_cnt'] ?? 0),
 'employees' => (int) ($kpiRow['employees_cnt'] ?? 0),
 'trainers' => (int) ($kpiRow['trainers_cnt'] ?? 0),
 'classes' => $classesCount,
 'eq_alert' => $eqAlert,
 'pending_n' => (int) ($kpiRow['ms_pending_n'] ?? 0),
 'pending_amt' => (float) ($kpiRow['ms_pending_amt'] ?? 0),
 'expiring' => (int) ($kpiRow['ms_expiring'] ?? 0),
];

$fill = function (array $keys, array $rows, string $k, string $v) {
    $m = array_fill_keys($keys, 0);
    foreach ($rows as $r) if (isset($m[$r[$k]])) $m[$r[$k]] = (float) $r[$v];
    return array_values($m);
};
$months = []; for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime("first day of -$i month"));
$from = $months[0] . '-01';
$dayKeys = []; for ($i = 13; $i >= 0; $i--) $dayKeys[] = date('Y-m-d', strtotime("-$i day"));

$dashCacheKey = '_dash_charts_' . $B;
if (!empty($_SESSION[$dashCacheKey]) && (time() - (int) ($_SESSION[$dashCacheKey . '_ts'] ?? 0)) < 60 && empty($_GET['refresh'])) {
    [$charts, $branchStats] = $_SESSION[$dashCacheKey];
} else {
    // Consolidate all 5 time-series chart queries into ONE single UNION ALL round-trip
    $seriesRows = DB::all(
        "SELECT 'rev' AS kind, DATE_FORMAT(p.payment_date,'%Y-%m') AS k, SUM(p.amount) AS t FROM payments p WHERE p.payment_date>=?$pw GROUP BY k
         UNION ALL
         SELECT 'pos' AS kind, DATE_FORMAT(s.sold_at,'%Y-%m') AS k, SUM(s.total_amount) AS t FROM pos_sales s WHERE s.sold_at>=?$sw GROUP BY k
         UNION ALL
         SELECT 'exp' AS kind, DATE_FORMAT(x.expense_date,'%Y-%m') AS k, SUM(x.amount) AS t FROM expenses x WHERE x.expense_date>=?$xw GROUP BY k
         UNION ALL
         SELECT 'reg' AS kind, DATE_FORMAT(c.registration_date,'%Y-%m') AS k, COUNT(*) AS t FROM customers c WHERE c.registration_date>=?$cw GROUP BY k
         UNION ALL
         SELECT 'att' AS kind, CAST(a.attendance_date AS CHAR) AS k, COUNT(*) AS t FROM attendance a WHERE a.attendance_date>=?$aw GROUP BY k",
        [$from, $from, $from, $from, $dayKeys[0]]
    );
    $revRows = []; $posMonthRows = []; $expRows = []; $regRows = []; $attRows = [];
    foreach ($seriesRows as $sr) {
        if ($sr['kind'] === 'rev') $revRows[] = $sr;
        elseif ($sr['kind'] === 'pos') $posMonthRows[] = $sr;
        elseif ($sr['kind'] === 'exp') $expRows[] = $sr;
        elseif ($sr['kind'] === 'reg') $regRows[] = $sr;
        elseif ($sr['kind'] === 'att') $attRows[] = $sr;
    }

    $planRows = DB::all("SELECT pl.name, COUNT(m.id) n FROM membership_plans pl LEFT JOIN memberships m ON m.plan_id=pl.id AND m.status<>'cancelled'" . ($B ? " AND m.branch_id=$B" : '') . ' GROUP BY pl.id ORDER BY pl.id');
    $branchStats = Report::branchStats();

    $msRevArr = $fill($months, $revRows, 'k', 't');
    $posRevArr = $fill($months, $posMonthRows, 'k', 't');
    $combinedRevArr = [];
    foreach ($msRevArr as $idx => $val) {
        $combinedRevArr[] = round($val + ($posRevArr[$idx] ?? 0), 2);
    }

    $charts = [
     'months' => array_map(fn($m) => date('M y', strtotime($m . '-01')), $months),
     'revenue' => $combinedRevArr,
     'pos_revenue' => $posRevArr,
     'expenses' => $fill($months, $expRows, 'k', 't'),
     'registrations' => $fill($months, $regRows, 'k', 't'),
     'days' => array_map(fn($d) => date('d M', strtotime($d)), $dayKeys),
     'attendance' => $fill($dayKeys, $attRows, 'k', 't'),
     'plans' => ['labels' => array_column($planRows, 'name'), 'data' => array_map('intval', array_column($planRows, 'n'))],
     'branches' => ['labels' => array_map(fn($b) => $b['code'], $branchStats),
                    'revenue' => array_map(fn($b) => (float) $b['revenue_month'], $branchStats),
                    'total' => array_map(fn($b) => (float) $b['revenue_total'], $branchStats),
                    'visits' => array_map(fn($b) => (int) $b['attendance_month'], $branchStats),
                    'customers' => array_map(fn($b) => (int) $b['customers'], $branchStats)],
    ];
    $_SESSION[$dashCacheKey] = [$charts, $branchStats];
    $_SESSION[$dashCacheKey . '_ts'] = time();
}
$expiring = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.email, c.profile_picture, m.end_date, pl.name AS plan FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.status='active' AND m.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL $days DAY$cw ORDER BY m.end_date LIMIT 10");
$expiredMembers = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.email, c.profile_picture, m.end_date, pl.name AS plan FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.status='expired' AND c.status='active'$cw AND NOT EXISTS(SELECT 1 FROM memberships y WHERE y.customer_id=c.id AND y.status='active' AND y.end_date>=CURDATE()) ORDER BY m.end_date DESC LIMIT 10");
$recent = DB::all("SELECT a.check_in_at, a.checkin_method, c.id, c.full_name, c.customer_code, c.profile_picture, b.name AS branch, rb.name AS reg_branch FROM attendance a JOIN customers c ON c.id=a.customer_id JOIN branches b ON b.id=a.branch_id JOIN branches rb ON rb.id=c.registered_branch_id WHERE 1=1$aw ORDER BY a.id DESC LIMIT 8");

// Branch Manager Dedicated Telemetry: Assigned Branch Info, Branch Workforce & Latest Branch Revenue Ledger
$myBranch = $B > 0 ? DB::one('SELECT * FROM branches WHERE id=?', [$B]) : null;
$branchTeam = [];
$branchTxns = [];
if ($B > 0 && in_array(Auth::role(), ['branch_manager', 'super_admin'], true)) {
    $branchTeam = DB::all("SELECT e.id, e.full_name, e.phone, e.position, e.status, r.label AS role_label, u.username
                           FROM employees e JOIN roles r ON r.id=e.role_id LEFT JOIN users u ON u.id=e.user_id
                           WHERE e.branch_id=? ORDER BY e.status, e.full_name LIMIT 8", [$B]);
    $branchTxns = DB::all("SELECT p.id, p.receipt_no AS ref_no, 'Membership' AS kind, c.full_name AS title, pm.name AS channel, p.amount, p.payment_date AS dt
                           FROM payments p JOIN customers c ON c.id=p.customer_id JOIN payment_methods pm ON pm.id=p.method_id
                           WHERE p.branch_id=? ORDER BY p.id DESC LIMIT 6", [$B]);
}

// Trainer & Receptionist Dedicated Telemetry: Fitness Goals Split, Active Trainees, Recent Body/BMI Checks & Front-Desk Queue
$goalSplit = [];
$recentMetrics = [];
$trainerAthletes = [];
$deskPending = [];
$deskRecentMembers = [];
$accRecentPayments = [];
$accRecentExpenses = [];
$curRole = Auth::role();
try {
    if (in_array($curRole, ['trainer', 'super_admin', 'branch_manager'], true)) {
        $goalSplit = DB::all("SELECT COALESCE(NULLIF(c.fitness_goal,''),'General Fitness') AS goal, COUNT(*) AS cnt
                              FROM customers c WHERE 1=1$cw GROUP BY goal ORDER BY cnt DESC LIMIT 4");
        $recentMetrics = DB::all("SELECT bm.*, c.id AS cid, c.full_name, c.customer_code, c.profile_picture, c.fitness_goal
                                  FROM body_metrics bm JOIN customers c ON c.id=bm.customer_id
                                  WHERE 1=1$cw ORDER BY bm.recorded_date DESC, bm.id DESC LIMIT 6");
    }
    if ($curRole === 'trainer') {
        $trainerAthletes = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.profile_picture, c.fitness_goal,
                                           t.full_name AS trainer_name,
                                           (SELECT weight_kg FROM body_metrics bm WHERE bm.customer_id=c.id ORDER BY bm.id DESC LIMIT 1) AS last_weight,
                                           (SELECT bmi FROM body_metrics bm WHERE bm.customer_id=c.id ORDER BY bm.id DESC LIMIT 1) AS last_bmi
                                    FROM customers c LEFT JOIN trainers t ON t.id=c.assigned_trainer_id
                                    WHERE 1=1$cw ORDER BY c.assigned_trainer_id IS NULL, c.id DESC LIMIT 8");
    }
    if (in_array($curRole, ['receptionist', 'accountant'], true)) {
        $deskPending = DB::all("SELECT m.id, m.price, m.amount_paid, c.id AS cid, c.full_name, c.customer_code, c.phone, c.profile_picture, pl.name AS plan_name
                                FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id
                                WHERE m.status='pending'$cw ORDER BY m.id DESC LIMIT 6");
    }
    if ($curRole === 'receptionist') {
        $deskRecentMembers = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.profile_picture, c.fingerprint_id, c.registration_date,
                                             (SELECT status FROM memberships m WHERE m.customer_id=c.id ORDER BY m.id DESC LIMIT 1) AS ms_status,
                                             (SELECT pl.name FROM memberships m JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.customer_id=c.id ORDER BY m.id DESC LIMIT 1) AS plan_name
                                      FROM customers c WHERE 1=1$cw ORDER BY c.id DESC LIMIT 6");
    }
    if ($curRole === 'accountant') {
        $accRecentPayments = DB::all("SELECT p.id, p.receipt_no, p.amount, p.reference, p.payment_date, c.id AS cid, c.full_name, c.customer_code, pm.name AS method_name
                                      FROM payments p JOIN customers c ON c.id=p.customer_id JOIN payment_methods pm ON pm.id=p.method_id
                                      WHERE 1=1$pw ORDER BY p.id DESC LIMIT 6");
        $accRecentExpenses = DB::all("SELECT x.*, u.full_name AS by_name
                                      FROM expenses x LEFT JOIN users u ON u.id=x.created_by
                                      WHERE 1=1$xw ORDER BY x.expense_date DESC, x.id DESC LIMIT 6");
    }
} catch (Throwable $e) {}

$dashPayload = [
    'pageTitle' => 'Operations Console',
    'S' => $S,
    'charts' => $charts,
    'expiring' => $expiring,
    'expiredMembers' => $expiredMembers,
    'recent' => $recent,
    'branchStats' => $branchStats,
    'channelSplit' => $channelSplit,
    'activeClasses' => $activeClasses,
    'eqAlertList' => $eqAlertList,
    'lowStockList' => $lowStockList,
    'myBranch' => $myBranch,
    'branchTeam' => $branchTeam,
    'branchTxns' => $branchTxns,
    'goalSplit' => $goalSplit,
    'recentMetrics' => $recentMetrics,
    'trainerAthletes' => $trainerAthletes,
    'deskPending' => $deskPending,
    'deskRecentMembers' => $deskRecentMembers,
    'accRecentPayments' => $accRecentPayments,
    'accRecentExpenses' => $accRecentExpenses,
    'B' => $B,
    'showMoney' => $showMoney,
    'days' => $days
];
DB::cacheSet($fullDashKey, $dashPayload);
render('dashboard', $dashPayload);
