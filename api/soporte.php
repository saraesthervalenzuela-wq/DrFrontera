<?php
/**
 * API de Soporte
 * Maneja operaciones REST para el sistema de soporte
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Headers CORS y JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inicializar base de datos
try {
    $db = new Database();
} catch (Exception $e) {
    sendResponse(false, null, 'Error de conexión a base de datos: ' . $e->getMessage(), 500);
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
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Verificar autenticación
 */
function verificarAuth() {
    if (!isset($_SESSION['usuario_id'])) {
        sendResponse(false, null, 'No autenticado', 401);
    }
    return [
        'usuario_id' => $_SESSION['usuario_id'],
        'tipo_usuario' => $_SESSION['tipo_usuario'] ?? 'usuario'
    ];
}

// Obtener acción (primero intentar desde JSON body, luego GET/POST)
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true) ?: [];
$action = $input['action'] ?? $_GET['action'] ?? $_POST['action'] ?? null;

if (!$action) {
    error_log("[SOPORTE ERROR] Acción no especificada. Raw input: " . substr($rawInput, 0, 200));
    sendResponse(false, null, 'Acción no especificada', 400);
}

try {
    switch ($action) {

        // ===== CREAR TICKET =====
        case 'crear_ticket':
            try {
                // $input ya está disponible desde arriba, no decodificar de nuevo
                $asunto = trim($input['asunto'] ?? '');
                $categoria = trim($input['categoria'] ?? 'general');
                $mensaje = trim($input['mensaje'] ?? '');
                
                // Log para debug
                error_log("[SOPORTE] crear_ticket - Asunto: $asunto, Categoria: $categoria");
                
                // Detectar si es ticket de Chat con IA (disponible para todos)
                $esChatIA = strpos($asunto, 'Chat con IA') !== false;
                error_log("[SOPORTE] Es Chat IA: " . ($esChatIA ? 'SI' : 'NO'));
                
                if ($esChatIA) {
                    // Chat con IA: NO requiere autenticación
                    $usuarioIdInput = $input['usuario_id'] ?? null;
                    $esAnonimo = !empty($usuarioIdInput) && strpos($usuarioIdInput, 'anon_') === 0;
                    
                    error_log("[SOPORTE] Usuario ID Input: " . ($usuarioIdInput ?? 'NULL'));
                    error_log("[SOPORTE] Es Anonimo: " . ($esAnonimo ? 'SI' : 'NO'));
                    
                    if ($esAnonimo) {
                        // Usuario anónimo
                        $usuarioId = 0; // ID especial para anónimos
                        $nombreCompleto = 'Usuario Anónimo';
                        $tipoUsuario = 'anonimo';
                        error_log("[SOPORTE] Usando usuario anónimo");
                    } else {
                        // Usuario autenticado o usuario sin ID
                        if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] > 0) {
                            // Usuario autenticado con sesión
                            $usuarioId = $_SESSION['usuario_id'];
                            $usuario = $db->selectOne(
                                "SELECT u.nombre, u.apellido FROM usuarios u WHERE u.id = ?",
                                [$usuarioId]
                            );
                            $nombreCompleto = $usuario ? trim($usuario['nombre'] . ' ' . $usuario['apellido']) : 'Usuario';
                            $tipoUsuario = $_SESSION['tipo_usuario'] ?? 'usuario';
                            error_log("[SOPORTE] Usuario autenticado: $usuarioId");
                        } else {
                            // No tiene sesión pero está intentando usar Chat IA
                            // Lo tratamos como anónimo
                            $usuarioId = 0;
                            $nombreCompleto = 'Usuario Anónimo';
                            $tipoUsuario = 'anonimo';
                            $esAnonimo = true;
                            error_log("[SOPORTE] Sin sesión, usando anónimo");
                        }
                    }
                } else {
                    // Tickets normales: SÍ requieren autenticación
                    $auth = verificarAuth();
                    $usuarioId = $auth['usuario_id'];
                    $usuario = $db->selectOne(
                        "SELECT u.nombre, u.apellido FROM usuarios u WHERE u.id = ?",
                        [$usuarioId]
                    );
                    
                    if (!$usuario) {
                        sendResponse(false, null, 'Usuario no encontrado', 404);
                    }
                    
                    $nombreCompleto = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
                    $tipoUsuario = $auth['tipo_usuario'];
                }

                if (empty($asunto) || empty($mensaje)) {
                    sendResponse(false, null, 'Asunto y mensaje son requeridos', 400);
                }

                error_log("[SOPORTE] Creando ticket - Usuario: $usuarioId, Nombre: $nombreCompleto");

                // Crear ticket
                $ticketId = $db->execute(
                    "INSERT INTO tickets_soporte (usuario_id, asunto, categoria, estado, prioridad, created_at) 
                     VALUES (?, ?, ?, 'abierto', 'media', NOW())",
                    [$usuarioId, $asunto, $categoria]
                );
                
                error_log("[SOPORTE] Ticket creado: $ticketId");

                // Insertar primer mensaje
                $db->execute(
                    "INSERT INTO chat_mensajes (ticket_id, usuario_id, remitente_tipo, remitente_nombre, mensaje, leido, created_at) 
                     VALUES (?, ?, ?, ?, ?, 0, NOW())",
                    [$ticketId, $usuarioId, $tipoUsuario ?? 'usuario', $nombreCompleto, $mensaje]
                );
                
                error_log("[SOPORTE] Mensaje insertado correctamente");

                sendResponse(true, [
                    'ticket_id' => $ticketId,
                    'asunto' => $asunto,
                    'categoria' => $categoria,
                    'es_anonimo' => isset($esAnonimo) && $esAnonimo
                ], 'Ticket creado exitosamente');
                
            } catch (Exception $e) {
                error_log("[SOPORTE ERROR] crear_ticket: " . $e->getMessage());
                error_log("[SOPORTE ERROR] Stack trace: " . $e->getTraceAsString());
                sendResponse(false, null, 'Error al crear ticket: ' . $e->getMessage(), 500);
            }
            break;

        // ===== OBTENER FAQs =====
        case 'get_faqs':
            $categoria = $_GET['categoria'] ?? null;

            $sql = "SELECT id, categoria, pregunta, respuesta, orden
                    FROM soporte_faq
                    WHERE activo = 1";

            $params = [];
            if ($categoria) {
                $sql .= " AND categoria = ?";
                $params[] = $categoria;
            }

            $sql .= " ORDER BY orden ASC, id ASC";

            $faqs = $db->select($sql, $params);

            sendResponse(true, ['faqs' => $faqs]);
            break;

        // ===== OBTENER TICKETS DEL USUARIO =====
        case 'mis_tickets':
            $auth = verificarAuth();

            $tickets = $db->select(
                "SELECT t.id, t.asunto, t.categoria, t.estado, t.prioridad,
                        t.operador_id, t.created_at, t.updated_at, t.ultima_actividad,
                        o.nombre as operador_nombre,
                        (SELECT COUNT(*) FROM chat_mensajes WHERE ticket_id = t.id AND leido = 0
                         AND remitente_tipo != ?) as mensajes_no_leidos
                 FROM tickets_soporte t
                 LEFT JOIN operadores_soporte o ON t.operador_id = o.id
                 WHERE t.usuario_id = ?
                 ORDER BY t.ultima_actividad DESC",
                [$auth['tipo_usuario'], $auth['usuario_id']]
            );

            sendResponse(true, ['tickets' => $tickets]);
            break;

        // ===== OBTENER HISTORIAL DE TICKET =====
        case 'historial_ticket':
            $auth = verificarAuth();
            $ticketId = $_GET['ticket_id'] ?? null;

            if (!$ticketId) {
                sendResponse(false, null, 'ID de ticket requerido', 400);
            }

            // Verificar que el ticket pertenece al usuario
            $ticket = $db->selectOne(
                "SELECT * FROM tickets_soporte WHERE id = ? AND usuario_id = ?",
                [$ticketId, $auth['usuario_id']]
            );

            if (!$ticket) {
                sendResponse(false, null, 'Ticket no encontrado', 404);
            }

            // Obtener mensajes
            $mensajes = $db->select(
                "SELECT id, usuario_id, remitente_tipo, remitente_nombre,
                        mensaje, leido, created_at
                 FROM chat_mensajes
                 WHERE ticket_id = ?
                 ORDER BY created_at ASC",
                [$ticketId]
            );

            sendResponse(true, [
                'ticket' => $ticket,
                'mensajes' => $mensajes
            ]);
            break;

        // ===== CERRAR TICKET =====
        case 'cerrar_ticket':
            $auth = verificarAuth();
            // $input ya está disponible desde arriba
            $ticketId = $input['ticket_id'] ?? null;

            if (!$ticketId) {
                sendResponse(false, null, 'ID de ticket requerido', 400);
            }

            // Verificar que el ticket pertenece al usuario
            $ticket = $db->selectOne(
                "SELECT * FROM tickets_soporte WHERE id = ? AND usuario_id = ?",
                [$ticketId, $auth['usuario_id']]
            );

            if (!$ticket) {
                sendResponse(false, null, 'Ticket no encontrado', 404);
            }

            // Actualizar estado
            $db->execute(
                "UPDATE tickets_soporte SET estado = 'cerrado', updated_at = NOW() WHERE id = ?",
                [$ticketId]
            );

            sendResponse(true, null, 'Ticket cerrado exitosamente');
            break;

        // ===== CALIFICAR SOPORTE =====
        case 'calificar_soporte':
            $auth = verificarAuth();
            // $input ya está disponible desde arriba
            
            $ticketId = $input['ticket_id'] ?? null;
            $calificacion = $input['calificacion'] ?? null;
            $comentario = trim($input['comentario'] ?? '');

            if (!$ticketId || !$calificacion) {
                sendResponse(false, null, 'Ticket ID y calificación son requeridos', 400);
            }

            if ($calificacion < 1 || $calificacion > 5) {
                sendResponse(false, null, 'Calificación debe ser entre 1 y 5', 400);
            }

            // Verificar que el ticket pertenece al usuario
            $ticket = $db->selectOne(
                "SELECT * FROM tickets_soporte WHERE id = ? AND usuario_id = ?",
                [$ticketId, $auth['usuario_id']]
            );

            if (!$ticket) {
                sendResponse(false, null, 'Ticket no encontrado', 404);
            }

            // Guardar calificación
            $db->execute(
                "INSERT INTO soporte_calificaciones (ticket_id, usuario_id, operador_id, calificacion, comentario, created_at) 
                 VALUES (?, ?, ?, ?, ?, NOW())",
                [$ticketId, $auth['usuario_id'], $ticket['operador_id'], $calificacion, $comentario]
            );

            sendResponse(true, null, 'Gracias por tu calificación');
            break;

        // ===== SUBIR ARCHIVO =====
        case 'subir_archivo':
            $auth = verificarAuth();
            $ticketId = $_POST['ticket_id'] ?? null;

            if (!$ticketId) {
                sendResponse(false, null, 'ID de ticket requerido', 400);
            }

            if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
                sendResponse(false, null, 'Error al subir archivo', 400);
            }

            $archivo = $_FILES['archivo'];
            $maxSize = 10 * 1024 * 1024; // 10MB

            if ($archivo['size'] > $maxSize) {
                sendResponse(false, null, 'Archivo muy grande (máximo 10MB)', 400);
            }

            // Extensiones permitidas
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt', 'zip'];
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExtensions)) {
                sendResponse(false, null, 'Tipo de archivo no permitido', 400);
            }

            // Crear directorio si no existe
            $uploadDir = __DIR__ . '/../uploads/soporte/' . $ticketId . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Generar nombre único
            $fileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $archivo['name']);
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($archivo['tmp_name'], $filePath)) {
                $relPath = '/uploads/soporte/' . $ticketId . '/' . $fileName;

                sendResponse(true, [
                    'file_path' => $relPath,
                    'file_name' => $archivo['name'],
                    'file_size' => $archivo['size']
                ], 'Archivo subido exitosamente');
            } else {
                sendResponse(false, null, 'Error al guardar archivo', 500);
            }
            break;

        // ===== OBTENER CATEGORÍAS =====
        case 'categorias':
            $categorias = [
                ['value' => 'general', 'label' => 'Consulta General'],
                ['value' => 'tecnico', 'label' => 'Problema Técnico'],
                ['value' => 'cuenta', 'label' => 'Mi Cuenta'],
                ['value' => 'citas', 'label' => 'Citas Médicas'],
                ['value' => 'pagos', 'label' => 'Pagos y Facturación'],
                ['value' => 'sugerencia', 'label' => 'Sugerencia'],
                ['value' => 'otro', 'label' => 'Otro']
            ];

            sendResponse(true, ['categorias' => $categorias]);
            break;

        // ===== ESTADÍSTICAS (Para operadores) =====
        case 'estadisticas':
            $auth = verificarAuth();

            // Solo operadores pueden ver estadísticas
            if ($auth['tipo_usuario'] !== 'operador') {
                sendResponse(false, null, 'No autorizado', 403);
            }

            $stats = [
                'tickets_abiertos' => $db->selectOne(
                    "SELECT COUNT(*) as count FROM tickets_soporte WHERE estado = 'abierto'"
                )['count'],
                'tickets_en_proceso' => $db->selectOne(
                    "SELECT COUNT(*) as count FROM tickets_soporte WHERE estado = 'en_proceso'"
                )['count'],
                'tickets_hoy' => $db->selectOne(
                    "SELECT COUNT(*) as count FROM tickets_soporte WHERE DATE(created_at) = CURDATE()"
                )['count'],
                'tiempo_respuesta_promedio' => $db->selectOne(
                    "SELECT AVG(TIMESTAMPDIFF(MINUTE, t.created_at, m.created_at)) as avg_time
                     FROM tickets_soporte t
                     INNER JOIN chat_mensajes m ON t.id = m.ticket_id
                     WHERE m.remitente_tipo = 'operador'
                     AND DATE(t.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
                )['avg_time'] ?? 0,
                'calificacion_promedio' => $db->selectOne(
                    "SELECT AVG(calificacion) as avg_rating FROM soporte_calificaciones
                     WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
                )['avg_rating'] ?? 0
            ];

            sendResponse(true, $stats);
            break;

        default:
            sendResponse(false, null, 'Acción no válida', 400);
    }

} catch (Exception $e) {
    error_log('Error en API de soporte: ' . $e->getMessage());
    sendResponse(false, null, 'Error interno del servidor', 500);
}
