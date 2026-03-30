<?php

namespace App\Services;

use App\Core\DB;
use App\Core\Session;

/**
 * AuthService — Autenticación de usuarios (tenant) y super-admins.
 */
class AuthService
{
    // -------------------------------------------------------
    // Login de usuario de club (tenant)
    // -------------------------------------------------------

    /**
     * Autenticar usuario en el tenant activo.
     *
     * Precondición: DB::connectTenant() ya fue llamado con el db_name del club.
     *
     * @return array|null  Datos del usuario si autenticado; null si no.
     */
    public static function loginTenant(string $username, string $password): ?array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND activo = 1 LIMIT 1"
        );
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $user;
    }

    /**
     * Establecer sesión de usuario de club tras login exitoso.
     */
    public static function setTenantSession(array $user, array $club): void
    {
        Session::regenerate();
        Session::set('user_id',      $user['id']);
        Session::set('user_role',    $user['role']);
        Session::set('user_nombre',  $user['nombre_completo']);
        Session::set('user_email',   $user['email']);
        Session::set('club_id',      $club['id']);
        Session::set('club_slug',    $club['slug']);
        Session::set('club_nombre',  $club['nombre']);
        Session::set('club_db_name', $club['db_name']);
    }

    // -------------------------------------------------------
    // Login de super-admin
    // -------------------------------------------------------

    public static function loginSuperAdmin(string $username, string $password): ?array
    {
        $stmt = DB::master()->prepare(
            "SELECT * FROM super_admins WHERE username = ? AND activo = 1 LIMIT 1"
        );
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            return null;
        }

        return $admin;
    }

    public static function setSuperAdminSession(array $admin): void
    {
        Session::regenerate();
        Session::set('super_admin_id',       $admin['id']);
        Session::set('super_admin_username', $admin['username']);
    }

    // -------------------------------------------------------
    // Registro de usuario (tenant)
    // -------------------------------------------------------

    /**
     * Registrar un nuevo usuario en el tenant activo.
     *
     * @throws \RuntimeException si username o email ya existen.
     */
    public static function registerTenant(
        string $username,
        string $email,
        string $password,
        string $nombreCompleto
    ): int {
        $db = DB::tenant();

        // Verificar unicidad
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            throw new \RuntimeException('El nombre de usuario o email ya están en uso.');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $db->prepare(
            "INSERT INTO users (username, email, password_hash, role, nombre_completo) VALUES (?, ?, ?, 'oficial', ?)"
        );
        $stmt->execute([$username, $email, $hash, $nombreCompleto]);
        return (int)$db->lastInsertId();
    }

    // -------------------------------------------------------
    // Reset de contraseña
    // -------------------------------------------------------

    /**
     * Generar token de reset y guardarlo en la BD.
     * Retorna el token para enviarlo por email, o null si el email no existe.
     */
    public static function generateResetToken(string $email): ?array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT id, username, nombre_completo FROM users WHERE email = ? AND activo = 1 LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) return null;

        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hora

        DB::tenant()->prepare(
            "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?"
        )->execute([$token, $expires, $user['id']]);

        return ['token' => $token, 'user' => $user];
    }

    /**
     * Verificar token de reset (válido y no expirado).
     */
    public static function findByResetToken(string $token): ?array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW() AND activo = 1 LIMIT 1"
        );
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Cambiar contraseña y limpiar el token.
     */
    public static function resetPassword(int $userId, string $newPassword): void
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        DB::tenant()->prepare(
            "UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?"
        )->execute([$hash, $userId]);
    }

    // -------------------------------------------------------
    // Gestión de usuarios (admin del club)
    // -------------------------------------------------------

    public static function getAllUsers(): array
    {
        return DB::tenant()->query(
            "SELECT id, username, email, role, nombre_completo, activo, created_at FROM users ORDER BY nombre_completo"
        )->fetchAll();
    }

    public static function getUserById(int $id): ?array
    {
        $stmt = DB::tenant()->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function updateUserRole(int $id, string $role): void
    {
        DB::tenant()->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
    }

    public static function toggleUserActivo(int $id): void
    {
        DB::tenant()->prepare("UPDATE users SET activo = NOT activo WHERE id = ?")->execute([$id]);
    }

    public static function changePassword(int $userId, string $newPassword): void
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        DB::tenant()->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $userId]);
    }
}
