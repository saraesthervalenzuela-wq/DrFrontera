<?php
/**
 * Prueba final de AJAX para médicos asociados
 */

// Simular petición AJAX
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST['action'] = 'asociar_medico';
$_POST['id'] = '1';
$_POST['medico_id'] = '107';

// Iniciar output buffering
ob_start();

require_once 'config/config.php';
require_once 'config/functions.php';

// Verificar que sea administrador (simulado)
$_SESSION['user_rol'] = 1; // Simular admin

$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$institucionId = $_GET['id'] ?? $_POST['id'] ?? null;

// Verificar si es una petición AJAX para acciones específicas
$isAjaxRequest = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                 strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

echo "isAjaxRequest: " . ($isAjaxRequest ? 'true' : 'false') . "\n";
echo "action: $action\n";
echo "institucionId: $institucionId\n";

// Manejar acciones AJAX antes de cualquier output
if ($isAjaxRequest && in_array($action, ['asociar_medico', 'desasociar_medico'])) {
    // Limpiar cualquier output previo
    if (ob_get_level()) {
        ob_clean();
    }

    header('Content-Type: application/json');
    try {
        $medicoId = $_POST['medico_id'] ?? null;

        if (!$medicoId) {
            echo json_encode(['success' => false, 'message' => 'ID de médico no válido']);
            exit;
        }

        if ($action === 'asociar_medico') {
            // Verificar si ya existe la relación
            $existe = $db->selectOne(
                "SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?",
                [$medicoId, $institucionId]
            );

            if ($existe) {
                // Actualizar relación existente
                $db->execute(
                    "UPDATE medicos_instituciones SET activo = 1 WHERE medico_id = ? AND institucion_id = ?",
                    [$medicoId, $institucionId]
                );
            } else {
                // Crear nueva relación
                $db->execute(
                    "INSERT INTO medicos_instituciones (medico_id, institucion_id, activo) VALUES (?, ?, 1)",
                    [$medicoId, $institucionId]
                );
            }

            echo json_encode(['success' => true, 'message' => 'Médico asociado exitosamente']);
        } elseif ($action === 'desasociar_medico') {
            $db->execute(
                "UPDATE medicos_instituciones SET activo = 0 WHERE medico_id = ? AND institucion_id = ?",
                [$medicoId, $institucionId]
            );

            echo json_encode(['success' => true, 'message' => 'Médico desasociado exitosamente']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

echo "No se procesó como AJAX\n";
?>
