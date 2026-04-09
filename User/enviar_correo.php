<?php
// enviar_correo.php

require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';
require_once __DIR__ . '/../phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Envía correo de confirmación PENDIENTE al usuario que hizo la reserva.
 *
 * @param string $destinatario  Correo del cliente
 * @param string $nombreUsuario Nombre del cliente
 * @param string $servicio      Servicio reservado
 * @param string $barbero       Nombre del barbero
 * @param string $fecha         Fecha en formato Y-m-d
 * @param string $hora          Hora en formato HH:MM
 * @param string $telefono      Teléfono del cliente
 * @param int    $idReserva     ID de la reserva en BD
 * @return bool
 */
function enviarCorreoReserva($destinatario, $nombreUsuario, $servicio, $barbero, $fecha, $hora, $telefono, $idReserva) {
    $mail = new PHPMailer(true);

    try {
        // ── Configuración SMTP Gmail ──
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'torresjeft@gmail.com';   // ← Tu Gmail remitente
        $mail->Password   = 'aeft pnzp acbn uoqf';  // ← Contraseña de aplicación Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // ── Remitente ──
        $mail->setFrom('Torresjeft@gmail.com', 'BarberShop');

        // ── Destinatario: el cliente ──
        $mail->addAddress($destinatario, $nombreUsuario);

        // ── CC: correo del negocio/administrador ──
        $mail->addCC('dddavid.ddaniel08@gmail.com', 'BarberShop Admin');

        // ── Formatear fecha en español ──
        $fechaFormateada = date('d/m/Y', strtotime($fecha));

        // ── Asunto ──
        $mail->Subject = "Tu cita en BarberShop está pendiente de confirmación · #$idReserva";

        // ── Cuerpo HTML ──
        $mail->isHTML(true);
        $mail->Body = '
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Reserva Pendiente</title>
        </head>
        <body style="margin:0;padding:0;background:#f0f4fa;font-family:Arial,sans-serif;">

            <!-- Wrapper -->
            <table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f4fa;padding:40px 0;">
                <tr>
                    <td align="center">
                        <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.10);">

                            <!-- Header -->
                            <tr>
                                <td style="background:#1A1E3F;padding:32px 40px;text-align:center;border-bottom:4px solid #FFD700;">
                                    <h1 style="margin:0;color:#ffffff;font-size:26px;letter-spacing:1px;">
                                        BARBER<span style="color:#FFD700;">SHOP</span>
                                    </h1>
                                    <p style="margin:8px 0 0;color:rgba(255,255,255,0.75);font-size:14px;">
                                        Confirmación de solicitud de cita
                                    </p>
                                </td>
                            </tr>

                            <!-- Saludo -->
                            <tr>
                                <td style="padding:32px 40px 0;">
                                    <p style="margin:0;font-size:16px;color:#111827;">
                                        Hola, <strong>' . htmlspecialchars($nombreUsuario) . '</strong> 👋
                                    </p>
                                    <p style="margin:12px 0 0;font-size:15px;color:#6b7280;line-height:1.6;">
                                        Hemos recibido tu solicitud de cita. A continuación encontrarás el resumen de tu reserva.
                                        Recibirás un segundo correo cuando tu cita sea <strong>confirmada</strong> por el barbero.
                                    </p>
                                </td>
                            </tr>

                            <!-- Detalles de la reserva -->
                            <tr>
                                <td style="padding:24px 40px;">
                                    <table width="100%" cellpadding="0" cellspacing="0"
                                           style="background:#f9fafb;border-radius:12px;border-left:4px solid #FFD700;padding:0;overflow:hidden;">
                                        <tr>
                                            <td style="padding:24px;">
                                                <h3 style="margin:0 0 16px;color:#1A1E3F;font-size:16px;">
                                                    📋 Detalles de tu cita
                                                </h3>

                                                <table width="100%" cellpadding="6" cellspacing="0">
                                                    <tr>
                                                        <td style="color:#6b7280;font-size:14px;width:40%;">✂️ Servicio</td>
                                                        <td style="color:#111827;font-size:14px;font-weight:600;">' . htmlspecialchars($servicio) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="color:#6b7280;font-size:14px;">💈 Barbero</td>
                                                        <td style="color:#111827;font-size:14px;font-weight:600;">' . htmlspecialchars($barbero) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="color:#6b7280;font-size:14px;">📅 Fecha</td>
                                                        <td style="color:#111827;font-size:14px;font-weight:600;">' . $fechaFormateada . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="color:#6b7280;font-size:14px;">🕐 Hora</td>
                                                        <td style="color:#111827;font-size:14px;font-weight:600;">' . htmlspecialchars($hora) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="color:#6b7280;font-size:14px;">📞 Teléfono</td>
                                                        <td style="color:#111827;font-size:14px;font-weight:600;">' . htmlspecialchars($telefono) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="color:#6b7280;font-size:14px;">🔖 ID Reserva</td>
                                                        <td style="color:#111827;font-size:14px;font-weight:600;">#' . htmlspecialchars($idReserva) . '</td>
                                                    </tr>
                                                </table>

                                                <!-- Badge estado -->
                                                <div style="margin-top:20px;">
                                                    <span style="display:inline-block;padding:6px 18px;background:#FFF3CD;color:#856404;border-radius:20px;font-size:13px;font-weight:700;border:1px solid #FFD700;">
                                                        ⏳ ESTADO: PENDIENTE DE CONFIRMACIÓN
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <!-- Aviso -->
                            <tr>
                                <td style="padding:0 40px 32px;">
                                    <p style="margin:0;font-size:14px;color:#6b7280;line-height:1.6;">
                                        <strong>¿Necesitas cambiar o cancelar tu cita?</strong><br>
                                        Puedes gestionar tus citas desde tu historial en nuestra plataforma, o contactarnos directamente.
                                    </p>
                                </td>
                            </tr>

                            <!-- Footer -->
                            <tr>
                                <td style="background:#1A1E3F;padding:20px 40px;text-align:center;border-top:4px solid #FFD700;">
                                    <p style="margin:0;color:rgba(255,255,255,0.6);font-size:13px;">
                                        © 2026 · BarberShop · APT Technology<br>
                                        Este es un correo automático, por favor no respondas directamente.
                                    </p>
                                </td>
                            </tr>

                        </table>
                    </td>
                </tr>
            </table>

        </body>
        </html>';

        // ── Versión texto plano ──
        $mail->AltBody =
            "BARBERSHOP — Cita Pendiente de Confirmación\n\n" .
            "Hola, $nombreUsuario.\n\n" .
            "Hemos recibido tu solicitud de cita. Recibirás un correo cuando sea confirmada por el barbero.\n\n" .
            "DETALLES:\n" .
            "Servicio : $servicio\n" .
            "Barbero  : $barbero\n" .
            "Fecha    : $fechaFormateada\n" .
            "Hora     : $hora\n" .
            "Teléfono : $telefono\n" .
            "ID       : #$idReserva\n\n" .
            "ESTADO: PENDIENTE DE CONFIRMACIÓN\n\n" .
            "© 2026 · BarberShop · APT Technology\n" .
            "Correo automático, no responder.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("[BarberShop] Error al enviar correo de reserva: " . $mail->ErrorInfo);
        return false;
    }
}
?>