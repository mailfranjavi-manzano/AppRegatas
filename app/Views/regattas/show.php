<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h3 class="mb-0"><i class="bi bi-trophy"></i> <?= e($regatta['nombre']) ?></h3>
    <small class="text-muted">
      <?= format_datetime($regatta['fecha_inicio'], 'd/m/Y') ?>
      <?php if ($regatta['lugar']): ?> · <?= e($regatta['lugar']) ?><?php endif; ?>
      <?php if ($regatta['juez_nombre']): ?> · Juez: <?= e($regatta['juez_nombre']) ?><?php endif; ?>
    </small>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?= regatta_estado_badge($regatta['estado']) ?>
    <?php if ($regatta['resultados_publicos']): ?>
      <a href="<?= url('pub/regata/' . $regatta['id']) ?>" target="_blank"
         class="btn btn-sm btn-outline-info">
        <i class="bi bi-globe"></i> Ver público
      </a>
    <?php endif; ?>
    <?php if (can('juez') && $regatta['estado'] !== 'cerrada'): ?>
      <a href="<?= url('regatas/' . $regatta['id'] . '/editar') ?>"
         class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-pencil"></i> Editar
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-4">
  <!-- Acciones rápidas -->
  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-semibold"><i class="bi bi-people"></i> Inscripciones</div>
      <div class="card-body">
        <p class="display-6 mb-0"><?= e($regatta['num_inscritos'] ?? 0) ?> barcos</p>
      </div>
      <div class="card-footer bg-transparent">
        <a href="<?= url('regatas/' . $regatta['id'] . '/inscripciones') ?>"
           class="btn btn-primary btn-sm">
          <i class="bi bi-person-plus"></i> Gestionar inscripciones
        </a>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-semibold"><i class="bi bi-list-ol"></i> Clasificación</div>
      <div class="card-body">
        <p class="text-muted small mb-0">Ver la clasificación final por puntos con desempates.</p>
      </div>
      <div class="card-footer bg-transparent">
        <a href="<?= url('regatas/' . $regatta['id'] . '/reporte/final') ?>"
           class="btn btn-success btn-sm">
          <i class="bi bi-list-ol"></i> Ver clasificación
        </a>
      </div>
    </div>
  </div>

  <?php if (can('juez') && $regatta['estado'] !== 'cerrada'): ?>
  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-semibold"><i class="bi bi-gear"></i> Acciones</div>
      <div class="card-body d-flex flex-column gap-2">
        <form method="POST" action="<?= url('regatas/' . $regatta['id'] . '/generar-mangas') ?>">
          <?= csrf_field() ?>
          <button class="btn btn-outline-primary btn-sm w-100">
            <i class="bi bi-grid-3x3-gap"></i> Generar mangas (1–<?= e($regatta['max_mangas']) ?>)
          </button>
        </form>
        <form method="POST" action="<?= url('regatas/' . $regatta['id'] . '/toggle-publico') ?>">
          <?= csrf_field() ?>
          <button class="btn btn-outline-info btn-sm w-100">
            <i class="bi bi-<?= $regatta['resultados_publicos'] ? 'eye-slash' : 'eye' ?>"></i>
            <?= $regatta['resultados_publicos'] ? 'Ocultar resultados' : 'Publicar resultados' ?>
          </button>
        </form>
        <?php if (can('admin')): ?>
        <form method="POST" action="<?= url('regatas/' . $regatta['id'] . '/cerrar') ?>"
              onsubmit="return confirm('¿Cerrar definitivamente la regata? Esta acción no se puede deshacer.')">
          <?= csrf_field() ?>
          <button class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-lock"></i> Cerrar regata
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Listado de mangas -->
<h5><i class="bi bi-flag"></i> Mangas</h5>
<?php if (!$heats): ?>
<div class="alert alert-warning">
  No hay mangas generadas.
  <?php if (can('juez')): ?>
  Usa el botón "Generar mangas" para crearlas.
  <?php endif; ?>
</div>
<?php else: ?>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-<?= min(count($heats), 6) ?> g-2 mb-4">
  <?php foreach ($heats as $h): ?>
  <div class="col">
    <a href="<?= url('regatas/' . $regatta['id'] . '/mangas/' . $h['numero_manga']) ?>"
       class="card h-100 text-decoration-none <?= $h['estado'] === 'cerrada' ? 'border-success' : 'border-primary' ?> shadow-sm">
      <div class="card-body text-center py-3">
        <div class="fs-3 fw-bold <?= $h['estado'] === 'cerrada' ? 'text-success' : 'text-primary' ?>">
          M<?= e($h['numero_manga']) ?>
        </div>
        <div class="small">
          <?php if ($h['hora_salida']): ?>
            <i class="bi bi-clock"></i> <?= format_datetime($h['hora_salida'], 'H:i') ?>
          <?php else: ?>
            <span class="text-muted">Sin salida</span>
          <?php endif; ?>
        </div>
        <div class="mt-1">
          <?= $h['estado'] === 'cerrada'
            ? '<span class="badge bg-success">Cerrada</span>'
            : '<span class="badge bg-primary">Abierta</span>' ?>
        </div>
        <?php if ($h['num_resultados'] > 0): ?>
          <small class="text-muted"><?= e($h['num_resultados']) ?> resultados</small>
        <?php endif; ?>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
