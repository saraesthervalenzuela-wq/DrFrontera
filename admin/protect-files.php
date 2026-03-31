<?php
/**
 * Script de Protección de Archivos Críticos
 * Este script verifica que los archivos críticos del admin existan
 * y los restaura desde respaldo si es necesario
 */

$criticalFiles = [
    'manage-doctors.php',
    'manage-cupons.php',
    'dashboard.php',
    'manage-homepage.php',
    'manage-news.php',
    'manage-institutions.php',
    'manage-users.php',
    'manage-specialties.php',
    'settings.php'
];

$adminDir = __DIR__;
$backupDir = __DIR__ . '/../backups/admin';

// Crear directorio de respaldo si no existe
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$missingFiles = [];
$protectedFiles = [];

foreach ($criticalFiles as $file) {
    $filePath = $adminDir . '/' . $file;
    
    if (!file_exists($filePath)) {
        $missingFiles[] = $file;
        echo "⚠️  ARCHIVO FALTANTE: $file\n";
        
        // Intentar restaurar desde respaldo
        $backupPath = $backupDir . '/' . $file;
        if (file_exists($backupPath)) {
            copy($backupPath, $filePath);
            chmod($filePath, 0644);
            echo "✅ Restaurado desde respaldo: $file\n";
        } else {
            echo "❌ No se encontró respaldo para: $file\n";
        }
    } else {
        $protectedFiles[] = $file;
        
        // Crear respaldo automático
        $backupPath = $backupDir . '/' . $file;
        if (!file_exists($backupPath) || filemtime($filePath) > filemtime($backupPath)) {
            copy($filePath, $backupPath);
            chmod($backupPath, 0644);
        }
    }
}

if (empty($missingFiles)) {
    echo "✅ Todos los archivos críticos están presentes\n";
} else {
    echo "\n⚠️  ADVERTENCIA: Se encontraron " . count($missingFiles) . " archivo(s) faltante(s)\n";
    echo "Archivos faltantes: " . implode(', ', $missingFiles) . "\n";
}

echo "\n📋 Archivos protegidos: " . count($protectedFiles) . "\n";
echo "📦 Respaldo guardado en: $backupDir\n";





