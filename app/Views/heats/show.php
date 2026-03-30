<?php
  $heatClosed = $heat['estado'] === 'cerrada';
  $canEdit    = can('oficial') && !$heatClosed;
  $canJuez    = can('juez') && !$heatClosed;
?>

<!-- Navegación entre mangas -->
<nav class="no-print mb-2">
  <a href="<?= url('regatas/' . $regatta['id']) ?>" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left"></i> <?= e($regatta['nombre']) ?>
  </a>
  <?php foreach ($allHeats as $ah): ?>
    <a href="<?= url('regatas/' . $regatta['id'] . '/mangas/' . $ah['numero_manga']) ?>"
       class="btn btn-sm <?= $ah['numero_manga'] == $heat['numero_manga'] ? 'btn-primary' : 'btn-outline-secondary' ?> <?= $ah['estado'] === 'cerrada' ? 'border-success' : '' ?>">
      M<?= e($ah['numero_manga']) ?>
    </a>
  <?php endforeach; ?>
</nav>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <h4 class="mb-0">
      <i class="bi bi-flag"></i> Manga <?= e($heat['numero_manga']) ?>
      <?= $heatClosed ? '<span class="badge bg-success ms-2">Cerrada</span>' : '<span class="badge bg-primary ms-2">Abierta</span>' ?>
    </h4>
    <small class="text-muted"><?= e($regatta['nombre']) ?></small>
  </div>
  <div class="d-flex gap-2 flex-wrap no-print">
    <?php if ($canJuez): ?>
      <form method="POST"
            action="<?= url('regatas/'.$regatta['id'].'/mangas/'.$heat['numero_manga'].'/calcular') ?>">
        <?= csrf_field() ?>
        <button class="btn btn-outline-info">
          <i class="bi bi-calculator"></i> Calcular manga
        </button>
      </form>
      <form method="POST"
            action="<?= url('regatas/'.$regatta['id'].'/mangas/'.$heat['numero_manga'].'/cerrar') ?>"
            onsubmit="return confirm('¿Cerrar la manga? Se calculará y quedará definitiva.')">
        <?= csrf_field() ?>
        <button class="btn btn-success">
          <i class="bi bi-lock"></i> Cerrar manga
        </button>
      </form>
    <?php endif; ?>
    <?php if (can('admin') && $heatClosed): ?>
      <form method="POST"
            action="<?= url('regatas/'.$regatta['id'].'/mangas/'.$heat['numero_manga'].'/reabrir') ?>"
            onsubmit="return confirm('¿Reabrir esta manga?')">
        <?= csrf_field() ?>
        <button class="btn btn-outline-warning btn-sm">
          <i class="bi bi-unlock"></i> Reabrir
        </button>
      </form>
    <?php endif; ?>
    <a href="<?= url('regatas/'.$regatta['id'].'/reporte/manga/'.$heat['id']) ?>"
       class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-file-earmark-text"></i> Reporte
    </a>
  </div>
</div>

<!-- Hora de salida -->
<div class="card shadow-sm mb-3 no-print">
  <div class="card-body py-2">
    <?php if ($canJuez): ?>
    <form method="POST"
          action="<?= url('regatas/'.$regatta['id'].'/mangas/'.$heat['numero_manga'].'/salida') ?>"
          class="row g-2 align-items-center">
      <?= csrf_field() ?>
      <div class="col-auto">
        <label class="col-form-label fw-semibold">
          <i class="bi bi-flag-fill text-warning"></i> Hora de Salida
        </label>
      </div>
      <div class="col-auto">
        <input type="datetime-local" name="hora_salida" class="form-control"
               value="<?= e(datetime_local_value($heat['hora_salida'])) ?>"
               required>
      </div>
      <div class="col-auto">
        <button class="btn btn-warning btn-sm">
          <i class="bi bi-save"></i> Guardar salida
        </button>
      </div>
    </form>
    <?php else: ?>
    <strong><i class="bi bi-flag-fill text-warning"></i> Salida:</strong>
    <?= $heat['hora_salida'] ? format_datetime($heat['hora_salida']) : '<span class="text-muted">Sin definir</span>' ?>
    <?php endif; ?>
  </div>
</div>

<!-- Tabla de resultados -->
<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center">
    <strong><?= count($results) ?> barcos inscritos</strong>
    <?php if ($heatClosed): ?>
      <span class="badge bg-success"><i class="bi bi-check-circle"></i> Resultados definitivos</span>
    <?php elseif (!$heat['hora_salida']): ?>
      <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle"></i> Define la hora de salida</span>
    <?php else: ?>
      <span class="badge bg-info text-dark">Capturando llegadas</span>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle table-sm" id="tablaResultados">
      <thead class="table-dark">
        <tr>
          <th class="text-center">#</th>
          <th>Nº Vela</th>
          <th class="d-none d-md-table-cell">Barco / Tipo</th>
          <th class="d-none d-md-table-cell">Patrón / Proel</th>
          <th>Rating</th>
          <th>Estado</th>
          <?php if ($heat['hora_salida']): ?>
          <th>Hora llegada</th>
          <th class="d-none d-md-table-cell">Real</th>
          <th class="d-none d-md-table-cell">Corregido</th>
          <?php endif; ?>
          <th class="text-center">Pos.</th>
          <th class="text-center fw-bold">Pts</th>
          <?php if ($canEdit && $heat['hora_salida']): ?><th class="no-print">Acción</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $r): ?>
        <tr id="row-<?= $r['id'] ?>"
            class="<?= $r['estado_resultado'] === 'DNC' && !$heatClosed ? 'table-secondary' : '' ?>
                   <?= in_array($r['estado_resultado'], ['DSQ','OCS','RAF']) ? 'table-danger bg-opacity-25' : '' ?>">
          <td class="text-center text-muted small"><?= e($r['posicion'] ?? '—') ?></td>
          <td class="fw-bold"><?= e($r['numero_vela']) ?></td>
          <td class="d-none d-md-table-cell small">
            <?= e($r['nombre_barco'] ?: $r['tipo_nombre']) ?>
          </td>
          <td class="d-none d-md-table-cell small">
            <?= e($r['nombre_patron']) ?>
            <?php if ($r['nombre_proel']): ?><br><?= e($r['nombre_proel']) ?><?php endif; ?>
          </td>
          <td><small><code><?= number_format($r['rating_aplicado'], 3) ?></code></small></td>

          <!-- Estado resultado -->
          <td>
            <?php if ($canEdit && $heat['hora_salida']): ?>
            <select name="estado_resultado" class="form-select form-select-sm estado-select"
                    data-result-id="<?= $r['id'] ?>" style="min-width:90px;">
              <?php foreach (['OK','DNC','OCS','DNS','DNF','DSQ','RAF'] as $st): ?>
              <option value="<?= $st ?>" <?= $r['estado_resultado'] === $st ? 'selected' : '' ?>>
                <?= $st ?>
              </option>
              <?php endforeach; ?>
            </select>
            <?php else: ?>
              <?= estado_resultado_badge($r['estado_resultado']) ?>
            <?php endif; ?>
          </td>

          <?php if ($heat['hora_salida']): ?>
          <!-- Hora llegada -->
          <td>
            <?php if ($canEdit): ?>
            <input type="datetime-local" class="form-control form-control-sm hora-llegada"
                   data-result-id="<?= $r['id'] ?>"
                   style="min-width:165px;"
                   value="<?= e(datetime_local_value($r['hora_llegada'])) ?>"
                   <?= $r['estado_resultado'] !== 'OK' ? 'disabled' : '' ?>>
            <?php else: ?>
              <?= $r['hora_llegada'] ? format_datetime($r['hora_llegada'], 'H:i:s') : '—' ?>
            <?php endif; ?>
          </td>
          <td class="d-none d-md-table-cell text-end small font-monospace">
            <?= format_seconds($r['tiempo_real_seg']) ?>
          </td>
          <td class="d-none d-md-table-cell text-end small font-monospace fw-bold">
            <?= format_seconds($r['tiempo_corregido_seg']) ?>
          </td>
          <?php endif; ?>

          <td class="text-center">
            <?php if ($r['posicion']): ?>
              <span class="badge <?= $r['posicion'] <= 3 ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                <?= e($r['posicion']) ?>
              </span>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td class="text-center fw-bold">
            <?= $r['puntos'] > 0 ? number_format($r['puntos'], 0) : '—' ?>
          </td>

          <?php if ($canEdit && $heat['hora_salida']): ?>
          <td class="no-print">
            <button class="btn btn-sm btn-primary btn-guardar"
                    data-result-id="<?= $r['id'] ?>">
              <i class="bi bi-save2"></i>
            </button>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?>
        <tr><td colspan="12" class="text-center text-muted py-4">
          No hay barcos inscritos. <a href="<?= url('regatas/'.$regatta['id'].'/inscripciones') ?>">Inscribir barcos</a>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($canEdit && $heat['hora_salida']): ?>
<script>
// Habilitar/deshabilitar hora de llegada según estado
document.querySelectorAll('.estado-select').forEach(sel => {
  sel.addEventListener('change', function() {
    const row = this.closest('tr');
    const horaInput = row.querySelector('.hora-llegada');
    if (horaInput) {
      horaInput.disabled = (this.value !== 'OK');
      if (this.value !== 'OK') horaInput.value = '';
    }
  });
});

// Guardar resultado via fetch (sin recargar página en móvil)
const csrfToken = document.querySelector('[name="_csrf"]')?.value || '';

document.querySelectorAll('.btn-guardar').forEach(btn => {
  btn.addEventListener('click', async function() {
    const rid  = this.dataset.resultId;
    const row  = document.getElementById('row-' + rid);
    const estado     = row.querySelector('.estado-select')?.value;
    const horaLlegada = row.querySelector('.hora-llegada')?.value || '';
    const body = new URLSearchParams({
      _csrf: csrfToken,
      estado_resultado: estado,
      hora_llegada: horaLlegada,
    });

    this.disabled = true;
    this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    try {
      const resp = await fetch('<?= url('resultados') ?>/' + rid, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: body,
      });
      const data = await resp.json();
      if (data.ok) {
        this.innerHTML = '<i class="bi bi-check-circle text-success"></i>';
        row.classList.add('table-success');
        setTimeout(() => {
          row.classList.remove('table-success');
          this.innerHTML = '<i class="bi bi-save2"></i>';
          this.disabled = false;
        }, 2000);
      } else {
        alert('Error: ' + data.msg);
        this.innerHTML = '<i class="bi bi-save2"></i>';
        this.disabled = false;
      }
    } catch (e) {
      alert('Error de conexión.');
      this.innerHTML = '<i class="bi bi-save2"></i>';
      this.disabled = false;
    }
  });
});
</script>
<?php endif; ?>
