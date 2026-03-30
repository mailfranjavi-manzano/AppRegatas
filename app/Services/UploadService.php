<?php

namespace App\Services;

use RuntimeException;

/**
 * UploadService — Gestión segura de uploads de imágenes.
 *
 * Guarda imágenes en storage/clubs/{slug}/{contexto}/
 * Fuera del directorio public/ por seguridad.
 */
class UploadService
{
    /**
     * Subir imagen de logo del club.
     *
     * @param  array  $file    Elemento de $_FILES
     * @param  string $slug    Slug del club
     * @return string          Ruta relativa guardada en BD (clubs/{slug}/logo.ext)
     */
    public static function uploadClubLogo(array $file, string $slug): string
    {
        return self::upload($file, $slug, 'logo');
    }

    /**
     * Subir foto de barco.
     *
     * @param  array  $file    Elemento de $_FILES
     * @param  string $slug    Slug del club
     * @return string          Ruta relativa (clubs/{slug}/boats/uuid.ext)
     */
    public static function uploadBoatPhoto(array $file, string $slug): string
    {
        return self::upload($file, $slug, 'boats');
    }

    // -------------------------------------------------------
    // Core upload
    // -------------------------------------------------------

    private static function upload(array $file, string $slug, string $context): string
    {
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error en la subida del archivo: código ' . ($file['error'] ?? 'desconocido'));
        }

        // Validar tamaño
        $maxBytes = UPLOAD_MAX_MB * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            throw new RuntimeException("La imagen supera el tamaño máximo de " . UPLOAD_MAX_MB . " MB.");
        }

        // Validar MIME real (no confiar en $_FILES['type'])
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($file['tmp_name']);
        if (!in_array($mimeReal, ALLOWED_IMAGE_MIMES, true)) {
            throw new RuntimeException("Tipo de archivo no permitido. Solo se aceptan imágenes JPG, PNG o WebP.");
        }

        // Determinar extensión desde MIME real
        $ext = match($mimeReal) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        };

        // Nombre de archivo aleatorio (evitar path traversal y colisiones)
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;

        // Directorio destino
        $dir = UPLOAD_PATH . '/' . $slug . '/' . $context;
        if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
            throw new RuntimeException("No se pudo crear el directorio de uploads.");
        }

        $destPath = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new RuntimeException("Error al guardar el archivo.");
        }

        // Retornar ruta relativa (para guardar en BD y servir via endpoint)
        return $slug . '/' . $context . '/' . $filename;
    }

    /**
     * Eliminar un archivo de upload (borrado físico al actualizar imagen).
     */
    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) return;
        $fullPath = UPLOAD_PATH . '/' . $relativePath;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }
}
