<?php
/**
 * Verificar Datos en Base de Datos
 * Script para comprobar si los cambios se están guardando realmente
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';
require_once 'config/functions.php';

// Verificar autenticación
if (!isLoggedIn()) {
    die('Debes iniciar sesión primero');
}

$currentUser = getCurrentUser();
$db = getDB();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Datos BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .card { margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { background: #2c3e50; color: white; font-weight: bold; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6; }
        .badge-success { background: #28a745; }
        .badge-danger { background: #dc3545; }
        .badge-warning { background: #ffc107; color: #000; }
        table { font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">🔍 Verificación de Datos en Base de Datos</h1>
        
        <!-- Comparación: Sesión vs Base de Datos -->
        <div class="card">
            <div class="card-header">
                ⚖️ Comparación: Datos en Sesión vs Base de Datos
            </div>
            <div class="card-body">
                <?php
                // Obtener datos de la sesión
                $datosEnSesion = $_SESSION['user'] ?? null;
                
                // Obtener datos directamente de la BD
                $datosEnBD = $db->selectOne("SELECT * FROM usuarios WHERE id = ?", [$currentUser['id']]);
                
                echo "<h5>Tu ID de Usuario: <span class='badge bg-primary'>{$currentUser['id']}</span></h5>";
                ?>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <h6 class="text-primary">📦 Datos en SESIÓN ($_SESSION['user']):</h6>
                        <pre><?php print_r($datosEnSesion); ?></pre>
                    </div>
                    
                    <div class="col-md-6">
                        <h6 class="text-success">💾 Datos en BASE DE DATOS (real):</h6>
                        <pre><?php print_r($datosEnBD); ?></pre>
                    </div>
                </div>
                
                <hr>
                
                <h5>📊 Comparación Campo por Campo:</h5>
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Campo</th>
                            <th>En Sesión</th>
                            <th>En BD</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $camposImportantes = ['nombre', 'apellido', 'email', 'telefono', 'foto_perfil', 'updated_at'];
                        
                        foreach ($camposImportantes as $campo) {
                            $valorSesion = $datosEnSesion[$campo] ?? 'NULL';
                            $valorBD = $datosEnBD[$campo] ?? 'NULL';
                            $coincide = $valorSesion === $valorBD;
                            
                            echo "<tr>";
                            echo "<td><strong>{$campo}</strong></td>";
                            echo "<td>" . htmlspecialchars($valorSesion) . "</td>";
                            echo "<td>" . htmlspecialchars($valorBD) . "</td>";
                            
                            if ($coincide) {
                                echo "<td><span class='badge badge-success'>✓ Coinciden</span></td>";
                            } else {
                                echo "<td><span class='badge badge-danger'>✗ NO Coinciden</span></td>";
                            }
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
                
                <?php
                if ($datosEnSesion !== $datosEnBD) {
                    echo '<div class="alert alert-warning">';
                    echo '<strong>⚠️ PROBLEMA DETECTADO:</strong> Los datos en la sesión NO coinciden con los datos en la base de datos. ';
                    echo 'Esto significa que los cambios SÍ se guardan en la BD, pero la sesión no se actualiza correctamente.';
                    echo '</div>';
                } else {
                    echo '<div class="alert alert-success">';
                    echo '<strong>✅ TODO BIEN:</strong> Los datos en sesión coinciden con la base de datos.';
                    echo '</div>';
                }
                ?>
            </div>
        </div>
        
        <!-- Historial de Cambios -->
        <div class="card">
            <div class="card-header">
                📜 Historial de Cambios Recientes
            </div>
            <div class="card-body">
                <p>Última actualización en BD: <strong><?php echo $datosEnBD['updated_at']; ?></strong></p>
                <p>Creado: <strong><?php echo $datosEnBD['created_at'] ?? 'N/A'; ?></strong></p>
                
                <button class="btn btn-primary" onclick="location.reload()">🔄 Recargar Verificación</button>
            </div>
        </div>
        
        <!-- Consulta SQL en Tiempo Real -->
        <div class="card">
            <div class="card-header">
                🔧 Consulta SQL Directa (Para Confirmar)
            </div>
            <div class="card-body">
                <p>Ejecutando consulta directa a la BD:</p>
                <code>SELECT nombre, apellido, email, telefono, updated_at FROM usuarios WHERE id = <?php echo $currentUser['id']; ?></code>
                
                <?php
                $resultadoDirecto = $db->select(
                    "SELECT nombre, apellido, email, telefono, foto_perfil, updated_at FROM usuarios WHERE id = ?",
                    [$currentUser['id']]
                );
                ?>
                
                <h6 class="mt-3">Resultado:</h6>
                <pre><?php print_r($resultadoDirecto[0] ?? 'Sin resultados'); ?></pre>
            </div>
        </div>
        
        <!-- Acciones -->
        <div class="card">
            <div class="card-header">
                ⚡ Acciones Rápidas
            </div>
            <div class="card-body">
                <a href="mi-perfil.php?section=mi-informacion" class="btn btn-success">
                    ← Volver a Mi Información
                </a>
                
                <button class="btn btn-warning" onclick="forzarActualizacionSesion()">
                    🔄 Forzar Actualización de Sesión
                </button>
                
                <a href="?clear_session=1" class="btn btn-danger">
                    🗑️ Limpiar Sesión y Recargar
                </a>
            </div>
        </div>
        
        <?php
        // Acción para limpiar y recargar sesión
        if (isset($_GET['clear_session'])) {
            $nuevosDatos = $db->selectOne("SELECT * FROM usuarios WHERE id = ?", [$currentUser['id']]);
            $_SESSION['user'] = $nuevosDatos;
            echo '<div class="alert alert-success">Sesión actualizada desde la BD. <a href="verificar-datos-bd.php">Verificar de nuevo</a></div>';
        }
        ?>
        
    </div>
    
    <script>
        function forzarActualizacionSesion() {
            if (confirm('¿Forzar actualización de sesión desde la BD?')) {
                window.location.href = '?clear_session=1';
            }
        }
        
        // Auto-refresh cada 10 segundos (opcional)
        // setInterval(() => location.reload(), 10000);
    </script>
</body>
</html>