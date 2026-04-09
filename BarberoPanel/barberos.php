<?php
// BarberoPanel/barberos.php — Solo admin_barberia puede gestionar barberos
require_once __DIR__ . '/includes/auth.php';

// Solo admins de barbería pueden gestionar barberos
if ($barbero_rol !== 'admin_barberia') {
    header('Location: index.php?b=' . urlencode($barberia_slug)); exit;
}

$msg = ''; $error = '';

// ── Crear barbero ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'crear') {
    $nombre      = trim($_POST['nombre']      ?? '');
    $especialidad= trim($_POST['especialidad'] ?? '');
    $email_b     = trim($_POST['email']       ?? '');
    $pass_b      = trim($_POST['password']    ?? '');

    if (!$nombre) { $error = 'El nombre es requerido.'; }
    else {
        try {
            $conn->beginTransaction();
            // Insertar en tabla barberos (para mostrar en el portal)
            $conn->prepare(
                "INSERT INTO barberos (barberia_id, nombre, especialidad) VALUES (:bid, :n, :e)"
            )->execute([':bid'=>$barberia_id,':n'=>$nombre,':e'=>$especialidad]);

            // Si tiene email/pass, crear acceso al panel
            if ($email_b && $pass_b) {
                $conn->prepare(
                    "INSERT INTO usuarios_admin (barberia_id, nombre, email, password_hash, rol)
                     VALUES (:bid, :n, :e, :h, 'barbero')"
                )->execute([':bid'=>$barberia_id,':n'=>$nombre,':e'=>$email_b,':h'=>password_hash($pass_b, PASSWORD_BCRYPT)]);
            }
            $conn->commit();
            $msg = "Barbero <strong>" . htmlspecialchars($nombre) . "</strong> agregado.";
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// ── Eliminar ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'eliminar') {
    $id = (int)$_POST['id'];
    $conn->prepare("DELETE FROM barberos WHERE id = :id AND barberia_id = :bid")->execute([':id'=>$id,':bid'=>$barberia_id]);
    header('Location: barberos.php?b=' . urlencode($barberia_slug)); exit;
}

// ── Toggle estado ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $id     = (int)$_POST['id'];
    $estado = ($_POST['estado'] ?? '') === 'activo' ? 'inactivo' : 'activo';
    $conn->prepare("UPDATE barberos SET estado = :e WHERE id = :id AND barberia_id = :bid")
         ->execute([':e'=>$estado,':id'=>$id,':bid'=>$barberia_id]);
    header('Location: barberos.php?b=' . urlencode($barberia_slug)); exit;
}

// ── Listar ────────────────────────────────────────────────────
$barberos = $conn->prepare("SELECT * FROM barberos WHERE barberia_id = :bid ORDER BY nombre");
$barberos->execute([':bid' => $barberia_id]);
$barberos = $barberos->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Barberos</title>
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
      <h1 class="page-title">Barberos</h1>
      <button class="btn-new" onclick="document.getElementById('modalNuevo').style.display='flex'">
        <i class="fas fa-plus"></i> Agregar Barbero
      </button>
    </div>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Nombre</th><th>Especialidad</th><th>Estado</th><th>Reservas</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            <?php foreach ($barberos as $b): ?>
            <?php
              $total_r = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE barberia_id = :bid AND barbero = :bn AND estado != 'cancelada'");
              $total_r->execute([':bid'=>$barberia_id,':bn'=>$b['nombre']]);
              $total_r = $total_r->fetchColumn();
            ?>
            <tr>
              <td class="fw6"><?php echo htmlspecialchars($b['nombre']); ?></td>
              <td class="text-muted"><?php echo htmlspecialchars($b['especialidad'] ?? '—'); ?></td>
              <td>
                <span class="badge <?php echo $b['estado']==='activo'?'badge-active':'badge-cancel'; ?>">
                  <span class="dot"></span><?php echo ucfirst($b['estado']); ?>
                </span>
              </td>
              <td><?php echo $total_r; ?></td>
              <td>
                <div class="actions">
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                    <input type="hidden" name="estado" value="<?php echo $b['estado']; ?>">
                    <button type="submit" class="btn-icon" title="<?php echo $b['estado']==='activo'?'Desactivar':'Activar'; ?>">
                      <i class="fas <?php echo $b['estado']==='activo'?'fa-toggle-on':'fa-toggle-off'; ?>"></i>
                    </button>
                  </form>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar este barbero?')">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                    <button type="submit" class="btn-icon danger" title="Eliminar"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($barberos)): ?>
            <tr><td colspan="5" class="empty-row">No hay barberos registrados.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal nuevo barbero -->
<div id="modalNuevo" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:200;align-items:center;justify-content:center;">
  <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:32px;width:100%;max-width:480px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
      <span style="font-family:Syne,sans-serif;font-weight:700;font-size:18px;">Nuevo Barbero</span>
      <button onclick="document.getElementById('modalNuevo').style.display='none'" style="background:none;border:none;color:var(--text3);font-size:20px;cursor:pointer;">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear">
      <div class="form-group">
        <label>Nombre *</label>
        <input class="form-input" type="text" name="nombre" placeholder="Carlos Mendoza" required style="display:block;width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:14px;margin-top:6px;">
      </div>
      <div class="form-group" style="margin-top:12px;">
        <label>Especialidad</label>
        <input class="form-input" type="text" name="especialidad" placeholder="Cortes clásicos, Fade..." style="display:block;width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:14px;margin-top:6px;">
      </div>
      <div style="border-top:1px solid var(--border);margin:20px 0;padding-top:16px;">
        <p style="font-size:12px;color:var(--text3);margin-bottom:12px;">Opcional: acceso al panel de barbero</p>
        <div class="form-group" style="margin-bottom:12px;">
          <label>Email de acceso</label>
          <input type="email" name="email" placeholder="carlos@barberia.com" style="display:block;width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:14px;margin-top:6px;">
        </div>
        <div class="form-group">
          <label>Contraseña</label>
          <input type="password" name="password" placeholder="Mínimo 8 caracteres" style="display:block;width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:14px;margin-top:6px;">
        </div>
      </div>
      <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
        <button type="button" onclick="document.getElementById('modalNuevo').style.display='none'" style="padding:10px 20px;border-radius:8px;border:1px solid var(--border);background:none;color:var(--text3);cursor:pointer;">Cancelar</button>
        <button type="submit" style="padding:10px 20px;border-radius:8px;border:none;background:var(--accent);color:var(--bg);font-weight:700;cursor:pointer;">Agregar</button>
      </div>
    </form>
  </div>
</div>

<script src="js/panel.js"></script>
</body>
</html>
