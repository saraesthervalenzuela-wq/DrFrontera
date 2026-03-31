<?php
/**
 * Script de Instalación del Rol de Veterinario
 * Ejecutar este archivo una vez para agregar el rol de veterinario a la base de datos
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$message = '';
$messageType = 'info';

try {
    // Verificar si el rol ya existe
    $rolExistente = $db->selectOne("SELECT id FROM roles WHERE nombre = 'veterinario'");
    
    if ($rolExistente) {
        $message = 'El rol de veterinario ya existe en la base de datos (ID: ' . $rolExistente['id'] . ')';
        $messageType = 'info';
    } else {
        // Insertar el nuevo rol
        $rolId = $db->execute(
            "INSERT INTO roles (nombre, descripcion, created_at) VALUES (?, ?, NOW())",
            ['veterinario', 'Veterinario verificado']
        );
        
        if ($rolId) {
            $message = '✅ Rol de veterinario creado exitosamente (ID: ' . $rolId . ')';
            $messageType = 'success';
        } else {
            throw new Exception('Error al crear el rol de veterinario');
        }
    }
    
    // Verificar constantes
    $constantes = [
        'ROLE_VETERINARIO' => defined('ROLE_VETERINARIO') ? ROLE_VETERINARIO : 'NO DEFINIDA'
    ];
    
} catch (Exception $e) {
    $message = '❌ Error: ' . $e->getMessage();
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación Rol Veterinario - Doctor Frontera</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-paw me-2"></i>
                            Instalación del Rol de Veterinario
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info'); ?>">
                            <?php echo $message; ?>
                        </div>
                        <?php endif; ?>
                        
                        <h5>Estado de la Instalación:</h5>
                        <ul class="list-group mb-3">
                            <li class="list-group-item">
                                <i class="fas fa-<?php echo defined('ROLE_VETERINARIO') ? 'check text-success' : 'times text-danger'; ?> me-2"></i>
                                Constante ROLE_VETERINARIO: 
                                <?php echo defined('ROLE_VETERINARIO') ? 'Definida (ID: ' . ROLE_VETERINARIO . ')' : 'No definida'; ?>
                            </li>
                            <li class="list-group-item">
                                <i class="fas fa-<?php echo $rolExistente ? 'check text-success' : 'times text-danger'; ?> me-2"></i>
                                Rol en Base de Datos: 
                                <?php echo $rolExistente ? 'Existe (ID: ' . $rolExistente['id'] . ')' : 'No existe'; ?>
                            </li>
                        </ul>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Información:</h6>
                            <ul class="mb-0">
                                <li>El rol de veterinario permite gestionar pacientes veterinarios</li>
                                <li>Los usuarios con este rol aparecerán en las estadísticas del dashboard</li>
                                <li>Puedes asignar este rol a usuarios desde la gestión de usuarios</li>
                            </ul>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>Volver al Dashboard
                            </a>
                            <a href="manage-users.php" class="btn btn-outline-primary">
                                <i class="fas fa-users me-2"></i>Gestionar Usuarios
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>




