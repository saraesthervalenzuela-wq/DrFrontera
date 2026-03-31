<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

echo "<h2>Información de Sesión</h2>";
echo "<hr>";

echo "<h3>Sesión activa:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Variables importantes:</h3>";
echo "user_id: " . ($_SESSION['user_id'] ?? 'NO DEFINIDO') . "<br>";
echo "user_rol: " . ($_SESSION['user_rol'] ?? 'NO DEFINIDO') . "<br>";
echo "user_email: " . ($_SESSION['user_email'] ?? 'NO DEFINIDO') . "<br>";

echo "<h3>Constantes:</h3>";
require_once 'DoctorFrontera/config/config.php';
echo "ROLE_ADMIN: " . ROLE_ADMIN . "<br>";
echo "ROLE_MEDICO: " . ROLE_MEDICO . "<br>";
echo "ROLE_USUARIO: " . ROLE_USUARIO . "<br>";

echo "<h3>Verificaciones:</h3>";
echo "¿Está logueado? " . (isLoggedIn() ? 'SI' : 'NO') . "<br>";
echo "¿Es admin? " . (isAdmin() ? 'SI' : 'NO') . "<br>";
echo "¿user_rol == ROLE_ADMIN? " . (($_SESSION['user_rol'] ?? 0) == ROLE_ADMIN ? 'SI' : 'NO') . "<br>";

echo "<h3>Comparación:</h3>";
echo "user_rol (" . ($_SESSION['user_rol'] ?? 'NULL') . ") === ROLE_ADMIN (" . ROLE_ADMIN . "): " .
     (($_SESSION['user_rol'] ?? 0) === ROLE_ADMIN ? 'TRUE' : 'FALSE') . "<br>";
echo "Tipo de user_rol: " . gettype($_SESSION['user_rol'] ?? null) . "<br>";
echo "Tipo de ROLE_ADMIN: " . gettype(ROLE_ADMIN) . "<br>";
?>
