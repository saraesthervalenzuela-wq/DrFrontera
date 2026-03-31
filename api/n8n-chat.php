<?php
/**
 * API para n8n - Sistema de Chatbot con IA
 * Doctor Frontera
 * 
 * Este endpoint actúa como intermediario seguro entre n8n Cloud y la base de datos MySQL
 * Evita exponer MySQL directamente al público
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Headers CORS y JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-N8N-Token');

// Manejar preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Token de seguridad (compartido con n8n Cloud)
define('N8N_SECRET_TOKEN', 'a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77');

/**
 * Validar token de seguridad
 */
function validarToken() {
    $token = $_SERVER['HTTP_X_N8N_TOKEN'] ?? '';
    
    if ($token !== N8N_SECRET_TOKEN) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'Token de autenticación inválido',
            'timestamp' => date('c')
        ]);
        exit;
    }
}

/**
 * Enviar respuesta JSON
 */
function sendResponse($success, $data = null, $message = null, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message,
        'timestamp' => date('c')
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Log de actividad (para debugging)
 */
function logActivity($action, $data = []) {
    $logFile = __DIR__ . '/../logs/n8n-activity.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'action' => $action,
        'data' => $data,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    @file_put_contents($logFile, json_encode($logEntry) . PHP_EOL, FILE_APPEND);
}

// Validar token antes de procesar
validarToken();

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Solo se permite método POST', 405);
}

// Inicializar base de datos
try {
    $db = getDB();
} catch (Exception $e) {
    logActivity('error_db_connection', ['error' => $e->getMessage()]);
    sendResponse(false, null, 'Error de conexión a base de datos', 500);
}

// Obtener input JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendResponse(false, null, 'JSON inválido', 400);
}

$action = $input['action'] ?? null;

if (!$action) {
    sendResponse(false, null, 'Acción no especificada', 400);
}

try {
    
    switch ($action) {
        
        // ===== OBTENER HISTORIAL DE MENSAJES =====
        case 'get_historial':
            $ticketId = intval($input['ticket_id'] ?? 0);
            
            if ($ticketId <= 0) {
                sendResponse(false, null, 'ID de ticket inválido', 400);
            }
            
            $historial = $db->select(
                "SELECT id, usuario_id, remitente_tipo, remitente_nombre, mensaje, 
                        leido, created_at
                 FROM chat_mensajes
                 WHERE ticket_id = ?
                 ORDER BY created_at DESC
                 LIMIT 50",
                [$ticketId]
            );
            
            logActivity('get_historial', ['ticket_id' => $ticketId, 'mensajes' => count($historial)]);
            
            sendResponse(true, [
                'historial' => array_reverse($historial), // Ordenar cronológicamente
                'total' => count($historial)
            ]);
            break;
        
        // ===== GUARDAR MENSAJE DEL USUARIO =====
        case 'guardar_mensaje_usuario':
            $ticketId = intval($input['ticket_id'] ?? 0);
            $usuarioId = intval($input['usuario_id'] ?? 0);
            $usuarioNombre = trim($input['usuario_nombre'] ?? 'Usuario');
            $mensaje = trim($input['mensaje'] ?? '');
            
            if ($ticketId <= 0 || $usuarioId <= 0 || empty($mensaje)) {
                sendResponse(false, null, 'Datos incompletos', 400);
            }
            
            $insertId = $db->execute(
                "INSERT INTO chat_mensajes 
                 (ticket_id, usuario_id, remitente_tipo, remitente_nombre, mensaje, leido, created_at)
                 VALUES (?, ?, 'usuario', ?, ?, 0, NOW())",
                [$ticketId, $usuarioId, $usuarioNombre, $mensaje]
            );
            
            logActivity('guardar_mensaje_usuario', [
                'ticket_id' => $ticketId,
                'usuario_id' => $usuarioId,
                'mensaje_length' => strlen($mensaje)
            ]);
            
            sendResponse(true, [
                'mensaje_id' => $insertId,
                'ticket_id' => $ticketId
            ], 'Mensaje guardado');
            break;
        
        // ===== GUARDAR RESPUESTA DE IA =====
        case 'guardar_respuesta_ia':
            $ticketId = intval($input['ticket_id'] ?? 0);
            $respuesta = trim($input['respuesta'] ?? '');
            $agenteNombre = trim($input['agente_nombre'] ?? 'Asistente Virtual');
            
            if ($ticketId <= 0 || empty($respuesta)) {
                sendResponse(false, null, 'Datos incompletos', 400);
            }
            
            $insertId = $db->execute(
                "INSERT INTO chat_mensajes 
                 (ticket_id, usuario_id, remitente_tipo, remitente_nombre, mensaje, leido, created_at)
                 VALUES (?, NULL, 'agente_ia', ?, ?, 0, NOW())",
                [$ticketId, $agenteNombre, $respuesta]
            );
            
            logActivity('guardar_respuesta_ia', [
                'ticket_id' => $ticketId,
                'respuesta_length' => strlen($respuesta)
            ]);
            
            sendResponse(true, [
                'mensaje_id' => $insertId,
                'ticket_id' => $ticketId
            ], 'Respuesta guardada');
            break;
        
        // ===== ACTUALIZAR TICKET (última actividad) =====
        case 'actualizar_ticket':
            $ticketId = intval($input['ticket_id'] ?? 0);
            
            if ($ticketId <= 0) {
                sendResponse(false, null, 'ID de ticket inválido', 400);
            }
            
            $db->execute(
                "UPDATE tickets_soporte 
                 SET ultima_actividad = NOW()
                 WHERE id = ?",
                [$ticketId]
            );
            
            logActivity('actualizar_ticket', ['ticket_id' => $ticketId]);
            
            sendResponse(true, ['ticket_id' => $ticketId], 'Ticket actualizado');
            break;
        
        // ===== ESCALAR A OPERADOR HUMANO =====
        case 'escalar_operador':
            $ticketId = intval($input['ticket_id'] ?? 0);
            
            if ($ticketId <= 0) {
                sendResponse(false, null, 'ID de ticket inválido', 400);
            }
            
            $db->execute(
                "UPDATE tickets_soporte 
                 SET prioridad = 'alta', 
                     estado = 'en_proceso',
                     ultima_actividad = NOW()
                 WHERE id = ?",
                [$ticketId]
            );
            
            // Insertar mensaje automático
            $db->execute(
                "INSERT INTO chat_mensajes 
                 (ticket_id, usuario_id, remitente_tipo, remitente_nombre, mensaje, leido, created_at)
                 VALUES (?, NULL, 'sistema', 'Sistema', 'Tu consulta ha sido escalada a un operador humano. Te responderemos pronto.', 0, NOW())",
                [$ticketId]
            );
            
            logActivity('escalar_operador', ['ticket_id' => $ticketId]);
            
            sendResponse(true, ['ticket_id' => $ticketId], 'Ticket escalado a operador');
            break;
        
        // ===== OBTENER INFORMACIÓN DEL TICKET =====
        case 'get_ticket_info':
            $ticketId = intval($input['ticket_id'] ?? 0);
            
            if ($ticketId <= 0) {
                sendResponse(false, null, 'ID de ticket inválido', 400);
            }
            
            $ticket = $db->selectOne(
                "SELECT t.id, t.usuario_id, t.asunto, t.categoria, t.estado, 
                        t.prioridad, t.created_at, t.ultima_actividad,
                        u.nombre, u.apellido, u.email
                 FROM tickets_soporte t
                 LEFT JOIN usuarios u ON t.usuario_id = u.id
                 WHERE t.id = ?",
                [$ticketId]
            );
            
            if (!$ticket) {
                sendResponse(false, null, 'Ticket no encontrado', 404);
            }
            
            logActivity('get_ticket_info', ['ticket_id' => $ticketId]);
            
            sendResponse(true, $ticket);
            break;
        
        // ===== OBTENER FAQs (para contexto de IA) =====
        case 'get_faqs':
            $categoria = $input['categoria'] ?? null;
            
            $sql = "SELECT id, categoria, pregunta, respuesta 
                    FROM soporte_faq
                    WHERE activo = 1";
            
            $params = [];
            if ($categoria) {
                $sql .= " AND categoria = ?";
                $params[] = $categoria;
            }
            
            $sql .= " ORDER BY orden ASC LIMIT 20";
            
            $faqs = $db->select($sql, $params);
            
            logActivity('get_faqs', ['categoria' => $categoria, 'total' => count($faqs)]);
            
            sendResponse(true, ['faqs' => $faqs]);
            break;
        
        // ===== PROCESO COMPLETO: Recibir mensaje y obtener contexto =====
        case 'procesar_mensaje_completo':
            $ticketId = intval($input['ticket_id'] ?? 0);
            $usuarioId = intval($input['usuario_id'] ?? 0);
            $usuarioNombre = trim($input['usuario_nombre'] ?? 'Usuario');
            $mensaje = trim($input['mensaje'] ?? '');
            
            if ($ticketId <= 0 || $usuarioId <= 0 || empty($mensaje)) {
                sendResponse(false, null, 'Datos incompletos', 400);
            }
            
            // 1. Guardar mensaje del usuario
            $mensajeId = $db->execute(
                "INSERT INTO chat_mensajes 
                 (ticket_id, usuario_id, remitente_tipo, remitente_nombre, mensaje, leido, created_at)
                 VALUES (?, ?, 'usuario', ?, ?, 0, NOW())",
                [$ticketId, $usuarioId, $usuarioNombre, $mensaje]
            );
            
            // 2. Obtener historial reciente
            $historial = $db->select(
                "SELECT remitente_tipo, remitente_nombre, mensaje, created_at
                 FROM chat_mensajes
                 WHERE ticket_id = ?
                 ORDER BY created_at DESC
                 LIMIT 10",
                [$ticketId]
            );
            
            // 3. Obtener info del ticket
            $ticket = $db->selectOne(
                "SELECT t.asunto, t.categoria, u.nombre, u.apellido
                 FROM tickets_soporte t
                 LEFT JOIN usuarios u ON t.usuario_id = u.id
                 WHERE t.id = ?",
                [$ticketId]
            );
            
            logActivity('procesar_mensaje_completo', [
                'ticket_id' => $ticketId,
                'usuario_id' => $usuarioId,
                'mensaje_id' => $mensajeId
            ]);
            
            sendResponse(true, [
                'mensaje_id' => $mensajeId,
                'historial' => array_reverse($historial),
                'ticket_info' => $ticket
            ]);
            break;
        
        // ========================================
        // ENDPOINTS PARA BÚSQUEDA DE MÉDICOS (IA)
        // ========================================
        
        // ===== BUSCAR MÉDICOS =====
        case 'buscar_medicos':
            $especialidad = trim($input['especialidad'] ?? '');
            $ciudad = trim($input['ciudad'] ?? '');
            $nombre = trim($input['nombre'] ?? '');
            $verificado = isset($input['verificado']) ? intval($input['verificado']) : null;
            $destacado = isset($input['destacado']) ? intval($input['destacado']) : null;
            $limit = intval($input['limit'] ?? 10);
            
            $sql = "SELECT m.id, m.slug, m.verificado, m.mostrar_en_inicio,
                           m.foto_perfil, m.calificacion_promedio, m.total_resenas,
                           m.precio_consulta, m.consulta_online, m.consulta_presencial,
                           m.ciudad, m.anos_experiencia,
                           COALESCE(mp.titulo_profesional, CONCAT(u.nombre, ' ', u.apellido), 'Médico') as nombre_medico,
                           CONCAT(u.nombre, ' ', u.apellido) as nombre_completo,
                           COALESCE(e.nombre, 'General') as especialidad,
                           COALESCE(mp.ciudad, m.ciudad, 'No especificada') as ciudad_completa,
                           COALESCE(mp.consultorio, 'Consultorio particular') as consultorio
                    FROM medicos m
                    LEFT JOIN usuarios u ON m.usuario_id = u.id
                    LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
                    LEFT JOIN especialidades e ON m.especialidad_id = e.id
                    WHERE m.perfil_activo = 1";
            
            $params = [];
            
            if (!empty($especialidad)) {
                $sql .= " AND e.nombre LIKE ?";
                $params[] = "%{$especialidad}%";
            }
            
            if (!empty($ciudad)) {
                $sql .= " AND (m.ciudad LIKE ? OR mp.ciudad LIKE ?)";
                $params[] = "%{$ciudad}%";
                $params[] = "%{$ciudad}%";
            }
            
            if (!empty($nombre)) {
                $sql .= " AND (mp.titulo_profesional LIKE ? OR CONCAT(u.nombre, ' ', u.apellido) LIKE ?)";
                $params[] = "%{$nombre}%";
                $params[] = "%{$nombre}%";
            }
            
            if ($verificado !== null) {
                $sql .= " AND m.verificado = ?";
                $params[] = $verificado;
            }
            
            if ($destacado !== null) {
                $sql .= " AND m.mostrar_en_inicio = ?";
                $params[] = $destacado;
            }
            
            $sql .= " ORDER BY m.verificado DESC, m.mostrar_en_inicio DESC, m.calificacion_promedio DESC
                     LIMIT ?";
            $params[] = $limit;
            
            $medicos = $db->select($sql, $params);
            
            logActivity('buscar_medicos', [
                'especialidad' => $especialidad,
                'ciudad' => $ciudad,
                'nombre' => $nombre,
                'resultados' => count($medicos)
            ]);
            
            sendResponse(true, [
                'medicos' => $medicos,
                'total' => count($medicos),
                'filtros_aplicados' => [
                    'especialidad' => $especialidad ?: null,
                    'ciudad' => $ciudad ?: null,
                    'verificado' => $verificado,
                    'destacado' => $destacado
                ]
            ]);
            break;
        
        // ===== OBTENER ESPECIALIDADES DISPONIBLES =====
        case 'get_especialidades':
            $conConteo = isset($input['con_conteo']) ? $input['con_conteo'] : true;
            
            if ($conConteo) {
                $especialidades = $db->select(
                    "SELECT e.id, e.nombre, e.icono, COUNT(m.id) as total_medicos
                     FROM especialidades e
                     LEFT JOIN medicos m ON e.id = m.especialidad_id AND m.perfil_activo = 1
                     GROUP BY e.id, e.nombre, e.icono
                     HAVING total_medicos > 0
                     ORDER BY total_medicos DESC, e.nombre ASC",
                    []
                );
            } else {
                $especialidades = $db->select(
                    "SELECT id, nombre, icono FROM especialidades ORDER BY nombre ASC",
                    []
                );
            }
            
            logActivity('get_especialidades', ['total' => count($especialidades)]);
            
            sendResponse(true, [
                'especialidades' => $especialidades,
                'total' => count($especialidades)
            ]);
            break;
        
        // ===== OBTENER DETALLE DE MÉDICO =====
        case 'get_medico_detalle':
            $medicoId = intval($input['medico_id'] ?? 0);
            $slug = trim($input['slug'] ?? '');
            
            if ($medicoId <= 0 && empty($slug)) {
                sendResponse(false, null, 'Debe proporcionar medico_id o slug', 400);
            }
            
            $whereClause = $medicoId > 0 ? "m.id = ?" : "m.slug = ?";
            $paramValue = $medicoId > 0 ? $medicoId : $slug;
            
            $medico = $db->selectOne(
                "SELECT m.id, m.slug, m.verificado, m.foto_perfil, m.calificacion_promedio,
                        m.total_resenas, m.precio_consulta, m.consulta_online, m.consulta_presencial,
                        m.ciudad, m.anos_experiencia,
                        COALESCE(mp.titulo_profesional, CONCAT(u.nombre, ' ', u.apellido), 'Médico') as nombre_medico,
                        CONCAT(u.nombre, ' ', u.apellido) as nombre_completo,
                        u.email, u.telefono,
                        e.nombre as especialidad,
                        mp.biografia, mp.universidad, mp.ano_graduacion,
                        mp.servicios_ofrecidos, mp.idiomas_hablados,
                        mp.consultorio, mp.ciudad as ciudad_consultorio, mp.estado,
                        mp.telefono_consultorio, mp.celular_publico
                 FROM medicos m
                 LEFT JOIN usuarios u ON m.usuario_id = u.id
                 LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
                 LEFT JOIN especialidades e ON m.especialidad_id = e.id
                 WHERE {$whereClause} AND m.perfil_activo = 1",
                [$paramValue]
            );
            
            if (!$medico) {
                sendResponse(false, null, 'Médico no encontrado', 404);
            }
            
            logActivity('get_medico_detalle', [
                'medico_id' => $medicoId,
                'slug' => $slug,
                'encontrado' => true
            ]);
            
            sendResponse(true, $medico);
            break;
        
        // ===== OBTENER HORARIOS DE MÉDICO =====
        case 'get_horarios_medico':
            $medicoId = intval($input['medico_id'] ?? 0);
            
            if ($medicoId <= 0) {
                sendResponse(false, null, 'ID de médico inválido', 400);
            }
            
            $horarios = $db->select(
                "SELECT mh.id, mh.dia_semana, mh.hora_inicio, mh.hora_fin, mh.activo,
                        CASE mh.dia_semana
                            WHEN 0 THEN 'Domingo'
                            WHEN 1 THEN 'Lunes'
                            WHEN 2 THEN 'Martes'
                            WHEN 3 THEN 'Miércoles'
                            WHEN 4 THEN 'Jueves'
                            WHEN 5 THEN 'Viernes'
                            WHEN 6 THEN 'Sábado'
                        END as dia_nombre
                 FROM medicos_horarios mh
                 WHERE mh.medico_id = ? AND mh.activo = 1
                 ORDER BY mh.dia_semana, mh.hora_inicio",
                [$medicoId]
            );
            
            logActivity('get_horarios_medico', [
                'medico_id' => $medicoId,
                'horarios_encontrados' => count($horarios)
            ]);
            
            sendResponse(true, [
                'medico_id' => $medicoId,
                'horarios' => $horarios,
                'total' => count($horarios)
            ]);
            break;
        
        // ===== VERIFICAR DISPONIBILIDAD DE MÉDICO EN UNA FECHA =====
        case 'verificar_disponibilidad':
            $medicoId = intval($input['medico_id'] ?? 0);
            $fecha = $input['fecha'] ?? date('Y-m-d');
            
            if ($medicoId <= 0) {
                sendResponse(false, null, 'ID de médico inválido', 400);
            }
            
            // Validar formato de fecha
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                sendResponse(false, null, 'Formato de fecha inválido. Use YYYY-MM-DD', 400);
            }
            
            // Obtener día de la semana (0-6)
            $diaSemana = date('w', strtotime($fecha));
            
            // Verificar si el médico tiene horario ese día
            $horarioDia = $db->select(
                "SELECT hora_inicio, hora_fin
                 FROM medicos_horarios
                 WHERE medico_id = ? AND dia_semana = ? AND activo = 1",
                [$medicoId, $diaSemana]
            );
            
            // Contar citas ya agendadas ese día
            $citasAgendadas = $db->selectOne(
                "SELECT COUNT(*) as total
                 FROM citas
                 WHERE medico_id = ? 
                 AND DATE(fecha_hora) = ?
                 AND estado NOT IN ('cancelada', 'rechazada')",
                [$medicoId, $fecha]
            );
            
            $totalCitas = $citasAgendadas['total'] ?? 0;
            $disponible = !empty($horarioDia) && $totalCitas < 10;
            
            logActivity('verificar_disponibilidad', [
                'medico_id' => $medicoId,
                'fecha' => $fecha,
                'disponible' => $disponible
            ]);
            
            sendResponse(true, [
                'medico_id' => $medicoId,
                'fecha' => $fecha,
                'dia_semana' => $diaSemana,
                'disponible' => $disponible,
                'tiene_horario' => !empty($horarioDia),
                'horarios' => $horarioDia,
                'citas_agendadas' => $totalCitas,
                'espacios_disponibles' => max(0, 10 - $totalCitas)
            ]);
            break;
        
        // ===== OBTENER MÉDICOS DESTACADOS =====
        case 'get_medicos_destacados':
            $limit = intval($input['limit'] ?? 6);
            $soloVerificados = isset($input['solo_verificados']) ? $input['solo_verificados'] : false;
            
            $sql = "SELECT m.id, m.slug, m.verificado, m.foto_perfil,
                           m.calificacion_promedio, m.total_resenas, m.precio_consulta,
                           m.consulta_online, m.consulta_presencial,
                           COALESCE(mp.titulo_profesional, CONCAT(u.nombre, ' ', u.apellido)) as nombre_medico,
                           e.nombre as especialidad,
                           COALESCE(m.ciudad, mp.ciudad) as ciudad
                    FROM medicos m
                    LEFT JOIN usuarios u ON m.usuario_id = u.id
                    LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
                    LEFT JOIN especialidades e ON m.especialidad_id = e.id
                    WHERE m.perfil_activo = 1 AND m.mostrar_en_inicio = 1";
            
            if ($soloVerificados) {
                $sql .= " AND m.verificado = 1";
            }
            
            $sql .= " ORDER BY m.orden_carrusel DESC, m.verificado DESC, m.calificacion_promedio DESC
                     LIMIT ?";
            
            $medicosDestacados = $db->select($sql, [$limit]);
            
            logActivity('get_medicos_destacados', ['total' => count($medicosDestacados)]);
            
            sendResponse(true, [
                'medicos_destacados' => $medicosDestacados,
                'total' => count($medicosDestacados)
            ]);
            break;
        
        // ===== OBTENER CIUDADES CON MÉDICOS =====
        case 'get_ciudades':
            $ciudades = $db->select(
                "SELECT DISTINCT 
                        COALESCE(m.ciudad, mp.ciudad, 'No especificada') as ciudad,
                        COUNT(m.id) as total_medicos
                 FROM medicos m
                 LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
                 WHERE m.perfil_activo = 1 
                 AND (m.ciudad IS NOT NULL OR mp.ciudad IS NOT NULL)
                 GROUP BY ciudad
                 HAVING total_medicos > 0
                 ORDER BY total_medicos DESC, ciudad ASC",
                []
            );
            
            logActivity('get_ciudades', ['total' => count($ciudades)]);
            
            sendResponse(true, [
                'ciudades' => $ciudades,
                'total' => count($ciudades)
            ]);
            break;
        
        // ===== HEALTH CHECK =====
        case 'health':
            sendResponse(true, [
                'status' => 'healthy',
                'database' => 'connected',
                'timestamp' => date('c')
            ]);
            break;
        
        default:
            sendResponse(false, null, 'Acción no reconocida: ' . $action, 400);
    }
    
} catch (Exception $e) {
    logActivity('error', [
        'action' => $action,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    sendResponse(false, null, 'Error interno del servidor: ' . $e->getMessage(), 500);
}

