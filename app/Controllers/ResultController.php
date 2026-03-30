<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};

class ResultController
{
    /**
     * Actualizar estado y hora de llegada de un result.
     * Llamado por AJAX o formulario desde la pantalla de manga.
     */
    public function update(array $p): void
    {
        Request::verifyCsrf();
        $resultId = (int)$p['id'];

        // Verificar que el result pertenece al tenant (seguridad)
        $result = $this->findOrFail($resultId);
        $heat   = $this->getHeat($result['heat_id']);

        if ($heat['estado'] === 'cerrada') {
            $this->respond(false, 'La manga está cerrada.');
        }

        $estado     = Request::postStr('estado_resultado');
        $horaLlegada = Request::postStr('hora_llegada');
        $comentarios = Request::postStr('comentarios');

        $validStates = ['OK','DNC','OCS','DNS','DNF','DSQ','RAF'];
        if (!in_array($estado, $validStates)) {
            $this->respond(false, 'Estado no válido.');
        }

        // Si estado != OK, limpiar hora de llegada
        if ($estado !== 'OK') {
            $horaLlegada = null;
        } else {
            // Validar hora_llegada
            if (!$horaLlegada) {
                $this->respond(false, 'Hora de llegada requerida para estado OK.');
            }
            try {
                $dt = new \DateTime($horaLlegada);
                $horaLlegada = $dt->format('Y-m-d H:i:s');
            } catch (\Exception) {
                $this->respond(false, 'Formato de hora de llegada no válido.');
            }

            // Validar que hora_llegada > hora_salida
            if ($heat['hora_salida'] && $horaLlegada <= $heat['hora_salida']) {
                $this->respond(false, 'La hora de llegada debe ser posterior a la salida (' . format_datetime($heat['hora_salida']) . ').');
            }
        }

        DB::tenant()->prepare(
            "UPDATE results
             SET estado_resultado=?, hora_llegada=?, comentarios=?,
                 tiempo_real_seg=NULL, tiempo_corregido_seg=NULL, posicion=NULL, puntos=0
             WHERE id=?"
        )->execute([$estado, $horaLlegada, $comentarios ?: null, $resultId]);

        $this->respond(true, 'Guardado.');
    }

    // -------------------------------------------------------
    private function respond(bool $ok, string $msg): never
    {
        if (Request::isAjax()) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => $ok, 'msg' => $msg]);
        } else {
            if (!$ok) Session::flash('error', $msg);
            // Redirigir al referrer o al dashboard
            $referrer = $_SERVER['HTTP_REFERER'] ?? APP_URL . '/dashboard';
            header('Location: ' . $referrer);
        }
        exit;
    }

    private function findOrFail(int $id): array
    {
        $stmt = DB::tenant()->prepare("SELECT * FROM results WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r) {
            $this->respond(false, 'Resultado no encontrado.');
        }
        return $r;
    }

    private function getHeat(int $heatId): array
    {
        $stmt = DB::tenant()->prepare("SELECT * FROM heats WHERE id=? LIMIT 1");
        $stmt->execute([$heatId]);
        return $stmt->fetch() ?: [];
    }
}
