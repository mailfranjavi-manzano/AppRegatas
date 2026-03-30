<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Resultados') ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= asset('css/styles.css') ?>">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary shadow-sm no-print">
  <div class="container">
    <span class="navbar-brand fw-bold">
      <i class="bi bi-wind"></i> <?= e(APP_NAME) ?>
    </span>
    <a href="<?= url('login') ?>" class="btn btn-outline-light btn-sm">
      <i class="bi bi-box-arrow-in-right"></i> Iniciar sesión
    </a>
  </div>
</nav>
<main class="container py-4">
  <?= $content ?>
</main>
<footer class="text-center text-muted small py-3 border-top no-print">
  <?= e(APP_NAME) ?> &mdash; Resultados públicos
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
