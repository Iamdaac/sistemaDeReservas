<?php
// Admin/pagos.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/includes/config_helper.php';

$msg = $error = '';

// ── Verificar / Rechazar pago ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id']     ?? 0);
    $action = $_POST['action']       ?? '';
    $notas  = trim($_POST['notas']   ?? '');

    if ($action === 'verificar') {
        $conn->prepare("UPDATE pagos SET estado='verificado' WHERE id=:id")
             ->execute([':id' => $id]);

        // Activar el plan de la barbería por 1 mes
        $pago = $conn->prepare("SELECT barberia_id, [plan] FROM pagos WHERE id=:id");
        $pago->execute([':id' => $id]);
        $pago = $pago->fetch();
        if ($pago) {
            $conn->prepare(
                "UPDATE barberias SET [plan]=:p, estado='activo',
                 fecha_vencimiento=DATEADD(MONTH,1,GETDATE()) WHERE id=:bid"
            )->execute([':p' => $pago['plan'], ':bid' => $pago['barberia_id']]);
        }
        $msg = 'Pago verificado y plan activado correctamente.';

    } elseif ($action === 'rechazar') {
        $conn->prepare("UPDATE pagos SET estado='rechazado' WHERE id=:id")
             ->execute([':id' => $id]);
        $msg = 'Pago rechazado.';

    } elseif ($action === 'registrar') {
        // Registrar un pago manual desde el panel
        $bid   = (int)($_POST['barberia_id'] ?? 0);
        $monto = (float)($_POST['monto']     ?? 0);
        $plan  = $_POST['plan_pago']         ?? 'basico';
        if ($bid && $monto > 0) {
            $conn->prepare(
                "INSERT INTO pagos (barberia_id, monto, [plan], estado) VALUES (:bid,:m,:p,'pendiente')"
            )->execute([':bid' => $bid, ':m' => $monto, ':p' => $plan]);
            $msg = 'Pago registrado correctamente.';
        } else {
            $error = 'Datos incompletos para registrar el pago.';
        }
    }
}

// ── Listar pagos ────────────────────────────────────────────
$filtro = $_GET['estado'] ?? '';
$params = [];
$where  = '';
if ($filtro) {
    $where = "WHERE p.estado = :est";
    $params[':est'] = $filtro;
}

$pagos = $conn->prepare(
    "SELECT p.*, b.nombre as barberia_nombre, b.email as barberia_email
     FROM pagos p
     JOIN barberias b ON b.id = p.barberia_id
     $where
     ORDER BY p.fecha_pago DESC"
);
$pagos->execute($params);
$pagos = $pagos->fetchAll();

// Lista de barberías para el modal de registrar pago
$barberias_list = $conn->query(
    "SELECT id, nombre FROM barberias WHERE estado='activo' ORDER BY nombre"
)->fetchAll();

// Totales
$total_pendiente  = $conn->query("SELECT ISNULL(SUM(monto),0) FROM pagos WHERE estado='pendiente'")->fetchColumn();
$total_verificado = $conn->query("SELECT ISNULL(SUM(monto),0) FROM pagos WHERE estado='verificado'")->fetchColumn();
$count_pendiente  = $conn->query("SELECT COUNT(*) FROM pagos WHERE estado='pendiente'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Pagos</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <!-- Stats rápidas -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-value"><?php echo $count_pendiente; ?></div>
        <div class="stat-label">Pagos pendientes</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-value">$<?php echo number_format($total_verificado, 2); ?></div>
        <div class="stat-label">Total verificado</div>
      </div>
      <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-value">$<?php echo number_format($total_pendiente, 2); ?></div>
        <div class="stat-label">Por verificar</div>
      </div>
    </div>

    <!-- Filtros -->
    <div class="filter-bar">
      <a href="pagos.php"                  class="filter-select" style="text-decoration:none;">Todos (<?php echo count($pagos); ?>)</a>
      <a href="pagos.php?estado=pendiente" class="filter-select" style="text-decoration:none;">⏳ Pendientes</a>
      <a href="pagos.php?estado=verificado"class="filter-select" style="text-decoration:none;">✅ Verificados</a>
      <a href="pagos.php?estado=rechazado" class="filter-select" style="text-decoration:none;">❌ Rechazados</a>
      <button class="btn-new" onclick="openModal('modalRegistrar')" style="margin-left:auto;">
        <i class="fas fa-plus"></i> Registrar Pago
      </button>
    </div>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th><th>Barbería</th><th>Plan</th><th>Monto</th>
              <th>Fecha</th><th>Estado</th><th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pagos as $p):
              $ec = ['pendiente'=>'badge-pend','verificado'=>'badge-conf','rechazado'=>'badge-cancel'];
            ?>
            <tr>
              <td class="text-muted text-sm">#P-<?php echo str_pad($p['id'],3,'0',STR_PAD_LEFT); ?></td>
              <td>
                <div class="fw6"><?php echo htmlspecialchars($p['barberia_nombre']); ?></div>
                <div class="text-sm text-muted"><?php echo htmlspecialchars($p['barberia_email']); ?></div>
              </td>
              <td>
                <span class="badge badge-conf">
                  <?php echo htmlspecialchars($PLANES[$p['plan']]['nombre'] ?? ucfirst($p['plan'])); ?>
                </span>
              </td>
              <td class="fw6" style="color:var(--green);">$<?php echo number_format($p['monto'],2); ?></td>
              <td class="text-sm"><?php echo date('d/m/Y H:i', strtotime($p['fecha_pago'])); ?></td>
              <td>
                <span class="badge <?php echo $ec[$p['estado']]??''; ?>">
                  <span class="dot"></span> <?php echo ucfirst($p['estado']); ?>
                </span>
              </td>
              <td>
                <?php if ($p['estado'] === 'pendiente'): ?>
                <div class="actions">
                  <button class="btn-icon" title="Verificar" onclick="openVerificar(<?php echo $p['id']; ?>)"
                          style="color:var(--green);border-color:var(--green);">
                    <i class="fas fa-check"></i>
                  </button>
                  <button class="btn-icon danger" title="Rechazar" onclick="openRechazar(<?php echo $p['id']; ?>)">
                    <i class="fas fa-xmark"></i>
                  </button>
                </div>
                <?php else: ?>
                  <span class="text-sm text-muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($pagos)): ?>
            <tr><td colspan="7" class="empty-row">No hay pagos registrados aún.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal verificar -->
<div class="modal-overlay" id="modalVerificar">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✅ Verificar Pago</span>
      <button class="modal-close" onclick="closeModal('modalVerificar')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="verificar">
      <input type="hidden" name="id" id="verificar_id">
      <div class="modal-body">
        <p style="color:var(--text2);font-size:14px;margin-bottom:16px;">
          Al verificar, el plan de la barbería se activará automáticamente por 1 mes.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalVerificar')">Cancelar</button>
        <button type="submit" class="btn-primary" style="background:var(--green);color:#000;">Verificar y Activar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal rechazar -->
<div class="modal-overlay" id="modalRechazar">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">❌ Rechazar Pago</span>
      <button class="modal-close" onclick="closeModal('modalRechazar')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="rechazar">
      <input type="hidden" name="id" id="rechazar_id">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Motivo del rechazo</label>
          <input class="form-input" type="text" name="notas" placeholder="Ej: Referencia no encontrada">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalRechazar')">Cancelar</button>
        <button type="submit" class="btn-primary" style="background:var(--red);">Rechazar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal registrar pago manual -->
<div class="modal-overlay" id="modalRegistrar">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">➕ Registrar Pago</span>
      <button class="modal-close" onclick="closeModal('modalRegistrar')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="registrar">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Barbería *</label>
          <select class="form-select" name="barberia_id" required style="width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);">
            <option value="">Selecciona una barbería</option>
            <?php foreach ($barberias_list as $b): ?>
            <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Plan *</label>
            <select class="form-select" name="plan_pago" style="width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);">
              <?php echo planesOptions($PLANES); ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Monto ($) *</label>
            <input class="form-input" type="number" step="0.01" name="monto" placeholder="19.99" required
                   style="width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalRegistrar')">Cancelar</button>
        <button type="submit" class="btn-primary">Registrar</button>
      </div>
    </form>
  </div>
</div>

<script src="js/admin.js"></script>
<script>
function openVerificar(id) {
  document.getElementById('verificar_id').value = id;
  openModal('modalVerificar');
}
function openRechazar(id) {
  document.getElementById('rechazar_id').value = id;
  openModal('modalRechazar');
}
</script>
</body>
</html>
