<?php

namespace App\Services;

use App\Core\DB;
use RuntimeException;

/**
 * CalculationService — Núcleo de cálculo de regatas.
 *
 * Implementa las reglas Low Point:
 * - Por manga: tiempo_corregido = round(tiempo_real × rating_aplicado)
 * - Penalizaciones: DNC = N2+1, OCS/DNS/DNF/DSQ/RAF = N1+1
 * - Clasificación final: suma de las 2 mejores si hay >=3 mangas cerradas
 * - Desempate: más primeros, luego más segundos..., última manga, nº vela
 */
class CalculationService
{
    // -------------------------------------------------------
    // CALCULAR UNA MANGA
    // -------------------------------------------------------

    /**
     * Calcular posiciones y puntos de todos los results de una manga.
     *
     * @throws RuntimeException si falta hora_salida o datos inconsistentes.
     */
    public static function calculateHeat(int $heatId): void
    {
        $db = DB::tenant();

        // 1. Obtener heat
        $heat = $db->prepare("SELECT * FROM heats WHERE id=? LIMIT 1");
        $heat->execute([$heatId]);
        $heat = $heat->fetch();
        if (!$heat) throw new RuntimeException("Manga {$heatId} no encontrada.");
        if (!$heat['hora_salida']) throw new RuntimeException("La manga no tiene hora de salida definida.");

        $regattaId  = $heat['regatta_id'];
        $horaSalida = $heat['hora_salida'];

        // 2. N2 = total inscritos en la regata
        $n2Stmt = $db->prepare("SELECT COUNT(*) FROM entries WHERE regatta_id=?");
        $n2Stmt->execute([$regattaId]);
        $N2 = (int)$n2Stmt->fetchColumn();

        // 3. N1 = inscritos con estado != DNC en esta manga (presentados)
        $n1Stmt = $db->prepare(
            "SELECT COUNT(*) FROM results WHERE heat_id=? AND estado_resultado != 'DNC'"
        );
        $n1Stmt->execute([$heatId]);
        $N1 = (int)$n1Stmt->fetchColumn();
        if ($N1 === 0) $N1 = $N2; // fallback

        // 4. Obtener todos los results de esta manga
        $resStmt = $db->prepare(
            "SELECT r.*, e.rating_aplicado
             FROM results r
             JOIN entries e ON r.entry_id = e.id
             WHERE r.heat_id = ?"
        );
        $resStmt->execute([$heatId]);
        $results = $resStmt->fetchAll();

        // 5. Procesar cada result
        $okResults = [];

        foreach ($results as &$res) {
            $estado = $res['estado_resultado'];

            if ($estado === 'OK') {
                if (!$res['hora_llegada']) {
                    // Sin hora de llegada: tratar como DNF (no como error fatal)
                    $res['estado_resultado'] = 'DNF';
                    $res['tiempo_real_seg']      = null;
                    $res['tiempo_corregido_seg'] = null;
                    $res['posicion']             = null;
                    $res['puntos']               = $N1 + 1;
                    continue;
                }

                // Calcular tiempos
                $tsLlegada = strtotime($res['hora_llegada']);
                $tsSalida  = strtotime($horaSalida);
                $tiempoReal = $tsLlegada - $tsSalida;

                if ($tiempoReal <= 0) {
                    throw new RuntimeException(
                        "El barco " . $res['entry_id'] . " tiene hora de llegada anterior a la salida."
                    );
                }

                $tiempoCorregido = (int)round($tiempoReal * (float)$res['rating_aplicado']);

                $res['tiempo_real_seg']      = $tiempoReal;
                $res['tiempo_corregido_seg'] = $tiempoCorregido;
                $res['posicion']             = null; // se asigna después
                $res['puntos']               = null; // se asigna después

                $okResults[] = &$res;

            } elseif ($estado === 'DNC') {
                $res['tiempo_real_seg']      = null;
                $res['tiempo_corregido_seg'] = null;
                $res['posicion']             = null;
                $res['puntos']               = $N2 + 1;

            } else {
                // OCS, DNS, DNF, DSQ, RAF
                $res['tiempo_real_seg']      = null;
                $res['tiempo_corregido_seg'] = null;
                $res['posicion']             = null;
                $res['puntos']               = $N1 + 1;
            }
        }
        unset($res); // romper referencia

        // 6. Ordenar OK por tiempo_corregido_seg ascendente
        usort($okResults, function ($a, $b) {
            return $a['tiempo_corregido_seg'] <=> $b['tiempo_corregido_seg'];
        });

        // 7. Asignar posición y puntos a los OK
        foreach ($okResults as $pos => &$res) {
            $res['posicion'] = $pos + 1;
            $res['puntos']   = $pos + 1; // Low Point: posicion = puntos
        }
        unset($res);

        // 8. Guardar en BD (batch UPDATE)
        $updateStmt = $db->prepare(
            "UPDATE results
             SET estado_resultado=?, tiempo_real_seg=?, tiempo_corregido_seg=?,
                 posicion=?, puntos=?
             WHERE id=?"
        );

        $db->beginTransaction();
        try {
            foreach ($results as $res) {
                $updateStmt->execute([
                    $res['estado_resultado'],
                    $res['tiempo_real_seg'],
                    $res['tiempo_corregido_seg'],
                    $res['posicion'],
                    $res['puntos'] ?? 0,
                    $res['id'],
                ]);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw new RuntimeException('Error guardando resultados: ' . $e->getMessage());
        }
    }

    // -------------------------------------------------------
    // CLASIFICACIÓN FINAL
    // -------------------------------------------------------

    /**
     * Calcular la clasificación final de una regata.
     *
     * @return array  Array de entries ordenadas por posición final, con:
     *                - entry_id, numero_vela, nombre_patron, nombre_proel,
     *                  tipo_nombre, rating_aplicado, interseries
     *                - puntos_por_manga: [heat_id => puntos]
     *                - mangas_que_puntuan: [heat_id, ...]
     *                - total_puntos: float
     *                - posicion_final: int
     *                - tiebreak_positions: [1, 1, 2, ...] (conteo de posiciones en mangas que puntúan)
     *                - ultima_manga_puntos: float (para desempate)
     */
    public static function calculateFinalStandings(int $regattaId): array
    {
        $db = DB::tenant();

        // 1. Mangas cerradas, ordenadas
        $heatsStmt = $db->prepare(
            "SELECT * FROM heats
             WHERE regatta_id=? AND estado='cerrada'
             ORDER BY numero_manga ASC"
        );
        $heatsStmt->execute([$regattaId]);
        $closedHeats = $heatsStmt->fetchAll();
        $mangasDisputadas = count($closedHeats);

        // IDs de mangas cerradas
        $closedHeatIds = array_column($closedHeats, 'id');

        // 2. Obtener todas las entries inscritas
        $entriesStmt = $db->prepare(
            "SELECT e.*, b.numero_vela, b.nombre_patron, b.nombre_proel,
                    bt.nombre AS tipo_nombre
             FROM entries e
             JOIN boats b ON e.boat_id = b.id
             JOIN boat_types bt ON b.boat_type_id = bt.id
             WHERE e.regatta_id = ?
             ORDER BY b.numero_vela"
        );
        $entriesStmt->execute([$regattaId]);
        $entries = $entriesStmt->fetchAll();

        if (!$entries || !$closedHeats) return [];

        // 3. Obtener resultados de todas las mangas cerradas
        if (empty($closedHeatIds)) return array_map(function($e) {
            return array_merge($e, ['total_puntos' => 0, 'posicion_final' => 0]);
        }, $entries);

        $placeholders = implode(',', array_fill(0, count($closedHeatIds), '?'));
        $resultsStmt  = $db->prepare(
            "SELECT r.heat_id, r.entry_id, r.puntos, r.posicion
             FROM results r
             WHERE r.heat_id IN ({$placeholders})"
        );
        $resultsStmt->execute($closedHeatIds);
        $allResults = $resultsStmt->fetchAll();

        // Indexar por entry_id => [heat_id => [puntos, posicion]]
        $resultsByEntry = [];
        foreach ($allResults as $res) {
            $resultsByEntry[$res['entry_id']][$res['heat_id']] = [
                'puntos'  => (float)$res['puntos'],
                'posicion'=> $res['posicion'] ? (int)$res['posicion'] : null,
            ];
        }

        // 4. Calcular total y mangas que puntúan por entry
        $standings = [];
        foreach ($entries as $entry) {
            $entryId     = $entry['id'];
            $puntosManga = []; // heat_id => puntos (de mangas cerradas)

            foreach ($closedHeatIds as $hid) {
                $pts = $resultsByEntry[$entryId][$hid]['puntos'] ?? null;
                if ($pts === null) {
                    // No hay result para esta manga → DNC automático
                    // Calcular N2 para esta manga
                    $n2 = count($entries);
                    $pts = $n2 + 1;
                }
                $puntosManga[$hid] = $pts;
            }

            // Determinar mangas que puntúan
            if ($mangasDisputadas >= 3) {
                // Seleccionar las 2 MEJORES (menores puntos)
                $sorted = $puntosManga;
                asort($sorted); // ascendente por puntos
                $mangasQuePuntuan = array_keys(array_slice($sorted, 0, 2, true));
            } else {
                $mangasQuePuntuan = $closedHeatIds;
            }

            $totalPuntos = 0.0;
            foreach ($mangasQuePuntuan as $hid) {
                $totalPuntos += $puntosManga[$hid];
            }

            // Conteo de posiciones en mangas que puntúan (para desempate)
            $posicionesConteo = []; // posicion => count
            foreach ($mangasQuePuntuan as $hid) {
                $pos = $resultsByEntry[$entryId][$hid]['posicion'] ?? null;
                if ($pos !== null) {
                    $posicionesConteo[$pos] = ($posicionesConteo[$pos] ?? 0) + 1;
                }
            }
            ksort($posicionesConteo);

            // Puntos en última manga cerrada (para desempate final)
            $lastHeatId     = end($closedHeatIds);
            $ultimaMangaPts = $puntosManga[$lastHeatId] ?? 999;

            $standings[] = array_merge($entry, [
                'puntos_por_manga'    => $puntosManga,
                'mangas_que_puntuan'  => $mangasQuePuntuan,
                'total_puntos'        => $totalPuntos,
                'posiciones_conteo'   => $posicionesConteo,
                'ultima_manga_puntos' => $ultimaMangaPts,
                'posicion_final'      => 0, // se asigna después
            ]);
        }

        // 5. Ordenar standings (Low Point: menor total gana)
        usort($standings, function ($a, $b) {
            // Criterio 1: menor total
            $diff = $a['total_puntos'] <=> $b['total_puntos'];
            if ($diff !== 0) return $diff;

            // Criterio 2: más primeros puestos → luego más segundos → ...
            // Comparación lexicográfica de conteo de posiciones
            $maxPos = max(
                empty($a['posiciones_conteo']) ? [0] : array_keys($a['posiciones_conteo']),
                empty($b['posiciones_conteo']) ? [0] : array_keys($b['posiciones_conteo'])
            );
            $maxPos = max(array_merge(
                array_keys($a['posiciones_conteo']),
                array_keys($b['posiciones_conteo']),
                [1]
            ));
            for ($pos = 1; $pos <= $maxPos; $pos++) {
                $cntA = $a['posiciones_conteo'][$pos] ?? 0;
                $cntB = $b['posiciones_conteo'][$pos] ?? 0;
                if ($cntA !== $cntB) return $cntB <=> $cntA; // más posiciones gana
            }

            // Criterio 3: mejor resultado en última manga disputada
            $diff = $a['ultima_manga_puntos'] <=> $b['ultima_manga_puntos'];
            if ($diff !== 0) return $diff;

            // Criterio 4: nº de vela ascendente (alfanumérico)
            return strnatcasecmp($a['numero_vela'], $b['numero_vela']);
        });

        // 6. Asignar posición final
        foreach ($standings as $i => &$s) {
            $s['posicion_final'] = $i + 1;
        }
        unset($s);

        return $standings;
    }

    // -------------------------------------------------------
    // Helpers públicos
    // -------------------------------------------------------

    /**
     * Obtener info básica de mangas cerradas para display.
     */
    public static function getClosedHeats(int $regattaId): array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT * FROM heats WHERE regatta_id=? AND estado='cerrada' ORDER BY numero_manga"
        );
        $stmt->execute([$regattaId]);
        return $stmt->fetchAll();
    }
}
