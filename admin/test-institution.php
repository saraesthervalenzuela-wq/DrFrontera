<?php
// Archivo de prueba para diagnosticar el error
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "Iniciando prueba...<br>";

require_once '../config/config.php';
require_once '../config/functions.php';

echo "Archivos cargados correctamente<br>";

// Verificar que sea administrador
// requireAdmin();

$db = getDB();
echo "Conexión a BD exitosa<br>";

$institucionId = 174;

echo "Intentando obtener institución ID: $institucionId<br>";

$institucion = $db->selectOne("SELECT * FROM instituciones WHERE id = ?", [$institucionId]);

if (!$institucion) {
    echo "ERROR: Institución no encontrada<br>";
} else {
    echo "Institución encontrada: " . htmlspecialchars($institucion['nombre']) . "<br>";
}

echo "Intentando obtener profesionales asociados...<br>";

try {
    $profesionalesAsociados = getTodosUsuariosVinculados($institucionId, 100);
    echo "Profesionales encontrados: " . count($profesionalesAsociados) . "<br>";

    if (!empty($profesionalesAsociados)) {
        echo "<pre>";
        print_r($profesionalesAsociados[0]); // Mostrar el primero como ejemplo
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "ERROR en getTodosUsuariosVinculados: " . $e->getMessage() . "<br>";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
}

echo "Prueba completada.";
?>
