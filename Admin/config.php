<?php
// Admin/config.php — Configuración del sistema Trimly
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';

$msg = $error = '';

// ── Guardar configuración (archivo .env o config.php externo) ─
// Como no usamos .env, guardamos en un archivo de config
$config_file = __DIR__ . '/../config_sistema.php';

// Leer config actual si existe
$cfg = [];
if (file_exists($config_file)) {
    $cfg = include $config_file;
}

// Valores por defecto
$defaults = [
    'app_nombre'        => 'Trimly',
    'app_url'           => 'http://localhost:3000',
    'user_portal_url'   => 'http://localhost:3000/User/reservas.php',
    'barbero_panel_url' => 'http://localhost:3000/BarberoPanel/login.php',
    'smtp_host'         => 'smtp.gmail.com',
    'smtp_port'         => '587',
    'smtp_user'         => '',
    'smtp_pass'         => '',
    'smtp_from_name'    => 'Trimly Reservas',
    'moneda'            => 'USD',
    'precio_basico'     => '19.99',
    'precio_pro'        => '39.99',
    'precio_premium'    => '79.99',
];

$cfg = array_merge($defaults, $cfg);

// ── Guardar cambios ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seccion = $_POST['seccion'] ?? '';

    if ($seccion === 'general') {
        $cfg['app_nombre']        = trim($_POST['app_nombre']        ?? $cfg['app_nombre']);
        $cfg['app_url']           = rtrim(trim($_POST['app_url']     ?? $cfg['app_url']), '/');
        $cfg['user_portal_url']   = rtrim(trim($_POST['user_portal_url']   ?? ''), '/');
        $cfg['barbero_panel_url'] = rtrim(trim($_POST['barbero_panel_url'] ?? ''), '/');
        $cfg['moneda']            = trim($_POST['moneda']            ?? 'USD');
    }

    if ($seccion === 'smtp') {
        $cfg['smtp_host']      = trim($_POST['smtp_host']      ?? '');
        $cfg['smtp_port']      = trim($_POST['smtp_port']      ?? '587');
        $cfg['smtp_user']      = trim($_POST['smtp_user']      ?? '');
        $cfg['smtp_from_name'] = trim($_POST['smtp_from_name'] ?? '');
        // Solo actualizar pass si se escribió algo
        if (!empty($_POST['smtp_pass'])) {
            $cfg['smtp_pass'] = trim($_POST['smtp_pass']);
        }
    }

    if ($seccion === 'precios') {
        $cfg['precio_basico']   = number_format((float)($_POST['precio_basico']   ?? 19.99), 2, '.', '');
        $cfg['precio_pro']      = number_format((float)($_POST['precio_pro']      ?? 39.99), 2, '.', '');
        $cfg['precio_premium']  = number_format((float)($_POST['precio_premium']  ?? 79.99), 2, '.', '');
    }

    // Escribir archivo de configuración
    $contenido = "<?php\n// config_sistema.php — Generado automáticamente por Trimly Admin\n// NO editar manualmente\nreturn " . var_export($cfg, true) . ";\n";

    if (file_put_contents($config_file, $contenido) !== false) {
        $msg = 'Configuración guardada correctamente.';
    } else {
        $error = 'No se pudo guardar el archivo de configuración. Verifica los permisos de escritura.';
    }
}

// ── Info del sistema ──────────────────────────────────────────
$php_version    = PHP_VERSION;
$db_version     = $conn->query("SELECT @@VERSION")->fetchColumn();
$db_version_short = preg_match('/SQL Server (\d+\.\d+\.\d+)/', $db_version, $m) ? 'SQL Server ' . $m[1] : 'SQL Server';
$total_barberias= $conn->query("SELECT COUNT(*) FROM barberias")->fetchColumn();
$total_reservas = $conn->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$total_usuarios = $conn->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$disk_free      = function_exists('disk_free_space') ? round(disk_free_space('/') / 1073741824, 1) . ' GB' : 'N/A';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Configuración</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
<style>
.config-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.section-title-big {
    font-family: 'Syne', sans-serif;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--accent);
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-size: 12px; font-weight: 600; color: var(--text2); margin-bottom: 6px; }
.form-input {
    width: 100%;
    background: var(--bg2, #0f0f1a);
    border: 1px solid var(--border, #2a2a45);
    border-radius: 8px;
    padding: 10px 13px;
    color: var(--text);
    font-size: 13px;
    transition: border-color .2s;
}
.form-input:focus { outline: none; border-color: var(--accent); }
.form-select {
    width: 100%;
    background: var(--bg2, #0f0f1a);
    border: 1px solid var(--border, #2a2a45);
    border-radius: 8px;
    padding: 10px 13px;
    color: var(--text);
    font-size: 13px;
    cursor: pointer;
}
.info-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; margin-bottom: 20px; }
.info-item {
    background: var(--bg2, #1a1a2e);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 14px;
}
.info-label { font-size: 11px; color: var(--text3); text-transform: uppercase; letter-spacing: .06em; }
.info-value { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; margin-top: 4px; }
.tab-bar { display: flex; gap: 4px; margin-bottom: 24px; border-bottom: 1px solid var(--border); padding-bottom: 0; }
.tab-btn {
    padding: 10px 18px;
    border: none;
    background: none;
    color: var(--text3);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    transition: all .2s;
}
.tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }
.tab-content { display: none; }
.tab-content.active { display: block; }
.btn-save {
    background: var(--accent);
    color: var(--bg);
    border: none;
    border-radius: 8px;
    padding: 10px 24px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 8px;
    transition: opacity .2s;
}
.btn-save:hover { opacity: .85; }
.hint { font-size: 11px; color: var(--text3); margin-top: 4px; }
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div style="margin-bottom:24px;">
      <h1 style="font-family:'Syne',sans-serif;font-size:26px;font-weight:800;">Configuración</h1>
      <p class="text-sm text-muted" style="margin-top:4px;">Ajustes generales del sistema Trimly SaaS</p>
    </div>

    <!-- Info del sistema -->
    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header"><span class="panel-title">ℹ️ Estado del sistema</span></div>
      <div style="padding:16px 20px;">
        <div class="info-grid">
          <div class="info-item">
            <div class="info-label">PHP</div>
            <div class="info-value" style="font-size:15px;"><?php echo $php_version; ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Base de datos</div>
            <div class="info-value" style="font-size:15px;"><?php echo $db_version_short; ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Espacio libre</div>
            <div class="info-value" style="font-size:15px;"><?php echo $disk_free; ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Barberías</div>
            <div class="info-value"><?php echo $total_barberias; ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Reservas totales</div>
            <div class="info-value"><?php echo $total_reservas; ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">Clientes registrados</div>
            <div class="info-value"><?php echo $total_usuarios; ?></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs de configuración -->
    <div class="panel">
      <div class="panel-header"><span class="panel-title">⚙️ Ajustes</span></div>
      <div style="padding:20px;">

        <div class="tab-bar">
          <button class="tab-btn active" onclick="showTab('general', this)">🌐 General</button>
          <button class="tab-btn" onclick="showTab('smtp', this)">📧 Email / SMTP</button>
          <button class="tab-btn" onclick="showTab('precios', this)">💰 Precios</button>
        </div>

        <!-- Tab: General -->
        <div class="tab-content active" id="tab-general">
          <form method="POST">
            <input type="hidden" name="seccion" value="general">
            <div class="config-grid">
              <div class="form-group">
                <label>Nombre del sistema</label>
                <input class="form-input" type="text" name="app_nombre" value="<?php echo htmlspecialchars($cfg['app_nombre']); ?>">
              </div>
              <div class="form-group">
                <label>Moneda</label>
                <select class="form-select" name="moneda">
                  <option value="USD" <?php echo $cfg['moneda']==='USD'?'selected':''; ?>>USD — Dólar</option>
                  <option value="PAB" <?php echo $cfg['moneda']==='PAB'?'selected':''; ?>>PAB — Balboa (Panamá)</option>
                  <option value="MXN" <?php echo $cfg['moneda']==='MXN'?'selected':''; ?>>MXN — Peso Mexicano</option>
                  <option value="COP" <?php echo $cfg['moneda']==='COP'?'selected':''; ?>>COP — Peso Colombiano</option>
                  <option value="EUR" <?php echo $cfg['moneda']==='EUR'?'selected':''; ?>>EUR — Euro</option>
                </select>
              </div>
              <div class="form-group">
                <label>URL base del sistema</label>
                <input class="form-input" type="text" name="app_url" value="<?php echo htmlspecialchars($cfg['app_url']); ?>">
                <p class="hint">Ej: https://tudominio.com</p>
              </div>
              <div class="form-group">
                <label>URL del portal de clientes</label>
                <input class="form-input" type="text" name="user_portal_url" value="<?php echo htmlspecialchars($cfg['user_portal_url']); ?>">
                <p class="hint">Ej: https://tudominio.com/User/reservas.php</p>
              </div>
              <div class="form-group">
                <label>URL del panel de barberos</label>
                <input class="form-input" type="text" name="barbero_panel_url" value="<?php echo htmlspecialchars($cfg['barbero_panel_url']); ?>">
                <p class="hint">Ej: https://tudominio.com/BarberoPanel/login.php</p>
              </div>
            </div>
            <button type="submit" class="btn-save">💾 Guardar cambios</button>
          </form>
        </div>

        <!-- Tab: SMTP -->
        <div class="tab-content" id="tab-smtp">
          <form method="POST">
            <input type="hidden" name="seccion" value="smtp">
            <div class="config-grid">
              <div class="form-group">
                <label>Servidor SMTP</label>
                <input class="form-input" type="text" name="smtp_host" value="<?php echo htmlspecialchars($cfg['smtp_host']); ?>" placeholder="smtp.gmail.com">
              </div>
              <div class="form-group">
                <label>Puerto SMTP</label>
                <input class="form-input" type="text" name="smtp_port" value="<?php echo htmlspecialchars($cfg['smtp_port']); ?>" placeholder="587">
              </div>
              <div class="form-group">
                <label>Usuario / Email</label>
                <input class="form-input" type="email" name="smtp_user" value="<?php echo htmlspecialchars($cfg['smtp_user']); ?>" placeholder="correo@gmail.com">
              </div>
              <div class="form-group">
                <label>Contraseña de aplicación</label>
                <input class="form-input" type="password" name="smtp_pass" placeholder="Dejar vacío para no cambiar">
                <p class="hint">Para Gmail usa una contraseña de aplicación, no tu contraseña normal.</p>
              </div>
              <div class="form-group">
                <label>Nombre del remitente</label>
                <input class="form-input" type="text" name="smtp_from_name" value="<?php echo htmlspecialchars($cfg['smtp_from_name']); ?>" placeholder="Trimly Reservas">
              </div>
            </div>
            <div style="background:rgba(92,138,224,.08);border:1px solid rgba(92,138,224,.2);border-radius:8px;padding:12px 14px;margin-bottom:16px;font-size:12px;color:#8ab0e8;">
              <strong>ℹ️ Nota:</strong> Estos datos se guardan en <code>config_sistema.php</code>. 
              El archivo <code>enviar_correo.php</code> debe leer esta configuración para que los cambios tengan efecto.
            </div>
            <button type="submit" class="btn-save">💾 Guardar SMTP</button>
          </form>
        </div>

        <!-- Tab: Precios -->
        <div class="tab-content" id="tab-precios">
          <div style="background:rgba(200,169,110,.08);border:1px solid rgba(200,169,110,.25);border-radius:10px;padding:20px 24px;">
            <div style="font-size:15px;font-weight:700;color:var(--accent);margin-bottom:8px;">
              <i class="fas fa-layer-group" style="margin-right:8px;"></i>Los precios ahora se gestionan en Planes
            </div>
            <p style="font-size:13px;color:var(--text2);margin-bottom:16px;line-height:1.6;">
              Puedes crear, editar y desactivar planes con sus precios directamente desde la sección <strong>Planes</strong>.
              Esto te permite agregar nuevos planes en el futuro sin tocar código.
            </p>
            <a href="planes.php" class="btn-save" style="display:inline-flex;align-items:center;gap:8px;text-decoration:none;">
              <i class="fas fa-arrow-right"></i> Ir a Planes
            </a>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<script src="js/admin.js"></script>
<script>
function showTab(id, btn) {
  document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + id).classList.add('active');
  btn.classList.add('active');
}
</script>
</body>
</html>
