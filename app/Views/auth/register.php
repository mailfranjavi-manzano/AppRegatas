<?php $old = $old ?? []; ?>
<div class="card shadow-sm">
  <div class="card-body p-4">
    <h5 class="card-title mb-4"><i class="bi bi-person-plus"></i> Crear cuenta</h5>
    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Club <span class="text-danger">*</span></label>
        <select name="club_id" class="form-select" required>
          <option value="">— Selecciona tu club —</option>
          <?php foreach ($clubs as $club): ?>
            <option value="<?= e($club['id']) ?>"
              <?= ($old['club_id'] ?? '') == $club['id'] ? 'selected' : '' ?>>
              <?= e($club['nombre']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre completo <span class="text-danger">*</span></label>
        <input type="text" name="nombre_completo" class="form-control" required
               value="<?= e($old['nombre_completo'] ?? '') ?>" placeholder="Nombre y apellidos">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control" required
               value="<?= e($old['email'] ?? '') ?>" autocomplete="email">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre de usuario <span class="text-danger">*</span></label>
        <input type="text" name="username" class="form-control" required
               value="<?= e($old['username'] ?? '') ?>"
               autocomplete="username" placeholder="Mínimo 3 caracteres">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Contraseña <span class="text-danger">*</span></label>
        <input type="password" name="password" class="form-control" required
               autocomplete="new-password" placeholder="Mínimo 8 caracteres">
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Repetir contraseña <span class="text-danger">*</span></label>
        <input type="password" name="password2" class="form-control" required
               autocomplete="new-password">
      </div>

      <p class="text-muted small">
        <i class="bi bi-info-circle"></i>
        Tu cuenta iniciará con rol <strong>Oficial</strong>. El administrador del club puede modificarlo.
      </p>

      <div class="d-grid">
        <button type="submit" class="btn btn-success btn-lg">
          <i class="bi bi-person-check"></i> Registrarme
        </button>
      </div>
    </form>
  </div>
</div>
<div class="text-center mt-3 small">
  <a href="<?= url('login') ?>">¿Ya tienes cuenta? Inicia sesión</a>
</div>
