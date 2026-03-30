<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};

class RegattaController
{
    public function index(array $p): void
    {
        $regattas = DB::tenant()->query(
            "SELECT r.*, u.nombre_completo AS creador,
                    (SELECT COUNT(*) FROM heats h WHERE h.regatta_id=r.id) AS num_mangas,
                    (SELECT COUNT(*) FROM entries e WHERE e.regatta_id=r.id) AS num_inscritos
             FROM regattas r
             LEFT JOIN users u ON r.created_by=u.id
             ORDER BY r.fecha_inicio DESC"
        )->fetchAll();

        View::render('regattas/index', ['title' => 'Regatas', 'regattas' => $regattas]);
    }

    public function show(array $p): void
    {
        $regatta = $this->findOrFail((int)$p['id']);
        $heats   = DB::tenant()->prepare(
            "SELECT h.*,
                    (SELECT COUNT(*) FROM results res WHERE res.heat_id=h.id) AS num_resultados
             FROM heats h WHERE h.regatta_id=? ORDER BY h.numero_manga"
        );
        $heats->execute([$regatta['id']]);

        View::render('regattas/show', [
            'title'   => $regatta['nombre'],
            'regatta' => $regatta,
            'heats'   => $heats->fetchAll(),
        ]);
    }

    public function create(array $p): void
    {
        View::render('regattas/form', [
            'title'   => 'Nueva Regata',
            'regatta' => null,
        ]);
    }

    public function store(array $p): void
    {
        Request::verifyCsrf();
        [$data, $errors] = $this->validate();

        if ($errors) {
            Session::flash('errors', $errors);
            View::redirect('/regatas/crear');
        }

        $stmt = DB::tenant()->prepare(
            "INSERT INTO regattas (nombre, lugar, juez_nombre, fecha_inicio, max_mangas, estado, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['nombre'], $data['lugar'], $data['juez_nombre'],
            $data['fecha_inicio'], $data['max_mangas'], $data['estado'],
            Session::userId(),
        ]);
        $id = (int)DB::tenant()->lastInsertId();

        Session::flash('success', "Regata '{$data['nombre']}' creada.");
        View::redirect('/regatas/' . $id);
    }

    public function edit(array $p): void
    {
        $regatta = $this->findOrFail((int)$p['id']);
        View::render('regattas/form', [
            'title'   => 'Editar Regata',
            'regatta' => $regatta,
        ]);
    }

    public function update(array $p): void
    {
        Request::verifyCsrf();
        $id = (int)$p['id'];
        [$data, $errors] = $this->validate();

        if ($errors) {
            Session::flash('errors', $errors);
            View::redirect('/regatas/' . $id . '/editar');
        }

        DB::tenant()->prepare(
            "UPDATE regattas SET nombre=?, lugar=?, juez_nombre=?, fecha_inicio=?, max_mangas=?, estado=?
             WHERE id=?"
        )->execute([
            $data['nombre'], $data['lugar'], $data['juez_nombre'],
            $data['fecha_inicio'], $data['max_mangas'], $data['estado'],
            $id,
        ]);

        Session::flash('success', 'Regata actualizada.');
        View::redirect('/regatas/' . $id);
    }

    public function generateHeats(array $p): void
    {
        Request::verifyCsrf();
        $id      = (int)$p['id'];
        $regatta = $this->findOrFail($id);

        $db = DB::tenant();

        // Obtener mangas ya creadas
        $existing = $db->prepare("SELECT MAX(numero_manga) AS max FROM heats WHERE regatta_id=?");
        $existing->execute([$id]);
        $maxExisting = (int)($existing->fetchColumn() ?? 0);

        $created = 0;
        for ($i = $maxExisting + 1; $i <= $regatta['max_mangas']; $i++) {
            try {
                $db->prepare("INSERT INTO heats (regatta_id, numero_manga) VALUES (?, ?)")->execute([$id, $i]);
                $created++;
            } catch (\PDOException) {
                // Ya existe (UNIQUE constraint), ignorar
            }
        }

        if ($created > 0) {
            Session::flash('success', "{$created} manga(s) generada(s).");
        } else {
            Session::flash('info', 'Todas las mangas ya estaban creadas.');
        }
        View::redirect('/regatas/' . $id);
    }

    public function togglePublico(array $p): void
    {
        Request::verifyCsrf();
        $id = (int)$p['id'];
        DB::tenant()->prepare(
            "UPDATE regattas SET resultados_publicos = NOT resultados_publicos WHERE id=?"
        )->execute([$id]);
        Session::flash('success', 'Visibilidad pública actualizada.');
        View::redirect('/regatas/' . $id);
    }

    public function cerrar(array $p): void
    {
        Request::verifyCsrf();
        $id = (int)$p['id'];
        DB::tenant()->prepare(
            "UPDATE regattas SET estado='cerrada' WHERE id=?"
        )->execute([$id]);
        Session::flash('success', 'Regata cerrada.');
        View::redirect('/regatas/' . $id);
    }

    // -------------------------------------------------------
    private function validate(): array
    {
        $data = [
            'nombre'      => Request::postStr('nombre'),
            'lugar'       => Request::postStr('lugar'),
            'juez_nombre' => Request::postStr('juez_nombre'),
            'fecha_inicio'=> Request::postStr('fecha_inicio'),
            'max_mangas'  => Request::postInt('max_mangas'),
            'estado'      => Request::postStr('estado') ?: 'borrador',
        ];

        $errors = [];
        if (strlen($data['nombre']) < 2)   $errors[] = 'El nombre es obligatorio.';
        if (!$data['fecha_inicio'])         $errors[] = 'La fecha de inicio es obligatoria.';
        if ($data['max_mangas'] < 1 || $data['max_mangas'] > 20) $errors[] = 'El número de mangas debe estar entre 1 y 20.';
        if (!in_array($data['estado'], ['borrador','publicada','cerrada'])) $data['estado'] = 'borrador';

        return [$data, $errors];
    }

    private function findOrFail(int $id): array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT r.*, u.nombre_completo AS creador
             FROM regattas r LEFT JOIN users u ON r.created_by=u.id
             WHERE r.id=? LIMIT 1"
        );
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r) {
            Session::flash('error', 'Regata no encontrada.');
            View::redirect('/regatas');
        }
        return $r;
    }
}
