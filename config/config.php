<?php
// Database & application configuration (Reads Vercel Encrypted Environment Variables or untracked config/secrets.php)
$secrets = is_file(__DIR__ . '/secrets.php') ? (array) require __DIR__ . '/secrets.php' : [];
$env = static function (string $k) use ($secrets) {
    if (isset($_ENV[$k]) && $_ENV[$k] !== '') return $_ENV[$k];
    if (isset($_SERVER[$k]) && $_SERVER[$k] !== '') return $_SERVER[$k];
    $v = getenv($k);
    if ($v !== false && $v !== '') return $v;
    return $secrets[$k] ?? null;
};

return [
    'db' => [
        'driver'  => $env('DB_DRIVER') ?? 'mysql',
        'host'    => $env('DB_HOST') ?? ($env('MYSQLHOST') ?? '127.0.0.1'),
        'port'    => $env('DB_PORT') ?? ($env('MYSQLPORT') ?? '3306'),
        'name'    => $env('DB_NAME') ?? ($env('MYSQLDATABASE') ?? 'caato_gym'),
        'user'    => $env('DB_USER') ?? ($env('MYSQLUSER') ?? 'root'),
        'pass'    => $env('DB_PASS') ?? ($env('MYSQLPASSWORD') ?? ''),
        'charset' => 'utf8mb4',
        'ssl'     => !in_array($env('DB_HOST') ?? '127.0.0.1', ['127.0.0.1', 'localhost'], true),
    ],
    'timezone' => 'Africa/Mogadishu',
    'session_minutes' => 60,   // idle timeout
    'debug' => (bool) ($env('APP_DEBUG') ?: false), // set true only while troubleshooting
];
