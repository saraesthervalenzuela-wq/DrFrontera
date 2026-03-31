<?php
header('Content-Type: application/json');
require_once '../config/config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Sesión expirada.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

try {
    $db = getDB();
    $currentUser = getCurrentUser();
    
    $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
    if (!$medicoData) {
        throw new Exception("Perfil médico no completado.");
    }
    $medicoId = $medicoData['id'];

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        throw new Exception("Error de seguridad: Token CSRF inválido.");
    }

    $pacienteId = (int)($_POST['paciente_id'] ?? 0);
    if (!$pacienteId) {
        throw new Exception("ID de paciente no proporcionado.");
    }

    $nombreEstudio = sanitize($_POST['nombre_estudio'] ?? '');
    $fecha = sanitize($_POST['fecha'] ?? date('Y-m-d'));
    $notas = sanitize($_POST['notas'] ?? '');

    if (empty($nombreEstudio)) {
        throw new Exception("El nombre del estudio es obligatorio.");
    }

    if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] != UPLOAD_ERR_OK) {
        throw new Exception("El archivo es obligatorio o hubo un error al subirlo.");
    }

    // Configurar directorio
    $uploadDir = '../uploads/estudios_pacientes/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileExt = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    
    if (!in_array($fileExt, $allowedExt)) {
        throw new Exception("Formato de archivo no permitido. Solo PDF, Imágenes (JPG, PNG) y Word.");
    }

    $fileName = 'ESTUDP-' . $pacienteId . '-' . time() . '.' . $fileExt;
    $relPath = 'uploads/estudios_pacientes/' . $fileName;
    $fullPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['archivo']['tmp_name'], $fullPath)) {
        $sql = "INSERT INTO paciente_estudios 
            (paciente_id, medico_id, nombre_estudio, archivo_path, fecha, notas) 
            VALUES (?, ?, ?, ?, ?, ?)";
        
        $db->execute($sql, [
            $pacienteId, $medicoId, $nombreEstudio, $relPath, $fecha, $notas
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Estudio guardado correctamente.',
            'path' => $relPath
        ]);
    } else {
        throw new Exception("No se pudo guardar el archivo en el servidor.");
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
