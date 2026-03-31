<?php
/**
 * Diagnóstico detallado del error de actualización
 * Guardar como: debug-detailed.php en la carpeta admin/
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();

echo "<h1>Diagnóstico Detallado - Error de Actualización</h1>";

// Activar reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test de actualización real
if (isset($_POST['test_update'])) {
    echo "<h2>🧪 PRUEBA DE ACTUALIZACIÓN EN VIVO:</h2>";
    
    try {
        $medicoId = (int)$_POST['medico_id'];
        
        echo "<p><strong>Intentando actualizar médico ID: $medicoId</strong></p>";
        
        // Datos de prueba
        $especialidad_id = 1;
        $cedula_profesional = 'TEST123456';
        $universidad = 'Universidad de Prueba';
        $ano_graduacion = 2020;
        $biografia = 'Biografía de prueba';
        $consultorio = 'Consultorio de prueba';
        $telefono_consultorio = '555-1234';
        $precio_consulta = 100.50;
        $horario = 'Lun-Vie 9-17';
        $anos_experiencia = 5;
        $verificado = 1;
        $mostrar_en_inicio = 0;
        
        // Query exacta que usa el sistema
        $updateQuery = "UPDATE medicos SET 
                       especialidad_id = ?, cedula_profesional = ?, universidad = ?, 
                       ano_graduacion = ?, biografia = ?, consultorio = ?, 
                       telefono_consultorio = ?, precio_consulta = ?, horario = ?, 
                       anos_experiencia = ?, verificado = ?, mostrar_en_inicio = ?, 
                       updated_at = NOW()
                       WHERE id = ?";
        
        $params = [
            $especialidad_id, $cedula_profesional, $universidad,
            $ano_graduacion, $biografia, $consultorio,
            $telefono_consultorio, $precio_consulta, $horario,
            $anos_experiencia, $verificado, $mostrar_en_inicio,
            $medicoId
        ];
        
        echo "<p><strong>Parámetros enviados:</strong></p>";
        echo "<pre style='background: #f0f0f0; padding: 10px; border-radius: 5px;'>";
        foreach ($params as $i => $param) {
            echo "Param $i: " . var_export($param, true) . " (" . gettype($param) . ")\n";
        }
        echo "</pre>";
        
        // Intentar la actualización
        echo "<p>Ejecutando query...</p>";
        $result = $db->execute($updateQuery, $params);
        
        if ($result) {
            echo "<p style='color: green; font-weight: bold;'>✅ ¡ACTUALIZACIÓN EXITOSA!</p>";
            
            // Verificar los cambios
            $updated = $db->selectOne("SELECT * FROM medicos WHERE id = ?", [$medicoId]);
            echo "<p><strong>Datos actualizados:</strong></p>";
            echo "<pre style='background: #e8f5e8; padding: 10px; border-radius: 5px;'>";
            print_r($updated);
            echo "</pre>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ ERROR: La actualización falló pero no se lanzó excepción</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red; font-weight: bold;'>❌ ERROR CAPTURADO:</p>";
        echo "<pre style='background: #ffe6e6; padding: 10px; border-radius: 5px; color: red;'>";
        echo "Mensaje: " . $e->getMessage() . "\n";
        echo "Archivo: " . $e->getFile() . "\n";
        echo "Línea: " . $e->getLine() . "\n";
        echo "Trace:\n" . $e->getTraceAsString();
        echo "</pre>";
    }
    
    echo "<hr>";
}

try {
    // 1. Mostrar médicos disponibles para prueba
    echo "<h2>👨‍⚕️ Médicos disponibles para prueba:</h2>";
    $medicos = $db->select("SELECT id, usuario_id, cedula_profesional, universidad FROM medicos LIMIT 5");
    
    if (empty($medicos)) {
        echo "<p style='color: orange;'>❌ No hay médicos en la base de datos para probar</p>";
        
        // Crear médico de prueba
        echo "<h3>Creando médico de prueba...</h3>";
        try {
            $insertQuery = "INSERT INTO medicos (usuario_id, especialidad_id, cedula_profesional, universidad, ano_graduacion, anos_experiencia, verificado, mostrar_en_inicio, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $insertParams = [3, 1, 'PRUEBA123', 'Universidad Prueba', 2020, 3, 0, 0]; // usuario_id = 3 (Alan Carrillo)
            
            $result = $db->execute($insertQuery, $insertParams);
            if ($result) {
                echo "<p style='color: green;'>✅ Médico de prueba creado exitosamente</p>";
                $medicos = $db->select("SELECT id, usuario_id, cedula_profesional, universidad FROM medicos LIMIT 5");
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Error creando médico de prueba: " . $e->getMessage() . "</p>";
        }
    }
    
    if (!empty($medicos)) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Usuario ID</th><th>Cédula</th><th>Universidad</th><th>Acción</th></tr>";
        foreach ($medicos as $medico) {
            echo "<tr>";
            echo "<td>" . $medico['id'] . "</td>";
            echo "<td>" . $medico['usuario_id'] . "</td>";
            echo "<td>" . htmlspecialchars($medico['cedula_profesional'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($medico['universidad'] ?? 'NULL') . "</td>";
            echo "<td>";
            echo "<form method='POST' style='display: inline;'>";
            echo "<input type='hidden' name='medico_id' value='" . $medico['id'] . "'>";
            echo "<input type='submit' name='test_update' value='Probar Actualización' style='background: #007cba; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;'>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 2. Verificar campos de la tabla nuevamente
    echo "<h2>🗂️ Estructura actual de la tabla 'medicos':</h2>";
    $columns = $db->select("DESCRIBE medicos");
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        $color = '';
        if (in_array($col['Field'], ['especialidad_id', 'cedula_profesional', 'universidad', 'ano_graduacion', 'anos_experiencia', 'verificado', 'mostrar_en_inicio', 'updated_at'])) {
            $color = 'background-color: #e8f5e8;'; // Verde claro para campos críticos
        }
        echo "<tr style='$color'>";
        echo "<td><strong>" . $col['Field'] . "</strong></td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 3. Verificar especialidades
    echo "<h2>🩺 Especialidades disponibles:</h2>";
    $especialidades = $db->select("SELECT id, nombre, activo FROM especialidades LIMIT 10");
    
    if (empty($especialidades)) {
        echo "<p style='color: red;'>❌ No hay especialidades en la base de datos</p>";
        echo "<p><strong>Solución:</strong> Crear una especialidad:</p>";
        echo "<pre style='background: #f0f0f0; padding: 10px;'>INSERT INTO especialidades (nombre, descripcion, activo) VALUES ('Medicina General', 'Médico general', 1);</pre>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Activo</th></tr>";
        foreach ($especialidades as $esp) {
            $color = $esp['activo'] ? '' : 'background-color: #ffe6e6;';
            echo "<tr style='$color'>";
            echo "<td>" . $esp['id'] . "</td>";
            echo "<td>" . htmlspecialchars($esp['nombre']) . "</td>";
            echo "<td>" . ($esp['activo'] ? '✅' : '❌') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 4. Verificar la función execute de la base de datos
    echo "<h2>🔧 Verificar función de base de datos:</h2>";
    try {
        $testQuery = "SELECT 1 as test";
        $testResult = $db->select($testQuery);
        echo "<p style='color: green;'>✅ Función SELECT funciona correctamente</p>";
        
        $testUpdate = "UPDATE medicos SET updated_at = NOW() WHERE id = 999999"; // ID que no existe
        $updateResult = $db->execute($testUpdate, []);
        echo "<p style='color: green;'>✅ Función EXECUTE funciona correctamente</p>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error en funciones de BD: " . $e->getMessage() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ ERROR GENERAL:</h2>";
    echo "<pre style='background: #ffe6e6; padding: 10px; color: red;'>";
    echo $e->getMessage();
    echo "</pre>";
}

?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
table { width: 100%; margin: 10px 0; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background-color: #f2f2f2; font-weight: bold; }
pre { overflow-x: auto; white-space: pre-wrap; }
h2 { color: #333; border-bottom: 2px solid #007cba; padding-bottom: 5px; }
</style>