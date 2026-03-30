<?php $isEdit = $club !== null; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h3><?= $isEdit ? '<i class="bi bi-pencil"></i> Editar Club' : '<i class="bi bi-plus-lg"></i> Nuevo Club' ?></h3>
  <a href="<?= url('superadmin') ?>" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left"></i> Volver
  </a>
</div>

<div class="row">
  <div class="col-lg-8">
    <form method="POST"
          action="<?= $isEdit ? url('superadmin/clubs/' . $club['id']) : url('superadmin/clubs') ?>"
          enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="card shadow-sm mb-4">
        <div class="card-header"><strong>Datos del club</strong></div>
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nombre del club <span class="text-danger">*</span></label>
            <input type="text" name="nombre" class="form-control" required
                   value="<?= e($club['nombre'] ?? '') ?>" id="nombreClub">
          </div>

          <?php if (!$isEdit): ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Slug (identificador URL)</label>
            <input type="text" name="slug" class="form-control" id="slugClub"
                   placeholder="nautic-barcelona (auto-generado si vacío)">
            <div class="form-text">Solo letras minúsculas, números y guiones. Se usa en el nombre de la BD.</div>
          </div>
          <?php else: ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Slug</label>
            <input type="text" class="form-control" value="<?= e($club['slug']) ?>" disabled>
            <div class="form-text">El slug no puede modificarse una vez creado el club.</div>
          </div>
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label fw-semibold">Logo del club</label>
            <?php if ($isEdit && $club['logo_path']): ?>
            <div class="mb-2">
              <img src="<?= url('uploads/' . $club['logo_path']) ?>" alt="Logo actual"
                   style="max-height:80px;border-radius:6px;">
              <small class="text-muted ms-2">Logo actual</small>
            </div>
            <?php endif; ?>
            <input type="file" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG o WebP. Máx. <?= UPLOAD_MAX_MB ?>MB.</div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-4">
        <div class="card-header"><strong>Configuración SMTP (email)</strong></div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-8 mb-3">
              <label class="form-label">Host SMTP</label>
              <input type="text" name="smtp_host" class="form-control"
                     value="<?= e($club['smtp_host'] ?? '') ?>" placeholder="smtp.ejemplo.com">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Puerto</label>
              <input type="number" name="smtp_port" class="form-control"
                     value="<?= e($club['smtp_port'] ?? 587) ?>">
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Usuario SMTP</label>
              <input type="text" name="smtp_user" class="form-control"
                     value="<?= e($club['smtp_user'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Contraseña SMTP</label>
              <input type="password" name="smtp_pass" class="form-control"
                     placeholder="<?= $isEdit ? '(sin cambios si vacío)' : '' ?>">
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Email remitente</label>
              <input type="email" name="smtp_from" class="form-control"
                     value="<?= e($club['smtp_from'] ?? '') ?>" placeholder="noreply@club.es">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Nombre remitente</label>
              <input type="text" name="smtp_name" class="form-control"
                     value="<?= e($club['smtp_name'] ?? '') ?>" placeholder="Náutic Barcelona">
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg"></i> <?= $isEdit ? 'Guardar cambios' : 'Crear club' ?>
        </button>
        <a href="<?= url('superadmin') ?>" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<script>
// Auto-generar slug desde nombre
document.getElementById('nombreClub')?.addEventListener('input', function() {
  const slugEl = document.getElementById('slugClub');
  if (slugEl && !slugEl.value) {
    slugEl.value = this.value.toLowerCase()
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  }
});
</script>
