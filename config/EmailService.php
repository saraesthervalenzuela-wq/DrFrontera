<?php
/**
 * Servicio de Envío de Correos para Doctor Frontera
 * Utiliza PHPMailer para envíos profesionales y confiables
 */

// Intentar cargar PHPMailer
$phpmailer_loaded = false;
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    // Si existe Composer autoload
    require_once __DIR__ . '/../vendor/autoload.php';
    $phpmailer_loaded = class_exists('PHPMailer\PHPMailer\PHPMailer');
} elseif (file_exists(__DIR__ . '/phpmailer_autoload.php')) {
    // Si existe autoload manual
    require_once __DIR__ . '/phpmailer_autoload.php';
    $phpmailer_loaded = class_exists('PHPMailer\PHPMailer\PHPMailer');
} else {
    // Intentar carga manual directa
    $phpmailer_path = __DIR__ . '/../vendor/phpmailer/phpmailer/src/';
    if (file_exists($phpmailer_path . 'PHPMailer.php')) {
        require_once $phpmailer_path . 'Exception.php';
        require_once $phpmailer_path . 'PHPMailer.php';
        require_once $phpmailer_path . 'SMTP.php';
        $phpmailer_loaded = class_exists('PHPMailer\PHPMailer\PHPMailer');
    }
}

if (!$phpmailer_loaded) {
    error_log("ERROR: PHPMailer no encontrado. Las funciones de email no estarán disponibles.");
    error_log("Por favor instala PHPMailer: composer require phpmailer/phpmailer");
}

// Importar PHPMailer (usar nombre completo si no está disponible)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Importar CalendarHelper si existe
if (file_exists(__DIR__ . '/CalendarHelper.php')) {
    require_once __DIR__ . '/CalendarHelper.php';
} else {
    error_log("⚠️ ADVERTENCIA: CalendarHelper.php no encontrado. Las funciones de calendario no estarán disponibles.");
}

class EmailService {
    private $mailer;
    private $from_email;
    private $from_name;
    
    /**
     * Constructor
     */
    public function __construct() {
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log("ERROR: PHPMailer no está disponible. EmailService no puede funcionar.");
            $this->mailer = null;
            return;
        }
        
        $this->mailer = new PHPMailer(true);
        // Usar el dominio correcto para el remitente
        $this->from_email = 'noreply@doctorfrontera.com';
        $this->from_name = 'Doctor Frontera';
        
        $this->configureSMTP();
    }
    
    /**
     * Configurar SMTP
     */
    private function configureSMTP() {
        try {
            // Configuración SMTP para doctorfrontera.com
            // Opción 1: Usar servicio SMTP externo (recomendado)
            // Opción 2: Configurar Postfix como relay (ver instrucciones abajo)
            
            // ===== OPCIÓN 1: Servicio SMTP Externo (SendGrid, Mailgun, etc.) =====
            // Descomentar y configurar con tus credenciales:
            /*
            $this->mailer->isSMTP();
            $this->mailer->Host       = 'smtp.sendgrid.net';  // o smtp.mailgun.org, etc.
            $this->mailer->SMTPAuth   = true;
            $this->mailer->Username   = 'apikey';  // Para SendGrid
            $this->mailer->Password   = 'TU_API_KEY_AQUI';
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port       = 587;
            */
            
            // ===== OPCIÓN 2: Usar Postfix local con relay =====
            // Si tienes Postfix configurado como relay, usar localhost
            $this->mailer->isSMTP();
            $this->mailer->Host       = 'localhost';
            $this->mailer->SMTPAuth   = false;
            $this->mailer->SMTPSecure = '';
            $this->mailer->Port       = 25;
            $this->mailer->CharSet    = 'UTF-8';
            
            // ===== OPCIÓN 3: Servidor SMTP del dominio =====
            // Si tienes un servidor SMTP configurado para doctorfrontera.com:
            /*
            $this->mailer->isSMTP();
            $this->mailer->Host       = 'mail.doctorfrontera.com';  // o smtp.doctorfrontera.com
            $this->mailer->SMTPAuth   = true;
            $this->mailer->Username   = 'noreply@doctorfrontera.com';
            $this->mailer->Password   = 'TU_CONTRASEÑA_AQUI';
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port       = 587;
            $this->mailer->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            */
            
            // Timeout más largo para conexiones lentas
            $this->mailer->Timeout = 30;
            
            // Si localhost no funciona, se puede cambiar a un servidor SMTP externo:
            // Descomentar y configurar con tus credenciales:
            /*
            $this->mailer->Host       = 'smtp.gmail.com';  // o tu servidor SMTP
            $this->mailer->SMTPAuth   = true;
            $this->mailer->Username   = 'tu-email@gmail.com';
            $this->mailer->Password   = 'tu-contraseña-app';
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port       = 587;
            */
            
            // Configuración del remitente
            $this->mailer->setFrom($this->from_email, $this->from_name);
            
            // Timeout más largo para conexiones lentas
            $this->mailer->Timeout = 30;
            
        } catch (Exception $e) {
            error_log("Error configurando SMTP: " . $e->getMessage());
            // Si falla SMTP, intentar con mail()
            try {
                $this->mailer->isMail();
            } catch (Exception $e2) {
                error_log("Error configurando mail(): " . $e2->getMessage());
            }
        }
    }
    
    /**
     * Enviar correo genérico
     */
    public function send($to, $subject, $htmlBody, $textBody = null, $attachments = []) {
        if (!$this->mailer) {
            error_log("ERROR: PHPMailer no está disponible. No se puede enviar email a: $to");
            return false;
        }
        
        try {
            error_log("=== INICIANDO ENVÍO DE EMAIL ===");
            error_log("Destinatario: $to");
            error_log("Asunto: $subject");
            error_log("Attachments: " . count($attachments));
            
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            
            $this->mailer->addAddress($to);
            $this->mailer->Subject = $subject;
            $this->mailer->isHTML(true);
            $this->mailer->Body = $htmlBody;
            
            if ($textBody) {
                $this->mailer->AltBody = $textBody;
            }
            
            // Agregar archivos adjuntos si existen
            if (!empty($attachments)) {
                foreach ($attachments as $attachment) {
                    if (isset($attachment['path']) && file_exists($attachment['path'])) {
                        $name = $attachment['name'] ?? basename($attachment['path']);
                        $this->mailer->addAttachment($attachment['path'], $name);
                        error_log("Adjunto agregado desde archivo: $name");
                    } elseif (isset($attachment['data']) && isset($attachment['name'])) {
                        // Adjuntar desde string (datos en memoria)
                        $this->mailer->addStringAttachment($attachment['data'], $attachment['name']);
                        error_log("Adjunto agregado desde memoria: {$attachment['name']}");
                    }
                }
            }
            
            error_log("Intentando enviar email...");
            $result = $this->mailer->send();
            
            if ($result) {
                error_log("✅ Email enviado exitosamente a: $to - Asunto: $subject");
            } else {
                error_log("❌ Falló el envío pero no lanzó excepción");
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("❌ EXCEPCIÓN al enviar email a $to: " . $e->getMessage());
            error_log("❌ ErrorInfo PHPMailer: " . $this->mailer->ErrorInfo);
            return false;
        }
    }
    
    /**
     * CITA CREADA - Email al paciente confirmando recepción (SIN CALENDARIO)
     */
    public function enviarCitaCreada($citaData) {
        $subject = "✅ Solicitud de Cita Recibida - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaCreada($citaData);
        $textBody = $this->getTextoPlano($citaData, 'creada');
        
        // SIN archivo .ics - solo confirmación de recepción
        return $this->send($citaData['paciente_email'], $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA CREADA - Email al doctor notificando nueva solicitud (SIN CALENDARIO)
     */
    public function enviarNotificacionNuevaCita($citaData, $medicoEmail) {
        $subject = "🔔 Nueva Solicitud de Cita - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaNotificacionMedico($citaData);
        $textBody = "Nueva solicitud de cita de {$citaData['paciente_nombre']} para el {$citaData['fecha_formateada']} a las {$citaData['hora_inicio']}.";
        
        // SIN archivo .ics - solo notificación de solicitud pendiente
        return $this->send($medicoEmail, $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA CONFIRMADA - Email al paciente (CON CALENDARIO)
     */
    public function enviarCitaConfirmada($citaData) {
        $subject = "✅ Cita Confirmada - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaConfirmada($citaData);
        $textBody = $this->getTextoPlano($citaData, 'confirmada');
        
        $attachments = [];
        
        // Generar archivo .ics solo si CalendarHelper existe
        if (class_exists('CalendarHelper')) {
            try {
                $icsData = CalendarHelper::generarICS($citaData);
                $icsFilename = 'cita-' . $citaData['cita_id'] . '.ics';
                
                $attachments[] = [
                    'data' => $icsData,
                    'name' => $icsFilename
                ];
            } catch (Exception $e) {
                error_log("⚠️ Error generando archivo .ics: " . $e->getMessage());
            }
        }
        
        return $this->send($citaData['paciente_email'], $subject, $htmlBody, $textBody, $attachments);
    }
    
    /**
     * CITA CONFIRMADA - Email al médico (CON CALENDARIO)
     */
    public function enviarCitaConfirmadaMedico($citaData, $medicoEmail) {
        $subject = "✅ Cita Confirmada - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaConfirmadaMedico($citaData);
        $textBody = "Cita confirmada con {$citaData['paciente_nombre']} para el {$citaData['fecha_formateada']} a las {$citaData['hora_inicio']}.";
        
        $attachments = [];
        
        // Generar archivo .ics solo si CalendarHelper existe
        if (class_exists('CalendarHelper')) {
            try {
                $icsData = CalendarHelper::generarICS($citaData);
                $icsFilename = 'cita-' . $citaData['cita_id'] . '.ics';
                
                $attachments[] = [
                    'data' => $icsData,
                    'name' => $icsFilename
                ];
            } catch (Exception $e) {
                error_log("⚠️ Error generando archivo .ics: " . $e->getMessage());
            }
        }
        
        return $this->send($medicoEmail, $subject, $htmlBody, $textBody, $attachments);
    }
    
    /**
     * CITA RECHAZADA - Email al paciente
     */
    public function enviarCitaRechazada($citaData) {
        $subject = "❌ Cita No Disponible - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaRechazada($citaData);
        $textBody = $this->getTextoPlano($citaData, 'rechazada');
        
        return $this->send($citaData['paciente_email'], $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA RECHAZADA - Email al médico (confirmación)
     */
    public function enviarCitaRechazadaMedico($citaData, $medicoEmail) {
        $subject = "❌ Cita Rechazada - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaRechazadaMedico($citaData);
        $textBody = "Has rechazado la solicitud de cita de {$citaData['paciente_nombre']} para el {$citaData['fecha_formateada']}.";
        
        return $this->send($medicoEmail, $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA CANCELADA - Email al paciente
     */
    public function enviarCitaCancelada($citaData) {
        $subject = "⚠️ Cita Cancelada - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaCancelada($citaData);
        $textBody = $this->getTextoPlano($citaData, 'cancelada');
        
        return $this->send($citaData['paciente_email'], $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA CANCELADA - Email al médico (notificación)
     */
    public function enviarCitaCanceladaMedico($citaData, $medicoEmail) {
        $subject = "⚠️ Cita Cancelada - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaCanceladaMedico($citaData);
        $textBody = "Se ha cancelado la cita con {$citaData['paciente_nombre']} del {$citaData['fecha_formateada']}.";
        
        return $this->send($medicoEmail, $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA COMPLETADA - Email al paciente (agradecimiento)
     */
    public function enviarCitaCompletada($citaData) {
        $subject = "✅ Gracias por tu Visita - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaCompletada($citaData);
        $textBody = $this->getTextoPlano($citaData, 'completada');
        
        return $this->send($citaData['paciente_email'], $subject, $htmlBody, $textBody);
    }
    
    /**
     * CITA COMPLETADA - Email al médico (confirmación)
     */
    public function enviarCitaCompletadaMedico($citaData, $medicoEmail) {
        $subject = "✅ Cita Completada - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaCitaCompletadaMedico($citaData);
        $textBody = "Cita completada con {$citaData['paciente_nombre']} del {$citaData['fecha_formateada']}.";
        
        return $this->send($medicoEmail, $subject, $htmlBody, $textBody);
    }
    
    /**
     * RECORDATORIO DE CITA - 24 horas antes (CON CALENDARIO)
     */
    public function enviarRecordatorioCita($citaData) {
        $subject = "🔔 Recordatorio de Cita - Doctor Frontera";
        
        $htmlBody = $this->getPlantillaRecordatorio($citaData);
        $textBody = $this->getTextoPlano($citaData, 'recordatorio');
        
        $attachments = [];
        
        // Generar archivo .ics solo si CalendarHelper existe
        if (class_exists('CalendarHelper')) {
            try {
                $icsData = CalendarHelper::generarICS($citaData);
                $icsFilename = 'cita-' . $citaData['cita_id'] . '.ics';
                
                $attachments[] = [
                    'data' => $icsData,
                    'name' => $icsFilename
                ];
            } catch (Exception $e) {
                error_log("⚠️ Error generando archivo .ics: " . $e->getMessage());
            }
        }
        
        return $this->send($citaData['paciente_email'], $subject, $htmlBody, $textBody, $attachments);
    }
    
    // ============================================
    // PLANTILLAS HTML
    // ============================================
    
    /**
     * Plantilla base para todos los correos
     */
    private function getPlantillaBase($contenido) {
        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Frontera</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7fa;
        }
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #2c5282 0%, #1a365d 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .content {
            padding: 40px 30px;
            color: #333;
            line-height: 1.6;
        }
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #2c5282;
            padding: 20px;
            margin: 20px 0;
            border-radius: 6px;
        }
        .info-row {
            margin: 10px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .info-label {
            font-weight: 600;
            color: #2c5282;
            margin-right: 10px;
        }
        .info-value {
            color: #333;
            text-align: right;
            flex: 1;
        }
        .button {
            display: inline-block;
            padding: 14px 32px;
            background-color: #2c5282;
            color: white !important;
            text-decoration: none;
            border-radius: 8px;
            margin: 20px 0;
            font-weight: 600;
            text-align: center;
        }
        .button:hover {
            background-color: #1a365d;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 25px 30px;
            text-align: center;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #e9ecef;
        }
        .footer a {
            color: #2c5282;
            text-decoration: none;
        }
        .alert-success {
            background-color: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
            padding: 15px;
            margin: 20px 0;
            border-radius: 6px;
        }
        .alert-warning {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
            padding: 15px;
            margin: 20px 0;
            border-radius: 6px;
        }
        .alert-danger {
            background-color: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
            padding: 15px;
            margin: 20px 0;
            border-radius: 6px;
        }
        .divider {
            height: 1px;
            background-color: #e9ecef;
            margin: 25px 0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>🏥 Doctor Frontera</h1>
        </div>
        <div class="content">
            $contenido
        </div>
        <div class="footer">
            <p><strong>Doctor Frontera</strong></p>
            <p>Tu plataforma de salud de confianza en Tijuana</p>
            <p>
                <a href="https://v1.doctorfrontera.vacunamex.com">Visitar sitio web</a> | 
                <a href="mailto:contacto@doctorfrontera.com">Contacto</a>
            </p>
            <p style="font-size: 12px; color: #999; margin-top: 15px;">
                Este es un correo automático, por favor no responder directamente.
            </p>
        </div>
    </div>
</body>
</html>
HTML;
    }
    
    /**
     * Plantilla: Cita Creada
     */
    private function getPlantillaCitaCreada($data) {
        $contenido = <<<HTML
<h2 style="color: #2c5282; margin-top: 0;">¡Solicitud Recibida!</h2>
<p>Hola <strong>{$data['paciente_nombre']}</strong>,</p>
<p>Hemos recibido tu solicitud de cita. El doctor revisará tu petición y te contactaremos pronto.</p>

<div class="alert-success">
    <strong>✅ Solicitud enviada exitosamente</strong>
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Solicitud</h3>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">👨‍⚕️ Doctor:</span>
        <span class="info-value">{$data['medico_nombre']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📍 Consultorio:</span>
        <span class="info-value">{$data['consultorio']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📋 Tipo de Consulta:</span>
        <span class="info-value">{$data['tipo_consulta']}</span>
    </div>
</div>

<p><strong>¿Qué sigue?</strong></p>
<ol>
    <li>El doctor revisará tu solicitud</li>
    <li>Recibirás un correo de confirmación o se te contactará para reagendar</li>
    <li>Te enviaremos un recordatorio 24 horas antes de tu cita</li>
</ol>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com" class="button">Ver Mi Cita</a>
</div>

<div class="divider"></div>

<p style="font-size: 14px; color: #666;">
    <strong>Nota importante:</strong> Si necesitas cancelar o reagendar, contáctanos con al menos 24 horas de anticipación.
</p>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Notificación al Médico
     */
    private function getPlantillaNotificacionMedico($data) {
        $contenido = <<<HTML
<h2 style="color: #2c5282; margin-top: 0;">🔔 Nueva Solicitud de Cita</h2>
<p>Hola Doctor <strong>{$data['medico_nombre']}</strong>,</p>
<p>Has recibido una nueva solicitud de cita.</p>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Información del Paciente</h3>
    <div class="info-row">
        <span class="info-label">👤 Paciente:</span>
        <span class="info-value">{$data['paciente_nombre']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📧 Email:</span>
        <span class="info-value">{$data['paciente_email']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📱 Teléfono:</span>
        <span class="info-value">{$data['paciente_telefono']}</span>
    </div>
    <div class="divider"></div>
    <div class="info-row">
        <span class="info-label">📅 Fecha Solicitada:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📋 Tipo:</span>
        <span class="info-value">{$data['tipo_consulta']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 15px;">
        <strong style="color: #2c5282;">Motivo de Consulta:</strong>
        <p style="margin: 10px 0; padding: 10px; background: white; border-radius: 4px;">
            {$data['motivo_consulta']}
        </p>
    </div>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com/mi-perfil.php?section=mis-citas" class="button">Revisar en el Panel</a>
</div>

<p style="font-size: 14px; color: #666;">
    Ingresa a tu panel de control para aceptar o rechazar esta cita.
</p>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Confirmada
     */
    private function getPlantillaCitaConfirmada($data) {
        // Generar botones de calendario solo si CalendarHelper existe
        $botonesCalendario = '';
        if (class_exists('CalendarHelper')) {
            $botonesCalendario = CalendarHelper::generarBotonesCalendario($data);
        }
        
        $contenido = <<<HTML
<h2 style="color: #28a745; margin-top: 0;">✅ ¡Tu Cita ha sido Confirmada!</h2>
<p>Hola <strong>{$data['paciente_nombre']}</strong>,</p>
<p>Excelentes noticias, tu cita ha sido <strong>confirmada</strong> por el doctor.</p>

<div class="alert-success">
    <strong>✅ Cita Confirmada</strong><br>
    Tu cita está agendada y lista.
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de tu Cita</h3>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value"><strong>{$data['fecha_formateada']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value"><strong>{$data['hora_inicio']} - {$data['hora_fin']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">👨‍⚕️ Doctor:</span>
        <span class="info-value">{$data['medico_nombre']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📍 Consultorio:</span>
        <span class="info-value">{$data['consultorio']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Dirección:</strong>
        <p style="margin: 5px 0;">{$data['direccion']}</p>
    </div>
</div>

{$botonesCalendario}

<div style="background: #fff3cd; padding: 15px; border-radius: 6px; border-left: 4px solid #ffc107; margin: 20px 0;">
    <strong>⏰ Recordatorio:</strong><br>
    Por favor llega <strong>10 minutos antes</strong> de tu cita.
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com" class="button">Ver Detalles</a>
</div>

<p style="font-size: 14px; color: #666;">
    <strong>¿Necesitas cancelar?</strong> Contáctanos con al menos 24 horas de anticipación.
</p>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Confirmada (para médico)
     */
    private function getPlantillaCitaConfirmadaMedico($data) {
        // Generar botones de calendario solo si CalendarHelper existe
        $botonesCalendario = '';
        if (class_exists('CalendarHelper')) {
            $botonesCalendario = CalendarHelper::generarBotonesCalendario($data);
        }
        
        $contenido = <<<HTML
<h2 style="color: #28a745; margin-top: 0;">✅ Cita Confirmada</h2>
<p>Hola Dr. <strong>{$data['medico_nombre']}</strong>,</p>
<p>Has confirmado exitosamente la cita con <strong>{$data['paciente_nombre']}</strong>.</p>

<div class="alert-success">
    <strong>✅ Cita Confirmada y Agendada</strong><br>
    El paciente ha sido notificado.
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Cita</h3>
    <div class="info-row">
        <span class="info-label">👤 Paciente:</span>
        <span class="info-value"><strong>{$data['paciente_nombre']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">📧 Email:</span>
        <span class="info-value">{$data['paciente_email']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📱 Teléfono:</span>
        <span class="info-value">{$data['paciente_telefono']}</span>
    </div>
    <div class="divider"></div>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value"><strong>{$data['fecha_formateada']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value"><strong>{$data['hora_inicio']} - {$data['hora_fin']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">📍 Consultorio:</span>
        <span class="info-value">{$data['consultorio']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Motivo de Consulta:</strong>
        <p style="margin: 5px 0;">{$data['motivo_consulta']}</p>
    </div>
</div>

{$botonesCalendario}

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com/mi-perfil.php?section=mis-citas" class="button">Ver Mis Citas</a>
</div>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Rechazada
     */
    private function getPlantillaCitaRechazada($data) {
        $motivo = !empty($data['motivo_cancelacion']) ? $data['motivo_cancelacion'] : 'El horario solicitado no está disponible.';
        
        $contenido = <<<HTML
<h2 style="color: #dc3545; margin-top: 0;">❌ Sobre tu Solicitud de Cita</h2>
<p>Hola <strong>{$data['paciente_nombre']}</strong>,</p>
<p>Lamentablemente el horario que solicitaste no está disponible.</p>

<div class="alert-danger">
    <strong>Horario No Disponible</strong>
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Solicitud</h3>
    <div class="info-row">
        <span class="info-label">📅 Fecha Solicitada:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Motivo:</strong>
        <p style="margin: 5px 0; color: #721c24;">{$motivo}</p>
    </div>
</div>

<p><strong>¿Qué puedes hacer?</strong></p>
<ul>
    <li>Seleccionar otro horario disponible</li>
    <li>Contactar directamente al consultorio</li>
    <li>Intentar con otra fecha</li>
</ul>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com" class="button">Agendar Nuevo Horario</a>
</div>

<p style="font-size: 14px; color: #666;">
    Sentimos las molestias. Estamos aquí para ayudarte a encontrar el mejor horario.
</p>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Rechazada (para médico)
     */
    private function getPlantillaCitaRechazadaMedico($data) {
        $motivo = !empty($data['motivo_cancelacion']) ? $data['motivo_cancelacion'] : 'Horario no disponible.';
        
        $contenido = <<<HTML
<h2 style="color: #dc3545; margin-top: 0;">❌ Cita Rechazada</h2>
<p>Hola Dr. <strong>{$data['medico_nombre']}</strong>,</p>
<p>Has rechazado la solicitud de cita de <strong>{$data['paciente_nombre']}</strong>.</p>

<div class="alert-danger">
    <strong>Solicitud Rechazada</strong><br>
    El paciente ha sido notificado.
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Solicitud Rechazada</h3>
    <div class="info-row">
        <span class="info-label">👤 Paciente:</span>
        <span class="info-value"><strong>{$data['paciente_nombre']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">📧 Email:</span>
        <span class="info-value">{$data['paciente_email']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📱 Teléfono:</span>
        <span class="info-value">{$data['paciente_telefono']}</span>
    </div>
    <div class="divider"></div>
    <div class="info-row">
        <span class="info-label">📅 Fecha Solicitada:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Motivo del Rechazo:</strong>
        <p style="margin: 5px 0; color: #721c24;">{$motivo}</p>
    </div>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com/mi-perfil.php?section=mis-citas" class="button">Ver Mis Citas</a>
</div>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Cancelada
     */
    private function getPlantillaCitaCancelada($data) {
        $motivo = !empty($data['motivo_cancelacion']) ? $data['motivo_cancelacion'] : 'Sin motivo especificado.';
        
        $contenido = <<<HTML
<h2 style="color: #ffc107; margin-top: 0;">⚠️ Cita Cancelada</h2>
<p>Hola <strong>{$data['paciente_nombre']}</strong>,</p>
<p>Te informamos que tu cita ha sido <strong>cancelada</strong>.</p>

<div class="alert-warning">
    <strong>Cita Cancelada</strong>
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Cita Cancelada</h3>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">👨‍⚕️ Doctor:</span>
        <span class="info-value">{$data['medico_nombre']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Motivo:</strong>
        <p style="margin: 5px 0;">{$motivo}</p>
    </div>
</div>

<p>Si necesitas reagendar, puedes hacerlo en cualquier momento.</p>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com" class="button">Agendar Nueva Cita</a>
</div>

<p style="font-size: 14px; color: #666;">
    Cualquier duda o pregunta, estamos para ayudarte.
</p>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Cancelada (para médico)
     */
    private function getPlantillaCitaCanceladaMedico($data) {
        $motivo = !empty($data['motivo_cancelacion']) ? $data['motivo_cancelacion'] : 'Sin motivo especificado.';
        
        $contenido = <<<HTML
<h2 style="color: #ffc107; margin-top: 0;">⚠️ Cita Cancelada</h2>
<p>Hola Dr. <strong>{$data['medico_nombre']}</strong>,</p>
<p>Se ha cancelado la cita con <strong>{$data['paciente_nombre']}</strong>.</p>

<div class="alert-warning">
    <strong>Cita Cancelada</strong><br>
    El paciente ha sido notificado.
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Cita Cancelada</h3>
    <div class="info-row">
        <span class="info-label">👤 Paciente:</span>
        <span class="info-value"><strong>{$data['paciente_nombre']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">📧 Email:</span>
        <span class="info-value">{$data['paciente_email']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📱 Teléfono:</span>
        <span class="info-value">{$data['paciente_telefono']}</span>
    </div>
    <div class="divider"></div>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Motivo de Cancelación:</strong>
        <p style="margin: 5px 0;">{$motivo}</p>
    </div>
</div>

<div style="background: #fff3cd; padding: 15px; border-radius: 6px; border-left: 4px solid #ffc107; margin: 20px 0;">
    <strong>📋 Nota:</strong><br>
    El horario ahora está disponible para otras citas.
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com/mi-perfil.php?section=mis-citas" class="button">Ver Mis Citas</a>
</div>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Completada
     */
    private function getPlantillaCitaCompletada($data) {
        // Preparar notas de consulta si existen
        $notasHtml = '';
        if (!empty($data['notas_consulta'])) {
            $notasEscapadas = htmlspecialchars($data['notas_consulta'], ENT_QUOTES, 'UTF-8');
            $notasHtml = <<<HTML
<div style="background: #e7f3ff; padding: 15px; border-radius: 6px; border-left: 4px solid #2c5282; margin: 20px 0;">
    <strong style="color: #2c5282;">📋 Notas de la Consulta:</strong>
    <p style="margin: 10px 0; white-space: pre-wrap; line-height: 1.6;">{$notasEscapadas}</p>
</div>
HTML;
        }
        
        // Preparar enlace al perfil del médico
        // Por ahora usar directorio general, luego ajustaremos con el slug correcto
        $perfilMedicoUrl = 'https://v1.doctorfrontera.vacunamex.com/medicos/';
        if (!empty($data['medico_slug'])) {
            $perfilMedicoUrl = 'https://v1.doctorfrontera.vacunamex.com/medicos/perfil.php?slug=' . urlencode($data['medico_slug']);
        }
        
        $contenido = <<<HTML
<h2 style="color: #28a745; margin-top: 0;">✅ Gracias por tu Visita</h2>
<p>Hola <strong>{$data['paciente_nombre']}</strong>,</p>
<p>Gracias por confiar en nosotros. Tu cita ha sido <strong>completada</strong> exitosamente.</p>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de la Consulta</h3>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">👨‍⚕️ Doctor:</span>
        <span class="info-value">{$data['medico_nombre']}</span>
    </div>
</div>

{$notasHtml}

<p><strong>Esperamos haberte ayudado</strong></p>
<p>Si tienes alguna pregunta sobre tu consulta o necesitas agendar un seguimiento con <strong>{$data['medico_nombre']}</strong>, no dudes en contactarnos.</p>

<div style="text-align: center; margin: 30px 0;">
    <a href="{$perfilMedicoUrl}" class="button">Ver Médicos Disponibles</a>
</div>

<div style="background: #d4edda; padding: 15px; border-radius: 6px; border-left: 4px solid #28a745; margin: 20px 0;">
    <strong>💚 Cuida tu salud</strong><br>
    Recuerda seguir las indicaciones de tu médico.
</div>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Cita Completada (para médico)
     */
    private function getPlantillaCitaCompletadaMedico($data) {
        // Preparar notas de consulta si existen
        $notasHtml = '';
        if (!empty($data['notas_consulta'])) {
            $notasEscapadas = htmlspecialchars($data['notas_consulta'], ENT_QUOTES, 'UTF-8');
            $notasHtml = <<<HTML
<div style="background: #e7f3ff; padding: 15px; border-radius: 6px; border-left: 4px solid #2c5282; margin: 20px 0;">
    <strong style="color: #2c5282;">📋 Notas de la Consulta:</strong>
    <p style="margin: 10px 0; white-space: pre-wrap; line-height: 1.6;">{$notasEscapadas}</p>
</div>
HTML;
        }
        
        $contenido = <<<HTML
<h2 style="color: #28a745; margin-top: 0;">✅ Cita Completada</h2>
<p>Hola Dr. <strong>{$data['medico_nombre']}</strong>,</p>
<p>Has marcado como completada la cita con <strong>{$data['paciente_nombre']}</strong>.</p>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Resumen de la Consulta</h3>
    <div class="info-row">
        <span class="info-label">👤 Paciente:</span>
        <span class="info-value"><strong>{$data['paciente_nombre']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value">{$data['fecha_formateada']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value">{$data['hora_inicio']} - {$data['hora_fin']}</span>
    </div>
</div>

{$notasHtml}

<div style="background: #d4edda; padding: 15px; border-radius: 6px; border-left: 4px solid #28a745; margin: 20px 0;">
    <strong>✅ Consulta Finalizada</strong><br>
    El paciente ha sido notificado del cierre de su cita.
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com/mi-perfil.php?section=mis-citas" class="button">Ver Mis Citas</a>
</div>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Plantilla: Recordatorio de Cita
     */
    private function getPlantillaRecordatorio($data) {
        // Generar botones de calendario solo si CalendarHelper existe
        $botonesCalendario = '';
        if (class_exists('CalendarHelper')) {
            $botonesCalendario = CalendarHelper::generarBotonesCalendario($data);
        }
        
        $contenido = <<<HTML
<h2 style="color: #2c5282; margin-top: 0;">🔔 Recordatorio de Cita</h2>
<p>Hola <strong>{$data['paciente_nombre']}</strong>,</p>
<p>Este es un recordatorio de tu cita <strong>mañana</strong>.</p>

<div class="alert-warning">
    <strong>⏰ Tu cita es mañana</strong>
</div>

<div class="info-box">
    <h3 style="margin-top: 0; color: #2c5282;">Detalles de tu Cita</h3>
    <div class="info-row">
        <span class="info-label">📅 Fecha:</span>
        <span class="info-value"><strong>{$data['fecha_formateada']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">⏰ Horario:</span>
        <span class="info-value"><strong>{$data['hora_inicio']} - {$data['hora_fin']}</strong></span>
    </div>
    <div class="info-row">
        <span class="info-label">👨‍⚕️ Doctor:</span>
        <span class="info-value">{$data['medico_nombre']}</span>
    </div>
    <div class="info-row">
        <span class="info-label">📍 Consultorio:</span>
        <span class="info-value">{$data['consultorio']}</span>
    </div>
    <div class="divider"></div>
    <div style="margin-top: 10px;">
        <strong style="color: #2c5282;">Dirección:</strong>
        <p style="margin: 5px 0;">{$data['direccion']}</p>
    </div>
</div>

{$botonesCalendario}

<div style="background: #fff3cd; padding: 15px; border-radius: 6px; border-left: 4px solid #ffc107; margin: 20px 0;">
    <strong>📋 Recomendaciones:</strong>
    <ul style="margin: 10px 0; padding-left: 20px;">
        <li>Llega 10 minutos antes</li>
        <li>Trae tu identificación</li>
        <li>Trae estudios previos si los tienes</li>
    </ul>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://v1.doctorfrontera.vacunamex.com" class="button">Ver Detalles</a>
</div>

<p style="font-size: 14px; color: #666;">
    <strong>¿Necesitas cancelar?</strong> Contáctanos lo antes posible.
</p>
HTML;
        
        return $this->getPlantillaBase($contenido);
    }
    
    /**
     * Generar texto plano alternativo
     */
    private function getTextoPlano($data, $tipo) {
        $textos = [
            'creada' => "Hola {$data['paciente_nombre']}, hemos recibido tu solicitud de cita para el {$data['fecha_formateada']} a las {$data['hora_inicio']}. El doctor la revisará pronto.",
            'confirmada' => "¡Tu cita ha sido confirmada! Fecha: {$data['fecha_formateada']} a las {$data['hora_inicio']}. Te esperamos.",
            'rechazada' => "Lamentablemente el horario solicitado ({$data['fecha_formateada']} a las {$data['hora_inicio']}) no está disponible. Por favor elige otro horario.",
            'cancelada' => "Tu cita del {$data['fecha_formateada']} a las {$data['hora_inicio']} ha sido cancelada.",
            'completada' => "Gracias por tu visita. Tu cita del {$data['fecha_formateada']} ha sido completada.",
            'recordatorio' => "Recordatorio: Tienes una cita mañana {$data['fecha_formateada']} a las {$data['hora_inicio']}."
        ];
        
        return $textos[$tipo] ?? "Notificación de cita - Doctor Frontera";
    }
}