<?php
require_once 'config/config.php';
require_once 'config/CitaEmailHelper.php';

echo "<h2>Prueba de Envío de Emails</h2>";

// Cambiar por un ID de cita real de tu base de datos
$citaId = 1; // ⚠️ CAMBIAR por un ID real

echo "<p>Intentando enviar email para cita #$citaId...</p>";

try {
    $datos = CitaEmailHelper::prepararDatosCita($citaId);
    
    if (!$datos) {
        echo "<p style='color: red;'>❌ No se encontró la cita #$citaId</p>";
        exit;
    }
    
    echo "<p>✅ Datos de cita preparados:</p>";
    echo "<pre>" . print_r($datos, true) . "</pre>";
    
    $emailService = new EmailService();
    
    echo "<p>Enviando email...</p>";
    
    if ($emailService->enviarCitaCreada($datos)) {
        echo "<h3 style='color: green;'>✅ ¡Email enviado correctamente!</h3>";
        echo "<p>Revisa la bandeja de entrada de: {$datos['paciente_email']}</p>";
    } else {
        echo "<h3 style='color: red;'>❌ Error enviando email</h3>";
        echo "<p>Revisa los logs de errores en cPanel</p>";
    }
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>