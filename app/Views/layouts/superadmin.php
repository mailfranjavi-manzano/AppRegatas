<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Super Admin') ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= asset('css/styles.css') ?>">
</head>
<body>
<nav class="navbar navbar-dark bg-dark sticky-top shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= url('superadmin') ?>">
      <i class="bi bi-shield-lock"></i> <?= e(APP_NAME) ?> — Super Admin
    </a>
    <div class="d-flex align-items-center gap-3">
      <span class="text-white-50 small">
        <?= e(\App\Core\Session::get('super_admin_username', '')) ?>
      </span>
      <a href="<?= url('logout') ?>" class="btn btn-sm btn-outline-danger">
        <i class="bi bi-box-arrow-right"></i> Salir
      </a>
    </div>
  </div>
</nav>
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <nav class="col-md-2 col-lg-2 d-md-block bg-dark sidebar py-3 min-vh-100" style="min-width:180px;">
      <ul class="nav flex-column">
        <li class="nav-item">
          <a class="nav-link text-white" href="<?= url('superadmin') ?>">
            <i class="bi bi-buildings"></i> Clubs
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-white" href="<?= url('superadmin/usuarios') ?>">
            <i class="bi bi-shield-person"></i> Super Admins
          </a>
        </li>
      </ul>
    </nav>
    <!-- Contenido -->
    <main class="col-md-10 col-lg-10 ms-sm-auto px-4 py-3">
      <?= flash_error() ?>
      <?= flash_success() ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
