<?php
/**
 * API de Citas para App Móvil - Doctor Frontera
 * Endpoint: /api/mobile/citas.php
 */

require_once '../../config/config.php';
require_once '../../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    // Verificar autenticación (simplificado, mejorar con token)
    $token = $_GET['token'] ?? $_POST['token'] ?? '';
    if (empty($token) || !isset($_SESSION['mobile_token']) || $_SESSION['mobile_token'] !== $token) {
        throw new Exception('No autorizado');
    }
    
    $userId = $_SESSION['mobile_user_id'] ?? null;
    if (!$userId) {
        throw new Exception('Usuario no encontrado');
    }
    
    $db = getDB();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // Obtener citas del usuario
        $fecha = $_GET['fecha'] ?? null;
        
        $query = "SELECT c.*, 
                         m.nombre as medico_nombre, 
                         m.apellido as medico_apellido,
                         m.especialidad_id,
                         e.nombre as especialidad_nombre
                  FROM citas c
                  LEFT JOIN medicos m ON c.medico_id = m.id
                  LEFT JOIN especialidades e ON m.especialidad_id = e.id
                  WHERE c.paciente_id = ?";
        
        $params = [$userId];
        
        if ($fecha) {
            $query .= " AND DATE(c.fecha) = ?";
            $params[] = $fecha;
        }
        
        $query .= " ORDER BY c.fecha DESC, c.hora_inicio DESC";
        
        $citas = $db->select($query, $params);
        
        $response = [
            'success' => true,
            'message' => 'Citas obtenidas exitosamente',
            'data' => $citas
        ];
        
    } elseif ($method === 'POST') {
        // Crear nueva cita
        $input = json_decode(file_get_contents('php://input'), true);
        
        $medicoId = (int)($input['medico_id'] ?? 0);
        $fecha = sanitize($input['fecha'] ?? '');
        $horaInicio = sanitize($input['hora_inicio'] ?? '');
        $horaFin = sanitize($input['hora_fin'] ?? '');
        $motivo = sanitize($input['motivo_consulta'] ?? '');
        
        if (empty($medicoId) || empty($fecha) || empty($horaInicio)) {
            throw new Exception('Datos incompletos');
        }
        
        // Insertar cita
        $citaId = $db->execute(
            "INSERT INTO citas (medico_id, paciente_id, fecha, hora_inicio, hora_fin, motivo_consulta, estado, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, 'pendiente', NOW())",
            [$medicoId, $userId, $fecha, $horaInicio, $horaFin, $motivo]
        );
        CiplasticWebhook::citaCreada($citaId);
        
        if ($citaId) {
            $cita = $db->selectOne(
                "SELECT c.*, 
                        m.nombre as medico_nombre, 
                        m.apellido as medico_apellido,
                        e.nombre as especialidad_nombre
                 FROM citas c
                 LEFT JOIN medicos m ON c.medico_id = m.id
                 LEFT JOIN especialidades e ON m.especialidad_id = e.id
                 WHERE c.id = ?",
                [$citaId]
            );
            
            $response = [
                'success' => true,
                'message' => 'Cita creada exitosamente',
                'data' => $cita
            ];
        } else {
            throw new Exception('Error al crear la cita');
        }
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
    error_log("Error en api/mobile/citas.php: " . $e->getMessage());
}

echo json_encode($response);
?>




