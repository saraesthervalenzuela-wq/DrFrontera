<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

try {
    require_once '../config/config.php';
    require_once '../config/functions.php';
    
    $db = getDB();
    
    // Validar datos básicos
    $medico_id = (int)($_POST['medico_id'] ?? 0);
    $fecha_cita = $_POST['fecha_cita'] ?? '';
    $hora_cita = $_POST['hora_cita'] ?? '';
    $paciente_nombre = trim($_POST['paciente_nombre'] ?? '');
    $paciente_apellido = trim($_POST['paciente_apellido'] ?? '');
    $paciente_telefono = trim($_POST['paciente_telefono'] ?? '');
    $paciente_email = trim($_POST['paciente_email'] ?? '');
    $tipo_consulta = $_POST['tipo_consulta'] ?? 'presencial';
    $motivo = trim($_POST['motivo'] ?? '');
    
    if (!$medico_id || !$fecha_cita || !$hora_cita || !$paciente_nombre || !$paciente_email) {
        throw new Exception('Faltan campos requeridos');
    }
    
    if (!filter_var($paciente_email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email no válido');
    }
    
    if (strtotime($fecha_cita) < strtotime(date('Y-m-d'))) {
        throw new Exception('No se pueden agendar citas en fechas pasadas');
    }
    
    // Calcular hora de fin (30 minutos después)
    $hora_fin = date('H:i:s', strtotime($hora_cita) + (30 * 60));
    
    // Generar código de confirmación
    $codigo_confirmacion = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    
    // Insertar la cita
    $cita_id = $db->execute(
        "INSERT INTO citas (
            medico_id, paciente_nombre, paciente_apellido, paciente_telefono, 
            paciente_email, fecha_cita, hora_inicio, hora_fin, motivo, 
            tipo_consulta, codigo_confirmacion, estado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')",
        [
            $medico_id, $paciente_nombre, $paciente_apellido, $paciente_telefono,
            $paciente_email, $fecha_cita, $hora_cita, $hora_fin, $motivo,
            $tipo_consulta, $codigo_confirmacion
        ]
    );
    CiplasticWebhook::citaCreada($cita_id);
    
    echo json_encode([
        'success' => true,
        'message' => 'Cita agendada exitosamente',
        'codigo' => $codigo_confirmacion,
        'cita_id' => $cita_id
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>