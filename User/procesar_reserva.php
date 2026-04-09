<?php
// User/procesar_reserva.php — Procesa la reserva e inyecta barberia_id
require_once '../db/conexion.php';
require_once 'enviar_correo.php';

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Sesión expirada. Inicia sesión nuevamente.']);
    exit;
}

try {
    if (!isset($conn)) throw new Exception('Error de conexión a la base de datos');

    // ── Obtener y validar datos del POST ─────────────────────
    $nombre     = trim($_POST['nombre']     ?? '');
    $correo     = trim($_POST['correo']     ?? '');
    $telefono   = trim($_POST['telefono']   ?? '');
    $servicio   = trim($_POST['servicio']   ?? '');
    $barbero    = trim($_POST['barbero']    ?? '');
    $fecha      = trim($_POST['fecha']      ?? '');
    $hora       = trim($_POST['hora']       ?? '');
    $slug       = trim($_POST['barberia_slug'] ?? '');  // ← viene del formulario

    // ── Detectar barbería por slug ────────────────────────────
    if (empty($slug)) {
        echo json_encode(['success' => false, 'message' => 'No se identificó la barbería. Recarga la página.']);
        exit;
    }

    $stmt_b = $conn->prepare("SELECT * FROM barberias WHERE slug = :s AND estado = 'activo'");
    $stmt_b->execute([':s' => $slug]);
    $barberia = $stmt_b->fetch();

    if (!$barberia) {
        echo json_encode(['success' => false, 'message' => 'Barbería no encontrada o inactiva.']);
        exit;
    }

    $barberia_id = $barberia['id'];

    // ── Validar campos ────────────────────────────────────────
    $errores = [];
    if (empty($nombre))   $errores[] = 'El nombre es requerido';
    if (empty($correo))   $errores[] = 'El correo es requerido';
    if (empty($telefono)) $errores[] = 'El teléfono es requerido';
    if (empty($servicio)) $errores[] = 'El servicio es requerido';
    if (empty($barbero))  $errores[] = 'El barbero es requerido';
    if (empty($fecha))    $errores[] = 'La fecha es requerida';
    if (empty($hora))     $errores[] = 'La hora es requerida';

    if (!empty($correo) && !filter_var($correo, FILTER_VALIDATE_EMAIL))
        $errores[] = 'El formato del correo no es válido';

    if (!empty($errores)) {
        echo json_encode(['success' => false, 'message' => 'Campos incompletos', 'errors' => $errores]);
        exit;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        echo json_encode(['success' => false, 'message' => 'Formato de fecha inválido']); exit;
    }
    if (!preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $hora)) {
        echo json_encode(['success' => false, 'message' => 'Formato de hora inválido']); exit;
    }
    if ($fecha < date('Y-m-d')) {
        echo json_encode(['success' => false, 'message' => 'No puedes agendar citas en fechas pasadas']); exit;
    }

    // ── Sanitizar ─────────────────────────────────────────────
    $nombre   = htmlspecialchars($nombre);
    $correo   = htmlspecialchars($correo);
    $telefono = htmlspecialchars($telefono);
    $servicio = htmlspecialchars($servicio);
    $barbero  = htmlspecialchars($barbero);

    // ── Verificar disponibilidad del barbero en ESTA barbería ─
    $stmt_check = $conn->prepare(
        "SELECT COUNT(*) as total FROM reservas
         WHERE barberia_id = :bid AND barbero = :barbero
         AND fecha = :fecha AND hora = :hora AND estado != 'cancelada'"
    );
    $stmt_check->execute([':bid'=>$barberia_id,':barbero'=>$barbero,':fecha'=>$fecha,':hora'=>$hora]);
    if ($stmt_check->fetch()['total'] > 0) {
        echo json_encode(['success' => false, 'message' => 'El barbero ya tiene una cita en ese horario']);
        exit;
    }

    // ── Insertar reserva con barberia_id ──────────────────────
    $usuario_id = $_SESSION['user_id'] ?? null;

    $stmt_ins = $conn->prepare(
        "INSERT INTO reservas (barberia_id, usuario_id, nombre, correo, telefono, servicio, barbero, fecha, hora, estado)
         VALUES (:bid, :uid, :nombre, :correo, :telefono, :servicio, :barbero, :fecha, :hora, 'pendiente')"
    );
    $stmt_ins->execute([
        ':bid'      => $barberia_id,
        ':uid'      => $usuario_id,
        ':nombre'   => $nombre,
        ':correo'   => $correo,
        ':telefono' => $telefono,
        ':servicio' => $servicio,
        ':barbero'  => $barbero,
        ':fecha'    => $fecha,
        ':hora'     => $hora,
    ]);

    $id_reserva = $conn->lastInsertId();

    // ── Enviar correo ─────────────────────────────────────────
    $correoEnviado = enviarCorreoReserva(
        $correo, $nombre, $servicio, $barbero,
        $fecha, $hora, $telefono, $id_reserva,
        $barberia['nombre']   // pasar nombre de barbería al correo
    );

    echo json_encode([
        'success'        => true,
        'message'        => 'Cita agendada exitosamente',
        'correo_enviado' => $correoEnviado,
        'data'           => [
            'id'       => $id_reserva,
            'barberia' => $barberia['nombre'],
            'nombre'   => $nombre,
            'servicio' => $servicio,
            'barbero'  => $barbero,
            'fecha'    => $fecha,
            'hora'     => $hora,
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
