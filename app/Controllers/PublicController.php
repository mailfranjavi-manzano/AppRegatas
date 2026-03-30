<?php

namespace App\Controllers;

use App\Core\{View, DB};
use App\Services\{TenantService, CalculationService};

class PublicController
{
    /**
     * Página pública de resultados de una regata (sin auth).
     * Requiere que regatta.resultados_publicos = 1.
     */
    public function regata(array $p): void
    {
        $regattaId = (int)$p['id'];

        // Necesitamos saber a qué tenant pertenece esta regata.
        // La URL pública incluye el club_slug como parámetro ?club=slug
        $clubSlug = \App\Core\Request::get('club', '');

        if (!$clubSlug) {
            // Sin slug, buscar el club en todos los tenants activos (fallback)
            $this->renderNotFound();
        }

        $club = TenantService::getBySlug($clubSlug);
        if (!$club || !$club['activo']) {
            $this->renderNotFound();
        }

        DB::connectTenant($club['db_name']);

        $stmt = DB::tenant()->prepare(
            "SELECT * FROM regattas WHERE id=? AND resultados_publicos=1 LIMIT 1"
        );
        $stmt->execute([$regattaId]);
        $regatta = $stmt->fetch();

        if (!$regatta) {
            $this->renderNotFound();
        }

        $standings   = CalculationService::calculateFinalStandings($regattaId);
        $closedHeats = CalculationService::getClosedHeats($regattaId);
        $allHeats    = DB::tenant()->prepare(
            "SELECT * FROM heats WHERE regatta_id=? ORDER BY numero_manga"
        );
        $allHeats->execute([$regattaId]);

        View::render('public/regata', [
            'title'       => $regatta['nombre'] . ' — Resultados',
            'regatta'     => $regatta,
            'club'        => $club,
            'standings'   => $standings,
            'closedHeats' => $closedHeats,
            'allHeats'    => $allHeats->fetchAll(),
        ], 'public');
    }

    /**
     * Servir imágenes de uploads de forma segura (fuera de public/).
     */
    public function serveImage(array $p): void
    {
        // El path viene en params pero también puede llegar como parte de la URL
        // Ejemplo: /uploads/nautic/boats/abc123.jpg
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $path = preg_replace('#^.*/uploads/#', '', $uri);
        $path = ltrim($path, '/');

        // Seguridad: no permitir path traversal
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            http_response_code(403);
            exit;
        }

        $fullPath = UPLOAD_PATH . '/' . $path;
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            http_response_code(404);
            exit;
        }

        // Verificar que sea una imagen
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($fullPath);
        if (!in_array($mime, ALLOWED_IMAGE_MIMES, true)) {
            http_response_code(403);
            exit;
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: public, max-age=86400');
        readfile($fullPath);
        exit;
    }

    private function renderNotFound(): never
    {
        http_response_code(404);
        View::render('errors/404', ['uri' => 'resultados públicos'], 'none');
        exit;
    }
}
