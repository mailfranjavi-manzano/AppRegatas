<?php

namespace App\Controllers;

use App\Core\{View, Request, Session, DB};

class BoatTypeController
{
    public function index(array $p): void
    {
        $types = DB::tenant()->query(
            "SELECT * FROM boat_types ORDER BY nombre"
        )->fetchAll();

        View::render('boat_types/index', ['title' => 'Tipos de Barco', 'types' => $types]);
    }

    public function create(array $p): void
    {
        View::render('boat_types/form', ['title' => 'Nuevo Tipo de Barco', 'type' => null]);
    }

    public function store(array $p): void
    {
        Request::verifyCsrf();
        $nombre = Request::postStr('nombre');
        $rating = Request::postFloat('rating');

        $errors = [];
        if (strlen($nombre) < 2)        $errors[] = 'El nombre es obligatorio.';
        if ($rating <= 0 || $rating > 5) $errors[] = 'El rating debe ser un decimal positivo (ej: 0.820).';

        if ($errors) {
            Session::flash('errors', $errors);
            View::redirect('/tipos-barco/crear');
        }

        try {
            DB::tenant()->prepare(
                "INSERT INTO boat_types (nombre, rating) VALUES (?, ?)"
            )->execute([$nombre, $rating]);
            Session::flash('success', "Tipo '{$nombre}' creado.");
            View::redirect('/tipos-barco');
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                Session::flash('error', "Ya existe un tipo con ese nombre.");
            } else {
                Session::flash('error', 'Error al guardar: ' . $e->getMessage());
            }
            View::redirect('/tipos-barco/crear');
        }
    }

    public function edit(array $p): void
    {
        $type = $this->findOrFail((int)$p['id']);
        View::render('boat_types/form', ['title' => 'Editar Tipo', 'type' => $type]);
    }

    public function update(array $p): void
    {
        Request::verifyCsrf();
        $id     = (int)$p['id'];
        $nombre = Request::postStr('nombre');
        $rating = Request::postFloat('rating');

        $errors = [];
        if (strlen($nombre) < 2)        $errors[] = 'El nombre es obligatorio.';
        if ($rating <= 0 || $rating > 5) $errors[] = 'Rating no válido.';

        if ($errors) {
            Session::flash('errors', $errors);
            View::redirect('/tipos-barco/' . $id . '/editar');
        }

        try {
            DB::tenant()->prepare(
                "UPDATE boat_types SET nombre=?, rating=? WHERE id=?"
            )->execute([$nombre, $rating, $id]);

            // Opción: actualizar rating_default en barcos de este tipo
            if (Request::post('update_boats') === '1') {
                DB::tenant()->prepare(
                    "UPDATE boats SET rating_default=? WHERE boat_type_id=?"
                )->execute([$rating, $id]);
            }

            Session::flash('success', 'Tipo actualizado.');
            View::redirect('/tipos-barco');
        } catch (\PDOException $e) {
            Session::flash('error', 'Error: ' . $e->getMessage());
            View::redirect('/tipos-barco/' . $id . '/editar');
        }
    }

    public function toggle(array $p): void
    {
        Request::verifyCsrf();
        DB::tenant()->prepare(
            "UPDATE boat_types SET activo = NOT activo WHERE id=?"
        )->execute([(int)$p['id']]);
        Session::flash('success', 'Estado actualizado.');
        View::redirect('/tipos-barco');
    }

    private function findOrFail(int $id): array
    {
        $stmt = DB::tenant()->prepare("SELECT * FROM boat_types WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $type = $stmt->fetch();
        if (!$type) {
            Session::flash('error', 'Tipo no encontrado.');
            View::redirect('/tipos-barco');
        }
        return $type;
    }
}
