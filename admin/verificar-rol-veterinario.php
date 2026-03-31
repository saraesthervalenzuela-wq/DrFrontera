<?php
/**
 * Script de Verificación del Rol de Veterinario
 * Verifica que el rol esté correctamente configurado
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$errores = [];
$exitos = [];

// 1. Verificar que el rol existe en la base de datos
$rol = $db->selectOne("SELECT * FROM roles WHERE nombre = 'veterinario'");
if ($rol) {
    $exitos[] = "✅ Rol 'veterinario' existe en la base de datos (ID: {$rol['id']})";
} else {
    $errores[] = "❌ Rol 'veterinario' NO existe en la base de datos";
}

// 2. Verificar que la constante está definida
if (defined('ROLE_VETERINARIO')) {
    $exitos[] = "✅ Constante ROLE_VETERINARIO definida (Valor: " . ROLE_VETERINARIO . ")";
    if (ROLE_VETERINARIO == 4) {
        $exitos[] = "✅ Constante ROLE_VETERINARIO tiene el valor correcto (4)";
    } else {
        $errores[] = "❌ Constante ROLE_VETERINARIO tiene valor incorrecto. Esperado: 4, Actual: " . ROLE_VETERINARIO;
    }
} else {
    $errores[] = "❌ Constante ROLE_VETERINARIO NO está definida";
}

// 3. Verificar que las funciones existen
if (function_exists('isVeterinario')) {
    $exitos[] = "✅ Función isVeterinario() existe";
} else {
    $errores[] = "❌ Función isVeterinario() NO existe";
}

if (function_exists('requireVeterinario')) {
    $exitos[] = "✅ Función requireVeterinario() existe";
} else {
    $errores[] = "❌ Función requireVeterinario() NO existe";
}

// 4. Verificar que el rol aparece en la lista de roles
$roles = $db->select("SELECT * FROM roles ORDER BY id");
$veterinarioEnLista = false;
foreach ($roles as $r) {
    if ($r['nombre'] === 'veterinario') {
        $veterinarioEnLista = true;
        $exitos[] = "✅ Rol 'veterinario' aparece en la lista de roles para el selector";
        break;
    }
}
if (!$veterinarioEnLista) {
    $errores[] = "❌ Rol 'veterinario' NO aparece en la lista de roles";
}

// 5. Contar usuarios con rol veterinario
$veterinariosCount = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 4")['total'];
$exitos[] = "📊 Usuarios con rol veterinario: {$veterinariosCount}";

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación Rol Veterinario - Doctor Frontera</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .success-item { color: #28a745; }
        .error-item { color: #dc3545; }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-check-circle me-2"></i>
                            Verificación del Rol de Veterinario
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($exitos)): ?>
                        <div class="alert alert-success">
                            <h5><i class="fas fa-check-circle me-2"></i>Verificaciones Exitosas:</h5>
                            <ul class="mb-0">
                                <?php foreach ($exitos as $exito): ?>
                                <li><?php echo $exito; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Errores Encontrados:</h5>
                            <ul class="mb-0">
                                <?php foreach ($errores as $error): ?>
                                <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                        
                        <div class="card mt-3">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="fas fa-list me-2"></i>Lista Completa de Roles</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre</th>
                                            <th>Descripción</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($roles as $r): ?>
                                        <tr class="<?php echo $r['nombre'] === 'veterinario' ? 'table-success' : ''; ?>">
                                            <td><?php echo $r['id']; ?></td>
                                            <td><strong><?php echo ucfirst($r['nombre']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($r['descripcion']); ?></td>
                                            <td>
                                                <?php if ($r['nombre'] === 'veterinario'): ?>
                                                <span class="badge bg-success">Veterinario</span>
                                                <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo ucfirst($r['nombre']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <h6><i class="fas fa-info-circle me-2"></i>Instrucciones:</h6>
                            <ol>
                                <li>Si el rol aparece en la tabla pero no en el selector, <strong>refresca la página</strong> (Ctrl+F5 o Cmd+Shift+R)</li>
                                <li>Si aún no aparece, <strong>limpia la caché del navegador</strong></li>
                                <li>Verifica que estés accediendo a <code>manage-users.php?action=create</code> o <code>manage-users.php?action=edit&id=X</code></li>
                                <li>El rol debería aparecer como: <strong>"Veterinario - Veterinario verificado"</strong></li>
                            </ol>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="manage-users.php?action=create" class="btn btn-primary">
                                <i class="fas fa-user-plus me-2"></i>Ir a Crear Usuario
                            </a>
                            <a href="dashboard.php" class="btn btn-outline-secondary">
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




