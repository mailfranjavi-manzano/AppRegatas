<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Página no encontrada — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container text-center py-5">
  <h1 class="display-1 text-primary">404</h1>
  <h3>Página no encontrada</h3>
  <p class="text-muted">La ruta <code><?= e($uri ?? '') ?></code> no existe.</p>
  <a href="<?= url('') ?>" class="btn btn-primary">
    <i class="bi bi-house"></i> Inicio
  </a>
</div>
</body>
</html>
