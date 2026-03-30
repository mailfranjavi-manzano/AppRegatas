<?php

namespace App\Controllers;

use App\Core\{View, DB, Session};

class DashboardController
{
    public function index(array $p): void
    {
        $db = DB::tenant();

        // Estadísticas básicas
        $numBarcos   = (int)$db->query("SELECT COUNT(*) FROM boats WHERE activo=1")->fetchColumn();
        $numRegatas  = (int)$db->query("SELECT COUNT(*) FROM regattas")->fetchColumn();
        $numTipos    = (int)$db->query("SELECT COUNT(*) FROM boat_types WHERE activo=1")->fetchColumn();

        // Regatas activas (publicadas o borradores)
        $activeRegattas = $db->query(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM entries e WHERE e.regatta_id=r.id) AS num_inscritos,
                    (SELECT COUNT(*) FROM heats h WHERE h.regatta_id=r.id AND h.estado='cerrada') AS mangas_cerradas,
                    (SELECT COUNT(*) FROM heats h WHERE h.regatta_id=r.id) AS total_mangas
             FROM regattas r
             WHERE r.estado != 'cerrada'
             ORDER BY r.fecha_inicio DESC
             LIMIT 5"
        )->fetchAll();

        // Últimas regatas cerradas
        $closedRegattas = $db->query(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM entries e WHERE e.regatta_id=r.id) AS num_inscritos
             FROM regattas r
             WHERE r.estado = 'cerrada'
             ORDER BY r.fecha_inicio DESC
             LIMIT 3"
        )->fetchAll();

        View::render('dashboard/index', [
            'title'          => 'Dashboard',
            'numBarcos'      => $numBarcos,
            'numRegatas'     => $numRegatas,
            'numTipos'       => $numTipos,
            'activeRegattas' => $activeRegattas,
            'closedRegattas' => $closedRegattas,
        ]);
    }
}
