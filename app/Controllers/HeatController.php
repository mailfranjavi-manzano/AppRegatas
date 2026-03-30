<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};
use App\Services\CalculationService;

class HeatController
{
    public function show(array $p): void
    {
        $regattaId = (int)$p['id'];
        $num       = (int)$p['num'];

        $regatta = $this->getRegatta($regattaId);
        $heat    = $this->getHeat($regattaId, $num);

        // Cargar inscripciones con sus resultados en esta manga
        $results = DB::tenant()->prepare(
            "SELECT r.*, e.rating_aplicado, e.interseries,
                    b.numero_vela, b.nombre_patron, b.nombre_proel,
                    b.nombre_barco, bt.nombre AS tipo_nombre
             FROM results r
             JOIN entries e ON r.entry_id = e.id
             JOIN boats b ON e.boat_id = b.id
             JOIN boat_types bt ON b.boat_type_id = bt.id
             WHERE r.heat_id = ?
             ORDER BY
               CASE r.estado_resultado WHEN 'OK' THEN 0 ELSE 1 END,
               r.posicion ASC,
               b.numero_vela ASC"
        );
        $results->execute([$heat['id']]);

        // Navegación entre mangas
        $allHeats = DB::tenant()->prepare(
            "SELECT id, numero_manga, estado FROM heats WHERE regatta_id=? ORDER BY numero_manga"
        );
        $allHeats->execute([$regattaId]);

        View::render('heats/show', [
            'title'    => 'Manga ' . $num . ' — ' . $regatta['nombre'],
            'regatta'  => $regatta,
            'heat'     => $heat,
            'results'  => $results->fetchAll(),
            'allHeats' => $allHeats->fetchAll(),
        ]);
    }

    public function setSalida(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $num       = (int)$p['num'];
        $heat      = $this->getHeat($regattaId, $num);

        if ($heat['estado'] === 'cerrada') {
            Session::flash('error', 'La manga está cerrada. Reabrirla primero (rol admin).');
            View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
        }

        $horaSalida = Request::postStr('hora_salida');
        if (!$horaSalida) {
            Session::flash('error', 'La hora de salida es obligatoria.');
            View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
        }

        // Validar formato
        try {
            $dt = new \DateTime($horaSalida);
            $horaSalida = $dt->format('Y-m-d H:i:s');
        } catch (\Exception) {
            Session::flash('error', 'Formato de hora de salida no válido.');
            View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
        }

        DB::tenant()->prepare(
            "UPDATE heats SET hora_salida=? WHERE id=?"
        )->execute([$horaSalida, $heat['id']]);

        // Si no hay resultados aún, crear para todos los inscritos
        $existing = DB::tenant()->prepare(
            "SELECT COUNT(*) FROM results WHERE heat_id=?"
        );
        $existing->execute([$heat['id']]);
        if ($existing->fetchColumn() == 0) {
            $this->createResultsForAllEntries($heat['id'], $regattaId);
        }

        Session::flash('success', 'Hora de salida guardada.');
        View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
    }

    public function calculate(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $num       = (int)$p['num'];
        $heat      = $this->getHeat($regattaId, $num);

        if (!$heat['hora_salida']) {
            Session::flash('error', 'Define la hora de salida antes de calcular.');
            View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
        }

        try {
            CalculationService::calculateHeat($heat['id']);
            Session::flash('success', 'Manga calculada correctamente.');
        } catch (\RuntimeException $e) {
            Session::flash('error', 'Error al calcular: ' . $e->getMessage());
        }

        View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
    }

    public function close(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $num       = (int)$p['num'];
        $heat      = $this->getHeat($regattaId, $num);

        if (!$heat['hora_salida']) {
            Session::flash('error', 'No se puede cerrar una manga sin hora de salida.');
            View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
        }

        // Calcular antes de cerrar (por si hay cambios)
        try {
            CalculationService::calculateHeat($heat['id']);
        } catch (\RuntimeException $e) {
            Session::flash('error', 'Error al calcular antes de cerrar: ' . $e->getMessage());
            View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
        }

        DB::tenant()->prepare(
            "UPDATE heats SET estado='cerrada' WHERE id=?"
        )->execute([$heat['id']]);

        Session::flash('success', 'Manga ' . $num . ' cerrada correctamente.');
        View::redirect('/regatas/' . $regattaId);
    }

    public function reopen(array $p): void
    {
        Request::verifyCsrf();
        $regattaId = (int)$p['id'];
        $num       = (int)$p['num'];
        $heat      = $this->getHeat($regattaId, $num);

        DB::tenant()->prepare(
            "UPDATE heats SET estado='abierta' WHERE id=?"
        )->execute([$heat['id']]);

        Session::flash('info', 'Manga ' . $num . ' reabierta.');
        View::redirect('/regatas/' . $regattaId . '/mangas/' . $num);
    }

    // -------------------------------------------------------
    private function createResultsForAllEntries(int $heatId, int $regattaId): void
    {
        $entries = DB::tenant()->prepare(
            "SELECT id FROM entries WHERE regatta_id=?"
        );
        $entries->execute([$regattaId]);
        $db = DB::tenant();
        foreach ($entries->fetchAll() as $entry) {
            try {
                $db->prepare(
                    "INSERT IGNORE INTO results (heat_id, entry_id, estado_resultado) VALUES (?, ?, 'DNC')"
                )->execute([$heatId, $entry['id']]);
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

    private function getHeat(int $regattaId, int $num): array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT * FROM heats WHERE regatta_id=? AND numero_manga=? LIMIT 1"
        );
        $stmt->execute([$regattaId, $num]);
        $h = $stmt->fetch();
        if (!$h) {
            Session::flash('error', 'Manga no encontrada.');
            View::redirect('/regatas/' . $regattaId);
        }
        return $h;
    }
}
