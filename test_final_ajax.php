<?php
/**
 * Prueba final de AJAX sin dependencias de headers
 */

// Simular petición POST con action específico
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['action'] = 'asociar_medico';
$_POST['id'] = '171';
$_POST['medico_id'] = '107';

// Cambiar al directorio admin
chdir('admin');

// Iniciar output buffering
ob_start();

// Incluir el archivo
require_once 'manage-institutions.php';



