<?php
// BarberoPanel/servicios.php — Gestión de servicios de la barbería
require_once __DIR__ . '/includes/auth.php';

if ($barbero_rol !== 'admin_barberia') {
    header('Location: index.php?b=' . urlencode($barberia_slug)); exit;
}

$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = (float)($_POST['precio'] ?? 0);
        $dur    = (int)($_POST['duracion_min'] ?? 30);
        if (!$nombre || $precio <= 0) { $error = 'Nombre y precio son requeridos.'; }
        else {
            $conn->prepare("INSERT INTO servicios (barberia_id, nombre, precio, duracion_min) VALUES (:bid,:n,:p,:d)")
                 ->execute([':bid'=>$barberia_id,':n'=>$nombre,':p'=>$precio,':d'=>$dur]);
            $msg = "Servicio <strong>" . htmlspecialchars($nombre) . "</strong> agregado.";
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $activo = ($_POST['activo'] ?? '0') === '1' ? 0 : 1;
        $conn->prepare("UPDATE servicios SET activo=:a WHERE id=:id AND barberia_id=:bid")
             ->execute([':a'=>$activo,':id'=>$id,':bid'=>$barberia_id]);
        header('Location: servicios.php?b=' . urlencode($barberia_slug)); exit;
    } elseif ($action === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        $conn->prepare("DELETE FROM servicios WHERE id=:id AND barberia_id=:bid")
             ->execute([':id'=>$id,':bid'=>$barberia_id]);
        header('Location: servicios.php?b=' . urlencode($barberia_slug)); exit;
    } elseif ($action === 'editar') {
        $id     = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = (float)($_POST['precio'] ?? 0);
        $dur    = (int)($_POST['duracion_min'] ?? 30);
        if ($id && $nombre && $precio > 0) {
            $conn->prepare("UPDATE servicios SET nombre=:n, precio=:p, duracion_min=:d WHERE id=:id AND barberia_id=:bid")
                 ->execute([':n'=>$nombre,':p'=>$precio,':d'=>$dur,':id'=>$id,':bid'=>$barberia_id]);
            $msg = "Servicio actualizado.";
        }
    }
}

$servicios = $conn->prepare("SELECT * FROM servicios WHERE barberia_id=:bid ORDER BY nombre");
$servicios->execute([':bid' => $barberia_id]);
$servicios = $servicios->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Servicios</title>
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
      <h1 class="page-title">Servicios</h1>
      <button class="btn-new" onclick="document.getElementById('modalNuevo').style.display='flex'">
        <i class="fas fa-plus"></i> Nuevo Servicio
      </button>
    </div>
    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Servicio</th><th>Precio</th><th>Duración</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody>
            <?php foreach ($servicios as $s): ?>
            <tr>
              <td class="fw6"><?php echo htmlspecialchars($s['nombre']); ?></td>
              <td style="color:var(--green);font-weight:700;">$<?php echo number_format($s['precio'],2); ?></td>
              <td class="text-muted"><?php echo $s['duracion_min']; ?> min</td>
              <td><span class="badge <?php echo $s['activo']?'badge-active':'badge-cancel'; ?>">
                <span class="dot"></span><?php echo $s['activo']?'Activo':'Inactivo'; ?></span></td>
              <td>
                <div class="actions">
                  <button class="btn-icon" title="Editar"
                    onclick="openEditar(<?php echo htmlspecialchars(json_encode($s)); ?>)">
                    <i class="fas fa-pen"></i>
                  </button>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo $s['activo']; ?>">
                    <button type="submit" class="btn-icon" title="<?php echo $s['activo']?'Desactivar':'Activar'; ?>">
                      <i class="fas <?php echo $s['activo']?'fa-eye-slash':'fa-eye'; ?>"></i>
                    </button>
                  </form>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar?')">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                    <button type="submit" class="btn-icon danger"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($servicios)): ?><tr><td colspan="5" class="empty-row">No hay servicios. Agrega el primero.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal nuevo -->
<div id="modalNuevo" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:200;align-items:center;justify-content:center;">
  <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:32px;width:100%;max-width:440px;">
    <div style="display:flex;justify-content:space-between;margin-bottom:20px;">
      <span style="font-family:Syne,sans-serif;font-weight:700;font-size:17px;">Nuevo Servicio</span>
      <button onclick="document.getElementById('modalNuevo').style.display='none'" style="background:none;border:none;color:var(--text3);font-size:20px;cursor:pointer;">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear">
      <?php foreach ([['nombre','Nombre *','text','Corte de cabello'],['precio','Precio ($) *','number','15.00'],['duracion_min','Duración (min)','number','30']] as [$n,$l,$t,$p]): ?>
      <div style="margin-bottom:12px;">
        <label style="font-size:12px;font-weight:600;color:var(--text2);display:block;margin-bottom:5px;"><?php echo $l; ?></label>
        <input type="<?php echo $t; ?>" name="<?php echo $n; ?>" placeholder="<?php echo $p; ?>"
          <?php echo $n==='precio'?'step="0.01" min="0.01"':''; ?> <?php echo str_contains($l,'*')?'required':''; ?>
          style="width:100%;padding:10px 13px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:13px;">
      </div>
      <?php endforeach; ?>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="button" onclick="document.getElementById('modalNuevo').style.display='none'"
          style="flex:1;padding:10px;border-radius:8px;border:1px solid var(--border);background:none;color:var(--text3);cursor:pointer;">Cancelar</button>
        <button type="submit" style="flex:1;padding:10px;border-radius:8px;border:none;background:var(--accent);color:var(--bg);font-weight:700;cursor:pointer;">Agregar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal editar -->
<div id="modalEditar" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:200;align-items:center;justify-content:center;">
  <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:32px;width:100%;max-width:440px;">
    <div style="display:flex;justify-content:space-between;margin-bottom:20px;">
      <span style="font-family:Syne,sans-serif;font-weight:700;font-size:17px;">Editar Servicio</span>
      <button onclick="document.getElementById('modalEditar').style.display='none'" style="background:none;border:none;color:var(--text3);font-size:20px;cursor:pointer;">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="editar">
      <input type="hidden" name="id" id="edit_id">
      <div style="margin-bottom:12px;">
        <label style="font-size:12px;font-weight:600;color:var(--text2);display:block;margin-bottom:5px;">Nombre *</label>
        <input type="text" name="nombre" id="edit_nombre" required
          style="width:100%;padding:10px 13px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:13px;">
      </div>
      <div style="margin-bottom:12px;">
        <label style="font-size:12px;font-weight:600;color:var(--text2);display:block;margin-bottom:5px;">Precio ($) *</label>
        <input type="number" name="precio" id="edit_precio" step="0.01" min="0.01" required
          style="width:100%;padding:10px 13px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:13px;">
      </div>
      <div style="margin-bottom:12px;">
        <label style="font-size:12px;font-weight:600;color:var(--text2);display:block;margin-bottom:5px;">Duración (min)</label>
        <input type="number" name="duracion_min" id="edit_dur"
          style="width:100%;padding:10px 13px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:13px;">
      </div>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="button" onclick="document.getElementById('modalEditar').style.display='none'"
          style="flex:1;padding:10px;border-radius:8px;border:1px solid var(--border);background:none;color:var(--text3);cursor:pointer;">Cancelar</button>
        <button type="submit" style="flex:1;padding:10px;border-radius:8px;border:none;background:var(--accent);color:var(--bg);font-weight:700;cursor:pointer;">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script src="js/panel.js"></script>
<script>
function openEditar(s) {
    document.getElementById('edit_id').value     = s.id;
    document.getElementById('edit_nombre').value = s.nombre;
    document.getElementById('edit_precio').value = s.precio;
    document.getElementById('edit_dur').value    = s.duracion_min;
    document.getElementById('modalEditar').style.display = 'flex';
}
</script>
</body>
</html>