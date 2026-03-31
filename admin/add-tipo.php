<?php
require_once '../config/config.php';
require_once '../config/functions.php';
requireAdmin();

header('Content-Type: application/json');

$db = getDB();
$nuevoTipo = trim($_POST['nuevo_tipo'] ?? '');

if (empty($nuevoTipo)) {
    echo json_encode(['success' => false, 'message' => 'Tipo vacío']);
    exit;
}

// Obtener tipos actuales
$result = $db->select("SHOW COLUMNS FROM instituciones LIKE 'tipo'");
preg_match('/enum\((.*)\)/i', $result[0]['Type'], $matches);
$tipos = str_getcsv($matches[1], ',', "'");

if (in_array($nuevoTipo, $tipos)) {
    echo json_encode(['success' => false, 'message' => 'Ya existe']);
    exit;
}

$tipos[] = $nuevoTipo;
$enumList = "'" . implode("','", array_map([$db, 'escape'], $tipos)) . "'";

try {
    $db->execute("ALTER TABLE instituciones MODIFY COLUMN tipo ENUM($enumList) NOT NULL");
    echo json_encode(['success' => true, 'tipo' => $nuevoTipo]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}