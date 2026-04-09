<?php
// BarberoPanel/includes/topbar.php
$hoy = date('d \d\e F, Y');
?>
<div class="topbar">
  <div class="topbar-left">
    <button class="sidebar-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">
      <i class="fas fa-bars"></i>
    </button>
    <span class="topbar-date"><?php echo $hoy; ?></span>
  </div>
  <div class="topbar-right">
    <div class="topbar-user">
      <div class="user-avatar"><?php echo strtoupper(substr($barbero_nombre ?? 'B', 0, 1)); ?></div>
      <div>
        <div class="user-name"><?php echo htmlspecialchars($barbero_nombre ?? ''); ?></div>
        <div class="user-role text-sm text-muted"><?php echo ($barbero_rol ?? '') === 'admin_barberia' ? 'Admin' : 'Barbero'; ?></div>
      </div>
    </div>
  </div>
</div>
