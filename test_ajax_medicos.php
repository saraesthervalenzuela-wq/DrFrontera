<?php
/**
 * Script de prueba para verificar las funcionalidades AJAX de médicos asociados
 */

require_once 'config/config.php';
require_once 'config/functions.php';

$db = getDB();

echo "=== PRUEBA DE FUNCIONALIDADES AJAX MÉDICOS ASOCIADOS ===\n\n";

// Simular petición AJAX para asociar médico
echo "1. Simulando petición AJAX para asociar médico:\n";

// Configurar headers para simular AJAX
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST['action'] = 'asociar_medico';
$_POST['id'] = '1'; // ID de institución de prueba
$_POST['medico_id'] = '107'; // ID de médico de prueba

// Incluir el archivo para procesar
ob_start();
include 'admin/manage-institutions.php';
$response = ob_get_clean();

echo "   Respuesta AJAX: " . substr($response, 0, 200) . "...\n";

try {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        echo "   ✓ Respuesta JSON válida - Success: " . ($data['success'] ? 'true' : 'false') . "\n";
        if (isset($data['message'])) {
            echo "   ✓ Mensaje: " . $data['message'] . "\n";
        }
    } else {
        echo "   ✗ Respuesta no es JSON válido\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error procesando respuesta JSON: " . $e->getMessage() . "\n";
}

echo "\n";

// Limpiar variables para siguiente prueba
unset($_POST);
unset($_SERVER['HTTP_X_REQUESTED_WITH']);

echo "2. Simulando petición AJAX para desasociar médico:\n";

// Configurar headers para simular AJAX
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST['action'] = 'desasociar_medico';
$_POST['id'] = '1'; // ID de institución de prueba
$_POST['medico_id'] = '107'; // ID de médico de prueba

// Incluir el archivo para procesar
ob_start();
include 'admin/manage-institutions.php';
$response = ob_get_clean();

echo "   Respuesta AJAX: " . substr($response, 0, 200) . "...\n";

try {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        echo "   ✓ Respuesta JSON válida - Success: " . ($data['success'] ? 'true' : 'false') . "\n";
        if (isset($data['message'])) {
            echo "   ✓ Mensaje: " . $data['message'] . "\n";
        }
    } else {
        echo "   ✗ Respuesta no es JSON válido\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error procesando respuesta JSON: " . $e->getMessage() . "\n";
}

echo "\n";

// Verificar que los médicos asociados se guarden en el formulario principal
echo "3. Verificando procesamiento de formulario principal:\n";

$_POST['action'] = 'edit';
$_POST['id'] = '1';
$_POST['nombre'] = 'Institución de Prueba';
$_POST['tipo'] = 'Clínica';
$_POST['descripcion'] = 'Descripción de prueba';
$_POST['medicos_asociados'] = json_encode(['107']); // Médico asociado

// Incluir el archivo para procesar
ob_start();
include 'admin/manage-institutions.php';
$content = ob_get_clean();

// Verificar si se procesó correctamente
if (strpos($content, 'Institución actualizada exitosamente') !== false) {
    echo "   ✓ Formulario principal procesó médicos asociados correctamente\n";
} else {
    echo "   ✗ Error en procesamiento del formulario principal\n";
}

echo "\n=== FIN DE PRUEBA ===\n";
?>



