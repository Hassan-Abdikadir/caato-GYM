<?php
Auth::need('dashboard.view');
$B = Auth::isSuper() ? (int) req('branch') : (int) (Auth::branchId() ?: -1);
$cw = $B ? " AND c.registered_branch_id=$B" : '';
$pw = $B ? " AND p.branch_id=$B" : '';
$aw = $B ? " AND a.branch_id=$B" : '';
$xw = $B ? " AND x.branch_id=$B" : '';
$sw = $B ? " AND s.branch_id=$B" : '';
$days = (int) setting('expiry_warning_days', '7');
$showMoney = Auth::can('payments.view');

// Consolidated single-trip KPI summary queries for low-latency Cloud DB performance
$payStats = DB::one("SELECT
    COALESCE(SUM(p.amount),0) AS rev_total,
    COALESCE(SUM(CASE WHEN p.payment_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01') THEN p.amount ELSE 0 END),0) AS rev_month,
    COALESCE(SUM(CASE WHEN DATE(p.payment_date)=CURDATE() THEN p.amount ELSE 0 END),0) AS rev_today
    FROM payments p WHERE 1=1$pw") ?: [];
$msRevTotal = (float) ($payStats['rev_total'] ?? 0);
$msRevMonth = (float) ($payStats['rev_month'] ?? 0);
$msRevToday = (float) ($payStats['rev_today'] ?? 0);

$posStats = DB::one("SELECT
    COALESCE(SUM(s.total_amount),0) AS rev_total,
    COALESCE(SUM(CASE WHEN s.sold_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01') THEN s.total_amount ELSE 0 END),0) AS rev_month,
    COALESCE(SUM(CASE WHEN DATE(s.sold_at)=CURDATE() THEN s.total_amount ELSE 0 END),0) AS rev_today
    FROM pos_sales s WHERE 1=1$sw") ?: [];
$posRevTotal = (float) ($posStats['rev_total'] ?? 0);
$posRevMonth = (float) ($posStats['rev_month'] ?? 0);
$posRevToday = (float) ($posStats['rev_today'] ?? 0);

$expStats = DB::one("SELECT
    COALESCE(SUM(x.amount),0) AS exp_total,
    COALESCE(SUM(CASE WHEN x.expense_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01') THEN x.amount ELSE 0 END),0) AS exp_month
    FROM expenses x WHERE 1=1$xw") ?: [];
$expMonth = (float) ($expStats['exp_month'] ?? 0);
$expTotal = (float) ($expStats['exp_total'] ?? 0);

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

// Consolidated Customer & Membership & Attendance Counts
$custStats = DB::one("SELECT
    COUNT(*) AS total,
    COALESCE(SUM(c.gender='male'),0) AS male,
    COALESCE(SUM(c.gender='female'),0) AS female,
    COALESCE(SUM(c.fingerprint_id IS NOT NULL AND c.fingerprint_id<>''),0) AS biometric,
    COALESCE(SUM(c.assigned_trainer_id IS NOT NULL),0) AS assigned_trainees
    FROM customers c WHERE 1=1$cw") ?: [];
$maleCount = (int) ($custStats['male'] ?? 0);
$femaleCount = (int) ($custStats['female'] ?? 0);
$biometricCount = (int) ($custStats['biometric'] ?? 0);
$assignedTrainees = (int) ($custStats['assigned_trainees'] ?? 0);

$msStats = DB::one("SELECT
    COUNT(DISTINCT CASE WHEN m.status='active' AND m.end_date>=CURDATE() THEN m.customer_id END) AS active_cnt,
    COALESCE(SUM(m.status='pending'),0) AS pending_n,
    COALESCE(SUM(CASE WHEN m.status='pending' THEN m.price-m.amount_paid ELSE 0 END),0) AS pending_amt,
    COALESCE(SUM(m.status='active' AND m.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL $days DAY),0) AS expiring_cnt
    FROM memberships m JOIN customers c ON c.id=m.customer_id WHERE 1=1$cw") ?: [];

$attStats = DB::one("SELECT
    COALESCE(SUM(a.attendance_date=CURDATE()),0) AS today_cnt,
    COALESCE(SUM(a.attendance_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')),0) AS month_cnt
    FROM attendance a WHERE 1=1$aw") ?: [];

$orgStats = DB::one("SELECT
    (SELECT COUNT(*) FROM branches WHERE status='active'" . ($B ? " AND id=$B" : '') . ") AS branches_cnt,
    (SELECT COUNT(*) FROM employees WHERE status='active'" . ($B ? " AND branch_id=$B" : '') . ") AS employees_cnt,
    (SELECT COUNT(*) FROM trainers WHERE status='active'" . ($B ? " AND branch_id=$B" : '') . ") AS trainers_cnt,
    (SELECT COUNT(*) FROM body_metrics bm JOIN customers c ON c.id=bm.customer_id WHERE 1=1$cw) AS bmi_cnt,
    (SELECT COUNT(*) FROM customers c WHERE c.status='active'$cw AND EXISTS(SELECT 1 FROM memberships x WHERE x.customer_id=c.id AND x.status='expired') AND NOT EXISTS(SELECT 1 FROM memberships y WHERE y.customer_id=c.id AND y.status='active' AND y.end_date>=CURDATE())) AS expired_cnt") ?: [];
$bmiChecksCount = (int) ($orgStats['bmi_cnt'] ?? 0);

$S = [
 'customers' => (int) ($custStats['total'] ?? 0),
 'male' => $maleCount,
 'female' => $femaleCount,
 'biometric' => $biometricCount,
 'assigned_trainees' => $assignedTrainees,
 'bmi_checks' => $bmiChecksCount,
 'active' => (int) ($msStats['active_cnt'] ?? 0),
 'expired' => (int) ($orgStats['expired_cnt'] ?? 0),
 'today' => (int) ($attStats['today_cnt'] ?? 0),
 'month_visits' => (int) ($attStats['month_cnt'] ?? 0),
 'revenue' => $msRevTotal + $posRevTotal,
 'month' => $msRevMonth + $posRevMonth,
 'today_rev' => $msRevToday + $posRevToday,
 'pos_month' => $posRevMonth,
 'expenses_month' => $expMonth,
 'net_month' => ($msRevMonth + $posRevMonth) - $expMonth,
 'branches' => (int) ($orgStats['branches_cnt'] ?? 0),
 'employees' => (int) ($orgStats['employees_cnt'] ?? 0),
 'trainers' => (int) ($orgStats['trainers_cnt'] ?? 0),
 'classes' => $classesCount,
 'eq_alert' => $eqAlert,
 'pending_n' => (int) ($msStats['pending_n'] ?? 0),
 'pending_amt' => (float) ($msStats['pending_amt'] ?? 0),
 'expiring' => (int) ($msStats['expiring_cnt'] ?? 0),
];

$fill = function (array $keys, array $rows, string $k, string $v) {
    $m = array_fill_keys($keys, 0);
    foreach ($rows as $r) if (isset($m[$r[$k]])) $m[$r[$k]] = (float) $r[$v];
    return array_values($m);
};
$months = []; for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime("first day of -$i month"));
$from = $months[0] . '-01';
$revRows = DB::all("SELECT DATE_FORMAT(p.payment_date,'%Y-%m') ym, SUM(p.amount) t FROM payments p WHERE p.payment_date>=?$pw GROUP BY ym", [$from]);
$posMonthRows = [];
try {
    $posMonthRows = DB::all("SELECT DATE_FORMAT(s.sold_at,'%Y-%m') ym, SUM(s.total_amount) t FROM pos_sales s WHERE s.sold_at>=?$sw GROUP BY ym", [$from]);
} catch (Throwable $e) {}
$expRows = DB::all("SELECT DATE_FORMAT(x.expense_date,'%Y-%m') ym, SUM(x.amount) t FROM expenses x WHERE x.expense_date>=?$xw GROUP BY ym", [$from]);
$regRows = DB::all("SELECT DATE_FORMAT(c.registration_date,'%Y-%m') ym, COUNT(*) t FROM customers c WHERE c.registration_date>=?$cw GROUP BY ym", [$from]);
$dayKeys = []; for ($i = 13; $i >= 0; $i--) $dayKeys[] = date('Y-m-d', strtotime("-$i day"));
$attRows = DB::all("SELECT a.attendance_date d, COUNT(*) t FROM attendance a WHERE a.attendance_date>=?$aw GROUP BY d", [$dayKeys[0]]);
$planRows = DB::all("SELECT pl.name, COUNT(m.id) n FROM membership_plans pl LEFT JOIN memberships m ON m.plan_id=pl.id AND m.status<>'cancelled'" . ($B ? " AND m.branch_id=$B" : '') . ' GROUP BY pl.id ORDER BY pl.id');
$branchStats = Report::branchStats();

$msRevArr = $fill($months, $revRows, 'ym', 't');
$posRevArr = $fill($months, $posMonthRows, 'ym', 't');
$combinedRevArr = [];
foreach ($msRevArr as $idx => $val) {
    $combinedRevArr[] = round($val + ($posRevArr[$idx] ?? 0), 2);
}

$charts = [
 'months' => array_map(fn($m) => date('M y', strtotime($m . '-01')), $months),
 'revenue' => $combinedRevArr,
 'pos_revenue' => $posRevArr,
 'expenses' => $fill($months, $expRows, 'ym', 't'),
 'registrations' => $fill($months, $regRows, 'ym', 't'),
 'days' => array_map(fn($d) => date('d M', strtotime($d)), $dayKeys),
 'attendance' => $fill($dayKeys, $attRows, 'd', 't'),
 'plans' => ['labels' => array_column($planRows, 'name'), 'data' => array_map('intval', array_column($planRows, 'n'))],
 'branches' => ['labels' => array_map(fn($b) => $b['code'], $branchStats),
                'revenue' => array_map(fn($b) => (float) $b['revenue_month'], $branchStats),
                'total' => array_map(fn($b) => (float) $b['revenue_total'], $branchStats),
                'visits' => array_map(fn($b) => (int) $b['attendance_month'], $branchStats),
                'customers' => array_map(fn($b) => (int) $b['customers'], $branchStats)],
];
$expiring = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.profile_picture, m.end_date, pl.name AS plan FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.status='active' AND m.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL $days DAY$cw ORDER BY m.end_date LIMIT 8");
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
try {
    $goalSplit = DB::all("SELECT COALESCE(NULLIF(c.fitness_goal,''),'General Fitness') AS goal, COUNT(*) AS cnt
                          FROM customers c WHERE 1=1$cw GROUP BY goal ORDER BY cnt DESC LIMIT 4");
    $recentMetrics = DB::all("SELECT bm.*, c.id AS cid, c.full_name, c.customer_code, c.profile_picture, c.fitness_goal
                              FROM body_metrics bm JOIN customers c ON c.id=bm.customer_id
                              WHERE 1=1$cw ORDER BY bm.recorded_date DESC, bm.id DESC LIMIT 6");
    $trainerAthletes = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.profile_picture, c.fitness_goal,
                                       t.full_name AS trainer_name,
                                       (SELECT weight_kg FROM body_metrics bm WHERE bm.customer_id=c.id ORDER BY bm.id DESC LIMIT 1) AS last_weight,
                                       (SELECT bmi FROM body_metrics bm WHERE bm.customer_id=c.id ORDER BY bm.id DESC LIMIT 1) AS last_bmi
                                FROM customers c LEFT JOIN trainers t ON t.id=c.assigned_trainer_id
                                WHERE 1=1$cw ORDER BY c.assigned_trainer_id IS NULL, c.id DESC LIMIT 8");
    if (in_array(Auth::role(), ['receptionist', 'accountant'], true)) {
        $deskPending = DB::all("SELECT m.id, m.price, m.amount_paid, c.id AS cid, c.full_name, c.customer_code, c.phone, c.profile_picture, pl.name AS plan_name
                                FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id
                                WHERE m.status='pending'$cw ORDER BY m.id DESC LIMIT 6");
    }
    if (Auth::role() === 'receptionist') {
        $deskRecentMembers = DB::all("SELECT c.id, c.full_name, c.customer_code, c.phone, c.profile_picture, c.fingerprint_id, c.registration_date,
                                             (SELECT status FROM memberships m WHERE m.customer_id=c.id ORDER BY m.id DESC LIMIT 1) AS ms_status,
                                             (SELECT pl.name FROM memberships m JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.customer_id=c.id ORDER BY m.id DESC LIMIT 1) AS plan_name
                                      FROM customers c WHERE 1=1$cw ORDER BY c.id DESC LIMIT 6");
    }
    if (Auth::role() === 'accountant') {
        $accRecentPayments = DB::all("SELECT p.id, p.receipt_no, p.amount, p.reference, p.payment_date, c.id AS cid, c.full_name, c.customer_code, pm.name AS method_name
                                      FROM payments p JOIN customers c ON c.id=p.customer_id JOIN payment_methods pm ON pm.id=p.method_id
                                      WHERE 1=1$pw ORDER BY p.id DESC LIMIT 6");
        $accRecentExpenses = DB::all("SELECT x.*, u.full_name AS by_name
                                      FROM expenses x LEFT JOIN users u ON u.id=x.created_by
                                      WHERE 1=1$xw ORDER BY x.expense_date DESC, x.id DESC LIMIT 6");
    }
} catch (Throwable $e) {}

render('dashboard', [
    'pageTitle' => 'Operations Console',
    'S' => $S,
    'charts' => $charts,
    'expiring' => $expiring,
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
]);
