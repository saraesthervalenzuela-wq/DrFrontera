<?php
/**
 * API para rastrear interacciones de contacto - Doctor Frontera
 * Fase 4: Perfiles Públicos de Médicos
 */

require_once '../config/config.php';
require_once '../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos');
    }
    
    $type = $input['type'] ?? '';
    $doctor_id = (int)($input['doctor_id'] ?? 0);
    $source = $input['source'] ?? 'unknown';
    $appointment_code = $input['appointment_code'] ?? null;
    
    if (empty($type)) {
        throw new Exception('Tipo de interacción requerido');
    }
    
    $db = getDB();
    
    // Actualizar estadísticas diarias del médico
    if ($doctor_id > 0) {
        $today = date('Y-m-d');
        
        $column = match($type) {
            'phone' => 'clicks_telefono',
            'email' => 'clicks_email',
            'directions' => 'clicks_direccion',
            'website' => 'clicks_sitio_web',
            'profile' => 'visitas_perfil',
            default => null
        };
        
        if ($column) {
            $db->execute(
                "INSERT INTO medicos_estadisticas (medico_id, fecha, $column) 
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE $column = $column + 1",
                [$doctor_id, $today]
            );
        }
    }
    
    // Registrar interacción en log
    $db->execute(
        "INSERT INTO contact_interactions (
            type, doctor_id, source, appointment_code, 
            ip_address, user_agent, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, NOW())",
        [
            $type, $doctor_id ?: null, $source, $appointment_code,
            $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]
    );
    
    $response['success'] = true;
    $response['message'] = 'Interacción registrada';
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error en track-contact.php: " . $e->getMessage());
}

echo json_encode($response);
?>