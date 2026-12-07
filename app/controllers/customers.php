<?php
Auth::need('customers.view');
$q = req('q'); $br = (int) req('branch'); $st = req('status');
if (!Auth::canManageBranches()) $br = (int) (Auth::branchId() ?: -1);
if (!in_array($st, ['none', 'pending', 'active', 'expired', 'suspended', 'cancelled'], true)) $st = '';

$isDefaultView = ($q === '' && $st === '' && (int) ($_GET['p'] ?? 1) <= 1);
$custCacheKey = 'cust_list_' . $br;
$cachedCust = $isDefaultView ? DB::cacheGet($custCacheKey, 35) : null;

if (is_array($cachedCust)) {
    [$rows, $pg, $counts] = $cachedCust;
} else {
    [$rows, $total] = Customer::search($q, $br, $st, 15, 0);
    $pg = paginate($total, 15);
    if ($pg['offset'] > 0) [$rows] = Customer::search($q, $br, $st, 15, $pg['offset']);

    [$sc, $sp] = scope_branch('c.registered_branch_id', $br);
    $cntRow = DB::one("SELECT
        (SELECT COUNT(*) FROM customers c WHERE 1=1 $sc) AS total,
        (SELECT COUNT(DISTINCT m.customer_id) FROM memberships m JOIN customers c ON c.id=m.customer_id WHERE m.status='active' AND m.end_date>=CURDATE() $sc) AS active,
        (SELECT COUNT(*) FROM customers c WHERE c.fingerprint_id IS NOT NULL AND c.fingerprint_id<>'' $sc) AS biometric",
        array_merge($sp, $sp, $sp)) ?: [];
    $counts = [
        'total' => (int) ($cntRow['total'] ?? 0),
        'active' => (int) ($cntRow['active'] ?? 0),
        'biometric' => (int) ($cntRow['biometric'] ?? 0),
    ];
    if ($isDefaultView) DB::cacheSet($custCacheKey, [$rows, $pg, $counts]);
}

render('customers', ['pageTitle' => 'Customer Directory', 'rows' => $rows, 'pg' => $pg, 'q' => $q, 'br' => $br, 'st' => $st,
    'counts' => $counts, 'allBranches' => branch_list(false)]);
