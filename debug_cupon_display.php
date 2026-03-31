<?php
/**
 * Debug específico para cupones que no aparecen
 * Guarda como: debug_cupon_display.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/functions.php';

$db = getDB();

echo "<h1>🔍 Debug: ¿Por qué mi cupón no aparece?</h1>";
echo "<hr>";

// 1. Ver TODOS los cupones en la base de datos
echo "<h2>1. Todos los cupones en la base de datos:</h2>";
try {
    $todosCupones = $db->select("SELECT * FROM cupones ORDER BY id DESC");
    
    if (empty($todosCupones)) {
        echo "❌ <strong>NO HAY CUPONES EN LA BASE DE DATOS</strong><br>";
        echo "Necesitas crear un cupón primero en manage-cupons.php<br>";
    } else {
        echo "✅ Se encontraron " . count($todosCupones) . " cupones<br><br>";
        
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Nombre</th><th>Tipo</th><th>Activo</th><th>Ilimitado</th>";
        echo "<th>Cantidad Total</th><th>Fecha Venc.</th><th>Creado</th>";
        echo "</tr>";
        
        foreach ($todosCupones as $cupon) {
            $activoStyle = $cupon['activo'] ? 'background: #d4edda;' : 'background: #f8d7da;';
            echo "<tr>";
            echo "<td>{$cupon['id']}</td>";
            echo "<td><strong>{$cupon['nombre']}</strong></td>";
            echo "<td>{$cupon['tipo']}</td>";
            echo "<td style='$activoStyle'>" . ($cupon['activo'] ? '✅ SÍ' : '❌ NO') . "</td>";
            echo "<td>" . ($cupon['cantidad_ilimitada'] ? '♾️ SÍ' : '❌ NO') . "</td>";
            echo "<td>{$cupon['cantidad_total']}</td>";
            echo "<td>" . ($cupon['fecha_vencimiento'] ?? 'Sin vencimiento') . "</td>";
            echo "<td>{$cupon['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

// 2. Ver instituciones asociadas
echo "<hr><h2>2. Instituciones asociadas a cada cupón:</h2>";
try {
    $relaciones = $db->select("
        SELECT ci.cupon_id, c.nombre as cupon_nombre, i.id as inst_id, i.nombre as inst_nombre
        FROM cupon_instituciones ci
        JOIN cupones c ON ci.cupon_id = c.id
        JOIN instituciones i ON ci.institucion_id = i.id
        ORDER BY ci.cupon_id
    ");
    
    if (empty($relaciones)) {
        echo "⚠️ <strong>NO HAY INSTITUCIONES ASOCIADAS A NINGÚN CUPÓN</strong><br>";
        echo "Esto es un problema. Debes editar el cupón y asociarlo a al menos una institución.<br>";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>Cupón ID</th><th>Nombre Cupón</th><th>Institución ID</th><th>Nombre Institución</th></tr>";
        
        foreach ($relaciones as $rel) {
            echo "<tr>";
            echo "<td>{$rel['cupon_id']}</td>";
            echo "<td><strong>{$rel['cupon_nombre']}</strong></td>";
            echo "<td>{$rel['inst_id']}</td>";
            echo "<td>{$rel['inst_nombre']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

// 3. Ver códigos generados
echo "<hr><h2>3. Códigos generados para cada cupón:</h2>";
try {
    $codigosPorCupon = $db->select("
        SELECT c.id, c.nombre, c.cantidad_ilimitada,
               COUNT(cc.id) as total_codigos,
               COUNT(CASE WHEN cc.asignado_a_usuario_id IS NULL AND cc.canjeado = 0 THEN 1 END) as disponibles,
               COUNT(CASE WHEN cc.asignado_a_usuario_id IS NOT NULL THEN 1 END) as asignados,
               COUNT(CASE WHEN cc.canjeado = 1 THEN 1 END) as canjeados
        FROM cupones c
        LEFT JOIN cupon_codigos cc ON c.id = cc.cupon_id
        GROUP BY c.id, c.nombre, c.cantidad_ilimitada
        ORDER BY c.id DESC
    ");
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Cupón ID</th><th>Nombre</th><th>Ilimitado</th><th>Total Códigos</th>";
    echo "<th>Disponibles</th><th>Asignados</th><th>Canjeados</th>";
    echo "</tr>";
    
    foreach ($codigosPorCupon as $cupon) {
        $alertStyle = '';
        if (!$cupon['cantidad_ilimitada'] && $cupon['disponibles'] == 0) {
            $alertStyle = 'background: #ffcccc;';
        }
        
        echo "<tr style='$alertStyle'>";
        echo "<td>{$cupon['id']}</td>";
        echo "<td><strong>{$cupon['nombre']}</strong></td>";
        echo "<td>" . ($cupon['cantidad_ilimitada'] ? '♾️ SÍ' : 'NO') . "</td>";
        echo "<td>{$cupon['total_codigos']}</td>";
        echo "<td><strong>{$cupon['disponibles']}</strong></td>";
        echo "<td>{$cupon['asignados']}</td>";
        echo "<td>{$cupon['canjeados']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p><em>Nota: Si un cupón NO ilimitado tiene 0 disponibles, NO aparecerá en la cuponera.</em></p>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

// 4. Probar la consulta EXACTA de la cuponera
echo "<hr><h2>4. Probando la consulta EXACTA de cuponera.php:</h2>";
try {
    $whereConditions = [
        'c.activo = 1',
        '(c.fecha_vencimiento IS NULL OR c.fecha_vencimiento >= CURDATE())'
    ];
    $params = [];
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    echo "<p><strong>Condiciones aplicadas:</strong></p>";
    echo "<ul>";
    echo "<li>✓ El cupón debe estar ACTIVO (activo = 1)</li>";
    echo "<li>✓ NO debe estar vencido (fecha_vencimiento NULL o >= HOY)</li>";
    echo "<li>✓ Debe ser ilimitado O tener códigos disponibles</li>";
    echo "</ul>";
    
    $cupones = $db->select("
        SELECT c.id, c.nombre, c.tipo, c.descripcion, c.imagen, c.cantidad_ilimitada, c.fecha_vencimiento, c.activo,
               GROUP_CONCAT(DISTINCT i.nombre ORDER BY i.nombre SEPARATOR ', ') as instituciones_nombres,
               COUNT(DISTINCT cc.id) as codigos_totales,
               COUNT(DISTINCT CASE WHEN cc.asignado_a_usuario_id IS NULL AND cc.canjeado = 0 THEN cc.id END) as codigos_disponibles,
               COUNT(DISTINCT CASE WHEN cc.canjeado = 1 THEN cc.id END) as codigos_canjeados
        FROM cupones c
        LEFT JOIN cupon_instituciones ci ON c.id = ci.cupon_id
        LEFT JOIN instituciones i ON ci.institucion_id = i.id
        LEFT JOIN cupon_codigos cc ON c.id = cc.cupon_id
        $whereClause
        GROUP BY c.id, c.nombre, c.tipo, c.descripcion, c.imagen, c.cantidad_ilimitada, c.fecha_vencimiento, c.activo
        HAVING (c.cantidad_ilimitada = 1 OR codigos_disponibles > 0)
        ORDER BY c.created_at DESC
    ", $params);
    
    if (empty($cupones)) {
        echo "<div style='background: #ffcccc; padding: 20px; border: 2px solid red; margin: 10px 0;'>";
        echo "<h3>❌ ¡NO SE ENCONTRARON CUPONES PARA MOSTRAR!</h3>";
        echo "<p><strong>Posibles razones:</strong></p>";
        echo "<ol>";
        echo "<li>El cupón está INACTIVO (activo = 0)</li>";
        echo "<li>El cupón está VENCIDO</li>";
        echo "<li>El cupón NO es ilimitado Y NO tiene códigos disponibles</li>";
        echo "<li>El cupón NO tiene instituciones asociadas</li>";
        echo "</ol>";
        echo "</div>";
        
        // Diagnóstico específico
        echo "<h3>🔍 Diagnóstico detallado:</h3>";
        
        // Ver cupones que NO pasan el filtro activo
        $inactivos = $db->select("SELECT id, nombre FROM cupones WHERE activo = 0");
        if (!empty($inactivos)) {
            echo "<p>⚠️ <strong>Cupones INACTIVOS:</strong></p><ul>";
            foreach ($inactivos as $c) {
                echo "<li>ID {$c['id']}: {$c['nombre']} - <strong style='color: red;'>NECESITA SER ACTIVADO</strong></li>";
            }
            echo "</ul>";
        }
        
        // Ver cupones vencidos
        $vencidos = $db->select("SELECT id, nombre, fecha_vencimiento FROM cupones WHERE fecha_vencimiento < CURDATE()");
        if (!empty($vencidos)) {
            echo "<p>⚠️ <strong>Cupones VENCIDOS:</strong></p><ul>";
            foreach ($vencidos as $c) {
                echo "<li>ID {$c['id']}: {$c['nombre']} - Venció: {$c['fecha_vencimiento']}</li>";
            }
            echo "</ul>";
        }
        
        // Ver cupones sin códigos disponibles
        $sinCodigos = $db->select("
            SELECT c.id, c.nombre, c.cantidad_ilimitada,
                   COUNT(CASE WHEN cc.asignado_a_usuario_id IS NULL AND cc.canjeado = 0 THEN 1 END) as disponibles
            FROM cupones c
            LEFT JOIN cupon_codigos cc ON c.id = cc.cupon_id
            WHERE c.activo = 1 AND c.cantidad_ilimitada = 0
            GROUP BY c.id
            HAVING disponibles = 0
        ");
        if (!empty($sinCodigos)) {
            echo "<p>⚠️ <strong>Cupones sin códigos disponibles:</strong></p><ul>";
            foreach ($sinCodigos as $c) {
                echo "<li>ID {$c['id']}: {$c['nombre']} - <strong style='color: red;'>SIN CÓDIGOS DISPONIBLES</strong></li>";
            }
            echo "</ul>";
        }
        
    } else {
        echo "<div style='background: #d4edda; padding: 20px; border: 2px solid green; margin: 10px 0;'>";
        echo "<h3>✅ ¡SE ENCONTRARON " . count($cupones) . " CUPONES!</h3>";
        echo "<p>Estos cupones SÍ deberían aparecer en la cuponera:</p>";
        echo "</div>";
        
        foreach ($cupones as $cupon) {
            echo "<div style='background: #f8f9fa; padding: 15px; margin: 10px 0; border-left: 4px solid #28a745;'>";
            echo "<h4>📌 {$cupon['nombre']}</h4>";
            echo "<ul>";
            echo "<li><strong>ID:</strong> {$cupon['id']}</li>";
            echo "<li><strong>Tipo:</strong> {$cupon['tipo']}</li>";
            echo "<li><strong>Instituciones:</strong> " . ($cupon['instituciones_nombres'] ?? '❌ NINGUNA') . "</li>";
            echo "<li><strong>Ilimitado:</strong> " . ($cupon['cantidad_ilimitada'] ? '♾️ SÍ' : 'NO') . "</li>";
            echo "<li><strong>Códigos Disponibles:</strong> {$cupon['codigos_disponibles']}</li>";
            echo "<li><strong>Vencimiento:</strong> " . ($cupon['fecha_vencimiento'] ?? 'Sin vencimiento') . "</li>";
            echo "</ul>";
            echo "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div style='background: #ffcccc; padding: 20px;'>";
    echo "❌ <strong>Error en la consulta:</strong><br>";
    echo $e->getMessage();
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}

// 5. Soluciones sugeridas
echo "<hr><h2>💡 Soluciones según el problema:</h2>";
echo "<div style='background: #fff3cd; padding: 20px; border-left: 4px solid #ffc107;'>";
echo "<h3>Si tu cupón NO aparece, revisa:</h3>";
echo "<ol>";
echo "<li><strong>¿Está ACTIVO?</strong><br>Ve a manage-cupons.php y asegúrate que el botón diga 'Desactivar' (verde)</li>";
echo "<li><strong>¿Tiene instituciones?</strong><br>Edita el cupón y selecciona al menos una institución</li>";
echo "<li><strong>¿Tiene códigos disponibles?</strong><br>Si NO es ilimitado, debe tener al menos 1 código sin asignar</li>";
echo "<li><strong>¿Está vencido?</strong><br>Revisa la fecha de vencimiento o déjala en blanco</li>";
echo "</ol>";

echo "<h3>Para activar un cupón:</h3>";
echo "<pre style='background: #f5f5f5; padding: 10px;'>";
echo "UPDATE cupones SET activo = 1 WHERE id = TU_CUPON_ID;";
echo "</pre>";

echo "<h3>Para agregar una institución a un cupón:</h3>";
echo "<pre style='background: #f5f5f5; padding: 10px;'>";
echo "INSERT INTO cupon_instituciones (cupon_id, institucion_id) VALUES (TU_CUPON_ID, TU_INSTITUCION_ID);";
echo "</pre>";

echo "</div>";

echo "<hr>";
echo "<p style='text-align: center; color: #666;'><em>Actualiza la página después de hacer cambios en manage-cupons.php</em></p>";
?>