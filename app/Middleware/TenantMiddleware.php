<?php

namespace App\Middleware;

use App\Core\DB;
use App\Core\Session;

/**
 * TenantMiddleware — Re-establece la conexión al tenant activo en cada request.
 *
 * Se ejecuta en todas las rutas protegidas. Lee el db_name de la sesión
 * (que fue validado contra master.clubs en el login) y abre la conexión PDO.
 */
class TenantMiddleware
{
    public static function handle(array $params = []): void
    {
        if (!Session::isLoggedIn()) return;

        $dbName = Session::clubDbName();
        if ($dbName && !DB::hasTenant()) {
            DB::connectTenant($dbName);
        }
    }
}
