<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../config/functions.php';

$db = getDB();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_available_slots':
            getAvailableSlots($db);
            break;
            
        case 'create_appointment':
            createAppointment($db);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    error_log("Error en API citas: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function getAvailableSlots($db) {
    $medico_id = (int)($_GET['medico_id'] ?? 0);
    $fecha = $_GET['fecha'] ?? '';
    $ubicacion_id = (int)($_GET['ubicacion_id'] ?? 0);
    
    if (!$medico_id || !$fecha) {
        throw new Exception('Parámetros faltantes');
    }
    
    // Validar formato de fecha
    $dateObj = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$dateObj) {
        throw new Exception('Formato de fecha inválido');
    }
    
    // Obtener día de la semana (0=Domingo, 1=Lunes, etc.)
    $dayOfWeek = (int)$dateObj->format('w');
    
    // Obtener horarios del médico para ese día
    $horarios = $db->select(
        "SELECT mh.*, mu.nombre_consultorio 
         FROM medicos_horarios mh
         LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
         WHERE mh.medico_id = ? 
         AND mh.dia_semana = ? 
         AND mh.activo = 1
         " . ($ubicacion_id > 0 ? "AND mh.ubicacion_id = ?" : "") . "
         ORDER BY mh.hora_inicio",
        $ubicacion_id > 0 ? [$medico_id, $dayOfWeek, $ubicacion_id] : [$medico_id, $dayOfWeek]
    );
    
    if (empty($horarios)) {
        echo json_encode([
            'success' => true,
            'slots' => []
        ]);
        return;
    }
    
    // Obtener citas ya agendadas para ese día
    $citasAgendadas = $db->select(
        "SELECT hora_inicio, hora_fin 
         FROM citas 
         WHERE medico_id = ? 
         AND fecha = ? 
         AND estado IN ('pendiente', 'confirmada')
         " . ($ubicacion_id > 0 ? "AND ubicacion_id = ?" : ""),
        $ubicacion_id > 0 ? [$medico_id, $fecha, $ubicacion_id] : [$medico_id, $fecha]
    );
    
    // Crear array de slots ocupados
    $ocupados = [];
    foreach ($citasAgendadas as $cita) {
        $ocupados[] = $cita['hora_inicio'] . '-' . $cita['hora_fin'];
    }
    
    // Generar slots disponibles
    $slots = [];
    $duracionSlot = 30; // minutos
    
    foreach ($horarios as $horario) {
        $inicio = new DateTime($horario['hora_inicio']);
        $fin = new DateTime($horario['hora_fin']);
        
        while ($inicio < $fin) {
            $slotInicio = $inicio->format('H:i');
            $inicio->modify("+{$duracionSlot} minutes");
            $slotFin = $inicio->format('H:i');
            
            if ($inicio > $fin) {
                break;
            }
            
            $slotKey = $slotInicio . '-' . $slotFin;
            $disponible = !in_array($slotKey, $ocupados);
            
            // No mostrar slots que ya pasaron si es hoy
            if ($fecha === date('Y-m-d')) {
                $now = new DateTime();
                $slotDateTime = new DateTime($fecha . ' ' . $slotInicio);
                if ($slotDateTime <= $now) {
                    continue;
                }
            }
            
            $slots[] = [
                'start' => $slotInicio,
                'end' => $slotFin,
                'available' => $disponible,
                'location' => $horario['nombre_consultorio'],
                'ubicacion_id' => $horario['ubicacion_id']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'slots' => $slots
    ]);
}

function createAppointment($db) {
    // Validar que sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    // Obtener datos del POST
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    // Validar campos requeridos
    $required = ['medico_id', 'fecha', 'hora_inicio', 'hora_fin', 'paciente_nombre', 'paciente_email', 'paciente_telefono'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            throw new Exception("Campo requerido faltante: {$field}");
        }
    }
    
    // Sanitizar datos
    $medico_id = (int)$data['medico_id'];
    $ubicacion_id = !empty($data['ubicacion_id']) ? (int)$data['ubicacion_id'] : null;
    $fecha = $data['fecha'];
    $hora_inicio = $data['hora_inicio'];
    $hora_fin = $data['hora_fin'];
    $paciente_nombre = sanitize($data['paciente_nombre']);
    $paciente_email = filter_var($data['paciente_email'], FILTER_SANITIZE_EMAIL);
    $paciente_telefono = sanitize($data['paciente_telefono']);
    $tipo_consulta = sanitize($data['tipo_consulta'] ?? '');
    $motivo_consulta = sanitize($data['motivo_consulta'] ?? '');
    
    // Validar email
    if (!filter_var($paciente_email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email inválido');
    }
    
    // Verificar que el slot sigue disponible
    $conflicto = $db->selectOne(
        "SELECT id FROM citas 
         WHERE medico_id = ? 
         AND fecha = ? 
         AND hora_inicio = ?
         AND estado IN ('pendiente', 'confirmada')",
        [$medico_id, $fecha, $hora_inicio]
    );
    
    if ($conflicto) {
        throw new Exception('Este horario ya no está disponible. Por favor selecciona otro.');
    }
    
    // Crear la cita
    $citaId = $db->execute(
        "INSERT INTO citas (medico_id, ubicacion_id, fecha, hora_inicio, hora_fin, 
                           paciente_nombre, paciente_email, paciente_telefono, 
                           tipo_consulta, motivo_consulta, estado) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')",
        [$medico_id, $ubicacion_id, $fecha, $hora_inicio, $hora_fin,
         $paciente_nombre, $paciente_email, $paciente_telefono,
         $tipo_consulta, $motivo_consulta]
    );
    
    // Obtener datos del médico para el email
    $medico = $db->selectOne(
        "SELECT m.*, u.nombre, u.apellido, u.email as medico_email,
                mp.celular_publico
         FROM medicos m
         JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
         WHERE m.id = ?",
        [$medico_id]
    );
    
    // Enviar emails de confirmación
    try {
        enviarEmailConfirmacion($medico, $data, $paciente_email);
        enviarEmailNotificacionMedico($medico, $data);
    } catch (Exception $e) {
        error_log("Error enviando emails: " . $e->getMessage());
        // No lanzar excepción, la cita ya está creada
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Cita agendada exitosamente',
        'cita_id' => $citaId
    ]);
}

function enviarEmailConfirmacion($medico, $data, $paciente_email) {
    $asunto = "Confirmación de cita - Dr. {$medico['nombre']} {$medico['apellido']}";
    
    $mensaje = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>Confirmación de Cita</h2>
        <p>Estimado/a {$data['paciente_nombre']},</p>
        <p>Su cita ha sido agendada exitosamente con los siguientes detalles:</p>
        
        <table style='border-collapse: collapse; margin: 20px 0;'>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Médico:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>Dr. {$medico['nombre']} {$medico['apellido']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Fecha:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['fecha']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Hora:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['hora_inicio']} - {$data['hora_fin']}</td>
            </tr>
        </table>
        
        <p><strong>Nota:</strong> Esta cita está pendiente de confirmación por parte del médico.</p>
        <p>Recibirá un correo de confirmación cuando el médico apruebe su cita.</p>
        
        <p>Si necesita cancelar o reprogramar, por favor contacte al consultorio.</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>Doctor Frontera - Sistema de Gestión Médica</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Doctor Frontera <noreply@doctorfrontera.com>" . "\r\n";
    
    mail($paciente_email, $asunto, $mensaje, $headers);
}

function enviarEmailNotificacionMedico($medico, $data) {
    if (empty($medico['medico_email'])) return;
    
    $asunto = "Nueva solicitud de cita - {$data['paciente_nombre']}";
    
    $mensaje = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>Nueva Solicitud de Cita</h2>
        <p>Dr. {$medico['nombre']},</p>
        <p>Ha recibido una nueva solicitud de cita:</p>
        
        <table style='border-collapse: collapse; margin: 20px 0;'>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Paciente:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['paciente_nombre']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Email:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['paciente_email']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Teléfono:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['paciente_telefono']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Fecha:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['fecha']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Hora:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['hora_inicio']} - {$data['hora_fin']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Tipo:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['tipo_consulta']}</td>
            </tr>
            <tr>
                <td style='padding: 8px; border: 1px solid #ddd;'><strong>Motivo:</strong></td>
                <td style='padding: 8px; border: 1px solid #ddd;'>{$data['motivo_consulta']}</td>
            </tr>
        </table>
        
        <p>Por favor, confirme o cancele esta cita desde su panel de administración.</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>Doctor Frontera - Sistema de Gestión Médica</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Doctor Frontera <noreply@doctorfrontera.com>" . "\r\n";
    
    mail($medico['medico_email'], $asunto, $mensaje, $headers);
}