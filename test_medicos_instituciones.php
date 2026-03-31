<?php
/**
 * Script de prueba para verificar la funcionalidad de médicos asociados a instituciones
 */

require_once 'config/config.php';
require_once 'config/functions.php';

$db = getDB();

echo "=== PRUEBA DE MÉDICOS ASOCIADOS A INSTITUCIONES ===\n\n";

// Verificar tablas relacionadas
$tablasNecesarias = ['medicos_instituciones', 'medicos', 'usuarios', 'instituciones'];
echo "1. Verificando tablas necesarias:\n";
foreach ($tablasNecesarias as $tabla) {
    $existe = $db->tableExists($tabla);
    echo "   - Tabla '$tabla': " . ($existe ? "✓ EXISTE" : "✗ NO EXISTE") . "\n";
}
echo "\n";

// Obtener una institución de prueba
echo "2. Obteniendo institución de prueba:\n";
try {
    $institucion = $db->selectOne("SELECT id, nombre FROM instituciones WHERE activo = 1 LIMIT 1");
    if ($institucion) {
        echo "   ✓ Institución encontrada: {$institucion['nombre']} (ID: {$institucion['id']})\n";
        $institucionId = $institucion['id'];
    } else {
        echo "   ✗ No hay instituciones activas\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "   ✗ Error obteniendo institución: " . $e->getMessage() . "\n";
    exit(1);
}
echo "\n";

// Obtener médicos disponibles para asociar
echo "3. Obteniendo médicos disponibles:\n";
try {
    $todosMedicos = $db->select(
        "SELECT m.id, u.nombre, u.apellido, u.email,
                e.nombre as especialidad_nombre
         FROM medicos m
         INNER JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN especialidades e ON m.especialidad_id = e.id
         WHERE m.perfil_activo = 1
         ORDER BY u.nombre, u.apellido
         LIMIT 5"
    );

    if (!empty($todosMedicos)) {
        echo "   ✓ Médicos encontrados: " . count($todosMedicos) . "\n";
        foreach ($todosMedicos as $med) {
            echo "     - Dr. {$med['nombre']} {$med['apellido']} (ID: {$med['id']})\n";
        }
        $medicoPrueba = $todosMedicos[0];
    } else {
        echo "   ✗ No hay médicos disponibles\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "   ✗ Error obteniendo médicos: " . $e->getMessage() . "\n";
    exit(1);
}
echo "\n";

// Obtener médicos ya asociados
echo "4. Verificando médicos asociados actuales:\n";
try {
    $medicosAsociados = $db->select(
        "SELECT mi.id, mi.medico_id, mi.cargo, mi.activo,
                m.id as medico_id_real,
                u.nombre, u.apellido, u.email,
                e.nombre as especialidad_nombre
         FROM medicos_instituciones mi
         INNER JOIN medicos m ON mi.medico_id = m.id
         INNER JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN especialidades e ON m.especialidad_id = e.id
         WHERE mi.institucion_id = ? AND mi.activo = 1
         ORDER BY u.nombre, u.apellido",
        [$institucionId]
    );

    echo "   ✓ Médicos asociados encontrados: " . count($medicosAsociados) . "\n";
    if (!empty($medicosAsociados)) {
        foreach ($medicosAsociados as $med) {
            echo "     - Dr. {$med['nombre']} {$med['apellido']} (ID: {$med['medico_id']})\n";
        }
    }
} catch (Exception $e) {
    echo "   ✗ Error obteniendo médicos asociados: " . $e->getMessage() . "\n";
    exit(1);
}
echo "\n";

// Simular asociación de médico
echo "5. Simulando asociación de médico:\n";
try {
    // Verificar si ya existe la relación
    $existe = $db->selectOne(
        "SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?",
        [$medicoPrueba['id'], $institucionId]
    );

    if ($existe) {
        echo "   ✓ Relación ya existe, actualizando...\n";
        $resultado = $db->execute(
            "UPDATE medicos_instituciones SET activo = 1 WHERE medico_id = ? AND institucion_id = ?",
            [$medicoPrueba['id'], $institucionId]
        );
    } else {
        echo "   ✓ Creando nueva relación...\n";
        $resultado = $db->execute(
            "INSERT INTO medicos_instituciones (medico_id, institucion_id, activo) VALUES (?, ?, 1)",
            [$medicoPrueba['id'], $institucionId]
        );
    }

    if ($resultado) {
        echo "   ✓ Asociación exitosa para Dr. {$medicoPrueba['nombre']} {$medicoPrueba['apellido']}\n";
    } else {
        echo "   ✗ Error en la asociación\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error en simulación de asociación: " . $e->getMessage() . "\n";
    exit(1);
}
echo "\n";

// Verificar que la asociación se guardó
echo "6. Verificando que la asociación se guardó:\n";
try {
    $verificacion = $db->selectOne(
        "SELECT mi.*, u.nombre, u.apellido
         FROM medicos_instituciones mi
         INNER JOIN medicos m ON mi.medico_id = m.id
         INNER JOIN usuarios u ON m.usuario_id = u.id
         WHERE mi.medico_id = ? AND mi.institucion_id = ? AND mi.activo = 1",
        [$medicoPrueba['id'], $institucionId]
    );

    if ($verificacion) {
        echo "   ✓ Asociación verificada: Dr. {$verificacion['nombre']} {$verificacion['apellido']}\n";
    } else {
        echo "   ✗ Asociación no encontrada después de guardar\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error verificando asociación: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== FIN DE PRUEBA ===\n";
?>



