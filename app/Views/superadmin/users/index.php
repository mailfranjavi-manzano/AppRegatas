<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><i class="bi bi-shield-person"></i> Super Administradores</h3>
</div>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-dark">
        <tr><th>ID</th><th>Usuario</th><th>Estado</th><th>Creado</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['id']) ?></td>
          <td><?= e($u['username']) ?></td>
          <td><?= $u['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
          <td><small><?= format_datetime($u['created_at']) ?></small></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted small mt-3">
  <i class="bi bi-info-circle"></i>
  La gestión de super-admins se realiza directamente en la base de datos maestra por seguridad.
</p>
