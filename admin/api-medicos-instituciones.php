<?php
/**
 * API Endpoint para gestión de médicos asociados a instituciones
 * Endpoint dedicado para evitar conflictos con el HTML del formulario principal
 */

// Iniciar buffer limpio
ob_start();

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar autenticación
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != ROLE_ADMIN) {
    ob_clean();
    header('Content-Type: application/json', true);
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    ob_end_flush();
    exit;
}

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    header('Content-Type: application/json', true);
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    ob_end_flush();
    exit;
}

$db = getDB();
$action = $_POST['action'] ?? '';
$institucionId = $_POST['id'] ?? null;
$medicoId = $_POST['medico_id'] ?? null;

// Limpiar cualquier output previo
ob_clean();

header('Content-Type: application/json', true);
header('Cache-Control: no-cache, must-revalidate', true);

try {
    if (!$institucionId) {
        throw new Exception('ID de institución no válido');
    }

    if (!$medicoId) {
        throw new Exception('ID de médico no válido');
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
        
    } else {
        throw new Exception('Acción no válida');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

ob_end_flush();
exit;




