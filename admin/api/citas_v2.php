<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../../config/config.php';
require_once '../../config/functions.php';

try {
    $db = getDB();
    $pdo = $db->getConnection();
    
    $action = $_GET['action'] ?? '';
    
    if ($action === 'get_available_slots') {
        $medico_id = (int)($_GET['medico_id'] ?? 0);
        $fecha = $_GET['fecha'] ?? '';
        $ubicacion_id = $_GET['ubicacion_id'] ?? '';
        
        if (!$medico_id || !$fecha) {
            throw new Exception('Parámetros incompletos');
        }
        
        $timestamp = strtotime($fecha);
        $dia_semana = (int)date('w', $timestamp);
        
        // Horarios usando el método select normal
        $whereClause = "mh.medico_id = ? AND mh.dia_semana = ? AND mh.activo = 1";
        $params = [$medico_id, $dia_semana];
        
        if (!empty($ubicacion_id)) {
            $whereClause .= " AND (mh.ubicacion_id = ? OR mh.ubicacion_id IS NULL)";
            $params[] = $ubicacion_id;
        }
        
        $horarios = $db->select(
            "SELECT mh.*, mu.nombre_consultorio 
             FROM medicos_horarios mh
             LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
             WHERE $whereClause
             ORDER BY mh.hora_inicio",
            $params
        );
        
        if (empty($horarios)) {
            echo json_encode([
                'success' => true,
                'slots' => [],
                'message' => 'No hay horarios configurados para este día'
            ]);
            exit;
        }
        
        // USAR PDO DIRECTAMENTE PARA CITAS
        $stmt = $pdo->prepare(
            "SELECT hora_inicio, hora_fin 
             FROM citas 
             WHERE medico_id = :medico_id 
             AND fecha_cita = :fecha
             AND estado NOT IN ('cancelada', 'rechazada')"
        );
        
        $stmt->bindValue(':medico_id', $medico_id, PDO::PARAM_INT);
        $stmt->bindValue(':fecha', $fecha, PDO::PARAM_STR);
        $stmt->execute();
        $citasAgendadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $horasOcupadas = [];
        foreach ($citasAgendadas as $cita) {
            $horasOcupadas[] = [
                'inicio' => substr($cita['hora_inicio'], 0, 5),
                'fin' => substr($cita['hora_fin'], 0, 5)
            ];
        }
        
        $slots = [];
        foreach ($horarios as $horario) {
            $inicio = strtotime($horario['hora_inicio']);
            $fin = strtotime($horario['hora_fin']);
            $consultorio = $horario['nombre_consultorio'] ?: 'Consultorio Principal';
            
            $current = $inicio;
            while ($current < $fin) {
                $slotInicio = date('H:i', $current);
                $slotFin = date('H:i', $current + 1800);
                
                $disponible = true;
                foreach ($horasOcupadas as $ocupada) {
                    if ($slotInicio >= $ocupada['inicio'] && $slotInicio < $ocupada['fin']) {
                        $disponible = false;
                        break;
                    }
                }
                
                if ($fecha === date('Y-m-d')) {
                    $ahora = strtotime(date('H:i'));
                    if ($current <= $ahora) {
                        $disponible = false;
                    }
                }
                
                $slots[] = [
                    'start' => $slotInicio,
                    'end' => $slotFin,
                    'location' => $consultorio,
                    'available' => $disponible
                ];
                
                $current += 1800;
            }
        }
        
        echo json_encode([
            'success' => true,
            'slots' => $slots
        ]);
        
    } else {
        throw new Exception('Acción no válida');
    }
    
} catch (Exception $e) {
    error_log("Error en API citas: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}