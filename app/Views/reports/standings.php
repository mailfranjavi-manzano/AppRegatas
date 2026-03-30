<?php
  $mangasDisputadas = count($closedHeats);
  $descarte = $mangasDisputadas >= 3;
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <div>
    <h4><i class="bi bi-list-ol"></i> Clasificación Final</h4>
    <small class="text-muted"><?= e($regatta['nombre']) ?></small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('regatas/'.$regatta['id'].'/export/final.csv') ?>"
       class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-download"></i> CSV
    </a>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-printer"></i> Imprimir
    </button>
    <a href="<?= url('regatas/'.$regatta['id']) ?>" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Volver
    </a>
  </div>
</div>

<!-- Cabecera de impresión -->
<div class="print-header text-center mb-3">
  <h3><?= e($regatta['nombre']) ?></h3>
  <h5>Clasificación Final</h5>
  <small>
    Mangas disputadas: <?= $mangasDisputadas ?>
    <?= $descarte ? '(puntúan las 2 mejores por barco)' : '' ?>
    &nbsp;·&nbsp; Fecha: <?= date('d/m/Y H:i') ?>
  </small>
  <hr>
</div>

<?php if (!$standings): ?>
<div class="alert alert-info">
  No hay mangas cerradas aún. Cierra al menos una manga para ver la clasificación.
</div>
<?php else: ?>

<!-- Info de mangas -->
<div class="mb-3 d-flex gap-2 flex-wrap no-print">
  <?php foreach ($allHeats as $h): ?>
    <?php $closed = $h['estado'] === 'cerrada'; ?>
    <a href="<?= url('regatas/'.$regatta['id'].'/reporte/manga/'.$h['id']) ?>"
       class="btn btn-sm <?= $closed ? 'btn-success' : 'btn-outline-secondary' ?>">
      M<?= e($h['numero_manga']) ?>
      <?= $closed ? '<i class="bi bi-check"></i>' : '' ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($descarte): ?>
<div class="alert alert-info small no-print">
  <i class="bi bi-info-circle"></i>
  <strong>Descarte activo:</strong> Con <?= $mangasDisputadas ?> mangas disputadas, cada barco suma solo las <strong>2 mejores</strong>.
  Las columnas con <code>*</code> son mangas descartadas (no suman al total).
</div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-bordered table-sm mb-0 align-middle" id="tablaClasificacion">
      <thead class="table-dark">
        <tr>
          <th class="text-center">Pos.</th>
          <th>Nº Vela</th>
          <th>Barco</th>
          <th class="d-none d-md-table-cell">Patrón / Proel</th>
          <th class="d-none d-md-table-cell text-center">Rating</th>
          <?php foreach ($closedHeats as $h): ?>
          <th class="text-center">M<?= e($h['numero_manga']) ?></th>
          <?php endforeach; ?>
          <th class="text-center table-warning fw-bold">TOTAL</th>
          <th class="d-none d-md-table-cell text-center no-print">Desempate</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($standings as $s): ?>
        <?php
          $pos = $s['posicion_final'];
          $rowClass = match($pos) { 1 => 'table-warning', 2 => 'table-light', 3 => 'table-light', default => '' };
        ?>
        <tr class="<?= $rowClass ?>">
          <td class="text-center fw-bold">
            <?php if ($pos === 1): ?><i class="bi bi-trophy-fill text-warning"></i>
            <?php elseif ($pos === 2): ?><i class="bi bi-award-fill text-secondary"></i>
            <?php elseif ($pos === 3): ?><i class="bi bi-award-fill text-danger" style="opacity:.7"></i>
            <?php else: ?><?= $pos ?>
            <?php endif; ?>
          </td>
          <td class="fw-bold"><?= e($s['numero_vela']) ?></td>
          <td>
            <?= e($s['nombre_barco'] ?? '') ?: '<span class="text-muted">—</span>' ?>
            <br><small class="text-muted"><?= e($s['tipo_nombre']) ?></small>
          </td>
          <td class="d-none d-md-table-cell small">
            <?= e($s['nombre_patron']) ?>
            <?php if ($s['nombre_proel']): ?><br><?= e($s['nombre_proel']) ?><?php endif; ?>
          </td>
          <td class="d-none d-md-table-cell text-center">
            <small><code><?= number_format($s['rating_aplicado'], 3) ?></code></small>
          </td>
          <?php foreach ($closedHeats as $h): ?>
          <?php
            $pts       = $s['puntos_por_manga'][$h['id']] ?? null;
            $puntua    = in_array($h['id'], $s['mangas_que_puntuan']);
            $esDescarte = $descarte && !$puntua;
          ?>
          <td class="text-center <?= $esDescarte ? 'text-muted' : '' ?>">
            <?php if ($pts !== null): ?>
              <span class="<?= $esDescarte ? 'text-decoration-line-through' : ($pts == 1 ? 'fw-bold text-success' : '') ?>">
                <?= number_format($pts, 0) ?>
              </span>
              <?= $esDescarte ? '<small class="text-muted">*</small>' : '' ?>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <?php endforeach; ?>
          <td class="text-center fw-bold table-warning fs-6">
            <?= number_format($s['total_puntos'], 0) ?>
          </td>
          <td class="d-none d-md-table-cell text-center no-print">
            <small class="text-muted">
              <?php
                $tieStr = [];
                foreach ($s['posiciones_conteo'] as $p => $cnt) {
                    if ($cnt > 0) $tieStr[] = $cnt . '×' . $p . 'º';
                }
                echo implode(', ', array_slice($tieStr, 0, 4));
              ?>
            </small>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="mt-3 small text-muted no-print">
  <strong>Desempate:</strong>
  1º) Mayor número de primeros puestos en mangas que puntúan.
  2º) Mayor número de segundos (etc.).
  3º) Mejor resultado en última manga disputada.
  4º) Número de vela ascendente.
  <?php if ($descarte): ?>
  <br><strong>Descarte:</strong> * = manga no contabilizada en el total.
  <?php endif; ?>
</div>

<?php endif; ?>
