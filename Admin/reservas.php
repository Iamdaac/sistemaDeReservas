<?php
// Admin/reservas.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';

// ── Filtros ─────────────────────────────────────
$f_barberia = (int)($_GET['barberia'] ?? 0);
$f_estado   = $_GET['estado'] ?? '';
$f_q        = trim($_GET['q'] ?? '');

$where  = ['1=1'];
$params = [];

if ($f_barberia) { $where[] = 'r.barberia_id = :bid'; $params[':bid'] = $f_barberia; }
if ($f_estado)   { $where[] = 'r.estado = :est';      $params[':est'] = $f_estado; }
if ($f_q)        { $where[] = '(r.nombre LIKE :q OR r.correo LIKE :q OR r.telefono LIKE :q)';
                   $params[':q'] = "%$f_q%"; }

$reservas = $conn->prepare(
    "SELECT r.*, b.nombre as barberia_nombre
     FROM reservas r
     JOIN barberias b ON b.id = r.barberia_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY r.fecha DESC, r.hora DESC"
);
$reservas->execute($params);
$reservas = $reservas->fetchAll(PDO::FETCH_ASSOC);

$barberias_list = $conn->query("SELECT id, nombre FROM barberias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Reservas</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">
    <form method="GET" class="filter-bar">
      <div class="search-box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Buscar por cliente, correo, teléfono..." value="<?php echo htmlspecialchars($f_q); ?>">
      </div>
      <select name="barberia" class="filter-select" onchange="this.form.submit()">
        <option value="">Todas las barberías</option>
        <?php foreach ($barberias_list as $b): ?>
        <option value="<?php echo $b['id']; ?>" <?php echo $f_barberia==$b['id']?'selected':''; ?>>
          <?php echo htmlspecialchars($b['nombre']); ?>
        </option>
        <?php endforeach; ?>
      </select>
      <select name="estado" class="filter-select" onchange="this.form.submit()">
        <option value="">Todos los estados</option>
        <option value="pendiente"  <?php echo $f_estado==='pendiente' ?'selected':''; ?>>Pendiente</option>
        <option value="confirmada" <?php echo $f_estado==='confirmada'?'selected':''; ?>>Confirmada</option>
        <option value="cancelada"  <?php echo $f_estado==='cancelada' ?'selected':''; ?>>Cancelada</option>
        <option value="completada" <?php echo $f_estado==='completada'?'selected':''; ?>>Completada</option>
      </select>
      <button type="submit" class="btn-new"><i class="fas fa-magnifying-glass"></i> Filtrar</button>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th><th>Cliente</th><th>Barbería</th><th>Servicio</th>
              <th>Barbero</th><th>Fecha / Hora</th><th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservas as $r):
              $ec = ['pendiente'=>'badge-pend','confirmada'=>'badge-conf','cancelada'=>'badge-cancel','completada'=>'badge-active'];
            ?>
            <tr>
              <td class="text-muted text-sm">#<?php echo $r['id']; ?></td>
              <td>
                <div class="fw6"><?php echo htmlspecialchars($r['nombre']); ?></div>
                <div class="text-sm text-muted"><?php echo htmlspecialchars($r['correo']); ?></div>
              </td>
              <td><?php echo htmlspecialchars($r['barberia_nombre']); ?></td>
              <td><?php echo htmlspecialchars($r['servicio']); ?></td>
              <td><?php echo htmlspecialchars($r['barbero']); ?></td>
              <td>
                <div><?php echo date('d/m/Y', strtotime($r['fecha'])); ?></div>
                <div class="text-sm text-muted"><?php echo substr($r['hora'],0,5); ?></div>
              </td>
              <td>
                <span class="badge <?php echo $ec[$r['estado']]??''; ?>">
                  <span class="dot"></span> <?php echo ucfirst($r['estado']); ?>
                </span>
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
<script src="js/admin.js"></script>
</body>
</html>
