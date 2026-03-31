<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    require_once '../config/config.php';
    require_once '../config/functions.php';
    
    $db = getDB();
    $medico_id = (int)($_GET['medico_id'] ?? 0);
    $start = $_GET['start'] ?? date('Y-m-d');
    $end = $_GET['end'] ?? date('Y-m-d', strtotime('+1 month'));
    
    if (!$medico_id) {
        echo json_encode([]);
        exit;
    }
    
    // Por ahora retornamos array vacío ya que no hay citas aún
    $citas = $db->select(
        "SELECT c.*, 
                DATE_FORMAT(c.fecha_cita, '%Y-%m-%d') as fecha_cita,
                TIME_FORMAT(c.hora_inicio, '%H:%i') as hora_inicio,
                TIME_FORMAT(c.hora_fin, '%H:%i') as hora_fin
         FROM citas c 
         WHERE c.medico_id = ? 
         AND c.fecha_cita BETWEEN ? AND ?
         AND c.estado != 'cancelada'
         ORDER BY c.fecha_cita, c.hora_inicio",
        [$medico_id, $start, $end]
    );
    
    echo json_encode($citas);
    
} catch (Exception $e) {
    echo json_encode([]);
}
?>