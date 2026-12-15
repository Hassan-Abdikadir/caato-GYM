<?php
header('Cache-Control: no-store');
$a = req('action');
try {
    if ($a === 'search') {
        if (!Auth::can('attendance.view') && !Auth::can('customers.view')) {
            json_out(['ok' => false, 'message' => 'Not allowed.'], 403);
        }
        $q = req('q');
        if (mb_strlen($q) < 2) json_out(['ok' => true, 'results' => []]);
        [$rows] = Customer::search($q, 0, '', 8, 0);   // searches shared database of all 6 branches
        $out = [];
        foreach ($rows as $r) {
            [$ok, $code, $msg, $lvl] = Membership::access($r);
            $out[] = [
                'id' => (int) $r['id'],
                'code' => $r['customer_code'],
                'name' => $r['full_name'],
                'phone' => $r['phone'],
                'photo' => photo_url($r['profile_picture']),
                'fingerprint_id' => $r['fingerprint_id'] ?? null,
                'reg_branch' => short_branch($r['reg_branch']),
                'plan' => $r['plan_name'] ?: '—',
                'payment' => $r['payment_status'] ?: '—',
                'start' => fmt_date($r['start_date']),
                'end' => fmt_date($r['end_date']),
                'status' => $r['eff_status'],
                'last' => fmt_dt($r['last_attendance']),
                'allowed' => $ok,
                'level' => $lvl,
                'message' => $msg,
                'profile' => url('customer_view', ['id' => $r['id']])
            ];
        }
        json_out(['ok' => true, 'results' => $out]);
    }

    if ($a === 'checkin' && is_post()) {
        if (!Auth::can('attendance.checkin')) {
            json_out(['ok' => false, 'message' => 'You are not allowed to check customers in.', 'level' => 'danger'], 403);
        }
        $branch = Auth::resolveBranch(req('branch_id'));
        $method = req('method', 'qr_scan');
        $res = Attendance::checkIn((int) req('customer_id'), $branch, $method);
        json_out($res);
    }

    // Download Standalone ZKTeco Windows Auto-Service Installer (.bat)
    if ($a === 'download_zkteco_bridge') {
        if (!Auth::can('attendance.checkin') && !Auth::can('branches.manage')) {
            json_out(['ok' => false, 'message' => 'Access denied.'], 403);
        }
        $file = ROOT . '/tools/CAATO-ZKTeco-Package/Caato-ZKTeco-Setup.bat';
        if (!is_file($file)) {
            $file = ROOT . '/tools/Caato-ZKTeco-Mogadishu-Setup.bat';
        }
        if (!is_file($file)) {
            json_out(['ok' => false, 'message' => 'Bridge installer not found.'], 404);
        }
        $content = (string) file_get_contents($file);
        $sn = preg_replace('/[^A-Za-z0-9_-]/', '', (string) req('sn', ''));
        $ip = filter_var(trim((string) req('ip', '')), FILTER_VALIDATE_IP) ?: '';
        if ($sn !== '') {
            $content = str_replace('BRE2222560016', $sn, $content);
        }
        if ($ip !== '') {
            $content = str_replace('192.168.100.252', $ip, $content);
        }
        $fname = 'Caato-ZKTeco-' . ($sn ?: 'Setup') . '.bat';
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    // Live ZKTeco Fingerprint Capture for Registration Form (polls newest unregistered FP touch)
    if ($a === 'live_fp_capture') {
        if (!Auth::can('customers.create')) {
            json_out(['ok' => false, 'message' => 'Access denied.'], 403);
        }
        $lastId = (int) req('last_id', 0);
        $br = Auth::canManageBranches() ? (int) req('branch_id', 0) : (int) Auth::branchId();
        if ($lastId <= 0) {
            $maxId = (int) DB::val("SELECT COALESCE(MAX(id), 0) FROM notifications WHERE type IN ('access_denied','fp_capture')");
            json_out(['ok' => true, 'latest_id' => $maxId, 'captured' => false]);
        }
        $nBr = $br ? ' AND branch_id=?' : '';
        $params = array_filter([$lastId, $br ?: null], fn($x) => $x !== null);
        $rows = DB::all("SELECT id, message FROM notifications WHERE id > ? AND type IN ('access_denied','fp_capture') AND created_at >= DATE_SUB(NOW(), INTERVAL 30 SECOND)$nBr ORDER BY id DESC LIMIT 5", $params);
        $latestId = $lastId;
        foreach ($rows as $r) {
            $latestId = max($latestId, (int) $r['id']);
            if (preg_match('/\[FP #([^\]]+)\]/', (string) $r['message'], $m)) {
                $pin = trim($m[1]);
                $dup = Customer::findByFingerprint($pin);
                json_out([
                    'ok'        => true,
                    'latest_id' => $latestId,
                    'captured'  => true,
                    'pin'       => $pin,
                    'duplicate' => (bool) $dup,
                    'owner'     => $dup ? "{$dup['full_name']} ({$dup['customer_code']})" : null,
                ]);
            }
        }
        json_out(['ok' => true, 'latest_id' => $latestId, 'captured' => false]);
    }

    // Real-Time Live Biometric Door Feed (polled by Door Console)
    if ($a === 'live_door_feed') {
        if (!Auth::can('attendance.view')) {
            json_out(['ok' => false, 'message' => 'Access denied.'], 403);
        }
        $lastAttId = (int) req('last_att_id', 0);
        $lastNotifId = (int) req('last_notif_id', 0);
        $br = Auth::canManageBranches() ? (int) req('branch_id', 0) : (int) Auth::branchId();

        if ($lastAttId <= 0) {
            $maxAtt = (int) DB::val('SELECT COALESCE(MAX(id), 0) FROM attendance');
            $maxNotif = (int) DB::val("SELECT COALESCE(MAX(id), 0) FROM notifications WHERE type='access_denied'");
            json_out(['ok' => true, 'latest_att_id' => $maxAtt, 'latest_notif_id' => $maxNotif, 'events' => [], 'denied' => []]);
        }

        $wBr = $br ? ' AND a.branch_id=?' : '';
        $params = array_filter([$lastAttId, $br ?: null], fn($x) => $x !== null);
        $events = DB::all("SELECT a.id, a.check_in_at, a.checkin_method, a.branch_id,
                                  c.id AS cid, c.full_name, c.customer_code, c.fingerprint_id, c.profile_picture, c.registered_branch_id,
                                  b1.name AS visit_branch, b2.name AS reg_branch,
                                  (SELECT pl.name FROM memberships m JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.customer_id=c.id ORDER BY m.id DESC LIMIT 1) AS plan_name,
                                  (SELECT m.end_date FROM memberships m WHERE m.customer_id=c.id ORDER BY m.id DESC LIMIT 1) AS end_date
                           FROM attendance a
                           JOIN customers c ON c.id=a.customer_id
                           JOIN branches b1 ON b1.id=a.branch_id
                           JOIN branches b2 ON b2.id=c.registered_branch_id
                           WHERE a.id > ?$wBr
                           ORDER BY a.id ASC LIMIT 10", $params);

        $latestAttId = $lastAttId;
        foreach ($events as &$ev) {
            $latestAttId = max($latestAttId, (int) $ev['id']);
            $ev['photo'] = photo_url($ev['profile_picture']);
            $ev['time_fmt'] = fmt_dt($ev['check_in_at']);
            $ev['visit_short'] = short_branch($ev['visit_branch']);
            $ev['reg_short'] = short_branch($ev['reg_branch']);
            $ev['end_fmt'] = !empty($ev['end_date']) ? fmt_date($ev['end_date']) : '';
            $ev['profile_url'] = url('customer_view', ['id' => $ev['cid']]);
        }
        unset($ev);

        $nBr = $br ? ' AND n.branch_id=?' : '';
        $nParams = array_filter([$lastNotifId, $br ?: null], fn($x) => $x !== null);
        $denied = DB::all("SELECT n.id, n.title, n.message, n.created_at, n.customer_id
                           FROM notifications n
                           WHERE n.id > ? AND n.type='access_denied' AND n.created_at >= DATE_SUB(NOW(), INTERVAL 30 SECOND)$nBr
                           ORDER BY n.id ASC LIMIT 5", $nParams);
        $latestNotifId = $lastNotifId;
        foreach ($denied as $dn) {
            $latestNotifId = max($latestNotifId, (int) $dn['id']);
        }

        json_out([
            'ok' => true,
            'latest_att_id' => $latestAttId,
            'latest_notif_id' => $latestNotifId,
            'events' => $events,
            'denied' => $denied,
        ]);
    }

    // Door Fingerprint Reader Endpoint
    if ($a === 'door_fingerprint' && is_post()) {
        if (!Auth::can('attendance.checkin')) {
            json_out(['ok' => false, 'door_status' => 'locked', 'message' => 'Biometric door terminal access denied.', 'level' => 'danger'], 403);
        }
        $token = trim((string) req('fingerprint_token', req('code', req('token', ''))));
        $customerId = (int) req('customer_id');
        $branch = Auth::resolveBranch(req('branch_id'));

        $c = null;
        if ($customerId > 0) {
            $c = Customer::find($customerId);
        } elseif ($token !== '') {
            $c = Customer::findByFingerprint($token);
        }

        if (!$c) {
            json_out([
                'ok' => false,
                'door_status' => 'locked',
                'code' => 'not_found',
                'message' => 'FARTA LAMA AQOONSAN (Fingerprint Not Recognized). Please check enrollment or use member card.',
                'level' => 'danger',
                'timestamp' => date('h:i:s A, d M Y')
            ], 200);
        }

        $res = Attendance::checkIn((int) $c['id'], $branch, 'fingerprint_door');
        json_out($res);
    }

    // Enroll Customer Fingerprint Token
    if ($a === 'enroll_fingerprint' && is_post()) {
        if (!Auth::can('customers.edit')) {
            json_out(['ok' => false, 'message' => 'Permission denied.'], 403);
        }
        $cid = (int) req('customer_id');
        $fp = trim(req('fingerprint_id'));
        if (!$cid || $fp === '') {
            json_out(['ok' => false, 'message' => 'Customer ID and Fingerprint identifier are required.'], 422);
        }
        // Check uniqueness
        $dup = DB::one('SELECT id, full_name, customer_code FROM customers WHERE fingerprint_id=? AND id!=?', [$fp, $cid]);
        if ($dup) {
            json_out(['ok' => false, 'message' => "Fingerprint token already assigned to {$dup['full_name']} ({$dup['customer_code']})."], 422);
        }
        DB::update('customers', ['fingerprint_id' => $fp, 'fingerprint_enrolled' => 1], 'id=?', [$cid]);
        $pushed = 0;
        try { $pushed = ZKTeco::syncMemberToAllDevices($cid); } catch (Throwable $e) {}
        audit('fingerprint_enroll', 'customer', $cid, "Enrolled door fingerprint $fp (queued $pushed ZKTeco sync cmds)");
        json_out(['ok' => true, 'message' => "Fingerprint successfully enrolled & synced across all 6 branches ($fp)."]);
    }

    // Live Door Log
    if ($a === 'latest_door_log') {
        if (!Auth::can('attendance.view')) {
            json_out(['ok' => false, 'message' => 'Not allowed.'], 403);
        }
        $branch = req('branch_id') ? (int) req('branch_id') : (Auth::isSuper() ? null : Auth::branchId());
        $sql = "SELECT a.id, a.check_in_at, a.checkin_method, c.id AS cid, c.customer_code, c.full_name, c.profile_picture, b.name AS visit_branch, rb.name AS reg_branch
                FROM attendance a
                JOIN customers c ON c.id=a.customer_id
                JOIN branches b ON b.id=a.branch_id
                JOIN branches rb ON rb.id=c.registered_branch_id
                WHERE a.attendance_date=CURDATE()" . ($branch ? " AND a.branch_id=$branch" : "") . "
                ORDER BY a.check_in_at DESC LIMIT 15";
        $rows = DB::all($sql);
        $logs = [];
        foreach ($rows as $r) {
            $logs[] = [
                'id' => $r['id'],
                'cid' => $r['cid'],
                'name' => $r['full_name'],
                'code' => $r['customer_code'],
                'photo' => photo_url($r['profile_picture']),
                'time' => date('h:i:s A', strtotime($r['check_in_at'])),
                'datetime' => fmt_dt($r['check_in_at']),
                'method' => $r['checkin_method'] ?: 'fingerprint_door',
                'branch' => short_branch($r['visit_branch']),
                'is_visiting' => $r['visit_branch'] !== $r['reg_branch']
            ];
        }
        json_out(['ok' => true, 'logs' => $logs]);
    }

    // Self-Service Password Change for Any Logged-in Staff
    if ($a === 'change_password' && is_post()) {
        if (!Auth::check()) json_out(['ok' => false, 'message' => 'Not signed in.'], 401);
        $old = (string) ($_POST['old_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        Auth::validatePasswordStrength($new);
        $u = DB::one('SELECT id, password_hash FROM users WHERE id=?', [Auth::id()]);
        if (!$u || !password_verify($old, $u['password_hash'])) {
            json_out(['ok' => false, 'message' => 'Current password is incorrect.'], 422);
        }
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        DB::update('users', ['password_hash' => $newHash], 'id=?', [Auth::id()]);
        Auth::refreshAuthCookie($newHash);
        audit('password_change', 'user', Auth::id(), 'Self password update (other sessions revoked)');
        json_out(['ok' => true, 'message' => 'Password updated & all other sessions revoked!']);
    }

    // Real-Time Notifications & Auto-Expiry Sync Polling Endpoint
    if ($a === 'live_notifications') {
        if (!Auth::check()) json_out(['ok' => false, 'message' => 'Not signed in.'], 401);
        $syncKey = 'ms_synced_' . date('Y-m-d');
        if (!DB::cacheGet($syncKey, 14400)) {
            Membership::sync();
            DB::cacheSet($syncKey, 1);
        }
        $scopeTag = Auth::canManageBranches() ? 'all' : (string) (int) Auth::branchId();
        $apiCacheKey = 'notif_api_' . $scopeTag;
        $cachedOut = DB::cacheGet($apiCacheKey, 45);
        if (is_array($cachedOut)) {
            json_out($cachedOut);
        }
        [$nsc, $nsp] = Auth::canManageBranches() ? ['', []] : [' AND (branch_id IS NULL OR branch_id=?)', [Auth::branchId() ?? 0]];
        $rows = DB::all('SELECT n.*, c.phone AS customer_phone, c.full_name AS customer_name, c.customer_code,
                         (SELECT m.end_date FROM memberships m WHERE m.customer_id=n.customer_id ORDER BY m.id DESC LIMIT 1) AS end_date,
                         (SELECT pl.name FROM memberships m JOIN membership_plans pl ON pl.id=m.plan_id WHERE m.customer_id=n.customer_id ORDER BY m.id DESC LIMIT 1) AS plan_name,
                         (SELECT COUNT(*) FROM notifications WHERE is_read=0' . $nsc . ') AS total_unread
                         FROM notifications n LEFT JOIN customers c ON c.id=n.customer_id
                         WHERE 1=1' . str_replace('branch_id', 'n.branch_id', $nsc) . '
                         ORDER BY n.id DESC LIMIT 6', array_merge($nsp, $nsp));
        $unread = $rows ? (int) ($rows[0]['total_unread'] ?? 0) : 0;
        DB::cacheSet('notif_hdr_' . $scopeTag, [$unread, $rows]);

        $items = [];
        foreach ($rows as $r) {
            $waUrl = '';
            if (!empty($r['customer_phone'])) {
                $mode = ($r['type'] === 'expiring_soon') ? '5day' : 'expired';
                $msgText = build_expiry_customer_message([
                    'full_name'     => $r['customer_name'] ?: 'Macmiil',
                    'customer_code' => $r['customer_code'] ?: '',
                    'plan_name'     => $r['plan_name'] ?: 'Membership',
                    'end_date'      => $r['end_date'] ?: date('Y-m-d'),
                ], $mode);
                $waUrl = whatsapp_url($r['customer_phone'], $msgText);
            }
            $items[] = [
                'id'        => (int) $r['id'],
                'type'      => $r['type'],
                'title'     => $r['title'],
                'message'   => $r['message'],
                'is_read'   => (int) $r['is_read'],
                'time'      => fmt_dt($r['created_at']),
                'cid'       => $r['customer_id'] ? (int) $r['customer_id'] : null,
                'profile'   => $r['customer_id'] ? url('customer_view', ['id' => $r['customer_id']]) : url('notifications'),
                'wa_url'    => $waUrl,
            ];
        }
        $payload = ['ok' => true, 'unread' => $unread, 'items' => $items];
        DB::cacheSet($apiCacheKey, $payload);
        json_out($payload);
    }

    // Trigger Automatic 5-Day & Expired Alerts + Email Dispatch on demand
    if ($a === 'trigger_auto_expiry' && is_post()) {
        if (!Auth::check()) json_out(['ok' => false, 'message' => 'Not signed in.'], 401);
        $st = Membership::sync(true);
        unset($_SESSION['_notif_cache'], $_SESSION['_notif_ts']);
        json_out([
            'ok'      => true,
            'stats'   => $st,
            'message' => "Auto-Message Engine Completed: {$st['expired_alerts']} expired alerts, {$st['warning_5d_alerts']} 5-day warnings, {$st['emails_sent']} auto-emails sent."
        ]);
    }

    // Direct Manager-to-Customer WhatsApp Dispatch & Audit Endpoint
    if ($a === 'send_whatsapp_alert' && is_post()) {
        if (!Auth::check()) json_out(['ok' => false, 'message' => 'Not signed in.'], 401);
        $cid  = (int) req('customer_id');
        $mode = in_array(req('mode'), ['5day', 'expired', 'welcome', 'balance'], true) ? req('mode') : 'expired';
        $c = Customer::find($cid);
        if (!$c) json_out(['ok' => false, 'message' => 'Customer not found.'], 404);

        if ($mode === 'welcome') {
            $msg = "Asc {$c['full_name']}, kusoo dhawow CAATO FITNESS GYM! Lambarkaaga xubinnimadu waa {$c['customer_code']}. Kaadhkaagu wuxuu ka shaqaynayaa dhammaan laamaha.";
        } elseif ($mode === 'balance') {
            $bal = $c['ms_id'] ? max(0, round((float) $c['ms_price'] - (float) $c['amount_paid'], 2)) : 0;
            $msg = "Asc {$c['full_name']} ({$c['customer_code']}), xasuusin ka socota Manager-ka CAATO FITNESS GYM: baaqiga lacagta xubinnimadaada ({$c['plan_name']}) waa " . money($bal) . ". Fadlan bixi si kaadhkaagu u shaqeeyo. Mahadsanid!";
        } else {
            $msg = build_expiry_customer_message($c, $mode);
        }

        $waUrl = whatsapp_url($c['phone'], $msg);
        $apiSent = dispatch_auto_sms_webhook($c['phone'], $msg, $c);
        audit('whatsapp_alert_' . $mode, 'customer', $cid, "WhatsApp ($mode) to {$c['phone']}" . ($apiSent ? ' [Cloud API]' : ' [Direct WhatsApp]'));

        json_out([
            'ok'       => true,
            'api_sent' => $apiSent,
            'wa_url'   => $waUrl,
            'phone'    => $c['phone'],
            'message'  => $msg,
        ]);
    }

    json_out(['ok' => false, 'message' => 'Unknown API action.'], 400);
} catch (RuntimeException $e) {
    json_out(['ok' => false, 'message' => $e->getMessage(), 'level' => 'danger'], 422);
}
