<?php
require __DIR__ . '/app/core/bootstrap.php';
Auth::boot();

$rawPage = $_GET['page'] ?? null;
if ($rawPage === null && !Auth::check()) {
    $page = 'login';
} else {
    $page = preg_replace('/[^a-z_]/', '', (string) ($rawPage ?? 'dashboard'));
}
define('PAGE', $page);
if ($page !== 'login') {
    if (!Auth::check()) redirect('login');
    if (!headers_sent()) {
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }
}
if (is_post()) {
    csrf_check();
    // Invalidate short-lived read caches on any write so fresh data is shown immediately
    foreach (array_keys($_SESSION) as $sk) {
        if (strpos($sk, '_dash_charts_') === 0 || strpos($sk, '_bstats_') === 0 || strpos($sk, '_blist_') === 0 || $sk === '_notif_cache') {
            unset($_SESSION[$sk]);
        }
    }
}

$file = ROOT . "/app/controllers/$page.php";
if (!is_file($file)) { http_response_code(404); render('errors/404'); exit; }
require $file;
