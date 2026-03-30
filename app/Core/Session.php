<?php

namespace App\Core;

/**
 * Session — Gestión segura de sesiones PHP.
 */
class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started) return;

        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_name('APPREGATAS_SESS');
            session_start();
        }

        // Generar CSRF token si no existe
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        self::$started = true;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Flash: guardar un mensaje que se mostrará una sola vez.
     */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        $val = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function destroy(): void
    {
        session_unset();
        session_destroy();
        self::$started = false;
    }

    // -------------------------------------------------------
    // Helpers de auth
    // -------------------------------------------------------
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']) && isset($_SESSION['club_id']);
    }

    public static function isSuperAdmin(): bool
    {
        return isset($_SESSION['super_admin_id']);
    }

    public static function userId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function userRole(): string
    {
        return $_SESSION['user_role'] ?? '';
    }

    public static function clubId(): ?int
    {
        return $_SESSION['club_id'] ?? null;
    }

    public static function clubDbName(): ?string
    {
        return $_SESSION['club_db_name'] ?? null;
    }

    public static function clubSlug(): ?string
    {
        return $_SESSION['club_slug'] ?? null;
    }

    public static function clubNombre(): string
    {
        return $_SESSION['club_nombre'] ?? '';
    }

    public static function userName(): string
    {
        return $_SESSION['user_nombre'] ?? '';
    }
}
