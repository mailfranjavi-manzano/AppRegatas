<div class="d-flex justify-content-between align-items-center mb-3">
  <h3><i class="bi bi-people"></i> Usuarios del Club</h3>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-dark">
        <tr>
          <th>Usuario</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Rol</th>
          <th>Estado</th>
          <th>Registrado</th>
          <th class="text-end">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr class="<?= !$u['activo'] ? 'table-secondary text-muted' : '' ?>">
          <td><strong><?= e($u['username']) ?></strong></td>
          <td><?= e($u['nombre_completo']) ?></td>
          <td class="small"><?= e($u['email']) ?></td>
          <td><?= role_badge($u['role']) ?></td>
          <td><?= $u['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
          <td><small><?= format_datetime($u['created_at'], 'd/m/Y') ?></small></td>
          <td class="text-end">
            <!-- Cambiar rol -->
            <form method="POST" action="<?= url('usuarios/' . $u['id'] . '/rol') ?>" class="d-inline">
              <?= csrf_field() ?>
              <select name="role" class="form-select form-select-sm d-inline-block w-auto">
                <?php foreach (['oficial','juez','admin'] as $r): ?>
                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-outline-secondary" title="Cambiar rol">
                <i class="bi bi-check"></i>
              </button>
            </form>
            <!-- Toggle activo -->
            <form method="POST" action="<?= url('usuarios/' . $u['id'] . '/toggle') ?>" class="d-inline">
              <?= csrf_field() ?>
              <button class="btn btn-sm <?= $u['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                <i class="bi bi-<?= $u['activo'] ? 'pause' : 'play' ?>"></i>
              </button>
            </form>
            <!-- Reset password -->
            <button class="btn btn-sm btn-outline-danger"
                    data-bs-toggle="modal"
                    data-bs-target="#modalPass<?= $u['id'] ?>">
              <i class="bi bi-key"></i>
            </button>
          </td>
        </tr>
        <!-- Modal reset password -->
        <div class="modal fade" id="modalPass<?= $u['id'] ?>" tabindex="-1">
          <div class="modal-dialog">
            <form method="POST" action="<?= url('usuarios/' . $u['id'] . '/password') ?>">
              <?= csrf_field() ?>
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Cambiar contraseña — <?= e($u['username']) ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <label class="form-label">Nueva contraseña</label>
                    <input type="password" name="new_password" class="form-control" required
                           minlength="8" placeholder="Mínimo 8 caracteres">
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                  <button type="submit" class="btn btn-danger">Cambiar contraseña</button>
                </div>
              </div>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$users): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Sin usuarios registrados.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
