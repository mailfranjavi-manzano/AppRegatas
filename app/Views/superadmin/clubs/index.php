<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-buildings"></i> Clubs / Tenants</h3>
  <a href="<?= url('superadmin/clubs/crear') ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> Nuevo Club
  </a>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Club</th>
          <th>Slug</th>
          <th>BD MySQL</th>
          <th>SMTP</th>
          <th>Estado</th>
          <th>Creado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clubs as $club): ?>
        <tr class="<?= !$club['activo'] ? 'table-secondary text-muted' : '' ?>">
          <td><?= e($club['id']) ?></td>
          <td>
            <?php if ($club['logo_path']): ?>
              <img src="<?= url('uploads/' . $club['logo_path']) ?>" alt="logo"
                   style="width:28px;height:28px;object-fit:cover;border-radius:4px;" class="me-1">
            <?php endif; ?>
            <strong><?= e($club['nombre']) ?></strong>
          </td>
          <td><code><?= e($club['slug']) ?></code></td>
          <td><small class="text-muted"><?= e($club['db_name']) ?></small></td>
          <td>
            <?php if ($club['smtp_host']): ?>
              <span class="badge bg-success"><i class="bi bi-envelope-check"></i> Config.</span>
            <?php else: ?>
              <span class="badge bg-secondary">Sin SMTP</span>
            <?php endif; ?>
          </td>
          <td>
            <?= $club['activo']
              ? '<span class="badge bg-success">Activo</span>'
              : '<span class="badge bg-secondary">Inactivo</span>' ?>
          </td>
          <td><small><?= format_datetime($club['created_at'], 'd/m/Y') ?></small></td>
          <td class="text-end">
            <a href="<?= url('superadmin/clubs/' . $club['id'] . '/editar') ?>"
               class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="POST" action="<?= url('superadmin/clubs/' . $club['id'] . '/toggle') ?>"
                  class="d-inline"
                  onsubmit="return confirm('¿Cambiar estado del club?')">
              <?= csrf_field() ?>
              <button class="btn btn-sm <?= $club['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                <i class="bi bi-<?= $club['activo'] ? 'pause' : 'play' ?>"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$clubs): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No hay clubs registrados.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
