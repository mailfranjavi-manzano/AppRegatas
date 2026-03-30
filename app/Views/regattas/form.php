<?php $isEdit = $regatta !== null; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><?= $isEdit ? '<i class="bi bi-pencil"></i> Editar Regata' : '<i class="bi bi-plus-lg"></i> Nueva Regata' ?></h3>
  <a href="<?= url('regatas') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>
<?php $errorsFlash = \App\Core\Session::getFlash('errors'); ?>
<?php if ($errorsFlash): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errorsFlash as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row"><div class="col-lg-7">
<form method="POST" action="<?= $isEdit ? url('regatas/' . $regatta['id']) : url('regatas') ?>">
  <?= csrf_field() ?>
  <div class="card shadow-sm">
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre de la regata <span class="text-danger">*</span></label>
        <input type="text" name="nombre" class="form-control" required
               value="<?= e($regatta['nombre'] ?? '') ?>" placeholder="Trofeo Verano 2026">
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label fw-semibold">Fecha de inicio <span class="text-danger">*</span></label>
          <input type="date" name="fecha_inicio" class="form-control" required
                 value="<?= e($regatta['fecha_inicio'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label fw-semibold">Nº máximo de mangas <span class="text-danger">*</span></label>
          <input type="number" name="max_mangas" class="form-control" required min="1" max="20"
                 value="<?= e($regatta['max_mangas'] ?? 3) ?>">
          <div class="form-text">Si se disputan ≥3 mangas, puntúan las 2 mejores.</div>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Lugar / Puerto</label>
        <input type="text" name="lugar" class="form-control"
               value="<?= e($regatta['lugar'] ?? '') ?>" placeholder="Puerto Deportivo Norte">
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Juez responsable</label>
        <input type="text" name="juez_nombre" class="form-control"
               value="<?= e($regatta['juez_nombre'] ?? '') ?>" placeholder="Nombre del juez">
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Estado</label>
        <select name="estado" class="form-select">
          <?php foreach (['borrador','publicada','cerrada'] as $est): ?>
          <option value="<?= $est ?>" <?= ($regatta['estado'] ?? 'borrador') === $est ? 'selected' : '' ?>>
            <?= ucfirst($est) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg"></i> <?= $isEdit ? 'Guardar cambios' : 'Crear regata' ?>
      </button>
      <a href="<?= url('regatas') ?>" class="btn btn-outline-secondary ms-2">Cancelar</a>
    </div>
  </div>
</form>
</div></div>
