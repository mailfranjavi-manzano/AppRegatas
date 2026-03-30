<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <div>
    <h4><i class="bi bi-file-earmark-text"></i> Reporte — Manga <?= e($heat['numero_manga']) ?></h4>
    <small class="text-muted"><?= e($regatta['nombre']) ?></small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('regatas/'.$regatta['id'].'/export/manga/'.$heat['id'].'.csv') ?>"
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
  <h5>Manga <?= e($heat['numero_manga']) ?> &mdash; Resultados</h5>
  <small>
    Salida: <?= $heat['hora_salida'] ? format_datetime($heat['hora_salida']) : 'N/D' ?>
    &nbsp;·&nbsp; Manga: <?= $heat['estado'] === 'cerrada' ? 'Cerrada' : 'Abierta' ?>
    &nbsp;·&nbsp; Fecha impresión: <?= date('d/m/Y H:i') ?>
  </small>
  <hr>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-bordered table-sm mb-0 align-middle">
      <thead class="table-dark">
        <tr>
          <th class="text-center">Pos.</th>
          <th>Nº Vela</th>
          <th>Barco / Tipo</th>
          <th>Patrón</th>
          <th>Proel</th>
          <th class="text-center">Rating</th>
          <th class="text-center">Estado</th>
          <th class="text-end">T. Real</th>
          <th class="text-end">T. Corregido</th>
          <th class="text-center fw-bold">Pts</th>
          <th class="no-print">Comentarios</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $r): ?>
        <tr>
          <td class="text-center">
            <?php if ($r['posicion'] && $r['posicion'] <= 3): ?>
              <span class="badge bg-warning text-dark"><?= e($r['posicion']) ?></span>
            <?php elseif ($r['posicion']): ?>
              <?= e($r['posicion']) ?>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
          <td class="fw-bold"><?= e($r['numero_vela']) ?></td>
          <td>
            <?= e($r['nombre_barco'] ?: $r['tipo_nombre']) ?>
            <br><small class="text-muted"><?= e($r['tipo_nombre']) ?></small>
          </td>
          <td><?= e($r['nombre_patron']) ?></td>
          <td><?= e($r['nombre_proel'] ?: '—') ?></td>
          <td class="text-center"><code><?= number_format($r['rating_aplicado'], 3) ?></code></td>
          <td class="text-center"><?= estado_resultado_badge($r['estado_resultado']) ?></td>
          <td class="text-end font-monospace"><?= format_seconds($r['tiempo_real_seg']) ?></td>
          <td class="text-end font-monospace fw-bold"><?= format_seconds($r['tiempo_corregido_seg']) ?></td>
          <td class="text-center fw-bold">
            <?= $r['puntos'] > 0 ? number_format($r['puntos'], 0) : '—' ?>
          </td>
          <td class="no-print small text-muted"><?= e($r['comentarios'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?>
        <tr><td colspan="11" class="text-center text-muted py-3">Sin resultados.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="mt-3 small text-muted no-print">
  <strong>Leyenda:</strong>
  DNC = No salió (N2+1 pts) &nbsp;·&nbsp;
  DNS/OCS/DNF/DSQ/RAF = N1+1 pts &nbsp;·&nbsp;
  T. Corregido = round(T. Real × Rating TCF)
</div>
