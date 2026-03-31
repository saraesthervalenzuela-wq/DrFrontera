<?php
/**
 * Cerrar sesión - Doctor Frontera
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar si el usuario está logueado
if (isLoggedIn()) {
    // Cerrar sesión
    logout();
    
    // Eliminar cookie de recordar si existe
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
    
    setFlashMessage('success', 'Sesión cerrada exitosamente');
}

// Redirigir al inicio
redirect('../index.php');
?>