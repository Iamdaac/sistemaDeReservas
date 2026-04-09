<?php
// BarberoPanel/reservas.php — Gestión completa de reservas de la barbería
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/enviar_correo.php';

$msg   = '';
$error = '';

// ── Cambio de estado (con envío de correo) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['estado'], $_POST['id'])) {
    $id_r    = (int)$_POST['id'];
    $estado  = $_POST['estado'];
    $validos = ['pendiente','confirmada','cancelada','completada'];

    if (in_array($estado, $validos)) {
        // Obtener datos completos de la reserva
        $stmt = $conn->prepare(
            "SELECT r.*, b.nombre as barberia_nombre
             FROM reservas r
             JOIN barberias b ON b.id = r.barberia_id
             WHERE r.id = :id AND r.barberia_id = :bid"
        );
        $stmt->execute([':id' => $id_r, ':bid' => $barberia_id]);
        $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($reserva) {
            $estado_anterior = $reserva['estado'];

            // Actualizar estado
            $conn->prepare("UPDATE reservas SET estado = :e WHERE id = :id AND barberia_id = :bid")
                 ->execute([':e' => $estado, ':id' => $id_r, ':bid' => $barberia_id]);

            // Enviar correo si aplica
            if (!empty($reserva['correo']) && $estado !== $estado_anterior) {
                $nombre_barberia = $reserva['barberia_nombre'] ?? $barberia_nombre;

                if ($estado === 'confirmada') {
                    barbero_correoConfirmada(
                        $reserva['correo'], $reserva['nombre'],
                        $reserva['servicio'], $reserva['barbero'],
                        $reserva['fecha'], $reserva['hora'],
                        $reserva['telefono'], (int)$reserva['id'],
                        $nombre_barberia
                    );
                } elseif ($estado === 'cancelada') {
                    barbero_correoCancelada(
                        $reserva['correo'], $reserva['nombre'],
                        $reserva['servicio'], $reserva['barbero'],
                        $reserva['fecha'], $reserva['hora'],
                        $reserva['telefono'], (int)$reserva['id'],
                        $nombre_barberia
                    );
                }
            }
            $msg = 'Estado actualizado' . ($estado === 'confirmada' || $estado === 'cancelada' ? ' y correo enviado.' : '.');
        }
    }
}

// ── Filtros ──────────────────────────────────────────────────
$f_estado = $_GET['estado'] ?? '';
$f_fecha  = $_GET['fecha']  ?? '';
$f_q      = trim($_GET['q'] ?? '');

$where  = ['r.barberia_id = :bid'];
$params = [':bid' => $barberia_id];

if ($barbero_rol === 'barbero') {
    $where[] = 'r.barbero = :bnombre';
    $params[':bnombre'] = $barbero_nombre;
}
if ($f_estado) { $where[] = 'r.estado = :est';  $params[':est'] = $f_estado; }
if ($f_fecha)  { $where[] = 'r.fecha  = :fch';  $params[':fch'] = $f_fecha; }
if ($f_q)      { $where[] = '(r.nombre LIKE :q OR r.correo LIKE :q OR r.telefono LIKE :q)';
                 $params[':q'] = "%$f_q%"; }

$reservas = $conn->prepare(
    "SELECT r.* FROM reservas r
     WHERE " . implode(' AND ', $where) . "
     ORDER BY r.fecha DESC, r.hora DESC"
);
$reservas->execute($params);
$reservas = $reservas->fetchAll(PDO::FETCH_ASSOC);

$barberos_list = $conn->prepare(
    "SELECT nombre FROM barberos WHERE barberia_id = :bid AND estado = 'activo' ORDER BY nombre"
);
$barberos_list->execute([':bid' => $barberia_id]);
$barberos_list = $barberos_list->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Reservas</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/panel.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="page-header">
      <h1 class="page-title">Reservas</h1>
      <div class="text-sm text-muted"><?php echo count($reservas); ?> resultado(s)</div>
    </div>

    <!-- Filtros -->
    <form method="GET" class="filter-bar">
      <input type="hidden" name="b" value="<?php echo htmlspecialchars($barberia_slug); ?>">
      <div class="search-box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Buscar cliente, correo, teléfono..."
               value="<?php echo htmlspecialchars($f_q); ?>">
      </div>
      <input type="date" name="fecha" class="filter-select"
             value="<?php echo $f_fecha; ?>" title="Filtrar por fecha">
      <select name="estado" class="filter-select" onchange="this.form.submit()">
        <option value="">Todos los estados</option>
        <option value="pendiente"  <?php echo $f_estado==='pendiente' ?'selected':''; ?>>Pendiente</option>
        <option value="confirmada" <?php echo $f_estado==='confirmada'?'selected':''; ?>>Confirmada</option>
        <option value="completada" <?php echo $f_estado==='completada'?'selected':''; ?>>Completada</option>
        <option value="cancelada"  <?php echo $f_estado==='cancelada' ?'selected':''; ?>>Cancelada</option>
      </select>
      <button type="submit" class="btn-new">
        <i class="fas fa-magnifying-glass"></i> Filtrar
      </button>
      <a href="reservas.php?b=<?php echo urlencode($barberia_slug); ?>" class="btn-secondary-sm">
        Limpiar
      </a>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th><th>Cliente</th><th>Servicio</th><th>Barbero</th>
              <th>Fecha / Hora</th><th>Estado</th><th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservas as $r):
              $ec = ['pendiente'=>'badge-pend','confirmada'=>'badge-conf',
                     'cancelada'=>'badge-cancel','completada'=>'badge-active'];
            ?>
            <tr>
              <td class="text-muted text-sm">#<?php echo $r['id']; ?></td>
              <td>
                <div class="fw6"><?php echo htmlspecialchars($r['nombre']); ?></div>
                <div class="text-sm text-muted"><?php echo htmlspecialchars($r['correo']); ?></div>
                <div class="text-sm text-muted">
                  <i class="fas fa-phone" style="margin-right:3px;"></i>
                  <?php echo htmlspecialchars($r['telefono']); ?>
                </div>
              </td>
              <td><?php echo htmlspecialchars($r['servicio']); ?></td>
              <td><?php echo htmlspecialchars($r['barbero']); ?></td>
              <td>
                <div class="fw6"><?php echo date('d/m/Y', strtotime($r['fecha'])); ?></div>
                <div class="text-sm text-muted"><?php echo substr($r['hora'],0,5); ?></div>
              </td>
              <td>
                <span class="badge <?php echo $ec[$r['estado']]??''; ?>">
                  <span class="dot"></span><?php echo ucfirst($r['estado']); ?>
                </span>
              </td>
              <td>
                <div class="actions">
                  <?php if ($r['estado'] === 'pendiente'): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                    <input type="hidden" name="estado" value="confirmada">
                    <button type="submit" class="btn-icon green" title="Confirmar y notificar cliente">
                      <i class="fas fa-check"></i>
                    </button>
                  </form>
                  <?php endif; ?>
                  <?php if (in_array($r['estado'], ['pendiente','confirmada'])): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                    <input type="hidden" name="estado" value="completada">
                    <button type="submit" class="btn-icon blue" title="Marcar completada">
                      <i class="fas fa-check-double"></i>
                    </button>
                  </form>
                  <form method="POST" style="display:inline;"
                        onsubmit="return confirm('¿Cancelar esta reserva? Se notificará al cliente.')">
                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                    <input type="hidden" name="estado" value="cancelada">
                    <button type="submit" class="btn-icon danger" title="Cancelar y notificar cliente">
                      <i class="fas fa-xmark"></i>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($reservas)): ?>
            <tr><td colspan="7" class="empty-row">No se encontraron reservas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script src="js/panel.js"></script>
</body>
</html>