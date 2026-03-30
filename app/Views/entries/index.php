<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4><i class="bi bi-people"></i> Inscripciones</h4>
    <small class="text-muted"><?= e($regatta['nombre']) ?></small>
  </div>
  <a href="<?= url('regatas/' . $regatta['id']) ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Volver
  </a>
</div>

<!-- Inscritos actuales -->
<div class="card shadow-sm mb-4">
  <div class="card-header d-flex justify-content-between">
    <strong>Inscritos (<?= count($entries) ?>)</strong>
    <small class="text-muted">N2 = <?= count($entries) ?> barcos</small>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Nº Vela</th>
          <th>Barco / Tipo</th>
          <th>Patrón / Proel</th>
          <th>Rating</th>
          <th>Estado</th>
          <th>Inter.</th>
          <?php if (can('juez')): ?><th></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($entries as $e): ?>
        <tr>
          <td class="fw-bold"><?= e($e['numero_vela']) ?></td>
          <td>
            <?= e($e['nombre_barco'] ?: $e['tipo_nombre']) ?>
            <br><small class="text-muted"><?= e($e['tipo_nombre']) ?></small>
          </td>
          <td>
            <?= e($e['nombre_patron']) ?>
            <?php if ($e['nombre_proel']): ?>
              <br><small class="text-muted"><?= e($e['nombre_proel']) ?></small>
            <?php endif; ?>
          </td>
          <td>
            <?php if (can('juez')): ?>
            <form method="POST" action="<?= url('regatas/'.$regatta['id'].'/inscripciones/'.$e['id'].'/rating') ?>"
                  class="d-flex gap-1">
              <?= csrf_field() ?>
              <input type="number" name="rating_aplicado" class="form-control form-control-sm"
                     style="width:90px;" step="0.001" min="0.1" max="5"
                     value="<?= e($e['rating_aplicado']) ?>">
              <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-check"></i></button>
            </form>
            <?php else: ?>
              <code><?= number_format($e['rating_aplicado'], 3) ?></code>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $e['estado_inscripcion'] === 'definitiva' ? 'bg-success' : 'bg-warning text-dark' ?>">
              <?= ucfirst($e['estado_inscripcion']) ?>
            </span>
          </td>
          <td>
            <?= $e['interseries'] ? '<span class="badge bg-info text-dark">Sí</span>' : '<span class="text-muted">—</span>' ?>
          </td>
          <?php if (can('admin')): ?>
          <td>
            <form method="POST"
                  action="<?= url('regatas/'.$regatta['id'].'/inscripciones/'.$e['id'].'/delete') ?>"
                  onsubmit="return confirm('¿Eliminar inscripción de '+<?= json_encode($e['numero_vela']) ?>+'?')">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (!$entries): ?>
        <tr><td colspan="7" class="text-center text-muted py-3">Sin inscritos aún.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Formulario nueva inscripción -->
<?php if (can('juez') && $regatta['estado'] !== 'cerrada'): ?>
<div class="card shadow-sm">
  <div class="card-header fw-semibold"><i class="bi bi-person-plus"></i> Añadir barco</div>
  <div class="card-body">
    <?php if ($available): ?>
    <form method="POST" action="<?= url('regatas/' . $regatta['id'] . '/inscripciones') ?>"
          class="row g-2 align-items-end">
      <?= csrf_field() ?>
      <div class="col-md-4">
        <label class="form-label">Barco (Nº Vela)</label>
        <select name="boat_id" class="form-select" id="boatSelect" required>
          <option value="">— Seleccionar —</option>
          <?php foreach ($available as $b): ?>
          <option value="<?= e($b['id']) ?>"
                  data-rating="<?= e($b['rating_default']) ?>">
            <?= e($b['numero_vela']) ?> — <?= e($b['nombre_patron']) ?> (<?= e($b['tipo_nombre']) ?>)
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Rating aplicado</label>
        <input type="number" name="rating_aplicado" id="ratingApl" class="form-control"
               step="0.001" min="0.1" max="5" required placeholder="0.820">
      </div>
      <div class="col-md-2">
        <label class="form-label">Estado</label>
        <select name="estado_inscripcion" class="form-select">
          <option value="provisional">Provisional</option>
          <option value="definitiva">Definitiva</option>
        </select>
      </div>
      <div class="col-md-2">
        <div class="form-check mt-4">
          <input type="checkbox" name="interseries" value="1" class="form-check-input" id="interseries">
          <label class="form-check-label" for="interseries">Interseries</label>
        </div>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-plus-lg"></i> Inscribir
        </button>
      </div>
    </form>
    <?php else: ?>
    <p class="text-muted mb-0">Todos los barcos activos ya están inscritos.</p>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<script>
document.getElementById('boatSelect')?.addEventListener('change', function() {
  const r = this.options[this.selectedIndex]?.dataset.rating;
  if (r) document.getElementById('ratingApl').value = r;
});
</script>
