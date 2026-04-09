<?php
// Admin/includes/auth.php — Solo SuperAdmin
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['superadmin_logged']) || $_SESSION['superadmin_rol'] !== 'superadmin') {
    header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/login.php');
    exit;
}

$admin_id     = $_SESSION['superadmin_id'];
$admin_nombre = $_SESSION['superadmin_nombre'];
$admin_email  = $_SESSION['superadmin_email'];
