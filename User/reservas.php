<?php
// User/reservas.php — Portal de reservas del cliente
require_once '../db/conexion.php';
session_start();

if (!isset($_SESSION['user'])) {
    $slug_param = isset($_GET['b']) ? '?b=' . urlencode($_GET['b']) : '';
    header('Location: ../login.php' . $slug_param);
    exit;
}

$slug = trim($_GET['b'] ?? '');
if (empty($slug)) {
    die('<div style="font-family:sans-serif;text-align:center;padding:60px;"><h2>❌ Enlace inválido</h2><p>Usa el enlace que te proporcionó tu barbería.</p></div>');
}

$stmt_b = $conn->prepare("SELECT * FROM barberias WHERE slug = :s AND estado = 'activo'");
$stmt_b->execute([':s' => $slug]);
$barberia = $stmt_b->fetch();

if (!$barberia) {
    die('<div style="font-family:sans-serif;text-align:center;padding:60px;"><h2>❌ Barbería no encontrada</h2><p>La barbería no existe o no está activa.</p></div>');
}

$barberia_id     = $barberia['id'];
$barberia_nombre = $barberia['nombre'];
$barberia_slug   = $barberia['slug'];
$barberia_banner = $barberia['banner_url']   ?? '';
$barberia_logo   = $barberia['logo_url']     ?? '';
$barberia_colores_raw = $barberia['colores_json'] ?? '';
$barberia_colores = [];
if ($barberia_colores_raw) {
    $parsed = json_decode($barberia_colores_raw, true);
    if (is_array($parsed)) $barberia_colores = $parsed;
}
// Defaults si no hay configuración
$c_defaults = [
    'color_fondo'   => '#ffffff',
    'color_header'  => '#ffffff',
    'color_acento'  => '#b07d3a',
    'color_texto'   => '#1d1d1f',
    'color_card'    => '#ffffff',
    'color_boton'   => '#1d1d1f',
];
$c = array_merge($c_defaults, $barberia_colores);

$barberos = $conn->prepare("SELECT * FROM barberos WHERE barberia_id = :bid AND estado = 'activo' ORDER BY nombre");
$barberos->execute([':bid' => $barberia_id]);
$barberos = $barberos->fetchAll(PDO::FETCH_ASSOC);

$servicios = $conn->prepare("SELECT * FROM servicios WHERE barberia_id = :bid AND activo = 1 ORDER BY precio");
$servicios->execute([':bid' => $barberia_id]);
$servicios = $servicios->fetchAll(PDO::FETCH_ASSOC);

$usar_fallback_barberos  = empty($barberos);
$usar_fallback_servicios = empty($servicios);

$user_nombre    = $_SESSION['user_nombre']    ?? 'Usuario';
$user_email     = $_SESSION['user_email']     ?? '';
$user_google_id = $_SESSION['user_google_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo htmlspecialchars($barberia_nombre); ?> · Reserva tu cita</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <?php
    // Helper: hex to rgb string
    function hex2rgb($hex) {
        $hex = ltrim($hex, '#');
        return hexdec(substr($hex,0,2)).','.hexdec(substr($hex,2,2)).','.hexdec(substr($hex,4,2));
    }
    // Helper: luminance → auto text color
    function autoTextColor($hex) {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex,0,2));
        $g = hexdec(substr($hex,2,2));
        $b = hexdec(substr($hex,4,2));
        return (($r*299+$g*587+$b*114)/1000 < 128) ? '#ffffff' : '#000000';
    }
    $boton_text  = autoTextColor($c['color_boton']);
    $header_text = autoTextColor($c['color_header']);
    $header_rgb  = hex2rgb($c['color_header']);
    ?>
    <style>
        /* ── Variables CSS mapeadas desde colores de la barbería ── */
        :root {
            --white:        <?php echo $c['color_card']; ?>;
            --off-white:    <?php echo $c['color_fondo']; ?>;
            --text-primary: <?php echo $c['color_texto']; ?>;
            --gold:         <?php echo $c['color_acento']; ?>;
            --gold-light:   <?php echo $c['color_acento']; ?>;
            --gold-pale:    <?php echo $c['color_acento']; ?>18;
        }

        body { background: <?php echo $c['color_fondo']; ?>; }

        /* Header — mantiene frosted glass pero con color elegido */
        .header {
            background: rgba(<?php echo $header_rgb; ?>, 0.88) !important;
            border-bottom-color: <?php echo $c['color_acento']; ?>22 !important;
        }
        .logo h1 { color: <?php echo $header_text; ?> !important; }
        .user-info { color: <?php echo $header_text; ?>cc !important; background: <?php echo $header_text; ?>15 !important; }
        .btn-secondary { color: <?php echo $header_text; ?>cc !important; border-color: <?php echo $header_text; ?>33 !important; }

        /* Cards */
        .barbero-card  { background: <?php echo $c['color_card']; ?> !important; }
        .servicio-card { background: <?php echo $c['color_card']; ?> !important; }
        .servicio-card h3 { color: <?php echo $c['color_texto']; ?> !important; }
        .modal-content { background: <?php echo $c['color_card']; ?> !important; }
        .modal-header  { background: <?php echo $c['color_card']; ?> !important; }

        /* Texto */
        .section-title  { color: <?php echo $c['color_texto']; ?> !important; }
        .barbero-info h3 { color: <?php echo $c['color_texto']; ?> !important; }
        .cita-header h3  { color: <?php echo $c['color_texto']; ?> !important; }
        .modal-header h2 { color: <?php echo $c['color_texto']; ?> !important; }
        .hero-title      { color: #ffffff !important; } /* Always white over hero */

        /* Acento */
        .especialidad   { color: <?php echo $c['color_acento']; ?> !important; }
        .precio         { color: <?php echo $c['color_acento']; ?> !important; }
        .user-info i    { color: <?php echo $c['color_acento']; ?> !important; }
        .cita-info i    { color: <?php echo $c['color_acento']; ?> !important; }
        .section-title::after { background: <?php echo $c['color_acento']; ?> !important; }
        .servicio-card::before { background: linear-gradient(90deg, <?php echo $c['color_acento']; ?>, <?php echo $c['color_acento']; ?>aa) !important; }
        .modal-header h2 i { color: <?php echo $c['color_acento']; ?> !important; }

        /* Botones */
        .btn-primary,
        .btn-submit,
        .btn-hero {
            background: <?php echo $c['color_boton']; ?> !important;
            color: <?php echo $boton_text; ?> !important;
        }
        .btn-primary:hover { background: <?php echo $c['color_boton']; ?> !important; filter: brightness(1.1); }
        .btn-submit:hover  { background: <?php echo $c['color_boton']; ?> !important; filter: brightness(1.1); }
        .btn-hero:hover    { background: <?php echo $c['color_boton']; ?> !important; filter: brightness(1.1); }

        /* Calendario y horas seleccionados */
        .dia-calendario.selected { background: <?php echo $c['color_boton']; ?> !important; border-color: <?php echo $c['color_boton']; ?> !important; }
        .hora-slot.selected      { background: <?php echo $c['color_boton']; ?> !important; border-color: <?php echo $c['color_boton']; ?> !important; }
        .dia-calendario.selected,
        .hora-slot.selected      { color: <?php echo $boton_text; ?> !important; }
        .calendario-nav button:hover:not(:disabled) { background: <?php echo $c['color_boton']; ?> !important; color: <?php echo $boton_text; ?> !important; }

        /* Footer */
        .footer {
            background: <?php echo $c['color_header']; ?> !important;
            border-top-color: <?php echo $c['color_acento']; ?>22 !important;
        }
        .footer p { color: <?php echo $header_text; ?>88 !important; }

        /* Sections alternadas */
        .section:nth-child(odd)  { background: <?php echo $c['color_fondo']; ?> !important; }
        .section:nth-child(even) { background: <?php echo $c['color_card']; ?> !important; }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo">
                <?php if ($barberia_logo): ?>
                <img src="<?php echo htmlspecialchars($barberia_logo); ?>"
                     alt="<?php echo htmlspecialchars($barberia_nombre); ?>"
                     style="height:40px;border-radius:6px;object-fit:cover;"
                     onerror="this.style.display='none';document.getElementById('headerTitle').style.display='block'">
                <h1 id="headerTitle" style="display:none;"><?php echo htmlspecialchars($barberia_nombre); ?></h1>
                <?php else: ?>
                <h1><?php echo htmlspecialchars($barberia_nombre); ?></h1>
                <?php endif; ?>
            </div>
            <nav class="nav">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span class="user-name"><?php echo htmlspecialchars($user_nombre); ?></span>
                </div>
                <button class="btn-header btn-primary" id="btnAgendar">
                    <i class="fas fa-calendar-plus"></i> Agendar Cita
                </button>
                <button class="btn-header btn-secondary" id="btnHistorial">
                    <i class="fas fa-history"></i> Historial
                </button>
                <a href="../logout.php" class="btn-header btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </a>
            </nav>
        </div>
    </header>

    <section class="hero"<?php if ($barberia_banner): ?> style="background-image: linear-gradient(rgba(0,0,0,0.5),rgba(0,0,0,0.5)), url('<?php echo htmlspecialchars($barberia_banner); ?>'); background-size: cover; background-position: center center; background-repeat: no-repeat;"<?php endif; ?>>
        <?php if (!$barberia_banner): ?>
        <div class="circle circle-1"></div>
        <div class="circle circle-2"></div>
        <div class="circle circle-3"></div>
        <?php endif; ?>
        <div class="hero-content">
            <div class="hero-badge">
                <i class="fas fa-cut" style="margin-right: 5px;"></i>
                Bienvenido, <?php echo htmlspecialchars(explode(' ', $user_nombre)[0]); ?>!
            </div>
            <h1 class="hero-title"><?php echo htmlspecialchars($barberia_nombre); ?></h1>
            <p class="hero-subtitle">Reserva tu cita de forma rápida y sencilla</p>
            <button class="btn-hero" id="btnHeroAgendar">
                <i class="fas fa-calendar-check"></i> Reserva Ahora
            </button>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Nuestros Maestros Barberos</h2>
                <p class="section-sub">El equipo de profesionales a tu disposición</p>
            </div>
            <div class="barberos-grid" id="barberosGrid">
                <?php if (!$usar_fallback_barberos): ?>
                    <?php foreach ($barberos as $b): ?>
                    <div class="barbero-card">
                        <div class="barbero-image" style="height:220px;overflow:hidden;border-radius:12px 12px 0 0;">
                            <?php if ($b['foto_url']): ?>
                                <img src="<?php echo htmlspecialchars($b['foto_url']); ?>"
                                     alt="<?php echo htmlspecialchars($b['nombre']); ?>"
                                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                <div style="display:none;width:100%;height:100%;background:linear-gradient(135deg,#1a1a2e,#16213e);align-items:center;justify-content:center;">
                                    <i class="fas fa-user-tie" style="font-size:48px;color:#c8a96e;"></i>
                                </div>
                            <?php else: ?>
                                <div style="width:100%;height:100%;background:linear-gradient(135deg,#1a1a2e,#16213e);display:flex;align-items:center;justify-content:center;">
                                    <i class="fas fa-user-tie" style="font-size:48px;color:#c8a96e;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="barbero-info">
                            <h3><?php echo htmlspecialchars($b['nombre']); ?></h3>
                            <p class="especialidad"><?php echo htmlspecialchars($b['especialidad'] ?? ''); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="barbero-card">
                        <div class="barbero-image" style="height:220px;overflow:hidden;border-radius:12px 12px 0 0;">
                            <img src="https://images.pexels.com/photos/1319460/pexels-photo-1319460.jpeg?auto=compress&cs=tinysrgb&w=400" alt="Carlos Mendoza">
                        </div>
                        <div class="barbero-info"><h3>Carlos Mendoza</h3><p class="especialidad">Especialista en Cortes Clásicos</p></div>
                    </div>
                    <div class="barbero-card">
                        <div class="barbero-image" style="height:220px;overflow:hidden;border-radius:12px 12px 0 0;">
                            <img src="https://images.pexels.com/photos/1516680/pexels-photo-1516680.jpeg?auto=compress&cs=tinysrgb&w=400" alt="Miguel Torres">
                        </div>
                        <div class="barbero-info"><h3>Miguel Torres</h3><p class="especialidad">Experto en Fade y Diseños</p></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Servicios</h2>
                <p class="section-sub">Experiencias diseñadas para ti</p>
            </div>
            <div class="servicios-grid">
                <?php if (!$usar_fallback_servicios): ?>
                    <?php foreach ($servicios as $s): ?>
                    <div class="servicio-card">
                        <div class="servicio-icon">✂️</div>
                        <h3><?php echo htmlspecialchars($s['nombre']); ?></h3>
                        <p class="precio">$<?php echo number_format($s['precio'], 2); ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="servicio-card"><div class="servicio-icon">✂️</div><h3>Corte de Cabello</h3><p class="precio">$7</p></div>
                    <div class="servicio-card"><div class="servicio-icon">🪒</div><h3>Afeitado Clásico</h3><p class="precio">$4</p></div>
                    <div class="servicio-card"><div class="servicio-icon">💈</div><h3>Corte + Barba</h3><p class="precio">$10</p></div>
                    <div class="servicio-card"><div class="servicio-icon">✨</div><h3>Tratamiento Premium</h3><p class="precio">$15</p></div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="modal" id="modalAgendar">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-plus" style="margin-right: 10px; color: var(--accent);"></i>Agendar Cita</h2>
                <button class="btn-close" id="btnCerrarAgendar">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formAgendar">
                    <input type="hidden" id="barberia_slug" name="barberia_slug" value="<?php echo htmlspecialchars($barberia_slug); ?>">
                    <div class="form-group">
                        <label>Nombre Completo</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($user_nombre); ?>" required readonly style="background: rgba(0,0,0,0.05); cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Correo Electrónico</label>
                        <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($user_email); ?>" required readonly style="background: rgba(0,0,0,0.05); cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" required placeholder="Ej: 5512345678">
                    </div>
                    <div class="form-group">
                        <label>Servicio</label>
                        <select id="servicio" name="servicio" required>
                            <option value="">Selecciona un servicio</option>
                            <?php if (!$usar_fallback_servicios): ?>
                                <?php foreach ($servicios as $s): ?>
                                <option value="<?php echo htmlspecialchars($s['nombre']); ?>"><?php echo htmlspecialchars($s['nombre']); ?> — $<?php echo number_format($s['precio'],2); ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="Corte de Cabello">Corte de Cabello - $7</option>
                                <option value="Afeitado Clásico">Afeitado Clásico - $4</option>
                                <option value="Corte + Barba">Corte + Barba - $10</option>
                                <option value="Tratamiento Premium">Tratamiento Premium - $15</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Barbero</label>
                        <select id="barbero" name="barbero" required>
                            <option value="">Selecciona un barbero</option>
                            <?php if (!$usar_fallback_barberos): ?>
                                <?php foreach ($barberos as $b): ?>
                                <option value="<?php echo htmlspecialchars($b['nombre']); ?>"><?php echo htmlspecialchars($b['nombre']); ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="Carlos Mendoza">Carlos Mendoza</option>
                                <option value="Miguel Torres">Miguel Torres</option>
                                <option value="Andrés Silva">Andrés Silva</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha</label>
                        <div class="calendario" id="calendario"></div>
                        <input type="hidden" id="fecha" name="fecha" required>
                    </div>
                    <div class="form-group">
                        <label>Hora</label>
                        <div class="horas-grid" id="horasGrid"></div>
                        <input type="hidden" id="hora" name="hora" required>
                    </div>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-check-circle"></i> Confirmar Cita
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="modal" id="modalHistorial">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-history" style="margin-right: 10px; color: var(--accent);"></i>Historial de Citas</h2>
                <button class="btn-close" id="btnCerrarHistorial">&times;</button>
            </div>
            <div class="modal-body">
                <div id="listaCitas" class="citas-list"></div>
            </div>
        </div>
    </div>

    <div class="modal" id="modalConfirmacion">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h2><i class="fas fa-check-circle" style="color: var(--accent); margin-right: 10px;"></i>Cita Confirmada</h2>
                <button class="btn-close" id="btnCerrarConfirmacion">&times;</button>
            </div>
            <div class="modal-body">
                <div class="confirmacion-content" id="confirmacionContent"></div>
                <button class="btn-submit" id="btnOkConfirmacion">Aceptar</button>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> · <?php echo htmlspecialchars($barberia_nombre); ?> · Powered by Trimly</p>
        </div>
    </footer>

    <div id="notification" class="notification"></div>
    <script src="js/script.js"></script>
</body>
</html>