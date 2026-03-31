<?php
require_once 'config/config.php';
require_once 'config/database.php';

$folio = $_GET['folio'] ?? '';

if (empty($folio)) {
    echo "<h1>Error</h1>";
    echo "<p>No se especificó un folio válido o el enlace está dañado.</p>";
    exit;
}

$db = getDB();
// Get the most recent one if duplicates exist
$receta = $db->selectOne("SELECT * FROM medicos_recetas WHERE folio = ? ORDER BY created_at DESC LIMIT 1", [$folio]);

if (!$receta) {
    echo "<h1>Receta no encontrada</h1>";
    echo "<p>No existe ninguna receta vinculada al folio: " . htmlspecialchars($folio) . ". Verifique el documento.</p>";
    exit;
}

// Check if PDF exists on path
$pdf_url = $receta['pdf_path'];
$pdf_file_path = __DIR__ . '/' . $pdf_url;

if (!empty($pdf_url) && file_exists($pdf_file_path)) {
    // Redirigir directamente al archivo PDF para su visualización
    header('Location: ' . $pdf_url);
    exit;
}

echo "<h1>Archivo no disponible</h1>";
echo "<p>El historial confirma que la receta con folio " . htmlspecialchars($folio) . " fue generada el " . date('d/m/Y', strtotime($receta['fecha'])) . " a nombre de " . htmlspecialchars($receta['paciente_nombre']) . ".</p>";
echo "<p>Sin embargo, el documento PDF en sí no está disponible en el servidor, posiblemente se archivó o eliminó de manera segura.</p>";
