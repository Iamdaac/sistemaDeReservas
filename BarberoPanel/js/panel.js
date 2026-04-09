// BarberoPanel/js/panel.js
document.addEventListener('DOMContentLoaded', function () {

  // Cerrar sidebar al hacer click fuera (móvil)
  document.addEventListener('click', function (e) {
    const sidebar = document.querySelector('.sidebar');
    const toggle  = document.querySelector('.sidebar-toggle');
    if (sidebar && sidebar.classList.contains('open')) {
      if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    }
  });

  // Auto-ocultar alertas después de 4s
  const alerts = document.querySelectorAll('.alert-success, .alert-error');
  alerts.forEach(a => {
    setTimeout(() => {
      a.style.transition = 'opacity .5s';
      a.style.opacity = '0';
      setTimeout(() => a.remove(), 500);
    }, 4000);
  });

});
