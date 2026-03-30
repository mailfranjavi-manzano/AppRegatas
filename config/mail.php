<?php
// =============================================================
// config/mail.php — Configuración SMTP global por defecto
// Cada tenant puede sobreescribir estos valores.
// =============================================================

return [
    'host'       => $_ENV['MAIL_HOST']       ?? '',
    'port'       => (int)($_ENV['MAIL_PORT'] ?? 587),
    'user'       => $_ENV['MAIL_USER']       ?? '',
    'pass'       => $_ENV['MAIL_PASS']       ?? '',
    'from'       => $_ENV['MAIL_FROM']       ?? '',
    'from_name'  => $_ENV['MAIL_FROM_NAME']  ?? APP_NAME,
    'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
];
