<?php $isEdit = $type !== null; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><?= $isEdit ? '<i class="bi bi-pencil"></i> Editar Tipo' : '<i class="bi bi-plus-lg"></i> Nuevo Tipo' ?></h3>
  <a href="<?= url('tipos-barco') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>
<?php $errorsFlash = \App\Core\Session::getFlash('errors'); ?>
<?php if ($errorsFlash): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errorsFlash as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row"><div class="col-md-6">
<form method="POST" action="<?= $isEdit ? url('tipos-barco/' . $type['id']) : url('tipos-barco') ?>">
  <?= csrf_field() ?>
  <div class="card shadow-sm">
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
        <input type="text" name="nombre" class="form-control" required
               value="<?= e($type['nombre'] ?? '') ?>" placeholder="Ej: Tornado, F18, A-Class">
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Rating TCF <span class="text-danger">*</span></label>
        <input type="number" name="rating" class="form-control" required
               step="0.001" min="0.1" max="5"
               value="<?= e($type['rating'] ?? '1.000') ?>"
               placeholder="0.820">
        <div class="form-text">Tiempo Corregido = Tiempo Real × Rating. Rango típico: 0.700–1.100.</div>
      </div>
      <?php if ($isEdit): ?>
      <div class="mb-3 form-check">
        <input type="checkbox" name="update_boats" value="1" class="form-check-input" id="updateBoats">
        <label class="form-check-label" for="updateBoats">
          Actualizar el rating_default de todos los barcos de este tipo
        </label>
      </div>
      <?php endif; ?>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg"></i> <?= $isEdit ? 'Guardar' : 'Crear tipo' ?>
      </button>
      <a href="<?= url('tipos-barco') ?>" class="btn btn-outline-secondary ms-2">Cancelar</a>
    </div>
  </div>
</form>
</div></div>
