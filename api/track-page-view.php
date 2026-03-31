<?php
/**
 * API para tracking de vistas de páginas - Doctor Frontera
 * Fase 4: Analytics y Tracking
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

require_once '../config/config.php';
require_once '../config/functions.php';

try {
    $db = getDB();
    
    // Obtener datos JSON del request
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validar datos requeridos
    if (!$input) {
        throw new Exception('Datos inválidos');
    }
    
    $page = $input['page'] ?? '';
    $doctor_id = $input['doctor_id'] ?? null;
    $load_time = $input['load_time'] ?? 0;
    $user_agent = $input['user_agent'] ?? '';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $timestamp = $input['timestamp'] ?? date('Y-m-d H:i:s');
    
    // Registrar en activity_log
    $logData = [
        'page' => $page,
        'doctor_id' => $doctor_id,
        'load_time' => $load_time,
        'timestamp' => $timestamp
    ];
    
    $db->execute(
        "INSERT INTO activity_log (action, data, ip_address, user_agent, created_at) 
         VALUES (?, ?, ?, ?, NOW())",
        [
            'page_view',
            json_encode($logData),
            $ip_address,
            $user_agent
        ]
    );
    
    // Si es perfil de médico, actualizar estadísticas
    if ($page === 'doctor-profile' && $doctor_id) {
        $today = date('Y-m-d');
        
        // Actualizar estadísticas diarias del médico
        $db->execute(
            "INSERT INTO medicos_estadisticas (medico_id, fecha, visitas_perfil) 
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE visitas_perfil = visitas_perfil + 1",
            [$doctor_id, $today]
        );
        
        // Actualizar contador total en perfil
        $db->execute(
            "UPDATE medicos_perfiles SET visitas_perfil = visitas_perfil + 1 
             WHERE medico_id = ?",
            [$doctor_id]
        );
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vista registrada correctamente',
        'data' => [
            'page' => $page,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error en track-page-view.php: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage()
    ]);
}
?>