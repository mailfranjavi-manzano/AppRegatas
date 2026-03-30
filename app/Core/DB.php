<?php

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * DB — PDO wrapper con soporte multi-tenant.
 *
 * Gestiona dos conexiones:
 *   - master: BD appregatas_master (clubs, super_admins)
 *   - tenant: BD del club activo en la sesión actual
 */
class DB
{
    private static ?PDO $master = null;
    private static ?PDO $tenant = null;

    // -------------------------------------------------------
    // Conexión maestra
    // -------------------------------------------------------
    public static function master(): PDO
    {
        if (self::$master === null) {
            $cfg = require APP_ROOT . '/config/database.php';
            self::$master = self::connect($cfg['master']);
        }
        return self::$master;
    }

    // -------------------------------------------------------
    // Conectar al tenant (llamado por TenantMiddleware)
    // db_name debe venir SIEMPRE de master.clubs, nunca de user-input
    // -------------------------------------------------------
    public static function connectTenant(string $dbName): void
    {
        $cfg = require APP_ROOT . '/config/database.php';
        $tenantCfg = array_merge($cfg['master'], ['dbname' => $dbName]);
        self::$tenant = self::connect($tenantCfg);
    }

    // -------------------------------------------------------
    // Conexión al tenant activo
    // -------------------------------------------------------
    public static function tenant(): PDO
    {
        if (self::$tenant === null) {
            throw new RuntimeException('No hay conexión de tenant establecida. ¿Falta TenantMiddleware?');
        }
        return self::$tenant;
    }

    // -------------------------------------------------------
    // Verificar si hay tenant conectado
    // -------------------------------------------------------
    public static function hasTenant(): bool
    {
        return self::$tenant !== null;
    }

    // -------------------------------------------------------
    // Resetear tenant (al logout)
    // -------------------------------------------------------
    public static function resetTenant(): void
    {
        self::$tenant = null;
    }

    // -------------------------------------------------------
    // Factory de conexión PDO
    // -------------------------------------------------------
    private static function connect(array $cfg): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['dbname'],
            $cfg['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+01:00'",
        ];

        try {
            return new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        } catch (PDOException $e) {
            // No exponer credenciales en mensaje de error
            throw new RuntimeException('Error de conexión a la base de datos: ' . $e->getMessage());
        }
    }
}
