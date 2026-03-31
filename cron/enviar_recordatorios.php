<?php
/**
 * Script Cron para enviar Recordatorios de Citas
 * Ejecutar diariamente a las 9:00 AM
 * 
 * Configuración en crontab:
 * 0 9 * * * /usr/bin/php /ruta/a/tu/proyecto/cron/enviar_recordatorios.php
 */

// Incluir configuración
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/CitaEmailHelper.php';

// Log de inicio
error_log("========================================");
error_log("Iniciando envío de recordatorios de citas: " . date('Y-m-d H:i:s'));
error_log("========================================");

try {
    // Enviar recordatorios
    $enviados = CitaEmailHelper::enviarRecordatoriosCitas();
    
    error_log("✅ Proceso completado. Total de recordatorios enviados: $enviados");
    error_log("========================================");
    
    // Retornar exitoso
    exit(0);
    
} catch (Exception $e) {
    error_log("❌ ERROR en el proceso de recordatorios: " . $e->getMessage());
    error_log("========================================");
    
    // Retornar con error
    exit(1);
}
