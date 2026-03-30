<div class="card shadow-sm">
  <div class="card-body p-4">
    <h5 class="card-title mb-4"><i class="bi bi-key"></i> Restablecer contraseña</h5>
    <p class="text-muted small">Selecciona tu club e introduce tu email. Te enviaremos un enlace para crear una nueva contraseña.</p>
    <form method="POST" action="<?= url('reset-password') ?>">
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
      <div class="mb-4">
        <label class="form-label fw-semibold">Email</label>
        <input type="email" name="email" class="form-control" required placeholder="tu@email.com">
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-send"></i> Enviar enlace
        </button>
      </div>
    </form>
  </div>
</div>
<div class="text-center mt-3 small">
  <a href="<?= url('login') ?>">Volver al inicio de sesión</a>
</div>
