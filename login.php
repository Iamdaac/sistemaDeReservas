<?php
// login.php — Login con Google OAuth (preserva slug de barbería)
require_once 'db/conexion.php';
session_start();

if (isset($_SESSION['user'])) {
    $slug = $_SESSION['pending_slug'] ?? $_GET['b'] ?? '';
    $dest = $slug ? 'User/reservas.php?b=' . urlencode($slug) : 'User/reservas.php';
    header('Location: ' . $dest); exit;
}

if (isset($_GET['b'])) {
    $_SESSION['pending_slug'] = $_GET['b'];
}

$slug_param = isset($_GET['b']) ? '?b=' . urlencode($_GET['b']) : '';
$error = $_GET['error'] ?? '';

// ── Leer imagen de login de la barbería ──────────────────────
$login_imagen_url = '';
$barberia_login_nombre = 'Trimly';
$pending_slug = $_SESSION['pending_slug'] ?? $_GET['b'] ?? '';
if ($pending_slug) {
    $stmt_login = $conn->prepare(
        "SELECT nombre, login_imagen_url, colores_json FROM barberias
         WHERE slug = :s AND estado = 'activo'"
    );
    $stmt_login->execute([':s' => $pending_slug]);
    $bl = $stmt_login->fetch(PDO::FETCH_ASSOC);
    if ($bl) {
        $login_imagen_url      = $bl['login_imagen_url'] ?? '';
        $barberia_login_nombre = $bl['nombre'] ?? 'Trimly';

        // Parsear colores personalizados
        $colores_raw = $bl['colores_json'] ?? '';
        if ($colores_raw) {
            $c_parsed = json_decode($colores_raw, true);
            if (is_array($c_parsed)) {
                $login_colores = $c_parsed;
            }
        }
    }
}

// Colores con defaults del CSS original
$login_colores = $login_colores ?? [];
$lc = array_merge([
    'color_header' => '#ffffff',   // fondo del panel derecho (card)
    'color_boton'  => '#1d1d1f',   // botón principal
    'color_acento' => '#b07d3a',   // acento dorado
    'color_texto'  => '#1d1d1f',   // texto principal
    'color_card'   => '#ffffff',   // fondo card login
], $login_colores);

// Helper: determinar si un color es oscuro → auto texto blanco/negro
function loginAutoText(string $hex): string {
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex,0,2));
    $g = hexdec(substr($hex,2,2));
    $b = hexdec(substr($hex,4,2));
    return (($r*299+$g*587+$b*114)/1000 < 128) ? '#ffffff' : '#1d1d1f';
}

$lc_boton_text  = loginAutoText($lc['color_boton']);
$lc_card_bg     = $lc['color_card'];   // fondo panel derecho
$lc_card_text   = loginAutoText($lc['color_card']); // texto sobre card
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trimly · Iniciar sesión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/login.css">
    <?php
    // Helper hex→rgb para rgba()
    function loginHex2rgb(string $hex): string {
        $hex = ltrim($hex, '#');
        return hexdec(substr($hex,0,2)).','.hexdec(substr($hex,2,2)).','.hexdec(substr($hex,4,2));
    }
    ?>
    <style>
        /* ── Colores de la barbería aplicados al login ── */
        :root {
            --login-card-bg:    <?php echo htmlspecialchars($lc_card_bg); ?>;
            --login-acento:     <?php echo htmlspecialchars($lc['color_acento']); ?>;
            --login-boton:      <?php echo htmlspecialchars($lc['color_boton']); ?>;
            --login-boton-text: <?php echo $lc_boton_text; ?>;
            --login-texto:      <?php echo htmlspecialchars($lc['color_texto']); ?>;
        }

        /* Panel derecho: usa color_card como fondo */
        .login-card {
            background: <?php echo htmlspecialchars($lc_card_bg); ?> !important;
        }

        /* Textos sobre el panel derecho */
        .login-brand h1 {
            color: <?php echo htmlspecialchars($lc['color_texto']); ?> !important;
        }
        .login-brand p,
        .login-footer,
        .login-divider {
            color: <?php echo htmlspecialchars($lc['color_texto']); ?>88 !important;
        }

        /* Brand icon: usa color de acento */
        .brand-icon {
            background: linear-gradient(135deg,
                <?php echo htmlspecialchars($lc['color_acento']); ?>,
                <?php echo htmlspecialchars($lc['color_acento']); ?>cc
            ) !important;
            box-shadow: 0 4px 20px <?php echo htmlspecialchars($lc['color_acento']); ?>40 !important;
        }

        /* Línea decorativa superior del panel derecho */
        .login-card::before {
            background: linear-gradient(90deg,
                transparent,
                <?php echo htmlspecialchars($lc['color_acento']); ?> 50%,
                transparent
            ) !important;
            opacity: .3 !important;
        }

        /* Botón Google: borde con acento al hover */
        .btn-google:hover {
            border-color: <?php echo htmlspecialchars($lc['color_acento']); ?>66 !important;
            box-shadow: 0 4px 16px rgba(0,0,0,.08),
                        0 0 0 3px <?php echo htmlspecialchars($lc['color_acento']); ?>20 !important;
        }

        /* Panel izquierdo (sin imagen): el brand icon superior también usa el acento */
        .left-brand-icon {
            background: linear-gradient(135deg,
                <?php echo htmlspecialchars($lc['color_acento']); ?>,
                <?php echo htmlspecialchars($lc['color_acento']); ?>cc
            ) !important;
            box-shadow: 0 4px 16px <?php echo htmlspecialchars($lc['color_acento']); ?>40 !important;
        }

        /* Eyebrow: solo color de texto, las líneas decorativas quedan en dorado fijo */
        .left-eyebrow {
            color: <?php echo htmlspecialchars($lc['color_acento']); ?> !important;
        }
        /* Las líneas del eyebrow (::before y ::after) NO se tocan — siempre gold */
        .left-title em {
            color: <?php echo htmlspecialchars($lc['color_acento']); ?> !important;
        }
        .left-feature-dot {
            background: <?php echo htmlspecialchars($lc['color_acento']); ?> !important;
        }
    </style>
</head>
<body>
<div class="login-container">

    <!-- Panel izquierdo: imagen o diseño oscuro -->
    <div class="login-left<?php echo $login_imagen_url ? ' has-image' : ''; ?>"<?php if ($login_imagen_url): ?> style="background-image:url('<?php echo htmlspecialchars($login_imagen_url); ?>');background-size:cover;background-position:center;background-repeat:no-repeat;"<?php endif; ?>>
        <?php if (!$login_imagen_url): ?>
        <div class="deco-circle"></div>
        <div class="deco-circle"></div>
        <div class="deco-circle"></div>
        <?php endif; ?>

        <!-- Brand -->
        <div class="left-brand">
            <div class="left-brand-logo">
                <div class="left-brand-icon">✂️</div>
                <span class="left-brand-name">Trimly</span>
            </div>
        </div>

        <!-- Headline central -->
        <div class="left-headline">
            <div class="left-eyebrow">Tu barbería, tu estilo</div>
            <h2 class="left-title">
                <?php echo htmlspecialchars($barberia_login_nombre); ?><br>
                <em>Te espera</em>
            </h2>
            <p class="left-sub">
                Elige tu barbero favorito, selecciona el servicio y agenda sin llamadas ni esperas.
            </p>
        </div>

        <!-- Features -->
        <div class="left-features">
            <div class="left-feature">
                <div class="left-feature-dot"></div>
                Reserva en menos de 60 segundos
            </div>
            <div class="left-feature">
                <div class="left-feature-dot"></div>
                Elige tu barbero y horario favorito
            </div>
            <div class="left-feature">
                <div class="left-feature-dot"></div>
                Confirmación y recordatorio por correo
            </div>
        </div>
    </div>

    <!-- Panel derecho: formulario de login -->
    <div class="login-card">
        <div class="login-inner">

            <div class="login-brand">
                <div class="brand-icon">✂️</div>
                <h1>Bienvenido</h1>
                <p>Inicia sesión para gestionar tus citas</p>
            </div>

            <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-circle-exclamation"></i>
                <?php
                $msgs = [
                    'oauth_fail'         => 'Error al autenticar con Google. Intenta de nuevo.',
                    'barberia_not_found' => 'Barbería no encontrada en el link.',
                ];
                echo htmlspecialchars($msgs[$error] ?? 'Error desconocido.');
                ?>
            </div>
            <?php endif; ?>

            <div class="login-divider">Continúa con</div>

            <a href="Oauth/callback.php?action=login<?php echo $slug_param ? '&b=' . urlencode($_GET['b'] ?? '') : ''; ?>"
               class="btn-google">
                <i class="fab fa-google"></i>
                Iniciar sesión con Google
            </a>

            <p class="login-footer">
                Al ingresar aceptas nuestros términos de servicio<br>y política de privacidad.
            </p>

        </div>
    </div>

</div>
</body>
</html>