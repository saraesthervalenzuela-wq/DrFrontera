<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    require_once '../config/config.php';
    require_once '../config/functions.php';
    
    $db = getDB();
    $medico_id = (int)($_GET['medico_id'] ?? 0);
    
    if (!$medico_id) {
        echo json_encode(['error' => 'Médico ID requerido']);
        exit;
    }
    
    $horarios = $db->select(
        "SELECT dia_semana, 
                TIME_FORMAT(hora_inicio, '%H:%i') as hora_inicio,
                TIME_FORMAT(hora_fin, '%H:%i') as hora_fin,
                duracion_cita
         FROM medicos_horarios_disponibles 
         WHERE medico_id = ? AND activo = 1
         ORDER BY dia_semana",
        [$medico_id]
    );
    
    echo json_encode($horarios);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>