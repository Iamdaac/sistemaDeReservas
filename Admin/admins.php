<?php
// Admin/admins.php — Gestión de Super Administradores de Trimly
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';

$msg = $error = '';

// ── Crear admin ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'crear') {
    $nombre = trim($_POST['nombre']   ?? '');
    $email  = trim($_POST['email']    ?? '');
    $pass   = trim($_POST['password'] ?? '');

    if (!$nombre || !$email || !$pass) {
        $error = 'Completa todos los campos.';
    } elseif (strlen($pass) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        try {
            $conn->prepare(
                "INSERT INTO admins_super (nombre, email, password_hash) VALUES (:n, :e, :h)"
            )->execute([':n'=>$nombre, ':e'=>$email, ':h'=>password_hash($pass, PASSWORD_BCRYPT)]);
            $msg = "Administrador <strong>" . htmlspecialchars($nombre) . "</strong> creado correctamente.";
        } catch (PDOException $e) {
            $error = strpos($e->getMessage(), 'UNIQUE') !== false
                ? 'Ya existe un administrador con ese email.'
                : 'Error: ' . $e->getMessage();
        }
    }
}

// ── Eliminar admin (no puede eliminarse a sí mismo) ───────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'eliminar') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id === (int)$admin_id) {
        $error = 'No puedes eliminarte a ti mismo.';
    } elseif ($id) {
        $conn->prepare("DELETE FROM admins_super WHERE id = :id")->execute([':id' => $id]);
        $msg = 'Administrador eliminado.';
    }
}

// ── Cambiar contraseña ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cambiar_pass') {
    $id      = (int)($_POST['id']           ?? 0);
    $pass_a  = trim($_POST['pass_actual']   ?? '');
    $pass_n  = trim($_POST['pass_nueva']    ?? '');

    if ($id !== (int)$admin_id) {
        $error = 'Solo puedes cambiar tu propia contraseña.';
    } elseif (!$pass_a || !$pass_n) {
        $error = 'Completa ambos campos de contraseña.';
    } elseif (strlen($pass_n) < 8) {
        $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
    } else {
        $stmt = $conn->prepare("SELECT password_hash FROM admins_super WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row && password_verify($pass_a, $row['password_hash'])) {
            $conn->prepare("UPDATE admins_super SET password_hash = :h WHERE id = :id")
                 ->execute([':h' => password_hash($pass_n, PASSWORD_BCRYPT), ':id' => $id]);
            $msg = 'Contraseña actualizada correctamente.';
        } else {
            $error = 'La contraseña actual es incorrecta.';
        }
    }
}

// ── Listar ────────────────────────────────────────────────────
$admins = $conn->query(
    "SELECT id, nombre, email, fecha_registro FROM admins_super ORDER BY fecha_registro ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Administradores</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
      <div>
        <h1 style="font-family:'Syne',sans-serif;font-size:26px;font-weight:800;">Administradores</h1>
        <p class="text-sm text-muted" style="margin-top:4px;">Super admins con acceso total al panel Trimly</p>
      </div>
      <button class="btn-new" onclick="openModal('modalNuevo')">
        <i class="fas fa-plus"></i> Nuevo Admin
      </button>
    </div>

    <!-- Tabla de admins -->
    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Admin</th><th>Email</th><th>Miembro desde</th><th>Rol</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            <?php foreach ($admins as $a): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:12px;">
                  <div style="width:38px;height:38px;border-radius:50%;background:var(--accent);color:var(--bg);
                       display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0;">
                    <?php echo strtoupper(substr($a['nombre'], 0, 2)); ?>
                  </div>
                  <div>
                    <div class="fw6"><?php echo htmlspecialchars($a['nombre']); ?></div>
                    <?php if ($a['id'] == $admin_id): ?>
                      <div class="text-sm" style="color:var(--accent);">← tú</div>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td class="text-sm"><?php echo htmlspecialchars($a['email']); ?></td>
              <td class="text-sm text-muted"><?php echo date('d/m/Y', strtotime($a['fecha_registro'])); ?></td>
              <td>
                <span class="badge" style="background:rgba(140,108,224,.15);color:#8c6ce0;">
                  <span class="dot"></span> Superadmin
                </span>
              </td>
              <td>
                <div class="actions">
                  <?php if ($a['id'] == $admin_id): ?>
                  <button class="btn-icon" title="Cambiar mi contraseña"
                          onclick="openModal('modalCambiarPass')">
                    <i class="fas fa-key"></i>
                  </button>
                  <?php else: ?>
                  <form method="POST" style="display:inline;"
                        onsubmit="return confirm('¿Eliminar a <?php echo htmlspecialchars($a['nombre']); ?>?')">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                    <button type="submit" class="btn-icon danger" title="Eliminar">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- Modal nuevo admin -->
<div class="modal-overlay" id="modalNuevo">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Nuevo Super Admin</span>
      <button class="modal-close" onclick="closeModal('modalNuevo')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Nombre completo *</label>
          <input class="form-input" type="text" name="nombre" placeholder="Nombre del admin" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input class="form-input" type="email" name="email" placeholder="admin@trimly.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Contraseña * (mínimo 8 caracteres)</label>
          <input class="form-input" type="password" name="password" placeholder="••••••••" required minlength="8">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalNuevo')">Cancelar</button>
        <button type="submit" class="btn-primary">Crear Admin</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal cambiar contraseña propia -->
<div class="modal-overlay" id="modalCambiarPass">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🔑 Cambiar mi contraseña</span>
      <button class="modal-close" onclick="closeModal('modalCambiarPass')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="cambiar_pass">
      <input type="hidden" name="id" value="<?php echo $admin_id; ?>">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Contraseña actual</label>
          <input class="form-input" type="password" name="pass_actual" placeholder="••••••••" required>
        </div>
        <div class="form-group">
          <label class="form-label">Nueva contraseña (mínimo 8 caracteres)</label>
          <input class="form-input" type="password" name="pass_nueva" placeholder="••••••••" required minlength="8">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalCambiarPass')">Cancelar</button>
        <button type="submit" class="btn-primary">Actualizar</button>
      </div>
    </form>
  </div>
</div>

<script src="js/admin.js"></script>
</body>
</html>
