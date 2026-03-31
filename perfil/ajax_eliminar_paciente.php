<?php
header('Content-Type: application/json');
require_once '../config/config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

try {
    $db = getDB();
    $currentUser = getCurrentUser();
    
    // Obtener medico_id real
    $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
    if (!$medicoData) throw new Exception("Acceso denegado.");
    $medicoId = $medicoData['id'];

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        throw new Exception("Token CSRF inválido.");
    }

    $pacienteId = (int)($_POST['id'] ?? 0);
    $confirmacion = $_POST['confirmacion'] ?? '';

    if (!$pacienteId) throw new Exception("ID de paciente no proporcionado.");
    if ($confirmacion !== 'CONFIRMAR') throw new Exception("Confirmación inválida.");

    // Verificar que el paciente pertenezca a este médico
    $paciente = $db->selectOne("SELECT id FROM pacientes WHERE id = ? AND medico_id = ?", [$pacienteId, $medicoId]);
    if (!$paciente) throw new Exception("El paciente no existe o no tienes permiso para eliminarlo.");

    // Eliminar paciente (esto debería eliminar historial_clinico, consultas y estudios por CASCADE en la DB si están bien configuradas, o hacerlo manual)
    // Según mis CREATES anteriores configuré ON DELETE CASCADE
    
    $db->execute("DELETE FROM pacientes WHERE id = ?", [$pacienteId]);

    echo json_encode(['success' => true, 'message' => 'Paciente eliminado correctamente.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
