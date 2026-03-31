<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

try {
    require_once '../config/config.php';
    require_once '../config/functions.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('No hay sesi��n iniciada');
    }

    if (!isAdmin()) {
        throw new Exception('Sin permisos');
    }

    if (!isset($_FILES['image'])) {
        throw new Exception('No se recibi�� imagen');
    }

    $file = $_FILES['image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error en upload: ' . $file['error']);
    }

    // Validar que sea imagen real
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        throw new Exception('No es una imagen v��lida');
    }

    // Validar tama�0�9o
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Muy grande (m��x 5MB)');
    }

    // Extensi��n
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        throw new Exception('Extensi��n no permitida');
    }

    // USAR LA CONSTANTE UPLOAD_PATH del config
    $uploadDir = UPLOAD_PATH . 'noticias/';
    
    // Crear carpeta si no existe
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('Error al crear directorio');
        }
    }

    // Nombre ��nico
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;

    // Mover archivo
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Error al guardar archivo');
    }

    // USAR LA CONSTANTE UPLOAD_URL del config
    echo json_encode([
        'success' => true,
        'url' => UPLOAD_URL . 'noticias/' . $filename
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}