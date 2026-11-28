<?php
// Database & application configuration (TiDB Cloud Serverless MySQL + Vercel & Local support)
return [
    'db' => [
        'driver'  => getenv('DB_DRIVER') ?: 'mysql',
        'host'    => getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: 'gateway01.ap-northeast-1.prod.aws.tidbcloud.com'),
        'port'    => getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '4000'),
        'name'    => getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'caato_gym'),
        'user'    => getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'NSAhdkQ6djnojn8.root'),
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') ?: 'm5Zo2JlSBlagEp61'),
        'charset' => 'utf8mb4',
        'ssl'     => true,
    ],
    'timezone' => 'Africa/Mogadishu',
    'session_minutes' => 60,   // idle timeout
    'debug' => (bool) (getenv('APP_DEBUG') ?: false), // set true only while troubleshooting
];
