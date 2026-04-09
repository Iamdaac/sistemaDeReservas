<?php
// BarberoPanel/reportes.php — Reportes y estadísticas de la barbería
require_once __DIR__ . '/includes/auth.php';

$es_admin = ($barbero_rol === 'admin_barberia');

// ── Rango de fechas seleccionado ──────────────────────────────
$rango   = $_GET['rango'] ?? '30';   // 7 | 30 | 90 | mes | anio | custom
$fecha_desde = '';
$fecha_hasta = '';
$hoy = date('Y-m-d');

switch ($rango) {
    case '7':
        $fecha_desde = date('Y-m-d', strtotime('-7 days'));
        $fecha_hasta = $hoy;
        $label_rango = 'Últimos 7 días';
        break;
    case '90':
        $fecha_desde = date('Y-m-d', strtotime('-90 days'));
        $fecha_hasta = $hoy;
        $label_rango = 'Últimos 90 días';
        break;
    case 'mes':
        $fecha_desde = date('Y-m-01');
        $fecha_hasta = date('Y-m-t');
        $label_rango = 'Este mes (' . date('F Y') . ')';
        break;
    case 'anio':
        $fecha_desde = date('Y-01-01');
        $fecha_hasta = date('Y-12-31');
        $label_rango = 'Este año (' . date('Y') . ')';
        break;
    case 'custom':
        $fecha_desde = $_GET['desde'] ?? date('Y-m-01');
        $fecha_hasta = $_GET['hasta'] ?? $hoy;
        $label_rango = 'Del ' . date('d/m/Y', strtotime($fecha_desde)) . ' al ' . date('d/m/Y', strtotime($fecha_hasta));
        break;
    default: // 30
        $rango = '30';
        $fecha_desde = date('Y-m-d', strtotime('-30 days'));
        $fecha_hasta = $hoy;
        $label_rango = 'Últimos 30 días';
}

// ── Filtro por barbero (solo admin puede ver todos) ───────────
$filtro_barbero = '';
if ($es_admin) {
    $filtro_barbero = trim($_GET['barbero'] ?? '');
} else {
    // Barbero solo ve sus propias reservas
    $filtro_barbero = $barbero_nombre;
}

// ── Params base para todas las queries ───────────────────────
$p_base = [':bid' => $barberia_id, ':desde' => $fecha_desde, ':hasta' => $fecha_hasta];
$w_barbero = '';
if ($filtro_barbero) {
    $w_barbero = " AND r.barbero = :bnom";
    $p_base[':bnom'] = $filtro_barbero;
}

// ═══════════════════════════════════════════════════════
//  BLOQUE 1 — KPIs principales del período
// ═══════════════════════════════════════════════════════
$q = $conn->prepare("
    SELECT
        COUNT(*)                                                    AS total,
        SUM(CASE WHEN estado='confirmada'  THEN 1 ELSE 0 END)      AS confirmadas,
        SUM(CASE WHEN estado='completada'  THEN 1 ELSE 0 END)      AS completadas,
        SUM(CASE WHEN estado='cancelada'   THEN 1 ELSE 0 END)      AS canceladas,
        SUM(CASE WHEN estado='pendiente'   THEN 1 ELSE 0 END)      AS pendientes
    FROM reservas r
    WHERE r.barberia_id = :bid
      AND r.fecha BETWEEN :desde AND :hasta
      $w_barbero
");
$q->execute($p_base);
$kpi = $q->fetch(PDO::FETCH_ASSOC);

$total       = (int)$kpi['total'];
$completadas = (int)$kpi['completadas'];
$canceladas  = (int)$kpi['canceladas'];
$confirmadas = (int)$kpi['confirmadas'];
$pendientes  = (int)$kpi['pendientes'];
$tasa_completadas = $total > 0 ? round(($completadas / $total) * 100, 1) : 0;
$tasa_cancelacion = $total > 0 ? round(($canceladas  / $total) * 100, 1) : 0;

// ═══════════════════════════════════════════════════════
//  BLOQUE 2 — Reservas por día (para gráfico de barras)
// ═══════════════════════════════════════════════════════
$q2 = $conn->prepare("
    SELECT CONVERT(NVARCHAR(10), r.fecha, 23) AS dia,
           COUNT(*) AS total,
           SUM(CASE WHEN estado='completada' THEN 1 ELSE 0 END) AS completadas,
           SUM(CASE WHEN estado='cancelada'  THEN 1 ELSE 0 END) AS canceladas
    FROM reservas r
    WHERE r.barberia_id = :bid
      AND r.fecha BETWEEN :desde AND :hasta
      $w_barbero
    GROUP BY r.fecha
    ORDER BY r.fecha ASC
");
$q2->execute($p_base);
$por_dia = $q2->fetchAll(PDO::FETCH_ASSOC);

// ═══════════════════════════════════════════════════════
//  BLOQUE 3 — Top servicios más reservados
// ═══════════════════════════════════════════════════════
$q3 = $conn->prepare("
    SELECT TOP 8 r.servicio, COUNT(*) AS total,
           SUM(CASE WHEN r.estado='cancelada' THEN 1 ELSE 0 END) AS canceladas
    FROM reservas r
    WHERE r.barberia_id = :bid
      AND r.fecha BETWEEN :desde AND :hasta
      $w_barbero
    GROUP BY r.servicio
    ORDER BY total DESC
");
$q3->execute($p_base);
$top_servicios = $q3->fetchAll(PDO::FETCH_ASSOC);

// ═══════════════════════════════════════════════════════
//  BLOQUE 4 — Rendimiento por barbero (solo admin)
// ═══════════════════════════════════════════════════════
$por_barbero = [];
if ($es_admin) {
    $q4 = $conn->prepare("
        SELECT r.barbero,
               COUNT(*) AS total,
               SUM(CASE WHEN estado='completada' THEN 1 ELSE 0 END) AS completadas,
               SUM(CASE WHEN estado='cancelada'  THEN 1 ELSE 0 END) AS canceladas,
               SUM(CASE WHEN estado='pendiente'  THEN 1 ELSE 0 END) AS pendientes
        FROM reservas r
        WHERE r.barberia_id = :bid
          AND r.fecha BETWEEN :desde AND :hasta
        GROUP BY r.barbero
        ORDER BY total DESC
    ");
    $q4->execute([':bid' => $barberia_id, ':desde' => $fecha_desde, ':hasta' => $fecha_hasta]);
    $por_barbero = $q4->fetchAll(PDO::FETCH_ASSOC);
}

// ═══════════════════════════════════════════════════════
//  BLOQUE 5 — Reservas por hora del día (heatmap)
// ═══════════════════════════════════════════════════════
$q5 = $conn->prepare("
    SELECT DATEPART(HOUR, r.hora) AS hora_num, COUNT(*) AS total
    FROM reservas r
    WHERE r.barberia_id = :bid
      AND r.fecha BETWEEN :desde AND :hasta
      $w_barbero
    GROUP BY DATEPART(HOUR, r.hora)
    ORDER BY hora_num ASC
");
$q5->execute($p_base);
$por_hora_raw = $q5->fetchAll(PDO::FETCH_ASSOC);
// Rellenar horas vacías (8-20)
$por_hora = [];
$hora_map = array_column($por_hora_raw, 'total', 'hora_num');
for ($h = 8; $h <= 20; $h++) {
    $por_hora[] = ['hora' => $h, 'total' => (int)($hora_map[$h] ?? 0)];
}

// ═══════════════════════════════════════════════════════
//  BLOQUE 6 — Lista de barberos (para filtro admin)
// ═══════════════════════════════════════════════════════
$lista_barberos = [];
if ($es_admin) {
    $qb = $conn->prepare("SELECT nombre FROM barberos WHERE barberia_id = :bid AND estado='activo' ORDER BY nombre");
    $qb->execute([':bid' => $barberia_id]);
    $lista_barberos = $qb->fetchAll(PDO::FETCH_COLUMN);
}

// ═══════════════════════════════════════════════════════
//  BLOQUE 7 — Día y hora pico
// ═══════════════════════════════════════════════════════
$dia_pico  = '';
$hora_pico = '';
if (!empty($por_dia)) {
    $max = array_reduce($por_dia, fn($c, $r) => $r['total'] > ($c['total'] ?? 0) ? $r : $c, []);
    $dia_pico = date('d/m/Y', strtotime($max['dia']));
}
if (!empty($por_hora)) {
    $max_h = array_reduce($por_hora, fn($c, $r) => $r['total'] > ($c['total'] ?? 0) ? $r : $c, ['total' => 0]);
    $hora_pico = $max_h['total'] > 0 ? sprintf('%02d:00', $max_h['hora']) : '—';
}

// JSON para charts
$json_dias       = json_encode(array_column($por_dia, 'dia'));
$json_totales    = json_encode(array_column($por_dia, 'total'));
$json_completadas_dia = json_encode(array_column($por_dia, 'completadas'));
$json_canceladas_dia  = json_encode(array_column($por_dia, 'canceladas'));

$json_horas      = json_encode(array_column($por_hora, 'hora'));
$json_horas_tot  = json_encode(array_column($por_hora, 'total'));

$json_svc_labels = json_encode(array_column($top_servicios, 'servicio'));
$json_svc_totals = json_encode(array_column($top_servicios, 'total'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Reportes</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/panel.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
  /* ── Reportes extras ── */
  .rango-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 24px;
  }
  .rango-btn {
    padding: 7px 16px;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--bg2);
    color: var(--text3);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all .2s;
  }
  .rango-btn:hover,
  .rango-btn.active {
    background: rgba(200,169,110,.15);
    color: var(--accent);
    border-color: var(--accent);
  }
  .rango-sep { color: var(--border); }
  .custom-range {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .custom-range input[type="date"] {
    padding: 7px 10px;
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    font-size: 13px;
    cursor: pointer;
  }
  .custom-range button {
    padding: 7px 14px;
    border-radius: 8px;
    border: none;
    background: var(--accent);
    color: var(--bg);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
  }
  .filter-barbero {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .filter-barbero select {
    padding: 7px 12px;
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    font-size: 13px;
    cursor: pointer;
  }

  .chart-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
  }
  .chart-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
  }
  .chart-title {
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 16px;
    color: var(--text2);
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .chart-wrap { position: relative; height: 220px; }

  /* Tabla rendimiento barberos */
  .perf-bar-bg {
    background: var(--bg3);
    border-radius: 4px;
    height: 6px;
    margin-top: 5px;
    overflow: hidden;
  }
  .perf-bar-fill {
    height: 6px;
    border-radius: 4px;
    background: var(--accent);
  }
  .perf-bar-fill.red { background: var(--red); }

  /* Heatmap horas */
  .heat-grid {
    display: flex;
    gap: 6px;
    align-items: flex-end;
    padding: 8px 0;
  }
  .heat-col {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
  }
  .heat-bar {
    width: 100%;
    border-radius: 4px 4px 0 0;
    background: var(--accent);
    opacity: .15;
    transition: opacity .2s, height .4s;
    min-height: 4px;
  }
  .heat-bar.active { opacity: 1; }
  .heat-label {
    font-size: 10px;
    color: var(--text3);
    white-space: nowrap;
  }
  .heat-count {
    font-size: 10px;
    color: var(--text2);
    font-weight: 600;
  }

  /* KPI extras */
  .kpi-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
  }
  .kpi-pill.green { background: rgba(76,175,138,.15); color: var(--green); }
  .kpi-pill.red   { background: rgba(224,92,92,.15);  color: var(--red);   }

  @media (max-width: 900px) {
    .chart-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <div class="page-header">
      <div>
        <h1 class="page-title">Reportes</h1>
        <p class="page-sub"><?php echo htmlspecialchars($label_rango); ?>
          <?php if ($filtro_barbero && $es_admin): ?>
            &nbsp;·&nbsp; Barbero: <strong><?php echo htmlspecialchars($filtro_barbero); ?></strong>
          <?php endif; ?>
        </p>
      </div>
    </div>

    <!-- ── Barra de filtros ─────────────────────────────── -->
    <form method="GET" id="formFiltros">
      <input type="hidden" name="b"      value="<?php echo htmlspecialchars($barberia_slug); ?>">
      <input type="hidden" name="rango"  id="inputRango"  value="<?php echo htmlspecialchars($rango); ?>">
      <input type="hidden" name="desde"  id="inputDesde"  value="<?php echo htmlspecialchars($fecha_desde); ?>">
      <input type="hidden" name="hasta"  id="inputHasta"  value="<?php echo htmlspecialchars($fecha_hasta); ?>">

      <div class="rango-bar">
        <!-- Rangos rápidos -->
        <?php
        $rangos = ['7' => '7 días', '30' => '30 días', '90' => '90 días', 'mes' => 'Este mes', 'anio' => 'Este año'];
        foreach ($rangos as $key => $lbl): ?>
        <a href="?b=<?php echo urlencode($barberia_slug); ?>&rango=<?php echo $key; ?><?php echo ($filtro_barbero && $es_admin) ? '&barbero='.urlencode($filtro_barbero) : ''; ?>"
           class="rango-btn <?php echo $rango === $key ? 'active' : ''; ?>">
          <?php echo $lbl; ?>
        </a>
        <?php endforeach; ?>

        <span class="rango-sep">|</span>

        <!-- Rango personalizado -->
        <div class="custom-range">
          <input type="date" id="pickDesde" value="<?php echo $rango==='custom' ? $fecha_desde : ''; ?>"
                 max="<?php echo $hoy; ?>">
          <span style="color:var(--text3);font-size:12px;">→</span>
          <input type="date" id="pickHasta" value="<?php echo $rango==='custom' ? $fecha_hasta : ''; ?>"
                 max="<?php echo $hoy; ?>">
          <button type="button" onclick="aplicarCustom()">Aplicar</button>
        </div>

        <?php if ($es_admin && !empty($lista_barberos)): ?>
        <div class="filter-barbero">
          <i class="fas fa-user-tie" style="color:var(--text3);font-size:13px;"></i>
          <select name="barbero" onchange="this.form.submit()">
            <option value="">Todos los barberos</option>
            <?php foreach ($lista_barberos as $nb): ?>
            <option value="<?php echo htmlspecialchars($nb); ?>"
              <?php echo $filtro_barbero === $nb ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($nb); ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
      </div>
    </form>

    <!-- ── KPIs principales ─────────────────────────────── -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-value"><?php echo $total; ?></div>
        <div class="stat-label">Total reservas</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-check-double"></i></div>
        <div class="stat-value"><?php echo $completadas; ?></div>
        <div class="stat-label">Completadas
          <span class="kpi-pill green" style="margin-left:6px;"><?php echo $tasa_completadas; ?>%</span>
        </div>
      </div>
      <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-xmark"></i></div>
        <div class="stat-value"><?php echo $canceladas; ?></div>
        <div class="stat-label">Canceladas
          <span class="kpi-pill red" style="margin-left:6px;"><?php echo $tasa_cancelacion; ?>%</span>
        </div>
      </div>
      <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-value"><?php echo $pendientes + $confirmadas; ?></div>
        <div class="stat-label">En curso</div>
      </div>
    </div>

    <!-- ── Gráficos ──────────────────────────────────────── -->
    <div class="chart-grid">

      <!-- Reservas por día -->
      <div class="chart-card" style="grid-column: span 2;">
        <div class="chart-title"><i class="fas fa-chart-bar" style="color:var(--accent);"></i> Reservas por día</div>
        <div class="chart-wrap" style="height:240px;">
          <canvas id="chartDias"></canvas>
        </div>
      </div>

      <!-- Top servicios -->
      <div class="chart-card">
        <div class="chart-title"><i class="fas fa-scissors" style="color:var(--purple);"></i> Servicios más solicitados</div>
        <div class="chart-wrap">
          <canvas id="chartServicios"></canvas>
        </div>
      </div>

      <!-- Horas pico -->
      <div class="chart-card">
        <div class="chart-title">
          <i class="fas fa-fire" style="color:var(--orange);"></i> Horas con más reservas
          <?php if ($hora_pico && $hora_pico !== '—'): ?>
            <span class="kpi-pill" style="background:rgba(224,154,60,.15);color:var(--orange);margin-left:auto;">
              Pico: <?php echo $hora_pico; ?>
            </span>
          <?php endif; ?>
        </div>
        <?php if (!empty($por_hora)): ?>
        <?php $max_hora_val = max(array_column($por_hora, 'total')) ?: 1; ?>
        <div class="heat-grid">
          <?php foreach ($por_hora as $hh): ?>
          <?php $pct = ($hh['total'] / $max_hora_val) * 100; ?>
          <div class="heat-col">
            <div class="heat-count"><?php echo $hh['total'] ?: ''; ?></div>
            <div class="heat-bar <?php echo $hh['total'] === $max_hora_val && $hh['total'] > 0 ? 'active' : ''; ?>"
                 style="height:<?php echo max(4, round($pct * 1.4)); ?>px;">
            </div>
            <div class="heat-label"><?php echo sprintf('%02d', $hh['hora']); ?>h</div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-row">Sin datos para este período.</div>
        <?php endif; ?>
      </div>

    </div>

    <!-- ── Tabla de estados por servicio ────────────────── -->
    <?php if (!empty($top_servicios)): ?>
    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header">
        <span class="panel-title">Detalle por servicio</span>
        <?php if ($dia_pico): ?>
        <span style="font-size:12px;color:var(--text3);">
          <i class="fas fa-star" style="color:var(--gold);margin-right:4px;"></i>
          Día con más reservas: <strong style="color:var(--text);"><?php echo $dia_pico; ?></strong>
        </span>
        <?php endif; ?>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Servicio</th>
              <th>Total</th>
              <th>Canceladas</th>
              <th>Efectividad</th>
              <th>Popularidad</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $max_svc = !empty($top_servicios) ? $top_servicios[0]['total'] : 1;
            foreach ($top_servicios as $svc):
              $efect = $svc['total'] > 0 ? round((($svc['total'] - $svc['canceladas']) / $svc['total']) * 100) : 0;
              $pop   = $max_svc > 0 ? round(($svc['total'] / $max_svc) * 100) : 0;
            ?>
            <tr>
              <td class="fw6"><?php echo htmlspecialchars($svc['servicio']); ?></td>
              <td><?php echo $svc['total']; ?></td>
              <td>
                <?php if ($svc['canceladas'] > 0): ?>
                <span style="color:var(--red);"><?php echo $svc['canceladas']; ?></span>
                <?php else: ?>
                <span style="color:var(--green);">0</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="kpi-pill <?php echo $efect >= 70 ? 'green' : 'red'; ?>">
                  <?php echo $efect; ?>%
                </span>
              </td>
              <td style="width:160px;">
                <div class="perf-bar-bg">
                  <div class="perf-bar-fill" style="width:<?php echo $pop; ?>%;"></div>
                </div>
                <div style="font-size:11px;color:var(--text3);margin-top:3px;"><?php echo $pop; ?>% del tope</div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- ── Rendimiento por barbero (solo admin) ─────────── -->
    <?php if ($es_admin && !empty($por_barbero)): ?>
    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header">
        <span class="panel-title">Rendimiento por barbero</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Barbero</th>
              <th>Total</th>
              <th>Completadas</th>
              <th>Canceladas</th>
              <th>Pendientes</th>
              <th>Tasa de éxito</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($por_barbero as $pb):
              $exito = $pb['total'] > 0 ? round(($pb['completadas'] / $pb['total']) * 100) : 0;
            ?>
            <tr>
              <td class="fw6">
                <i class="fas fa-user-tie" style="color:var(--accent);margin-right:6px;font-size:12px;"></i>
                <?php echo htmlspecialchars($pb['barbero']); ?>
              </td>
              <td><?php echo $pb['total']; ?></td>
              <td style="color:var(--green);"><?php echo $pb['completadas']; ?></td>
              <td style="color:<?php echo $pb['canceladas'] > 0 ? 'var(--red)' : 'var(--text3)'; ?>;">
                <?php echo $pb['canceladas']; ?>
              </td>
              <td style="color:var(--orange);"><?php echo $pb['pendientes']; ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;">
                  <div class="perf-bar-bg" style="width:80px;display:inline-block;">
                    <div class="perf-bar-fill <?php echo $exito < 50 ? 'red' : ''; ?>"
                         style="width:<?php echo $exito; ?>%;"></div>
                  </div>
                  <span style="font-size:13px;font-weight:700;color:<?php echo $exito >= 70 ? 'var(--green)' : 'var(--orange)'; ?>;">
                    <?php echo $exito; ?>%
                  </span>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Mensaje vacío -->
    <?php if ($total === 0): ?>
    <div class="panel">
      <div class="empty-row" style="padding:60px;">
        <i class="fas fa-chart-bar" style="display:block;font-size:36px;margin-bottom:12px;opacity:.2;"></i>
        No hay reservas en el período seleccionado.
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /page -->
</div><!-- /main -->

<script src="js/panel.js"></script>
<script>
// ── Datos desde PHP ───────────────────────────────────────────
const diasLabels       = <?php echo $json_dias; ?>;
const diasTotales      = <?php echo $json_totales; ?>;
const diasCompletadas  = <?php echo $json_completadas_dia; ?>;
const diasCanceladas   = <?php echo $json_canceladas_dia; ?>;
const svcLabels        = <?php echo $json_svc_labels; ?>;
const svcTotales       = <?php echo $json_svc_totals; ?>;

// ── Colores base del panel ────────────────────────────────────
const COLOR_ACCENT  = '#c8a96e';
const COLOR_GREEN   = '#4caf8a';
const COLOR_RED     = '#e05c5c';
const COLOR_BLUE    = '#5c8ae0';
const COLOR_PURPLE  = '#8c6ce0';
const COLOR_TEXT3   = '#7878a0';
const COLOR_BORDER  = '#2a2a45';
const COLOR_BG2     = '#16162a';

Chart.defaults.color          = COLOR_TEXT3;
Chart.defaults.borderColor    = COLOR_BORDER;
Chart.defaults.font.family    = 'DM Sans';

// ── Gráfico barras: reservas por día ─────────────────────────
if (diasLabels.length > 0) {
  new Chart(document.getElementById('chartDias'), {
    type: 'bar',
    data: {
      labels: diasLabels.map(d => {
        const [y,m,dia] = d.split('-');
        return `${dia}/${m}`;
      }),
      datasets: [
        {
          label: 'Completadas',
          data: diasCompletadas,
          backgroundColor: COLOR_GREEN + '99',
          borderColor: COLOR_GREEN,
          borderWidth: 1,
          borderRadius: 4,
        },
        {
          label: 'Canceladas',
          data: diasCanceladas,
          backgroundColor: COLOR_RED + '99',
          borderColor: COLOR_RED,
          borderWidth: 1,
          borderRadius: 4,
        },
        {
          label: 'Total',
          data: diasTotales,
          backgroundColor: 'transparent',
          borderColor: COLOR_ACCENT,
          borderWidth: 2,
          type: 'line',
          tension: 0.3,
          pointBackgroundColor: COLOR_ACCENT,
          pointRadius: 3,
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { labels: { boxWidth: 12, font: { size: 12 } } } },
      scales: {
        x: { grid: { color: COLOR_BORDER }, ticks: { maxTicksLimit: 20, font: { size: 11 } } },
        y: { grid: { color: COLOR_BORDER }, beginAtZero: true, ticks: { stepSize: 1 } }
      }
    }
  });
}

// ── Gráfico dona: top servicios ───────────────────────────────
if (svcLabels.length > 0) {
  const palette = [COLOR_ACCENT, COLOR_PURPLE, COLOR_BLUE, COLOR_GREEN,
                   COLOR_RED, '#e09a3c', '#5ce0d0', '#e05ca0'];
  new Chart(document.getElementById('chartServicios'), {
    type: 'doughnut',
    data: {
      labels: svcLabels,
      datasets: [{
        data: svcTotales,
        backgroundColor: palette.slice(0, svcLabels.length),
        borderColor: COLOR_BG2,
        borderWidth: 3,
        hoverOffset: 8,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '65%',
      plugins: {
        legend: { position: 'right', labels: { boxWidth: 12, font: { size: 12 }, padding: 12 } }
      }
    }
  });
}

// ── Rango personalizado ───────────────────────────────────────
function aplicarCustom() {
  const desde = document.getElementById('pickDesde').value;
  const hasta = document.getElementById('pickHasta').value;
  if (!desde || !hasta) { alert('Selecciona ambas fechas.'); return; }
  if (desde > hasta)    { alert('La fecha de inicio no puede ser mayor al fin.'); return; }
  document.getElementById('inputRango').value = 'custom';
  document.getElementById('inputDesde').value = desde;
  document.getElementById('inputHasta').value = hasta;
  document.getElementById('formFiltros').submit();
}
</script>
</body>
</html>