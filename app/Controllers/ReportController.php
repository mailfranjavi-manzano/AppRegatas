<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};
use App\Services\CalculationService;

class ReportController
{
    // -------------------------------------------------------
    // Reporte de manga individual
    // -------------------------------------------------------
    public function heat(array $p): void
    {
        $regattaId = (int)$p['id'];
        $heatId    = (int)$p['hid'];

        $regatta = $this->getRegatta($regattaId);
        $heat    = $this->getHeat($heatId, $regattaId);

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
        $results->execute([$heatId]);

        View::render('reports/heat', [
            'title'   => 'Reporte Manga ' . $heat['numero_manga'] . ' — ' . $regatta['nombre'],
            'regatta' => $regatta,
            'heat'    => $heat,
            'results' => $results->fetchAll(),
        ]);
    }

    // -------------------------------------------------------
    // Clasificación final
    // -------------------------------------------------------
    public function standings(array $p): void
    {
        $regattaId = (int)$p['id'];
        $regatta   = $this->getRegatta($regattaId);

        $standings    = CalculationService::calculateFinalStandings($regattaId);
        $closedHeats  = CalculationService::getClosedHeats($regattaId);
        $allHeats     = DB::tenant()->prepare(
            "SELECT * FROM heats WHERE regatta_id=? ORDER BY numero_manga"
        );
        $allHeats->execute([$regattaId]);

        View::render('reports/standings', [
            'title'       => 'Clasificación — ' . $regatta['nombre'],
            'regatta'     => $regatta,
            'standings'   => $standings,
            'closedHeats' => $closedHeats,
            'allHeats'    => $allHeats->fetchAll(),
        ]);
    }

    // -------------------------------------------------------
    // Export CSV — Manga
    // -------------------------------------------------------
    public function exportHeatCsv(array $p): void
    {
        $regattaId = (int)$p['id'];
        $heatId    = (int)$p['hid'];

        $regatta = $this->getRegatta($regattaId);
        $heat    = $this->getHeat($heatId, $regattaId);

        $results = DB::tenant()->prepare(
            "SELECT r.posicion, b.numero_vela, b.nombre_patron, b.nombre_proel,
                    bt.nombre AS tipo_nombre, e.rating_aplicado,
                    r.estado_resultado, r.hora_llegada,
                    r.tiempo_real_seg, r.tiempo_corregido_seg, r.puntos
             FROM results r
             JOIN entries e ON r.entry_id = e.id
             JOIN boats b ON e.boat_id = b.id
             JOIN boat_types bt ON b.boat_type_id = bt.id
             WHERE r.heat_id = ?
             ORDER BY
               CASE r.estado_resultado WHEN 'OK' THEN 0 ELSE 1 END,
               r.posicion ASC, b.numero_vela ASC"
        );
        $results->execute([$heatId]);

        $filename = 'manga_' . $heat['numero_manga'] . '_' . date('Ymd') . '.csv';
        $this->sendCsvHeaders($filename);

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

        fputcsv($out, [
            'Pos.', 'Nº Vela', 'Patrón', 'Proel', 'Tipo', 'Rating',
            'Estado', 'Hora Llegada', 'Tiempo Real', 'Tiempo Corregido', 'Puntos',
        ], ';');

        foreach ($results->fetchAll() as $r) {
            fputcsv($out, [
                $r['posicion'] ?? '',
                $r['numero_vela'],
                $r['nombre_patron'],
                $r['nombre_proel'],
                $r['tipo_nombre'],
                number_format($r['rating_aplicado'], 3),
                $r['estado_resultado'],
                $r['hora_llegada'] ? format_datetime($r['hora_llegada'], 'H:i:s') : '',
                format_seconds($r['tiempo_real_seg']),
                format_seconds($r['tiempo_corregido_seg']),
                number_format($r['puntos'], 2),
            ], ';');
        }
        fclose($out);
        exit;
    }

    // -------------------------------------------------------
    // Export CSV — Clasificación final
    // -------------------------------------------------------
    public function exportStandingsCsv(array $p): void
    {
        $regattaId = (int)$p['id'];
        $regatta   = $this->getRegatta($regattaId);

        $standings   = CalculationService::calculateFinalStandings($regattaId);
        $closedHeats = CalculationService::getClosedHeats($regattaId);

        $filename = 'clasificacion_' . date('Ymd') . '.csv';
        $this->sendCsvHeaders($filename);

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Cabecera
        $headers = ['Pos.', 'Nº Vela', 'Patrón', 'Proel', 'Tipo', 'Rating'];
        foreach ($closedHeats as $h) {
            $headers[] = 'M' . $h['numero_manga'];
        }
        $headers[] = 'TOTAL';
        fputcsv($out, $headers, ';');

        foreach ($standings as $s) {
            $row = [
                $s['posicion_final'],
                $s['numero_vela'],
                $s['nombre_patron'],
                $s['nombre_proel'],
                $s['tipo_nombre'],
                number_format($s['rating_aplicado'], 3),
            ];
            foreach ($closedHeats as $h) {
                $pts = $s['puntos_por_manga'][$h['id']] ?? '';
                $puntua = in_array($h['id'], $s['mangas_que_puntuan']);
                $row[] = $pts !== '' ? number_format($pts, 0) . ($puntua ? '' : '*') : '';
            }
            $row[] = number_format($s['total_puntos'], 0);
            fputcsv($out, $row, ';');
        }

        fputcsv($out, ['* manga descartada (no puntúa en el total)'], ';');
        fclose($out);
        exit;
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------
    private function sendCsvHeaders(string $filename): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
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

    private function getHeat(int $heatId, int $regattaId): array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT * FROM heats WHERE id=? AND regatta_id=? LIMIT 1"
        );
        $stmt->execute([$heatId, $regattaId]);
        $h = $stmt->fetch();
        if (!$h) {
            Session::flash('error', 'Manga no encontrada.');
            View::redirect('/regatas/' . $regattaId);
        }
        return $h;
    }
}
