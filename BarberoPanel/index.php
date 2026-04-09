<?php
// BarberoPanel/index.php — Dashboard del barbero/admin de barbería
require_once __DIR__ . '/includes/auth.php';

$hoy = date('Y-m-d');

// Stats de la barbería
$total_hoy    = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE barberia_id = :bid AND fecha = :f AND estado != 'cancelada'");
$total_hoy->execute([':bid' => $barberia_id, ':f' => $hoy]);
$total_hoy    = $total_hoy->fetchColumn();

$pendientes   = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE barberia_id = :bid AND estado = 'pendiente'");
$pendientes->execute([':bid' => $barberia_id]);
$pendientes   = $pendientes->fetchColumn();

$confirmadas  = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE barberia_id = :bid AND estado = 'confirmada' AND fecha = :f");
$confirmadas->execute([':bid' => $barberia_id, ':f' => $hoy]);
$confirmadas  = $confirmadas->fetchColumn();

$total_mes    = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE barberia_id = :bid AND MONTH(fecha) = MONTH(GETDATE()) AND YEAR(fecha) = YEAR(GETDATE()) AND estado != 'cancelada'");
$total_mes->execute([':bid' => $barberia_id]);
$total_mes    = $total_mes->fetchColumn();

// Reservas de hoy para mostrar en agenda
// Si es barbero (no admin), solo ve las suyas
$where_barbero = '';
$params_base   = [':bid' => $barberia_id, ':f' => $hoy];
if ($barbero_rol === 'barbero') {
    $where_barbero = " AND r.barbero = :bnombre";
    $params_base[':bnombre'] = $barbero_nombre;
}

$reservas_hoy = $conn->prepare(
    "SELECT r.*, u.nombre as usuario_nombre
     FROM reservas r
     LEFT JOIN usuarios u ON u.id = r.usuario_id
     WHERE r.barberia_id = :bid AND r.fecha = :f AND r.estado != 'cancelada'
     $where_barbero
     ORDER BY r.hora ASC"
);
$reservas_hoy->execute($params_base);
$reservas_hoy = $reservas_hoy->fetchAll(PDO::FETCH_ASSOC);

// Próximas reservas (mañana en adelante)
$proximas = $conn->prepare(
    "SELECT TOP 5 r.* FROM reservas r
     WHERE r.barberia_id = :bid AND r.fecha > :f AND r.estado NOT IN ('cancelada','completada')
     $where_barbero
     ORDER BY r.fecha ASC, r.hora ASC"
);
$proximas->execute($params_base);
$proximas = $proximas->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/panel.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <div class="page-header">
      <div>
        <h1 class="page-title">Buenos días ✂️</h1>
        <p class="page-sub">Hoy es <?php echo date('l, d \d\e F', strtotime($hoy)); ?></p>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
        <div class="stat-value"><?php echo $total_hoy; ?></div>
        <div class="stat-label">Citas hoy</div>
      </div>
      <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-value"><?php echo $pendientes; ?></div>
        <div class="stat-label">Pendientes</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value"><?php echo $confirmadas; ?></div>
        <div class="stat-label">Confirmadas hoy</div>
      </div>
      <div class="stat-card purple">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-value"><?php echo $total_mes; ?></div>
        <div class="stat-label">Reservas este mes</div>
      </div>
    </div>

    <div class="two-col">
      <!-- Agenda de hoy -->
      <div class="panel">
        <div class="panel-header">
          <span class="panel-title">Agenda de hoy</span>
          <a href="reservas.php?b=<?php echo urlencode($barberia_slug); ?>" class="panel-action">Ver todas →</a>
        </div>
        <div class="agenda-list">
          <?php if (empty($reservas_hoy)): ?>
            <div class="empty-day"><i class="fas fa-calendar-xmark"></i><p>No hay citas para hoy</p></div>
          <?php endif; ?>
          <?php foreach ($reservas_hoy as $r):
            $ec = ['pendiente'=>'badge-pend','confirmada'=>'badge-conf','cancelada'=>'badge-cancel','completada'=>'badge-active'];
          ?>
          <div class="agenda-item">
            <div class="agenda-hora"><?php echo substr($r['hora'],0,5); ?></div>
            <div class="agenda-info">
              <div class="fw6"><?php echo htmlspecialchars($r['nombre']); ?></div>
              <div class="text-sm text-muted"><?php echo htmlspecialchars($r['servicio']); ?> · <?php echo htmlspecialchars($r['barbero']); ?></div>
              <div class="text-sm text-muted"><i class="fas fa-phone" style="margin-right:4px;"></i><?php echo htmlspecialchars($r['telefono']); ?></div>
            </div>
            <div class="agenda-actions">
              <span class="badge <?php echo $ec[$r['estado']]??''; ?>"><span class="dot"></span><?php echo ucfirst($r['estado']); ?></span>
              <?php if ($r['estado'] === 'pendiente'): ?>
              <form method="POST" action="cambiar_estado.php" style="display:inline;">
                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                <input type="hidden" name="estado" value="confirmada">
                <input type="hidden" name="b" value="<?php echo htmlspecialchars($barberia_slug); ?>">
                <button type="submit" class="btn-sm btn-confirm">✓ Confirmar</button>
              </form>
              <?php endif; ?>
              <?php if (in_array($r['estado'], ['pendiente','confirmada'])): ?>
              <form method="POST" action="cambiar_estado.php" style="display:inline;">
                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                <input type="hidden" name="estado" value="completada">
                <input type="hidden" name="b" value="<?php echo htmlspecialchars($barberia_slug); ?>">
                <button type="submit" class="btn-sm btn-complete">✓✓ Completar</button>
              </form>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Próximas reservas -->
      <div class="panel">
        <div class="panel-header">
          <span class="panel-title">Próximas citas</span>
        </div>
        <div class="activity-list">
          <?php if (empty($proximas)): ?>
            <div class="empty-day"><i class="fas fa-calendar"></i><p>No hay citas próximas</p></div>
          <?php endif; ?>
          <?php foreach ($proximas as $r): ?>
          <div class="activity-item">
            <div class="activity-icon green"><i class="fas fa-scissors"></i></div>
            <div class="activity-text">
              <div class="activity-title"><strong><?php echo htmlspecialchars($r['nombre']); ?></strong> — <?php echo htmlspecialchars($r['servicio']); ?></div>
              <div class="activity-time"><?php echo date('d/m/Y', strtotime($r['fecha'])); ?> a las <?php echo substr($r['hora'],0,5); ?> · <?php echo htmlspecialchars($r['barbero']); ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</div>
<script src="js/panel.js"></script>
</body>
</html>
