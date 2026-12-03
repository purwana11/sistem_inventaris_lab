<?php
/**
 * config.example.php — Salin file ini menjadi config.php dan sesuaikan nilainya.
 * JANGAN simpan config.php ke repository/version control.
 */
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => '3306',
        'name'    => 'simlab',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'      => 'SIMLAB',
        'url'       => 'http://localhost/simlab/public',
        'env'       => 'development', // 'production' untuk hosting
        'timezone'  => 'Asia/Jakarta',
        'debug'     => true,
        'log_path'  => __DIR__ . '/../storage/logs/app.log',
    ],
    'session' => [
        'name'     => 'SIMLAB_SESS',
        'lifetime' => 7200,         // 2 jam
        'secure'   => false,        // true jika HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ],
    'upload' => [
        'max_size'      => 2097152, // 2 MB
        'allowed_mime'  => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
        'path'          => __DIR__ . '/../public/uploads/',
    ],
    'rate_limit' => [
        'login'          => ['attempts' => 5, 'window' => 300],  // 5x per 5 menit
        'public_report'  => ['attempts' => 3, 'window' => 600],  // 3x per 10 menit
    ],
];
