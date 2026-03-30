<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'AppRegatas') ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= asset('css/styles.css') ?>">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-sm-10 col-md-7 col-lg-5">
      <div class="text-center mb-4">
        <h2 class="fw-bold text-primary">
          <i class="bi bi-wind"></i> <?= e(APP_NAME) ?>
        </h2>
        <p class="text-muted small">Gestión de Regatas de Catamarán</p>
      </div>
      <?= flash_error() ?>
      <?= flash_success() ?>
      <?php
        $errorsFlash = \App\Core\Session::getFlash('errors');
        if ($errorsFlash):
      ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errorsFlash as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <?= $content ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
