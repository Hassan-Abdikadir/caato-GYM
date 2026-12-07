<?php
// Database & application configuration (TiDB Cloud Serverless MySQL eu-central-1 Frankfurt + Vercel Env & Local secrets support)
$secrets = is_file(__DIR__ . '/secrets.php') ? (array) require __DIR__ . '/secrets.php' : [];
return [
    'db' => [
        'driver'  => getenv('DB_DRIVER') ?: ($secrets['DB_DRIVER'] ?? 'mysql'),
        'host'    => getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: ($secrets['DB_HOST'] ?? 'gateway01.eu-central-1.prod.aws.tidbcloud.com')),
        'port'    => getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: ($secrets['DB_PORT'] ?? '4000')),
        'name'    => getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: ($secrets['DB_NAME'] ?? 'caato_gym')),
        'user'    => getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: ($secrets['DB_USER'] ?? '41MkWQFJ3SARSbp.root')),
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') ?: ($secrets['DB_PASS'] ?? 'PS4edYd1hAaXMHxm')),
        'charset' => 'utf8mb4',
        'ssl'     => true,
    ],
    'timezone' => 'Africa/Mogadishu',
    'session_minutes' => 60,   // idle timeout
    'debug' => (bool) (getenv('APP_DEBUG') ?: false), // set true only while troubleshooting
];
