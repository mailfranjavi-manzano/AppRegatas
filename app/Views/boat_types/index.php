<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><i class="bi bi-diagram-3"></i> Tipos de Barco</h3>
  <a href="<?= url('tipos-barco/crear') ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> Nuevo Tipo
  </a>
</div>
<?php $errorsFlash = \App\Core\Session::getFlash('errors'); ?>
<?php if ($errorsFlash): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errorsFlash as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-dark">
        <tr><th>Nombre</th><th>Rating TCF</th><th>Estado</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($types as $t): ?>
        <tr class="<?= !$t['activo'] ? 'table-secondary text-muted' : '' ?>">
          <td><strong><?= e($t['nombre']) ?></strong></td>
          <td><code><?= number_format($t['rating'], 3) ?></code></td>
          <td><?= $t['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
          <td class="text-end">
            <a href="<?= url('tipos-barco/' . $t['id'] . '/editar') ?>" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="POST" action="<?= url('tipos-barco/' . $t['id'] . '/toggle') ?>" class="d-inline">
              <?= csrf_field() ?>
              <button class="btn btn-sm <?= $t['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                <i class="bi bi-<?= $t['activo'] ? 'pause' : 'play' ?>"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$types): ?>
        <tr><td colspan="4" class="text-center text-muted py-4">No hay tipos de barco registrados.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
