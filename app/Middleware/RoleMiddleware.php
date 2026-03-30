<?php

namespace App\Middleware;

use App\Core\Session;
use App\Core\View;

/**
 * RoleMiddleware — Verifica que el usuario tenga al menos el rol requerido.
 *
 * Jerarquía: admin (3) > juez (2) > oficial (1)
 *
 * Uso en router: 'role:juez'  →  mínimo rol juez
 */
class RoleMiddleware
{
    private const HIERARCHY = [
        'oficial' => 1,
        'juez'    => 2,
        'admin'   => 3,
    ];

    public static function handle(array $params, string $minRole): void
    {
        // Primero verificar autenticación
        if (!Session::isLoggedIn()) {
            Session::flash('error', 'Debes iniciar sesión para acceder.');
            View::redirect('/login');
        }

        $userLevel = self::HIERARCHY[Session::userRole()] ?? 0;
        $minLevel  = self::HIERARCHY[$minRole]            ?? 99;

        if ($userLevel < $minLevel) {
            http_response_code(403);
            View::render('errors/403', [
                'mensaje' => "Se requiere rol '{$minRole}' o superior para esta acción.",
            ], 'main');
            exit;
        }
    }
}
