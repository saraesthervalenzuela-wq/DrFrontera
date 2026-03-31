<?php
/**
 * Script de prueba para verificar funcionalidades opcionales en instituciones
 */

require_once 'config/config.php';
require_once 'config/functions.php';

$db = getDB();

echo "=== PRUEBA DE FUNCIONALIDADES OPCIONALES ===\n\n";

// Verificar tablas principales
$tablasRequeridas = ['instituciones', 'usuarios', 'medicos'];
echo "1. Verificando tablas requeridas:\n";
foreach ($tablasRequeridas as $tabla) {
    $existe = $db->tableExists($tabla);
    echo "   - Tabla '$tabla': " . ($existe ? "✓ EXISTE" : "✗ NO EXISTE") . "\n";
}
echo "\n";

// Verificar tablas opcionales
$tablasOpcionales = ['medicos_instituciones', 'medicos_perfiles', 'especialidades'];
echo "2. Verificando tablas opcionales:\n";
foreach ($tablasOpcionales as $tabla) {
    $existe = $db->tableExists($tabla);
    echo "   - Tabla '$tabla': " . ($existe ? "✓ EXISTE" : "✗ NO EXISTE (opcional)") . "\n";
}
echo "\n";

// Verificar columnas opcionales en instituciones
$columnasOpcionales = [
    'galeria_fotos', 'horarios', 'whatsapp', 'facebook', 'instagram', 'twitter',
    'rango_precios', 'visitas_perfil'
];
echo "3. Verificando columnas opcionales en tabla 'instituciones':\n";
foreach ($columnasOpcionales as $columna) {
    try {
        $existe = $db->columnExists('instituciones', $columna);
        echo "   - Columna '$columna': " . ($existe ? "✓ EXISTE" : "✗ NO EXISTE (opcional)") . "\n";
    } catch (Exception $e) {
        echo "   - Columna '$columna': ✗ ERROR: " . $e->getMessage() . "\n";
    }
}
echo "\n";

// Probar consulta de institución básica
echo "4. Probando consulta básica de institución:\n";
try {
    $institucion = $db->selectOne("SELECT id, nombre, tipo FROM instituciones WHERE activo = 1 LIMIT 1");
    if ($institucion) {
        echo "   ✓ Consulta básica funciona - Institución: {$institucion['nombre']}\n";
    } else {
        echo "   ⚠ No hay instituciones activas en la base de datos\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error en consulta básica: " . $e->getMessage() . "\n";
}
echo "\n";

// Probar consulta de médicos asociados (opcional)
echo "5. Probando consulta de médicos asociados (opcional):\n";
try {
    if ($db->tableExists('medicos_instituciones') && $institucion) {
        $medicos = $db->select(
            "SELECT COUNT(*) as total FROM medicos_instituciones WHERE institucion_id = ?",
            [$institucion['id']]
        );
        echo "   ✓ Consulta de médicos funciona - Total asociados: {$medicos[0]['total']}\n";
    } else {
        echo "   ⚠ Tabla 'medicos_instituciones' no existe - funcionalidad opcional deshabilitada\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error en consulta de médicos: " . $e->getMessage() . "\n";
}

echo "\n=== FIN DE PRUEBA ===\n";
?>




