<?php

namespace App\Controllers;

use App\Core\{View, Request, Session};
use App\Services\AuthService;

class UserController
{
    public function index(array $p): void
    {
        $users = AuthService::getAllUsers();
        View::render('users/index', ['title' => 'Usuarios', 'users' => $users]);
    }

    public function updateRole(array $p): void
    {
        Request::verifyCsrf();
        $id   = (int)$p['id'];
        $role = Request::postStr('role');

        if (!in_array($role, ['admin', 'juez', 'oficial'])) {
            Session::flash('error', 'Rol no válido.');
            View::redirect('/usuarios');
        }

        // No puedes cambiar tu propio rol
        if ($id === Session::userId()) {
            Session::flash('error', 'No puedes cambiar tu propio rol.');
            View::redirect('/usuarios');
        }

        AuthService::updateUserRole($id, $role);
        Session::flash('success', 'Rol actualizado.');
        View::redirect('/usuarios');
    }

    public function toggle(array $p): void
    {
        Request::verifyCsrf();
        $id = (int)$p['id'];
        if ($id === Session::userId()) {
            Session::flash('error', 'No puedes desactivar tu propia cuenta.');
            View::redirect('/usuarios');
        }
        AuthService::toggleUserActivo($id);
        Session::flash('success', 'Estado actualizado.');
        View::redirect('/usuarios');
    }

    public function resetPassword(array $p): void
    {
        Request::verifyCsrf();
        $id   = (int)$p['id'];
        $pass = Request::postStr('new_password');

        if (strlen($pass) < 8) {
            Session::flash('error', 'La contraseña debe tener mínimo 8 caracteres.');
            View::redirect('/usuarios');
        }

        AuthService::changePassword($id, $pass);
        Session::flash('success', 'Contraseña cambiada correctamente.');
        View::redirect('/usuarios');
    }
}
