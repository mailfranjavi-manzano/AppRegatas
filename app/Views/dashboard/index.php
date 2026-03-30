<h3 class="mb-4">
  <i class="bi bi-speedometer2"></i> Dashboard
  <small class="text-muted fs-6 ms-2"><?= e(\App\Core\Session::clubNombre()) ?></small>
</h3>

<!-- Stats cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card text-white bg-primary shadow-sm h-100">
      <div class="card-body text-center">
        <div class="display-5 fw-bold"><?= e($numRegatas) ?></div>
        <div><i class="bi bi-trophy"></i> Regatas</div>
      </div>
      <div class="card-footer text-center bg-transparent border-0">
        <a href="<?= url('regatas') ?>" class="btn btn-sm btn-light">Ver todas</a>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card text-white bg-success shadow-sm h-100">
      <div class="card-body text-center">
        <div class="display-5 fw-bold"><?= e($numBarcos) ?></div>
        <div><i class="bi bi-compass"></i> Barcos</div>
      </div>
      <div class="card-footer text-center bg-transparent border-0">
        <a href="<?= url('barcos') ?>" class="btn btn-sm btn-light">Ver todos</a>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card text-white bg-info shadow-sm h-100">
      <div class="card-body text-center">
        <div class="display-5 fw-bold"><?= e($numTipos) ?></div>
        <div><i class="bi bi-diagram-3"></i> Tipos barco</div>
      </div>
      <?php if (can('admin')): ?>
      <div class="card-footer text-center bg-transparent border-0">
        <a href="<?= url('tipos-barco') ?>" class="btn btn-sm btn-light">Gestionar</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card text-white bg-secondary shadow-sm h-100">
      <div class="card-body text-center">
        <div class="display-5 fw-bold"><?= e(ucfirst(\App\Core\Session::userRole())) ?></div>
        <div><i class="bi bi-person-badge"></i> Tu rol</div>
      </div>
    </div>
  </div>
</div>

<!-- Regatas activas -->
<?php if ($activeRegattas): ?>
<h5><i class="bi bi-trophy text-primary"></i> Regatas en curso</h5>
<div class="row row-cols-1 row-cols-md-2 g-3 mb-4">
  <?php foreach ($activeRegattas as $r): ?>
  <div class="col">
    <div class="card shadow-sm border-primary h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
          <h6 class="card-title mb-1">
            <a href="<?= url('regatas/' . $r['id']) ?>" class="text-decoration-none">
              <?= e($r['nombre']) ?>
            </a>
          </h6>
          <?= regatta_estado_badge($r['estado']) ?>
        </div>
        <p class="card-text text-muted small mb-1">
          <i class="bi bi-calendar3"></i> <?= format_datetime($r['fecha_inicio'], 'd/m/Y') ?>
          &nbsp;·&nbsp;
          <i class="bi bi-people"></i> <?= e($r['num_inscritos']) ?> barcos
          &nbsp;·&nbsp;
          <i class="bi bi-flag"></i> <?= e($r['mangas_cerradas']) ?>/<?= e($r['total_mangas']) ?> mangas
        </p>
      </div>
      <div class="card-footer bg-transparent">
        <a href="<?= url('regatas/' . $r['id'] . '/reporte/final') ?>"
           class="btn btn-sm btn-outline-success">
          <i class="bi bi-list-ol"></i> Clasificación
        </a>
        <?php if ($r['total_mangas'] > 0 && can('oficial')): ?>
        <a href="<?= url('regatas/' . $r['id'] . '/mangas/1') ?>"
           class="btn btn-sm btn-outline-primary">
          <i class="bi bi-stopwatch"></i> Mangas
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Acciones rápidas -->
<h5 class="mt-2"><i class="bi bi-lightning-charge"></i> Acciones rápidas</h5>
<div class="d-flex gap-2 flex-wrap">
  <?php if (can('juez')): ?>
  <a href="<?= url('regatas/crear') ?>" class="btn btn-primary">
    <i class="bi bi-plus-circle"></i> Nueva Regata
  </a>
  <?php endif; ?>
  <?php if (can('admin')): ?>
  <a href="<?= url('barcos/crear') ?>" class="btn btn-success">
    <i class="bi bi-plus-circle"></i> Nuevo Barco
  </a>
  <a href="<?= url('tipos-barco/crear') ?>" class="btn btn-info text-white">
    <i class="bi bi-plus-circle"></i> Nuevo Tipo
  </a>
  <?php endif; ?>
  <a href="<?= url('regatas') ?>" class="btn btn-outline-secondary">
    <i class="bi bi-trophy"></i> Ver regatas
  </a>
</div>
