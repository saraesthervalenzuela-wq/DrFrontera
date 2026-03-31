<?php
/**
 * Dashboard Administrativo - Doctor Frontera
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

// Obtener estadísticas del sistema
$db = getDB();

// Estadísticas generales
$stats = [
    'usuarios_total' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios")['total'],
    'medicos_total' => $db->selectOne("SELECT COUNT(*) as total FROM medicos")['total'],
    'medicos_verificados' => $db->selectOne("SELECT COUNT(*) as total FROM medicos WHERE verificado = 1")['total'],
    'noticias_total' => $db->selectOne("SELECT COUNT(*) as total FROM noticias")['total'],
    'noticias_publicadas' => $db->selectOne("SELECT COUNT(*) as total FROM noticias WHERE estado = 'publicado'")['total'],
    'instituciones_total' => $db->selectOne("SELECT COUNT(*) as total FROM instituciones")['total'],
    'especialidades_total' => $db->selectOne("SELECT COUNT(*) as total FROM especialidades WHERE activo = 1")['total'],
    'usuarios_mes' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")['total'],
    // NUEVO: Estadísticas de cupones
    'cupones_total' => $db->selectOne("SELECT COUNT(*) as total FROM cupones")['total'],
    'cupones_activos' => $db->selectOne("SELECT COUNT(*) as total FROM cupones WHERE activo = 1")['total'],
    'codigos_generados' => $db->selectOne("SELECT COUNT(*) as total FROM cupon_codigos")['total'],
    'codigos_canjeados' => $db->selectOne("SELECT COUNT(*) as total FROM cupon_codigos WHERE canjeado = 1")['total'],
    // NUEVO: Estadísticas de veterinarios
    'veterinarios_total' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 4")['total'],
    'veterinarios_activos' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 4 AND activo = 1")['total'],
    // NUEVO: Estadísticas de dentistas
    'dentistas_total' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 5")['total'],
    'dentistas_activos' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 5 AND activo = 1")['total'],
    // NUEVO: Estadísticas de psicólogos
    'psicologos_total' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 6")['total'],
    'psicologos_activos' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 6 AND activo = 1")['total'],
    // NUEVO: Estadísticas de nutriólogos
    'nutriologos_total' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 7")['total'],
    'nutriologos_activos' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 7 AND activo = 1")['total']
];

// Últimos usuarios registrados
$ultimos_usuarios = $db->select(
    "SELECT u.*, r.nombre as rol_nombre 
     FROM usuarios u 
     JOIN roles r ON u.rol_id = r.id 
     ORDER BY u.created_at DESC 
     LIMIT 5"
);

// Noticias recientes
$noticias_recientes = $db->select(
    "SELECT n.*, u.nombre as autor_nombre, u.apellido as autor_apellido,
            c.nombre as categoria_nombre
     FROM noticias n 
     LEFT JOIN usuarios u ON n.autor_id = u.id 
     LEFT JOIN categorias_noticias c ON n.categoria_id = c.id
     ORDER BY n.created_at DESC 
     LIMIT 5"
);

// Médicos pendientes de verificación
$medicos_pendientes = $db->select(
    "SELECT m.*, u.nombre, u.apellido, u.email, e.nombre as especialidad
     FROM medicos m 
     JOIN usuarios u ON m.usuario_id = u.id 
     LEFT JOIN especialidades e ON m.especialidad_id = e.id
     WHERE m.verificado = 0 
     ORDER BY m.created_at DESC 
     LIMIT 5"
);

$pageTitle = 'Dashboard Administrativo';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --admin-primary: #2c3e50;
            --admin-secondary: #3498db;
            --admin-success: #27ae60;
            --admin-warning: #f39c12;
            --admin-danger: #e74c3c;
            --admin-info: #17a2b8;
            --admin-purple: #9b59b6;
            --sidebar-width: 280px;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        .admin-sidebar.collapsed {
            margin-left: calc(-1 * var(--sidebar-width) + 60px);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-header h4 {
            margin: 0;
            font-weight: 300;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.1);
            border-left-color: var(--admin-secondary);
        }

        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }

        /* Main Content */
        .admin-main {
            margin-left: var(--sidebar-width);
            padding: 0;
            transition: all 0.3s ease;
        }

        .admin-main.expanded {
            margin-left: 60px;
        }

        /* Top Bar */
        .admin-topbar {
            background: white;
            padding: 15px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            font-size: 18px;
            color: var(--admin-primary);
            cursor: pointer;
        }

        /* Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
            margin-bottom: 25px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .stat-card.primary { border-left-color: var(--admin-primary); }
        .stat-card.success { border-left-color: var(--admin-success); }
        .stat-card.warning { border-left-color: var(--admin-warning); }
        .stat-card.info { border-left-color: var(--admin-info); }
        .stat-card.purple { border-left-color: var(--admin-purple); }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            float: right;
            margin-top: -10px;
        }

        /* Tables */
        .admin-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .table-header {
            background: var(--admin-primary);
            color: white;
            padding: 20px 25px;
            margin: 0;
            font-weight: 600;
        }

        .table thead th {
            border: none;
            background: #f8f9fa;
            color: var(--admin-primary);
            font-weight: 600;
            padding: 15px;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-color: #f1f3f4;
        }

        /* Badges */
        .badge-status {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .quick-action-btn {
            background: linear-gradient(135deg, var(--admin-secondary) 0%, #5dade2 100%);
            border: none;
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            min-width: 150px;
        }

        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
            color: white;
        }

        .quick-action-btn i {
            font-size: 1.2rem;
            margin-bottom: 8px;
            display: block;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            
            .admin-sidebar.show {
                margin-left: 0;
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .stat-icon {
                display: none;
            }
        }

        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-main" id="main">
        <!-- Top Bar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center">
                <button class="toggle-sidebar me-3" id="toggleSidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0">Dashboard Administrativo</h5>
            </div>
            
            <div class="d-flex align-items-center">
                <span class="me-3">
                    <i class="fas fa-user-circle me-2"></i>
                    <?php 
                    $currentUser = getCurrentUser();
                    echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); 
                    ?>
                </span>
                <small class="text-muted"><?php echo date('d/m/Y H:i'); ?></small>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="container-fluid p-4">
            <!-- Welcome Message -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="alert alert-primary border-0" style="background: linear-gradient(135deg, var(--admin-secondary), #5dade2);">
                        <h4 class="alert-heading text-white mb-3">
                            <i class="fas fa-rocket me-2"></i>
                            ¡Bienvenido al Panel de Administración!
                        </h4>
                        <p class="text-white mb-0">
                            Desde aquí puedes gestionar todo el contenido de Doctor Frontera. 
                            <strong>Sistema completo</strong> - Ya tienes control total sobre el sitio web.
                        </p>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN: General -->
            <h5 class="mb-4 mt-2 text-muted uppercase small fw-bold" style="letter-spacing: 1px;">
                <i class="fas fa-chart-line me-2"></i>Resumen General
            </h5>
            <div class="row mb-5">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card primary" data-aos="fade-up" data-aos-delay="0">
                        <div class="stat-number text-primary"><?php echo number_format($stats['usuarios_total']); ?></div>
                        <div class="stat-label">Total Usuarios</div>
                        <i class="fas fa-users stat-icon text-primary"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo $stats['usuarios_mes']; ?> este mes
                        </small>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card success" data-aos="fade-up" data-aos-delay="100">
                        <div class="stat-number text-success"><?php echo number_format($stats['medicos_verificados']); ?></div>
                        <div class="stat-label">Médicos Verificados</div>
                        <i class="fas fa-user-md stat-icon text-success"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-check-circle me-1"></i>
                            <?php echo $stats['medicos_total']; ?> total
                        </small>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card warning" data-aos="fade-up" data-aos-delay="200">
                        <div class="stat-number text-warning"><?php echo number_format($stats['noticias_publicadas']); ?></div>
                        <div class="stat-label">Noticias/Contenido</div>
                        <i class="fas fa-newspaper stat-icon text-warning"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-edit me-1"></i>
                            <?php echo $stats['noticias_total']; ?> total
                        </small>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card info" data-aos="fade-up" data-aos-delay="300">
                        <div class="stat-number text-info"><?php echo number_format($stats['instituciones_total']); ?></div>
                        <div class="stat-label">Entidades/Espec.</div>
                        <i class="fas fa-hospital stat-icon text-info"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-building me-1"></i>
                            <?php echo $stats['especialidades_total']; ?> especialidades
                        </small>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN: Roles de Salud -->
            <h5 class="mb-4 text-muted uppercase small fw-bold" style="letter-spacing: 1px;">
                <i class="fas fa-user-shield me-2"></i>Especialistas Registrados
            </h5>
            <div class="row mb-5">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card" style="border-left-color: var(--admin-purple);" data-aos="fade-up" data-aos-delay="400">
                        <div class="stat-number" style="color: var(--admin-purple);"><?php echo $stats['veterinarios_total']; ?></div>
                        <div class="stat-label">Veterinarios</div>
                        <i class="fas fa-paw stat-icon" style="color: var(--admin-purple);"></i>
                        <div class="mt-2 small text-muted">
                            <i class="fas fa-check-circle text-success me-1"></i><?php echo $stats['veterinarios_activos']; ?> activos
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="stat-card" style="border-left-color: var(--admin-primary);">
                        <div class="stat-number" style="color: var(--admin-primary);"><?php echo $stats['dentistas_total']; ?></div>
                        <div class="stat-label">Dentistas</div>
                        <i class="fas fa-tooth stat-icon" style="color: var(--admin-primary);"></i>
                        <div class="mt-2 small text-muted">
                            <i class="fas fa-check-circle text-success me-1"></i><?php echo $stats['dentistas_activos']; ?> activos
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="stat-card" style="border-left-color: #e83e8c;">
                        <div class="stat-number" style="color: #e83e8c;"><?php echo $stats['psicologos_total']; ?></div>
                        <div class="stat-label">Psicólogos</div>
                        <i class="fas fa-brain stat-icon" style="color: #e83e8c;"></i>
                        <div class="mt-2 small text-muted">
                            <i class="fas fa-check-circle text-success me-1"></i><?php echo $stats['psicologos_activos']; ?> activos
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="700">
                    <div class="stat-card" style="border-left-color: #fd7e14;">
                        <div class="stat-number" style="color: #fd7e14;"><?php echo $stats['nutriologos_total']; ?></div>
                        <div class="stat-label">Nutriólogos</div>
                        <i class="fas fa-apple-alt stat-icon" style="color: #fd7e14;"></i>
                        <div class="mt-2 small text-muted">
                            <i class="fas fa-check-circle text-success me-1"></i><?php echo $stats['nutriologos_activos']; ?> activos
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN: Sistema de Cupones -->
            <h5 class="mb-4 text-muted uppercase small fw-bold" style="letter-spacing: 1px;">
                <i class="fas fa-tags me-2"></i>Marketing y Cupones
            </h5>
            <div class="row mb-5">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card" style="border-left-color: var(--admin-purple);" data-aos="fade-up" data-aos-delay="100">
                        <div class="stat-number" style="color: var(--admin-purple);">
                            <?php echo number_format($stats['cupones_activos']); ?>
                        </div>
                        <div class="stat-label">Campañas Activas</div>
                        <i class="fas fa-ticket-alt stat-icon" style="color: var(--admin-purple);"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-layer-group me-1"></i>
                            <?php echo number_format($stats['cupones_total']); ?> total
                        </small>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card" style="border-left-color: #e67e22;" data-aos="fade-up" data-aos-delay="200">
                        <div class="stat-number" style="color: #e67e22;">
                            <?php echo number_format($stats['codigos_generados']); ?>
                        </div>
                        <div class="stat-label">Códigos Generados</div>
                        <i class="fas fa-qrcode stat-icon" style="color: #e67e22;"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-barcode me-1"></i>
                            Códigos únicos
                        </small>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card" style="border-left-color: #16a085;" data-aos="fade-up" data-aos-delay="300">
                        <div class="stat-number" style="color: #16a085;">
                            <?php echo number_format($stats['codigos_canjeados']); ?>
                        </div>
                        <div class="stat-label">Cupones Canjeados</div>
                        <i class="fas fa-check-double stat-icon" style="color: #16a085;"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-percent me-1"></i>
                            <?php 
                            $porcentaje = $stats['codigos_generados'] > 0 
                                ? round(($stats['codigos_canjeados'] / $stats['codigos_generados']) * 100, 1) 
                                : 0;
                            echo $porcentaje; 
                            ?>% de uso
                        </small>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card" style="border-left-color: #2980b9;" data-aos="fade-up" data-aos-delay="300">
                        <div class="stat-number" style="color: #2980b9;">
                            <?php echo number_format($stats['codigos_generados'] - $stats['codigos_canjeados']); ?>
                        </div>
                        <div class="stat-label">Codes Disponibles</div>
                        <i class="fas fa-gift stat-icon" style="color: #2980b9;"></i>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-shopping-bag me-1"></i>
                            Por reclamar
                        </small>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="quick-actions" data-aos="fade-up">
                        <h5 class="mb-4"><i class="fas fa-bolt me-2"></i>Acciones Rápidas</h5>
                        <div class="text-center">
                            <a href="manage-homepage.php" class="quick-action-btn">
                                <i class="fas fa-edit"></i>
                                Editar Página Principal
                            </a>
                            <a href="manage-news.php?action=create" class="quick-action-btn">
                                <i class="fas fa-plus"></i>
                                Nueva Noticia
                            </a>
                            <a href="manage-doctors.php?action=verify" class="quick-action-btn">
                                <i class="fas fa-user-check"></i>
                                Verificar Médicos
                            </a>
                            <a href="manage-institutions.php?action=create" class="quick-action-btn">
                                <i class="fas fa-hospital"></i>
                                Agregar Institución
                            </a>
                            <!-- NUEVO: Botón de Cupones -->
                            <a href="manage-cupons.php?action=create" class="quick-action-btn" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);">
                                <i class="fas fa-ticket-alt"></i>
                                Crear Cupón
                            </a>
                            <a href="settings.php" class="quick-action-btn">
                                <i class="fas fa-cog"></i>
                                Configuración
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="row">
                <!-- Latest Users -->
                <div class="col-lg-6 mb-4">
                    <div class="admin-table" data-aos="fade-up">
                        <h5 class="table-header">
                            <i class="fas fa-user-plus me-2"></i>Últimos Usuarios Registrados
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Rol</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($ultimos_usuarios)): ?>
                                        <?php foreach ($ultimos_usuarios as $usuario): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($usuario['email']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-status 
                                                    <?php echo $usuario['rol_nombre'] == 'admin' ? 'bg-danger' : 
                                                              ($usuario['rol_nombre'] == 'medico' ? 'bg-success' : 
                                                              ($usuario['rol_nombre'] == 'psicologo' ? 'bg-info' : 
                                                              ($usuario['rol_nombre'] == 'nutriologo' ? 'bg-warning' : 'bg-primary'))); ?>">
                                                    <?php echo ucfirst($usuario['rol_nombre']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo timeAgo($usuario['created_at']); ?></small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">No hay usuarios recientes</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent News -->
                <div class="col-lg-6 mb-4">
                    <div class="admin-table" data-aos="fade-up" data-aos-delay="100">
                        <h5 class="table-header">
                            <i class="fas fa-newspaper me-2"></i>Noticias Recientes
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Estado</th>
                                        <th>Autor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($noticias_recientes)): ?>
                                        <?php foreach ($noticias_recientes as $noticia): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars(substr($noticia['titulo'], 0, 50)) . '...'; ?></strong>
                                                    <?php if ($noticia['categoria_nombre']): ?>
                                                    <br>
                                                    <small class="text-primary"><?php echo htmlspecialchars($noticia['categoria_nombre']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-status 
                                                    <?php echo $noticia['estado'] == 'publicado' ? 'bg-success' : 
                                                              ($noticia['estado'] == 'borrador' ? 'bg-warning' : 'bg-secondary'); ?>">
                                                    <?php echo ucfirst($noticia['estado']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                                    <br>
                                                    <?php echo timeAgo($noticia['created_at']); ?>
                                                </small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">No hay noticias aún</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Verifications -->
            <?php if (!empty($medicos_pendientes)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="admin-table" data-aos="fade-up">
                        <h5 class="table-header">
                            <i class="fas fa-clock me-2"></i>Médicos Pendientes de Verificación
                            <span class="badge bg-warning ms-2"><?php echo count($medicos_pendientes); ?></span>
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Médico</th>
                                        <th>Especialidad</th>
                                        <th>Cédula</th>
                                        <th>Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($medicos_pendientes as $medico): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($medico['email']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($medico['especialidad'] ?? 'No especificada'); ?></td>
                                        <td>
                                            <code><?php echo htmlspecialchars($medico['cedula_profesional'] ?? 'No proporcionada'); ?></code>
                                        </td>
                                        <td>
                                            <small><?php echo timeAgo($medico['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <button class="btn btn-success btn-sm me-1" onclick="verifyDoctor(<?php echo $medico['id']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="btn btn-outline-primary btn-sm" onclick="viewDoctor(<?php echo $medico['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Sidebar Toggle
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const main = document.getElementById('main');
            
            sidebar.classList.toggle('collapsed');
            main.classList.toggle('expanded');
        });

        // Auto-refresh statistics every 30 seconds
        setInterval(function() {
            // Aquí podrías hacer una llamada AJAX para actualizar las estadísticas
            console.log('Refreshing statistics...');
        }, 30000);

        // Functions for doctor verification
        function verifyDoctor(doctorId) {
            if (confirm('¿Estás seguro de verificar este médico?')) {
                // AJAX call to verify doctor
                fetch('ajax/verify-doctor.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ doctor_id: doctorId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Médico verificado exitosamente', 'success');
                        // Reload the page to update the list
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast('Error al verificar médico: ' + data.message, 'error');
                    }
                });
            }
        }

        function viewDoctor(doctorId) {
            // Redirect to doctor management page
            window.location.href = 'manage-doctors.php?action=view&id=' + doctorId;
        }

        // Toast notification function
        function showToast(message, type = 'info') {
            // Create toast container if not exists
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '9999';
                document.body.appendChild(toastContainer);
            }

            // Create toast
            const toastId = 'toast-' + Date.now();
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            // Show toast
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: 5000
            });
            toast.show();
            
            // Clean up after hiding
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Mobile responsive sidebar
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }

        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('collapsed');
                document.getElementById('main').classList.add('expanded');
            }
        });

        // Welcome message after load
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                showToast('Bienvenido al panel de administración', 'success');
            }, 1000);
        });
    </script>
</body>
</html>