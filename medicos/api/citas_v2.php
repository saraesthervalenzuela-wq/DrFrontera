<?php
/**
 * API para gestión de citas médicas
 * Versión 2.4 - SOLUCIÓN DEFINITIVA
 */

header('Content-Type: application/json');

// Headers CORS para permitir uso del widget desde otros dominios
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../config/CitaEmailHelper.php';

function respondJSON($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

try {
    $db = getDB();
    $pdo = $db->getConnection();
    
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    $input = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);
        
        if (!$input) {
            $input = $_POST;
        }
        
        $action = $action ?: ($input['action'] ?? '');
    }
    
    error_log("=== API CITAS V2.4 ===");
    error_log("Action: " . $action);
    
    // ==================== GET AVAILABLE SLOTS ====================
    if ($action === 'get_available_slots') {
        $medico_id = (int)($_GET['medico_id'] ?? 0);
        $fecha = $_GET['fecha'] ?? '';
        $ubicacion_id = $_GET['ubicacion_id'] ?? '';
        $institucion_id = (int)($_GET['institucion_id'] ?? 0);
        
        if (!$medico_id || !$fecha) {
            respondJSON(false, 'Parámetros incompletos');
        }
        
        $timestamp = strtotime($fecha);
        $dia_semana = (int)date('w', $timestamp);
    
        $whereClause = "mh.medico_id = ? AND mh.dia_semana = ? AND mh.activo = 1";
        $params = [$medico_id, $dia_semana];
    
        if (!empty($ubicacion_id)) {
            $whereClause .= " AND (mh.ubicacion_id = ? OR mh.ubicacion_id IS NULL)";
            $params[] = $ubicacion_id;
        }
    
        // IMPORTANTE: Agregar duracion_cita a la consulta
        $horarios = $db->select(
            "SELECT mh.*, mu.nombre_consultorio, 
                    COALESCE(mh.duracion_cita, 30) as duracion_cita
             FROM medicos_horarios mh
             LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
             WHERE $whereClause
             ORDER BY mh.hora_inicio",
            $params
        );
    
        if (empty($horarios)) {
            respondJSON(true, 'No hay horarios configurados para este día', ['slots' => []]);
        }
        
        // Si se proporciona institucion_id, verificar que el médico esté asociado y comparar horarios
        if ($institucion_id > 0) {
            // Verificar que el médico esté asociado a la institución
            $asociacion = $db->selectOne(
                "SELECT * FROM medicos_instituciones 
                 WHERE medico_id = ? AND institucion_id = ? AND activo = 1",
                [$medico_id, $institucion_id]
            );
            
            if (!$asociacion) {
                respondJSON(false, 'El médico no está asociado a esta institución');
            }
            
            // Obtener horarios de la institución para este día
            $horariosInstitucion = $db->select(
                "SELECT * FROM instituciones_horarios 
                 WHERE institucion_id = ? AND dia_semana = ? AND activo = 1
                 ORDER BY hora_inicio",
                [$institucion_id, $dia_semana]
            );
            
            if (empty($horariosInstitucion)) {
                respondJSON(true, 'La institución no tiene horarios configurados para este día', ['slots' => []]);
            }
            
            // Filtrar horarios del médico que coincidan con los de la institución
            $horariosCoincidentes = [];
            foreach ($horarios as $horarioMedico) {
                $inicioMedico = strtotime($horarioMedico['hora_inicio']);
                $finMedico = strtotime($horarioMedico['hora_fin']);
                
                foreach ($horariosInstitucion as $horarioInst) {
                    $inicioInst = strtotime($horarioInst['hora_inicio']);
                    $finInst = strtotime($horarioInst['hora_fin']);
                    
                    // Verificar si hay intersección entre los horarios
                    // La intersección existe si: inicio_medico < fin_inst AND fin_medico > inicio_inst
                    if ($inicioMedico < $finInst && $finMedico > $inicioInst) {
                        // Calcular la intersección (horario común)
                        $inicioComun = max($inicioMedico, $inicioInst);
                        $finComun = min($finMedico, $finInst);
                        
                        // Solo agregar si la intersección es válida (al menos 30 minutos)
                        if (($finComun - $inicioComun) >= 1800) { // 1800 segundos = 30 minutos
                            $horarioCoincidente = $horarioMedico;
                            $horarioCoincidente['hora_inicio'] = date('H:i:s', $inicioComun);
                            $horarioCoincidente['hora_fin'] = date('H:i:s', $finComun);
                            $horariosCoincidentes[] = $horarioCoincidente;
                        }
                    }
                }
            }
            
            if (empty($horariosCoincidentes)) {
                respondJSON(true, 'No hay horarios coincidentes entre el médico y la institución para este día', ['slots' => []]);
            }
            
            // Usar los horarios coincidentes en lugar de todos los horarios del médico
            $horarios = $horariosCoincidentes;
        }
        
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
            
            // USAR LA DURACIÓN PERSONALIZADA
            $duracion_minutos = (int)$horario['duracion_cita'];
            $duracion_segundos = $duracion_minutos * 60;
            
            $current = $inicio;
            while ($current < $fin) {
                $slotInicio = date('H:i', $current);
                $slotFin = date('H:i', $current + $duracion_segundos);
                
                // Verificar que el slot completo cabe en el horario
                if (($current + $duracion_segundos) > $fin) {   
                    break;
                }
            
                $disponible = true;
                foreach ($horasOcupadas as $ocupada) {
                    // Verificar si hay conflicto con citas existentes
                    if (($slotInicio >= $ocupada['inicio'] && $slotInicio < $ocupada['fin']) ||
                        ($slotFin > $ocupada['inicio'] && $slotFin <= $ocupada['fin']) ||
                        ($slotInicio <= $ocupada['inicio'] && $slotFin >= $ocupada['fin'])) {
                        $disponible = false;
                        break;
                    }
                }
            
                // Verificar si es una hora pasada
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
                    'duration' => $duracion_minutos,
                    'available' => $disponible
                ];
                
                $current += $duracion_segundos;
            }
        }
    
        // Filtrar slots con disponibilidad de Ciplastic CRM (solo Dr. Hermes)
        if (defined('CIPLASTIC_MEDICO_ID') && (int)$medico_id === (int)CIPLASTIC_MEDICO_ID) {
            $slotsCiplastic = CiplasticWebhook::obtenerSlotsDisponibles($fecha);
            if ($slotsCiplastic !== null && isset($slotsCiplastic[$fecha])) {
                $horasPermitidas = $slotsCiplastic[$fecha];
                foreach ($slots as &$slot) {
                    if ($slot['available'] && !in_array($slot['start'], $horasPermitidas)) {
                        $slot['available'] = false;
                    }
                }
                unset($slot);
            }
        }

        respondJSON(true, 'Horarios obtenidos exitosamente', [
            'slots' => $slots,
            'debug' => [
                'dia_semana' => $dia_semana,
                'total_horarios' => count($horarios),
                'total_slots' => count($slots)
            ]
        ]);
    }
    
    // ==================== CREATE APPOINTMENT ====================
    elseif ($action === 'create_appointment') {
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respondJSON(false, 'Método no permitido');
        }
        
        $medico_id = (int)($input['medico_id'] ?? 0);
        $ubicacion_id = !empty($input['ubicacion_id']) ? (int)$input['ubicacion_id'] : null;
        $institucion_id = !empty($input['institucion_id']) ? (int)$input['institucion_id'] : 0;
        $fecha = $input['fecha'] ?? '';
        $hora_inicio = $input['hora_inicio'] ?? '';
        $hora_fin = $input['hora_fin'] ?? '';
        $paciente_nombre = trim($input['paciente_nombre'] ?? '');
        $paciente_email = trim($input['paciente_email'] ?? '');
        $paciente_telefono = trim($input['paciente_telefono'] ?? '');
        // Mapear tipo_consulta a valores válidos del ENUM ('presencial' o 'online')
        $tipo_consulta_raw = strtolower(trim($input['tipo_consulta'] ?? ''));
        if (strpos($tipo_consulta_raw, 'online') !== false || strpos($tipo_consulta_raw, 'virtual') !== false) {
            $tipo_consulta = 'online';
        } else {
            $tipo_consulta = 'presencial'; // Valor por defecto
        }
        $motivo_consulta = trim($input['motivo_consulta'] ?? '');
        
        // Validaciones
        if (!$medico_id || !$fecha || !$hora_inicio || !$hora_fin) {
            respondJSON(false, 'Faltan datos requeridos');
        }
        
        // Si se proporciona institucion_id, validar horarios coincidentes
        if ($institucion_id > 0) {
            // Verificar que el médico esté asociado a la institución
            $asociacion = $db->selectOne(
                "SELECT * FROM medicos_instituciones 
                 WHERE medico_id = ? AND institucion_id = ? AND activo = 1",
                [$medico_id, $institucion_id]
            );
            
            if (!$asociacion) {
                respondJSON(false, 'El médico no está asociado a esta institución');
            }
            
            // Obtener día de la semana
            $timestamp = strtotime($fecha);
            $dia_semana = (int)date('w', $timestamp);
            
            // Obtener horarios de la institución para este día
            $horariosInstitucion = $db->select(
                "SELECT * FROM instituciones_horarios 
                 WHERE institucion_id = ? AND dia_semana = ? AND activo = 1
                 ORDER BY hora_inicio",
                [$institucion_id, $dia_semana]
            );
            
            if (empty($horariosInstitucion)) {
                respondJSON(false, 'La institución no tiene horarios configurados para este día');
            }
            
            // Obtener horarios del médico para este día
            $horariosMedico = $db->select(
                "SELECT * FROM medicos_horarios 
                 WHERE medico_id = ? AND dia_semana = ? AND activo = 1
                 ORDER BY hora_inicio",
                [$medico_id, $dia_semana]
            );
            
            if (empty($horariosMedico)) {
                respondJSON(false, 'El médico no tiene horarios configurados para este día');
            }
            
            // Verificar que la hora de la cita esté dentro de los horarios coincidentes
            $horaInicioTimestamp = strtotime($hora_inicio);
            $horaFinTimestamp = strtotime($hora_fin);
            $horarioValido = false;
            
            foreach ($horariosMedico as $horarioMedico) {
                $inicioMedico = strtotime($horarioMedico['hora_inicio']);
                $finMedico = strtotime($horarioMedico['hora_fin']);
                
                foreach ($horariosInstitucion as $horarioInst) {
                    $inicioInst = strtotime($horarioInst['hora_inicio']);
                    $finInst = strtotime($horarioInst['hora_fin']);
                    
                    // Verificar si hay intersección
                    if ($inicioMedico < $finInst && $finMedico > $inicioInst) {
                        $inicioComun = max($inicioMedico, $inicioInst);
                        $finComun = min($finMedico, $finInst);
                        
                        // Verificar que la cita esté dentro del horario común
                        if ($horaInicioTimestamp >= $inicioComun && $horaFinTimestamp <= $finComun) {
                            $horarioValido = true;
                            break 2;
                        }
                    }
                }
            }
            
            if (!$horarioValido) {
                respondJSON(false, 'La hora seleccionada no coincide con los horarios disponibles de la institución y el médico');
            }
        }
        
        if (empty($paciente_nombre) || empty($paciente_email) || empty($paciente_telefono)) {
            respondJSON(false, 'Por favor completa todos los campos de contacto');
        }
        
        if (!filter_var($paciente_email, FILTER_VALIDATE_EMAIL)) {
            respondJSON(false, 'El email no es válido');
        }
        
        if (strtotime($fecha) < strtotime(date('Y-m-d'))) {
            respondJSON(false, 'No se pueden agendar citas en fechas pasadas');
        }
        
        // Verificar conflictos
        try {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) as total
                 FROM citas 
                 WHERE medico_id = :medico_id
                 AND fecha_cita = :fecha
                 AND (estado = 'pendiente' OR estado = 'confirmada')
                 AND (
                     (hora_inicio <= :hora_inicio1 AND hora_fin > :hora_inicio2)
                     OR (hora_inicio < :hora_fin1 AND hora_fin >= :hora_fin2)
                     OR (hora_inicio >= :hora_inicio3 AND hora_fin <= :hora_fin3)
                 )"
            );
            
            $stmt->execute([
                ':medico_id' => $medico_id,
                ':fecha' => $fecha,
                ':hora_inicio1' => $hora_inicio . ':00',
                ':hora_inicio2' => $hora_inicio . ':00',
                ':hora_inicio3' => $hora_inicio . ':00',
                ':hora_fin1' => $hora_fin . ':00',
                ':hora_fin2' => $hora_fin . ':00',
                ':hora_fin3' => $hora_fin . ':00'
            ]);
            
            $conflicto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($conflicto && $conflicto['total'] > 0) {
                respondJSON(false, 'Este horario ya no está disponible. Por favor selecciona otro.');
            }
            
        } catch (Exception $e) {
            error_log("Error verificando conflictos: " . $e->getMessage());
        }
        
        // Insertar cita usando PDO PURO
        try {
            $sql = "INSERT INTO citas (
                medico_id,
                ubicacion_id,
                fecha_cita,
                hora_inicio,
                hora_fin,
                paciente_nombre,
                paciente_email,
                paciente_telefono,
                tipo_consulta,
                motivo_consulta,
                estado,
                created_at,
                updated_at
            ) VALUES (
                :medico_id,
                :ubicacion_id,
                :fecha_cita,
                :hora_inicio,
                :hora_fin,
                :paciente_nombre,
                :paciente_email,
                :paciente_telefono,
                :tipo_consulta,
                :motivo_consulta,
                :estado,
                NOW(),
                NOW()
            )";
            
            $stmt = $pdo->prepare($sql);
            
            // Bind de parámetros con tipos explícitos
            $stmt->bindValue(':medico_id', $medico_id, PDO::PARAM_INT);
            // Manejar ubicacion_id null correctamente
            if ($ubicacion_id !== null) {
                $stmt->bindValue(':ubicacion_id', $ubicacion_id, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':ubicacion_id', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':fecha_cita', $fecha, PDO::PARAM_STR);
            $stmt->bindValue(':hora_inicio', $hora_inicio . ':00', PDO::PARAM_STR);
            $stmt->bindValue(':hora_fin', $hora_fin . ':00', PDO::PARAM_STR);
            $stmt->bindValue(':paciente_nombre', $paciente_nombre, PDO::PARAM_STR);
            $stmt->bindValue(':paciente_email', $paciente_email, PDO::PARAM_STR);
            $stmt->bindValue(':paciente_telefono', $paciente_telefono, PDO::PARAM_STR);
            $stmt->bindValue(':tipo_consulta', $tipo_consulta, PDO::PARAM_STR);
            $stmt->bindValue(':motivo_consulta', $motivo_consulta, PDO::PARAM_STR);
            $stmt->bindValue(':estado', 'pendiente', PDO::PARAM_STR);
            
            error_log("=== INSERTANDO CITA ===");
            error_log("SQL: " . $sql);
            error_log("Medico ID: " . $medico_id);
            error_log("Estado: pendiente");
            
            $result = $stmt->execute();
            
            if ($result) {
                $citaId = $pdo->lastInsertId();
                
                // Verificar que se insertó correctamente
                $verify = $pdo->prepare("SELECT id, estado, paciente_nombre FROM citas WHERE id = ?");
                $verify->execute([$citaId]);
                $citaCreada = $verify->fetch(PDO::FETCH_ASSOC);
                
                error_log("✅ Cita creada - ID: " . $citaId);
                error_log("✅ Estado en BD: " . ($citaCreada['estado'] ?? 'NULL'));
                error_log("✅ Paciente: " . ($citaCreada['paciente_nombre'] ?? 'NULL'));
                
                // ========== ENVIAR CORREOS ==========
                try {
                    CitaEmailHelper::enviarEmailsCitaCreada($citaId);
                    error_log("✅ Emails de confirmación enviados para cita #$citaId");
                } catch (Exception $emailError) {
                    // No fallar la operación si el email falla
                    error_log("⚠️ Error enviando emails (cita creada): " . $emailError->getMessage());
                }
                // ====================================
                CiplasticWebhook::citaCreada($citaId);
                
                respondJSON(true, '¡Solicitud de cita enviada correctamente! El doctor te contactará pronto para confirmar.', [
                    'cita_id' => $citaId,
                    'fecha' => $fecha,
                    'hora_inicio' => $hora_inicio,
                    'hora_fin' => $hora_fin,
                    'estado' => $citaCreada['estado'],
                    'paciente' => $citaCreada['paciente_nombre']
                ]);
            } else {
                $errorInfo = $stmt->errorInfo();
                throw new Exception('Error ejecutando INSERT: ' . $errorInfo[2]);
            }
            
        } catch (PDOException $e) {
            error_log("❌ Error PDO al crear cita: " . $e->getMessage());
            error_log("SQL State: " . $e->getCode());
            error_log("SQL Error Info: " . print_r($stmt->errorInfo() ?? [], true));
            respondJSON(false, 'Error al procesar la solicitud: ' . $e->getMessage());
        } catch (Exception $e) {
            error_log("❌ Error general al crear cita: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            respondJSON(false, 'Error al procesar la solicitud: ' . $e->getMessage());
        }
    }
    
    // ==================== CANCEL/REJECT APPOINTMENT ====================
    elseif ($action === 'cancel_appointment') {
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respondJSON(false, 'Método no permitido');
        }
        
        $cita_id = (int)($input['cita_id'] ?? 0);
        $motivo = trim($input['motivo'] ?? 'Sin motivo especificado');
        $medico_id = (int)($input['medico_id'] ?? 0);
        
        if (!$cita_id || !$medico_id) {
            respondJSON(false, 'Datos incompletos');
        }
        
        try {
            $cita = $db->selectOne(
                "SELECT * FROM citas WHERE id = ? AND medico_id = ?",
                [$cita_id, $medico_id]
            );
            
            if (!$cita) {
                respondJSON(false, 'Cita no encontrada o no autorizado');
            }
            
            $nuevoEstado = ($cita['estado'] === 'pendiente') ? 'rechazada' : 'cancelada';
            
            $stmt = $pdo->prepare(
                "UPDATE citas 
                 SET estado = :estado, 
                     motivo_cancelacion = :motivo, 
                     updated_at = NOW() 
                 WHERE id = :cita_id AND medico_id = :medico_id"
            );
            
            $result = $stmt->execute([
                ':estado' => $nuevoEstado,
                ':motivo' => $motivo,
                ':cita_id' => $cita_id,
                ':medico_id' => $medico_id
            ]);
            
            if ($result) {
                CiplasticWebhook::citaCancelada($cita_id);

                $mensaje = $nuevoEstado === 'rechazada'
                    ? 'Cita rechazada correctamente.'
                    : 'Cita cancelada correctamente.';

                respondJSON(true, $mensaje, [
                    'cita_id' => $cita_id,
                    'nuevo_estado' => $nuevoEstado
                ]);
            } else {
                throw new Exception('No se pudo actualizar la cita');
            }
            
        } catch (Exception $e) {
            error_log("Error cancelando/rechazando cita: " . $e->getMessage());
            respondJSON(false, 'Error al procesar: ' . $e->getMessage());
        }
    }
    
    else {
        respondJSON(false, 'Acción no válida: ' . $action);
    }
    
} catch (Exception $e) {
    error_log("Error general en API citas: " . $e->getMessage());
    http_response_code(500);
    respondJSON(false, 'Error del servidor');
}
?>