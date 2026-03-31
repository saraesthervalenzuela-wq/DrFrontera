<?php
/**
 * API para actualizar estadísticas de médicos - Doctor Frontera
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
    if (!$input || !isset($input['doctor_id']) || !isset($input['column'])) {
        throw new Exception('Datos requeridos faltantes');
    }
    
    $doctor_id = (int)$input['doctor_id'];
    $date = $input['date'] ?? date('Y-m-d');
    $column = $input['column'];
    
    // Columnas permitidas para prevenir SQL injection
    $allowedColumns = [
        'visitas_perfil',
        'clicks_telefono', 
        'clicks_email',
        'clicks_direccion',
        'clicks_sitio_web',
        'vistas_certificados'
    ];
    
    if (!in_array($column, $allowedColumns)) {
        throw new Exception('Columna no permitida');
    }
    
    // Validar que el médico existe
    $medico = $db->selectOne(
        "SELECT id FROM medicos WHERE id = ? AND verificado = 1",
        [$doctor_id]
    );
    
    if (!$medico) {
        throw new Exception('Médico no encontrado');
    }
    
    // Actualizar estadísticas diarias
    $sql = "INSERT INTO medicos_estadisticas (medico_id, fecha, {$column}) 
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE {$column} = {$column} + 1";
    
    $db->execute($sql, [$doctor_id, $date]);
    
    // Registrar en activity_log
    $logData = [
        'doctor_id' => $doctor_id,
        'stat_type' => $column,
        'date' => $date
    ];
    
    $db->execute(
        "INSERT INTO activity_log (action, data, ip_address, user_agent, created_at) 
         VALUES (?, ?, ?, ?, NOW())",
        [
            'doctor_stat_update',
            json_encode($logData),
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]
    );
    
    // Obtener estadísticas actualizadas para respuesta
    $stats = $db->selectOne(
        "SELECT * FROM medicos_estadisticas 
         WHERE medico_id = ? AND fecha = ?",
        [$doctor_id, $date]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Estadísticas actualizadas correctamente',
        'data' => [
            'doctor_id' => $doctor_id,
            'date' => $date,
            'column' => $column,
            'current_stats' => $stats
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error en update-doctor-stats.php: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage()
    ]);
}
?>