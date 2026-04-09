// Admin/js/admin.js

// ── Modales ──────────────────────────────────────
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

// Cerrar al hacer clic fuera
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// Cerrar con Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open')
            .forEach(m => m.classList.remove('open'));
  }
});

// ── Sidebar móvil — cerrar al hacer clic fuera ───
document.addEventListener('click', e => {
  const sidebar = document.getElementById('sidebar');
  const toggle  = document.querySelector('.menu-toggle');
  if (sidebar && sidebar.classList.contains('open') &&
      !sidebar.contains(e.target) && e.target !== toggle) {
    sidebar.classList.remove('open');
  }
});

// ── Auto-generar slug desde nombre ───────────────
const nombreInput = document.querySelector('input[name="nombre"]');
const slugInput   = document.querySelector('input[name="slug"]');

if (nombreInput && slugInput) {
  nombreInput.addEventListener('input', () => {
    if (!slugInput.dataset.edited) {
      slugInput.value = nombreInput.value
        .toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-');
    }
  });
  slugInput.addEventListener('input', () => {
    slugInput.dataset.edited = 'true';
  });
}
