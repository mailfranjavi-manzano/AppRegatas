<div class="card shadow-sm">
  <div class="card-body p-4">
    <h5 class="card-title mb-4"><i class="bi bi-box-arrow-in-right"></i> Iniciar sesión</h5>
    <form method="POST" action="<?= url('login') ?>">
      <?= csrf_field() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Club</label>
        <select name="club_id" class="form-select" required>
          <option value="">— Selecciona tu club —</option>
          <?php foreach ($clubs as $club): ?>
            <option value="<?= e($club['id']) ?>"><?= e($club['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Usuario o Email</label>
        <input type="text" name="username" class="form-control" required autofocus
               autocomplete="username" placeholder="usuario o email">
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Contraseña</label>
        <input type="password" name="password" class="form-control" required
               autocomplete="current-password" placeholder="contraseña">
      </div>

      <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="bi bi-box-arrow-in-right"></i> Entrar
        </button>
      </div>
    </form>
  </div>
</div>

<div class="text-center mt-3 small">
  <a href="<?= url('register') ?>">¿No tienes cuenta? Regístrate</a>
  &nbsp;·&nbsp;
  <a href="<?= url('reset-password') ?>">¿Olvidaste tu contraseña?</a>
</div>
