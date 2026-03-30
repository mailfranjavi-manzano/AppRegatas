<?php

namespace App\Core;

/**
 * Request — Wrapper sobre $_GET, $_POST, $_FILES, $_SERVER.
 */
class Request
{
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    public static function postInt(string $key, int $default = 0): int
    {
        return (int)($_POST[$key] ?? $default);
    }

    public static function postFloat(string $key, float $default = 0.0): float
    {
        return (float)($_POST[$key] ?? $default);
    }

    public static function postStr(string $key, string $default = ''): string
    {
        return trim((string)($_POST[$key] ?? $default));
    }

    public static function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    public static function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$key] ?? '';
    }

    public static function isAjax(): bool
    {
        return self::header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * Verificar token CSRF. Lanza excepción si no coincide.
     */
    public static function verifyCsrf(): void
    {
        $token  = $_POST['_csrf'] ?? '';
        $stored = Session::get('csrf_token') ?? '';
        if (!$stored || !hash_equals($stored, $token)) {
            http_response_code(403);
            die('Token CSRF inválido. Por favor, recarga la página e inténtalo de nuevo.');
        }
    }
}
