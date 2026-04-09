<?php
// BarberoPanel/calendario.php — Calendario de reservas
require_once __DIR__ . '/includes/auth.php';

// Mes y año a mostrar
$mes  = (int)($_GET['mes']  ?? date('n'));
$anio = (int)($_GET['anio'] ?? date('Y'));

// Limitar rango razonable
if ($mes < 1)  { $mes = 12; $anio--; }
if ($mes > 12) { $mes = 1;  $anio++; }

$primer_dia   = mktime(0, 0, 0, $mes, 1, $anio);
$ultimo_dia   = mktime(0, 0, 0, $mes + 1, 0, $anio);
$dias_en_mes  = (int)date('t', $primer_dia);
$dia_semana_inicio = (int)date('w', $primer_dia); // 0=Dom, 1=Lun...

$mes_nombre = [
    1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',
    5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',
    9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'
][$mes];

// Fechas de navegación
$mes_ant  = $mes - 1 ?: 12;
$anio_ant = $mes === 1 ? $anio - 1 : $anio;
$mes_sig  = $mes % 12 + 1;
$anio_sig = $mes === 12 ? $anio + 1 : $anio;

// Traer TODAS las reservas del mes para esta barbería
$where_barbero = '';
$params = [
    ':bid'   => $barberia_id,
    ':desde' => "$anio-" . str_pad($mes, 2, '0', STR_PAD_LEFT) . "-01",
    ':hasta' => date('Y-m-d', $ultimo_dia),
];

if ($barbero_rol === 'barbero') {
    $where_barbero = " AND r.barbero = :bnombre";
    $params[':bnombre'] = $barbero_nombre;
}

$stmt = $conn->prepare(
    "SELECT r.id, r.nombre, r.correo, r.telefono, r.servicio,
            r.barbero, r.fecha, r.hora, r.estado, r.notas
     FROM reservas r
     WHERE r.barberia_id = :bid
       AND r.fecha BETWEEN :desde AND :hasta
       AND r.estado != 'cancelada'
       $where_barbero
     ORDER BY r.fecha ASC, r.hora ASC"
);
$stmt->execute($params);
$reservas_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar por día
$reservas_por_dia = [];
foreach ($reservas_raw as $r) {
    $dia = (int)date('j', strtotime($r['fecha']));
    $reservas_por_dia[$dia][] = $r;
}

// Stats del mes
$total_mes       = count($reservas_raw);
$confirmadas_mes = count(array_filter($reservas_raw, fn($r) => $r['estado'] === 'confirmada'));
$pendientes_mes  = count(array_filter($reservas_raw, fn($r) => $r['estado'] === 'pendiente'));
$completadas_mes = count(array_filter($reservas_raw, fn($r) => $r['estado'] === 'completada'));

$hoy_d = (int)date('j');
$hoy_m = (int)date('n');
$hoy_a = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($barberia_nombre); ?> · Calendario</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/panel.css">
<style>
/* ── Calendario ─────────────────────────────────────────── */
.cal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}
.cal-nav {
    display: flex;
    align-items: center;
    gap: 16px;
}
.cal-nav a {
    width: 36px; height: 36px;
    border-radius: 8px;
    background: var(--bg3);
    border: 1px solid var(--border);
    color: var(--text2);
    display: flex; align-items: center; justify-content: center;
    text-decoration: none;
    font-size: 14px;
    transition: all .2s;
}
.cal-nav a:hover { background: var(--accent); color: var(--bg); border-color: var(--accent); }
.cal-mes-titulo {
    font-family: 'Syne', sans-serif;
    font-size: 22px;
    font-weight: 800;
    color: var(--text);
    min-width: 220px;
    text-align: center;
}
.cal-hoy-btn {
    background: var(--bg3);
    border: 1px solid var(--border);
    color: var(--text2);
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    text-decoration: none;
    transition: all .2s;
}
.cal-hoy-btn:hover { background: var(--accent); color: var(--bg); border-color: var(--accent); }

/* Grid del calendario */
.cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: var(--border);
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
}
.cal-dow {
    background: var(--bg2);
    padding: 10px;
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    color: var(--text3);
    text-transform: uppercase;
    letter-spacing: .06em;
}
.cal-cell {
    background: var(--card);
    min-height: 110px;
    padding: 8px;
    position: relative;
    cursor: pointer;
    transition: background .15s;
}
.cal-cell:hover { background: var(--bg3); }
.cal-cell.vacio { background: var(--bg2); cursor: default; }
.cal-cell.hoy { background: rgba(200,169,110,.08); }
.cal-cell.hoy .cal-num { color: var(--accent); }
.cal-num {
    font-family: 'Syne', sans-serif;
    font-size: 14px;
    font-weight: 700;
    color: var(--text2);
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.cal-num-hoy {
    background: var(--accent);
    color: var(--bg);
    width: 24px; height: 24px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px;
}
.cal-count {
    font-size: 10px;
    color: var(--text3);
}
.cal-chips { display: flex; flex-direction: column; gap: 3px; }
.cal-chip {
    border-radius: 4px;
    padding: 3px 6px;
    font-size: 10px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: pointer;
    transition: opacity .2s;
}
.cal-chip:hover { opacity: .8; }
.cal-chip.pendiente  { background: rgba(224,154,60,.2);  color: var(--orange); }
.cal-chip.confirmada { background: rgba(92,138,224,.2);  color: var(--blue); }
.cal-chip.completada { background: rgba(76,175,138,.2);  color: var(--green); }
.cal-chip.mas {
    background: var(--bg3);
    color: var(--text3);
    text-align: center;
}

/* Stats rápidas */
.cal-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 24px;
}
.cal-stat {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.cal-stat-icon {
    width: 36px; height: 36px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.cal-stat-icon.gold   { background: rgba(200,169,110,.15); color: var(--gold); }
.cal-stat-icon.blue   { background: rgba(92,138,224,.15);  color: var(--blue); }
.cal-stat-icon.orange { background: rgba(224,154,60,.15);  color: var(--orange); }
.cal-stat-icon.green  { background: rgba(76,175,138,.15);  color: var(--green); }
.cal-stat-val { font-family: 'Syne', sans-serif; font-size: 22px; font-weight: 800; }
.cal-stat-label { font-size: 11px; color: var(--text3); margin-top: 1px; }

/* ── Modal detalle ──────────────────────────────────────── */
.modal-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,.6);
    z-index: 300;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.modal-overlay.open { display: flex; }
.modal-box {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    width: 100%;
    max-width: 560px;
    max-height: 85vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
}
.modal-head-title {
    font-family: 'Syne', sans-serif;
    font-size: 17px;
    font-weight: 800;
}
.modal-close-btn {
    background: none; border: none;
    color: var(--text3); font-size: 20px;
    cursor: pointer; padding: 4px;
    transition: color .2s;
}
.modal-close-btn:hover { color: var(--text); }
.modal-body-scroll {
    overflow-y: auto;
    flex: 1;
    padding: 20px 24px;
}
.reserva-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 12px;
    position: relative;
}
.reserva-card:last-child { margin-bottom: 0; }
.reserva-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}
.reserva-hora {
    font-family: 'Syne', sans-serif;
    font-size: 20px;
    font-weight: 800;
    color: var(--accent);
}
.reserva-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 10px; }
.reserva-field { font-size: 12px; }
.reserva-field-label { color: var(--text3); margin-bottom: 2px; }
.reserva-field-value { color: var(--text); font-weight: 600; }
.reserva-field.full { grid-column: 1 / -1; }
.reserva-actions { display: flex; gap: 8px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border); }
.btn-estado {
    flex: 1;
    padding: 7px;
    border-radius: 7px;
    border: none;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: opacity .2s;
}
.btn-estado:hover { opacity: .8; }
.btn-confirmar  { background: rgba(92,138,224,.2);  color: var(--blue); }
.btn-completar  { background: rgba(76,175,138,.2);  color: var(--green); }
.btn-cancelar   { background: rgba(224,92,92,.2);   color: var(--red); }
.empty-mes {
    text-align: center;
    padding: 40px;
    color: var(--text3);
}
.empty-mes i { font-size: 36px; margin-bottom: 12px; display: block; }

/* Leyenda */
.leyenda {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 16px;
    flex-wrap: wrap;
}
.leyenda-item {
    display: flex; align-items: center; gap: 6px;
    font-size: 12px; color: var(--text3);
}
.leyenda-dot {
    width: 10px; height: 10px;
    border-radius: 3px;
}

@media (max-width: 700px) {
    .cal-stats { grid-template-columns: repeat(2, 1fr); }
    .cal-cell  { min-height: 70px; }
    .cal-chip  { display: none; }
    .cal-count { font-size: 11px; }
    .reserva-fields { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main">
  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <div class="page">

    <!-- Stats del mes -->
    <div class="cal-stats">
      <div class="cal-stat">
        <div class="cal-stat-icon gold"><i class="fas fa-calendar-check"></i></div>
        <div>
          <div class="cal-stat-val"><?php echo $total_mes; ?></div>
          <div class="cal-stat-label">Total del mes</div>
        </div>
      </div>
      <div class="cal-stat">
        <div class="cal-stat-icon orange"><i class="fas fa-clock"></i></div>
        <div>
          <div class="cal-stat-val"><?php echo $pendientes_mes; ?></div>
          <div class="cal-stat-label">Pendientes</div>
        </div>
      </div>
      <div class="cal-stat">
        <div class="cal-stat-icon blue"><i class="fas fa-circle-check"></i></div>
        <div>
          <div class="cal-stat-val"><?php echo $confirmadas_mes; ?></div>
          <div class="cal-stat-label">Confirmadas</div>
        </div>
      </div>
      <div class="cal-stat">
        <div class="cal-stat-icon green"><i class="fas fa-check-double"></i></div>
        <div>
          <div class="cal-stat-val"><?php echo $completadas_mes; ?></div>
          <div class="cal-stat-label">Completadas</div>
        </div>
      </div>
    </div>

    <!-- Cabecera de navegación -->
    <div class="cal-header">
      <div class="cal-nav">
        <a href="?mes=<?php echo $mes_ant; ?>&anio=<?php echo $anio_ant; ?>&b=<?php echo urlencode($barberia_slug); ?>">
          <i class="fas fa-chevron-left"></i>
        </a>
        <span class="cal-mes-titulo"><?php echo "$mes_nombre $anio"; ?></span>
        <a href="?mes=<?php echo $mes_sig; ?>&anio=<?php echo $anio_sig; ?>&b=<?php echo urlencode($barberia_slug); ?>">
          <i class="fas fa-chevron-right"></i>
        </a>
      </div>
      <a href="?b=<?php echo urlencode($barberia_slug); ?>" class="cal-hoy-btn">
        <i class="fas fa-circle-dot" style="margin-right:6px;"></i>Hoy
      </a>
    </div>

    <!-- Grid del calendario -->
    <div class="cal-grid">
      <!-- Días de la semana -->
      <?php foreach (['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'] as $d): ?>
      <div class="cal-dow"><?php echo $d; ?></div>
      <?php endforeach; ?>

      <!-- Celdas vacías antes del primer día -->
      <?php for ($i = 0; $i < $dia_semana_inicio; $i++): ?>
      <div class="cal-cell vacio"></div>
      <?php endfor; ?>

      <!-- Días del mes -->
      <?php for ($dia = 1; $dia <= $dias_en_mes; $dia++):
        $es_hoy = ($dia === $hoy_d && $mes === $hoy_m && $anio === $hoy_a);
        $reservas_dia = $reservas_por_dia[$dia] ?? [];
        $total_dia = count($reservas_dia);
        $max_chips = 3;
      ?>
      <div class="cal-cell <?php echo $es_hoy ? 'hoy' : ''; ?>"
           onclick="<?php echo $total_dia > 0 ? "abrirDia($dia)" : ''; ?>"
           style="<?php echo $total_dia === 0 ? 'cursor:default;' : ''; ?>">

        <div class="cal-num">
          <?php if ($es_hoy): ?>
            <span class="cal-num-hoy"><?php echo $dia; ?></span>
          <?php else: ?>
            <span><?php echo $dia; ?></span>
          <?php endif; ?>
          <?php if ($total_dia > 0): ?>
            <span class="cal-count"><?php echo $total_dia; ?> cita<?php echo $total_dia > 1 ? 's' : ''; ?></span>
          <?php endif; ?>
        </div>

        <div class="cal-chips">
          <?php foreach (array_slice($reservas_dia, 0, $max_chips) as $r): ?>
          <div class="cal-chip <?php echo $r['estado']; ?>" title="<?php echo htmlspecialchars($r['nombre']); ?>">
            <?php echo substr($r['hora'], 0, 5); ?> · <?php echo htmlspecialchars(explode(' ', $r['nombre'])[0]); ?>
          </div>
          <?php endforeach; ?>
          <?php if ($total_dia > $max_chips): ?>
          <div class="cal-chip mas">+<?php echo $total_dia - $max_chips; ?> más</div>
          <?php endif; ?>
        </div>
      </div>
      <?php endfor; ?>

      <!-- Celdas vacías al final -->
      <?php
        $total_celdas = $dia_semana_inicio + $dias_en_mes;
        $celdas_fin   = (7 - ($total_celdas % 7)) % 7;
        for ($i = 0; $i < $celdas_fin; $i++):
      ?>
      <div class="cal-cell vacio"></div>
      <?php endfor; ?>
    </div>

    <!-- Leyenda -->
    <div class="leyenda">
      <div class="leyenda-item">
        <div class="leyenda-dot" style="background:rgba(224,154,60,.4);"></div> Pendiente
      </div>
      <div class="leyenda-item">
        <div class="leyenda-dot" style="background:rgba(92,138,224,.4);"></div> Confirmada
      </div>
      <div class="leyenda-item">
        <div class="leyenda-dot" style="background:rgba(76,175,138,.4);"></div> Completada
      </div>
    </div>

  </div><!-- .page -->
</div><!-- .main -->

<!-- Modal detalle del día -->
<div class="modal-overlay" id="modalDia">
  <div class="modal-box">
    <div class="modal-head">
      <div class="modal-head-title" id="modalDiaTitulo">Citas del día</div>
      <button class="modal-close-btn" onclick="cerrarModal()">
        <i class="fas fa-xmark"></i>
      </button>
    </div>
    <div class="modal-body-scroll" id="modalDiaCuerpo">
      <!-- Se rellena con JS -->
    </div>
  </div>
</div>

<script src="js/panel.js"></script>
<script>
// Datos de reservas desde PHP → JS
const reservasPorDia = <?php
  $js_data = [];
  foreach ($reservas_por_dia as $dia => $lista) {
      $js_data[$dia] = $lista;
  }
  echo json_encode($js_data, JSON_UNESCAPED_UNICODE);
?>;

const mesesNombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
    'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

const estadoBadge = {
    pendiente:  '<span class="badge badge-pend"><span class="dot"></span>Pendiente</span>',
    confirmada: '<span class="badge badge-conf"><span class="dot"></span>Confirmada</span>',
    completada: '<span class="badge badge-active"><span class="dot"></span>Completada</span>',
    cancelada:  '<span class="badge badge-cancel"><span class="dot"></span>Cancelada</span>',
};

function abrirDia(dia) {
    const reservas = reservasPorDia[dia] || [];
    if (reservas.length === 0) return;

    const mes  = <?php echo $mes; ?>;
    const anio = <?php echo $anio; ?>;
    document.getElementById('modalDiaTitulo').textContent =
        `📅 ${dia} de ${mesesNombres[mes]} ${anio} — ${reservas.length} cita${reservas.length > 1 ? 's' : ''}`;

    let html = '';
    if (reservas.length === 0) {
        html = '<div class="empty-mes"><i class="fas fa-calendar-xmark"></i><p>No hay citas este día.</p></div>';
    } else {
        reservas.forEach(r => {
            const hora = r.hora ? r.hora.substring(0, 5) : '—';
            const notas = r.notas ? `<div class="reserva-field full">
                <div class="reserva-field-label">Notas</div>
                <div class="reserva-field-value">${escHtml(r.notas)}</div>
            </div>` : '';

            // Botones de acción según estado
            let acciones = '';
            if (r.estado === 'pendiente') {
                acciones += `<button class="btn-estado btn-confirmar"
                    onclick="cambiarEstado(${r.id}, 'confirmada')">✓ Confirmar</button>`;
            }
            if (r.estado === 'pendiente' || r.estado === 'confirmada') {
                acciones += `<button class="btn-estado btn-completar"
                    onclick="cambiarEstado(${r.id}, 'completada')">✓✓ Completar</button>`;
                acciones += `<button class="btn-estado btn-cancelar"
                    onclick="cambiarEstado(${r.id}, 'cancelada')">✗ Cancelar</button>`;
            }

            html += `
            <div class="reserva-card" id="reserva-card-${r.id}">
                <div class="reserva-card-header">
                    <span class="reserva-hora">${hora}</span>
                    ${estadoBadge[r.estado] || r.estado}
                </div>
                <div class="reserva-fields">
                    <div class="reserva-field">
                        <div class="reserva-field-label"><i class="fas fa-user" style="margin-right:4px;"></i>Cliente</div>
                        <div class="reserva-field-value">${escHtml(r.nombre)}</div>
                    </div>
                    <div class="reserva-field">
                        <div class="reserva-field-label"><i class="fas fa-phone" style="margin-right:4px;"></i>Teléfono</div>
                        <div class="reserva-field-value">
                            <a href="tel:${escHtml(r.telefono)}" style="color:var(--accent);text-decoration:none;">
                                ${escHtml(r.telefono)}
                            </a>
                        </div>
                    </div>
                    <div class="reserva-field">
                        <div class="reserva-field-label"><i class="fas fa-envelope" style="margin-right:4px;"></i>Correo</div>
                        <div class="reserva-field-value" style="font-size:11px;">${escHtml(r.correo)}</div>
                    </div>
                    <div class="reserva-field">
                        <div class="reserva-field-label"><i class="fas fa-scissors" style="margin-right:4px;"></i>Servicio</div>
                        <div class="reserva-field-value">${escHtml(r.servicio)}</div>
                    </div>
                    <div class="reserva-field full">
                        <div class="reserva-field-label"><i class="fas fa-user-tie" style="margin-right:4px;"></i>Barbero</div>
                        <div class="reserva-field-value">${escHtml(r.barbero)}</div>
                    </div>
                    ${notas}
                </div>
                ${acciones ? `<div class="reserva-actions">${acciones}</div>` : ''}
            </div>`;
        });
    }

    document.getElementById('modalDiaCuerpo').innerHTML = html;
    document.getElementById('modalDia').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function cerrarModal() {
    document.getElementById('modalDia').classList.remove('open');
    document.body.style.overflow = '';
}

// Cerrar al hacer click fuera
document.getElementById('modalDia').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});

// Cambiar estado via fetch (sin recargar)
function cambiarEstado(id, nuevoEstado) {
    const confirmar = {
        cancelada: '¿Cancelar esta reserva?',
        completada: '¿Marcar como completada?'
    };
    if (confirmar[nuevoEstado] && !confirm(confirmar[nuevoEstado])) return;

    const formData = new FormData();
    formData.append('id', id);
    formData.append('estado', nuevoEstado);
    formData.append('b', '<?php echo htmlspecialchars($barberia_slug); ?>');

    fetch('cambiar_estado.php', { method: 'POST', body: formData })
        .then(r => {
            if (r.redirected || r.ok) {
                // Actualizar la card visualmente sin recargar
                const card = document.getElementById(`reserva-card-${id}`);
                if (card) {
                    // Actualizar badge
                    const badgeEl = card.querySelector('.badge');
                    if (badgeEl && estadoBadge[nuevoEstado]) {
                        const tmp = document.createElement('div');
                        tmp.innerHTML = estadoBadge[nuevoEstado];
                        badgeEl.replaceWith(tmp.firstChild);
                    }
                    // Quitar botones de acción
                    const actEl = card.querySelector('.reserva-actions');
                    if (actEl) actEl.innerHTML = '<span style="font-size:12px;color:var(--text3);">✓ Actualizado</span>';
                }
                // Actualizar chip en el calendario
                setTimeout(() => location.reload(), 800);
            }
        })
        .catch(() => location.reload());
}

// Escape HTML
function escHtml(str) {
    if (!str) return '—';
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
</body>
</html>