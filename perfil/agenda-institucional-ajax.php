<?php
/**
 * Agenda Institucional - AJAX Handler
 * Procesa las acciones sobre citas vía AJAX
 */

// Iniciar output buffering para capturar cualquier salida no deseada
ob_start();

// Manejo de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Función para enviar respuesta JSON limpia
function sendJsonResponse($data) {
    // Limpiar cualquier output previo
    if (ob_get_length()) ob_clean();

    // Asegurarse de que solo se devuelva JSON
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

try {
    // Iniciar sesión
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    error_log("AJAX: Iniciando");

    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/functions.php';

    // Cargar CitaEmailHelper
    if (file_exists(__DIR__ . '/../config/CitaEmailHelper.php')) {
        require_once __DIR__ . '/../config/CitaEmailHelper.php';
    }

    // Verificar autenticación
    if (!isLoggedIn()) {
        sendJsonResponse(['success' => false, 'message' => 'No autenticado']);
    }

    $currentUser = getCurrentUser();
    $db = getDB();

    error_log("AJAX: Usuario autenticado: " . $currentUser['id']);
} catch (Exception $e) {
    error_log("AJAX ERROR inicial: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error al inicializar: ' . $e->getMessage()]);
}

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(['success' => false, 'message' => 'Método no permitido']);
}

// Log
error_log("AJAX POST recibido: " . print_r($_POST, true));

$citaId = (int)($_POST['cita_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$citaId || !$action) {
    sendJsonResponse(['success' => false, 'message' => 'Datos incompletos']);
}

// Verificar que sea principal de alguna institución
$userId = $currentUser['id'];
$medicoDataInst = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
$medicoIdInst = $medicoDataInst ? $medicoDataInst['id'] : 0;
$esPrincipalInst = false;

if ($medicoIdInst > 0) {
    $checkMedicoInst = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND profesional_principal = 1 LIMIT 1", [$medicoIdInst]);
    if ($checkMedicoInst) $esPrincipalInst = true;
}
if (!$esPrincipalInst) {
    $checkUsuarioInst = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND profesional_principal = 1 LIMIT 1", [$userId]);
    if ($checkUsuarioInst) $esPrincipalInst = true;
}

if (!$esPrincipalInst) {
    sendJsonResponse(['success' => false, 'message' => 'No tienes permisos']);
}

// Obtener instituciones donde es principal
$institucionesPrincipalesPost = array();
if ($medicoIdInst > 0) {
    $instMedico = $db->select(
        "SELECT DISTINCT i.id FROM instituciones i
         JOIN medicos_instituciones mi ON i.id = mi.institucion_id
         WHERE mi.medico_id = ? AND mi.profesional_principal = 1",
        [$medicoIdInst]
    );
    if ($instMedico) {
        foreach ($instMedico as $inst) {
            $institucionesPrincipalesPost[] = $inst['id'];
        }
    }
}
$instUsuario = $db->select(
    "SELECT DISTINCT i.id FROM instituciones i
     JOIN usuarios_instituciones ui ON i.id = ui.institucion_id
     WHERE ui.usuario_id = ? AND ui.profesional_principal = 1",
    [$userId]
);
if ($instUsuario) {
    foreach ($instUsuario as $inst) {
        $institucionesPrincipalesPost[] = $inst['id'];
    }
}

$institucionesIdsPost = array_unique($institucionesPrincipalesPost);

// Verificar que la cita existe y pertenece a la institución
$citaData = $db->selectOne("SELECT institucion_id FROM citas WHERE id = ?", [$citaId]);

if (!$citaData) {
    sendJsonResponse(['success' => false, 'message' => 'Cita no encontrada']);
}

// Verificar que la cita pertenece a una institución que administro
if (!in_array($citaData['institucion_id'], $institucionesIdsPost)) {
    sendJsonResponse(['success' => false, 'message' => 'No tienes permisos para modificar esta cita']);
}

error_log("Cita encontrada, institucion_id: " . $citaData['institucion_id']);

try {
    $mensaje = '';

    switch ($action) {
        case 'aceptar':
            error_log("Ejecutando UPDATE para cita #" . $citaId);
            $db->execute("UPDATE citas SET estado = 'confirmada', updated_at = NOW() WHERE id = ?", [$citaId]);

            // Verificar
            $verificar = $db->selectOne("SELECT estado FROM citas WHERE id = ?", [$citaId]);
            error_log("Estado después de UPDATE: " . ($verificar ? $verificar['estado'] : 'NO ENCONTRADA'));

            try {
                CitaEmailHelper::enviarEmailCitaConfirmada($citaId);
            } catch (Exception $e) {
                error_log("Error email: " . $e->getMessage());
            }

            CiplasticWebhook::citaConfirmada($citaId);
            $mensaje = 'Cita aceptada correctamente';
            break;

        case 'rechazar':
            $motivo = sanitize($_POST['motivo_rechazo'] ?? 'No especificado');
            $db->execute("UPDATE citas SET estado = 'rechazada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ?", [$motivo, $citaId]);

            try {
                CitaEmailHelper::enviarEmailCitaRechazada($citaId);
            } catch (Exception $e) {
                error_log("Error email: " . $e->getMessage());
            }

            CiplasticWebhook::citaCancelada($citaId);
            $mensaje = 'Cita rechazada correctamente';
            break;

        case 'completar':
            $notas = sanitize($_POST['notas_consulta'] ?? '');
            $db->execute("UPDATE citas SET estado = 'completada', notas_consulta = ?, updated_at = NOW() WHERE id = ?", [$notas, $citaId]);

            try {
                CitaEmailHelper::enviarEmailCitaCompletada($citaId);
            } catch (Exception $e) {
                error_log("Error email: " . $e->getMessage());
            }

            CiplasticWebhook::citaCompletada($citaId);
            $mensaje = 'Cita marcada como completada';
            break;

        case 'cancelar':
            $motivo = sanitize($_POST['motivo_cancelacion'] ?? 'Cancelada por el médico');
            $db->execute("UPDATE citas SET estado = 'cancelada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ?", [$motivo, $citaId]);

            try {
                CitaEmailHelper::enviarEmailCitaCancelada($citaId);
            } catch (Exception $e) {
                error_log("Error email: " . $e->getMessage());
            }

            CiplasticWebhook::citaCancelada($citaId);
            $mensaje = 'Cita cancelada correctamente';
            break;

        default:
            sendJsonResponse(['success' => false, 'message' => 'Acción no válida']);
    }

    sendJsonResponse([
        'success' => true,
        'message' => $mensaje,
        'institucion_id' => $citaData['institucion_id']
    ]);

} catch (Exception $e) {
    error_log("ERROR: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
