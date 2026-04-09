<?php
// Admin/includes/config_helper.php
// Carga configuración del sistema y planes desde la BD.

$config_file = __DIR__ . '/../../config_sistema.php';

$_cfg_defaults = [
    'app_nombre'        => 'Trimly',
    'app_url'           => 'http://localhost:3000',
    'user_portal_url'   => 'http://localhost:3000/User/reservas.php',
    'barbero_panel_url' => 'http://localhost:3000/BarberoPanel/login.php',
    'moneda'            => 'USD',
    'smtp_host'         => 'smtp.gmail.com',
    'smtp_port'         => '587',
    'smtp_user'         => '',
    'smtp_pass'         => '',
    'smtp_from_name'    => 'Trimly Reservas',
];

$sys_cfg = $_cfg_defaults;
if (file_exists($config_file)) {
    $loaded = include $config_file;
    if (is_array($loaded)) {
        $sys_cfg = array_merge($_cfg_defaults, $loaded);
    }
}

$MONEDA            = $sys_cfg['moneda'];
$USER_PORTAL_URL   = $sys_cfg['user_portal_url'];
$BARBERO_PANEL_URL = $sys_cfg['barbero_panel_url'];

// ── Planes desde la BD ────────────────────────────────────────
$PLANES  = [];
$PRECIOS = [];

try {
    if (isset($conn)) {
        $stmt = $conn->query(
            "SELECT id, nombre, slug, precio_mensual as precio, descripcion, activo, orden
             FROM planes ORDER BY orden ASC, id ASC"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $PLANES[$p['slug']]  = $p;
            $PRECIOS[$p['slug']] = (float)$p['precio'];
        }
    }
} catch (Exception $e) {
    $PLANES  = [];
    $PRECIOS = [];
}

// Helper: genera <option> de planes para un <select>
function planesOptions(array $planes, string $selected = ''): string {
    $html = '';
    foreach ($planes as $slug => $p) {
        if (!$p['activo']) continue;
        $sel   = $selected === $slug ? 'selected' : '';
        $label = htmlspecialchars($p['nombre']) . ' — $' . number_format($p['precio'], 2);
        $html .= "<option value=\"{$slug}\" {$sel}>{$label}</option>\n";
    }
    return $html ?: '<option value="">Sin planes disponibles</option>';
}
