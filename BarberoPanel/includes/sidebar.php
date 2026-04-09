<?php
// BarberoPanel/includes/sidebar.php
$current = basename($_SERVER['PHP_SELF']);
$b_param = '?b=' . urlencode($barberia_slug ?? '');

$menu = [
    ['icon' => 'fa-gauge',        'label' => 'Dashboard',  'file' => 'index.php'],
    ['icon' => 'fa-calendar-check','label' => 'Reservas',  'file' => 'reservas.php'],
    ['icon' => 'fa-scissors',     'label' => 'Barberos',   'file' => 'barberos.php'],
    ['icon' => 'fa-list',         'label' => 'Servicios',  'file' => 'servicios.php'],
    ['icon' => 'fa-chart-bar',    'label' => 'Reportes',   'file' => 'reportes.php'],
    ['icon' => 'fa-calendar-days', 'label' => 'Calendario', 'file' => 'calendario.php'],
];
// Solo admin_barberia puede ver configuración
if (($barbero_rol ?? '') === 'admin_barberia') {
    $menu[] = ['icon' => 'fa-gear', 'label' => 'Configuración', 'file' => 'config.php'];
}
?>
<aside class="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon">✂️</span>
    <div>
      <div class="brand-name"><?php echo htmlspecialchars($barberia_nombre ?? 'Barbería'); ?></div>
      <div class="brand-role"><?php echo ($barbero_rol ?? '') === 'admin_barberia' ? 'Administrador' : 'Barbero'; ?></div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($menu as $item): ?>
    <a href="<?php echo $item['file'] . $b_param; ?>"
       class="nav-item <?php echo $current === $item['file'] ? 'active' : ''; ?>">
      <i class="fas <?php echo $item['icon']; ?>"></i>
      <span><?php echo $item['label']; ?></span>
    </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <a href="logout.php" class="nav-item nav-logout">
      <i class="fas fa-right-from-bracket"></i>
      <span>Cerrar sesión</span>
    </a>
  </div>
</aside>