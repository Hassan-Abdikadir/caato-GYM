<?php
/**
 * CAATO GYM OS — ZKTeco Local Bridge (Online ADMS Relay + Offline LAN Port 4370 Listener)
 *
 * Pre-configured default for Branch 1:
 *   Device IP : 192.168.100.252
 *   Port      : 4370
 *   Serial SN : BRE2222560016
 *   Cloud     : https://caato-gym.vercel.app
 */

$CLOUD_BASE  = 'https://caato-gym.vercel.app';
$DEFAULT_IP  = '192.168.100.252';
$DEFAULT_PORT = 4370;
$DEFAULT_SN  = 'BRE2222560016';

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

function extract_zk_pin(string $payload): string
{
    // Standard ZKTeco RTEvent: ASCII PIN at start (null-terminated)
    if (preg_match('/^([A-Za-z0-9_-]{1,24})\x00/', $payload, $m)) {
        return $m[1];
    }
    if (preg_match('/^([A-Za-z0-9_-]{1,24})/', $payload, $m)) {
        return $m[1];
    }
    // Fallback: 2-byte little-endian numeric UID
    if (strlen($payload) >= 2) {
        $u = unpack('vuid', substr($payload, 0, 2));
        if (!empty($u['uid'])) return (string) $u['uid'];
    }
    return '';
}

function handle_cloud_commands($sock, string $cloudBase, string $sn, int &$replyId, int $sessionId): void
{
    [, $cmdResp] = relay_to_cloud($cloudBase . '/iclock/getrequest?SN=' . urlencode($sn), 'GET');
    if (!$cmdResp || trim($cmdResp) === 'OK') return;

    $acks = [];
    foreach (preg_split('/\r?\n/', trim($cmdResp)) as $ln) {
        if (preg_match('/^C:(\d+):(.+)$/', trim($ln), $m)) {
            $cmdId = $m[1];
            $cmdBody = trim($m[2]);
            if (stripos($cmdBody, 'AC_UNLOCK') !== false) {
                $replyId++;
                $unlock = zk_packet(31 /* CMD_UNLOCK */, $sessionId, $replyId, pack('V', 5));
                @fwrite($sock, $unlock);
                echo "[" . date('H:i:s') . "] -> Sent UNLOCK to ZKTeco door (CMD #$cmdId)\n";
            }
            $acks[] = "ID={$cmdId}&Return=0&CMD=DATA";
        }
    }
    if ($acks) {
        relay_to_cloud($cloudBase . '/iclock/devicecmd?SN=' . urlencode($sn), 'POST', implode("\n", $acks) . "\n");
    }
}

function run_offline_lan_pull(string $ip, int $port, string $sn, string $cloudBase): void
{
    // Outer auto-reconnect loop using built-in PHP streams (no php.ini extensions needed)
    while (true) {
        echo "[" . date('H:i:s') . "] Connecting to ZKTeco $ip:$port (SN: $sn)...\n";
        $sock = @stream_socket_client("udp://{$ip}:{$port}", $errno, $errstr, 5);
        if (!$sock) {
            echo "[" . date('H:i:s') . "] Socket open failed ($errstr). Retrying in 5s...\n";
            sleep(5);
            continue;
        }
        stream_set_timeout($sock, 5);

        $sessionId = 0;
        $replyId = 0;
        $pkt = zk_packet(1000 /* CMD_CONNECT */, $sessionId, $replyId);
        @fwrite($sock, $pkt);

        $buf = @fread($sock, 1024);
        if ($buf === false || strlen($buf) < 8) {
            echo "[" . date('H:i:s') . "] No response from $ip:$port. Retrying in 5s...\n";
            @fclose($sock);
            sleep(5);
            continue;
        }

        $hdr = unpack('vcmd/vchk/vsid/vrid', substr($buf, 0, 8));
        $sessionId = $hdr['sid'];
        $replyId = $hdr['rid'] + 1;

        // Register real-time events (EF_ATTLOG = 1 | EF_ENROLLFINGER = 8)
        $reg = zk_packet(500 /* CMD_REG_EVENT */, $sessionId, $replyId, pack('V', 1 | 8));
        @fwrite($sock, $reg);
        @fread($sock, 1024);

        // Notify Cloud immediately that device is online
        relay_to_cloud($cloudBase . '/iclock/cdata?SN=' . urlencode($sn), 'GET');
        echo "[" . date('H:i:s') . "] CONNECTED! Listening live on $ip:$port -> Cloud: $cloudBase\n";

        stream_set_timeout($sock, 2);
        $lastPoll = 0;
        $lastHeartbeat = time();

        while (true) {
            $buf = @fread($sock, 4096);
            if ($buf !== false && strlen($buf) >= 8) {
                $lastHeartbeat = time();
                $h = unpack('vcmd/vchk/vsid/vrid', substr($buf, 0, 8));
                if ($h['cmd'] === 500 /* EF_EVENT */ && strlen($buf) >= 10) {
                    $evType = $h['sid'];
                    $payload = substr($buf, 8);
                    if (in_array($evType, [1, 8, 32], true)) {
                        $pin = extract_zk_pin($payload);
                        if ($pin !== '' && $pin !== '0') {
                            $ts = date('Y-m-d H:i:s');
                            echo "[" . date('H:i:s') . "] Finger Touch! PIN=$pin -> Cloud...\n";
                            [$code, $resp] = relay_to_cloud(
                                $cloudBase . '/iclock/cdata?SN=' . urlencode($sn) . '&table=ATTLOG',
                                'POST',
                                "{$pin}\t{$ts}\t0\t1\t0\t0\n"
                            );
                            echo "  Cloud => HTTP $code: " . trim($resp) . "\n";
                            handle_cloud_commands($sock, $cloudBase, $sn, $replyId, $sessionId);
                        }
                    }
                    $ack = zk_packet(2000 /* CMD_ACK_OK */, $sessionId, 0);
                    @fwrite($sock, $ack);
                }
            }

            // Poll Cloud every 8s for remote AC_UNLOCK & queued commands
            if (time() - $lastPoll >= 8) {
                $lastPoll = time();
                handle_cloud_commands($sock, $cloudBase, $sn, $replyId, $sessionId);
            }

            // Keep UDP session alive every 25s
            if (time() - $lastHeartbeat >= 25) {
                $lastHeartbeat = time();
                $replyId++;
                $ping = zk_packet(1100 /* CMD_VERSION */, $sessionId, $replyId);
                if (@fwrite($sock, $ping) === false) {
                    echo "[" . date('H:i:s') . "] Socket lost, reconnecting...\n";
                    break;
                }
            }
        }
        @fclose($sock);
        sleep(2);
    }
}

if (PHP_SAPI === 'cli') {
    if (($argv[1] ?? '') === '--pull') {
        $devIp   = $argv[2] ?? $DEFAULT_IP;
        $devSn   = $argv[3] ?? $DEFAULT_SN;
        $devPort = (int) ($argv[4] ?? $DEFAULT_PORT);
        run_offline_lan_pull($devIp, $devPort, $devSn, $CLOUD_BASE);
        exit(0);
    }
    $sn = $argv[1] ?? $DEFAULT_SN;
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
