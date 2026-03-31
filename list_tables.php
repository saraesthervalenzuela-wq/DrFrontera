<?php
require_once 'config/config.php';
$db = getDB();
$tables = $db->select("SHOW TABLES");
echo "Tables:\n";
foreach ($tables as $table) {
    $tableName = array_values($table)[0];
    echo "- $tableName\n";
    $columns = $db->select("DESCRIBE $tableName");
    foreach($columns as $col) {
        // echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }
}
