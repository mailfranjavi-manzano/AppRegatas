<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><i class="bi bi-compass"></i> Barcos</h3>
  <?php if (can('admin')): ?>
  <a href="<?= url('barcos/crear') ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> Nuevo Barco
  </a>
  <?php endif; ?>
</div>

<!-- Filtro rápido -->
<div class="row mb-3">
  <div class="col-md-4">
    <input type="text" id="filtroBarcos" class="form-control" placeholder="Buscar por vela, patrón o club...">
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle" id="tablaBarcos">
      <thead class="table-dark">
        <tr>
          <th>Nº Vela</th>
          <th>Tipo</th>
          <th>Rating</th>
          <th>Patrón</th>
          <th>Proel</th>
          <th>Club</th>
          <th>Estado</th>
          <?php if (can('admin')): ?><th></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($boats as $b): ?>
        <tr class="<?= !$b['activo'] ? 'table-secondary text-muted' : '' ?>">
          <td>
            <?php if ($b['foto_path']): ?>
              <img src="<?= url('uploads/' . $b['foto_path']) ?>" alt=""
                   style="width:28px;height:28px;object-fit:cover;border-radius:4px;" class="me-1">
            <?php endif; ?>
            <a href="<?= url('barcos/' . $b['id']) ?>" class="fw-bold text-decoration-none">
              <?= e($b['numero_vela']) ?>
            </a>
            <?php if ($b['nombre_barco']): ?>
              <small class="text-muted"><?= e($b['nombre_barco']) ?></small>
            <?php endif; ?>
          </td>
          <td><?= e($b['tipo_nombre']) ?></td>
          <td><code><?= number_format($b['rating_default'], 3) ?></code></td>
          <td><?= e($b['nombre_patron']) ?></td>
          <td><?= e($b['nombre_proel']) ?></td>
          <td><?= e($b['club']) ?></td>
          <td><?= $b['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
          <?php if (can('admin')): ?>
          <td class="text-end">
            <a href="<?= url('barcos/' . $b['id'] . '/editar') ?>" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="POST" action="<?= url('barcos/' . $b['id'] . '/toggle') ?>" class="d-inline">
              <?= csrf_field() ?>
              <button class="btn btn-sm <?= $b['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                <i class="bi bi-<?= $b['activo'] ? 'pause' : 'play' ?>"></i>
              </button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (!$boats): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No hay barcos registrados.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.getElementById('filtroBarcos').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('#tablaBarcos tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});
</script>
