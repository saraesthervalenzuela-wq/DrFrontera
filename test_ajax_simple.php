<?php
/**
 * Script simple para probar AJAX
 */

// Simular petición AJAX
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST['action'] = 'asociar_medico';
$_POST['id'] = '1';
$_POST['medico_id'] = '107';

// Incluir configuraciones
require_once 'config/config.php';
require_once 'config/functions.php';

$db = getDB();

// Procesar como si fuera el archivo manage-institutions.php
$action = $_POST['action'] ?? 'list';
$institucionId = $_GET['id'] ?? $_POST['id'] ?? null;

echo "Action: $action\n";
echo "InstitucionId: $institucionId\n";

if ($action === 'asociar_medico' && $institucionId) {
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $medicoId = $_POST['medico_id'] ?? null;

    echo "isAjax: " . ($isAjax ? 'true' : 'false') . "\n";
    echo "medicoId: $medicoId\n";

    if ($medicoId) {
        try {
            $existe = $db->selectOne(
                "SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?",
                [$medicoId, $institucionId]
            );

            echo "Relación existente: " . ($existe ? 'SÍ' : 'NO') . "\n";

            if ($existe) {
                $db->execute(
                    "UPDATE medicos_instituciones SET activo = 1 WHERE medico_id = ? AND institucion_id = ?",
                    [$medicoId, $institucionId]
                );
            } else {
                $db->execute(
                    "INSERT INTO medicos_instituciones (medico_id, institucion_id, activo) VALUES (?, ?, 1)",
                    [$medicoId, $institucionId]
                );
            }

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Médico asociado exitosamente'
                ]);
                exit;
            }
        } catch (Exception $e) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ]);
                exit;
            }
        }
    }
}
?>



