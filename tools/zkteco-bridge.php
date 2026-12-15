<?php
/**
 * CAATO GYM OS — ZKTeco Local Bridge (Online ADMS Relay + Offline LAN Port 4370 Listener)
 *
 * Works even when the ZKTeco device itself is OFFLINE (no internet) as long as
 * the Reception Windows PC has internet and is on the same LAN/Wi-Fi as the device!
 *
 * Mode 1 (HTTP ADMS Relay on Port 8080):
 *   php -S 0.0.0.0:8080 tools/zkteco-bridge.php
 *
 * Mode 2 (Offline ZKTeco Direct LAN Port 4370 Real-Time Listener):
 *   php tools/zkteco-bridge.php --pull 192.168.1.201 BRE2222560016
 *
 * Mode 3 (Cloud Handshake Test):
 *   php tools/zkteco-bridge.php BRE2222560016
 */

$CLOUD_BASE = 'https://caato-gym.vercel.app';

function relay_to_cloud(string $url, string $method, string $rawBody = ''): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => ['Content-Type: text/plain; charset=UTF-8'],
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POSTFIELDS] = $rawBody;
    }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errno = curl_errno($ch);
    $err = curl_error($ch);

    // Windows PHP without php.ini curl.cainfo: fallback to Windows Schannel curl.exe
    if ($resp === false && in_array($errno, [60, 77], true) && DIRECTORY_SEPARATOR === '\\') {
        $cmd = 'curl.exe -s -L -w "\n__CODE__%{http_code}" -X ' . escapeshellarg($method)
             . ' -H "Content-Type: text/plain; charset=UTF-8"'
             . ($method === 'POST' ? ' --data-binary @-' : '')
             . ' ' . escapeshellarg($url);
        $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($cmd, $spec, $pipes);
        if (is_resource($proc)) {
            if ($method === 'POST') {
                fwrite($pipes[0], $rawBody);
            }
            fclose($pipes[0]);
            $out = stream_get_contents($pipes[1]);
            $errOut = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
            if (preg_match('/\n__CODE__(\d{3})\s*$/', $out, $m)) {
                $httpCode = (int) $m[1];
                $resp = substr($out, 0, -strlen($m[0]));
                $err = '';
            } else {
                $err = trim($errOut) ?: $err;
            }
        }
    }

    return [$httpCode ?: 502, $resp !== false ? $resp : "ERROR: $err\n", $err];
}

function zk_checksum(string $pkt): int
{
    $sum = 0;
    $len = strlen($pkt);
    for ($i = 0; $i < $len; $i += 2) {
        $val = ord($pkt[$i]) + (($i + 1 < $len) ? (ord($pkt[$i + 1]) << 8) : 0);
        $sum += $val;
        if ($sum > 0xFFFF) $sum = ($sum & 0xFFFF) + ($sum >> 16);
    }
    return (~$sum) & 0xFFFF;
}

function zk_packet(int $cmd, int $sessionId, int $replyId, string $data = ''): string
{
    $raw = pack('vvvv', $cmd, 0, $sessionId, $replyId) . $data;
    $chk = zk_checksum($raw);
    return pack('vvvv', $cmd, $chk, $sessionId, $replyId) . $data;
}

function run_offline_lan_pull(string $ip, string $sn, string $cloudBase): void
{
    if (!function_exists('socket_create')) {
        fwrite(STDERR, "PHP sockets extension is not enabled. Enable extension=sockets in php.ini.\n");
        exit(1);
    }
    echo "Connecting to OFFLINE ZKTeco device at $ip:4370 (SN: $sn)...\n";
    $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
    socket_set_option($sock, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 5, 'usec' => 0]);

    $sessionId = 0;
    $replyId = 0;
    $pkt = zk_packet(1000 /* CMD_CONNECT */, $sessionId, $replyId);
    socket_sendto($sock, $pkt, strlen($pkt), 0, $ip, 4370);
    $buf = ''; $fromIp = ''; $fromPort = 0;
    if (@socket_recvfrom($sock, $buf, 1024, 0, $fromIp, $fromPort) === false || strlen($buf) < 8) {
        fwrite(STDERR, "ERROR: No response from ZKTeco at $ip:4370. Check LAN cable/IP.\n");
        exit(1);
    }
    $hdr = unpack('vcmd/vchk/vsid/vrid', substr($buf, 0, 8));
    $sessionId = $hdr['sid'];
    $replyId = $hdr['rid'] + 1;

    // Register real-time events (EF_ATTLOG = 1 | EF_FINGER = 8)
    $reg = zk_packet(500 /* CMD_REG_EVENT */, $sessionId, $replyId, pack('V', 1 | 8));
    socket_sendto($sock, $reg, strlen($reg), 0, $ip, 4370);
    @socket_recvfrom($sock, $buf, 1024, 0, $fromIp, $fromPort);
    echo "CONNECTED! Listening for live finger touches on $ip:4370 -> forwarding to $cloudBase\n";

    socket_set_option($sock, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 3, 'usec' => 0]);
    $lastPoll = 0;
    while (true) {
        $buf = '';
        $n = @socket_recvfrom($sock, $buf, 4096, 0, $fromIp, $fromPort);
        if ($n !== false && $n >= 8) {
            $h = unpack('vcmd/vchk/vsid/vrid', substr($buf, 0, 8));
            if ($h['cmd'] === 500 /* EF_EVENT */ && strlen($buf) >= 12) {
                $evType = $h['sid'];
                $payload = substr($buf, 8);
                // Extract ASCII PIN from ATTLOG real-time event payload
                if ($evType === 1 && preg_match('/^([A-Za-z0-9_-]{1,24})/', $payload, $m)) {
                    $pin = $m[1];
                    $ts = date('Y-m-d H:i:s');
                    echo "[" . date('H:i:s') . "] Finger Touch Detected! PIN=$pin -> sending to Cloud...\n";
                    [$code, $resp] = relay_to_cloud(
                        $cloudBase . '/iclock/cdata?SN=' . urlencode($sn) . '&table=ATTLOG',
                        'POST',
                        "{$pin}\t{$ts}\t0\t1\t0\t0\n"
                    );
                    echo "  Cloud => HTTP $code: " . trim($resp) . "\n";
                    // Check if cloud queued AC_UNLOCK
                    [, $cmdResp] = relay_to_cloud($cloudBase . '/iclock/getrequest?SN=' . urlencode($sn), 'GET');
                    if (stripos($cmdResp, 'AC_UNLOCK') !== false) {
                        $replyId++;
                        $unlock = zk_packet(31 /* CMD_UNLOCK */, $sessionId, $replyId, pack('V', 5));
                        socket_sendto($sock, $unlock, strlen($unlock), 0, $ip, 4370);
                        echo "  -> Sent UNLOCK command to ZKTeco door!\n";
                    }
                }
                // ACK event
                $ack = zk_packet(2000 /* CMD_ACK_OK */, $sessionId, 0);
                socket_sendto($sock, $ack, strlen($ack), 0, $ip, 4370);
            }
        }
        // Keep-alive & remote unlock poll every 10s
        if (time() - $lastPoll >= 10) {
            $lastPoll = time();
            [, $cmdResp] = relay_to_cloud($cloudBase . '/iclock/getrequest?SN=' . urlencode($sn), 'GET');
            if (stripos($cmdResp, 'AC_UNLOCK') !== false) {
                $replyId++;
                $unlock = zk_packet(31 /* CMD_UNLOCK */, $sessionId, $replyId, pack('V', 5));
                socket_sendto($sock, $unlock, strlen($unlock), 0, $ip, 4370);
                echo "[" . date('H:i:s') . "] Remote UNLOCK triggered from Cloud!\n";
            }
        }
    }
}

if (PHP_SAPI === 'cli') {
    if (($argv[1] ?? '') === '--pull') {
        $devIp = $argv[2] ?? '';
        $devSn = $argv[3] ?? 'BRE2222560016';
        if ($devIp === '') {
            fwrite(STDERR, "Usage: php tools/zkteco-bridge.php --pull <ZKTECO_IP> <DEVICE_SN>\n");
            exit(1);
        }
        run_offline_lan_pull($devIp, $devSn, $CLOUD_BASE);
        exit(0);
    }
    $sn = $argv[1] ?? 'BRE2222560016';
    $url = $CLOUD_BASE . '/iclock/cdata?SN=' . urlencode($sn);
    [$code, $body] = relay_to_cloud($url, 'GET');
    echo "Cloud Handshake Test ($url) => HTTP $code\n$body\n";
    exit($code === 200 ? 0 : 1);
}

$uri = $_SERVER['REQUEST_URI'] ?? '/iclock/cdata';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = (string) file_get_contents('php://input');
$target = $CLOUD_BASE . $uri;

[$httpCode, $resp, $err] = relay_to_cloud($target, $method, $rawBody);
error_log(sprintf('[%s] %s %s => HTTP %d%s', date('H:i:s'), $method, $uri, $httpCode, $err ? " ERR: $err" : ''));

http_response_code($httpCode);
header('Content-Type: text/plain; charset=UTF-8');
echo $resp;
