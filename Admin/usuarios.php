<?php
// Admin/usuarios.php — Gestión de usuarios por barbería
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';

$msg = $error = '';

// ── Resetear contraseña de usuario_admin ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_pass') {
    $id       = (int)($_POST['id']       ?? 0);
    $pass_new = trim($_POST['password']  ?? '');

    if (!$id || strlen($pass_new) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $conn->prepare("UPDATE usuarios_admin SET password_hash = :h WHERE id = :id")
             ->execute([':h' => password_hash($pass_new, PASSWORD_BCRYPT), ':id' => $id]);
        $msg = 'Contraseña actualizada correctamente.';
    }
}

// ── Activar / Desactivar usuario_admin ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_estado') {
    $id     = (int)($_POST['id']     ?? 0);
    $estado = ($_POST['estado'] ?? '') === 'activo' ? 'inactivo' : 'activo';
    $conn->prepare("UPDATE usuarios_admin SET estado = :e WHERE id = :id")
         ->execute([':e' => $estado, ':id' => $id]);
    header('Location: usuarios.php'); exit;
}

// ── Eliminar usuario_admin ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'eliminar_admin') {
    $id = (int)($_POST['id'] ?? 0);
    $conn->prepare("DELETE FROM usuarios_admin WHERE id = :id")->execute([':id' => $id]);
    $msg = 'Usuario eliminado.';
}

// ── Crear nuevo usuario_admin ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'crear_admin') {
    $bid    = (int)($_POST['barberia_id'] ?? 0);
    $nombre = trim($_POST['nombre']       ?? '');
    $email  = trim($_POST['email']        ?? '');
    $pass   = trim($_POST['password']     ?? '');
    $rol    = $_POST['rol']               ?? 'barbero';

    if (!$bid || !$nombre || !$email || !$pass) {
        $error = 'Completa todos los campos.';
    } elseif (strlen($pass) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        try {
            $conn->prepare(
                "INSERT INTO usuarios_admin (barberia_id, nombre, email, password_hash, rol)
                 VALUES (:bid, :n, :e, :h, :r)"
            )->execute([
                ':bid' => $bid, ':n' => $nombre, ':e' => $email,
                ':h'   => password_hash($pass, PASSWORD_BCRYPT), ':r' => $rol,
            ]);
            $msg = 'Usuario creado correctamente.';
        } catch (PDOException $e) {
            $error = strpos($e->getMessage(), 'UNIQUE') !== false
                ? 'Ya existe un usuario con ese email.'
                : 'Error: ' . $e->getMessage();
        }
    }
}

// ── Filtros ───────────────────────────────────────────────────
$f_barberia = (int)($_GET['barberia'] ?? 0);
$f_rol      = $_GET['rol']    ?? '';
$f_q        = trim($_GET['q'] ?? '');
$tab        = $_GET['tab']    ?? 'admins';   // admins | clientes

// ── Listar usuarios_admin ─────────────────────────────────────
$where  = ['1=1'];
$params = [];
if ($f_barberia) { $where[] = 'ua.barberia_id = :bid'; $params[':bid'] = $f_barberia; }
if ($f_rol)      { $where[] = 'ua.rol = :rol';         $params[':rol'] = $f_rol; }
if ($f_q)        { $where[] = '(ua.nombre LIKE :q OR ua.email LIKE :q)';
                   $params[':q'] = "%$f_q%"; }

$usuarios_admin = $conn->prepare(
    "SELECT ua.*, b.nombre as barberia_nombre
     FROM usuarios_admin ua
     JOIN barberias b ON b.id = ua.barberia_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY b.nombre ASC, ua.rol ASC, ua.nombre ASC"
);
$usuarios_admin->execute($params);
$usuarios_admin = $usuarios_admin->fetchAll();

// ── Listar clientes (usuarios OAuth) ─────────────────────────
$where_c  = ['1=1'];
$params_c = [];
if ($f_q) { $where_c[] = '(u.nombre LIKE :q OR u.email LIKE :q)';
             $params_c[':q'] = "%$f_q%"; }
if ($f_barberia) {
    $where_c[] = 'EXISTS (SELECT 1 FROM reservas r WHERE r.usuario_id = u.id AND r.barberia_id = :bid)';
    $params_c[':bid'] = $f_barberia;
}

$clientes = $conn->prepare(
    "SELECT u.*,
     (SELECT COUNT(*) FROM reservas r WHERE r.usuario_id = u.id) as total_reservas,
     (SELECT TOP 1 b.nombre FROM reservas r JOIN barberias b ON b.id = r.barberia_id
      WHERE r.usuario_id = u.id ORDER BY r.fecha_creacion DESC) as ultima_barberia
     FROM usuarios u
     WHERE " . implode(' AND ', $where_c) . "
     ORDER BY u.fecha_registro DESC"
);
$clientes->execute($params_c);
$clientes = $clientes->fetchAll();

// ── Lista de barberías para filtro y modal ────────────────────
$barberias_list = $conn->query(
    "SELECT id, nombre FROM barberias WHERE estado='activo' ORDER BY nombre"
)->fetchAll();

// Conteos para badges del tab
$count_admins   = count($usuarios_admin);
$count_clientes = count($clientes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Usuarios</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
<style>
.tab-bar{display:flex;gap:4px;margin-bottom:24px;border-bottom:1px solid var(--border);padding-bottom:0;}
.tab-btn{padding:10px 20px;border:none;background:none;color:var(--text3);font-size:13px;font-weight:600;
  cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:all .2s;display:flex;align-items:center;gap:8px;}
.tab-btn.active{color:var(--accent);border-bottom-color:var(--accent);}
.tab-content{display:none;}
.tab-content.active{display:block;}
.tab-count{background:var(--bg3);color:var(--text3);padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;}
.tab-btn.active .tab-count{background:rgba(200,169,110,.2);color:var(--accent);}
.avatar{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;
  font-weight:800;font-size:13px;flex-shrink:0;}
.avatar.gold{background:rgba(200,169,110,.2);color:var(--accent);}
.avatar.purple{background:rgba(140,108,224,.2);color:#8c6ce0;}
.avatar.blue{background:rgba(92,138,224,.2);color:var(--blue);}
.avatar.green{background:rgba(76,175,138,.2);color:var(--green);}
.user-row{display:flex;align-items:center;gap:12px;}
.badge-admin{background:rgba(200,169,110,.15);color:var(--accent);}
.badge-barbero{background:rgba(92,138,224,.15);color:var(--blue);}
.badge-cliente{background:rgba(76,175,138,.15);color:var(--green);}
.form-row-inline{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;}
.form-row-inline input,.form-row-inline select{flex:1;min-width:140px;}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
      <div>
        <h1 style="font-family:'Syne',sans-serif;font-size:26px;font-weight:800;">Usuarios</h1>
        <p class="text-sm text-muted" style="margin-top:4px;">Admins, barberos y clientes del sistema</p>
      </div>
      <button class="btn-new" onclick="openModal('modalCrear')">
        <i class="fas fa-plus"></i> Nuevo usuario
      </button>
    </div>

    <!-- Filtros comunes -->
    <form method="GET" class="filter-bar" style="margin-bottom:16px;">
      <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
      <div class="search-box" style="flex:1;min-width:200px;">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Buscar por nombre o email..." value="<?php echo htmlspecialchars($f_q); ?>">
      </div>
      <select name="barberia" class="filter-select" onchange="this.form.submit()">
        <option value="">Todas las barberías</option>
        <?php foreach ($barberias_list as $b): ?>
        <option value="<?php echo $b['id']; ?>" <?php echo $f_barberia==$b['id']?'selected':''; ?>>
          <?php echo htmlspecialchars($b['nombre']); ?>
        </option>
        <?php endforeach; ?>
      </select>
      <?php if ($tab === 'admins'): ?>
      <select name="rol" class="filter-select" onchange="this.form.submit()">
        <option value="">Todos los roles</option>
        <option value="admin_barberia" <?php echo $f_rol==='admin_barberia'?'selected':''; ?>>Admin Barbería</option>
        <option value="barbero"        <?php echo $f_rol==='barbero'       ?'selected':''; ?>>Barbero</option>
      </select>
      <?php endif; ?>
      <button type="submit" class="btn-new"><i class="fas fa-magnifying-glass"></i> Filtrar</button>
      <a href="usuarios.php?tab=<?php echo $tab; ?>" class="filter-select" style="text-decoration:none;display:flex;align-items:center;">Limpiar</a>
    </form>

    <!-- Tabs -->
    <div class="tab-bar">
      <button class="tab-btn <?php echo $tab==='admins'?'active':''; ?>"
              onclick="switchTab('admins')">
        <i class="fas fa-user-tie"></i> Admins y Barberos
        <span class="tab-count"><?php echo $count_admins; ?></span>
      </button>
      <button class="tab-btn <?php echo $tab==='clientes'?'active':''; ?>"
              onclick="switchTab('clientes')">
        <i class="fas fa-users"></i> Clientes
        <span class="tab-count"><?php echo $count_clientes; ?></span>
      </button>
    </div>

    <!-- Tab: Admins y Barberos -->
    <div class="tab-content <?php echo $tab==='admins'?'active':''; ?>" id="tab-admins">
      <div class="panel">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Usuario</th><th>Barbería</th><th>Rol</th>
                <th>Estado</th><th>Miembro desde</th><th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios_admin as $u):
                $color = $u['rol'] === 'admin_barberia' ? 'gold' : 'blue';
              ?>
              <tr>
                <td>
                  <div class="user-row">
                    <div class="avatar <?php echo $color; ?>">
                      <?php echo strtoupper(substr($u['nombre'],0,2)); ?>
                    </div>
                    <div>
                      <div class="fw6"><?php echo htmlspecialchars($u['nombre']); ?></div>
                      <div class="text-sm text-muted"><?php echo htmlspecialchars($u['email']); ?></div>
                    </div>
                  </div>
                </td>
                <td class="text-sm"><?php echo htmlspecialchars($u['barberia_nombre']); ?></td>
                <td>
                  <?php if ($u['rol'] === 'admin_barberia'): ?>
                    <span class="badge badge-admin"><span class="dot"></span> Admin</span>
                  <?php else: ?>
                    <span class="badge badge-barbero"><span class="dot"></span> Barbero</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($u['estado'] === 'activo'): ?>
                    <span class="badge badge-active"><span class="dot"></span> Activo</span>
                  <?php else: ?>
                    <span class="badge badge-cancel"><span class="dot"></span> Inactivo</span>
                  <?php endif; ?>
                </td>
                <td class="text-sm text-muted"><?php echo date('d/m/Y', strtotime($u['fecha_registro'])); ?></td>
                <td>
                  <div class="actions">
                    <!-- Resetear contraseña -->
                    <button class="btn-icon" title="Cambiar contraseña"
                            onclick="openResetPass(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['nombre']); ?>')">
                      <i class="fas fa-key"></i>
                    </button>
                    <!-- Toggle activo/inactivo -->
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="action" value="toggle_estado">
                      <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                      <input type="hidden" name="estado" value="<?php echo $u['estado']; ?>">
                      <button type="submit" class="btn-icon"
                              title="<?php echo $u['estado']==='activo'?'Desactivar':'Activar'; ?>">
                        <i class="fas <?php echo $u['estado']==='activo'?'fa-toggle-on':'fa-toggle-off'; ?>"></i>
                      </button>
                    </form>
                    <!-- Eliminar -->
                    <form method="POST" style="display:inline;"
                          onsubmit="return confirm('¿Eliminar a <?php echo htmlspecialchars($u['nombre']); ?>?')">
                      <input type="hidden" name="action" value="eliminar_admin">
                      <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                      <button type="submit" class="btn-icon danger" title="Eliminar">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($usuarios_admin)): ?>
              <tr><td colspan="6" class="empty-row">No se encontraron usuarios.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Tab: Clientes -->
    <div class="tab-content <?php echo $tab==='clientes'?'active':''; ?>" id="tab-clientes">
      <div class="panel">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Cliente</th><th>Google ID</th><th>Última barbería</th>
                <th>Reservas</th><th>Registrado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($clientes as $c): ?>
              <tr>
                <td>
                  <div class="user-row">
                    <div class="avatar green">
                      <?php echo strtoupper(substr($c['nombre'] ?? 'U', 0, 2)); ?>
                    </div>
                    <div>
                      <div class="fw6"><?php echo htmlspecialchars($c['nombre'] ?? '—'); ?></div>
                      <div class="text-sm text-muted"><?php echo htmlspecialchars($c['email']); ?></div>
                    </div>
                  </div>
                </td>
                <td class="text-sm text-muted" style="font-family:monospace;">
                  <?php echo substr($c['google_id'], 0, 12) . '...'; ?>
                </td>
                <td class="text-sm"><?php echo htmlspecialchars($c['ultima_barberia'] ?? '—'); ?></td>
                <td>
                  <span class="badge badge-active">
                    <i class="fas fa-calendar-check" style="margin-right:4px;"></i>
                    <?php echo $c['total_reservas']; ?>
                  </span>
                </td>
                <td class="text-sm text-muted"><?php echo date('d/m/Y', strtotime($c['fecha_registro'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($clientes)): ?>
              <tr><td colspan="5" class="empty-row">No se encontraron clientes.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Modal resetear contraseña -->
<div class="modal-overlay" id="modalResetPass">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🔑 Cambiar contraseña</span>
      <button class="modal-close" onclick="closeModal('modalResetPass')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="reset_pass">
      <input type="hidden" name="id" id="reset_user_id">
      <div class="modal-body">
        <p class="text-sm text-muted" id="reset_user_nombre" style="margin-bottom:16px;font-weight:600;color:var(--text);font-size:14px;"></p>
        <div class="form-group">
          <label class="form-label">Nueva contraseña *</label>
          <input class="form-input" type="password" name="password"
                 placeholder="Mínimo 6 caracteres" required minlength="6">
        </div>
        <div class="form-group">
          <label class="form-label">Confirmar contraseña *</label>
          <input class="form-input" type="password" id="confirm_pass"
                 placeholder="Repite la contraseña" required>
        </div>
        <div id="pass_match_err" style="display:none;color:var(--red);font-size:12px;margin-top:-8px;">
          ⚠️ Las contraseñas no coinciden
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalResetPass')">Cancelar</button>
        <button type="submit" class="btn-primary" id="btn_reset_submit">Actualizar contraseña</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal crear usuario -->
<div class="modal-overlay" id="modalCrear">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">➕ Nuevo Usuario</span>
      <button class="modal-close" onclick="closeModal('modalCrear')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear_admin">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Barbería *</label>
          <select class="form-select" name="barberia_id" required
                  style="width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);">
            <option value="">Selecciona una barbería</option>
            <?php foreach ($barberias_list as $b): ?>
            <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Nombre completo *</label>
            <input class="form-input" type="text" name="nombre" placeholder="Carlos Mendoza" required>
          </div>
          <div class="form-group">
            <label class="form-label">Rol *</label>
            <select class="form-select" name="rol"
                    style="width:100%;padding:10px 14px;background:var(--bg2);border:1px solid var(--border);border-radius:8px;color:var(--text);">
              <option value="barbero">Barbero</option>
              <option value="admin_barberia">Admin Barbería</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input class="form-input" type="email" name="email" placeholder="usuario@barberia.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Contraseña * (mínimo 6 caracteres)</label>
          <input class="form-input" type="password" name="password" placeholder="••••••••" required minlength="6">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalCrear')">Cancelar</button>
        <button type="submit" class="btn-primary">Crear usuario</button>
      </div>
    </form>
  </div>
</div>

<script src="js/admin.js"></script>
<script>
// Tabs
function switchTab(tab) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    document.querySelectorAll('.tab-btn')[tab === 'admins' ? 0 : 1].classList.add('active');
    // Actualizar el input oculto del form de filtros
    document.querySelector('input[name="tab"]').value = tab;
}

// Reset password modal
function openResetPass(id, nombre) {
    document.getElementById('reset_user_id').value    = id;
    document.getElementById('reset_user_nombre').textContent = '✂️ ' + nombre;
    document.getElementById('confirm_pass').value     = '';
    document.getElementById('pass_match_err').style.display = 'none';
    openModal('modalResetPass');
}

// Validar que contraseñas coincidan antes de enviar
document.querySelector('#modalResetPass form').addEventListener('submit', function(e) {
    const pass    = this.querySelector('[name="password"]').value;
    const confirm = document.getElementById('confirm_pass').value;
    if (pass !== confirm) {
        e.preventDefault();
        document.getElementById('pass_match_err').style.display = 'block';
    }
});

document.getElementById('confirm_pass').addEventListener('input', function() {
    const pass = document.querySelector('#modalResetPass [name="password"]').value;
    document.getElementById('pass_match_err').style.display =
        this.value && this.value !== pass ? 'block' : 'none';
});
</script>
</body>
</html>
