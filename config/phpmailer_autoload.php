<?php
/**
 * Autoloader Manual para PHPMailer
 * Usar este archivo si NO instalaste PHPMailer con Composer
 */

// Ruta base de PHPMailer (ajustar según tu instalación)
$phpmailer_path = __DIR__ . '/../vendor/phpmailer/phpmailer/src/';

// Verificar que existe el directorio
if (!file_exists($phpmailer_path)) {
    // En lugar de die(), registrar error y no cargar nada
    // Esto permite que la API continúe funcionando sin emails
    error_log("ERROR: PHPMailer no encontrado en: $phpmailer_path");
    error_log("Por favor instala PHPMailer: composer require phpmailer/phpmailer");
    // No hacer nada más, simplemente salir sin cargar PHPMailer
} else {
    // Cargar archivos principales de PHPMailer
    require_once $phpmailer_path . 'Exception.php';
    require_once $phpmailer_path . 'PHPMailer.php';
    require_once $phpmailer_path . 'SMTP.php';
    
    // Verificar que se cargaron correctamente
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        error_log("ERROR: No se pudo cargar la clase PHPMailer");
    }
}
