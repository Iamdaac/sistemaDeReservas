<?php
require_once '../db/conexion.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id']) ? intval($input['id']) : 0;

    if ($id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de cita inválido'
        ]);
        exit;
    }

    $sql = "UPDATE reservas SET estado = 'cancelada' WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Cita cancelada exitosamente'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No se encontró la cita'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al cancelar cita: ' . $e->getMessage()
    ]);
}
?>