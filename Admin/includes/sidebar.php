<?php
// Admin/includes/sidebar.php
$current = basename($_SERVER['PHP_SELF'], '.php');
function nav($page, $icon, $label, $current, $badge = '') {
    $active = ($current === $page || $current === str_replace('.php','',$page)) ? 'active' : '';
    $b = $badge ? "<span class='nav-badge'>$badge</span>" : '';
    echo "<a class='nav-item $active' href='{$page}.php'><i class='fas fa-$icon'></i> $label $b</a>";
}
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">✂️</div>
    <span class="logo-text">Trim<span>ly</span></span>
    <span class="logo-badge">ADMIN</span>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">Principal</div>
    <?php nav('index',     'chart-treemap',   'Dashboard',        $current); ?>
    <?php nav('barberias', 'store',           'Barberías',        $current); ?>
    <?php nav('reservas',  'calendar-check',  'Reservas',         $current); ?>

    <div class="nav-section-title">Gestión</div>
    <?php nav('planes',    'layer-group',     'Planes',           $current); ?>
    <?php nav('pagos',     'money-bill-transfer', 'Pagos',        $current); ?>
    <?php nav('usuarios',  'users',           'Usuarios',         $current); ?>

    <div class="nav-section-title">Sistema</div>
    <?php nav('admins',    'user-shield',     'Administradores',  $current); ?>
    <?php nav('config',    'gear',            'Configuración',    $current); ?>
  </nav>

  <div class="sidebar-bottom">
    <div class="admin-card">
      <div class="admin-avatar"><?php echo strtoupper(substr($admin_nombre,0,2)); ?></div>
      <div class="admin-info">
        <div class="admin-name"><?php echo htmlspecialchars($admin_nombre); ?></div>
        <div class="admin-role">superadmin</div>
      </div>
      <a href="logout.php" class="btn-logout" title="Cerrar sesión">
        <i class="fas fa-arrow-right-from-bracket"></i>
      </a>
    </div>
  </div>
</aside>
