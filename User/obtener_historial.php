<?php
// User/obtener_historial.php — Historial filtrado por barbería
require_once '../db/conexion.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']); exit;
}

$slug = trim($_GET['b'] ?? '');
$params = [];

// Base query
$where = [];

// Si hay slug, filtrar por barbería
if ($slug) {
    $stmt_b = $conn->prepare("SELECT id FROM barberias WHERE slug = :s AND estado = 'activo'");
    $stmt_b->execute([':s' => $slug]);
    $bb = $stmt_b->fetch();
    if ($bb) {
        $where[] = 'r.barberia_id = :bid';
        $params[':bid'] = $bb['id'];
    }
}

// Filtrar por usuario (por correo o usuario_id)
$user_email = $_SESSION['user_email'] ?? '';
if ($user_email) {
    $where[] = 'r.correo = :correo';
    $params[':correo'] = $user_email;
}

$sql = "SELECT r.*, b.nombre as barberia_nombre
        FROM reservas r
        LEFT JOIN barberias b ON b.id = r.barberia_id
        WHERE " . (empty($where) ? '1=0' : implode(' AND ', $where)) . "
        ORDER BY r.fecha DESC, r.hora DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'reservas' => $reservas]);
