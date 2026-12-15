<?php
/**
 * ZKTeco ADMS / iClock Cloud Push Protocol Endpoint
 * Configure ZKTeco Device -> Cloud Server Address: caato-gym.vercel.app (Port 443 HTTPS)
 * Supported paths: /iclock/cdata, /iclock/getrequest, /iclock/devicecmd
 */
require __DIR__ . '/app/core/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
// Strip browser-only security/cookie headers so embedded ZKTeco HTTP clients parse responses cleanly
foreach (['Set-Cookie', 'Content-Security-Policy', 'Strict-Transport-Security', 'Permissions-Policy', 'X-Frame-Options'] as $h) {
    header_remove($h);
}

$sn    = trim((string) ($_GET['SN'] ?? $_POST['SN'] ?? ''));
$uri   = (string) ($_SERVER['REQUEST_URI'] ?? '');
$table = strtoupper(trim((string) ($_GET['table'] ?? '')));
$ip    = client_ip();

if ($sn === '') {
    http_response_code(400);
    echo "ERROR: Missing Device SN\n";
    exit;
}

$dev = ZKTeco::deviceBySn($sn, $ip);
if (!$dev || $dev['status'] !== 'active') {
    // Allow handshake response even if device isn't registered yet so Admin can see it, or reject if inactive
    if ($dev && $dev['status'] !== 'active') {
        http_response_code(403);
        echo "ERROR: Device Disabled\n";
        exit;
    }
}

// 0. Ping / Registry endpoints used by newer ZKTeco Push 2.x/3.x firmware
if (stripos($uri, '/ping') !== false) {
    echo "OK\n";
    exit;
}
if (stripos($uri, '/registry') !== false) {
    echo "RegistryCode=CAATOGYM\n";
    exit;
}

// 1. Handshake (GET /iclock/cdata)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && stripos($uri, 'getrequest') === false) {
    echo "GET OPTION FROM: {$sn}\n"
       . "ATTLOGStamp=None\n"
       . "OPERLOGStamp=None\n"
       . "ATTPHOTOStamp=None\n"
       . "ErrorDelay=30\n"
       . "Delay=10\n"
       . "TransTimes=00:00;14:05\n"
       . "TransInterval=1\n"
       . "TransFlag=1111111111\n"
       . "TimeZone=3\n"
       . "Realtime=1\n"
       . "Encrypt=0\n"
       . "ServerVer=2.4.1 20100101\n"
       . "PushProtVer=2.4.1\n";
    exit;
}

// 2. Poll Pending Commands (GET /iclock/getrequest)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && stripos($uri, 'getrequest') !== false) {
    $cmds = DB::all("SELECT id, cmd FROM device_commands WHERE device_sn=? AND status='pending' ORDER BY id ASC LIMIT 10", [$sn]);
    if (!$cmds) {
        echo "OK\n";
        exit;
    }
    $ids = [];
    foreach ($cmds as $c) {
        echo "C:{$c['id']}:{$c['cmd']}\n";
        $ids[] = (int) $c['id'];
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    DB::exec("UPDATE device_commands SET status='sent' WHERE id IN ($ph)", $ids);
    exit;
}

// 3. Command Execution Acknowledgement (POST /iclock/devicecmd)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && stripos($uri, 'devicecmd') !== false) {
    $raw = (string) file_get_contents('php://input');
    $lines = preg_split('/\r?\n/', trim($raw));
    foreach ($lines as $ln) {
        parse_str(str_replace('&', '&', trim($ln)), $kv);
        if (!empty($kv['ID'])) {
            $ok = isset($kv['Return']) && (int) $kv['Return'] === 0;
            DB::exec("UPDATE device_commands SET status=?, executed_at=NOW() WHERE id=? AND device_sn=?",
                [$ok ? 'done' : 'failed', (int) $kv['ID'], $sn]);
        }
    }
    echo "OK\n";
    exit;
}

// 4. Receive Attendance Punches (ATTLOG) or Fingerprint Enrollments (OPERLOG)
$raw = (string) file_get_contents('php://input');
$lines = array_filter(array_map('trim', preg_split('/\r?\n/', $raw)));
$processed = 0;

$isPunchTable = in_array($table, ['ATTLOG', 'RTLOG', 'RTDATA'], true)
    || ($table === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && stripos($raw, 'FP PIN=') === false && $lines);

if ($isPunchTable && $dev) {
    foreach ($lines as $ln) {
        if ($table === 'RTLOG' || stripos($ln, 'Pin=') !== false) {
            preg_match('/(?:^|\t|\s)Pin=([^\t\s]+)/i', $ln, $mPin);
            $pin = trim((string) ($mPin[1] ?? ''));
        } else {
            $cols = explode("\t", $ln);
            $pin = trim((string) ($cols[0] ?? ''));
        }
        if ($pin === '' || $pin === '0') continue;
        $c = Customer::findByFingerprint($pin);
        if ($c) {
            $res = Attendance::checkIn((int) $c['id'], (int) $dev['branch_id'], 'zkteco_adms');
            if (!empty($res[0])) {
                ZKTeco::unlockDoor($sn);
            } else {
                notify('access_denied', 'Door Locked · Access Denied', "{$c['full_name']} ({$c['customer_code']}) [FP #{$pin}] — " . ($res[1] ?? 'Access denied'), (int) $dev['branch_id'], (int) $c['id']);
                // Keep fingerprint intact, enforce TZ=0 block across devices
                ZKTeco::syncMemberToAllDevices((int) $c['id']);
            }
            $processed++;
        } else {
            notify('access_denied', 'Door Locked · Unknown Fingerprint', "Unregistered Fingerprint [FP #{$pin}] scanned on {$dev['name']}", (int) $dev['branch_id']);
            $processed++;
        }
    }
    echo "OK: {$processed}\n";
    exit;
}

if ($table === 'OPERLOG') {
    foreach ($lines as $ln) {
        // Handle ZKTeco Fingerprint Template Push: FP PIN=123	FID=0	Size=...	Valid=1	TMP=...
        if (stripos($ln, 'FP PIN=') === 0) {
            preg_match('/PIN=([^\t\s]+)/i', $ln, $mPin);
            preg_match('/TMP=([^\t\r\n]+)/i', $ln, $mTmp);
            $pin = trim((string) ($mPin[1] ?? ''));
            $tpl = trim((string) ($mTmp[1] ?? ''));
            if ($pin !== '' && $tpl !== '') {
                $c = Customer::findByFingerprint($pin);
                if ($c) {
                    DB::update('customers', [
                        'fingerprint_id'       => $c['fingerprint_id'] ?: $pin,
                        'fingerprint_enrolled' => 1,
                        'fingerprint_template' => $tpl,
                    ], 'id=?', [$c['id']]);
                    ZKTeco::syncMemberToAllDevices((int) $c['id']);
                    audit('zkteco_fp_sync', 'customer', (int) $c['id'], "Synced fingerprint template from $sn to all branches");
                    $processed++;
                } elseif ($dev) {
                    notify('fp_capture', 'New ZKTeco Fingerprint Enrolled', "New Fingerprint [FP #{$pin}] ready on {$dev['name']}", (int) $dev['branch_id']);
                    $processed++;
                }
            }
        }
    }
    echo "OK: {$processed}\n";
    exit;
}

echo "OK\n";
