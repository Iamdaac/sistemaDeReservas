<?php
// Admin/planes.php — Gestión dinámica de planes de suscripción
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/includes/config_helper.php';

$msg = $error = '';

// ── Crear plan ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'crear_plan') {
    $nombre = trim($_POST['nombre']      ?? '');
    $slug   = trim($_POST['slug']        ?? '');
    $precio = (float)($_POST['precio']   ?? 0);
    $desc   = trim($_POST['descripcion'] ?? '');
    $orden  = (int)($_POST['orden']      ?? 1);

    $slug = strtolower(preg_replace('/[^a-z0-9\-_]/', '-', $slug));

    if (!$nombre || !$slug || $precio <= 0) {
        $error = 'Nombre, slug y precio son obligatorios.';
    } else {
        try {
            $conn->prepare(
                "INSERT INTO planes (nombre, slug, precio_mensual, descripcion, activo, orden)
                 VALUES (:n, :s, :p, :d, 1, :o)"
            )->execute([':n'=>$nombre,':s'=>$slug,':p'=>$precio,':d'=>$desc,':o'=>$orden]);
            $msg = "Plan <strong>" . htmlspecialchars($nombre) . "</strong> creado correctamente.";
            // Recargar planes
            header('Location: planes.php?msg=creado'); exit;
        } catch (PDOException $e) {
            $error = strpos($e->getMessage(), 'UNIQUE') !== false
                ? "Ya existe un plan con el slug \"$slug\"."
                : 'Error: ' . $e->getMessage();
        }
    }
}

// ── Editar plan ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'editar_plan') {
    $id     = (int)($_POST['id']         ?? 0);
    $nombre = trim($_POST['nombre']      ?? '');
    $precio = (float)($_POST['precio']   ?? 0);
    $desc   = trim($_POST['descripcion'] ?? '');
    $orden  = (int)($_POST['orden']      ?? 1);

    if (!$id || !$nombre || $precio <= 0) {
        $error = 'Datos inválidos.';
    } else {
        $conn->prepare(
            "UPDATE planes SET nombre=:n, precio_mensual=:p, descripcion=:d, orden=:o WHERE id=:id"
        )->execute([':n'=>$nombre,':p'=>$precio,':d'=>$desc,':o'=>$orden,':id'=>$id]);
        header('Location: planes.php?msg=editado'); exit;
    }
}

// ── Toggle activo ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_plan') {
    $id     = (int)($_POST['id']     ?? 0);
    $activo = ($_POST['activo'] ?? '0') === '1' ? 0 : 1;
    $conn->prepare("UPDATE planes SET activo=:a WHERE id=:id")->execute([':a'=>$activo,':id'=>$id]);
    header('Location: planes.php'); exit;
}

// ── Eliminar plan ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'eliminar_plan') {
    $id = (int)($_POST['id'] ?? 0);
    // Verificar que no haya barberías usando este plan
    $stmt = $conn->prepare("SELECT COUNT(*) FROM barberias WHERE [plan] = (SELECT slug FROM planes WHERE id=:id)");
    $stmt->execute([':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        $error = 'No puedes eliminar un plan que tiene barberías activas. Cambia primero sus planes.';
    } else {
        $conn->prepare("DELETE FROM planes WHERE id=:id")->execute([':id'=>$id]);
        header('Location: planes.php?msg=eliminado'); exit;
    }
}

// ── Cambiar plan de una barbería ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cambiar_plan') {
    $bid   = (int)($_POST['barberia_id'] ?? 0);
    $plan  = trim($_POST['plan']         ?? '');
    $meses = (int)($_POST['meses']       ?? 1);

    // Validar que el plan exista en la tabla
    $existe = $conn->prepare("SELECT COUNT(*) FROM planes WHERE slug=:s AND activo=1");
    $existe->execute([':s' => $plan]);
    if ($bid && $existe->fetchColumn() && $meses > 0) {
        $conn->prepare(
            "UPDATE barberias SET [plan]=:p, estado='activo',
             fecha_vencimiento=DATEADD(MONTH,:m,GETDATE()) WHERE id=:bid"
        )->execute([':p'=>$plan,':m'=>$meses,':bid'=>$bid]);
        $msg = 'Plan actualizado correctamente.';
    } else {
        $error = 'Datos inválidos.';
    }
}

// ── Suspender barbería ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'suspender') {
    $bid = (int)($_POST['barberia_id'] ?? 0);
    if ($bid) {
        $conn->prepare("UPDATE barberias SET estado='suspendido' WHERE id=:bid")->execute([':bid'=>$bid]);
        $msg = 'Barbería suspendida.';
    }
}

// Mensaje por redirect
if (isset($_GET['msg'])) {
    $msgs = ['creado'=>'Plan creado.','editado'=>'Plan actualizado.','eliminado'=>'Plan eliminado.'];
    $msg  = $msgs[$_GET['msg']] ?? '';
}

// ── Todos los planes (incluso inactivos) ──────────────────────
$todos_planes = $conn->query(
    "SELECT p.id, p.nombre, p.slug, p.precio_mensual as precio, p.descripcion, p.activo, p.orden, (SELECT COUNT(*) FROM barberias b WHERE b.[plan]=p.slug) as total_barberias FROM planes p ORDER BY p.orden ASC, p.id ASC"
)->fetchAll();

// ── MRR ───────────────────────────────────────────────────────
$mrr = 0;
foreach ($todos_planes as $p) {
    $mrr += $p['precio'] * $p['total_barberias'];
}

// ── Barberías con vencimiento próximo ─────────────────────────
$por_vencer = $conn->query(
    "SELECT b.id, b.nombre, b.email, b.[plan], b.fecha_vencimiento, b.estado
     FROM barberias b
     WHERE b.fecha_vencimiento IS NOT NULL
       AND b.fecha_vencimiento BETWEEN GETDATE() AND DATEADD(DAY,15,GETDATE())
       AND b.estado = 'activo'
     ORDER BY b.fecha_vencimiento ASC"
)->fetchAll();

// ── Todas las barberías ───────────────────────────────────────
$barberias = $conn->query(
    "SELECT b.id, b.nombre, b.email, b.[plan], b.estado, b.fecha_vencimiento,
     (SELECT COUNT(*) FROM reservas r WHERE r.barberia_id = b.id) as total_reservas
     FROM barberias b ORDER BY b.[plan] ASC, b.nombre ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trimly · Planes</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/admin.css">
<style>
.planes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;margin-bottom:28px;}
.plan-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:24px;position:relative;overflow:hidden;transition:border-color .2s;}
.plan-card.activo{border-top:3px solid var(--accent);}
.plan-card.inactivo{border-top:3px solid var(--border);opacity:.6;}
.plan-card-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:12px;}
.plan-nombre{font-family:'Syne',sans-serif;font-size:18px;font-weight:800;color:var(--accent);}
.plan-slug{font-size:11px;color:var(--text3);font-family:monospace;margin-top:2px;}
.plan-precio{font-family:'Syne',sans-serif;font-size:32px;font-weight:800;margin:8px 0;}
.plan-precio span{font-size:14px;font-weight:400;color:var(--text3);}
.plan-desc{font-size:13px;color:var(--text2);margin-bottom:14px;line-height:1.5;}
.plan-stat{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-top:1px solid var(--border);font-size:13px;}
.plan-actions{display:flex;gap:8px;margin-top:14px;}
.mrr-box{background:linear-gradient(135deg,rgba(200,169,110,.15),rgba(200,169,110,.05));
  border:1px solid rgba(200,169,110,.3);border-radius:14px;padding:20px 24px;
  display:flex;align-items:center;gap:24px;margin-bottom:28px;flex-wrap:wrap;}
.mrr-value{font-family:'Syne',sans-serif;font-size:38px;font-weight:800;color:var(--accent);}
.badge-inactivo{background:rgba(120,120,160,.15);color:var(--text3);}
.form-label{display:block;font-size:12px;font-weight:600;color:var(--text2);margin-bottom:6px;}
.form-input,.form-select-m{width:100%;background:var(--bg2);border:1px solid var(--border);
  border-radius:8px;padding:10px 13px;color:var(--text);font-size:13px;margin-bottom:14px;}
.form-input:focus{outline:none;border-color:var(--accent);}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.dias-restantes{font-size:12px;color:var(--orange);font-weight:600;}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <?php if ($msg):   ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
      <div>
        <h1 style="font-family:'Syne',sans-serif;font-size:26px;font-weight:800;">Planes</h1>
        <p class="text-sm text-muted" style="margin-top:4px;">Gestiona los planes de suscripción de Trimly</p>
      </div>
      <button class="btn-new" onclick="openModal('modalNuevoPlan')">
        <i class="fas fa-plus"></i> Nuevo Plan
      </button>
    </div>

    <!-- MRR -->
    <div class="mrr-box">
      <div>
        <div style="font-size:12px;color:var(--text3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px;">MRR Estimado</div>
        <div class="mrr-value">$<?php echo number_format($mrr, 2); ?></div>
        <div style="font-size:13px;color:var(--text3);">Ingresos mensuales recurrentes</div>
      </div>
      <div style="margin-left:auto;display:flex;gap:24px;flex-wrap:wrap;">
        <div style="text-align:center;">
          <div style="font-family:'Syne',sans-serif;font-size:28px;font-weight:800;"><?php echo count($barberias); ?></div>
          <div class="text-sm text-muted">Barberías totales</div>
        </div>
        <div style="text-align:center;">
          <div style="font-family:'Syne',sans-serif;font-size:28px;font-weight:800;"><?php echo count($todos_planes); ?></div>
          <div class="text-sm text-muted">Planes definidos</div>
        </div>
      </div>
    </div>

    <!-- Tarjetas de planes -->
    <div class="planes-grid">
      <?php foreach ($todos_planes as $p): ?>
      <div class="plan-card <?php echo $p['activo'] ? 'activo' : 'inactivo'; ?>">
        <div class="plan-card-top">
          <div>
            <div class="plan-nombre"><?php echo htmlspecialchars($p['nombre']); ?></div>
            <div class="plan-slug">slug: <?php echo htmlspecialchars($p['slug']); ?></div>
          </div>
          <span class="badge <?php echo $p['activo'] ? 'badge-active' : 'badge-inactivo'; ?>">
            <span class="dot"></span><?php echo $p['activo'] ? 'Activo' : 'Inactivo'; ?>
          </span>
        </div>

        <div class="plan-precio">
          $<?php echo number_format($p['precio'], 2); ?>
          <span>/ mes</span>
        </div>

        <?php if ($p['descripcion']): ?>
        <div class="plan-desc"><?php echo htmlspecialchars($p['descripcion']); ?></div>
        <?php endif; ?>

        <div class="plan-stat">
          <span class="text-muted">Barberías en este plan</span>
          <span class="fw6"><?php echo $p['total_barberias']; ?></span>
        </div>
        <div class="plan-stat">
          <span class="text-muted">MRR de este plan</span>
          <span class="fw6" style="color:var(--green);">$<?php echo number_format($p['precio'] * $p['total_barberias'], 2); ?></span>
        </div>
        <div class="plan-stat">
          <span class="text-muted">Orden de visualización</span>
          <span class="fw6"><?php echo $p['orden']; ?></span>
        </div>

        <div class="plan-actions">
          <!-- Editar -->
          <button class="btn-new" style="flex:1;justify-content:center;font-size:12px;padding:8px;"
                  onclick="openEditarPlan(<?php echo htmlspecialchars(json_encode($p)); ?>)">
            <i class="fas fa-pen"></i> Editar
          </button>
          <!-- Toggle activo -->
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="toggle_plan">
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <input type="hidden" name="activo" value="<?php echo $p['activo']; ?>">
            <button type="submit" class="btn-icon <?php echo $p['activo'] ? '' : 'green'; ?>"
                    title="<?php echo $p['activo'] ? 'Desactivar' : 'Activar'; ?>">
              <i class="fas <?php echo $p['activo'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
            </button>
          </form>
          <!-- Eliminar (solo si no tiene barberías) -->
          <?php if ($p['total_barberias'] == 0): ?>
          <form method="POST" style="display:inline;"
                onsubmit="return confirm('¿Eliminar el plan <?php echo htmlspecialchars($p['nombre']); ?>?')">
            <input type="hidden" name="action" value="eliminar_plan">
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <button type="submit" class="btn-icon danger" title="Eliminar">
              <i class="fas fa-trash"></i>
            </button>
          </form>
          <?php else: ?>
          <button class="btn-icon" title="No se puede eliminar: tiene barberías activas" disabled style="opacity:.4;cursor:not-allowed;">
            <i class="fas fa-trash"></i>
          </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <?php if (empty($todos_planes)): ?>
      <div style="text-align:center;padding:40px;color:var(--text3);grid-column:1/-1;">
        <i class="fas fa-layer-group" style="font-size:32px;margin-bottom:12px;display:block;"></i>
        No hay planes definidos. Crea el primero con el botón "Nuevo Plan".
      </div>
      <?php endif; ?>
    </div>

    <!-- Alertas: vencen pronto -->
    <?php if (!empty($por_vencer)): ?>
    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header">
        <span class="panel-title">⚠️ Vencen en los próximos 15 días</span>
        <span class="text-sm text-muted"><?php echo count($por_vencer); ?> barbería(s)</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Barbería</th><th>Plan</th><th>Vencimiento</th><th>Días restantes</th><th>Acción</th></tr></thead>
          <tbody>
            <?php foreach ($por_vencer as $b):
              $dias = (int)floor((strtotime($b['fecha_vencimiento']) - time()) / 86400);
              $plan_nombre = $PLANES[$b['plan']]['nombre'] ?? ucfirst($b['plan']);
            ?>
            <tr>
              <td><div class="fw6"><?php echo htmlspecialchars($b['nombre']); ?></div>
                  <div class="text-sm text-muted"><?php echo htmlspecialchars($b['email']); ?></div></td>
              <td><span class="badge badge-conf"><?php echo htmlspecialchars($plan_nombre); ?></span></td>
              <td class="text-sm"><?php echo date('d/m/Y', strtotime($b['fecha_vencimiento'])); ?></td>
              <td><span class="dias-restantes">⏰ <?php echo $dias; ?> día(s)</span></td>
              <td>
                <button class="btn-new" style="padding:6px 14px;font-size:12px;"
                        onclick="openCambiarPlan(<?php echo $b['id']; ?>, '<?php echo htmlspecialchars($b['nombre']); ?>', '<?php echo $b['plan']; ?>')">
                  <i class="fas fa-rotate"></i> Renovar
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Tabla de barberías -->
    <div class="panel">
      <div class="panel-header">
        <span class="panel-title">Barberías y sus planes</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Barbería</th><th>Plan</th><th>Estado</th><th>Vencimiento</th><th>Reservas</th><th>Acciones</th></tr></thead>
          <tbody>
            <?php foreach ($barberias as $b):
              $vencido     = $b['fecha_vencimiento'] && strtotime($b['fecha_vencimiento']) < time();
              $ec          = ['activo'=>'badge-active','inactivo'=>'badge-inactive','suspendido'=>'badge-suspend'];
              $plan_nombre = $PLANES[$b['plan']]['nombre'] ?? ucfirst($b['plan']);
            ?>
            <tr>
              <td><div class="fw6"><?php echo htmlspecialchars($b['nombre']); ?></div>
                  <div class="text-sm text-muted"><?php echo htmlspecialchars($b['email']); ?></div></td>
              <td><span class="badge badge-conf"><?php echo htmlspecialchars($plan_nombre); ?></span></td>
              <td>
                <span class="badge <?php echo $ec[$b['estado']]??''; ?>">
                  <span class="dot"></span><?php echo ucfirst($b['estado']); ?>
                </span>
                <?php if ($vencido): ?>
                  <span class="badge badge-cancel" style="margin-left:4px;">Vencido</span>
                <?php endif; ?>
              </td>
              <td class="text-sm"><?php echo $b['fecha_vencimiento'] ? date('d/m/Y', strtotime($b['fecha_vencimiento'])) : '<span class="text-muted">—</span>'; ?></td>
              <td><?php echo $b['total_reservas']; ?></td>
              <td>
                <div class="actions">
                  <button class="btn-icon" title="Cambiar plan"
                          onclick="openCambiarPlan(<?php echo $b['id']; ?>, '<?php echo htmlspecialchars($b['nombre']); ?>', '<?php echo $b['plan']; ?>')">
                    <i class="fas fa-rotate"></i>
                  </button>
                  <?php if ($b['estado'] !== 'suspendido'): ?>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('¿Suspender esta barbería?')">
                    <input type="hidden" name="action" value="suspender">
                    <input type="hidden" name="barberia_id" value="<?php echo $b['id']; ?>">
                    <button type="submit" class="btn-icon danger" title="Suspender"><i class="fas fa-ban"></i></button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($barberias)): ?>
            <tr><td colspan="6" class="empty-row">No hay barberías registradas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- Modal nuevo plan -->
<div class="modal-overlay" id="modalNuevoPlan">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">➕ Nuevo Plan</span>
      <button class="modal-close" onclick="closeModal('modalNuevoPlan')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="crear_plan">
      <div class="modal-body">
        <div class="form-row">
          <div>
            <label class="form-label">Nombre del plan *</label>
            <input class="form-input" type="text" name="nombre" placeholder="Ej: Estándar, Premium..." required>
          </div>
          <div>
            <label class="form-label">Slug (clave interna) *</label>
            <input class="form-input" type="text" name="slug" id="nuevo_slug" placeholder="ej: estandar" required>
            <div class="hint" style="font-size:11px;color:var(--text3);margin-top:-10px;">Solo letras, números y guiones</div>
          </div>
        </div>
        <div class="form-row">
          <div>
            <label class="form-label">Precio mensual ($) *</label>
            <input class="form-input" type="number" step="0.01" min="0.01" name="precio" placeholder="65.00" required>
          </div>
          <div>
            <label class="form-label">Orden de visualización</label>
            <input class="form-input" type="number" name="orden" value="1" min="1">
          </div>
        </div>
        <div>
          <label class="form-label">Descripción (opcional)</label>
          <input class="form-input" type="text" name="descripcion" placeholder="Ej: Reservas ilimitadas, panel completo...">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalNuevoPlan')">Cancelar</button>
        <button type="submit" class="btn-primary">Crear Plan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal editar plan -->
<div class="modal-overlay" id="modalEditarPlan">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Editar Plan</span>
      <button class="modal-close" onclick="closeModal('modalEditarPlan')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="editar_plan">
      <input type="hidden" name="id" id="edit_plan_id">
      <div class="modal-body">
        <div style="background:var(--bg2);border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:12px;color:var(--text3);">
          Slug: <span id="edit_plan_slug" style="font-family:monospace;color:var(--accent);"></span>
          <span style="margin-left:8px;">(no editable — es la clave interna)</span>
        </div>
        <div class="form-row">
          <div>
            <label class="form-label">Nombre del plan *</label>
            <input class="form-input" type="text" name="nombre" id="edit_plan_nombre" required>
          </div>
          <div>
            <label class="form-label">Precio mensual ($) *</label>
            <input class="form-input" type="number" step="0.01" min="0.01" name="precio" id="edit_plan_precio" required>
          </div>
        </div>
        <div class="form-row">
          <div>
            <label class="form-label">Orden</label>
            <input class="form-input" type="number" name="orden" id="edit_plan_orden" min="1">
          </div>
        </div>
        <div>
          <label class="form-label">Descripción</label>
          <input class="form-input" type="text" name="descripcion" id="edit_plan_desc">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalEditarPlan')">Cancelar</button>
        <button type="submit" class="btn-primary">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal cambiar plan de barbería -->
<div class="modal-overlay" id="modalCambiarPlan">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🔄 Cambiar / Renovar Plan</span>
      <button class="modal-close" onclick="closeModal('modalCambiarPlan')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="cambiar_plan">
      <input type="hidden" name="barberia_id" id="cp_barberia_id">
      <div class="modal-body">
        <p class="fw6" id="cp_nombre" style="color:var(--text);margin-bottom:16px;font-size:14px;"></p>
        <div class="form-row">
          <div>
            <label class="form-label">Plan</label>
            <select class="form-select-m" name="plan" id="cp_plan">
              <?php echo planesOptions($PLANES); ?>
            </select>
          </div>
          <div>
            <label class="form-label">Duración</label>
            <select class="form-select-m" name="meses">
              <option value="1">1 mes</option>
              <option value="3">3 meses</option>
              <option value="6">6 meses</option>
              <option value="12">12 meses</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('modalCambiarPlan')">Cancelar</button>
        <button type="submit" class="btn-primary">Actualizar</button>
      </div>
    </form>
  </div>
</div>

<script src="js/admin.js"></script>
<script>
// Auto-slug al escribir nombre
document.querySelector('#modalNuevoPlan [name="nombre"]').addEventListener('input', function() {
    document.getElementById('nuevo_slug').value =
        this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'')
        .replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
});

function openEditarPlan(p) {
    document.getElementById('edit_plan_id').value     = p.id;
    document.getElementById('edit_plan_slug').textContent = p.slug;
    document.getElementById('edit_plan_nombre').value = p.nombre;
    document.getElementById('edit_plan_precio').value = p.precio;
    document.getElementById('edit_plan_orden').value  = p.orden;
    document.getElementById('edit_plan_desc').value   = p.descripcion || '';
    openModal('modalEditarPlan');
}

function openCambiarPlan(id, nombre, planActual) {
    document.getElementById('cp_barberia_id').value = id;
    document.getElementById('cp_nombre').textContent = '✂️ ' + nombre;
    const sel = document.getElementById('cp_plan');
    if (sel) {
        for (let o of sel.options) { if (o.value === planActual) { o.selected = true; break; } }
    }
    openModal('modalCambiarPlan');
}
</script>
</body>
</html>
