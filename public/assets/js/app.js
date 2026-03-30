/**
 * AppRegatas — JS Vanilla helpers
 */

// -------------------------------------------------------
// Confirmar acciones destructivas
// -------------------------------------------------------
document.addEventListener('DOMContentLoaded', function () {

  // Auto-dismiss alerts after 5s
  document.querySelectorAll('.alert.alert-success, .alert.alert-info').forEach(el => {
    setTimeout(() => {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
      bsAlert?.close();
    }, 5000);
  });

  // Tooltip Bootstrap (elementos con data-bs-toggle="tooltip")
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
  });

  // Rellenar hora actual en inputs datetime-local vacíos al hacer focus
  document.querySelectorAll('input[type="datetime-local"][data-now-on-focus]').forEach(inp => {
    inp.addEventListener('focus', function () {
      if (!this.value) {
        const now = new Date();
        now.setSeconds(0, 0);
        this.value = now.toISOString().slice(0, 16);
      }
    });
  });

  // Confirmar formularios de borrado/toggle destructivo
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', function (e) {
      if (!confirm(this.dataset.confirm)) {
        e.preventDefault();
      }
    });
  });

  // Preview de imagen al seleccionar archivo
  document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    input.addEventListener('change', function () {
      const previewId = this.dataset.preview;
      const preview = document.getElementById(previewId);
      if (!preview || !this.files[0]) return;
      const reader = new FileReader();
      reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
      reader.readAsDataURL(this.files[0]);
    });
  });

});

// -------------------------------------------------------
// Helper: formatear segundos a MM:SS desde JS
// -------------------------------------------------------
function formatSeconds(seconds) {
  if (!seconds) return '—';
  const m = Math.floor(seconds / 60);
  const s = seconds % 60;
  return `${m}:${String(s).padStart(2, '0')}`;
}
