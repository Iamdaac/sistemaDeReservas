<?php
// BarberoPanel/cambiar_estado.php — Cambia estado de reserva + envía correo
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/enviar_correo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?b=' . urlencode($barberia_slug)); exit;
}

$id_r    = (int)($_POST['id']     ?? 0);
$estado  = trim($_POST['estado']  ?? '');
$validos = ['pendiente','confirmada','cancelada','completada'];

if ($id_r && in_array($estado, $validos)) {

    // 1. Obtener datos completos de la reserva
    $stmt = $conn->prepare(
        "SELECT r.*, b.nombre as barberia_nombre
         FROM reservas r
         JOIN barberias b ON b.id = r.barberia_id
         WHERE r.id = :id AND r.barberia_id = :bid"
    );
    $stmt->execute([':id' => $id_r, ':bid' => $barberia_id]);
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reserva) {
        $estado_anterior = $reserva['estado'];

        // 2. Actualizar estado en BD
        $conn->prepare("UPDATE reservas SET estado = :e WHERE id = :id AND barberia_id = :bid")
             ->execute([':e' => $estado, ':id' => $id_r, ':bid' => $barberia_id]);

        // 3. Enviar correo si cambió a confirmada o cancelada
        if (!empty($reserva['correo']) && $estado !== $estado_anterior) {

            $nombre_barberia = $reserva['barberia_nombre'] ?? $barberia_nombre;

            if ($estado === 'confirmada') {
                barbero_correoConfirmada(
                    $reserva['correo'],
                    $reserva['nombre'],
                    $reserva['servicio'],
                    $reserva['barbero'],
                    $reserva['fecha'],
                    $reserva['hora'],
                    $reserva['telefono'],
                    (int)$reserva['id'],
                    $nombre_barberia
                );
            } elseif ($estado === 'cancelada') {
                barbero_correoCancelada(
                    $reserva['correo'],
                    $reserva['nombre'],
                    $reserva['servicio'],
                    $reserva['barbero'],
                    $reserva['fecha'],
                    $reserva['hora'],
                    $reserva['telefono'],
                    (int)$reserva['id'],
                    $nombre_barberia
                );
            }
        }
    }
}

// 4. Redirigir de vuelta
$ref = $_SERVER['HTTP_REFERER'] ?? ('index.php?b=' . urlencode($barberia_slug));
header('Location: ' . $ref);
exit;