<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><i class="bi bi-compass"></i> Barco <?= e($boat['numero_vela']) ?></h3>
  <div>
    <?php if (can('admin')): ?>
    <a href="<?= url('barcos/' . $boat['id'] . '/editar') ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-pencil"></i> Editar
    </a>
    <?php endif; ?>
    <a href="<?= url('barcos') ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left"></i> Volver
    </a>
  </div>
</div>

<div class="row">
  <div class="col-md-3 text-center mb-3">
    <?php if ($boat['foto_path']): ?>
      <img src="<?= url('uploads/' . $boat['foto_path']) ?>" alt="Foto"
           class="img-fluid rounded shadow-sm" style="max-height:200px;">
    <?php else: ?>
      <div class="bg-light border rounded d-flex align-items-center justify-content-center"
           style="height:150px;">
        <i class="bi bi-compass text-muted" style="font-size:3rem;"></i>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-md-9">
    <table class="table table-borderless">
      <tr><th width="160">Nº Vela</th><td><strong class="fs-5"><?= e($boat['numero_vela']) ?></strong></td></tr>
      <?php if ($boat['nombre_barco']): ?>
      <tr><th>Nombre</th><td><?= e($boat['nombre_barco']) ?></td></tr>
      <?php endif; ?>
      <tr><th>Tipo</th><td><?= e($boat['tipo_nombre']) ?></td></tr>
      <tr><th>Rating TCF</th><td><code><?= number_format($boat['rating_default'], 3) ?></code></td></tr>
      <tr><th>Patrón</th><td><?= e($boat['nombre_patron']) ?></td></tr>
      <tr><th>Proel</th><td><?= e($boat['nombre_proel'] ?: '—') ?></td></tr>
      <tr><th>Club</th><td><?= e($boat['club'] ?: '—') ?></td></tr>
      <tr><th>Estado</th><td><?= $boat['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td></tr>
      <?php if ($boat['notas']): ?>
      <tr><th>Notas</th><td class="text-muted small"><?= nl2br(e($boat['notas'])) ?></td></tr>
      <?php endif; ?>
    </table>
  </div>
</div>
