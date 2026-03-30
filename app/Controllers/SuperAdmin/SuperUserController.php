<?php

namespace App\Controllers\SuperAdmin;

use App\Core\{View, Request, Session, DB};

class SuperUserController
{
    public function index(array $p): void
    {
        $users = DB::master()->query("SELECT id, username, activo, created_at FROM super_admins ORDER BY username")->fetchAll();
        View::render('superadmin/users/index', [
            'title' => 'Super Administradores',
            'users' => $users,
        ], 'superadmin');
    }
}
