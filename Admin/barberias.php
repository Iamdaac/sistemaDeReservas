<?php
// Admin/barberias.php — Super Admin gestiona barberías y genera links
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/includes/config_helper.php';

// URL base del portal de usuarios (ajusta a tu dominio)
// URLs leídas desde config_sistema.php
// URL base del panel de barberos


$msg   = '';
$error = '';

// ── Crear barbería ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'crear') {
    $nombre   = trim($_POST['nombre']   ?? '');
    $slug     = trim($_POST['slug']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $dir      = trim($_POST['direccion']?? '');
    $plan     = $_POST['plan']          ?? 'basico';
    $vence    = $_POST['fecha_vencimiento'] ?? '';
    $pass     = trim($_POST['password'] ?? '');

    // Normalizar slug
    $slug = strtolower(preg_replace('/[^a-z0-9\-]/', '-', $slug));
    // Validar que el plan exista en la BD
    $plan_existe = $conn->prepare("SELECT COUNT(*) FROM planes WHERE slug=:s AND activo=1");
    $plan_existe->execute([':s' => $plan]);
    if (!$plan_existe->fetchColumn()) { $plan = 'estandar'; } // fallback al primer plan

    if (!$nombre || !$slug || !$email || !$pass) {
        $error = 'Completa todos los campos obligatorios.';
    } else {
        try {
            $conn->beginTransaction();
            $conn->prepare(
                "INSERT INTO barberias (nombre,slug,email,telefono,direccion,[plan],estado,fecha_vencimiento)
                 VALUES (:n,:s,:e,:t,:d,:p,'activo',:v)"
            )->execute([':n'=>$nombre,':s'=>$slug,':e'=>$email,':t'=>$telefono,':d'=>$dir,':p'=>$plan,':v'=>$vence?:null]);

            $barberia_id = $conn->lastInsertId();

            // Crear usuario admin de esa barbería
            $conn->prepare(
                "INSERT INTO usuarios_admin (barberia_id,nombre,email,password_hash,rol)
                 VALUES (:bid,:nom,:email,:hash,'admin_barberia')"
            )->execute([
                ':bid'   => $barberia_id,
                ':nom'   => $nombre . ' Admin',
                ':email' => $email,
                ':hash'  => password_hash($pass, PASSWORD_BCRYPT),
            ]);

            $conn->commit();
            $msg = "Barbería <strong>" . htmlspecialchars($nombre) . "</strong> creada. ID: <strong>#$barberia_id</strong>";
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// ── Toggle estado ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $id     = (int)$_POST['id'];
    $estado = ($_POST['estado'] ?? '') === 'activo' ? 'inactivo' : 'activo';
    $conn->prepare("UPDATE barberias SET estado = :e WHERE id = :id")->execute([':e'=>$estado,':id'=>$id]);
    header('Location: barberias.php'); exit;
}

// ── Eliminar ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'eliminar') {
    $id = (int)$_POST['id'];
    $conn->prepare("DELETE FROM barberias WHERE id = :id")->execute([':id'=>$id]);
    header('Location: barberias.php'); exit;
}

// ── Listar ───────────────────────────────────────────────────
$filtro_plan   = $_GET['plan']   ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$busqueda      = trim($_GET['q'] ?? '');

$where  = ['1=1'];
$params = [];
if ($filtro_plan)   { $where[] = 'b.[plan] = :plan';    $params[':plan']   = $filtro_plan; }
if ($filtro_estado) { $where[] = 'b.estado = :estado'; $params[':estado'] = $filtro_estado; }
if ($busqueda)      { $where[] = '(b.nombre LIKE :q OR b.email LIKE :q OR b.slug LIKE :q)';
                      $params[':q'] = "%$busqueda%"; }

$barberias = $conn->prepare(
    "SELECT b.*,
     (SELECT COUNT(*) FROM reservas r WHERE r.barberia_id = b.id) as total_reservas,
     (SELECT COUNT(*) FROM barberos ba WHERE ba.barberia_id = b.id AND ba.estado='activo') as total_barberos
     FROM barberias b WHERE " . implode(' AND ', $where) . " ORDER BY b.fecha_registro DESC"
);
$barberias->execute($params);
$barberias = $barberias->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Barberías</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
<style>
.link-box{background:var(--bg2,#f5f5f8);border-radius:8px;padding:10px 14px;font-size:12px;font-family:monospace;color:var(--accent,#7c5cfc);word-break:break-all;margin-top:4px;}
.btn-copy{background:none;border:1px solid var(--accent,#7c5cfc);color:var(--accent,#7c5cfc);border-radius:6px;padding:4px 10px;font-size:11px;cursor:pointer;margin-top:6px;}
.btn-copy:hover{background:var(--accent,#7c5cfc);color:#fff;}
.links-panel{background:#fff;border-radius:12px;padding:20px;border:1px solid #e8e8f0;margin-bottom:24px;}
.links-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <!-- Filtros -->
    <form method="GET" class="filter-bar">
      <div class="search-box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Buscar por nombre, email, slug..." value="<?php echo htmlspecialchars($busqueda); ?>">
      </div>
      <select name="plan" class="filter-select" onchange="this.form.submit()">
        <option value="">Todos los planes</option>
        <?php foreach ($PLANES as $slug => $pl_item): ?>
        <option value="<?php echo $slug; ?>" <?php echo $filtro_plan===$slug?'selected':''; ?>>
          <?php echo htmlspecialchars($pl_item['nombre']); ?>
        </option>
        <?php endforeach; ?>
      </select>
      <select name="estado" class="filter-select" onchange="this.form.submit()">
        <option value="">Todos los estados</option>
        <option value="activo"    <?php echo $filtro_estado==='activo'   ?'selected':''; ?>>Activo</option>
        <option value="inactivo"  <?php echo $filtro_estado==='inactivo' ?'selected':''; ?>>Inactivo</option>
        <option value="suspendido"<?php echo $filtro_estado==='suspendido'?'selected':''; ?>>Suspendido</option>
      </select>
      <button type="submit" class="btn-new"><i class="fas fa-magnifying-glass"></i> Buscar</button>
      <button type="button" class="btn-new" onclick="openModal('modalNueva')"><i class="fas fa-plus"></i> Nueva</button>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th><th>Barbería</th><th>Contacto</th><th>Plan</th>
              <th>Barberos</th><th>Reservas</th><th>Vencimiento</th>
              <th>Estado</th><th>Links</th><th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($barberias as $b):
              
              // plan labels read dynamically below
              $ec = ['activo'=>'badge-active','inactivo'=>'badge-inactive','suspendido'=>'badge-suspend'];
              $link_user   = $USER_PORTAL_URL . '?b=' . urlencode($b['slug']);
              $link_barbero= $BARBERO_PANEL_URL . '?b=' . urlencode($b['slug']);
            ?>
            <tr>
              <td class="text-muted text-sm">#<?php echo $b['id']; ?></td>
              <td>
                <div class="fw6"><?php echo htmlspecialchars($b['nombre']); ?></div>
                <div class="text-sm text-muted"><?php echo htmlspecialchars($b['slug']); ?></div>
              </td>
              <td>
                <div class="text-sm"><?php echo htmlspecialchars($b['email']); ?></div>
                <div class="text-sm text-muted"><?php echo htmlspecialchars($b['telefono']); ?></div>
              </td>
              <td><span class="badge badge-conf"><?php echo htmlspecialchars($PLANES[$b['plan']]['nombre'] ?? ucfirst($b['plan'])); ?></span></td>
              <td><?php echo $b['total_barberos']; ?></td>
              <td><?php echo $b['total_reservas']; ?></td>
              <td class="text-sm"><?php echo $b['fecha_vencimiento'] ? date('d/m/Y', strtotime($b['fecha_vencimiento'])) : '—'; ?></td>
              <td><span class="badge <?php echo $ec[$b['estado']]??''; ?>"><span class="dot"></span> <?php echo ucfirst($b['estado']); ?></span></td>
              <td>
                <!-- Botón para ver links de esta barbería -->
                <button class="btn-icon" title="Ver links" onclick="toggleLinks('links-<?php echo $b['id']; ?>')">
                  <i class="fas fa-link"></i>
                </button>
              </td>
              <td>
                <div class="actions">
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                    <input type="hidden" name="estado" value="<?php echo $b['estado']; ?>">
                    <label class="toggle">
                      <input type="checkbox" <?php echo $b['estado']==='activo'?'checked':''; ?> onchange="this.form.submit()">
                      <span class="toggle-slider"></span>
                    </label>
                  </form>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta barbería y todos sus datos?')">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                    <button type="submit" class="btn-icon danger" title="Eliminar"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <!-- Fila expandible con links -->
            <tr id="links-<?php echo $b['id']; ?>" style="display:none;">
              <td colspan="10">
                <div class="links-panel">
                  <div class="fw6" style="margin-bottom:12px;"><i class="fas fa-link" style="color:var(--accent);margin-right:6px;"></i>Links de acceso — <?php echo htmlspecialchars($b['nombre']); ?></div>
                  <div class="links-grid">
                    <div>
                      <div class="text-sm fw6 text-muted">🔗 Portal de Clientes (reservas)</div>
                      <div class="link-box" id="link-user-<?php echo $b['id']; ?>"><?php echo $link_user; ?></div>
                      <button class="btn-copy" onclick="copyLink('link-user-<?php echo $b['id']; ?>')"><i class="fas fa-copy"></i> Copiar</button>
                    </div>
                    <div>
                      <div class="text-sm fw6 text-muted">✂️ Panel Barberos (gestión)</div>
                      <div class="link-box" id="link-barbero-<?php echo $b['id']; ?>"><?php echo $link_barbero; ?></div>
                      <button class="btn-copy" onclick="copyLink('link-barbero-<?php echo $b['id']; ?>')"><i class="fas fa-copy"></i> Copiar</button>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($barberias)): ?>
            <tr><td colspan="10" class="empty-row">No se encontraron barberías.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal nueva barbería -->
<div class="modal-overlay" id="modalNueva">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Nueva Barbería</span>
      <button class="modal-close" onclick="closeModal('modalNueva')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Nombre *</label>
            <input class="form-input" type="text" name="nombre" placeholder="Barber King" required oninput="autoSlug(this.value)">
          </div>
          <div class="form-group">
            <label class="form-label">Slug (URL) *</label>
            <input class="form-input" type="text" name="slug" id="slugInput" placeholder="barber-king" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Email admin *</label>
            <input class="form-input" type="email" name="email" placeholder="admin@barberia.com" required>
          </div>
          <div class="form-group">
            <label class="form-label">Teléfono</label>
            <input class="form-input" type="tel" name="telefono" placeholder="+507 6000-0000">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Dirección</label>
          <input class="form-input" type="text" name="direccion" placeholder="Panama City, Bella Vista">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Plan</label>
            <select class="form-select" name="plan">
              <?php echo planesOptions($PLANES, 'estandar'); ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Vencimiento del plan</label>
            <input class="form-input" type="date" name="fecha_vencimiento">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Contraseña del admin *</label>
          <input class="form-input" type="password" name="password" placeholder="Mínimo 8 caracteres" required>
        </div>
        <!-- Preview del link -->
        <div class="form-group">
          <label class="form-label">Preview de links</label>
          <div class="link-box" id="previewLink"><?php echo $USER_PORTAL_URL; ?>?b=<span id="previewSlug">...</span></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalNueva')">Cancelar</button>
        <button type="submit" class="btn-primary">Crear Barbería</button>
      </div>
    </form>
  </div>
</div>

<script src="js/admin.js"></script>
<script>
function autoSlug(v) {
    const s = v.toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9\-]/g,'');
    document.getElementById('slugInput').value = s;
    document.getElementById('previewSlug').textContent = s || '...';
}
function toggleLinks(id) {
    const row = document.getElementById(id);
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}
function copyLink(id) {
    const text = document.getElementById(id).textContent;
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.querySelector(`[onclick="copyLink('${id}')"]`);
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Copiado';
        setTimeout(() => btn.innerHTML = orig, 1500);
    });
}
</script>
</body>
</html>
