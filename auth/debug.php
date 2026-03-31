<?php
// Activar errores para debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Iniciando debug...<br>";

// Verificar que los archivos se puedan incluir
echo "Incluyendo config...<br>";
require_once '../config/config.php';

echo "Incluyendo functions...<br>";  
require_once '../config/functions.php';

echo "Verificando constantes:<br>";
echo "ROLE_MEDICO: " . (defined('ROLE_MEDICO') ? ROLE_MEDICO : 'NO DEFINIDA') . "<br>";
echo "ROLE_USUARIO: " . (defined('ROLE_USUARIO') ? ROLE_USUARIO : 'NO DEFINIDA') . "<br>";

echo "Verificando funciones:<br>";
echo "createUser: " . (function_exists('createUser') ? 'EXISTE' : 'NO EXISTE') . "<br>";
echo "createMedicoProfile: " . (function_exists('createMedicoProfile') ? 'EXISTE' : 'NO EXISTE') . "<br>";

echo "Debug completado.";
?>