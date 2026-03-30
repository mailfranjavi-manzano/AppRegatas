<?php
  $mangasDisputadas = count($closedHeats);
  $descarte = $mangasDisputadas >= 3;
?>

<div class="text-center mb-4">
  <?php if (!empty($club['logo_path'])): ?>
    <img src="<?= url('uploads/' . $club['logo_path']) ?>" alt="Logo"
         style="max-height:70px;" class="mb-2">
  <?php endif; ?>
  <h3 class="fw-bold"><?= e($regatta['nombre']) ?></h3>
  <p class="text-muted">
    <?php if ($regatta['lugar']): ?>
      <i class="bi bi-geo-alt"></i> <?= e($regatta['lugar']) ?> &nbsp;·&nbsp;
    <?php endif; ?>
    <i class="bi bi-calendar3"></i> <?= format_datetime($regatta['fecha_inicio'], 'd/m/Y') ?>
    <?php if ($regatta['juez_nombre']): ?>
      &nbsp;·&nbsp; <i class="bi bi-person-badge"></i> Juez: <?= e($regatta['juez_nombre']) ?>
    <?php endif; ?>
  </p>
  <?= regatta_estado_badge($regatta['estado']) ?>
  <p class="text-muted small mt-1">
    <?= $mangasDisputadas ?> manga(s) disputada(s)
    <?= $descarte ? '· Puntúan las 2 mejores' : '' ?>
  </p>
</div>

<!-- Tabs: clasificación + mangas -->
<ul class="nav nav-tabs mb-3 no-print" id="tabRegata" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabClasificacion">
      <i class="bi bi-list-ol"></i> Clasificación
    </button>
  </li>
  <?php foreach ($closedHeats as $h): ?>
  <li class="nav-item" role="presentation">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabManga<?= $h['id'] ?>">
      M<?= e($h['numero_manga']) ?>
    </button>
  </li>
  <?php endforeach; ?>
</ul>

<div class="tab-content">
  <!-- Clasificación general -->
  <div class="tab-pane fade show active" id="tabClasificacion">
    <?php if (!$standings): ?>
    <div class="alert alert-info text-center">La clasificación se publicará cuando se cierren las mangas.</div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead class="table-dark">
          <tr>
            <th class="text-center">Pos.</th>
            <th>Barco</th>
            <th>Patrón / Proel</th>
            <?php foreach ($closedHeats as $h): ?>
            <th class="text-center">M<?= e($h['numero_manga']) ?></th>
            <?php endforeach; ?>
            <th class="text-center table-warning fw-bold">Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($standings as $s): ?>
          <?php $pos = $s['posicion_final']; ?>
          <tr class="<?= $pos === 1 ? 'table-warning' : '' ?>">
            <td class="text-center fw-bold">
              <?php if ($pos === 1): ?><i class="bi bi-trophy-fill text-warning"></i>
              <?php elseif ($pos <= 3): ?><i class="bi bi-award text-secondary"></i>
              <?php else: ?><?= $pos ?>
              <?php endif; ?>
            </td>
            <td>
              <strong><?= e($s['numero_vela']) ?></strong>
              <?php if (!empty($s['nombre_barco'])): ?>
                <br><small class="text-muted"><?= e($s['nombre_barco']) ?></small>
              <?php endif; ?>
            </td>
            <td class="small">
              <?= e($s['nombre_patron']) ?>
              <?php if ($s['nombre_proel']): ?><br><?= e($s['nombre_proel']) ?><?php endif; ?>
            </td>
            <?php foreach ($closedHeats as $h): ?>
            <?php
              $pts = $s['puntos_por_manga'][$h['id']] ?? null;
              $puntua = in_array($h['id'], $s['mangas_que_puntuan']);
              $esDescarte = $descarte && !$puntua;
            ?>
            <td class="text-center <?= $esDescarte ? 'text-muted' : '' ?>">
              <?php if ($pts !== null): ?>
                <span class="<?= $esDescarte ? 'text-decoration-line-through' : '' ?>">
                  <?= number_format($pts, 0) ?>
                </span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <?php endforeach; ?>
            <td class="text-center fw-bold table-warning"><?= number_format($s['total_puntos'], 0) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($descarte): ?>
    <p class="text-muted small">
      <i class="bi bi-info-circle"></i> Tachado = manga descartada (no puntúa).
    </p>
    <?php endif; ?>
    <?php endif; ?>
  </div>

  <!-- Tabs de mangas cerradas -->
  <?php foreach ($closedHeats as $h): ?>
  <div class="tab-pane fade" id="tabManga<?= $h['id'] ?>">
    <?php
      $hResults = DB::tenant()->prepare(
          "SELECT r.posicion, b.numero_vela, b.nombre_patron, bt.nombre AS tipo_nombre,
                  e.rating_aplicado, r.estado_resultado,
                  r.tiempo_real_seg, r.tiempo_corregido_seg, r.puntos
           FROM results r
           JOIN entries e ON r.entry_id=e.id
           JOIN boats b ON e.boat_id=b.id
           JOIN boat_types bt ON b.boat_type_id=bt.id
           WHERE r.heat_id=?
           ORDER BY
             CASE r.estado_resultado WHEN 'OK' THEN 0 ELSE 1 END,
             r.posicion ASC, b.numero_vela ASC"
      );
      $hResults->execute([$h['id']]);
      $hRows = $hResults->fetchAll();
    ?>
    <p class="text-muted small mb-2">
      Salida: <?= format_datetime($h['hora_salida']) ?>
    </p>
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead class="table-dark">
          <tr>
            <th>Pos.</th><th>Nº Vela</th><th>Patrón</th><th>Tipo</th>
            <th>Rating</th><th>Estado</th><th>T. Real</th><th>T. Corr.</th><th>Pts</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($hRows as $r): ?>
          <tr>
            <td><?= $r['posicion'] ?? '—' ?></td>
            <td><strong><?= e($r['numero_vela']) ?></strong></td>
            <td><?= e($r['nombre_patron']) ?></td>
            <td><small><?= e($r['tipo_nombre']) ?></small></td>
            <td><small><code><?= number_format($r['rating_aplicado'], 3) ?></code></small></td>
            <td><?= estado_resultado_badge($r['estado_resultado']) ?></td>
            <td class="font-monospace small"><?= format_seconds($r['tiempo_real_seg']) ?></td>
            <td class="font-monospace small fw-bold"><?= format_seconds($r['tiempo_corregido_seg']) ?></td>
            <td class="fw-bold"><?= $r['puntos'] > 0 ? number_format($r['puntos'], 0) : '—' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endforeach; ?>
</div>
