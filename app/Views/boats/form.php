<?php $isEdit = $boat !== null; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><?= $isEdit ? '<i class="bi bi-pencil"></i> Editar Barco' : '<i class="bi bi-plus-lg"></i> Nuevo Barco' ?></h3>
  <a href="<?= url('barcos') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>
<?php $errorsFlash = \App\Core\Session::getFlash('errors'); ?>
<?php if ($errorsFlash): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errorsFlash as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST"
      action="<?= $isEdit ? url('barcos/' . $boat['id']) : url('barcos') ?>"
      enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-lg-8">
      <div class="card shadow-sm mb-3">
        <div class="card-header fw-semibold">Identificación</div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Nº Vela <span class="text-danger">*</span></label>
              <input type="text" name="numero_vela" class="form-control text-uppercase" required
                     value="<?= e($boat['numero_vela'] ?? '') ?>" placeholder="Ej: C42, ESP-77">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Tipo de barco <span class="text-danger">*</span></label>
              <select name="boat_type_id" class="form-select" required id="tipoSelect">
                <option value="">— Seleccionar —</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t['id']) ?>" data-rating="<?= e($t['rating']) ?>"
                  <?= ($boat['boat_type_id'] ?? 0) == $t['id'] ? 'selected' : '' ?>>
                  <?= e($t['nombre']) ?> (<?= number_format($t['rating'], 3) ?>)
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Rating TCF <span class="text-danger">*</span></label>
              <input type="number" name="rating_default" class="form-control" required
                     step="0.001" min="0.1" max="5" id="ratingInput"
                     value="<?= e($boat['rating_default'] ?? '') ?>"
                     placeholder="Auto al elegir tipo">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nombre barco / patrocinador</label>
            <input type="text" name="nombre_barco" class="form-control"
                   value="<?= e($boat['nombre_barco'] ?? '') ?>" placeholder="Ej: Tramontana, Repsol">
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-header fw-semibold">Tripulación</div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Patrón <span class="text-danger">*</span></label>
              <input type="text" name="nombre_patron" class="form-control" required
                     value="<?= e($boat['nombre_patron'] ?? '') ?>" placeholder="Apellidos, Nombre">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Proel</label>
              <input type="text" name="nombre_proel" class="form-control"
                     value="<?= e($boat['nombre_proel'] ?? '') ?>" placeholder="Apellidos, Nombre">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Club de procedencia</label>
            <input type="text" name="club" class="form-control"
                   value="<?= e($boat['club'] ?? '') ?>" placeholder="Ej: Club Náutic Barcelona">
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-header fw-semibold">Foto y notas</div>
        <div class="card-body">
          <?php if ($isEdit && $boat['foto_path']): ?>
          <div class="mb-2">
            <img src="<?= url('uploads/' . $boat['foto_path']) ?>" alt="Foto actual"
                 style="max-height:120px;border-radius:6px;">
          </div>
          <?php endif; ?>
          <div class="mb-3">
            <label class="form-label">Foto del barco</label>
            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG o WebP. Máx. <?= UPLOAD_MAX_MB ?>MB.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Notas</label>
            <textarea name="notas" class="form-control" rows="3"
                      placeholder="Observaciones, historial, etc."><?= e($boat['notas'] ?? '') ?></textarea>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg"></i> <?= $isEdit ? 'Guardar cambios' : 'Registrar barco' ?>
        </button>
        <a href="<?= url('barcos') ?>" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </div>
  </div>
</form>

<script>
// Auto-rellenar rating al seleccionar tipo
document.getElementById('tipoSelect')?.addEventListener('change', function() {
  const rating = this.options[this.selectedIndex]?.dataset.rating;
  if (rating) document.getElementById('ratingInput').value = rating;
});
</script>
