<?php
require_once 'config/config.php';
$db = getDB();
foreach (['pacientes', 'paciente_consultas', 'paciente_estudios', 'historial_clinico'] as $table) {
    echo "Table: $table\n";
    $columns = $db->select("DESCRIBE $table");
    foreach($columns as $col) {
        echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }
}
