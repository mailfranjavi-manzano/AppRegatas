<?php
// =============================================================
// config/database.php — Credenciales BD maestra
// =============================================================

return [
    'master' => [
        'host'    => $_ENV['DB_MASTER_HOST'] ?? '127.0.0.1',
        'port'    => (int)($_ENV['DB_MASTER_PORT'] ?? 3306),
        'dbname'  => $_ENV['DB_MASTER_NAME'] ?? 'appregatas_master',
        'user'    => $_ENV['DB_MASTER_USER'] ?? 'root',
        'pass'    => $_ENV['DB_MASTER_PASS'] ?? '',
        'charset' => 'utf8mb4',
    ],
];
