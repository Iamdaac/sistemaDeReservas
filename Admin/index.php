<?php
// Admin/index.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/includes/config_helper.php';

// ── Estadísticas globales ──────────────────────────────────
try {
    $total_barberias  = $conn->query("SELECT COUNT(*) FROM barberias WHERE estado = 'activo'")->fetchColumn();
    $total_reservas   = $conn->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
    $ingresos_mes     = $conn->query("SELECT ISNULL(SUM(monto),0) FROM pagos WHERE estado = 'verificado' AND MONTH(fecha_pago) = MONTH(GETDATE()) AND YEAR(fecha_pago) = YEAR(GETDATE())")->fetchColumn();
    $pagos_pendientes = $conn->query("SELECT COUNT(*) FROM pagos WHERE estado = 'pendiente'")->fetchColumn();
    $vencen_pronto    = $conn->query("SELECT COUNT(*) FROM barberias WHERE fecha_vencimiento BETWEEN GETDATE() AND DATEADD(DAY,30,GETDATE()) AND estado = 'activo'")->fetchColumn();

    // Barberías recientes
    $barberias = $conn->query(
        "SELECT TOP 8 b.id, b.nombre, b.[plan], b.estado, b.email,
                (SELECT COUNT(*) FROM reservas r WHERE r.barberia_id = b.id) as total_reservas,
                (SELECT COUNT(*) FROM barberos ba WHERE ba.barberia_id = b.id AND ba.estado='activo') as total_barberos
         FROM barberias b ORDER BY b.fecha_registro DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Últimos pagos
    $pagos_rec = $conn->query(
        "SELECT TOP 5 p.id, p.monto, p.[plan], p.estado, p.fecha_pago, b.nombre as barberia
         FROM pagos p JOIN barberias b ON b.id = p.barberia_id
         ORDER BY p.fecha_pago DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Distribución de planes dinámica — lee desde BD
    $dist_raw = $conn->query(
        "SELECT b.[plan], COUNT(*) as total FROM barberias b WHERE b.estado='activo' GROUP BY b.[plan]"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Indexar por slug
    $dist_planes = [];
    foreach ($dist_raw as $row) {
        $dist_planes[$row['plan']] = (int)$row['total'];
    }

    // MRR dinámico
    $mrr_total = 0;
    foreach ($PLANES as $slug => $plan_data) {
        $mrr_total += $plan_data['precio'] * ($dist_planes[$slug] ?? 0);
    }
    $plan_total = max(1, array_sum($dist_planes));

} catch (PDOException $e) {
    error_log('[Trimly Dashboard] ' . $e->getMessage());
    $total_barberias = $total_reservas = $ingresos_mes = $pagos_pendientes = $vencen_pronto = 0;
    $barberias = $pagos_rec = [];
    $dist_planes = [];
    $mrr_total = 0;
    $plan_total = 1;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Super Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>

<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>

  <div class="page">

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card purple">
        <div class="stat-icon"><i class="fas fa-store"></i></div>
        <div class="stat-value"><?php echo $total_barberias; ?></div>
        <div class="stat-label">Barberías activas</div>
      </div>
      <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-value"><?php echo $total_reservas; ?></div>
        <div class="stat-label">Reservas totales</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-value">$<?php echo number_format($ingresos_mes, 2); ?></div>
        <div class="stat-label">Ingresos verificados (mes)</div>
      </div>
      <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
        <div class="stat-value"><?php echo $vencen_pronto; ?></div>
        <div class="stat-label">Vencen en 30 días</div>
        <?php if ($pagos_pendientes > 0): ?>
        <div class="stat-change down">
          <i class="fas fa-circle-exclamation"></i> <?php echo $pagos_pendientes; ?> pagos por verificar
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="two-col">

      <!-- Tabla barberías -->
      <div class="panel">
        <div class="panel-header">
          <span class="panel-title">Barberías</span>
          <a href="barberias.php" class="panel-action">Ver todas →</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Barbería</th>
                <th>Plan</th>
                <th>Barberos</th>
                <th>Reservas</th>
                <th>Estado</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($barberias as $b): ?>
              <tr>
                <td>
                  <div class="fw6"><?php echo htmlspecialchars($b['nombre']); ?></div>
                  <div class="text-sm text-muted"><?php echo htmlspecialchars($b['email']); ?></div>
                </td>
                <td>
                  <?php
                    // Nombre del plan leído dinámicamente desde $PLANES
                    $plan_nombre = $PLANES[$b['plan']]['nombre'] ?? ucfirst($b['plan']);
                  ?>
                  <span class="badge badge-conf"><?php echo htmlspecialchars($plan_nombre); ?></span>
                </td>
                <td><?php echo $b['total_barberos']; ?></td>
                <td><?php echo $b['total_reservas']; ?></td>
                <td>
                  <?php $ec = ['activo'=>'badge-active','inactivo'=>'badge-inactive','suspendido'=>'badge-suspend']; ?>
                  <span class="badge <?php echo $ec[$b['estado']] ?? ''; ?>">
                    <span class="dot"></span> <?php echo ucfirst($b['estado']); ?>
                  </span>
                </td>
                <td>
                  <div class="actions">
                    <a href="barberias.php" class="btn-icon" title="Ver"><i class="fas fa-eye"></i></a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($barberias)): ?>
              <tr><td colspan="6" class="empty-row">No hay barberías registradas aún.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Panel lateral -->
      <div class="side-panels">

        <!-- Distribución de planes — 100% dinámica -->
        <div class="panel">
          <div class="panel-header">
            <span class="panel-title">Distribución de planes</span>
            <a href="planes.php" class="panel-action">Gestionar →</a>
          </div>
          <div class="plan-dist">
            <?php if (empty($PLANES)): ?>
              <div style="padding:20px;text-align:center;color:var(--text3);font-size:13px;">
                No hay planes definidos. <a href="planes.php" style="color:var(--accent);">Crear plan →</a>
              </div>
            <?php else: ?>
              <?php foreach ($PLANES as $slug => $plan_data): ?>
              <?php
                $count   = $dist_planes[$slug] ?? 0;
                $pct     = round($count / $plan_total * 100);
                $mrr_plan= $plan_data['precio'] * $count;
              ?>
              <div class="plan-row">
                <span class="plan-name" style="color:var(--accent);">
                  <?php echo htmlspecialchars($plan_data['nombre']); ?>
                </span>
                <div class="plan-bar-wrap">
                  <div class="plan-bar-fill"
                       style="width:<?php echo $pct; ?>%;background:var(--accent);transition:width .5s;">
                  </div>
                </div>
                <span class="plan-count" style="color:var(--accent);">
                  <?php echo $count; ?>
                </span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text3);
                          padding:0 0 12px 0;margin-top:-4px;">
                <span>$<?php echo number_format($plan_data['precio'], 2); ?>/mes</span>
                <span>MRR: $<?php echo number_format($mrr_plan, 2); ?></span>
              </div>
              <?php endforeach; ?>
              <!-- Total MRR -->
              <div style="border-top:1px solid var(--border);margin-top:4px;padding-top:12px;
                          display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:12px;color:var(--text3);">MRR Total estimado</span>
                <span style="font-family:'Syne',sans-serif;font-size:16px;font-weight:800;color:var(--gold);">
                  $<?php echo number_format($mrr_total, 2); ?>
                </span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Últimos pagos -->
        <div class="panel">
          <div class="panel-header">
            <span class="panel-title">Pagos recientes</span>
            <a href="pagos.php" class="panel-action">Ver todos →</a>
          </div>
          <div class="activity-list">
            <?php foreach ($pagos_rec as $pago): ?>
            <div class="activity-item">
              <div class="activity-icon <?php echo $pago['estado']==='verificado'?'green':($pago['estado']==='rechazado'?'red':'orange'); ?>">
                <i class="fas fa-money-bill-transfer"></i>
              </div>
              <div class="activity-text">
                <div class="activity-title">
                  <strong><?php echo htmlspecialchars($pago['barberia']); ?></strong>
                  — $<?php echo number_format($pago['monto'],2); ?>
                </div>
                <div class="activity-time">
                  <?php
                    // Nombre del plan dinámico
                    $pnombre = $PLANES[$pago['plan']]['nombre'] ?? ucfirst($pago['plan']);
                    $estados = ['pendiente'=>'⏳ Pendiente','verificado'=>'✅ Verificado','rechazado'=>'❌ Rechazado'];
                  ?>
                  <?php echo htmlspecialchars($pnombre); ?> ·
                  <?php echo $estados[$pago['estado']] ?? $pago['estado']; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pagos_rec)): ?>
              <div style="padding:24px;text-align:center;color:var(--text3);font-size:13px;">
                Sin pagos registrados
              </div>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script src="js/admin.js"></script>
</body>
</html>