<?php
echo "<h2>Test de database.php</h2>";

echo "<p>Intentando cargar database.php...</p>";

if (file_exists('../config/database.php')) {
    echo "<p style='color:green'>✓ Archivo database.php existe</p>";
    
    try {
        require_once '../config/database.php';
        echo "<p style='color:green'>✓ Archivo database.php cargado</p>";
        
        if (isset($conn)) {
            echo "<p style='color:green'>✓ Variable \$conn definida</p>";
            
            if ($conn instanceof mysqli && !$conn->connect_error) {
                echo "<p style='color:green'>✓ Conexión exitosa!</p>";
                echo "<p>Host: " . $conn->host_info . "</p>";
                
                // Test query
                $result = $conn->query("SELECT 1 as test");
                if ($result) {
                    echo "<p style='color:green'>✓ Query de prueba exitosa</p>";
                } else {
                    echo "<p style='color:red'>✗ Error en query: " . $conn->error . "</p>";
                }
            } else {
                echo "<p style='color:red'>✗ Error de conexión: " . $conn->connect_error . "</p>";
            }
        } else {
            echo "<p style='color:red'>✗ Variable \$conn no está definida</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color:red'>✗ Error al cargar database.php: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color:red'>✗ Archivo database.php NO existe</p>";
}
?>