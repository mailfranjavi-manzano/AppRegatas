<div class="card shadow-sm">
  <div class="card-body p-4">
    <h5 class="card-title mb-4"><i class="bi bi-lock"></i> Nueva contraseña</h5>
    <form method="POST" action="<?= url('reset-password/' . e($token)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="club_id" value="<?= e($clubId) ?>">
      <div class="mb-3">
        <label class="form-label fw-semibold">Nueva contraseña</label>
        <input type="password" name="password" class="form-control" required
               autocomplete="new-password" placeholder="Mínimo 8 caracteres">
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold">Repetir contraseña</label>
        <input type="password" name="password2" class="form-control" required autocomplete="new-password">
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="bi bi-check-circle"></i> Guardar contraseña
        </button>
      </div>
    </form>
  </div>
</div>
