<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Error interno — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container text-center py-5">
  <h1 class="display-1 text-danger">500</h1>
  <h3>Error interno del servidor</h3>
  <p class="text-muted">Ha ocurrido un error inesperado. Por favor, inténtalo más tarde.</p>
  <a href="<?= url('') ?>" class="btn btn-primary">Inicio</a>
</div>
</body>
</html>
