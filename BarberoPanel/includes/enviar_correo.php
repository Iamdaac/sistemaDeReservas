<?php
// BarberoPanel/includes/enviar_correo.php
// Lógica de correos del panel de barbero (aprobación / rechazo de reservas).
// Archivo INDEPENDIENTE del User/enviar_correo.php — no mezclar.

require_once __DIR__ . '/../../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../../phpmailer/src/SMTP.php';
require_once __DIR__ . '/../../phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ── Configuración SMTP centralizada ──────────────────────────────────────────
// Si en el futuro mueves las credenciales a config_sistema.php, cámbialas aquí.
define('BARBERO_SMTP_HOST',      'smtp.gmail.com');
define('BARBERO_SMTP_PORT',      587);
define('BARBERO_SMTP_USER',      'torresjeft@gmail.com');   // ← Remitente SMTP
define('BARBERO_SMTP_PASS',      'aeft pnzp acbn uoqf');    // ← Contraseña de aplicación
define('BARBERO_SMTP_FROM_NAME', 'Trimly Reservas');

// ── Helper interno: crea y pre-configura el objeto PHPMailer ─────────────────
function _barbero_mailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = BARBERO_SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = BARBERO_SMTP_USER;
    $mail->Password   = BARBERO_SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = BARBERO_SMTP_PORT;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom(BARBERO_SMTP_USER, BARBERO_SMTP_FROM_NAME);
    return $mail;
}

// ── Helper interno: formatea la fecha en español (dd/mm/yyyy) ────────────────
function _barbero_fecha(string $fecha): string
{
    return date('d/m/Y', strtotime($fecha));
}

// ── Helper interno: genera la tabla de detalles de la cita ──────────────────
function _barbero_tabla_detalles(
    string $servicio,
    string $barbero,
    string $fechaFormateada,
    string $hora,
    string $telefono,
    int    $idReserva
): string {
    $s  = htmlspecialchars($servicio);
    $b  = htmlspecialchars($barbero);
    $f  = $fechaFormateada;
    $h  = htmlspecialchars($hora);
    $t  = htmlspecialchars($telefono);
    $id = htmlspecialchars((string)$idReserva);

    return "
        <table width='100%' cellpadding='6' cellspacing='0'>
            <tr>
                <td style='color:#6b7280;font-size:14px;width:40%;'>✂️ Servicio</td>
                <td style='color:#111827;font-size:14px;font-weight:600;'>$s</td>
            </tr>
            <tr>
                <td style='color:#6b7280;font-size:14px;'>💈 Barbero</td>
                <td style='color:#111827;font-size:14px;font-weight:600;'>$b</td>
            </tr>
            <tr>
                <td style='color:#6b7280;font-size:14px;'>📅 Fecha</td>
                <td style='color:#111827;font-size:14px;font-weight:600;'>$f</td>
            </tr>
            <tr>
                <td style='color:#6b7280;font-size:14px;'>🕐 Hora</td>
                <td style='color:#111827;font-size:14px;font-weight:600;'>$h</td>
            </tr>
            <tr>
                <td style='color:#6b7280;font-size:14px;'>📞 Teléfono</td>
                <td style='color:#111827;font-size:14px;font-weight:600;'>$t</td>
            </tr>
            <tr>
                <td style='color:#6b7280;font-size:14px;'>🔖 ID Reserva</td>
                <td style='color:#111827;font-size:14px;font-weight:600;'>#$id</td>
            </tr>
        </table>";
}

// ── Helper interno: genera el layout HTML base del correo ────────────────────
function _barbero_email_layout(
    string $headerColor,    // Color del encabezado (#1A1E3F para aprobado, #7f1d1d para cancelado)
    string $accentColor,    // Color del acento    (#FFD700 para aprobado, #ef4444 para cancelado)
    string $titulo,         // Título del encabezado
    string $subtitulo,      // Subtítulo del encabezado
    string $cuerpo,         // HTML interior (saludo + detalles + badge)
    string $footer          // Texto del footer
): string {
    return "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <title>$titulo</title>
    </head>
    <body style='margin:0;padding:0;background:#f0f4fa;font-family:Arial,sans-serif;'>

        <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0f4fa;padding:40px 0;'>
            <tr>
                <td align='center'>
                    <table width='600' cellpadding='0' cellspacing='0'
                           style='background:#ffffff;border-radius:16px;overflow:hidden;
                                  box-shadow:0 4px 24px rgba(0,0,0,0.10);'>

                        <!-- Header -->
                        <tr>
                            <td style='background:$headerColor;padding:32px 40px;text-align:center;
                                        border-bottom:4px solid $accentColor;'>
                                <h1 style='margin:0;color:#ffffff;font-size:26px;letter-spacing:1px;'>
                                    BARBER<span style='color:$accentColor;'>SHOP</span>
                                </h1>
                                <p style='margin:8px 0 0;color:rgba(255,255,255,0.75);font-size:14px;'>
                                    $subtitulo
                                </p>
                            </td>
                        </tr>

                        <!-- Cuerpo -->
                        <tr>
                            <td style='padding:32px 40px;'>
                                $cuerpo
                            </td>
                        </tr>

                        <!-- Footer -->
                        <tr>
                            <td style='background:$headerColor;padding:20px 40px;text-align:center;
                                        border-top:4px solid $accentColor;'>
                                <p style='margin:0;color:rgba(255,255,255,0.6);font-size:13px;'>
                                    $footer
                                </p>
                            </td>
                        </tr>

                    </table>
                </td>
            </tr>
        </table>

    </body>
    </html>";
}


// ═════════════════════════════════════════════════════════════════════════════
//  FUNCIÓN PÚBLICA 1 — Correo de RESERVA CONFIRMADA (aprobada)
// ═════════════════════════════════════════════════════════════════════════════

/**
 * Envía correo al cliente cuando el barbero CONFIRMA su reserva.
 *
 * @param string $destinatario  Correo del cliente
 * @param string $nombreUsuario Nombre del cliente
 * @param string $servicio      Servicio reservado
 * @param string $barbero       Nombre del barbero asignado
 * @param string $fecha         Fecha en formato Y-m-d
 * @param string $hora          Hora en formato HH:MM:SS
 * @param string $telefono      Teléfono del cliente
 * @param int    $idReserva     ID de la reserva en BD
 * @param string $nombreBarberia Nombre comercial de la barbería
 * @return bool  true si el correo se envió correctamente
 */
function barbero_correoConfirmada(
    string $destinatario,
    string $nombreUsuario,
    string $servicio,
    string $barbero,
    string $fecha,
    string $hora,
    string $telefono,
    int    $idReserva,
    string $nombreBarberia = 'BarberShop'
): bool {
    $mail            = _barbero_mailer();
    $fechaFormateada = _barbero_fecha($fecha);
    $nb              = htmlspecialchars($nombreBarberia);
    $nu              = htmlspecialchars($nombreUsuario);

    try {
        $mail->addAddress($destinatario, $nombreUsuario);
        $mail->Subject = "✅ ¡Tu cita ha sido CONFIRMADA! · $nombreBarberia · #$idReserva";
        $mail->isHTML(true);

        // ── Badge de estado ──
        $badge = "
            <div style='margin-top:20px;'>
                <span style='display:inline-block;padding:6px 18px;background:#d1fae5;
                             color:#065f46;border-radius:20px;font-size:13px;font-weight:700;
                             border:1px solid #34d399;'>
                    ✅ ESTADO: CONFIRMADA
                </span>
            </div>";

        // ── Detalles ──
        $detalles = "
            <div style='background:#f9fafb;border-radius:12px;border-left:4px solid #FFD700;
                        overflow:hidden;padding:24px;margin-top:20px;'>
                <h3 style='margin:0 0 16px;color:#1A1E3F;font-size:16px;'>📋 Detalles de tu cita</h3>
                " . _barbero_tabla_detalles($servicio, $barbero, $fechaFormateada, $hora, $telefono, $idReserva) . "
                $badge
            </div>";

        // ── Cuerpo completo ──
        $cuerpo = "
            <p style='margin:0;font-size:16px;color:#111827;'>
                Hola, <strong>$nu</strong> 👋
            </p>
            <p style='margin:12px 0 0;font-size:15px;color:#6b7280;line-height:1.6;'>
                ¡Buenas noticias! Tu cita en <strong>$nb</strong> ha sido
                <strong style='color:#065f46;'>confirmada</strong> por tu barbero.
                Te esperamos puntualmente en la fecha y hora indicadas.
            </p>
            $detalles
            <p style='margin:24px 0 0;font-size:14px;color:#6b7280;line-height:1.6;'>
                <strong>¿Necesitas cancelar o hacer un cambio?</strong><br>
                Comunícate con nosotros lo antes posible para que podamos ayudarte.
            </p>";

        $mail->Body = _barbero_email_layout(
            '#1A1E3F',
            '#FFD700',
            'Cita Confirmada',
            'Tu reserva ha sido aprobada',
            $cuerpo,
            "© 2026 · $nb · Trimly<br>Correo automático, por favor no respondas directamente."
        );

        // ── Versión texto plano ──
        $mail->AltBody =
            "$nombreBarberia — Cita CONFIRMADA\n\n" .
            "Hola, $nombreUsuario.\n\n" .
            "¡Tu cita ha sido CONFIRMADA por tu barbero!\n\n" .
            "DETALLES:\n" .
            "Servicio : $servicio\n" .
            "Barbero  : $barbero\n" .
            "Fecha    : $fechaFormateada\n" .
            "Hora     : " . substr($hora, 0, 5) . "\n" .
            "Teléfono : $telefono\n" .
            "ID       : #$idReserva\n\n" .
            "ESTADO: CONFIRMADA ✅\n\n" .
            "© 2026 · $nombreBarberia · Trimly\n" .
            "Correo automático, no responder.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("[Trimly-BarberoPanel] Error correo CONFIRMADA #$idReserva: " . $mail->ErrorInfo);
        return false;
    }
}


// ═════════════════════════════════════════════════════════════════════════════
//  FUNCIÓN PÚBLICA 2 — Correo de RESERVA CANCELADA (rechazada)
// ═════════════════════════════════════════════════════════════════════════════

/**
 * Envía correo al cliente cuando el barbero CANCELA su reserva.
 *
 * @param string $destinatario  Correo del cliente
 * @param string $nombreUsuario Nombre del cliente
 * @param string $servicio      Servicio reservado
 * @param string $barbero       Nombre del barbero asignado
 * @param string $fecha         Fecha en formato Y-m-d
 * @param string $hora          Hora en formato HH:MM:SS
 * @param string $telefono      Teléfono del cliente
 * @param int    $idReserva     ID de la reserva en BD
 * @param string $nombreBarberia Nombre comercial de la barbería
 * @return bool  true si el correo se envió correctamente
 */
function barbero_correoCancelada(
    string $destinatario,
    string $nombreUsuario,
    string $servicio,
    string $barbero,
    string $fecha,
    string $hora,
    string $telefono,
    int    $idReserva,
    string $nombreBarberia = 'BarberShop'
): bool {
    $mail            = _barbero_mailer();
    $fechaFormateada = _barbero_fecha($fecha);
    $nb              = htmlspecialchars($nombreBarberia);
    $nu              = htmlspecialchars($nombreUsuario);

    try {
        $mail->addAddress($destinatario, $nombreUsuario);
        $mail->Subject = "❌ Tu cita ha sido CANCELADA · $nombreBarberia · #$idReserva";
        $mail->isHTML(true);

        // ── Badge de estado ──
        $badge = "
            <div style='margin-top:20px;'>
                <span style='display:inline-block;padding:6px 18px;background:#fee2e2;
                             color:#7f1d1d;border-radius:20px;font-size:13px;font-weight:700;
                             border:1px solid #ef4444;'>
                    ❌ ESTADO: CANCELADA
                </span>
            </div>";

        // ── Detalles ──
        $detalles = "
            <div style='background:#f9fafb;border-radius:12px;border-left:4px solid #ef4444;
                        overflow:hidden;padding:24px;margin-top:20px;'>
                <h3 style='margin:0 0 16px;color:#7f1d1d;font-size:16px;'>📋 Detalles de la cita cancelada</h3>
                " . _barbero_tabla_detalles($servicio, $barbero, $fechaFormateada, $hora, $telefono, $idReserva) . "
                $badge
            </div>";

        // ── Cuerpo completo ──
        $cuerpo = "
            <p style='margin:0;font-size:16px;color:#111827;'>
                Hola, <strong>$nu</strong>
            </p>
            <p style='margin:12px 0 0;font-size:15px;color:#6b7280;line-height:1.6;'>
                Lamentamos informarte que tu cita en <strong>$nb</strong> ha sido
                <strong style='color:#7f1d1d;'>cancelada</strong>.
                Si crees que esto es un error o deseas agendar nuevamente,
                puedes hacerlo desde nuestra plataforma en cualquier momento.
            </p>
            $detalles
            <p style='margin:24px 0 0;font-size:14px;color:#6b7280;line-height:1.6;'>
                Disculpa los inconvenientes causados. Esperamos verte pronto.
            </p>";

        $mail->Body = _barbero_email_layout(
            '#7f1d1d',
            '#ef4444',
            'Cita Cancelada',
            'Tu reserva no pudo ser atendida',
            $cuerpo,
            "© 2026 · $nb · Trimly<br>Correo automático, por favor no respondas directamente."
        );

        // ── Versión texto plano ──
        $mail->AltBody =
            "$nombreBarberia — Cita CANCELADA\n\n" .
            "Hola, $nombreUsuario.\n\n" .
            "Tu cita ha sido CANCELADA. Si lo deseas, puedes agendar una nueva cita en nuestra plataforma.\n\n" .
            "DETALLES:\n" .
            "Servicio : $servicio\n" .
            "Barbero  : $barbero\n" .
            "Fecha    : $fechaFormateada\n" .
            "Hora     : " . substr($hora, 0, 5) . "\n" .
            "Teléfono : $telefono\n" .
            "ID       : #$idReserva\n\n" .
            "ESTADO: CANCELADA ❌\n\n" .
            "© 2026 · $nombreBarberia · Trimly\n" .
            "Correo automático, no responder.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("[Trimly-BarberoPanel] Error correo CANCELADA #$idReserva: " . $mail->ErrorInfo);
        return false;
    }
}
?>