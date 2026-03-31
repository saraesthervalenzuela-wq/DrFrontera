<?php
/**
 * Script de Instalación del Rol de Psicólogo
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
    $rolExistente = $db->selectOne("SELECT id FROM roles WHERE nombre = 'psicologo'");
    
    if ($rolExistente) {
        $message = 'El rol de psicólogo ya existe en la base de datos (ID: ' . $rolExistente['id'] . ')';
        $messageType = 'info';
    } else {
        // Insertar el nuevo rol con ID explícito 6 para mantener consistencia con las constantes
        $rolId = $db->execute(
            "INSERT INTO roles (id, nombre, descripcion, created_at) VALUES (?, ?, ?, NOW())",
            [6, 'psicologo', 'Profesional de la psicología verificado']
        );
        
        if ($rolId) {
            $message = '✅ Rol de psicólogo creado exitosamente (ID: ' . $rolId . ')';
            $messageType = 'success';
        } else {
            throw new Exception('Error al crear el rol de psicólogo');
        }
    }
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
    <title>Instalación Rol Psicólogo - Doctor Frontera</title>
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
                            <i class="fas fa-brain me-2"></i>
                            Instalación del Rol de Psicólogo
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info'); ?>">
                            <?php echo $message; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>Volver al Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
