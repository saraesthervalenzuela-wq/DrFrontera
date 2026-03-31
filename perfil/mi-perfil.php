<?php
/**
 * Mi Perfil - Doctor Frontera
 * Panel de usuario para gestionar información personal y profesional
 */

// Iniciar output buffering para capturar cualquier salida accidental
ob_start();

require_once 'config/config.php';
require_once 'config/functions.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar autenticación
if (!isLoggedIn()) {
    header('Location: auth/login.php');
    exit;
}

// IMPORTANTE: Siempre obtener datos frescos de la sesión
// Esto asegura que si se actualizó la sesión, tengamos los datos más recientes
$currentUser = getCurrentUser();
$db = getDB();

// Determinar qué sección mostrar
$section = $_GET['section'] ?? 'vista-previa';

// Verificar permisos según el rol
$allowedSections = ['vista-previa', 'mi-informacion', 'mis-instituciones']; // Instituciones disponible para todos

// Agregar secciones adicionales para médicos y veterinarios
if ($currentUser['rol_id'] == 2 || $currentUser['rol_id'] == 4) {
    $allowedSections[] = 'perfil-medico';
    $allowedSections[] = 'mis-citas';
}

// Verificar si es principal de alguna institución para permitir agenda institucional
$medicoDataCheck = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
$medicoIdCheck = $medicoDataCheck ? $medicoDataCheck['id'] : 0;
$esPrincipalCheck = false;

if ($medicoIdCheck > 0) {
    $checkMedico = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND profesional_principal = 1 LIMIT 1", [$medicoIdCheck]);
    if ($checkMedico) $esPrincipalCheck = true;
}
if (!$esPrincipalCheck) {
    $checkUsuario = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND profesional_principal = 1 LIMIT 1", [$currentUser['id']]);
    if ($checkUsuario) $esPrincipalCheck = true;
}

if ($esPrincipalCheck) {
    $allowedSections[] = 'agenda-institucional';
}

// Si la sección no está permitida, redirigir a vista previa
if (!in_array($section, $allowedSections)) {
    $section = 'vista-previa';
}

// Obtener datos del médico si es médico
$medicoData = null;
if ($currentUser['rol_id'] == 2) {
    $medicoData = $db->selectOne(
        "SELECT m.*, mp.* 
         FROM medicos m
         LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
         WHERE m.usuario_id = ?",
        [$currentUser['id']]
    );
}

$pageTitle = 'Mi Perfil - ' . SITE_NAME;
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #27ae60;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }

        /* Sidebar */
        .profile-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, #34495e 100%);
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s ease;
        }

        .profile-sidebar.collapsed {
            margin-left: calc(-1 * var(--sidebar-width) + 60px);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .user-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 3px solid white;
            margin-bottom: 15px;
            object-fit: cover;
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
            display: flex;
            align-items: center;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.1);
            border-left-color: var(--secondary-color);
        }

        .nav-link i {
            width: 24px;
            margin-right: 10px;
        }

        /* Main Content */
        .profile-main {
            margin-left: var(--sidebar-width);
            padding: 0;
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        .profile-main.expanded {
            margin-left: 60px;
        }

        /* Topbar */
        .profile-topbar {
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
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Content Cards */
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #34495e 100%);
            color: white;
            padding: 20px 25px;
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .content-body {
            padding: 25px;
        }

        /* Badges */
        .role-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-top: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            
            .profile-main {
                margin-left: 0;
            }
        }

        /* Loading spinner */
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
            border-width: 0.15em;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="profile-sidebar" id="sidebar">
        <div class="sidebar-header">
            <?php if (!empty($currentUser['foto_perfil'])): ?>
                <img src="<?php echo UPLOAD_URL . htmlspecialchars($currentUser['foto_perfil']); ?>" 
                     class="user-avatar-large" alt="Avatar">
            <?php else: ?>
                <div class="user-avatar-large bg-light d-flex align-items-center justify-content-center mx-auto" style="color: #666;">
                    <i class="fas fa-user fa-3x"></i>
                </div>
            <?php endif; ?>
            
            <h5 class="mb-0"><?php echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); ?></h5>
            <small class="opacity-75"><?php echo htmlspecialchars($currentUser['email']); ?></small>
            
            <?php
            $rolNames = [1 => 'Administrador', 2 => 'Médico', 3 => 'Paciente'];
            $rolColors = [1 => 'danger', 2 => 'success', 3 => 'primary'];
            $rolId = $currentUser['rol_id'];
            ?>
            <div class="role-badge bg-<?php echo $rolColors[$rolId]; ?> text-white d-inline-block">
                <?php echo $rolNames[$rolId]; ?>
            </div>
        </div>
        
        <ul class="navbar-nav sidebar-nav">
            <li class="nav-item">
                <a class="nav-link <?php echo $section === 'vista-previa' ? 'active' : ''; ?>" 
                   href="?section=vista-previa">
                    <i class="fas fa-eye"></i>
                    Vista Previa
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $section === 'mi-informacion' ? 'active' : ''; ?>" 
                   href="?section=mi-informacion">
                    <i class="fas fa-user-edit"></i>
                    Mi Información
                </a>
            </li>
            
            <?php if ($currentUser['rol_id'] == 2): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $section === 'perfil-medico' ? 'active' : ''; ?>" 
                   href="?section=perfil-medico">
                    <i class="fas fa-user-md"></i>
                    Perfil Médico
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $section === 'mis-citas' ? 'active' : ''; ?>"
                   href="?section=mis-citas">
                    <i class="fas fa-calendar-alt"></i>
                    Mis Citas
                    <?php
                    // Contar citas pendientes
                    $citasPendientes = 0;
                    if ($medicoData) {
                        $citasPendientes = $db->selectOne(
                            "SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'pendiente'",
                            [$medicoData['id']]
                        )['total'] ?? 0;
                    }
                    if ($citasPendientes > 0):
                    ?>
                    <span class="badge bg-danger ms-2"><?php echo $citasPendientes; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>

            <!-- Mis Instituciones - Disponible para todos los usuarios -->
            <li class="nav-item">
                <a class="nav-link <?php echo $section === 'mis-instituciones' ? 'active' : ''; ?>"
                   href="?section=mis-instituciones">
                    <i class="fas fa-hospital"></i>
                    Mis Instituciones
                </a>
            </li>

            <!-- Agenda Institucional - Solo para profesionales principales -->
            <?php
            // Verificar si el usuario es principal de alguna institución
            $esPrincipalInstitucion = false;
            $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
            $medicoId = $medicoData ? $medicoData['id'] : 0;

            if ($medicoId > 0) {
                $checkMedico = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND profesional_principal = 1 LIMIT 1", [$medicoId]);
                if ($checkMedico) $esPrincipalInstitucion = true;
            }
            if (!$esPrincipalInstitucion) {
                $checkUsuario = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND profesional_principal = 1 LIMIT 1", [$currentUser['id']]);
                if ($checkUsuario) $esPrincipalInstitucion = true;
            }

            if ($esPrincipalInstitucion):
            ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $section === 'agenda-institucional' ? 'active' : ''; ?>"
                   href="?section=agenda-institucional">
                    <i class="fas fa-calendar-alt"></i>
                    Agenda Institucional
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item mt-3">
                <hr style="border-color: rgba(255,255,255,0.2);">
            </li>
            
            <?php if (isAdmin()): ?>
            <li class="nav-item">
                <a class="nav-link" href="admin/dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    Panel Admin
                </a>
            </li>
            <?php endif; ?>
            
            <li class="nav-item">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i>
                    Volver al Inicio
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link" href="auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    Cerrar Sesión
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="profile-main" id="main">
        <!-- Topbar -->
        <div class="profile-topbar">
            <div class="d-flex align-items-center">
                <button class="toggle-sidebar me-3" id="toggleSidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0">
                    <?php
                    $sectionTitles = [
                        'vista-previa' => 'Vista Previa del Perfil',
                        'mi-informacion' => 'Mi Información',
                        'perfil-medico' => 'Perfil Médico',
                        'mis-citas' => 'Mis Citas',
                        'mis-instituciones' => 'Mis Instituciones',
                        'agenda-institucional' => 'Agenda Institucional'
                    ];
                    echo $sectionTitles[$section] ?? 'Mi Perfil';
                    ?>
                </h5>
            </div>
            
            <div class="d-flex align-items-center">
                <span class="text-muted">
                    <i class="fas fa-clock me-2"></i>
                    <?php echo date('d/m/Y H:i'); ?>
                </span>
            </div>
        </div>

        <!-- Content Area -->
        <div class="container-fluid p-4">
            <?php
            // Incluir la sección correspondiente
            $sectionFile = __DIR__ . "/perfil/{$section}.php";
            
            if (file_exists($sectionFile)) {
                // Pasar variables necesarias al archivo incluido
                include $sectionFile;
            } else {
                ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Sección no disponible: <?php echo htmlspecialchars($section); ?>
                </div>
                <?php
            }
            ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle sidebar
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('main').classList.toggle('expanded');
        });

        // Toast notifications
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0 position-fixed bottom-0 end-0 m-3`;
            toast.style.zIndex = '9999';
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            const bsToast = new bootstrap.Toast(toast, {
                autohide: true,
                delay: 3000
            });
            bsToast.show();
            
            toast.addEventListener('hidden.bs.toast', function() {
                document.body.removeChild(toast);
            });
        }

        // Auto-collapse sidebar on mobile
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }
    </script>
</body>
</html>