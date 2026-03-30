<?php

namespace App\Controllers;

use App\Core\{View, Session, Request, DB};
use App\Services\{TenantService, AuthService, MailService};

class AuthController
{
    // -------------------------------------------------------
    // Redirect raíz
    // -------------------------------------------------------
    public function redirectRoot(array $p): void
    {
        if (Session::isLoggedIn()) {
            View::redirect('/dashboard');
        }
        if (Session::isSuperAdmin()) {
            View::redirect('/superadmin');
        }
        View::redirect('/login');
    }

    // -------------------------------------------------------
    // Login
    // -------------------------------------------------------
    public function showLogin(array $p): void
    {
        if (Session::isLoggedIn()) View::redirect('/dashboard');
        if (Session::isSuperAdmin()) View::redirect('/superadmin');

        $clubs = TenantService::getActiveClubs();
        View::render('auth/login', ['clubs' => $clubs, 'title' => 'Iniciar sesión'], 'auth');
    }

    public function login(array $p): void
    {
        Request::verifyCsrf();

        $clubId   = Request::postInt('club_id');
        $username = Request::postStr('username');
        $password = Request::postStr('password');

        // Validación básica
        if (!$clubId || !$username || !$password) {
            $this->redirectLoginError('Todos los campos son obligatorios.');
        }

        // Resolver tenant
        $club = TenantService::resolve($clubId);
        if (!$club) {
            $this->redirectLoginError('Club no válido o inactivo.');
        }

        // Conectar tenant y autenticar
        DB::connectTenant($club['db_name']);
        $user = AuthService::loginTenant($username, $password);

        if (!$user) {
            $this->redirectLoginError('Usuario o contraseña incorrectos.');
        }

        AuthService::setTenantSession($user, $club);
        View::redirect('/dashboard');
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------
    public function logout(array $p): void
    {
        DB::resetTenant();
        Session::destroy();
        View::redirect('/login');
    }

    // -------------------------------------------------------
    // Registro
    // -------------------------------------------------------
    public function showRegister(array $p): void
    {
        if (Session::isLoggedIn()) View::redirect('/dashboard');
        $clubs = TenantService::getActiveClubs();
        View::render('auth/register', [
            'clubs' => $clubs,
            'title' => 'Crear cuenta',
            'old'   => [],
        ], 'auth');
    }

    public function register(array $p): void
    {
        Request::verifyCsrf();

        $clubId   = Request::postInt('club_id');
        $username = Request::postStr('username');
        $email    = filter_var(Request::postStr('email'), FILTER_VALIDATE_EMAIL);
        $nombre   = Request::postStr('nombre_completo');
        $pass     = Request::postStr('password');
        $pass2    = Request::postStr('password2');

        $errors = [];
        if (!$clubId)              $errors[] = 'Selecciona un club.';
        if (strlen($username) < 3) $errors[] = 'El nombre de usuario debe tener al menos 3 caracteres.';
        if (!$email)               $errors[] = 'Email no válido.';
        if (strlen($nombre) < 2)   $errors[] = 'Introduce tu nombre completo.';
        if (strlen($pass) < 8)     $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
        if ($pass !== $pass2)      $errors[] = 'Las contraseñas no coinciden.';

        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', ['club_id'=>$clubId,'username'=>$username,'email'=>$_POST['email']??'','nombre_completo'=>$nombre]);
            View::redirect('/register');
        }

        $club = TenantService::resolve($clubId);
        if (!$club) {
            Session::flash('error', 'Club no válido.');
            View::redirect('/register');
        }

        DB::connectTenant($club['db_name']);

        try {
            AuthService::registerTenant($username, $email, $pass, $nombre);
            MailService::sendWelcome($email, $nombre, $club['nombre']);
            Session::flash('success', "Cuenta creada correctamente en {$club['nombre']}. Ahora puedes iniciar sesión.");
            View::redirect('/login');
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            View::redirect('/register');
        }
    }

    // -------------------------------------------------------
    // Reset de contraseña — Paso 1: solicitar
    // -------------------------------------------------------
    public function showReset(array $p): void
    {
        $clubs = TenantService::getActiveClubs();
        View::render('auth/reset', ['clubs' => $clubs, 'title' => 'Restablecer contraseña'], 'auth');
    }

    public function requestReset(array $p): void
    {
        Request::verifyCsrf();

        $clubId = Request::postInt('club_id');
        $email  = filter_var(Request::postStr('email'), FILTER_VALIDATE_EMAIL);

        if (!$clubId || !$email) {
            Session::flash('error', 'Selecciona el club e introduce tu email.');
            View::redirect('/reset-password');
        }

        $club = TenantService::resolve($clubId);
        if (!$club) {
            // No revelar si el club existe o no
            Session::flash('success', 'Si el email está registrado, recibirás un enlace en breve.');
            View::redirect('/reset-password');
        }

        DB::connectTenant($club['db_name']);
        $result = AuthService::generateResetToken($email);

        if ($result) {
            MailService::sendPasswordReset($email, $result['user']['nombre_completo'], $result['token']);
        }

        // Siempre mostrar el mismo mensaje (no revelar si el email existe)
        Session::flash('success', 'Si el email está registrado, recibirás un enlace en breve.');
        View::redirect('/reset-password');
    }

    // -------------------------------------------------------
    // Reset de contraseña — Paso 2: nueva contraseña
    // -------------------------------------------------------
    public function showNewPassword(array $p): void
    {
        $token = $p['token'] ?? '';
        // Necesitamos club_id en la URL o en sesión temporal
        $clubId = Request::get('club');
        if (!$clubId || !$token) {
            Session::flash('error', 'Enlace inválido o expirado.');
            View::redirect('/login');
        }

        $club = TenantService::resolve((int)$clubId);
        if (!$club) {
            Session::flash('error', 'Club no válido.');
            View::redirect('/login');
        }

        DB::connectTenant($club['db_name']);
        $user = AuthService::findByResetToken($token);

        if (!$user) {
            Session::flash('error', 'El enlace ha expirado o no es válido. Solicita uno nuevo.');
            View::redirect('/reset-password');
        }

        View::render('auth/new_password', [
            'title'  => 'Nueva contraseña',
            'token'  => $token,
            'clubId' => $clubId,
        ], 'auth');
    }

    public function updatePassword(array $p): void
    {
        Request::verifyCsrf();

        $token   = $p['token'] ?? '';
        $clubId  = Request::postInt('club_id');
        $pass    = Request::postStr('password');
        $pass2   = Request::postStr('password2');

        if (strlen($pass) < 8 || $pass !== $pass2) {
            Session::flash('error', 'La contraseña debe tener mínimo 8 caracteres y ambas deben coincidir.');
            View::redirect('/reset-password/' . $token . '?club=' . $clubId);
        }

        $club = TenantService::resolve($clubId);
        if (!$club) {
            View::redirect('/login');
        }

        DB::connectTenant($club['db_name']);
        $user = AuthService::findByResetToken($token);

        if (!$user) {
            Session::flash('error', 'Enlace expirado. Solicita un nuevo enlace.');
            View::redirect('/reset-password');
        }

        AuthService::resetPassword($user['id'], $pass);
        Session::flash('success', 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.');
        View::redirect('/login');
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------
    private function redirectLoginError(string $msg): never
    {
        Session::flash('error', $msg);
        View::redirect('/login');
    }
}
