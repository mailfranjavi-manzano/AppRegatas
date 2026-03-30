<?php

namespace App\Controllers\SuperAdmin;

use App\Core\{View, Request, Session};
use App\Services\{TenantService, UploadService};

class ClubController
{
    public function index(array $p): void
    {
        $clubs = TenantService::getAllClubs();
        View::render('superadmin/clubs/index', [
            'title' => 'Gestión de Clubs',
            'clubs' => $clubs,
        ], 'superadmin');
    }

    public function create(array $p): void
    {
        View::render('superadmin/clubs/form', [
            'title' => 'Nuevo Club',
            'club'  => null,
        ], 'superadmin');
    }

    public function store(array $p): void
    {
        Request::verifyCsrf();

        $nombre = Request::postStr('nombre');
        $slug   = Request::postStr('slug');
        if (!$slug) {
            $slug = TenantService::sanitizeSlug($nombre);
        }

        $smtp = [
            'host'      => Request::postStr('smtp_host'),
            'user'      => Request::postStr('smtp_user'),
            'pass'      => Request::postStr('smtp_pass'),
            'port'      => Request::postInt('smtp_port') ?: 587,
            'from'      => Request::postStr('smtp_from'),
            'from_name' => Request::postStr('smtp_name'),
        ];

        try {
            $clubId = TenantService::createClub($nombre, $slug, $smtp);

            // Upload logo si se adjuntó
            $file = Request::file('logo');
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $logoPath = UploadService::uploadClubLogo($file, $slug);
                TenantService::updateLogo($clubId, $logoPath);
            }

            Session::flash('success', "Club '{$nombre}' creado correctamente.");
            View::redirect('/superadmin');
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            View::redirect('/superadmin/clubs/crear');
        }
    }

    public function edit(array $p): void
    {
        $club = TenantService::getById((int)$p['id']);
        if (!$club) {
            Session::flash('error', 'Club no encontrado.');
            View::redirect('/superadmin');
        }
        View::render('superadmin/clubs/form', [
            'title' => 'Editar Club: ' . $club['nombre'],
            'club'  => $club,
        ], 'superadmin');
    }

    public function update(array $p): void
    {
        Request::verifyCsrf();
        $id  = (int)$p['id'];
        $club = TenantService::getById($id);
        if (!$club) {
            Session::flash('error', 'Club no encontrado.');
            View::redirect('/superadmin');
        }

        $data = [
            'nombre'    => Request::postStr('nombre'),
            'smtp_host' => Request::postStr('smtp_host'),
            'smtp_user' => Request::postStr('smtp_user'),
            'smtp_pass' => Request::postStr('smtp_pass') ?: $club['smtp_pass'],
            'smtp_port' => Request::postInt('smtp_port') ?: 587,
            'smtp_from' => Request::postStr('smtp_from'),
            'smtp_name' => Request::postStr('smtp_name'),
        ];

        TenantService::updateClub($id, $data);

        // Upload logo
        $file = Request::file('logo');
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            UploadService::delete($club['logo_path']);
            $logoPath = UploadService::uploadClubLogo($file, $club['slug']);
            TenantService::updateLogo($id, $logoPath);
        }

        Session::flash('success', 'Club actualizado correctamente.');
        View::redirect('/superadmin');
    }

    public function toggle(array $p): void
    {
        Request::verifyCsrf();
        TenantService::toggleActivo((int)$p['id']);
        Session::flash('success', 'Estado del club actualizado.');
        View::redirect('/superadmin');
    }
}
