<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};
use App\Services\UploadService;

class BoatController
{
    public function index(array $p): void
    {
        $boats = DB::tenant()->query(
            "SELECT b.*, bt.nombre AS tipo_nombre
             FROM boats b
             JOIN boat_types bt ON b.boat_type_id = bt.id
             ORDER BY b.numero_vela"
        )->fetchAll();

        View::render('boats/index', ['title' => 'Barcos', 'boats' => $boats]);
    }

    public function show(array $p): void
    {
        $boat = $this->findOrFail((int)$p['id']);
        View::render('boats/show', ['title' => 'Barco ' . $boat['numero_vela'], 'boat' => $boat]);
    }

    public function create(array $p): void
    {
        $types = DB::tenant()->query(
            "SELECT * FROM boat_types WHERE activo=1 ORDER BY nombre"
        )->fetchAll();
        View::render('boats/form', ['title' => 'Nuevo Barco', 'boat' => null, 'types' => $types]);
    }

    public function store(array $p): void
    {
        Request::verifyCsrf();
        [$data, $errors] = $this->validate();

        if ($errors) {
            Session::flash('errors', $errors);
            View::redirect('/barcos/crear');
        }

        try {
            $db = DB::tenant();
            $db->prepare(
                "INSERT INTO boats (numero_vela, boat_type_id, rating_default, nombre_patron, nombre_proel, club, nombre_barco, notas)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $data['numero_vela'], $data['boat_type_id'], $data['rating_default'],
                $data['nombre_patron'], $data['nombre_proel'], $data['club'],
                $data['nombre_barco'] ?: null, $data['notas'] ?: null,
            ]);
            $id = (int)$db->lastInsertId();

            $this->handlePhotoUpload($id);

            Session::flash('success', "Barco '{$data['numero_vela']}' registrado.");
            View::redirect('/barcos');
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                Session::flash('error', "El número de vela '{$data['numero_vela']}' ya está registrado.");
            } else {
                Session::flash('error', 'Error: ' . $e->getMessage());
            }
            View::redirect('/barcos/crear');
        }
    }

    public function edit(array $p): void
    {
        $boat  = $this->findOrFail((int)$p['id']);
        $types = DB::tenant()->query(
            "SELECT * FROM boat_types WHERE activo=1 ORDER BY nombre"
        )->fetchAll();
        View::render('boats/form', [
            'title' => 'Editar Barco ' . $boat['numero_vela'],
            'boat'  => $boat,
            'types' => $types,
        ]);
    }

    public function update(array $p): void
    {
        Request::verifyCsrf();
        $id = (int)$p['id'];
        $boat = $this->findOrFail($id);

        [$data, $errors] = $this->validate($id);
        if ($errors) {
            Session::flash('errors', $errors);
            View::redirect('/barcos/' . $id . '/editar');
        }

        try {
            DB::tenant()->prepare(
                "UPDATE boats SET numero_vela=?, boat_type_id=?, rating_default=?,
                 nombre_patron=?, nombre_proel=?, club=?, nombre_barco=?, notas=?
                 WHERE id=?"
            )->execute([
                $data['numero_vela'], $data['boat_type_id'], $data['rating_default'],
                $data['nombre_patron'], $data['nombre_proel'], $data['club'],
                $data['nombre_barco'] ?: null, $data['notas'] ?: null,
                $id,
            ]);

            $this->handlePhotoUpload($id, $boat['foto_path']);

            Session::flash('success', 'Barco actualizado.');
            View::redirect('/barcos');
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                Session::flash('error', "El número de vela ya está en uso.");
            } else {
                Session::flash('error', 'Error: ' . $e->getMessage());
            }
            View::redirect('/barcos/' . $id . '/editar');
        }
    }

    public function toggle(array $p): void
    {
        Request::verifyCsrf();
        DB::tenant()->prepare("UPDATE boats SET activo = NOT activo WHERE id=?")->execute([(int)$p['id']]);
        Session::flash('success', 'Estado del barco actualizado.');
        View::redirect('/barcos');
    }

    // -------------------------------------------------------
    // Helpers privados
    // -------------------------------------------------------

    private function validate(int $excludeId = 0): array
    {
        $data = [
            'numero_vela'    => Request::postStr('numero_vela'),
            'boat_type_id'   => Request::postInt('boat_type_id'),
            'rating_default' => Request::postFloat('rating_default'),
            'nombre_patron'  => Request::postStr('nombre_patron'),
            'nombre_proel'   => Request::postStr('nombre_proel'),
            'club'           => Request::postStr('club'),
            'nombre_barco'   => Request::postStr('nombre_barco'),
            'notas'          => Request::postStr('notas'),
        ];

        $errors = [];
        if (strlen($data['numero_vela']) < 1)      $errors[] = 'El número de vela es obligatorio.';
        if (!$data['boat_type_id'])                 $errors[] = 'Selecciona el tipo de barco.';
        if ($data['rating_default'] <= 0)           $errors[] = 'El rating debe ser un valor positivo.';
        if (strlen($data['nombre_patron']) < 2)     $errors[] = 'El nombre del patrón es obligatorio.';

        return [$data, $errors];
    }

    private function handlePhotoUpload(int $boatId, ?string $oldPath = null): void
    {
        $file = Request::file('foto');
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) return;

        $slug = \App\Core\Session::clubSlug();
        try {
            if ($oldPath) UploadService::delete($oldPath);
            $fotoPath = UploadService::uploadBoatPhoto($file, $slug);
            DB::tenant()->prepare("UPDATE boats SET foto_path=? WHERE id=?")->execute([$fotoPath, $boatId]);
        } catch (\RuntimeException $e) {
            Session::flash('info', 'Barco guardado pero error al subir foto: ' . $e->getMessage());
        }
    }

    private function findOrFail(int $id): array
    {
        $stmt = DB::tenant()->prepare(
            "SELECT b.*, bt.nombre AS tipo_nombre
             FROM boats b JOIN boat_types bt ON b.boat_type_id=bt.id
             WHERE b.id=? LIMIT 1"
        );
        $stmt->execute([$id]);
        $boat = $stmt->fetch();
        if (!$boat) {
            Session::flash('error', 'Barco no encontrado.');
            View::redirect('/barcos');
        }
        return $boat;
    }
}
