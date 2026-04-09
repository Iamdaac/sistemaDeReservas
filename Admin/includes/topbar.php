<?php
// Admin/includes/topbar.php
$titles = [
    'index'     => ['Dashboard',        'Resumen global · Trimly SaaS'],
    'barberias' => ['Barberías',        'Gestiona todas las barberías registradas'],
    'reservas'  => ['Reservas',         'Todas las citas de la plataforma'],
    'planes'    => ['Planes',           'Gestión de planes y precios'],
    'pagos'     => ['Pagos',            'Verificación de transferencias bancarias'],
    'admins'    => ['Administradores',  'Cuentas de acceso al sistema'],
    'config'    => ['Configuración',    'Ajustes generales del sistema'],
];
$cur   = basename($_SERVER['PHP_SELF'], '.php');
$title = $titles[$cur][0] ?? 'Panel';
$sub   = $titles[$cur][1] ?? 'Trimly SaaS';
?>
<div class="topbar">
  <div style="display:flex;align-items:center;gap:16px;">
    <button class="menu-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">
      <i class="fas fa-bars"></i>
    </button>
    <div class="topbar-left">
      <h1><?php echo $title; ?></h1>
      <p><?php echo $sub; ?></p>
    </div>
  </div>
  <div class="topbar-right">
    <a href="pagos.php" class="topbar-btn" title="Pagos pendientes">
      <i class="fas fa-bell"></i>
      <?php
        try {
            global $conn;
            $pend = $conn->query("SELECT COUNT(*) FROM pagos WHERE estado='pendiente'")->fetchColumn();
            if ($pend > 0) echo "<span class='notif-dot'></span>";
        } catch(Exception $e) {}
      ?>
    </a>
    <a href="barberias.php?action=nueva" class="btn-new">
      <i class="fas fa-plus"></i> Nueva Barbería
    </a>
  </div>
</div>
