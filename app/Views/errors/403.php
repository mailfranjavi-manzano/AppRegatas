<div class="text-center py-5">
  <h1 class="display-1 text-warning">403</h1>
  <h3>Acceso denegado</h3>
  <p class="text-muted"><?= e($mensaje ?? 'No tienes permisos para acceder a esta sección.') ?></p>
  <a href="<?= url('dashboard') ?>" class="btn btn-primary">
    <i class="bi bi-house"></i> Volver al dashboard
  </a>
</div>
