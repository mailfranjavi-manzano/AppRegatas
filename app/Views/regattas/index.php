<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><i class="bi bi-trophy"></i> Regatas</h3>
  <?php if (can('juez')): ?>
  <a href="<?= url('regatas/crear') ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> Nueva Regata
  </a>
  <?php endif; ?>
</div>

<?php if (!$regattas): ?>
<div class="alert alert-info">No hay regatas registradas aún.</div>
<?php else: ?>
<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
  <?php foreach ($regattas as $r): ?>
  <div class="col">
    <div class="card h-100 shadow-sm <?= $r['estado'] === 'cerrada' ? 'opacity-75' : '' ?>">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <?= regatta_estado_badge($r['estado']) ?>
          <?php if ($r['resultados_publicos']): ?>
            <span class="badge bg-info text-dark"><i class="bi bi-globe"></i> Público</span>
          <?php endif; ?>
        </div>
        <h5 class="card-title mb-1">
          <a href="<?= url('regatas/' . $r['id']) ?>" class="text-decoration-none">
            <?= e($r['nombre']) ?>
          </a>
        </h5>
        <?php if ($r['lugar']): ?>
          <p class="card-text text-muted small mb-1">
            <i class="bi bi-geo-alt"></i> <?= e($r['lugar']) ?>
          </p>
        <?php endif; ?>
        <p class="card-text text-muted small mb-2">
          <i class="bi bi-calendar3"></i> <?= format_datetime($r['fecha_inicio'], 'd/m/Y') ?>
          &nbsp;·&nbsp;
          <i class="bi bi-flag"></i> <?= e($r['num_mangas']) ?>/<?= e($r['max_mangas']) ?> mangas
          &nbsp;·&nbsp;
          <i class="bi bi-people"></i> <?= e($r['num_inscritos']) ?> barcos
        </p>
        <?php if ($r['juez_nombre']): ?>
          <p class="card-text small"><strong>Juez:</strong> <?= e($r['juez_nombre']) ?></p>
        <?php endif; ?>
      </div>
      <div class="card-footer bg-transparent">
        <a href="<?= url('regatas/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">
          <i class="bi bi-eye"></i> Ver
        </a>
        <a href="<?= url('regatas/' . $r['id'] . '/reporte/final') ?>" class="btn btn-sm btn-outline-success">
          <i class="bi bi-list-ol"></i> Clasificación
        </a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
