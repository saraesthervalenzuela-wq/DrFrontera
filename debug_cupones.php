<?php
/**
 * Archivo de Diagnóstico para Cupones
 * Guarda este archivo como: debug_cupones.php
 * Ejecuta: https://v1.doctorfrontera.vacunamex.com/debug_cupones.php
 */

// Mostrar TODOS los errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h1>🔍 Diagnóstico de Sistema de Cupones</h1>";
echo "<hr>";

// 1. Verificar archivos de configuración
echo "<h2>1. Verificando archivos requeridos...</h2>";
$requiredFiles = [
    __DIR__ . '/config/config.php',
    __DIR__ . '/config/functions.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "✅ <strong>$file</strong> existe<br>";
    } else {
        echo "❌ <strong>$file</strong> NO existe<br>";
    }
}

// 2. Intentar cargar configuración
echo "<hr><h2>2. Intentando cargar configuración...</h2>";
try {
    require_once __DIR__ . '/config/config.php';
    echo "✅ config.php cargado correctamente<br>";
} catch (Exception $e) {
    echo "❌ Error al cargar config.php: " . $e->getMessage() . "<br>";
    die();
}

try {
    require_once __DIR__ . '/config/functions.php';
    echo "✅ functions.php cargado correctamente<br>";
} catch (Exception $e) {
    echo "❌ Error al cargar functions.php: " . $e->getMessage() . "<br>";
    die();
}

// 3. Verificar conexión a BD
echo "<hr><h2>3. Verificando conexión a base de datos...</h2>";
try {
    $db = getDB();
    echo "✅ Conexión a base de datos exitosa<br>";
} catch (Exception $e) {
    echo "❌ Error de conexión: " . $e->getMessage() . "<br>";
    die();
}

// 4. Verificar tablas
echo "<hr><h2>4. Verificando tablas en la base de datos...</h2>";
$tables = ['cupones', 'cupon_instituciones', 'cupon_codigos', 'instituciones', 'usuarios'];

foreach ($tables as $table) {
    try {
        $result = $db->select("SHOW TABLES LIKE '$table'");
        if (!empty($result)) {
            echo "✅ Tabla <strong>$table</strong> existe<br>";
            
            // Mostrar estructura
            $structure = $db->select("DESCRIBE $table");
            echo "<details style='margin-left: 20px;'>";
            echo "<summary>Ver estructura</summary>";
            echo "<table border='1' cellpadding='5' style='margin-top: 10px;'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
            foreach ($structure as $col) {
                echo "<tr>";
                echo "<td>{$col['Field']}</td>";
                echo "<td>{$col['Type']}</td>";
                echo "<td>{$col['Null']}</td>";
                echo "<td>{$col['Key']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "</details>";
        } else {
            echo "❌ Tabla <strong>$table</strong> NO existe<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error al verificar tabla $table: " . $e->getMessage() . "<br>";
    }
}

// 5. Verificar datos de prueba
echo "<hr><h2>5. Verificando datos existentes...</h2>";
try {
    $cuponesCount = $db->selectOne("SELECT COUNT(*) as total FROM cupones")['total'];
    echo "📊 Total cupones: <strong>$cuponesCount</strong><br>";
    
    $institucionesCount = $db->selectOne("SELECT COUNT(*) as total FROM instituciones")['total'];
    echo "📊 Total instituciones: <strong>$institucionesCount</strong><br>";
    
    $codigosCount = $db->selectOne("SELECT COUNT(*) as total FROM cupon_codigos")['total'];
    echo "📊 Total códigos generados: <strong>$codigosCount</strong><br>";
} catch (Exception $e) {
    echo "❌ Error al contar registros: " . $e->getMessage() . "<br>";
}

// 6. Probar consulta de cupones (como en cuponera.php)
echo "<hr><h2>6. Probando consulta principal de cupones...</h2>";
try {
    $cupones = $db->select("
        SELECT c.*, 
               GROUP_CONCAT(DISTINCT i.nombre ORDER BY i.nombre SEPARATOR ', ') as instituciones_nombres,
               COUNT(DISTINCT cc.id) as codigos_totales,
               COUNT(DISTINCT CASE WHEN cc.asignado_a_usuario_id IS NULL AND cc.canjeado = 0 THEN cc.id END) as codigos_disponibles,
               COUNT(DISTINCT CASE WHEN cc.canjeado = 1 THEN cc.id END) as codigos_canjeados
        FROM cupones c
        LEFT JOIN cupon_instituciones ci ON c.id = ci.cupon_id
        LEFT JOIN instituciones i ON ci.institucion_id = i.id
        LEFT JOIN cupon_codigos cc ON c.id = cc.cupon_id
        WHERE c.activo = 1 AND (c.fecha_vencimiento IS NULL OR c.fecha_vencimiento >= CURDATE())
        GROUP BY c.id
        HAVING (c.cantidad_ilimitada = 1 OR codigos_disponibles > 0)
        ORDER BY c.created_at DESC
        LIMIT 10
    ");
    
    echo "✅ Consulta ejecutada correctamente<br>";
    echo "📊 Cupones encontrados: <strong>" . count($cupones) . "</strong><br>";
    
    if (!empty($cupones)) {
        echo "<details style='margin-top: 10px;'>";
        echo "<summary>Ver cupones</summary>";
        echo "<pre style='background: #f5f5f5; padding: 10px; overflow: auto;'>";
        print_r($cupones);
        echo "</pre>";
        echo "</details>";
    }
} catch (Exception $e) {
    echo "❌ Error en consulta de cupones: " . $e->getMessage() . "<br>";
    echo "<pre style='background: #ffeeee; padding: 10px;'>";
    echo $e->getTraceAsString();
    echo "</pre>";
}

// 7. Verificar funciones críticas
echo "<hr><h2>7. Verificando funciones críticas...</h2>";
$functions = ['isLoggedIn', 'getCurrentUser', 'isAdmin', 'sanitize', 'formatDate', 'uploadFile'];

foreach ($functions as $func) {
    if (function_exists($func)) {
        echo "✅ Función <strong>$func()</strong> existe<br>";
    } else {
        echo "❌ Función <strong>$func()</strong> NO existe<br>";
    }
}

// 8. Verificar constantes
echo "<hr><h2>8. Verificando constantes...</h2>";
$constants = ['SITE_NAME', 'SITE_URL', 'UPLOAD_URL', 'UPLOAD_PATH'];

foreach ($constants as $const) {
    if (defined($const)) {
        echo "✅ Constante <strong>$const</strong> = " . constant($const) . "<br>";
    } else {
        echo "❌ Constante <strong>$const</strong> NO definida<br>";
    }
}

// 9. Verificar permisos de carpetas
echo "<hr><h2>9. Verificando permisos de carpetas...</h2>";
$folders = [
    '../uploads/',
    '../uploads/cupones/'
];

foreach ($folders as $folder) {
    if (file_exists($folder)) {
        $perms = substr(sprintf('%o', fileperms($folder)), -4);
        $writable = is_writable($folder) ? '✅' : '❌';
        echo "$writable Carpeta <strong>$folder</strong> - Permisos: $perms<br>";
    } else {
        echo "❌ Carpeta <strong>$folder</strong> NO existe<br>";
        echo "   <em>Intentando crear...</em> ";
        if (mkdir($folder, 0755, true)) {
            echo "✅ Creada exitosamente<br>";
        } else {
            echo "❌ No se pudo crear<br>";
        }
    }
}

// 10. Test de sesiones
echo "<hr><h2>10. Verificando sesiones...</h2>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "✅ Sesiones activas<br>";
    echo "📊 Session ID: " . session_id() . "<br>";
} else {
    echo "⚠️ Sesiones no iniciadas<br>";
}

echo "<hr><h2>✅ Diagnóstico Completo</h2>";
echo "<p><strong>Si todos los checks anteriores están en verde (✅), entonces el problema puede estar en:</strong></p>";
echo "<ol>";
echo "<li>Errores de sintaxis en los archivos PHP</li>";
echo "<li>Problemas con la codificación de caracteres (UTF-8)</li>";
echo "<li>Conflictos con otros módulos de PHP</li>";
echo "<li>Límites de memoria PHP</li>";
echo "</ol>";

echo "<hr>";
echo "<h3>Información del Servidor:</h3>";
echo "<pre style='background: #f5f5f5; padding: 10px;'>";
echo "PHP Version: " . phpversion() . "\n";
echo "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "\n";
echo "Memory Limit: " . ini_get('memory_limit') . "\n";
echo "Max Execution Time: " . ini_get('max_execution_time') . "\n";
echo "Upload Max Filesize: " . ini_get('upload_max_filesize') . "\n";
echo "Post Max Size: " . ini_get('post_max_size') . "\n";
echo "</pre>";
?>