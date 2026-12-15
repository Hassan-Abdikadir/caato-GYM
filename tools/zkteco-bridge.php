<?php
/**
 * CAATO GYM OS — Local ZKTeco ADMS HTTP-to-HTTPS Relay Bridge
 *
 * Why this exists:
 * Many ZKTeco biometric terminals (e.g. K40, F18, F22, iClock, BRE/BZD series)
 * do NOT support HTTPS (TLS 1.2/1.3) or fail on Vercel's HTTP->HTTPS 308 redirect.
 *
 * Usage (on Reception Windows PC on the same LAN/Wi-Fi as the ZKTeco device):
 *   php -S 0.0.0.0:8080 tools/zkteco-bridge.php
 *
 * On the ZKTeco Device Menu -> Comm -> Cloud Server Setting:
 *   Server Address : <Reception PC Local IP, e.g. 192.168.1.50>
 *   Server Port    : 8080
 *   HTTPS          : OFF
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

if (PHP_SAPI === 'cli') {
    $sn = $argv[1] ?? 'BRE2222560016';
    $url = $CLOUD_BASE . '/iclock/cdata?SN=' . urlencode($sn);
    [$code, $body, $err] = relay_to_cloud($url, 'GET');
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
