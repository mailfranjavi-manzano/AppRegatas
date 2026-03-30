<?php
// =============================================================
// public/index.php — Front Controller + Router
// AppRegatas · PHP 8.2
// =============================================================

declare(strict_types=1);

// Autoload (Composer PSR-4 + helpers)
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/app/Core/helpers.php';

// Configuración
require_once dirname(__DIR__) . '/config/app.php';

// Iniciar sesión
\App\Core\Session::start();

// -------------------------------------------------------
// Registrar middlewares en el router
// -------------------------------------------------------
$router = new \App\Core\Router();

// Middleware: tenant (re-conectar BD tenant en cada request autenticado)
$router->registerMiddleware('tenant', function (array $p) {
    \App\Middleware\TenantMiddleware::handle($p);
});

// Middleware: auth (verificar sesión)
$router->registerMiddleware('auth', function (array $p) {
    \App\Middleware\AuthMiddleware::handle($p);
});

// Middleware: role (verificar rol mínimo)
$router->registerMiddleware('role', function (array $p, string $minRole) {
    \App\Middleware\RoleMiddleware::handle($p, $minRole);
});

// Middleware: superadmin
$router->registerMiddleware('superadmin', function (array $p) {
    \App\Middleware\AuthMiddleware::handleSuperAdmin($p);
});

// -------------------------------------------------------
// RUTAS PÚBLICAS (sin autenticación)
// -------------------------------------------------------
$router->get('/',               'AuthController@redirectRoot');
$router->get('/login',          'AuthController@showLogin');
$router->post('/login',         'AuthController@login');
$router->get('/logout',         'AuthController@logout');
$router->get('/register',       'AuthController@showRegister');
$router->post('/register',      'AuthController@register');
$router->get('/reset-password', 'AuthController@showReset');
$router->post('/reset-password','AuthController@requestReset');
$router->get('/reset-password/{token}',  'AuthController@showNewPassword');
$router->post('/reset-password/{token}', 'AuthController@updatePassword');

// Resultados públicos sin login
$router->get('/pub/regata/{id}', 'PublicController@regata');

// Servir imágenes de uploads (fuera de public/)
$router->get('/uploads/{path}', 'PublicController@serveImage');

// -------------------------------------------------------
// SUPER-ADMIN
// -------------------------------------------------------
$router->get('/superadmin',                          'SuperAdmin\ClubController@index',    ['superadmin']);
$router->get('/superadmin/clubs/crear',              'SuperAdmin\ClubController@create',   ['superadmin']);
$router->post('/superadmin/clubs',                   'SuperAdmin\ClubController@store',    ['superadmin']);
$router->get('/superadmin/clubs/{id}/editar',        'SuperAdmin\ClubController@edit',     ['superadmin']);
$router->post('/superadmin/clubs/{id}',              'SuperAdmin\ClubController@update',   ['superadmin']);
$router->post('/superadmin/clubs/{id}/toggle',       'SuperAdmin\ClubController@toggle',   ['superadmin']);
$router->get('/superadmin/usuarios',                 'SuperAdmin\UserController@index',    ['superadmin']);

// -------------------------------------------------------
// DASHBOARD
// -------------------------------------------------------
$router->get('/dashboard', 'DashboardController@index', ['tenant', 'auth']);

// -------------------------------------------------------
// TIPOS DE BARCO (solo admin)
// -------------------------------------------------------
$router->get('/tipos-barco',              'BoatTypeController@index',       ['tenant', 'role:admin']);
$router->get('/tipos-barco/crear',        'BoatTypeController@create',      ['tenant', 'role:admin']);
$router->post('/tipos-barco',             'BoatTypeController@store',       ['tenant', 'role:admin']);
$router->get('/tipos-barco/{id}/editar',  'BoatTypeController@edit',        ['tenant', 'role:admin']);
$router->post('/tipos-barco/{id}',        'BoatTypeController@update',      ['tenant', 'role:admin']);
$router->post('/tipos-barco/{id}/toggle', 'BoatTypeController@toggle',      ['tenant', 'role:admin']);

// -------------------------------------------------------
// BARCOS
// -------------------------------------------------------
$router->get('/barcos',              'BoatController@index',   ['tenant', 'auth']);
$router->get('/barcos/crear',        'BoatController@create',  ['tenant', 'role:admin']);
$router->post('/barcos',             'BoatController@store',   ['tenant', 'role:admin']);
$router->get('/barcos/{id}',         'BoatController@show',    ['tenant', 'auth']);
$router->get('/barcos/{id}/editar',  'BoatController@edit',    ['tenant', 'role:admin']);
$router->post('/barcos/{id}',        'BoatController@update',  ['tenant', 'role:admin']);
$router->post('/barcos/{id}/toggle', 'BoatController@toggle',  ['tenant', 'role:admin']);

// -------------------------------------------------------
// REGATAS
// -------------------------------------------------------
$router->get('/regatas',                        'RegattaController@index',          ['tenant', 'auth']);
$router->get('/regatas/crear',                  'RegattaController@create',         ['tenant', 'role:juez']);
$router->post('/regatas',                       'RegattaController@store',          ['tenant', 'role:juez']);
$router->get('/regatas/{id}',                   'RegattaController@show',           ['tenant', 'auth']);
$router->get('/regatas/{id}/editar',            'RegattaController@edit',           ['tenant', 'role:juez']);
$router->post('/regatas/{id}',                  'RegattaController@update',         ['tenant', 'role:juez']);
$router->post('/regatas/{id}/generar-mangas',   'RegattaController@generateHeats',  ['tenant', 'role:juez']);
$router->post('/regatas/{id}/toggle-publico',   'RegattaController@togglePublico',  ['tenant', 'role:juez']);
$router->post('/regatas/{id}/cerrar',           'RegattaController@cerrar',         ['tenant', 'role:juez']);

// -------------------------------------------------------
// INSCRIPCIONES
// -------------------------------------------------------
$router->get('/regatas/{id}/inscripciones',                    'EntryController@index',   ['tenant', 'auth']);
$router->post('/regatas/{id}/inscripciones',                   'EntryController@store',   ['tenant', 'role:juez']);
$router->post('/regatas/{id}/inscripciones/{eid}/delete',      'EntryController@destroy', ['tenant', 'role:admin']);
$router->post('/regatas/{id}/inscripciones/{eid}/rating',      'EntryController@updateRating', ['tenant', 'role:juez']);

// -------------------------------------------------------
// MANGAS (HEATS)
// -------------------------------------------------------
$router->get('/regatas/{id}/mangas/{num}',            'HeatController@show',      ['tenant', 'auth']);
$router->post('/regatas/{id}/mangas/{num}/salida',    'HeatController@setSalida', ['tenant', 'role:juez']);
$router->post('/regatas/{id}/mangas/{num}/calcular',  'HeatController@calculate', ['tenant', 'role:juez']);
$router->post('/regatas/{id}/mangas/{num}/cerrar',    'HeatController@close',     ['tenant', 'role:juez']);
$router->post('/regatas/{id}/mangas/{num}/reabrir',   'HeatController@reopen',    ['tenant', 'role:admin']);

// -------------------------------------------------------
// RESULTADOS (captura de llegadas)
// -------------------------------------------------------
$router->post('/resultados/{id}', 'ResultController@update', ['tenant', 'role:oficial']);

// -------------------------------------------------------
// REPORTES
// -------------------------------------------------------
$router->get('/regatas/{id}/reporte/manga/{hid}',   'ReportController@heat',            ['tenant', 'auth']);
$router->get('/regatas/{id}/reporte/final',          'ReportController@standings',       ['tenant', 'auth']);
$router->get('/regatas/{id}/export/manga/{hid}.csv', 'ReportController@exportHeatCsv',   ['tenant', 'auth']);
$router->get('/regatas/{id}/export/final.csv',       'ReportController@exportStandingsCsv', ['tenant', 'auth']);

// -------------------------------------------------------
// USUARIOS (admin del club)
// -------------------------------------------------------
$router->get('/usuarios',                   'UserController@index',        ['tenant', 'role:admin']);
$router->post('/usuarios/{id}/rol',         'UserController@updateRole',   ['tenant', 'role:admin']);
$router->post('/usuarios/{id}/toggle',      'UserController@toggle',       ['tenant', 'role:admin']);
$router->post('/usuarios/{id}/password',    'UserController@resetPassword',['tenant', 'role:admin']);

// -------------------------------------------------------
// Dispatch
// -------------------------------------------------------
try {
    $router->dispatch();
} catch (\Throwable $e) {
    if (APP_ENV === 'development') {
        echo '<pre style="background:#1a1a2e;color:#e94560;padding:20px;font-size:13px;">';
        echo '<strong>ERROR:</strong> ' . htmlspecialchars($e->getMessage()) . "\n\n";
        echo htmlspecialchars($e->getTraceAsString());
        echo '</pre>';
    } else {
        http_response_code(500);
        \App\Core\View::render('errors/500', [], 'none');
    }
}
