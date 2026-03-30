<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};

class EntryController
{
    public function index(array $p): void
    {
        $regattaId = (int)$p['id'];
        $regatta   = $this->getRegatta($regattaId);

        $entries = DB::tenant()->prepare(
            "SELECT e.*, b.numero_vela, b.nombre_patron, b.nombre_proel, b.club,
                    b.nombre_barco, bt.nombre AS tipo_nombre
             FROM entries e
             JOIN boats b ON e.boat_id = b.id
             JOIN boat_types bt ON b.boat_type_id = bt.id
             WHERE e.regatta_id = ?
             ORDER BY b.numero_vela"
        );
        $entries->execute([$regattaId]);

        // Barcos disponibles (no inscritos ya)
        $available = DB::tenant()->prepare(
            "SELECT b.*, bt.nombre AS tipo_nombre, bt.rating AS tipo_rating
             FROM boats b JOIN boat_types bt ON b.boat_type_id=bt.id
             WHERE b.activo=1
               AND b.id NOT IN (SELECT boat_id FROM entries WHERE regatta_id=?)
             ORDER BY b.numero_vela"
        );
        $available->execute([$regattaId]);

        View::render('entries/index', [
            'title'     => 'Inscripciones — ' . $regatta['nombre'],
            'regatta'   => $regatta,
            'entries'   => $entries->fetchAll(),
            'available' => $available->fetchAll(),
        ]);
    }

    public function store(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $regatta   = $this->getRegatta($regattaId);

        if ($regatta['estado'] === 'cerrada') {
            Session::flash('error', 'No se pueden añadir inscripciones a una regata cerrada.');
            View::redirect('/regatas/' . $regattaId . '/inscripciones');
        }

        $boatId       = Request::postInt('boat_id');
        $ratingApl    = Request::postFloat('rating_aplicado');
        $interseries  = Request::post('interseries') ? 1 : 0;
        $estadoInscr  = Request::postStr('estado_inscripcion') ?: 'provisional';

        if (!$boatId || $ratingApl <= 0) {
            Session::flash('error', 'Datos de inscripción no válidos.');
            View::redirect('/regatas/' . $regattaId . '/inscripciones');
        }

        try {
            DB::tenant()->prepare(
                "INSERT INTO entries (regatta_id, boat_id, rating_aplicado, interseries, estado_inscripcion)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([$regattaId, $boatId, $ratingApl, $interseries, $estadoInscr]);

            // Crear automáticamente los registros result para todas las mangas existentes
            $this->createResultsForEntry(
                (int)DB::tenant()->lastInsertId(),
                $regattaId
            );

            Session::flash('success', 'Barco inscrito correctamente.');
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                Session::flash('error', 'Este barco ya está inscrito en la regata.');
            } else {
                Session::flash('error', 'Error: ' . $e->getMessage());
            }
        }
        View::redirect('/regatas/' . $regattaId . '/inscripciones');
    }

    public function destroy(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $entryId   = (int)$p['eid'];

        // Solo eliminar si no hay resultados que no sean DNC
        $nonDnc = DB::tenant()->prepare(
            "SELECT COUNT(*) FROM results WHERE entry_id=? AND estado_resultado != 'DNC'"
        );
        $nonDnc->execute([$entryId]);
        if ($nonDnc->fetchColumn() > 0) {
            Session::flash('error', 'No se puede eliminar una inscripción con resultados registrados.');
            View::redirect('/regatas/' . $regattaId . '/inscripciones');
        }

        DB::tenant()->prepare("DELETE FROM entries WHERE id=? AND regatta_id=?")->execute([$entryId, $regattaId]);
        Session::flash('success', 'Inscripción eliminada.');
        View::redirect('/regatas/' . $regattaId . '/inscripciones');
    }

    public function updateRating(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $entryId   = (int)$p['eid'];
        $rating    = Request::postFloat('rating_aplicado');

        if ($rating > 0) {
            DB::tenant()->prepare(
                "UPDATE entries SET rating_aplicado=? WHERE id=? AND regatta_id=?"
            )->execute([$rating, $entryId, $regattaId]);
            Session::flash('success', 'Rating actualizado.');
        }
        View::redirect('/regatas/' . $regattaId . '/inscripciones');
    }

    // -------------------------------------------------------
    private function createResultsForEntry(int $entryId, int $regattaId): void
    {
        $heats = DB::tenant()->prepare(
            "SELECT id FROM heats WHERE regatta_id=?"
        );
        $heats->execute([$regattaId]);
        $db = DB::tenant();
        foreach ($heats->fetchAll() as $heat) {
            try {
                $db->prepare(
                    "INSERT IGNORE INTO results (heat_id, entry_id, estado_resultado) VALUES (?, ?, 'DNC')"
                )->execute([$heat['id'], $entryId]);
            } catch (\PDOException) {}
        }
    }

    private function getRegatta(int $id): array
    {
        $stmt = DB::tenant()->prepare("SELECT * FROM regattas WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r) {
            Session::flash('error', 'Regata no encontrada.');
            View::redirect('/regatas');
        }
        return $r;
    }
}
