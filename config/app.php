<?php
// =============================================================
// config/app.php — Configuración global de la aplicación
// =============================================================

// Cargar .env si existe (simple parser sin dependencias)
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
        putenv(trim($key) . '=' . trim($value));
    }
}

// Zona horaria
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Europe/Madrid');

// Constantes de aplicación
define('APP_NAME',      $_ENV['APP_NAME']      ?? 'AppRegatas');
define('APP_ENV',       $_ENV['APP_ENV']       ?? 'production');
define('APP_URL',       rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/'));
define('APP_ROOT',      dirname(__DIR__));
define('UPLOAD_PATH',   $_ENV['UPLOAD_PATH']   ?? APP_ROOT . '/storage/clubs');
define('UPLOAD_MAX_MB', (int)($_ENV['UPLOAD_MAX_MB'] ?? 2));

// Tipos MIME permitidos para imágenes
define('ALLOWED_IMAGE_MIMES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_IMAGE_EXTS',  ['jpg', 'jpeg', 'png', 'webp']);

// Mostrar errores solo en desarrollo
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}
