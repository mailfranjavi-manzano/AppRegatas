<?php

namespace App\Services;

use App\Core\DB;
use PDO;
use RuntimeException;

/**
 * TenantService — Gestión de tenants (clubs).
 *
 * Responsabilidades:
 * - Listar clubs activos (para dropdown de login/registro)
 * - Resolver tenant por ID (obtener db_name seguro desde master)
 * - Crear nueva BD de tenant y aplicar schema
 * - CRUD de clubs (super-admin)
 */
class TenantService
{
    // -------------------------------------------------------
    // Consultas de clubs
    // -------------------------------------------------------

    /** Todos los clubs activos (para dropdown de login). */
    public static function getActiveClubs(): array
    {
        $stmt = DB::master()->query(
            "SELECT id, nombre, slug FROM clubs WHERE activo = 1 ORDER BY nombre"
        );
        return $stmt->fetchAll();
    }

    /** Todos los clubs (para panel super-admin). */
    public static function getAllClubs(): array
    {
        $stmt = DB::master()->query(
            "SELECT * FROM clubs ORDER BY nombre"
        );
        return $stmt->fetchAll();
    }

    /** Obtener club por ID (valida que existe). */
    public static function getById(int $id): ?array
    {
        $stmt = DB::master()->prepare(
            "SELECT * FROM clubs WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Obtener club por slug. */
    public static function getBySlug(string $slug): ?array
    {
        $stmt = DB::master()->prepare(
            "SELECT * FROM clubs WHERE slug = ? LIMIT 1"
        );
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Resolver tenant por club_id.
     * Retorna el club si existe y está activo; null si no.
     * IMPORTANTE: db_name se obtiene de la BD, nunca de user-input.
     */
    public static function resolve(int $clubId): ?array
    {
        $stmt = DB::master()->prepare(
            "SELECT * FROM clubs WHERE id = ? AND activo = 1 LIMIT 1"
        );
        $stmt->execute([$clubId]);
        return $stmt->fetch() ?: null;
    }

    // -------------------------------------------------------
    // Crear nuevo tenant (super-admin)
    // -------------------------------------------------------

    /**
     * Crear un club: registrar en master + crear BD + aplicar schema.
     *
     * @throws RuntimeException si el slug ya existe o hay error de BD.
     */
    public static function createClub(
        string $nombre,
        string $slug,
        array  $smtp = []
    ): int {
        $slug   = self::sanitizeSlug($slug);
        $dbName = 'appregatas_club_' . str_replace('-', '_', $slug);

        // Verificar unicidad
        $stmt = DB::master()->prepare("SELECT id FROM clubs WHERE slug = ? OR db_name = ? LIMIT 1");
        $stmt->execute([$slug, $dbName]);
        if ($stmt->fetch()) {
            throw new RuntimeException("Ya existe un club con ese slug: {$slug}");
        }

        $master = DB::master();
        $master->beginTransaction();
        try {
            // 1. Crear la base de datos MySQL para el tenant
            // db_name es sanitizado y no proviene de user-input directo
            $master->exec("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            // 2. Insertar en clubs
            $stmt = $master->prepare(
                "INSERT INTO clubs (nombre, slug, db_name, smtp_host, smtp_user, smtp_pass, smtp_port, smtp_from, smtp_name)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $nombre,
                $slug,
                $dbName,
                $smtp['host']      ?? null,
                $smtp['user']      ?? null,
                $smtp['pass']      ?? null,
                (int)($smtp['port'] ?? 587),
                $smtp['from']      ?? null,
                $smtp['from_name'] ?? null,
            ]);
            $clubId = (int)$master->lastInsertId();

            // 3. Aplicar schema al tenant
            self::applyTenantSchema($dbName);

            $master->commit();
            return $clubId;
        } catch (\Throwable $e) {
            $master->rollBack();
            // Intentar limpiar la BD si se creó
            try { $master->exec("DROP DATABASE IF EXISTS `{$dbName}`"); } catch (\Throwable) {}
            throw new RuntimeException('Error creando el club: ' . $e->getMessage());
        }
    }

    /** Activar/desactivar club. */
    public static function toggleActivo(int $id): void
    {
        DB::master()->prepare("UPDATE clubs SET activo = NOT activo WHERE id = ?")->execute([$id]);
    }

    /** Actualizar datos del club. */
    public static function updateClub(int $id, array $data): void
    {
        $stmt = DB::master()->prepare(
            "UPDATE clubs SET nombre=?, smtp_host=?, smtp_user=?, smtp_pass=?, smtp_port=?, smtp_from=?, smtp_name=?
             WHERE id=?"
        );
        $stmt->execute([
            $data['nombre'],
            $data['smtp_host']    ?? null,
            $data['smtp_user']    ?? null,
            $data['smtp_pass']    ?? null,
            (int)($data['smtp_port'] ?? 587),
            $data['smtp_from']    ?? null,
            $data['smtp_name']    ?? null,
            $id,
        ]);
    }

    /** Actualizar logo del club. */
    public static function updateLogo(int $id, string $logoPath): void
    {
        DB::master()->prepare("UPDATE clubs SET logo_path=? WHERE id=?")->execute([$logoPath, $id]);
    }

    // -------------------------------------------------------
    // Aplicar schema tenant
    // -------------------------------------------------------

    private static function applyTenantSchema(string $dbName): void
    {
        $schemaFile = APP_ROOT . '/sql/tenant_schema.sql';
        if (!file_exists($schemaFile)) {
            throw new RuntimeException('tenant_schema.sql no encontrado.');
        }

        // Conectar temporalmente al nuevo tenant
        $cfg = require APP_ROOT . '/config/database.php';
        $tenantCfg = array_merge($cfg['master'], ['dbname' => $dbName]);

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $tenantCfg['host'],
            $tenantCfg['port'],
            $dbName
        );
        $pdo = new PDO($dsn, $tenantCfg['user'], $tenantCfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // Ejecutar el schema (múltiples statements)
        $sql = file_get_contents($schemaFile);
        // Eliminar comentarios de línea y bloques -- ... (ya incluidos en schema)
        $pdo->exec($sql);
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    public static function sanitizeSlug(string $slug): string
    {
        $slug = mb_strtolower(trim($slug));
        // Transliterar acentos
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug) ?: $slug;
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}
