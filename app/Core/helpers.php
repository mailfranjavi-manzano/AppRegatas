<?php
// =============================================================
// helpers.php — Funciones globales auxiliares
// =============================================================

if (!function_exists('e')) {
    /**
     * Escapar HTML para salida segura (anti-XSS).
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Generar campo oculto CSRF para formularios.
     */
    function csrf_field(): string
    {
        $token = \App\Core\Session::get('csrf_token') ?? '';
        return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
    }
}

if (!function_exists('flash_error')) {
    function flash_error(): string
    {
        $msg = \App\Core\Session::getFlash('error');
        if (!$msg) return '';
        return '<div class="alert alert-danger alert-dismissible fade show" role="alert">'
            . e($msg)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

if (!function_exists('flash_success')) {
    function flash_success(): string
    {
        $msg = \App\Core\Session::getFlash('success');
        if (!$msg) return '';
        return '<div class="alert alert-success alert-dismissible fade show" role="alert">'
            . e($msg)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

if (!function_exists('flash_info')) {
    function flash_info(): string
    {
        $msg = \App\Core\Session::getFlash('info');
        if (!$msg) return '';
        return '<div class="alert alert-info alert-dismissible fade show" role="alert">'
            . e($msg)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

if (!function_exists('url')) {
    /**
     * Generar URL absoluta.
     */
    function url(string $path = ''): string
    {
        return APP_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    /**
     * URL a un asset en public/assets/.
     */
    function asset(string $path): string
    {
        return APP_URL . '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('format_seconds')) {
    /**
     * Formatear segundos como MM:SS o HH:MM:SS.
     */
    function format_seconds(?int $seconds): string
    {
        if ($seconds === null) return '—';
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        if ($h > 0) {
            return sprintf('%d:%02d:%02d', $h, $m, $s);
        }
        return sprintf('%d:%02d', $m, $s);
    }
}

if (!function_exists('format_datetime')) {
    /**
     * Formatear datetime para display (d/m/Y H:i).
     */
    function format_datetime(?string $dt, string $format = 'd/m/Y H:i'): string
    {
        if (!$dt) return '—';
        try {
            $d = new \DateTime($dt);
            return $d->format($format);
        } catch (\Exception) {
            return $dt;
        }
    }
}

if (!function_exists('datetime_local_value')) {
    /**
     * Convertir datetime MySQL a valor para <input type="datetime-local">.
     */
    function datetime_local_value(?string $dt): string
    {
        if (!$dt) return '';
        return (new \DateTime($dt))->format('Y-m-d\TH:i');
    }
}

if (!function_exists('role_badge')) {
    /**
     * Badge Bootstrap para el rol.
     */
    function role_badge(string $role): string
    {
        return match($role) {
            'admin'   => '<span class="badge bg-danger">Admin</span>',
            'juez'    => '<span class="badge bg-warning text-dark">Juez</span>',
            'oficial' => '<span class="badge bg-info text-dark">Oficial</span>',
            default   => '<span class="badge bg-secondary">' . e($role) . '</span>',
        };
    }
}

if (!function_exists('estado_resultado_badge')) {
    function estado_resultado_badge(string $estado): string
    {
        return match($estado) {
            'OK'  => '<span class="badge bg-success">OK</span>',
            'DNC' => '<span class="badge bg-secondary">DNC</span>',
            'DNS' => '<span class="badge bg-secondary">DNS</span>',
            'DNF' => '<span class="badge bg-warning text-dark">DNF</span>',
            'OCS' => '<span class="badge bg-danger">OCS</span>',
            'DSQ' => '<span class="badge bg-danger">DSQ</span>',
            'RAF' => '<span class="badge bg-dark">RAF</span>',
            default => '<span class="badge bg-light text-dark">' . e($estado) . '</span>',
        };
    }
}

if (!function_exists('regatta_estado_badge')) {
    function regatta_estado_badge(string $estado): string
    {
        return match($estado) {
            'borrador'  => '<span class="badge bg-secondary">Borrador</span>',
            'publicada' => '<span class="badge bg-primary">Publicada</span>',
            'cerrada'   => '<span class="badge bg-dark">Cerrada</span>',
            default     => '<span class="badge bg-light text-dark">' . e($estado) . '</span>',
        };
    }
}

if (!function_exists('can')) {
    /**
     * Comprobar si el usuario actual tiene al menos el rol indicado.
     * Jerarquía: admin > juez > oficial
     */
    function can(string $minRole): bool
    {
        $hierarchy = ['oficial' => 1, 'juez' => 2, 'admin' => 3];
        $userLevel = $hierarchy[\App\Core\Session::userRole()] ?? 0;
        $minLevel  = $hierarchy[$minRole] ?? 99;
        return $userLevel >= $minLevel;
    }
}
