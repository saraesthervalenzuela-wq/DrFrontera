<?php
/**
 * Webhook para enviar mensajes del usuario a n8n Cloud
 * AHORA DISPONIBLE PARA TODOS (sin necesidad de cuenta)
 * 
 * Doctor Frontera
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Solo se permite POST']);
    exit;
}

// Iniciar sesión (opcional para usuarios anónimos)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obtener datos del POST
$input = json_decode(file_get_contents('php://input'), true);

$usuarioId = trim($input['usuario_id'] ?? '');
$usuarioNombre = trim($input['usuario_nombre'] ?? 'Usuario');
$ticketId = intval($input['ticket_id'] ?? 0);
$mensaje = trim($input['mensaje'] ?? '');

// Validar datos básicos
if (empty($usuarioId) || $ticketId <= 0 || empty($mensaje)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'Datos incompletos',
        'debug' => [
            'usuario_id' => $usuarioId,
            'ticket_id' => $ticketId,
            'mensaje_vacio' => empty($mensaje)
        ]
    ]);
    exit;
}

// Detectar si es usuario anónimo (ID empieza con 'anon_')
$esAnonimo = strpos($usuarioId, 'anon_') === 0;

// URL del webhook de n8n Cloud configurada
$n8nWebhookUrl = 'https://otueamon212.app.n8n.cloud/webhook/chat-soporte';

// Preparar datos para n8n
$datosParaN8n = [
    'usuario_id' => $usuarioId,
    'usuario_nombre' => $usuarioNombre,
    'ticket_id' => $ticketId,
    'mensaje' => $mensaje,
    'es_anonimo' => $esAnonimo,
    'timestamp' => date('c'),
    'session_id' => session_id(),
    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
];

// Log de la actividad (opcional)
error_log(sprintf(
    "[n8n-webhook] Usuario: %s (%s) | Ticket: %d | Mensaje: %s",
    $usuarioId,
    $esAnonimo ? 'anónimo' : 'registrado',
    $ticketId,
    substr($mensaje, 0, 50)
));

// Enviar a n8n Cloud
try {
    $ch = curl_init($n8nWebhookUrl);
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($datosParaN8n),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'User-Agent: DoctorFrontera-Chatbot/1.0'
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        throw new Exception('Error de conexión con n8n: ' . $error);
    }
    
    if ($httpCode !== 200) {
        throw new Exception('n8n respondió con código: ' . $httpCode . ' | Respuesta: ' . substr($response, 0, 200));
    }
    
    $resultado = json_decode($response, true);
    
    if (!$resultado) {
        throw new Exception('Respuesta inválida de n8n: ' . substr($response, 0, 100));
    }
    
    // Devolver respuesta al frontend
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'respuesta' => $resultado['respuesta'] ?? 'Procesando tu mensaje...',
        'agente_nombre' => $resultado['agente_nombre'] ?? 'Asistente Virtual',
        'timestamp' => date('c'),
        'es_anonimo' => $esAnonimo
    ]);
    
} catch (Exception $e) {
    // Log del error
    error_log('[n8n-webhook ERROR] ' . $e->getMessage());
    
    // Respuesta de error al frontend
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'No se pudo procesar tu mensaje. Intenta nuevamente en unos segundos.',
        'error_detail' => $e->getMessage(), // Solo para debugging
        'es_anonimo' => $esAnonimo
    ]);
}
