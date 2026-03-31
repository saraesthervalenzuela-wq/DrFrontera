<?php
/**
 * API de Médico para App Móvil - Doctor Frontera
 * Endpoint: /api/mobile/medico.php
 * Permite obtener perfil del médico, citas y gestionar horarios
 */

require_once '../../config/config.php';
require_once '../../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    // Verificar autenticación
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
    $input = json_decode(file_get_contents('php://input'), true);
    // Para POST/PUT, priorizar action del body sobre GET
    // Para GET, usar action de la URL
    if ($method === 'POST' || $method === 'PUT') {
        $action = $input['action'] ?? $_GET['action'] ?? '';
    } else {
        $action = $_GET['action'] ?? $input['action'] ?? '';
    }
    
    // Obtener médico_id del usuario
    $medico = $db->selectOne(
        "SELECT m.id as medico_id, m.usuario_id, mp.*, u.nombre, u.apellido, u.email,
                e.nombre as especialidad_nombre
         FROM medicos m
         JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
         LEFT JOIN especialidades e ON mp.especialidad_id = e.id
         WHERE m.usuario_id = ?",
        [$userId]
    );
    
    if (!$medico) {
        throw new Exception('No se encontró perfil de médico para este usuario');
    }
    
    $medicoId = $medico['medico_id'];
    
    if ($method === 'GET') {
        switch ($action) {
            case 'perfil':
                // Obtener perfil completo del médico
                $fotoPerfil = null;
                if (!empty($medico['foto_perfil'])) {
                    $fotoPerfil = 'https://doctorfrontera.com/assets/uploads/' . $medico['foto_perfil'];
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Perfil obtenido exitosamente',
                    'data' => [
                        'id' => $medico['medico_id'],
                        'nombre' => $medico['nombre'],
                        'apellido' => $medico['apellido'],
                        'email' => $medico['email'],
                        'especialidad' => $medico['especialidad_nombre'] ?? '',
                        'telefono' => $medico['telefono_publico'] ?? $medico['celular_publico'] ?? '',
                        'foto_perfil' => $fotoPerfil,
                        'biografia' => $medico['biografia'] ?? '',
                        'consultorio' => $medico['consultorio'] ?? '',
                        'ciudad' => $medico['ciudad'] ?? '',
                        'estado' => $medico['estado'] ?? '',
                    ]
                ];
                break;
                
            case 'citas':
                // Obtener citas del médico
                $fecha = $_GET['fecha'] ?? null;
                $estado = $_GET['estado'] ?? null;
                
                $query = "SELECT c.*, 
                                 CONCAT(c.paciente_nombre, ' ', COALESCE(c.paciente_apellido, '')) as paciente_nombre,
                                 c.paciente_telefono,
                                 c.paciente_email,
                                 DATE_FORMAT(c.fecha_cita, '%Y-%m-%d') as fecha,
                                 TIME_FORMAT(c.hora_inicio, '%H:%i') as hora_inicio,
                                 TIME_FORMAT(c.hora_fin, '%H:%i') as hora_fin,
                                 COALESCE(c.motivo_consulta, c.motivo, 'Consulta General') as motivo_consulta
                          FROM citas c
                          WHERE c.medico_id = ?";
                
                $params = [$medicoId];
                
                if ($fecha) {
                    $query .= " AND DATE(c.fecha_cita) = ?";
                    $params[] = $fecha;
                }
                
                if ($estado) {
                    $query .= " AND c.estado = ?";
                    $params[] = $estado;
                }
                
                $query .= " ORDER BY c.fecha_cita DESC, c.hora_inicio DESC";
                
                $citas = $db->select($query, $params);
                
                $response = [
                    'success' => true,
                    'message' => 'Citas obtenidas exitosamente',
                    'data' => $citas
                ];
                break;
                
            case 'horarios':
                // Obtener horarios del médico
                $horarios = $db->select(
                    "SELECT mh.*, 
                            mu.nombre_consultorio,
                            mu.direccion as ubicacion_direccion
                     FROM medicos_horarios mh
                     LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
                     WHERE mh.medico_id = ? AND mh.activo = 1
                     ORDER BY mh.dia_semana, mh.hora_inicio",
                    [$medicoId]
                );
                
                // Organizar por día de la semana
                $horariosPorDia = [];
                $diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                
                foreach ($horarios as $horario) {
                    $dia = (int)$horario['dia_semana'];
                    if (!isset($horariosPorDia[$dia])) {
                        $horariosPorDia[$dia] = [
                            'dia_semana' => $dia,
                            'dia_nombre' => $diasSemana[$dia] ?? 'Desconocido',
                            'horarios' => []
                        ];
                    }
                    $horariosPorDia[$dia]['horarios'][] = [
                        'id' => $horario['id'],
                        'hora_inicio' => substr($horario['hora_inicio'], 0, 5),
                        'hora_fin' => substr($horario['hora_fin'], 0, 5),
                        'duracion_cita' => $horario['duracion_cita'] ?? 30,
                        'ubicacion_id' => $horario['ubicacion_id'],
                        'ubicacion_nombre' => $horario['nombre_consultorio'] ?? 'Consultorio Principal',
                        'activo' => (bool)$horario['activo']
                    ];
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Horarios obtenidos exitosamente',
                    'data' => array_values($horariosPorDia)
                ];
                break;
                
            case 'estadisticas':
                // Obtener estadísticas del médico
                $hoy = date('Y-m-d');
                
                $citasHoy = $db->selectOne(
                    "SELECT COUNT(*) as total FROM citas 
                     WHERE medico_id = ? AND DATE(fecha_cita) = ?",
                    [$medicoId, $hoy]
                );
                
                $citasPendientes = $db->selectOne(
                    "SELECT COUNT(*) as total FROM citas 
                     WHERE medico_id = ? AND estado = 'pendiente'",
                    [$medicoId]
                );
                
                $citasConfirmadas = $db->selectOne(
                    "SELECT COUNT(*) as total FROM citas 
                     WHERE medico_id = ? AND estado = 'confirmada'",
                    [$medicoId]
                );
                
                $response = [
                    'success' => true,
                    'message' => 'Estadísticas obtenidas exitosamente',
                    'data' => [
                        'citas_hoy' => (int)($citasHoy['total'] ?? 0),
                        'citas_pendientes' => (int)($citasPendientes['total'] ?? 0),
                        'citas_confirmadas' => (int)($citasConfirmadas['total'] ?? 0),
                    ]
                ];
                break;
                
            default:
                throw new Exception('Acción no válida');
        }
        
    } elseif ($method === 'POST' || $method === 'PUT') {
        switch ($action) {
            case 'crear_cita':
                // Crear una nueva cita
                $pacienteNombre = sanitize($input['paciente_nombre'] ?? '');
                $pacienteApellido = sanitize($input['paciente_apellido'] ?? '');
                $pacienteTelefono = sanitize($input['paciente_telefono'] ?? '');
                $pacienteEmail = sanitize($input['paciente_email'] ?? '');
                $fechaCita = sanitize($input['fecha_cita'] ?? '');
                $horaInicio = sanitize($input['hora_inicio'] ?? '');
                $horaFin = sanitize($input['hora_fin'] ?? '');
                $motivoConsulta = sanitize($input['motivo_consulta'] ?? 'Consulta General');
                $estado = sanitize($input['estado'] ?? 'pendiente');
                
                // Validaciones
                if (empty($pacienteNombre)) {
                    throw new Exception('El nombre del paciente es requerido');
                }
                if (empty($fechaCita)) {
                    throw new Exception('La fecha de la cita es requerida');
                }
                if (empty($horaInicio)) {
                    throw new Exception('La hora de inicio es requerida');
                }
                
                // Insertar cita
                $citaId = $db->execute(
                    "INSERT INTO citas (medico_id, paciente_nombre, paciente_apellido, paciente_telefono, paciente_email, fecha_cita, hora_inicio, hora_fin, motivo_consulta, estado, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                    [$medicoId, $pacienteNombre, $pacienteApellido, $pacienteTelefono, $pacienteEmail, $fechaCita, $horaInicio, $horaFin, $motivoConsulta, $estado]
                );
                
                if ($citaId) {
                    CiplasticWebhook::citaCreada($citaId);
                    // Obtener la cita creada
                    $cita = $db->selectOne(
                        "SELECT c.*, 
                                DATE_FORMAT(c.fecha_cita, '%Y-%m-%d') as fecha,
                                TIME_FORMAT(c.hora_inicio, '%H:%i') as hora_inicio,
                                TIME_FORMAT(c.hora_fin, '%H:%i') as hora_fin,
                                CONCAT(c.paciente_nombre, ' ', COALESCE(c.paciente_apellido, '')) as paciente_nombre
                         FROM citas c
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
                break;
                
            case 'cancelar_cita':
                // Cancelar una cita
                $citaId = (int)($input['cita_id'] ?? 0);
                
                if (!$citaId) {
                    throw new Exception('ID de cita requerido');
                }
                
                // Verificar que la cita pertenece al médico
                $cita = $db->selectOne(
                    "SELECT id, estado FROM citas WHERE id = ? AND medico_id = ?",
                    [$citaId, $medicoId]
                );
                
                if (!$cita) {
                    throw new Exception('Cita no encontrada o no autorizada');
                }
                
                // Verificar que la cita no esté ya cancelada o completada
                if ($cita['estado'] === 'cancelada') {
                    throw new Exception('La cita ya está cancelada');
                }
                
                if ($cita['estado'] === 'completada') {
                    throw new Exception('No se puede cancelar una cita completada');
                }
                
                // Actualizar estado a cancelada
                $db->execute(
                    "UPDATE citas SET estado = 'cancelada', updated_at = NOW() WHERE id = ?",
                    [$citaId]
                );
                CiplasticWebhook::citaCancelada($citaId);
                
                $response = [
                    'success' => true,
                    'message' => 'Cita cancelada exitosamente',
                    'data' => ['cita_id' => $citaId]
                ];
                break;
                
            case 'confirmar_cita':
                // Confirmar una cita
                $citaId = (int)($input['cita_id'] ?? 0);
                
                if (!$citaId) {
                    throw new Exception('ID de cita requerido');
                }
                
                // Verificar que la cita pertenece al médico
                $cita = $db->selectOne(
                    "SELECT id, estado FROM citas WHERE id = ? AND medico_id = ?",
                    [$citaId, $medicoId]
                );
                
                if (!$cita) {
                    throw new Exception('Cita no encontrada o no autorizada');
                }
                
                // Verificar que la cita no esté ya cancelada o completada
                if ($cita['estado'] === 'cancelada') {
                    throw new Exception('No se puede confirmar una cita cancelada');
                }
                
                if ($cita['estado'] === 'completada') {
                    throw new Exception('No se puede confirmar una cita completada');
                }
                
                // Actualizar estado a confirmada
                $db->execute(
                    "UPDATE citas SET estado = 'confirmada', updated_at = NOW() WHERE id = ?",
                    [$citaId]
                );
                CiplasticWebhook::citaConfirmada($citaId);
                
                $response = [
                    'success' => true,
                    'message' => 'Cita confirmada exitosamente',
                    'data' => ['cita_id' => $citaId]
                ];
                break;
                
            case 'horarios':
                // Actualizar horarios del médico
                if (!isset($input['horarios']) || !is_array($input['horarios'])) {
                    throw new Exception('Horarios no válidos');
                }
                
                // Eliminar horarios existentes
                $db->execute("DELETE FROM medicos_horarios WHERE medico_id = ?", [$medicoId]);
                
                // Insertar nuevos horarios
                $horariosInsertados = 0;
                foreach ($input['horarios'] as $horario) {
                    $diaSemana = (int)($horario['dia_semana'] ?? 0);
                    $horaInicio = sanitize($horario['hora_inicio'] ?? '');
                    $horaFin = sanitize($horario['hora_fin'] ?? '');
                    $duracionCita = (int)($horario['duracion_cita'] ?? 30);
                    $ubicacionId = isset($horario['ubicacion_id']) ? (int)$horario['ubicacion_id'] : null;
                    $activo = isset($horario['activo']) ? (int)$horario['activo'] : 1;
                    
                    if (empty($horaInicio) || empty($horaFin)) {
                        continue;
                    }
                    
                    $db->execute(
                        "INSERT INTO medicos_horarios (medico_id, ubicacion_id, dia_semana, hora_inicio, hora_fin, duracion_cita, activo) 
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$medicoId, $ubicacionId, $diaSemana, $horaInicio, $horaFin, $duracionCita, $activo]
                    );
                    $horariosInsertados++;
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Horarios actualizados exitosamente',
                    'data' => ['horarios_insertados' => $horariosInsertados]
                ];
                break;
                
            default:
                throw new Exception('Acción no válida');
        }
    } else {
        throw new Exception('Método no permitido');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
    error_log("Error en api/mobile/medico.php: " . $e->getMessage());
}

echo json_encode($response);
?>

