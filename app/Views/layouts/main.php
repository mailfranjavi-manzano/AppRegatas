<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Panel') ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= asset('css/styles.css') ?>">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm no-print">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= url('dashboard') ?>">
      <i class="bi bi-wind"></i> <?= e(APP_NAME) ?>
    </a>
    <span class="navbar-text text-white-50 small me-2 d-none d-md-inline">
      <?= e(\App\Core\Session::clubNombre()) ?>
    </span>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI']??'', '/regatas') ? 'active' : '' ?>"
             href="<?= url('regatas') ?>">
            <i class="bi bi-trophy"></i> Regatas
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI']??'', '/barcos') ? 'active' : '' ?>"
             href="<?= url('barcos') ?>">
            <i class="bi bi-compass"></i> Barcos
          </a>
        </li>
        <?php if (can('admin')): ?>
        <li class="nav-item">
          <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI']??'', '/tipos-barco') ? 'active' : '' ?>"
             href="<?= url('tipos-barco') ?>">
            <i class="bi bi-diagram-3"></i> Tipos
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI']??'', '/usuarios') ? 'active' : '' ?>"
             href="<?= url('usuarios') ?>">
            <i class="bi bi-people"></i> Usuarios
          </a>
        </li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle"></i>
            <?= e(\App\Core\Session::userName()) ?>
            <?= role_badge(\App\Core\Session::userRole()) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text small text-muted"><?= e(\App\Core\Session::clubNombre()) ?></span></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item text-danger" href="<?= url('logout') ?>">
                <i class="bi bi-box-arrow-right"></i> Cerrar sesión
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Contenido principal -->
<main class="container-fluid py-3 px-3 px-md-4">
  <?= flash_error() ?>
  <?= flash_success() ?>
  <?= flash_info() ?>
  <?= $content ?>
</main>

<!-- Footer -->
<footer class="text-center text-muted small py-3 border-top no-print">
  <?= e(APP_NAME) ?> &copy; <?= date('Y') ?> &mdash; Gestión de Regatas de Catamarán
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
