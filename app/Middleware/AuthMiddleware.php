<?php

namespace App\Middleware;

use App\Core\Session;
use App\Core\View;

/**
 * AuthMiddleware — Verifica que el usuario esté autenticado.
 * Si no lo está, redirige al login.
 */
class AuthMiddleware
{
    public static function handle(array $params = []): void
    {
        if (!Session::isLoggedIn()) {
            Session::flash('error', 'Debes iniciar sesión para acceder.');
            View::redirect('/login');
        }
    }

    public static function handleSuperAdmin(array $params = []): void
    {
        if (!Session::isSuperAdmin()) {
            http_response_code(403);
            View::render('errors/403', [], 'none');
            exit;
        }
    }
}
