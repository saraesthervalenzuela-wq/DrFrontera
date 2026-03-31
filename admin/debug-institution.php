<?php
// Habilitar errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../config/config.php';
require_once '../config/functions.php';

requireAdmin();

$db = getDB();
$institucionId = 174;

echo "<h2>Test de Edición de Institución</h2>";
echo "<hr>";

// 1. Verificar que existe la institución
echo "<h3>1. Verificando institución...</h3>";
$institucion = $db->selectOne("SELECT * FROM instituciones WHERE id = ?", [$institucionId]);
if ($institucion) {
    echo "✅ Institución encontrada: " . htmlspecialchars($institucion['nombre']) . "<br>";
} else {
    echo "❌ Institución NO encontrada<br>";
    exit;
}

// 2. Verificar tabla usuarios_instituciones
echo "<h3>2. Verificando tabla usuarios_instituciones...</h3>";
try {
    $result = $db->select("SHOW TABLES LIKE 'usuarios_instituciones'");
    if (!empty($result)) {
        echo "✅ Tabla usuarios_instituciones existe<br>";

        // Mostrar estructura
        $estructura = $db->select("DESCRIBE usuarios_instituciones");
        echo "<pre>";
        print_r($estructura);
        echo "</pre>";
    } else {
        echo "❌ Tabla usuarios_instituciones NO existe<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// 3. Probar función getProfesionalesPorInstitucion
echo "<h3>3. Probando getProfesionalesPorInstitucion...</h3>";
try {
    $profesionales = getProfesionalesPorInstitucion($institucionId, 100);
    echo "✅ Función ejecutada correctamente<br>";
    echo "Profesionales encontrados: " . count($profesionales) . "<br>";
    if (!empty($profesionales)) {
        echo "<pre>";
        print_r($profesionales[0]);
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

// 4. Probar función getTodosUsuariosVinculados
echo "<h3>4. Probando getTodosUsuariosVinculados...</h3>";
try {
    $todosUsuarios = getTodosUsuariosVinculados($institucionId, 100);
    echo "✅ Función ejecutada correctamente<br>";
    echo "Total usuarios vinculados: " . count($todosUsuarios) . "<br>";
    if (!empty($todosUsuarios)) {
        echo "<pre>";
        print_r($todosUsuarios[0]);
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<h3>✅ Todas las pruebas completadas</h3>";
echo '<a href="manage-institutions.php?action=edit&id=174">Ir a editar institución</a>';
?>
