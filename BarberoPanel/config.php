<?php
// BarberoPanel/config.php — Configuración de la barbería y cuenta personal
// Solo admin_barberia puede editar datos de la barbería.
// Cualquier usuario autenticado puede cambiar su propia contraseña.
require_once __DIR__ . '/includes/auth.php';

$es_admin = ($barbero_rol === 'admin_barberia');
$msg   = '';
$error = '';

// ── Cargar datos actuales de la barbería ──────────────────────
$qb = $conn->prepare("SELECT * FROM barberias WHERE id = :id");
$qb->execute([':id' => $barberia_id]);
$bb = $qb->fetch(PDO::FETCH_ASSOC);

// ── Cargar datos del usuario en sesión ────────────────────────
$qu = $conn->prepare("SELECT * FROM usuarios_admin WHERE id = :id");
$qu->execute([':id' => $barbero_id]);
$mi_cuenta = $qu->fetch(PDO::FETCH_ASSOC);

// ════════════════════════════════════════════════════════════
//  ACCIÓN 1 — Actualizar datos de la barbería (solo admin)
// ════════════════════════════════════════════════════════════
if ($es_admin
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'barberia') {

    $nombre     = trim($_POST['nombre']     ?? '');
    $email      = trim($_POST['email']      ?? '');
    $telefono   = trim($_POST['telefono']   ?? '');
    $direccion  = trim($_POST['direccion']  ?? '');
    $logo_url   = trim($_POST['logo_url']   ?? '');
    $banner_url = trim($_POST['banner_url'] ?? '');

    if (!$nombre || !$email) {
        $error = 'El nombre y el email de la barbería son requeridos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email ingresado no es válido.';
    } else {
        $login_imagen_url = trim($_POST['login_imagen_url'] ?? '');
        $conn->prepare(
            "UPDATE barberias
             SET nombre = :n, email = :e, telefono = :t, direccion = :d,
                 logo_url = :l, banner_url = :bu, login_imagen_url = :liu
             WHERE id = :id"
        )->execute([
            ':n'   => $nombre,
            ':e'   => $email,
            ':t'   => $telefono ?: null,
            ':d'   => $direccion ?: null,
            ':l'   => $logo_url  ?: null,
            ':bu'  => $banner_url ?: null,
            ':liu' => $login_imagen_url ?: null,
            ':id'  => $barberia_id,
        ]);

        // Actualizar nombre en sesión si cambió
        $_SESSION['barberia_nombre'] = $nombre;
        $barberia_nombre             = $nombre;

        // Recargar datos
        $qb->execute([':id' => $barberia_id]);
        $bb = $qb->fetch(PDO::FETCH_ASSOC);

        $msg = 'Datos de la barbería actualizados correctamente.';
    }
}

// ════════════════════════════════════════════════════════════
//  ACCIÓN 2 — Actualizar nombre y email propio
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'mi_perfil') {

    $nuevo_nombre = trim($_POST['nombre'] ?? '');
    $nuevo_email  = trim($_POST['email']  ?? '');

    if (!$nuevo_nombre || !$nuevo_email) {
        $error = 'Nombre y email son requeridos.';
    } elseif (!filter_var($nuevo_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email ingresado no es válido.';
    } else {
        // Verificar que el email no lo use otro usuario
        $chk = $conn->prepare(
            "SELECT COUNT(*) FROM usuarios_admin WHERE email = :e AND id != :id"
        );
        $chk->execute([':e' => $nuevo_email, ':id' => $barbero_id]);
        if ($chk->fetchColumn() > 0) {
            $error = 'Ese email ya está en uso por otra cuenta.';
        } else {
            $conn->prepare(
                "UPDATE usuarios_admin SET nombre = :n, email = :e WHERE id = :id"
            )->execute([':n' => $nuevo_nombre, ':e' => $nuevo_email, ':id' => $barbero_id]);

            $_SESSION['barbero_nombre'] = $nuevo_nombre;
            $_SESSION['barbero_email']  = $nuevo_email;
            $barbero_nombre             = $nuevo_nombre;
            $barbero_email              = $nuevo_email;

            // Recargar mi cuenta
            $qu->execute([':id' => $barbero_id]);
            $mi_cuenta = $qu->fetch(PDO::FETCH_ASSOC);

            $msg = 'Perfil actualizado correctamente.';
        }
    }
}

// ════════════════════════════════════════════════════════════
//  ACCIÓN 1b — Guardar colores de apariencia (solo admin)
// ════════════════════════════════════════════════════════════
if ($es_admin
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'apariencia') {

    $colores_permitidos = [
        'color_fondo', 'color_header', 'color_acento',
        'color_texto', 'color_card', 'color_boton'
    ];

    $colores = [];
    foreach ($colores_permitidos as $key) {
        $val = trim($_POST[$key] ?? '');
        // Validar que sea un color hex válido
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $val)) {
            $colores[$key] = $val;
        }
    }

    if (!empty($colores)) {
        $conn->prepare(
            "UPDATE barberias SET colores_json = :c WHERE id = :id"
        )->execute([
            ':c'  => json_encode($colores),
            ':id' => $barberia_id,
        ]);
        $qb->execute([':id' => $barberia_id]);
        $bb = $qb->fetch(PDO::FETCH_ASSOC);
        $msg = 'Colores actualizados correctamente.';
    }
}

// ════════════════════════════════════════════════════════════
//  ACCIÓN 2b — Actualizar foto de barbero
// ════════════════════════════════════════════════════════════
if ($es_admin
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'foto_barbero') {

    $bid_b    = (int)($_POST['barbero_id'] ?? 0);
    $foto_url = trim($_POST['foto_url']    ?? '');

    if ($bid_b) {
        $conn->prepare(
            "UPDATE barberos SET foto_url = :f WHERE id = :id AND barberia_id = :bid"
        )->execute([':f' => $foto_url ?: null, ':id' => $bid_b, ':bid' => $barberia_id]);
        $msg = 'Foto del barbero actualizada.';
    }
}

// ════════════════════════════════════════════════════════════
//  ACCIÓN 3 — Cambiar contraseña propia
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'cambiar_pass') {

    $pass_actual = $_POST['pass_actual']   ?? '';
    $pass_nueva  = $_POST['pass_nueva']    ?? '';
    $pass_conf   = $_POST['pass_confirmar'] ?? '';

    if (!$pass_actual || !$pass_nueva || !$pass_conf) {
        $error = 'Completa todos los campos de contraseña.';
    } elseif (!password_verify($pass_actual, $mi_cuenta['password_hash'])) {
        $error = 'La contraseña actual es incorrecta.';
    } elseif (strlen($pass_nueva) < 8) {
        $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
    } elseif ($pass_nueva !== $pass_conf) {
        $error = 'Las contraseñas nuevas no coinciden.';
    } else {
        $conn->prepare(
            "UPDATE usuarios_admin SET password_hash = :h WHERE id = :id"
        )->execute([
            ':h'  => password_hash($pass_nueva, PASSWORD_BCRYPT),
            ':id' => $barbero_id,
        ]);
        $msg = 'Contraseña cambiada correctamente.';
    }
}

// ════════════════════════════════════════════════════════════
//  ACCIÓN 4 — Gestión de usuarios del panel (solo admin)
// ════════════════════════════════════════════════════════════

// Crear usuario
if ($es_admin
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'crear_usuario') {

    $u_nombre = trim($_POST['u_nombre']   ?? '');
    $u_email  = trim($_POST['u_email']    ?? '');
    $u_pass   = trim($_POST['u_password'] ?? '');
    $u_rol    = in_array($_POST['u_rol'] ?? '', ['admin_barberia', 'barbero'])
                ? $_POST['u_rol'] : 'barbero';

    if (!$u_nombre || !$u_email || !$u_pass) {
        $error = 'Nombre, email y contraseña son requeridos.';
    } elseif (!filter_var($u_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido.';
    } elseif (strlen($u_pass) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        try {
            $conn->prepare(
                "INSERT INTO usuarios_admin (barberia_id, nombre, email, password_hash, rol)
                 VALUES (:bid, :n, :e, :h, :r)"
            )->execute([
                ':bid' => $barberia_id,
                ':n'   => $u_nombre,
                ':e'   => $u_email,
                ':h'   => password_hash($u_pass, PASSWORD_BCRYPT),
                ':r'   => $u_rol,
            ]);
            $msg = "Usuario <strong>" . htmlspecialchars($u_nombre) . "</strong> creado.";
        } catch (PDOException $e) {
            $error = 'Ese email ya está registrado en el sistema.';
        }
    }
}

// Eliminar usuario
if ($es_admin
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'eliminar_usuario') {

    $uid = (int)$_POST['uid'];
    if ($uid === $barbero_id) {
        $error = 'No puedes eliminar tu propia cuenta.';
    } else {
        $conn->prepare(
            "DELETE FROM usuarios_admin WHERE id = :id AND barberia_id = :bid"
        )->execute([':id' => $uid, ':bid' => $barberia_id]);
        header('Location: config.php?b=' . urlencode($barberia_slug) . '&ok=1');
        exit;
    }
}

// Toggle estado usuario
if ($es_admin
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'toggle_usuario') {

    $uid     = (int)$_POST['uid'];
    $estadou = $_POST['estado'] === 'activo' ? 'inactivo' : 'activo';
    if ($uid !== $barbero_id) {
        $conn->prepare(
            "UPDATE usuarios_admin SET estado = :e WHERE id = :id AND barberia_id = :bid"
        )->execute([':e' => $estadou, ':id' => $uid, ':bid' => $barberia_id]);
    }
    header('Location: config.php?b=' . urlencode($barberia_slug) . '&ok=1');
    exit;
}

// Mensaje desde redirect
if (isset($_GET['ok'])) {
    $msg = 'Cambios guardados correctamente.';
}

// ── Parsear colores guardados ─────────────────────────────────
$colores_defaults = [
    'color_fondo'   => '#ffffff',   // --white / body background
    'color_header'  => '#ffffff',   // header (frosted glass base)
    'color_acento'  => '#b07d3a',   // --gold
    'color_texto'   => '#1d1d1f',   // --text-primary
    'color_card'    => '#ffffff',   // --white cards
    'color_boton'   => '#1d1d1f',   // --text-primary buttons
];
$colores_guardados = [];
if (!empty($bb['colores_json'])) {
    $parsed = json_decode($bb['colores_json'], true);
    if (is_array($parsed)) {
        $colores_guardados = $parsed;
    }
}
$colores_activos = array_merge($colores_defaults, $colores_guardados);

// ── Listar barberos de la barbería (para gestión de fotos) ───
$barberos_lista = [];
if ($es_admin) {
    $qbarberos = $conn->prepare(
        "SELECT id, nombre, especialidad, foto_url, estado
         FROM barberos WHERE barberia_id = :bid ORDER BY nombre"
    );
    $qbarberos->execute([':bid' => $barberia_id]);
    $barberos_lista = $qbarberos->fetchAll(PDO::FETCH_ASSOC);
}

// ── Listar usuarios del panel (solo admin) ────────────────────
$usuarios_panel = [];
if ($es_admin) {
    $qu2 = $conn->prepare(
        "SELECT * FROM usuarios_admin WHERE barberia_id = :bid ORDER BY rol DESC, nombre ASC"
    );
    $qu2->execute([':bid' => $barberia_id]);
    $usuarios_panel = $qu2->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Configuración</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/panel.css">
<style>
  /* ── Tabs ── */
  .tabs {
    display: flex;
    gap: 4px;
    border-bottom: 1px solid var(--border);
    margin-bottom: 28px;
  }
  .tab-btn {
    padding: 10px 20px;
    border: none;
    background: none;
    color: var(--text3);
    font-size: 14px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    transition: all .2s;
    display: flex;
    align-items: center;
    gap: 7px;
  }
  .tab-btn:hover { color: var(--text); }
  .tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }
  .tab-pane { display: none; }
  .tab-pane.active { display: block; }

  /* ── Sección de formulario ── */
  .config-section {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 28px;
    margin-bottom: 20px;
  }
  .section-title {
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 16px;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .section-title i { color: var(--accent); }
  .section-sub {
    font-size: 13px;
    color: var(--text3);
    margin-bottom: 24px;
  }
  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }
  .form-grid.triple {
    grid-template-columns: 1fr 1fr 1fr;
  }
  .form-full { grid-column: 1 / -1; }
  .f-group { display: flex; flex-direction: column; gap: 6px; }
  .f-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--text2);
  }
  .f-input {
    padding: 10px 14px;
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    transition: border-color .2s;
  }
  .f-input:focus { outline: none; border-color: var(--accent); }
  .f-input:disabled {
    opacity: .45;
    cursor: not-allowed;
  }
  .f-hint { font-size: 11px; color: var(--text3); }

  /* ── Botón guardar ── */
  .btn-save {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 20px;
    padding: 11px 24px;
    background: var(--accent);
    color: var(--bg);
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    transition: opacity .2s;
  }
  .btn-save:hover { opacity: .88; }

  /* ── Info plan ── */
  .plan-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    background: rgba(200,169,110,.15);
    color: var(--accent);
    border: 1px solid rgba(200,169,110,.3);
  }
  .info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid var(--border);
    font-size: 14px;
  }
  .info-row:last-child { border-bottom: none; }
  .info-row .label { color: var(--text3); }
  .info-row .value { font-weight: 600; }

  /* ── Avatar de cuenta ── */
  .account-avatar {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: var(--accent);
    color: var(--bg);
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: 26px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
  }

  /* ── Modal ── */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.65);
    z-index: 200;
    align-items: center;
    justify-content: center;
  }
  .modal-box {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 32px;
    width: 100%;
    max-width: 460px;
  }
  .modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
  }
  .modal-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 18px; }
  .modal-close { background: none; border: none; color: var(--text3); font-size: 22px; cursor: pointer; }

  @media (max-width: 700px) {
    .form-grid, .form-grid.triple { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="page-header">
      <div>
        <h1 class="page-title">Configuración</h1>
        <p class="page-sub">Ajustes de la barbería y tu cuenta personal</p>
      </div>
    </div>

    <!-- ── TABS ───────────────────────────────────────────── -->
    <div class="tabs">
      <?php if ($es_admin): ?>
      <button class="tab-btn active" onclick="cambiarTab('barberia', this)">
        <i class="fas fa-store"></i> Barbería
      </button>
      <?php endif; ?>
      <button class="tab-btn <?php echo !$es_admin ? 'active' : ''; ?>" onclick="cambiarTab('cuenta', this)">
        <i class="fas fa-user"></i> Mi cuenta
      </button>
      <button class="tab-btn" onclick="cambiarTab('seguridad', this)">
        <i class="fas fa-lock"></i> Seguridad
      </button>
      <?php if ($es_admin): ?>
      <button class="tab-btn" onclick="cambiarTab('usuarios', this)">
        <i class="fas fa-users"></i> Usuarios del panel
      </button>
      <button class="tab-btn" onclick="cambiarTab('imagenes', this)">
        <i class="fas fa-image"></i> Imágenes
      </button>
      <button class="tab-btn" onclick="cambiarTab('apariencia', this)">
        <i class="fas fa-palette"></i> Apariencia
      </button>
      <button class="tab-btn" onclick="cambiarTab('plan', this)">
        <i class="fas fa-star"></i> Plan
      </button>
      <?php endif; ?>
    </div>

    <!-- ══════════════════════════════════════════════════════
         TAB 1 — BARBERÍA (solo admin)
    ══════════════════════════════════════════════════════ -->
    <?php if ($es_admin): ?>
    <div id="tab-barberia" class="tab-pane active">

      <div class="config-section">
        <div class="section-title"><i class="fas fa-store"></i> Información de la barbería</div>
        <div class="section-sub">Estos datos aparecen en el portal de reservas de tus clientes.</div>

        <form method="POST">
          <input type="hidden" name="action" value="barberia">
          <div class="form-grid">
            <div class="f-group">
              <label class="f-label">Nombre de la barbería *</label>
              <input class="f-input" type="text" name="nombre"
                     value="<?php echo htmlspecialchars($bb['nombre']); ?>" required>
            </div>
            <div class="f-group">
              <label class="f-label">Email de contacto *</label>
              <input class="f-input" type="email" name="email"
                     value="<?php echo htmlspecialchars($bb['email']); ?>" required>
            </div>
            <div class="f-group">
              <label class="f-label">Teléfono</label>
              <input class="f-input" type="tel" name="telefono"
                     value="<?php echo htmlspecialchars($bb['telefono'] ?? ''); ?>"
                     placeholder="+507 6000-0000">
            </div>
            <div class="f-group">
              <label class="f-label">Slug (URL de reservas)</label>
              <input class="f-input" type="text"
                     value="<?php echo htmlspecialchars($bb['slug']); ?>" disabled>
              <span class="f-hint">El slug solo puede cambiarlo el super administrador de Trimly.</span>
            </div>
            <div class="f-group form-full">
              <label class="f-label">Dirección</label>
              <input class="f-input" type="text" name="direccion"
                     value="<?php echo htmlspecialchars($bb['direccion'] ?? ''); ?>"
                     placeholder="Calle, Ciudad, País">
            </div>
            <div class="f-group form-full">
              <label class="f-label">URL del logo</label>
              <input class="f-input" type="url" name="logo_url"
                     value="<?php echo htmlspecialchars($bb['logo_url'] ?? ''); ?>"
                     placeholder="https://...">
              <span class="f-hint">Pega la URL de tu logo. Se muestra en el login del panel y en los correos.</span>
            </div>
          </div>
          <?php if ($bb['logo_url']): ?>
          <div style="margin-top:12px;display:flex;align-items:center;gap:12px;">
            <img src="<?php echo htmlspecialchars($bb['logo_url']); ?>"
                 alt="Logo actual"
                 style="height:52px;border-radius:10px;border:1px solid var(--border);object-fit:cover;">
            <span style="font-size:12px;color:var(--text3);">Logo actual</span>
          </div>
          <?php endif; ?>
          <button type="submit" class="btn-save">
            <i class="fas fa-floppy-disk"></i> Guardar cambios
          </button>
        </form>
      </div>

    </div><!-- /tab-barberia -->
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════
         TAB 2 — MI CUENTA
    ══════════════════════════════════════════════════════ -->
    <div id="tab-cuenta" class="tab-pane <?php echo !$es_admin ? 'active' : ''; ?>">

      <div class="config-section">
        <div class="account-avatar">
          <?php echo strtoupper(substr($barbero_nombre, 0, 1)); ?>
        </div>
        <div class="section-title"><i class="fas fa-user-pen"></i> Datos personales</div>
        <div class="section-sub">Tu nombre y email de acceso al panel.</div>

        <form method="POST">
          <input type="hidden" name="action" value="mi_perfil">
          <div class="form-grid">
            <div class="f-group">
              <label class="f-label">Nombre *</label>
              <input class="f-input" type="text" name="nombre"
                     value="<?php echo htmlspecialchars($mi_cuenta['nombre']); ?>" required>
            </div>
            <div class="f-group">
              <label class="f-label">Email *</label>
              <input class="f-input" type="email" name="email"
                     value="<?php echo htmlspecialchars($mi_cuenta['email']); ?>" required>
            </div>
            <div class="f-group">
              <label class="f-label">Rol</label>
              <input class="f-input" type="text"
                     value="<?php echo $barbero_rol === 'admin_barberia' ? 'Administrador' : 'Barbero'; ?>"
                     disabled>
            </div>
            <div class="f-group">
              <label class="f-label">Miembro desde</label>
              <input class="f-input" type="text"
                     value="<?php echo date('d/m/Y', strtotime($mi_cuenta['fecha_registro'])); ?>"
                     disabled>
            </div>
          </div>
          <button type="submit" class="btn-save">
            <i class="fas fa-floppy-disk"></i> Guardar perfil
          </button>
        </form>
      </div>

    </div><!-- /tab-cuenta -->

    <!-- ══════════════════════════════════════════════════════
         TAB 3 — SEGURIDAD
    ══════════════════════════════════════════════════════ -->
    <div id="tab-seguridad" class="tab-pane">

      <div class="config-section">
        <div class="section-title"><i class="fas fa-lock"></i> Cambiar contraseña</div>
        <div class="section-sub">Por seguridad necesitas confirmar tu contraseña actual antes de cambiarla.</div>

        <form method="POST">
          <input type="hidden" name="action" value="cambiar_pass">
          <div class="form-grid">
            <div class="f-group form-full">
              <label class="f-label">Contraseña actual *</label>
              <input class="f-input" type="password" name="pass_actual"
                     placeholder="Tu contraseña actual" required>
            </div>
            <div class="f-group">
              <label class="f-label">Nueva contraseña *</label>
              <input class="f-input" type="password" name="pass_nueva"
                     id="passNueva" placeholder="Mínimo 8 caracteres" required>
            </div>
            <div class="f-group">
              <label class="f-label">Confirmar nueva contraseña *</label>
              <input class="f-input" type="password" name="pass_confirmar"
                     id="passConf" placeholder="Repite la nueva contraseña" required>
            </div>
          </div>
          <!-- Indicador de fortaleza -->
          <div id="passStrength" style="margin-top:8px;display:none;">
            <div style="height:4px;border-radius:2px;background:var(--bg3);overflow:hidden;">
              <div id="strengthBar" style="height:100%;border-radius:2px;transition:width .3s,background .3s;width:0%;"></div>
            </div>
            <span id="strengthLabel" style="font-size:11px;color:var(--text3);margin-top:4px;display:block;"></span>
          </div>
          <button type="submit" class="btn-save">
            <i class="fas fa-key"></i> Cambiar contraseña
          </button>
        </form>
      </div>

      <!-- Sesión activa -->
      <div class="config-section">
        <div class="section-title"><i class="fas fa-shield-halved"></i> Sesión activa</div>
        <div class="section-sub">Información sobre tu sesión actual.</div>
        <div class="info-row">
          <span class="label">Usuario</span>
          <span class="value"><?php echo htmlspecialchars($barbero_email); ?></span>
        </div>
        <div class="info-row">
          <span class="label">Barbería</span>
          <span class="value"><?php echo htmlspecialchars($barberia_nombre); ?></span>
        </div>
        <div class="info-row">
          <span class="label">Rol</span>
          <span class="value"><?php echo $barbero_rol === 'admin_barberia' ? 'Administrador' : 'Barbero'; ?></span>
        </div>
        <div style="margin-top:20px;">
          <a href="logout.php" class="btn-save"
             style="background:rgba(224,92,92,.15);color:var(--red);border:1px solid rgba(224,92,92,.3);"
             onclick="return confirm('¿Cerrar sesión?')">
            <i class="fas fa-right-from-bracket"></i> Cerrar sesión
          </a>
        </div>
      </div>

    </div><!-- /tab-seguridad -->

    <!-- ══════════════════════════════════════════════════════
         TAB 4 — USUARIOS DEL PANEL (solo admin)
    ══════════════════════════════════════════════════════ -->
    <?php if ($es_admin): ?>
    <div id="tab-usuarios" class="tab-pane">

      <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
        <button class="btn-save" style="margin-top:0;"
                onclick="document.getElementById('modalUsuario').style.display='flex'">
          <i class="fas fa-plus"></i> Nuevo usuario
        </button>
      </div>

      <div class="panel">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Desde</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios_panel as $u): ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:32px;height:32px;border-radius:50%;background:var(--<?php echo $u['rol']==='admin_barberia'?'accent':'blue'; ?>);color:var(--bg);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">
                      <?php echo strtoupper(substr($u['nombre'], 0, 1)); ?>
                    </div>
                    <span class="fw6"><?php echo htmlspecialchars($u['nombre']); ?>
                      <?php if ($u['id'] === $barbero_id): ?>
                        <span style="font-size:10px;color:var(--text3);"> (tú)</span>
                      <?php endif; ?>
                    </span>
                  </div>
                </td>
                <td class="text-muted"><?php echo htmlspecialchars($u['email']); ?></td>
                <td>
                  <?php if ($u['rol'] === 'admin_barberia'): ?>
                  <span class="badge badge-conf"><span class="dot"></span>Admin</span>
                  <?php else: ?>
                  <span class="badge" style="background:rgba(140,108,224,.15);color:var(--purple);">
                    <span class="dot"></span>Barbero
                  </span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?php echo $u['estado']==='activo'?'badge-active':'badge-cancel'; ?>">
                    <span class="dot"></span><?php echo ucfirst($u['estado']); ?>
                  </span>
                </td>
                <td class="text-muted text-sm">
                  <?php echo date('d/m/Y', strtotime($u['fecha_registro'])); ?>
                </td>
                <td>
                  <?php if ($u['id'] !== $barbero_id): ?>
                  <div class="actions">
                    <!-- Toggle activo/inactivo -->
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="action" value="toggle_usuario">
                      <input type="hidden" name="uid"    value="<?php echo $u['id']; ?>">
                      <input type="hidden" name="estado" value="<?php echo $u['estado']; ?>">
                      <button type="submit" class="btn-icon"
                              title="<?php echo $u['estado']==='activo'?'Desactivar':'Activar'; ?>">
                        <i class="fas <?php echo $u['estado']==='activo'?'fa-toggle-on':'fa-toggle-off'; ?>"></i>
                      </button>
                    </form>
                    <!-- Eliminar -->
                    <form method="POST" style="display:inline;"
                          onsubmit="return confirm('¿Eliminar a <?php echo addslashes($u['nombre']); ?>? Esta acción no se puede deshacer.')">
                      <input type="hidden" name="action" value="eliminar_usuario">
                      <input type="hidden" name="uid"    value="<?php echo $u['id']; ?>">
                      <button type="submit" class="btn-icon danger" title="Eliminar">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </div>
                  <?php else: ?>
                  <span class="text-muted text-sm">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($usuarios_panel)): ?>
              <tr><td colspan="6" class="empty-row">No hay usuarios registrados.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- /tab-usuarios -->

    <!-- ══════════════════════════════════════════════════════
         TAB 5 — IMÁGENES (solo admin)
    ══════════════════════════════════════════════════════ -->
    <div id="tab-imagenes" class="tab-pane">

      <!-- Banner de la barbería -->
      <div class="config-section">
        <div class="section-title"><i class="fas fa-panorama"></i> Banner principal</div>
        <div class="section-sub">
          Imagen de fondo que aparece en la sección hero del portal de reservas.
          Usa una imagen horizontal de alta calidad (recomendado: 1920×600px).
        </div>
        <form method="POST">
          <input type="hidden" name="action" value="barberia">
          <!-- Mantenemos todos los campos requeridos como hidden para no perderlos -->
          <input type="hidden" name="nombre"    value="<?php echo htmlspecialchars($bb['nombre']); ?>">
          <input type="hidden" name="email"     value="<?php echo htmlspecialchars($bb['email']); ?>">
          <input type="hidden" name="telefono"  value="<?php echo htmlspecialchars($bb['telefono'] ?? ''); ?>">
          <input type="hidden" name="direccion" value="<?php echo htmlspecialchars($bb['direccion'] ?? ''); ?>">
          <input type="hidden" name="logo_url"  value="<?php echo htmlspecialchars($bb['logo_url'] ?? ''); ?>">
          <div class="f-group" style="max-width:600px;">
            <label class="f-label">URL del banner</label>
            <input class="f-input" type="url" name="banner_url"
                   id="bannerUrlInput"
                   value="<?php echo htmlspecialchars($bb['banner_url'] ?? ''); ?>"
                   placeholder="https://ejemplo.com/mi-banner.jpg"
                   oninput="previewImagen('bannerUrlInput','previewBanner')">
            <span class="f-hint">
              Pega la URL directa de tu imagen. Puedes subirla a
              <a href="https://imgur.com" target="_blank" style="color:var(--accent);">Imgur</a> o
              <a href="https://imgbb.com" target="_blank" style="color:var(--accent);">ImgBB</a>
              gratis y copiar el enlace directo.
            </span>
          </div>

          <!-- Preview del banner -->
          <div id="previewBanner" style="margin-top:12px;display:<?php echo !empty($bb['banner_url']) ? 'block' : 'none'; ?>;">
            <div style="font-size:12px;color:var(--text3);margin-bottom:8px;">Vista previa:</div>
            <div style="position:relative;border-radius:10px;overflow:hidden;border:1px solid var(--border);max-height:180px;">
              <img id="previewBannerImg"
                   src="<?php echo htmlspecialchars($bb['banner_url'] ?? ''); ?>"
                   alt="Banner"
                   style="width:100%;height:180px;object-fit:cover;display:block;"
                   onerror="this.parentElement.parentElement.style.display='none'">
              <div style="position:absolute;inset:0;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;flex-direction:column;gap:8px;">
                <div style="font-family:'Syne',sans-serif;font-size:18px;font-weight:800;color:#fff;"><?php echo htmlspecialchars($bb['nombre']); ?></div>
                <div style="font-size:12px;color:rgba(255,255,255,.7);">Así se verá el hero de tu portal</div>
              </div>
            </div>
          </div>

          <?php if (!empty($bb['banner_url'])): ?>
          <div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
            <button type="button" class="btn-save"
                    style="background:rgba(224,92,92,.15);color:var(--red);border:1px solid rgba(224,92,92,.3);margin-top:0;padding:8px 16px;font-size:12px;"
                    onclick="document.querySelector('[name=banner_url]').value='';document.getElementById('previewBanner').style.display='none';">
              <i class="fas fa-trash"></i> Quitar banner
            </button>
          </div>
          <?php endif; ?>

          <button type="submit" class="btn-save">
            <i class="fas fa-floppy-disk"></i> Guardar banner
          </button>
        </form>
      </div>

      <!-- Imagen de login -->
      <div class="config-section">
        <div class="section-title"><i class="fas fa-door-open"></i> Imagen de la pantalla de login</div>
        <div class="section-sub">
          Aparece en el panel izquierdo de la pantalla de inicio de sesión de tus clientes.
          Usa una imagen <strong style="color:var(--text2);">vertical de alta calidad</strong>
          (recomendado: <strong style="color:var(--text2);">800×1200 px</strong>, proporción 2:3).
          Puede ser una foto del local, ambiente, o barbero trabajando.
        </div>
        <form method="POST">
          <input type="hidden" name="action"    value="barberia">
          <input type="hidden" name="nombre"    value="<?php echo htmlspecialchars($bb['nombre']); ?>">
          <input type="hidden" name="email"     value="<?php echo htmlspecialchars($bb['email']); ?>">
          <input type="hidden" name="telefono"  value="<?php echo htmlspecialchars($bb['telefono'] ?? ''); ?>">
          <input type="hidden" name="direccion" value="<?php echo htmlspecialchars($bb['direccion'] ?? ''); ?>">
          <input type="hidden" name="logo_url"  value="<?php echo htmlspecialchars($bb['logo_url'] ?? ''); ?>">
          <input type="hidden" name="banner_url" value="<?php echo htmlspecialchars($bb['banner_url'] ?? ''); ?>">

          <div class="f-group" style="max-width:600px;">
            <label class="f-label">URL de la imagen de login</label>
            <input class="f-input" type="url" name="login_imagen_url"
                   id="loginImagenInput"
                   value="<?php echo htmlspecialchars($bb['login_imagen_url'] ?? ''); ?>"
                   placeholder="https://ejemplo.com/mi-foto-vertical.jpg"
                   oninput="previewLoginImagen()">
            <span class="f-hint" style="margin-top:5px;display:block;">
              📐 Resolución ideal: <strong style="color:var(--text2);">800×1200 px</strong> —
              imagen vertical, formato JPG. Se ajusta automáticamente con <code>object-fit: cover</code>.
            </span>
          </div>

          <!-- Vista previa del login -->
          <div id="previewLogin" style="margin-top:16px;display:<?php echo !empty($bb['login_imagen_url']) ? 'block' : 'none'; ?>;">
            <div style="font-size:12px;color:var(--text3);margin-bottom:8px;">Vista previa del panel izquierdo:</div>
            <div style="display:flex;gap:0;border-radius:10px;overflow:hidden;border:1px solid var(--border);max-width:500px;height:200px;">
              <!-- Panel izquierdo con imagen -->
              <div style="flex:1;position:relative;overflow:hidden;">
                <img id="previewLoginImg"
                     src="<?php echo htmlspecialchars($bb['login_imagen_url'] ?? ''); ?>"
                     alt="Login preview"
                     style="width:100%;height:100%;object-fit:cover;display:block;">
                <div style="position:absolute;inset:0;background:rgba(0,0,0,.45);
                            display:flex;flex-direction:column;align-items:flex-start;
                            justify-content:flex-end;padding:16px;gap:6px;">
                  <div style="font-size:11px;font-weight:700;color:rgba(255,255,255,.7);
                              letter-spacing:.1em;text-transform:uppercase;">Tu barbería</div>
                  <div style="font-family:Georgia,serif;font-size:16px;font-weight:400;color:#fff;">
                    Reserva tu cita
                  </div>
                </div>
              </div>
              <!-- Panel derecho simulado -->
              <div style="flex:1;background:#f9f5ef;display:flex;flex-direction:column;
                          align-items:center;justify-content:center;gap:8px;padding:16px;">
                <div style="width:32px;height:32px;background:linear-gradient(135deg,#c9a84c,#e8c97a);
                            border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;">✂️</div>
                <div style="font-size:12px;font-weight:600;color:#1d1d1f;">Bienvenido</div>
                <div style="width:100%;height:28px;background:#fff;border:1px solid #e5e5ea;
                            border-radius:6px;display:flex;align-items:center;justify-content:center;gap:6px;">
                  <i class="fab fa-google" style="font-size:10px;color:#4285F4;"></i>
                  <span style="font-size:10px;color:#1d1d1f;font-weight:600;">Iniciar con Google</span>
                </div>
              </div>
            </div>
          </div>

          <?php if (!empty($bb['login_imagen_url'])): ?>
          <div style="margin-top:10px;">
            <button type="button" class="btn-save"
                    style="background:rgba(224,92,92,.15);color:var(--red);border:1px solid rgba(224,92,92,.3);margin-top:0;padding:8px 16px;font-size:12px;"
                    onclick="document.getElementById('loginImagenInput').value='';
                             document.getElementById('previewLogin').style.display='none';">
              <i class="fas fa-trash"></i> Quitar imagen
            </button>
          </div>
          <?php endif; ?>

          <button type="submit" class="btn-save">
            <i class="fas fa-floppy-disk"></i> Guardar imagen de login
          </button>
        </form>
      </div>

      <!-- Fotos de barberos -->
      <div class="config-section">
        <div class="section-title"><i class="fas fa-user-tie"></i> Fotos de barberos</div>
        <div class="section-sub">
          Las fotos aparecen en las tarjetas de barberos del portal de reservas.
          Si no hay foto, se muestra un ícono por defecto.
        </div>

        <?php if (empty($barberos_lista)): ?>
        <div style="text-align:center;padding:32px;color:var(--text3);">
          <i class="fas fa-scissors" style="font-size:28px;margin-bottom:12px;display:block;opacity:.3;"></i>
          No hay barberos registrados todavía.
          <a href="barberos.php?b=<?php echo urlencode($barberia_slug); ?>"
             style="color:var(--accent);display:block;margin-top:8px;">
            Agregar barberos →
          </a>
        </div>
        <?php else: ?>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
          <?php foreach ($barberos_lista as $barb): ?>
          <div style="background:var(--bg2);border:1px solid var(--border);border-radius:10px;padding:16px;">
            <!-- Avatar -->
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
              <div style="width:52px;height:52px;border-radius:50%;overflow:hidden;flex-shrink:0;
                          border:2px solid var(--border);background:var(--bg3);
                          display:flex;align-items:center;justify-content:center;">
                <?php if ($barb['foto_url']): ?>
                  <img src="<?php echo htmlspecialchars($barb['foto_url']); ?>"
                       alt="<?php echo htmlspecialchars($barb['nombre']); ?>"
                       style="width:100%;height:100%;object-fit:cover;"
                       id="avatar-img-<?php echo $barb['id']; ?>"
                       onerror="this.style.display='none';document.getElementById('avatar-icon-<?php echo $barb['id']; ?>').style.display='flex'">
                  <i class="fas fa-user-tie" id="avatar-icon-<?php echo $barb['id']; ?>"
                     style="color:var(--accent);font-size:20px;display:none;"></i>
                <?php else: ?>
                  <i class="fas fa-user-tie" style="color:var(--accent);font-size:20px;"></i>
                <?php endif; ?>
              </div>
              <div>
                <div class="fw6"><?php echo htmlspecialchars($barb['nombre']); ?></div>
                <div class="text-sm text-muted"><?php echo htmlspecialchars($barb['especialidad'] ?? 'Sin especialidad'); ?></div>
                <span class="badge <?php echo $barb['estado']==='activo'?'badge-active':'badge-cancel'; ?>" style="margin-top:4px;">
                  <span class="dot"></span><?php echo ucfirst($barb['estado']); ?>
                </span>
              </div>
            </div>

            <!-- Input foto -->
            <form method="POST">
              <input type="hidden" name="action"     value="foto_barbero">
              <input type="hidden" name="barbero_id" value="<?php echo $barb['id']; ?>">
              <div class="f-group" style="margin-bottom:10px;">
                <label class="f-label" style="font-size:11px;">URL de la foto</label>
                <input class="f-input" type="url" name="foto_url"
                       id="foto-input-<?php echo $barb['id']; ?>"
                       value="<?php echo htmlspecialchars($barb['foto_url'] ?? ''); ?>"
                       placeholder="https://ejemplo.com/foto.jpg"
                       style="font-size:12px;padding:8px 10px;"
                       oninput="previewFotoBarbero(<?php echo $barb['id']; ?>)">
              <span class="f-hint" style="margin-top:4px;display:block;">
                📐 Resolución recomendada: <strong style="color:var(--text2);">400×400 px</strong> — foto cuadrada, formato JPG.
                <br>Evita PNG con fondo transparente para mejor resultado.
              </span>
              </div>
              <div style="display:flex;gap:8px;">
                <button type="submit" class="btn-save" style="margin-top:0;padding:8px 14px;font-size:12px;flex:1;justify-content:center;">
                  <i class="fas fa-floppy-disk"></i> Guardar
                </button>
                <?php if ($barb['foto_url']): ?>
                <button type="button"
                        onclick="document.getElementById('foto-input-<?php echo $barb['id']; ?>').value='';this.closest('form').submit();"
                        class="btn-save" style="margin-top:0;padding:8px 12px;font-size:12px;background:rgba(224,92,92,.15);color:var(--red);border:1px solid rgba(224,92,92,.3);"
                        title="Quitar foto">
                  <i class="fas fa-trash"></i>
                </button>
                <?php endif; ?>
              </div>
            </form>
          </div>
          <?php endforeach; ?>
        </div>

        <?php endif; ?>
      </div>

    </div><!-- /tab-imagenes -->

    <!-- ══════════════════════════════════════════════════════
         TAB 6 — APARIENCIA (solo admin)
    ══════════════════════════════════════════════════════ -->
    <div id="tab-apariencia" class="tab-pane">

      <div class="config-section">
        <div class="section-title"><i class="fas fa-palette"></i> Colores del portal de reservas</div>
        <div class="section-sub">
          Personaliza los colores que verán tus clientes al reservar. Los cambios se aplican al instante en el portal.
        </div>

        <form method="POST">
          <input type="hidden" name="action" value="apariencia">

          <!-- Presets de paletas -->
          <div style="margin-bottom:28px;">
            <div class="f-label" style="margin-bottom:12px;">Paletas prediseñadas</div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <?php
              $presets = [
                ['nombre'=>'Clásico (actual)', 'icono'=>'⚪',
                 'colores'=>['color_fondo'=>'#ffffff','color_header'=>'#ffffff','color_acento'=>'#b07d3a','color_texto'=>'#1d1d1f','color_card'=>'#ffffff','color_boton'=>'#1d1d1f']],
                ['nombre'=>'Noche Dorada', 'icono'=>'🌑',
                 'colores'=>['color_fondo'=>'#0f0f14','color_header'=>'#0a0a0f','color_acento'=>'#c9a84c','color_texto'=>'#e8e0d4','color_card'=>'#1c1c28','color_boton'=>'#c9a84c']],
                ['nombre'=>'Carbón', 'icono'=>'🖤',
                 'colores'=>['color_fondo'=>'#1a1a1a','color_header'=>'#111111','color_acento'=>'#e53e3e','color_texto'=>'#f0f0f0','color_card'=>'#242424','color_boton'=>'#e53e3e']],
                ['nombre'=>'Bosque', 'icono'=>'🌿',
                 'colores'=>['color_fondo'=>'#f0f4f0','color_header'=>'#1a2e1a','color_acento'=>'#2d6a4f','color_texto'=>'#1a2e1a','color_card'=>'#ffffff','color_boton'=>'#2d6a4f']],
                ['nombre'=>'Oceano', 'icono'=>'🌊',
                 'colores'=>['color_fondo'=>'#f0f4ff','color_header'=>'#0d1b4b','color_acento'=>'#1a56db','color_texto'=>'#0d1b4b','color_card'=>'#ffffff','color_boton'=>'#1a56db']],
                ['nombre'=>'Vino', 'icono'=>'🍷',
                 'colores'=>['color_fondo'=>'#fdf0f0','color_header'=>'#3d0c11','color_acento'=>'#9b2335','color_texto'=>'#3d0c11','color_card'=>'#ffffff','color_boton'=>'#9b2335']],
              ];
              foreach ($presets as $p):
              ?>
              <button type="button"
                      onclick="aplicarPreset(<?php echo htmlspecialchars(json_encode($p['colores'])); ?>)"
                      style="padding:8px 16px;border-radius:8px;border:1px solid var(--border);
                             background:var(--bg2);color:var(--text2);font-size:13px;cursor:pointer;
                             transition:all .2s;display:flex;align-items:center;gap:6px;"
                      onmouseover="this.style.borderColor='var(--accent)';this.style.color='var(--accent)'"
                      onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text2)'">
                <?php echo $p['icono']; ?> <?php echo $p['nombre']; ?>
              </button>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Color pickers -->
          <div class="form-grid" style="gap:20px;">

            <div class="f-group">
              <label class="f-label">🎨 Fondo de la página</label>
              <div style="display:flex;align-items:center;gap:10px;">
                <input type="color" name="color_fondo" id="color_fondo"
                       value="<?php echo htmlspecialchars($colores_activos['color_fondo']); ?>"
                       style="width:48px;height:40px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:none;padding:2px;"
                       oninput="actualizarPreview()">
                <input type="text" id="color_fondo_hex"
                       value="<?php echo htmlspecialchars($colores_activos['color_fondo']); ?>"
                       class="f-input" style="font-family:monospace;font-size:13px;letter-spacing:.05em;"
                       oninput="sincronizarColor('color_fondo', this.value)">
              </div>
              <span class="f-hint">Color del fondo principal de la página</span>
            </div>

            <div class="f-group">
              <label class="f-label">🔝 Color del header</label>
              <div style="display:flex;align-items:center;gap:10px;">
                <input type="color" name="color_header" id="color_header"
                       value="<?php echo htmlspecialchars($colores_activos['color_header']); ?>"
                       style="width:48px;height:40px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:none;padding:2px;"
                       oninput="actualizarPreview()">
                <input type="text" id="color_header_hex"
                       value="<?php echo htmlspecialchars($colores_activos['color_header']); ?>"
                       class="f-input" style="font-family:monospace;font-size:13px;letter-spacing:.05em;"
                       oninput="sincronizarColor('color_header', this.value)">
              </div>
              <span class="f-hint">Barra de navegación superior</span>
            </div>

            <div class="f-group">
              <label class="f-label">✨ Color de acento</label>
              <div style="display:flex;align-items:center;gap:10px;">
                <input type="color" name="color_acento" id="color_acento"
                       value="<?php echo htmlspecialchars($colores_activos['color_acento']); ?>"
                       style="width:48px;height:40px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:none;padding:2px;"
                       oninput="actualizarPreview()">
                <input type="text" id="color_acento_hex"
                       value="<?php echo htmlspecialchars($colores_activos['color_acento']); ?>"
                       class="f-input" style="font-family:monospace;font-size:13px;letter-spacing:.05em;"
                       oninput="sincronizarColor('color_acento', this.value)">
              </div>
              <span class="f-hint">Especialidad del barbero, precios, decoraciones</span>
            </div>

            <div class="f-group">
              <label class="f-label">📝 Color del texto</label>
              <div style="display:flex;align-items:center;gap:10px;">
                <input type="color" name="color_texto" id="color_texto"
                       value="<?php echo htmlspecialchars($colores_activos['color_texto']); ?>"
                       style="width:48px;height:40px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:none;padding:2px;"
                       oninput="actualizarPreview()">
                <input type="text" id="color_texto_hex"
                       value="<?php echo htmlspecialchars($colores_activos['color_texto']); ?>"
                       class="f-input" style="font-family:monospace;font-size:13px;letter-spacing:.05em;"
                       oninput="sincronizarColor('color_texto', this.value)">
              </div>
              <span class="f-hint">Color principal de los textos</span>
            </div>

            <div class="f-group">
              <label class="f-label">🃏 Color de las cards</label>
              <div style="display:flex;align-items:center;gap:10px;">
                <input type="color" name="color_card" id="color_card"
                       value="<?php echo htmlspecialchars($colores_activos['color_card']); ?>"
                       style="width:48px;height:40px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:none;padding:2px;"
                       oninput="actualizarPreview()">
                <input type="text" id="color_card_hex"
                       value="<?php echo htmlspecialchars($colores_activos['color_card']); ?>"
                       class="f-input" style="font-family:monospace;font-size:13px;letter-spacing:.05em;"
                       oninput="sincronizarColor('color_card', this.value)">
              </div>
              <span class="f-hint">Fondo de tarjetas de barberos y servicios</span>
            </div>

            <div class="f-group">
              <label class="f-label">🔘 Color del botón principal</label>
              <div style="display:flex;align-items:center;gap:10px;">
                <input type="color" name="color_boton" id="color_boton"
                       value="<?php echo htmlspecialchars($colores_activos['color_boton']); ?>"
                       style="width:48px;height:40px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:none;padding:2px;"
                       oninput="actualizarPreview()">
                <input type="text" id="color_boton_hex"
                       value="<?php echo htmlspecialchars($colores_activos['color_boton']); ?>"
                       class="f-input" style="font-family:monospace;font-size:13px;letter-spacing:.05em;"
                       oninput="sincronizarColor('color_boton', this.value)">
              </div>
              <span class="f-hint">Botones "Agendar Cita", "Reserva Ahora", etc.</span>
            </div>

          </div><!-- /form-grid -->

          <!-- Preview en vivo -->
          <div style="margin-top:28px;">
            <div class="f-label" style="margin-bottom:12px;">Vista previa</div>
            <div id="colorPreview" style="border-radius:10px;overflow:hidden;border:1px solid var(--border);">
              <!-- Header -->
              <div id="prev-header" style="padding:12px 20px;display:flex;align-items:center;justify-content:space-between;">
                <span id="prev-titulo" style="font-weight:700;font-size:15px;">
                  <?php echo htmlspecialchars($barberia_nombre); ?>
                </span>
                <span id="prev-btn" style="padding:7px 18px;border-radius:20px;font-size:12px;font-weight:700;cursor:pointer;">
                  Agendar Cita
                </span>
              </div>
              <!-- Body -->
              <div id="prev-body" style="padding:20px;display:flex;gap:12px;">
                <div id="prev-card1" style="border-radius:10px;padding:16px;flex:1;border:1px solid rgba(0,0,0,.08);">
                  <div style="width:100%;height:80px;border-radius:6px;background:#ddd;margin-bottom:12px;overflow:hidden;">
                    <div style="width:100%;height:100%;background:linear-gradient(135deg,#1a1a2e,#16213e);display:flex;align-items:center;justify-content:center;">
                      <span style="font-size:24px;">✂️</span>
                    </div>
                  </div>
                  <div id="prev-nombre" style="font-weight:700;font-size:13px;margin-bottom:4px;">Carlos M.</div>
                  <div id="prev-espec" style="font-size:11px;">Cortes Clásicos</div>
                </div>
                <div id="prev-card2" style="border-radius:10px;padding:16px;flex:1;border:1px solid rgba(0,0,0,.08);">
                  <div style="font-size:20px;margin-bottom:8px;">✂️</div>
                  <div id="prev-svc" style="font-weight:700;font-size:13px;margin-bottom:6px;">Corte de Cabello</div>
                  <div id="prev-precio" style="font-size:16px;font-weight:800;">$7.00</div>
                </div>
              </div>
            </div>
          </div>

          <div style="display:flex;gap:12px;margin-top:20px;align-items:center;flex-wrap:wrap;">
            <button type="submit" class="btn-save" style="margin-top:0;">
              <i class="fas fa-floppy-disk"></i> Guardar colores
            </button>
            <button type="button"
                    onclick="resetearColores()"
                    style="padding:11px 20px;border-radius:8px;border:1px solid var(--border);
                           background:none;color:var(--text3);font-size:14px;font-weight:600;
                           cursor:pointer;display:inline-flex;align-items:center;gap:8px;">
              <i class="fas fa-rotate-left"></i> Restablecer por defecto
            </button>
            <a href="<?php echo htmlspecialchars($_SESSION['portal_url'] ?? '../User/reservas.php'); ?>?b=<?php echo urlencode($barberia_slug); ?>"
               target="_blank"
               style="padding:11px 20px;border-radius:8px;border:1px solid var(--border);
                      background:none;color:var(--text2);font-size:14px;font-weight:600;
                      cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none;">
              <i class="fas fa-arrow-up-right-from-square"></i> Ver portal
            </a>
          </div>

        </form>
      </div>

    </div><!-- /tab-apariencia -->

    <!-- ══════════════════════════════════════════════════════
         TAB 7 — PLAN
    ══════════════════════════════════════════════════════ -->
    <div id="tab-plan" class="tab-pane">
      <div class="config-section">
        <div class="section-title"><i class="fas fa-star"></i> Tu plan actual</div>
        <div class="section-sub">Información sobre la suscripción de tu barbería en Trimly.</div>

        <div class="info-row">
          <span class="label">Plan contratado</span>
          <span class="value">
            <span class="plan-badge">
              <i class="fas fa-star"></i>
              <?php echo ucfirst($bb['plan'] ?? $bb['plann'] ?? 'Básico'); ?>
            </span>
          </span>
        </div>
        <div class="info-row">
          <span class="label">Estado de la cuenta</span>
          <span class="value">
            <span class="badge <?php echo $bb['estado']==='activo'?'badge-active':'badge-cancel'; ?>">
              <span class="dot"></span><?php echo ucfirst($bb['estado']); ?>
            </span>
          </span>
        </div>
        <div class="info-row">
          <span class="label">Fecha de vencimiento</span>
          <span class="value">
            <?php echo $bb['fecha_vencimiento']
              ? date('d/m/Y', strtotime($bb['fecha_vencimiento']))
              : '—'; ?>
          </span>
        </div>
        <div class="info-row">
          <span class="label">Registrada en Trimly</span>
          <span class="value"><?php echo date('d/m/Y', strtotime($bb['fecha_registro'])); ?></span>
        </div>

        <div style="margin-top:24px;padding:16px;background:var(--bg2);border-radius:10px;border:1px solid var(--border);">
          <p style="font-size:13px;color:var(--text3);line-height:1.6;">
            <i class="fas fa-circle-info" style="color:var(--accent);margin-right:6px;"></i>
            Para cambiar de plan, renovar tu suscripción o resolver problemas de facturación,
            contacta al administrador de <strong style="color:var(--accent);">Trimly</strong>.
          </p>
        </div>
      </div>
    </div><!-- /tab-plan -->

    <?php endif; // es_admin ?>

  </div><!-- /page -->
</div><!-- /main -->


<!-- ═══════════ MODAL: NUEVO USUARIO ═══════════ -->
<?php if ($es_admin): ?>
<div id="modalUsuario" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">👤 Nuevo usuario del panel</span>
      <button class="modal-close" onclick="document.getElementById('modalUsuario').style.display='none'">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear_usuario">
      <div class="f-group" style="margin-bottom:14px;">
        <label class="f-label">Nombre *</label>
        <input class="f-input" type="text" name="u_nombre" placeholder="Carlos Mendoza" required>
      </div>
      <div class="f-group" style="margin-bottom:14px;">
        <label class="f-label">Email *</label>
        <input class="f-input" type="email" name="u_email" placeholder="carlos@barberia.com" required>
      </div>
      <div class="f-group" style="margin-bottom:14px;">
        <label class="f-label">Contraseña * <span class="f-hint">(mín. 8 caracteres)</span></label>
        <input class="f-input" type="password" name="u_password" placeholder="••••••••" required>
      </div>
      <div class="f-group" style="margin-bottom:20px;">
        <label class="f-label">Rol</label>
        <select class="f-input" name="u_rol">
          <option value="barbero">Barbero</option>
          <option value="admin_barberia">Administrador</option>
        </select>
      </div>
      <div style="display:flex;gap:12px;justify-content:flex-end;">
        <button type="button"
                onclick="document.getElementById('modalUsuario').style.display='none'"
                style="padding:10px 20px;border-radius:8px;border:1px solid var(--border);background:none;color:var(--text3);cursor:pointer;">
          Cancelar
        </button>
        <button type="submit" class="btn-save" style="margin-top:0;">
          <i class="fas fa-plus"></i> Crear usuario
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>


<script src="js/panel.js"></script>
<script>
// ── Colores: sincronizar picker <-> hex input ─────────────────
function sincronizarColor(campo, valor) {
  if (/^#[0-9A-Fa-f]{6}$/.test(valor)) {
    const picker = document.getElementById(campo);
    if (picker) picker.value = valor;
    actualizarPreview();
  }
}

// ── Colores: actualizar preview en tiempo real ────────────────
function actualizarPreview() {
  const get = id => document.getElementById(id)?.value || '';
  const fondo  = get('color_fondo');
  const header = get('color_header');
  const acento = get('color_acento');
  const texto  = get('color_texto');
  const card   = get('color_card');
  const boton  = get('color_boton');

  // Detectar si el header es oscuro para elegir color de texto
  const headerEsOscuro = esColorOscuro(header);
  const textoHeader    = headerEsOscuro ? '#ffffff' : texto;
  const textoBoton     = esColorOscuro(boton) ? '#ffffff' : '#000000';

  const ph = document.getElementById('prev-header');
  const pb = document.getElementById('prev-body');
  if (ph) ph.style.background = header;
  if (pb) pb.style.background = fondo;

  const pt = document.getElementById('prev-titulo');
  if (pt) pt.style.color = textoHeader;

  const pbtn = document.getElementById('prev-btn');
  if (pbtn) { pbtn.style.background = boton; pbtn.style.color = textoBoton; }

  ['prev-card1','prev-card2'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.style.background = card;
  });

  const pn = document.getElementById('prev-nombre');
  const ps = document.getElementById('prev-svc');
  if (pn) pn.style.color = texto;
  if (ps) ps.style.color = texto;

  const pe = document.getElementById('prev-espec');
  const pp = document.getElementById('prev-precio');
  if (pe) pe.style.color = acento;
  if (pp) pp.style.color = acento;

  // Sync hex inputs
  const campos = ['color_fondo','color_header','color_acento','color_texto','color_card','color_boton'];
  campos.forEach(c => {
    const picker = document.getElementById(c);
    const hex    = document.getElementById(c + '_hex');
    if (picker && hex && hex !== document.activeElement) hex.value = picker.value;
  });
}

function esColorOscuro(hex) {
  const r = parseInt(hex.slice(1,3),16);
  const g = parseInt(hex.slice(3,5),16);
  const b = parseInt(hex.slice(5,7),16);
  return (r*299 + g*587 + b*114) / 1000 < 128;
}

// ── Colores: aplicar preset ───────────────────────────────────
function aplicarPreset(colores) {
  Object.entries(colores).forEach(([campo, valor]) => {
    const picker = document.getElementById(campo);
    const hex    = document.getElementById(campo + '_hex');
    if (picker) picker.value = valor;
    if (hex)    hex.value    = valor;
  });
  actualizarPreview();
}

// ── Colores: resetear a defaults ──────────────────────────────
function resetearColores() {
  const defaults = {
    color_fondo:  '#ffffff',
    color_header: '#ffffff',
    color_acento: '#b07d3a',
    color_texto:  '#1d1d1f',
    color_card:   '#ffffff',
    color_boton:  '#1d1d1f',
  };
  aplicarPreset(defaults);
}

// Inicializar preview al cargar la página
document.addEventListener('DOMContentLoaded', function() {
  if (document.getElementById('color_fondo')) {
    actualizarPreview();
  }
});

// ── Tabs ──────────────────────────────────────────────────────
function cambiarTab(id, btn) {
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  const pane = document.getElementById('tab-' + id);
  if (pane) pane.classList.add('active');
  btn.classList.add('active');
}

// ── Indicador de fortaleza de contraseña ─────────────────────
const passNueva = document.getElementById('passNueva');
if (passNueva) {
  passNueva.addEventListener('input', function () {
    const val = this.value;
    const box = document.getElementById('passStrength');
    const bar = document.getElementById('strengthBar');
    const lbl = document.getElementById('strengthLabel');
    if (!val) { box.style.display = 'none'; return; }
    box.style.display = 'block';

    let score = 0;
    if (val.length >= 8)              score++;
    if (/[A-Z]/.test(val))           score++;
    if (/[0-9]/.test(val))           score++;
    if (/[^A-Za-z0-9]/.test(val))   score++;

    const config = [
      { w: '25%', bg: 'var(--red)',    txt: 'Muy débil'  },
      { w: '50%', bg: 'var(--orange)', txt: 'Débil'      },
      { w: '75%', bg: 'var(--accent)', txt: 'Buena'      },
      { w: '100%',bg: 'var(--green)',  txt: 'Muy fuerte' },
    ];
    const c = config[score - 1] || config[0];
    bar.style.width      = c.w;
    bar.style.background = c.bg;
    lbl.textContent      = c.txt;
    lbl.style.color      = c.bg;
  });
}

// ── Confirmar contraseña en tiempo real ───────────────────────
const passConf = document.getElementById('passConf');
if (passConf && passNueva) {
  passConf.addEventListener('input', function () {
    this.style.borderColor = this.value === passNueva.value
      ? 'var(--green)'
      : 'var(--red)';
  });
}

// ── Preview de imágenes en tiempo real ───────────────────────
function previewLoginImagen() {
  const url     = document.getElementById('loginImagenInput')?.value.trim();
  const preview = document.getElementById('previewLogin');
  const img     = document.getElementById('previewLoginImg');
  if (!preview || !img) return;
  if (url) {
    img.src = url;
    preview.style.display = 'block';
    img.onerror = () => { preview.style.display = 'none'; };
  } else {
    preview.style.display = 'none';
  }
}

function previewImagen(inputId, previewId) {
  const url     = document.getElementById(inputId).value.trim();
  const preview = document.getElementById(previewId);
  if (!preview) return;
  if (url) {
    preview.style.display = 'block';
    const img = preview.querySelector('img');
    if (img) img.src = url;
  } else {
    preview.style.display = 'none';
  }
}

function previewFotoBarbero(barberoId) {
  const input  = document.getElementById('foto-input-' + barberoId);
  const imgEl  = document.getElementById('avatar-img-' + barberoId);
  const iconEl = document.getElementById('avatar-icon-' + barberoId);
  if (!input) return;
  const url = input.value.trim();
  if (url && imgEl) {
    imgEl.src = url;
    imgEl.style.display = 'block';
    if (iconEl) iconEl.style.display = 'none';
  } else if (iconEl) {
    if (imgEl) imgEl.style.display = 'none';
    iconEl.style.display = 'flex';
  }
}

// ── Cerrar modal con click fuera ─────────────────────────────
document.querySelectorAll('.modal-overlay').forEach(function(o) {
  o.addEventListener('click', function(e) {
    if (e.target === o) o.style.display = 'none';
  });
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape')
    document.querySelectorAll('.modal-overlay').forEach(o => o.style.display = 'none');
});

// ── Abrir tab correcto si viene desde un mensaje de error ────
<?php if ($error): ?>
// Mantener el tab activo según la acción que falló
const accionFallida = '<?php echo addslashes($_POST['action'] ?? ''); ?>';
const tabMap = {
  'barberia':       'barberia',
  'mi_perfil':      'cuenta',
  'cambiar_pass':   'seguridad',
  'crear_usuario':  'usuarios',
  'foto_barbero':   'imagenes',
  'barberia_banner':'imagenes',
  'apariencia':     'apariencia',
};
if (accionFallida && tabMap[accionFallida]) {
  const tabTarget = document.getElementById('tab-' + tabMap[accionFallida]);
  const btnTarget = document.querySelector(`.tab-btn[onclick*="${tabMap[accionFallida]}"]`);
  if (tabTarget && btnTarget) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    tabTarget.classList.add('active');
    btnTarget.classList.add('active');
  }
  if (accionFallida === 'crear_usuario') {
    document.getElementById('modalUsuario').style.display = 'flex';
  }
}
<?php endif; ?>
</script>
</body>
</html>