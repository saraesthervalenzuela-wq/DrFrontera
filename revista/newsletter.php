<?php
/**
 * Sistema de Newsletter - Doctor Frontera
 * Gestiona suscripciones y envío de newsletters
 */

require_once '../config/config.php';
require_once '../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $db = getDB();
    
    switch ($action) {
        case 'suscribir':
            suscribirNewsletter($db);
            break;
            
        case 'confirmar':
            confirmarSuscripcion($db);
            break;
            
        case 'desuscribir':
            desuscribirNewsletter($db);
            break;
            
        case 'obtener_categorias':
            obtenerCategorias($db);
            break;
            
        case 'enviar_newsletter':
            // Solo para administradores
            if (!isAdmin()) {
                throw new Exception('Acceso denegado');
            }
            enviarNewsletter($db);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function suscribirNewsletter($db) {
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $categorias = $_POST['categorias'] ?? [];
    $nombre = sanitize($_POST['nombre'] ?? '');
    
    if (!$email) {
        throw new Exception('Email inválido');
    }
    
    // Verificar si ya está suscrito
    $existente = $db->selectOne(
        "SELECT * FROM newsletter_suscriptores WHERE email = ?",
        [$email]
    );
    
    if ($existente) {
        if ($existente['estado'] === 'activo') {
            throw new Exception('Ya estás suscrito a nuestro newsletter');
        } else {
            // Reactivar suscripción existente
            $token = generateRandomString(32);
            $db->execute(
                "UPDATE newsletter_suscriptores SET token = ?, estado = 'pendiente', fecha_actualizacion = NOW() WHERE email = ?",
                [$token, $email]
            );
        }
    } else {
        // Nueva suscripción
        $token = generateRandomString(32);
        $db->execute(
            "INSERT INTO newsletter_suscriptores (email, nombre, token, estado, ip_address, user_agent, fecha_suscripcion) 
             VALUES (?, ?, ?, 'pendiente', ?, ?, NOW())",
            [
                $email,
                $nombre,
                $token,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]
        );
        
        $suscriptorId = $db->lastInsertId();
        
        // Guardar categorías de interés
        if (!empty($categorias)) {
            foreach ($categorias as $categoriaId) {
                $db->execute(
                    "INSERT INTO newsletter_categorias (suscriptor_id, categoria_id) VALUES (?, ?)",
                    [$suscriptorId, intval($categoriaId)]
                );
            }
        }
    }
    
    // Enviar email de confirmación
    $confirmUrl = SITE_URL . "/revista/newsletter.php?action=confirmar&token=" . $token;
    
    $subject = "Confirma tu suscripción a " . SITE_NAME;
    $message = generarEmailConfirmacion($email, $nombre, $confirmUrl);
    
    if (enviarEmail($email, $subject, $message)) {
        echo json_encode([
            'success' => true,
            'message' => 'Te hemos enviado un email de confirmación. Revisa tu bandeja de entrada.',
            'action_required' => 'check_email'
        ]);
    } else {
        throw new Exception('Error al enviar email de confirmación');
    }
}

function confirmarSuscripcion($db) {
    $token = $_GET['token'] ?? '';
    
    if (empty($token)) {
        throw new Exception('Token inválido');
    }
    
    $suscriptor = $db->selectOne(
        "SELECT * FROM newsletter_suscriptores WHERE token = ? AND estado = 'pendiente'",
        [$token]
    );
    
    if (!$suscriptor) {
        throw new Exception('Token no válido o suscripción ya confirmada');
    }
    
    // Confirmar suscripción
    $db->execute(
        "UPDATE newsletter_suscriptores SET estado = 'activo', fecha_confirmacion = NOW(), token = NULL WHERE id = ?",
        [$suscriptor['id']]
    );
    
    // Si es una petición AJAX
    if (isset($_POST['ajax']) || isset($_GET['ajax'])) {
        echo json_encode([
            'success' => true,
            'message' => '¡Suscripción confirmada! Comenzarás a recibir nuestro newsletter.',
            'redirect' => '/revista/'
        ]);
    } else {
        // Redirección HTML
        header('Location: ' . SITE_URL . '/revista/?newsletter=confirmed');
        exit;
    }
}

function desuscribirNewsletter($db) {
    $email = filter_var($_POST['email'] ?? $_GET['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $token = $_POST['token'] ?? $_GET['token'] ?? '';
    
    if (!$email) {
        throw new Exception('Email requerido');
    }
    
    $whereClause = "email = ?";
    $params = [$email];
    
    if ($token) {
        $whereClause .= " AND token = ?";
        $params[] = $token;
    }
    
    $result = $db->execute(
        "UPDATE newsletter_suscriptores SET estado = 'desuscrito', fecha_desuscripcion = NOW() WHERE $whereClause",
        $params
    );
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Te has desuscrito exitosamente. Lamentamos verte partir.'
        ]);
    } else {
        throw new Exception('No se encontró la suscripción');
    }
}

function obtenerCategorias($db) {
    $categorias = $db->select(
        "SELECT id, nombre, descripcion, color FROM categorias_noticias WHERE activo = 1 ORDER BY nombre"
    );
    
    echo json_encode([
        'success' => true,
        'categorias' => $categorias
    ]);
}

function enviarNewsletter($db) {
    $asunto = sanitize($_POST['asunto'] ?? '');
    $contenido = $_POST['contenido'] ?? '';
    $categorias = $_POST['categorias'] ?? [];
    $tipoEnvio = $_POST['tipo_envio'] ?? 'todos'; // todos, categorias, prueba
    
    if (empty($asunto) || empty($contenido)) {
        throw new Exception('Asunto y contenido son requeridos');
    }
    
    // Construir consulta de suscriptores
    $whereClause = "estado = 'activo'";
    $params = [];
    
    if ($tipoEnvio === 'categorias' && !empty($categorias)) {
        $placeholders = str_repeat('?,', count($categorias) - 1) . '?';
        $whereClause .= " AND id IN (
            SELECT DISTINCT suscriptor_id 
            FROM newsletter_categorias 
            WHERE categoria_id IN ($placeholders)
        )";
        $params = $categorias;
    } elseif ($tipoEnvio === 'prueba') {
        // Solo enviar al administrador actual
        $currentUser = getCurrentUser();
        $whereClause .= " AND email = ?";
        $params[] = $currentUser['email'];
    }
    
    $suscriptores = $db->select(
        "SELECT * FROM newsletter_suscriptores WHERE $whereClause",
        $params
    );
    
    if (empty($suscriptores)) {
        throw new Exception('No hay suscriptores para enviar');
    }
    
    // Crear registro del envío
    $envioId = $db->execute(
        "INSERT INTO newsletter_envios (asunto, contenido, tipo_envio, total_destinatarios, estado, fecha_envio, usuario_id) 
         VALUES (?, ?, ?, ?, 'enviando', NOW(), ?)",
        [$asunto, $contenido, $tipoEnvio, count($suscriptores), getCurrentUser()['id']]
    );
    
    $enviadosExitosos = 0;
    $errores = [];
    
    foreach ($suscriptores as $suscriptor) {
        try {
            $contenidoPersonalizado = personalizarContenido($contenido, $suscriptor);
            $emailHtml = generarEmailNewsletter($contenidoPersonalizado, $suscriptor, $asunto);
            
            if (enviarEmail($suscriptor['email'], $asunto, $emailHtml)) {
                $enviadosExitosos++;
                
                // Registrar envío individual
                $db->execute(
                    "INSERT INTO newsletter_envios_individuales (envio_id, suscriptor_id, estado, fecha_envio) 
                     VALUES (?, ?, 'enviado', NOW())",
                    [$envioId, $suscriptor['id']]
                );
            } else {
                $errores[] = $suscriptor['email'];
            }
        } catch (Exception $e) {
            $errores[] = $suscriptor['email'] . ': ' . $e->getMessage();
        }
    }
    
    // Actualizar registro del envío
    $estado = $enviadosExitosos > 0 ? ($enviadosExitosos === count($suscriptores) ? 'completado' : 'parcial') : 'fallido';
    $db->execute(
        "UPDATE newsletter_envios SET estado = ?, enviados_exitosos = ?, errores = ?, fecha_completado = NOW() WHERE id = ?",
        [$estado, $enviadosExitosos, json_encode($errores), $envioId]
    );
    
    echo json_encode([
        'success' => true,
        'message' => "Newsletter enviado. $enviadosExitosos de " . count($suscriptores) . " emails enviados exitosamente.",
        'enviados' => $enviadosExitosos,
        'total' => count($suscriptores),
        'errores' => count($errores)
    ]);
}

function generarEmailConfirmacion($email, $nombre, $confirmUrl) {
    $nombreDisplay = !empty($nombre) ? $nombre : $email;
    
    return "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Confirma tu suscripción</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #3498db; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1><i class='fas fa-heartbeat'></i> " . SITE_NAME . "</h1>
            <p>Confirma tu suscripción</p>
        </div>
        <div class='content'>
            <h2>¡Hola $nombreDisplay!</h2>
            <p>Gracias por suscribirte a nuestro newsletter médico. Para completar tu suscripción y comenzar a recibir las últimas noticias médicas, por favor confirma tu email haciendo clic en el siguiente botón:</p>
            
            <div style='text-align: center;'>
                <a href='$confirmUrl' class='button'>Confirmar Suscripción</a>
            </div>
            
            <p>Si no puedes hacer clic en el botón, copia y pega este enlace en tu navegador:</p>
            <p style='word-break: break-all; background: #e9ecef; padding: 10px; border-radius: 5px;'>$confirmUrl</p>
            
            <p><strong>¿Qué recibirás?</strong></p>
            <ul>
                <li>📰 Últimas noticias médicas</li>
                <li>🔬 Investigaciones científicas</li>
                <li>💊 Avances en tratamientos</li>
                <li>🏥 Actualizaciones de la industria</li>
            </ul>
            
            <p>Si no te suscribiste a este newsletter, puedes ignorar este email.</p>
        </div>
        <div class='footer'>
            <p>© " . date('Y') . " " . SITE_NAME . " - Revista Médica</p>
        </div>
    </body>
    </html>";
}

function generarEmailNewsletter($contenido, $suscriptor, $asunto) {
    $desuscribirUrl = SITE_URL . "/revista/newsletter.php?action=desuscribir&email=" . urlencode($suscriptor['email']);
    $nombreDisplay = !empty($suscriptor['nombre']) ? $suscriptor['nombre'] : $suscriptor['email'];
    
    return "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>$asunto</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: white; padding: 30px; border: 1px solid #e9ecef; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 14px; border-radius: 0 0 10px 10px; }
            .footer a { color: #666; }
            img { max-width: 100%; height: auto; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>" . SITE_NAME . "</h1>
            <p>Newsletter Médico</p>
        </div>
        <div class='content'>
            <p>Hola $nombreDisplay,</p>
            $contenido
        </div>
        <div class='footer'>
            <p>Has recibido este email porque estás suscrito a nuestro newsletter.</p>
            <p><a href='$desuscribirUrl'>Desuscribirse</a> | <a href='" . SITE_URL . "/revista/'>Ver en web</a></p>
            <p>© " . date('Y') . " " . SITE_NAME . " - Todos los derechos reservados</p>
        </div>
    </body>
    </html>";
}

function personalizarContenido($contenido, $suscriptor) {
    $reemplazos = [
        '{{nombre}}' => $suscriptor['nombre'] ?: 'Suscriptor',
        '{{email}}' => $suscriptor['email'],
        '{{fecha}}' => date('d/m/Y'),
        '{{sitio_nombre}}' => SITE_NAME,
        '{{sitio_url}}' => SITE_URL
    ];
    
    return str_replace(array_keys($reemplazos), array_values($reemplazos), $contenido);
}

function enviarEmail($to, $subject, $htmlContent) {
    $headers = [
        'MIME-Version' => '1.0',
        'Content-type' => 'text/html; charset=UTF-8',
        'From' => SITE_NAME . ' <' . SITE_EMAIL . '>',
        'Reply-To' => SITE_EMAIL,
        'X-Mailer' => 'PHP/' . phpversion()
    ];
    
    $headersString = '';
    foreach ($headers as $key => $value) {
        $headersString .= "$key: $value\r\n";
    }
    
    return mail($to, $subject, $htmlContent, $headersString);
}

function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}
?>