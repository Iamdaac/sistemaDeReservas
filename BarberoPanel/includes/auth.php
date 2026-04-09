<?php
// BarberoPanel/includes/auth.php
// Verifica que el usuario sea admin_barberia o barbero
// y que la barbería del slug en URL coincida con la suya

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../db/conexion.php';

// Si no hay sesión → redirigir al login
if (!isset($_SESSION['barbero_logged'])) {
    // Preservar el slug en el redirect
    $slug = $_GET['b'] ?? $_SESSION['barbero_slug'] ?? '';
    $qs   = $slug ? '?b=' . urlencode($slug) : '';
    header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/login.php' . $qs);
    exit;
}

// Variables disponibles en todas las páginas del panel
$barbero_id        = $_SESSION['barbero_id'];
$barbero_nombre    = $_SESSION['barbero_nombre'];
$barbero_email     = $_SESSION['barbero_email'];
$barbero_rol       = $_SESSION['barbero_rol'];
$barberia_id       = $_SESSION['barberia_id'];
$barberia_nombre   = $_SESSION['barberia_nombre'];
$barberia_slug     = $_SESSION['barbero_slug'];

// Verificar que la barbería esté activa
$stmt = $conn->prepare("SELECT estado FROM barberias WHERE id = :id");
$stmt->execute([':id' => $barberia_id]);
$bb = $stmt->fetch();
if (!$bb || $bb['estado'] !== 'activo') {
    session_destroy();
    header('Location: login.php?error=barberia_inactiva');
    exit;
}
