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
    $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
    if (!$medicoData) throw new Exception("Acceso denegado.");
    $medicoId = $medicoData['id'];

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        throw new Exception("Token CSRF inválido.");
    }

    $id = (int)($_POST['id'] ?? 0);
    $type = $_POST['type'] ?? '';

    if (!$id || !$type) throw new Exception("Datos incompletos.");

    if ($type == 'consulta') {
        $check = $db->selectOne("SELECT id FROM paciente_consultas WHERE id = ? AND medico_id = ?", [$id, $medicoId]);
        if (!$check) throw new Exception("No tienes permiso o el registro no existe.");
        $db->execute("DELETE FROM paciente_consultas WHERE id = ?", [$id]);
    } elseif ($type == 'estudio') {
        $check = $db->selectOne("SELECT id, archivo_path FROM paciente_estudios WHERE id = ? AND medico_id = ?", [$id, $medicoId]);
        if (!$check) throw new Exception("No tienes permiso o el registro no existe.");
        
        $filePath = '../' . $check['archivo_path'];
        if (file_exists($filePath)) unlink($filePath);
        
        $db->execute("DELETE FROM paciente_estudios WHERE id = ?", [$id]);
    } else {
        throw new Exception("Tipo de registro desconocido.");
    }

    echo json_encode(['success' => true, 'message' => 'Registro eliminado correctamente.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
