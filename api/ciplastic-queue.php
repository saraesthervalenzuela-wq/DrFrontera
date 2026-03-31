<?php
/**
 * API para que n8n Cloud procese la cola de webhooks de Ciplastic
 *
 * Endpoints:
 *   action=get_pending    -> Obtiene webhooks pendientes
 *   action=mark_processed -> Marca un webhook como procesado
 *   action=mark_error     -> Marca un webhook como error
 *   action=update_slots   -> Actualiza cache de slots disponibles
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-N8N-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/config.php';

// Verificar token de n8n
$token = $_SERVER['HTTP_X_N8N_TOKEN'] ?? '';
$expectedToken = 'a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77';

if ($token !== $expectedToken) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Token invalido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = getDB();

    switch ($action) {
        case 'get_pending':
            $limit = (int)($input['limit'] ?? 10);
            $webhooks = $db->select(
                "SELECT id, tipo, cita_id, fecha, payload_raw, firma, intentos, created_at
                 FROM ciplastic_webhook_queue
                 WHERE estado = 'pendiente' AND intentos < 5
                 ORDER BY created_at ASC
                 LIMIT ?",
                [$limit]
            );
            echo json_encode([
                'success' => true,
                'data' => $webhooks,
                'total' => count($webhooks),
                'webhook_url' => CIPLASTIC_WEBHOOK_URL,
                'webhook_secret' => CIPLASTIC_WEBHOOK_SECRET
            ]);
            break;

        case 'mark_processed':
            $id = (int)($input['id'] ?? 0);
            $respuesta = $input['respuesta'] ?? '';
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID requerido']);
                break;
            }
            $db->execute(
                "UPDATE ciplastic_webhook_queue SET estado = 'procesado', respuesta = ?, processed_at = NOW() WHERE id = ?",
                [$respuesta, $id]
            );
            echo json_encode(['success' => true, 'message' => "Webhook $id marcado como procesado"]);
            break;

        case 'mark_error':
            $id = (int)($input['id'] ?? 0);
            $respuesta = $input['respuesta'] ?? '';
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID requerido']);
                break;
            }
            $db->execute(
                "UPDATE ciplastic_webhook_queue SET estado = 'error', respuesta = ?, intentos = intentos + 1, processed_at = NOW() WHERE id = ?",
                [$respuesta, $id]
            );
            echo json_encode(['success' => true, 'message' => "Webhook $id marcado como error"]);
            break;

        case 'retry_errors':
            $db->execute(
                "UPDATE ciplastic_webhook_queue SET estado = 'pendiente' WHERE estado = 'error' AND intentos < 5"
            );
            echo json_encode(['success' => true, 'message' => 'Errores reencolados']);
            break;

        case 'update_slots':
            $fecha = $input['fecha'] ?? '';
            $slots_data = $input['slots_data'] ?? null;
            if (!$fecha) {
                echo json_encode(['success' => false, 'message' => 'Fecha requerida']);
                break;
            }
            $db->execute(
                "INSERT INTO ciplastic_slots_cache (fecha, slots_data, updated_at)
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE slots_data = VALUES(slots_data), updated_at = NOW()",
                [$fecha, json_encode($slots_data)]
            );
            echo json_encode(['success' => true, 'message' => "Slots actualizados para $fecha"]);
            break;

        case 'health':
            $pending = $db->selectOne("SELECT COUNT(*) as total FROM ciplastic_webhook_queue WHERE estado = 'pendiente'");
            $processed = $db->selectOne("SELECT COUNT(*) as total FROM ciplastic_webhook_queue WHERE estado = 'procesado'");
            $errors = $db->selectOne("SELECT COUNT(*) as total FROM ciplastic_webhook_queue WHERE estado = 'error'");
            echo json_encode([
                'success' => true,
                'data' => [
                    'pendientes' => (int)$pending['total'],
                    'procesados' => (int)$processed['total'],
                    'errores' => (int)$errors['total']
                ]
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Accion no valida. Usar: get_pending, mark_processed, mark_error, update_slots, health']);
    }

} catch (Exception $e) {
    error_log("[ciplastic-queue] Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()]);
}
