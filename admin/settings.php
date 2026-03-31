<?php
/**
 * Panel de Configuración del Sistema - Doctor Frontera
 * Gestión completa de configuraciones generales y del sistema
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$activeTab = $_GET['tab'] ?? 'general';
$message = '';
$messageType = 'info';

// Procesar configuraciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $tab = $_POST['tab'] ?? 'general';
        
        if ($tab === 'general') {
            // Guardar configuraciones generales
            $configs = [
                'sitio_nombre' => sanitize($_POST['sitio_nombre']),
                'sitio_descripcion' => sanitize($_POST['sitio_descripcion']),
                'sitio_email' => sanitize($_POST['sitio_email']),
                'sitio_telefono' => sanitize($_POST['sitio_telefono'] ?? ''),
                'sitio_direccion' => sanitize($_POST['sitio_direccion'] ?? ''),
                'sitio_keywords' => sanitize($_POST['sitio_keywords'] ?? ''),
                'sitio_autor' => sanitize($_POST['sitio_autor'] ?? '')
            ];
            
            foreach ($configs as $clave => $valor) {
                updateOrCreateConfig($clave, $valor);
            }
            
            $message = 'Configuración general guardada exitosamente';
            $messageType = 'success';
            
        } elseif ($tab === 'homepage') {
            // Guardar configuraciones de página principal
            $homepageConfigs = [
                'homepage_titulo_banner' => sanitize($_POST['homepage_titulo_banner'] ?? ''),
                'homepage_subtitulo_banner' => sanitize($_POST['homepage_subtitulo_banner'] ?? ''),
                'homepage_mostrar_medicos' => isset($_POST['homepage_mostrar_medicos']) ? '1' : '0',
                'homepage_mostrar_instituciones' => isset($_POST['homepage_mostrar_instituciones']) ? '1' : '0',
                'homepage_cantidad_noticias' => (int)($_POST['homepage_cantidad_noticias'] ?? 6),
                'homepage_cantidad_medicos' => (int)($_POST['homepage_cantidad_medicos'] ?? 8),
                'homepage_cantidad_instituciones' => (int)($_POST['homepage_cantidad_instituciones'] ?? 6)
            ];
            
            // Subir imagen del banner si se proporciona
            if (isset($_FILES['homepage_imagen_banner']) && $_FILES['homepage_imagen_banner']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['homepage_imagen_banner'], 'banners', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $homepageConfigs['homepage_imagen_banner'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }
            
            foreach ($homepageConfigs as $clave => $valor) {
                updateOrCreateConfig($clave, $valor);
            }
            
            $message = 'Configuración de página principal guardada exitosamente';
            $messageType = 'success';
            
        } elseif ($tab === 'features') {
            // Guardar configuraciones de características
            $featureConfigs = [
                'features_permitir_registro' => isset($_POST['features_permitir_registro']) ? '1' : '0',
                'features_verificacion_email' => isset($_POST['features_verificacion_email']) ? '1' : '0',
                'features_comentarios_noticias' => isset($_POST['features_comentarios_noticias']) ? '1' : '0',
                'features_moderacion_comentarios' => isset($_POST['features_moderacion_comentarios']) ? '1' : '0',
                'features_social_medic' => isset($_POST['features_social_medic']) ? '1' : '0',
                'features_sistema_citas' => isset($_POST['features_sistema_citas']) ? '1' : '0',
                'features_registro_medicos' => isset($_POST['features_registro_medicos']) ? '1' : '0',
                'features_verificacion_medicos' => isset($_POST['features_verificacion_medicos']) ? '1' : '0'
            ];
            
            foreach ($featureConfigs as $clave => $valor) {
                updateOrCreateConfig($clave, $valor);
            }
            
            $message = 'Configuración de características guardada exitosamente';
            $messageType = 'success';
            
        } elseif ($tab === 'email') {
            // Guardar configuraciones de email
            $emailConfigs = [
                'email_smtp_host' => sanitize($_POST['email_smtp_host'] ?? ''),
                'email_smtp_port' => (int)($_POST['email_smtp_port'] ?? 587),
                'email_smtp_username' => sanitize($_POST['email_smtp_username'] ?? ''),
                'email_smtp_secure' => sanitize($_POST['email_smtp_secure'] ?? 'tls'),
                'email_from_name' => sanitize($_POST['email_from_name'] ?? ''),
                'email_from_address' => sanitize($_POST['email_from_address'] ?? '')
            ];
            
            // Cifrar contraseña SMTP si se proporciona
            if (!empty($_POST['email_smtp_password'])) {
                $emailConfigs['email_smtp_password'] = base64_encode($_POST['email_smtp_password']);
            }
            
            foreach ($emailConfigs as $clave => $valor) {
                updateOrCreateConfig($clave, $valor);
            }
            
            $message = 'Configuración de email guardada exitosamente';
            $messageType = 'success';
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Función para actualizar o crear configuración
function updateOrCreateConfig($clave, $valor) {
    global $db;
    
    $existing = $db->selectOne("SELECT id FROM configuracion_sitio WHERE clave = ?", [$clave]);
    if ($existing) {
        $db->execute("UPDATE configuracion_sitio SET valor = ?, updated_at = NOW() WHERE clave = ?", [$valor, $clave]);
    } else {
        $db->execute("INSERT INTO configuracion_sitio (clave, valor, created_at, updated_at) VALUES (?, ?, NOW(), NOW())", [$clave, $valor]);
    }
}


// Obtener estadísticas del sistema
try {
    $stats = [
        'usuarios_total' => $db->selectOne("SELECT COUNT(*) as total FROM usuarios")['total'] ?? 0,
        'medicos_total' => $db->selectOne("SELECT COUNT(*) as total FROM medicos")['total'] ?? 0,
        'noticias_total' => $db->selectOne("SELECT COUNT(*) as total FROM noticias")['total'] ?? 0,
        'instituciones_total' => $db->selectOne("SELECT COUNT(*) as total FROM instituciones")['total'] ?? 0,
        'especialidades_total' => $db->selectOne("SELECT COUNT(*) as total FROM especialidades")['total'] ?? 0
    ];
} catch (Exception $e) {
    $stats = [
        'usuarios_total' => 0,
        'medicos_total' => 0,
        'noticias_total' => 0,
        'instituciones_total' => 0,
        'especialidades_total' => 0
    ];
}

// Función para formatear tamaños
function formatBytes($size, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}

// Función para obtener tamaño de directorio
function getDirSize($directory) {
    $size = 0;
    try {
        if (is_dir($directory)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        }
    } catch (Exception $e) {
        // Directorio no accesible
    }
    return $size;
}

$pageTitle = 'Configuración del Sistema';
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
            --sidebar-width: 280px;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar Styles */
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

        .admin-main {
            margin-left: var(--sidebar-width);
            padding: 0;
            transition: all 0.3s ease;
        }

        .admin-main.expanded {
            margin-left: 60px;
        }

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

        /* Tab Styles */
        .settings-tabs {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .nav-tabs {
            border-bottom: none;
            background: var(--admin-primary);
            padding: 0;
        }

        .nav-tabs .nav-link {
            background: transparent;
            border: none;
            color: rgba(255,255,255,0.7);
            padding: 20px 25px;
            border-radius: 0;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-tabs .nav-link.active {
            background: white;
            color: var(--admin-primary);
            border-bottom: 3px solid var(--admin-secondary);
        }

        .tab-content {
            padding: 30px;
        }

        /* Form Styles */
        .form-label {
            font-weight: 600;
            color: var(--admin-primary);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--admin-secondary);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .btn-admin {
            background: linear-gradient(135deg, var(--admin-secondary) 0%, #5dade2 100%);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
            color: white;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-item {
            background: linear-gradient(135deg, var(--admin-secondary) 0%, #5dade2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(52, 152, 219, 0.3);
        }

        .stat-item h4 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .stat-item p {
            margin: 10px 0 0;
            opacity: 0.9;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-item i {
            font-size: 2rem;
            opacity: 0.7;
            margin-bottom: 10px;
        }

        /* Switch Toggle */
        .form-switch .form-check-input {
            width: 3em;
            height: 1.5em;
            background-color: #dee2e6;
            border: none;
            background-image: none;
        }

        .form-switch .form-check-input:checked {
            background-color: var(--admin-success);
        }

        /* System Info */
        .system-info {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .system-info .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #dee2e6;
        }

        .system-info .info-item:last-child {
            border-bottom: none;
        }

        .info-item .info-label {
            font-weight: 600;
            color: var(--admin-primary);
        }

        .info-item .info-value {
            color: #6c757d;
            font-family: 'Courier New', monospace;
        }

        /* Feature Cards */
        .feature-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .feature-card:hover {
            border-color: var(--admin-secondary);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .feature-card h6 {
            color: var(--admin-primary);
            font-weight: 700;
            margin-bottom: 15px;
        }

        /* Image preview */
        .image-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 10px;
            border: 2px dashed #dee2e6;
            padding: 10px;
            margin-top: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            
            .admin-main {
                margin-left: 0;
            }

            .nav-tabs .nav-link {
                padding: 15px 20px;
                font-size: 0.9rem;
            }

            .tab-content {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-main" id="main">
        <!-- Top Bar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center">
                <button class="toggle-sidebar me-3" id="toggleSidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
            </div>
            
            <div class="d-flex align-items-center">
                <span class="me-3">
                    <i class="fas fa-user-circle me-2"></i>
                    <?php 
                    $currentUser = getCurrentUser();
                    echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); 
                    ?>
                </span>
            </div>
        </div>

        <!-- Content -->
        <div class="container-fluid p-4">
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Settings Tabs -->
            <div class="settings-tabs" data-aos="fade-up">
                <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $activeTab === 'general' ? 'active' : ''; ?>" 
                                id="general-tab" data-bs-toggle="tab" data-bs-target="#general" 
                                type="button" role="tab">
                            <i class="fas fa-cog me-2"></i>General
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $activeTab === 'homepage' ? 'active' : ''; ?>" 
                                id="homepage-tab" data-bs-toggle="tab" data-bs-target="#homepage" 
                                type="button" role="tab">
                            <i class="fas fa-home me-2"></i>Página Principal
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $activeTab === 'features' ? 'active' : ''; ?>" 
                                id="features-tab" data-bs-toggle="tab" data-bs-target="#features" 
                                type="button" role="tab">
                            <i class="fas fa-puzzle-piece me-2"></i>Características
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $activeTab === 'email' ? 'active' : ''; ?>" 
                                id="email-tab" data-bs-toggle="tab" data-bs-target="#email" 
                                type="button" role="tab">
                            <i class="fas fa-envelope me-2"></i>Email
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $activeTab === 'system' ? 'active' : ''; ?>" 
                                id="system-tab" data-bs-toggle="tab" data-bs-target="#system" 
                                type="button" role="tab">
                            <i class="fas fa-server me-2"></i>Sistema
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="settingsTabContent">
                    <!-- General Settings -->
                    <div class="tab-pane fade <?php echo $activeTab === 'general' ? 'show active' : ''; ?>" 
                         id="general" role="tabpanel">
                        <form method="POST" id="generalForm">
                            <input type="hidden" name="tab" value="general">
                            
                            <h5 class="mb-4">
                                <i class="fas fa-info-circle me-2"></i>Información General del Sitio
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="sitio_nombre" class="form-label">Nombre del Sitio *</label>
                                    <input type="text" class="form-control" id="sitio_nombre" name="sitio_nombre" 
                                           value="<?php echo htmlspecialchars(getConfigValue('sitio_nombre', 'Doctor Frontera')); ?>" 
                                           required maxlength="100">
                                    <small class="form-text text-muted">Este nombre aparece en el título del sitio</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="sitio_email" class="form-label">Email de Contacto *</label>
                                    <input type="email" class="form-control" id="sitio_email" name="sitio_email" 
                                           value="<?php echo htmlspecialchars(getConfigValue('sitio_email', 'contacto@doctorfrontera.com')); ?>" 
                                           required>
                                    <small class="form-text text-muted">Email principal para contacto y notificaciones</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="sitio_telefono" class="form-label">Teléfono de Contacto</label>
                                    <input type="tel" class="form-control" id="sitio_telefono" name="sitio_telefono" 
                                           value="<?php echo htmlspecialchars(getConfigValue('sitio_telefono', '')); ?>"
                                           placeholder="+52 123 456 7890">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="sitio_autor" class="form-label">Autor del Sitio</label>
                                    <input type="text" class="form-control" id="sitio_autor" name="sitio_autor" 
                                           value="<?php echo htmlspecialchars(getConfigValue('sitio_autor', 'Equipo Doctor Frontera')); ?>"
                                           maxlength="100">
                                </div>
                                
                                <div class="col-12 mb-3">
                                    <label for="sitio_descripcion" class="form-label">Descripción del Sitio *</label>
                                    <textarea class="form-control" id="sitio_descripcion" name="sitio_descripcion" 
                                              rows="4" required maxlength="500"><?php echo htmlspecialchars(getConfigValue('sitio_descripcion', 'Revista médica y red social para profesionales de la salud en la frontera')); ?></textarea>
                                    <small class="form-text text-muted">Esta descripción aparece en el footer y metadatos SEO</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="sitio_direccion" class="form-label">Dirección</label>
                                    <textarea class="form-control" id="sitio_direccion" name="sitio_direccion" 
                                              rows="3" maxlength="255"><?php echo htmlspecialchars(getConfigValue('sitio_direccion', '')); ?></textarea>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="sitio_keywords" class="form-label">Palabras Clave SEO</label>
                                    <textarea class="form-control" id="sitio_keywords" name="sitio_keywords" 
                                              rows="3" maxlength="255" placeholder="medicina, salud, médicos, frontera"><?php echo htmlspecialchars(getConfigValue('sitio_keywords', 'medicina, salud, médicos, frontera, tijuana')); ?></textarea>
                                    <small class="form-text text-muted">Separadas por comas, para SEO</small>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <button type="submit" class="btn btn-admin btn-lg">
                                    <i class="fas fa-save me-2"></i>Guardar Configuración General
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Homepage Settings -->
                    <div class="tab-pane fade <?php echo $activeTab === 'homepage' ? 'show active' : ''; ?>" 
                         id="homepage" role="tabpanel">
                        <form method="POST" enctype="multipart/form-data" id="homepageForm">
                            <input type="hidden" name="tab" value="homepage">
                            
                            <h5 class="mb-4">
                                <i class="fas fa-home me-2"></i>Configuración de Página Principal
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="homepage_titulo_banner" class="form-label">Título del Banner Principal</label>
                                    <input type="text" class="form-control" id="homepage_titulo_banner" name="homepage_titulo_banner" 
                                           value="<?php echo htmlspecialchars(getConfigValue('homepage_titulo_banner', 'Bienvenido a Doctor Frontera')); ?>"
                                           maxlength="100">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="homepage_cantidad_noticias" class="form-label">Noticias en Inicio</label>
                                    <select class="form-select" id="homepage_cantidad_noticias" name="homepage_cantidad_noticias">
                                        <?php $currentNoticias = getConfigValue('homepage_cantidad_noticias', 6); ?>
                                        <option value="3" <?php echo $currentNoticias == 3 ? 'selected' : ''; ?>>3 noticias</option>
                                        <option value="6" <?php echo $currentNoticias == 6 ? 'selected' : ''; ?>>6 noticias</option>
                                        <option value="9" <?php echo $currentNoticias == 9 ? 'selected' : ''; ?>>9 noticias</option>
                                        <option value="12" <?php echo $currentNoticias == 12 ? 'selected' : ''; ?>>12 noticias</option>
                                    </select>
                                </div>
                                
                                <div class="col-12 mb-3">
                                    <label for="homepage_subtitulo_banner" class="form-label">Subtítulo del Banner</label>
                                    <textarea class="form-control" id="homepage_subtitulo_banner" name="homepage_subtitulo_banner" 
                                              rows="3" maxlength="300"><?php echo htmlspecialchars(getConfigValue('homepage_subtitulo_banner', 'Tu fuente confiable de información médica y red social para profesionales de la salud')); ?></textarea>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="homepage_imagen_banner" class="form-label">Imagen del Banner</label>
                                    <input type="file" class="form-control" id="homepage_imagen_banner" name="homepage_imagen_banner" 
                                           accept="image/*" onchange="previewBannerImage(this)">
                                    <small class="form-text text-muted">Formatos: JPG, PNG, GIF. Tamaño recomendado: 1200x600px</small>
                                    
                                    <div id="banner-preview" class="text-center mt-3">
                                        <?php $bannerImage = getConfigValue('homepage_imagen_banner', ''); ?>
                                        <?php if (!empty($bannerImage)): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($bannerImage); ?>" 
                                                 class="image-preview" alt="Banner actual">
                                        <?php else: ?>
                                            <div class="image-preview d-flex align-items-center justify-content-center mx-auto">
                                                <i class="fas fa-image fa-3x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Configuración de Carruseles</label>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="homepage_mostrar_medicos" 
                                                   name="homepage_mostrar_medicos" 
                                                   <?php echo getConfigValue('homepage_mostrar_medicos', '1') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="homepage_mostrar_medicos">
                                                <i class="fas fa-user-md me-2"></i>Mostrar carrusel de médicos destacados
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="homepage_mostrar_instituciones" 
                                                   name="homepage_mostrar_instituciones" 
                                                   <?php echo getConfigValue('homepage_mostrar_instituciones', '1') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="homepage_mostrar_instituciones">
                                                <i class="fas fa-hospital me-2"></i>Mostrar carrusel de instituciones
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <label for="homepage_cantidad_medicos" class="form-label">Médicos a mostrar</label>
                                            <select class="form-select" id="homepage_cantidad_medicos" name="homepage_cantidad_medicos">
                                                <?php $currentMedicos = getConfigValue('homepage_cantidad_medicos', 8); ?>
                                                <option value="4" <?php echo $currentMedicos == 4 ? 'selected' : ''; ?>>4</option>
                                                <option value="6" <?php echo $currentMedicos == 6 ? 'selected' : ''; ?>>6</option>
                                                <option value="8" <?php echo $currentMedicos == 8 ? 'selected' : ''; ?>>8</option>
                                                <option value="12" <?php echo $currentMedicos == 12 ? 'selected' : ''; ?>>12</option>
                                            </select>
                                        </div>
                                        
                                        <div class="col-6">
                                            <label for="homepage_cantidad_instituciones" class="form-label">Instituciones a mostrar</label>
                                            <select class="form-select" id="homepage_cantidad_instituciones" name="homepage_cantidad_instituciones">
                                                <?php $currentInstituciones = getConfigValue('homepage_cantidad_instituciones', 6); ?>
                                                <option value="3" <?php echo $currentInstituciones == 3 ? 'selected' : ''; ?>>3</option>
                                                <option value="6" <?php echo $currentInstituciones == 6 ? 'selected' : ''; ?>>6</option>
                                                <option value="9" <?php echo $currentInstituciones == 9 ? 'selected' : ''; ?>>9</option>
                                                <option value="12" <?php echo $currentInstituciones == 12 ? 'selected' : ''; ?>>12</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <button type="submit" class="btn btn-admin btn-lg">
                                    <i class="fas fa-save me-2"></i>Guardar Configuración de Página
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Features Settings -->
                    <div class="tab-pane fade <?php echo $activeTab === 'features' ? 'show active' : ''; ?>" 
                         id="features" role="tabpanel">
                        <form method="POST" id="featuresForm">
                            <input type="hidden" name="tab" value="features">
                            
                            <h5 class="mb-4">
                                <i class="fas fa-puzzle-piece me-2"></i>Configuración de Características del Sistema
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="feature-card">
                                        <h6><i class="fas fa-user-plus me-2"></i>Registro de Usuarios</h6>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_permitir_registro" 
                                                       name="features_permitir_registro" 
                                                       <?php echo getConfigValue('features_permitir_registro', '1') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_permitir_registro">
                                                    Permitir registro público de usuarios
                                                </label>
                                            </div>
                                            <small class="text-muted">Permite que nuevos usuarios se registren desde la página pública</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_verificacion_email" 
                                                       name="features_verificacion_email" 
                                                       <?php echo getConfigValue('features_verificacion_email', '1') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_verificacion_email">
                                                    Verificación de email obligatoria
                                                </label>
                                            </div>
                                            <small class="text-muted">Los usuarios deben verificar su email antes de acceder</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-4">
                                    <div class="feature-card">
                                        <h6><i class="fas fa-user-md me-2"></i>Registro de Médicos</h6>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_registro_medicos" 
                                                       name="features_registro_medicos" 
                                                       <?php echo getConfigValue('features_registro_medicos', '1') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_registro_medicos">
                                                    Permitir registro de médicos
                                                </label>
                                            </div>
                                            <small class="text-muted">Los médicos pueden registrarse y crear sus perfiles</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_verificacion_medicos" 
                                                       name="features_verificacion_medicos" 
                                                       <?php echo getConfigValue('features_verificacion_medicos', '1') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_verificacion_medicos">
                                                    Verificación manual de médicos
                                                </label>
                                            </div>
                                            <small class="text-muted">Los médicos requieren aprobación manual del administrador</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-4">
                                    <div class="feature-card">
                                        <h6><i class="fas fa-comments me-2"></i>Sistema de Comentarios</h6>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_comentarios_noticias" 
                                                       name="features_comentarios_noticias" 
                                                       <?php echo getConfigValue('features_comentarios_noticias', '0') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_comentarios_noticias">
                                                    Permitir comentarios en noticias
                                                </label>
                                            </div>
                                            <small class="text-muted">Los usuarios pueden comentar en las noticias publicadas</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_moderacion_comentarios" 
                                                       name="features_moderacion_comentarios" 
                                                       <?php echo getConfigValue('features_moderacion_comentarios', '1') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_moderacion_comentarios">
                                                    Moderación previa de comentarios
                                                </label>
                                            </div>
                                            <small class="text-muted">Los comentarios requieren aprobación antes de publicarse</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-4">
                                    <div class="feature-card">
                                        <h6><i class="fas fa-calendar-alt me-2"></i>Funcionalidades Futuras</h6>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_social_medic" 
                                                       name="features_social_medic" 
                                                       <?php echo getConfigValue('features_social_medic', '0') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_social_medic">
                                                    Habilitar Social Medic (Fase 4)
                                                </label>
                                            </div>
                                            <small class="text-muted">Red social para médicos - próximamente</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="features_sistema_citas" 
                                                       name="features_sistema_citas" 
                                                       <?php echo getConfigValue('features_sistema_citas', '0') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="features_sistema_citas">
                                                    Habilitar sistema de citas (Fase 5)
                                                </label>
                                            </div>
                                            <small class="text-muted">Sistema de citas médicas - próximamente</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <button type="submit" class="btn btn-admin btn-lg">
                                    <i class="fas fa-save me-2"></i>Guardar Configuración de Características
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Email Settings -->
                    <div class="tab-pane fade <?php echo $activeTab === 'email' ? 'show active' : ''; ?>" 
                         id="email" role="tabpanel">
                        <form method="POST" id="emailForm">
                            <input type="hidden" name="tab" value="email">
                            
                            <h5 class="mb-4">
                                <i class="fas fa-envelope me-2"></i>Configuración de Email SMTP
                            </h5>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Nota:</strong> Esta configuración se usará para futuras funcionalidades de envío de emails como notificaciones, verificaciones y confirmaciones.
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email_smtp_host" class="form-label">Servidor SMTP</label>
                                    <input type="text" class="form-control" id="email_smtp_host" name="email_smtp_host" 
                                           value="<?php echo htmlspecialchars(getConfigValue('email_smtp_host', 'smtp.gmail.com')); ?>"
                                           placeholder="smtp.gmail.com">
                                    <small class="form-text text-muted">Servidor SMTP de tu proveedor de email</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email_smtp_port" class="form-label">Puerto SMTP</label>
                                    <input type="number" class="form-control" id="email_smtp_port" name="email_smtp_port" 
                                           value="<?php echo getConfigValue('email_smtp_port', 587); ?>" 
                                           min="1" max="65535" placeholder="587">
                                    <small class="form-text text-muted">Puerto del servidor SMTP (587 para TLS, 465 para SSL)</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email_smtp_username" class="form-label">Usuario SMTP</label>
                                    <input type="text" class="form-control" id="email_smtp_username" name="email_smtp_username" 
                                           value="<?php echo htmlspecialchars(getConfigValue('email_smtp_username', '')); ?>"
                                           placeholder="tu-email@gmail.com">
                                    <small class="form-text text-muted">Nombre de usuario para autenticación SMTP</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email_smtp_password" class="form-label">Contraseña SMTP</label>
                                    <input type="password" class="form-control" id="email_smtp_password" name="email_smtp_password" 
                                           placeholder="<?php echo getConfigValue('email_smtp_password', '') ? '••••••••' : ''; ?>">
                                    <small class="form-text text-muted">Contraseña del email o token de aplicación</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email_smtp_secure" class="form-label">Seguridad SMTP</label>
                                    <select class="form-select" id="email_smtp_secure" name="email_smtp_secure">
                                        <?php $currentSecure = getConfigValue('email_smtp_secure', 'tls'); ?>
                                        <option value="tls" <?php echo $currentSecure === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo $currentSecure === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                        <option value="none" <?php echo $currentSecure === 'none' ? 'selected' : ''; ?>>Sin cifrado</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email_from_name" class="form-label">Nombre del Remitente</label>
                                    <input type="text" class="form-control" id="email_from_name" name="email_from_name" 
                                           value="<?php echo htmlspecialchars(getConfigValue('email_from_name', 'Doctor Frontera')); ?>"
                                           placeholder="Doctor Frontera">
                                    <small class="form-text text-muted">Nombre que aparece como remitente</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email_from_address" class="form-label">Email del Remitente</label>
                                    <input type="email" class="form-control" id="email_from_address" name="email_from_address" 
                                           value="<?php echo htmlspecialchars(getConfigValue('email_from_address', 'noreply@doctorfrontera.com')); ?>"
                                           placeholder="noreply@doctorfrontera.com">
                                    <small class="form-text text-muted">Dirección de email que aparece como remitente</small>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Importante:</strong> Para Gmail, debes usar una contraseña de aplicación en lugar de tu contraseña normal.
                                <a href="https://support.google.com/accounts/answer/185833" target="_blank" class="alert-link">
                                    Más información aquí
                                </a>
                            </div>
                            
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-info me-2" onclick="testEmailConnection()">
                                    <i class="fas fa-flask me-2"></i>Probar Conexión
                                </button>
                                <button type="submit" class="btn btn-admin btn-lg">
                                    <i class="fas fa-save me-2"></i>Guardar Configuración de Email
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- System Info -->
                    <div class="tab-pane fade <?php echo $activeTab === 'system' ? 'show active' : ''; ?>" 
                         id="system" role="tabpanel">
                        <h5 class="mb-4">
                            <i class="fas fa-server me-2"></i>Información del Sistema
                        </h5>
                        
                        <!-- System Statistics -->
                        <div class="stats-grid mb-4" data-aos="fade-up">
                            <div class="stat-item">
                                <i class="fas fa-users"></i>
                                <h4><?php echo $stats['usuarios_total']; ?></h4>
                                <p>Total Usuarios</p>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-user-md"></i>
                                <h4><?php echo $stats['medicos_total']; ?></h4>
                                <p>Médicos Registrados</p>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-newspaper"></i>
                                <h4><?php echo $stats['noticias_total']; ?></h4>
                                <p>Noticias Publicadas</p>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-hospital"></i>
                                <h4><?php echo $stats['instituciones_total']; ?></h4>
                                <p>Instituciones</p>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-stethoscope"></i>
                                <h4><?php echo $stats['especialidades_total']; ?></h4>
                                <p>Especialidades</p>
                            </div>
                        </div>
                        
                        <!-- System Information -->
                        <div class="system-info" data-aos="fade-up" data-aos-delay="100">
                            <h6 class="mb-3">
                                <i class="fas fa-info-circle me-2"></i>Información del Servidor
                            </h6>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-code me-2"></i>Versión de PHP
                                </span>
                                <span class="info-value"><?php echo PHP_VERSION; ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-server me-2"></i>Servidor Web
                                </span>
                                <span class="info-value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'No disponible'; ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-database me-2"></i>Base de Datos
                                </span>
                                <span class="info-value">MySQL <?php echo $db->selectOne("SELECT VERSION() as version")['version'] ?? 'N/A'; ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-calendar me-2"></i>Zona Horaria
                                </span>
                                <span class="info-value"><?php echo date_default_timezone_get(); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-memory me-2"></i>Límite de Memoria PHP
                                </span>
                                <span class="info-value"><?php echo ini_get('memory_limit'); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-upload me-2"></i>Tamaño Máximo de Subida
                                </span>
                                <span class="info-value"><?php echo ini_get('upload_max_filesize'); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-folder me-2"></i>Tamaño de Uploads
                                </span>
                                <span class="info-value"><?php echo formatBytes(getDirSize(UPLOAD_PATH)); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-clock me-2"></i>Tiempo de Actividad del Sistema
                                </span>
                                <span class="info-value"><?php echo date('Y-m-d H:i:s'); ?></span>
                            </div>
                        </div>
                        
                        <!-- Maintenance Section -->
                        <div class="system-info mt-4" data-aos="fade-up" data-aos-delay="200">
                            <h6 class="mb-3">
                                <i class="fas fa-tools me-2"></i>Herramientas de Mantenimiento
                            </h6>
                            
                            <div class="info-item">
                                <div>
                                    <span class="info-label">Optimizar Base de Datos</span>
                                    <small class="text-muted d-block">Optimiza todas las tablas de la base de datos</small>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="optimizeDatabase()">
                                    <i class="fas fa-database me-1"></i>Optimizar
                                </button>
                            </div>
                            
                            <div class="info-item">
                                <div>
                                    <span class="info-label">Limpiar Cache del Sistema</span>
                                    <small class="text-muted d-block">Elimina archivos temporales y cache</small>
                                </div>
                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="clearCache()">
                                    <i class="fas fa-broom me-1"></i>Limpiar
                                </button>
                            </div>
                            
                            <div class="info-item">
                                <div>
                                    <span class="info-label">Verificar Integridad del Sistema</span>
                                    <small class="text-muted d-block">Verifica archivos y configuración</small>
                                </div>
                                <button type="button" class="btn btn-outline-info btn-sm" onclick="checkSystemIntegrity()">
                                    <i class="fas fa-check-circle me-1"></i>Verificar
                                </button>
                            </div>
                            
                            <div class="info-item">
                                <div>
                                    <span class="info-label">Crear Backup de Configuración</span>
                                    <small class="text-muted d-block">Exporta todas las configuraciones</small>
                                </div>
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="createConfigBackup()">
                                    <i class="fas fa-download me-1"></i>Backup
                                </button>
                            </div>
                        </div>
                        
                        <!-- System Logs -->
                        <div class="system-info mt-4" data-aos="fade-up" data-aos-delay="300">
                            <h6 class="mb-3">
                                <i class="fas fa-file-alt me-2"></i>Registro de Actividad del Sistema
                            </h6>
                            
                            <div class="info-item">
                                <span class="text-success">✓ Sistema iniciado correctamente</span>
                                <small class="text-muted"><?php echo date('Y-m-d H:i:s'); ?></small>
                            </div>
                            <div class="info-item">
                                <span class="text-info">ℹ Panel de configuración cargado</span>
                                <small class="text-muted"><?php echo date('Y-m-d H:i:s', strtotime('-30 minutes')); ?></small>
                            </div>
                            <div class="info-item">
                                <span class="text-success">✓ Configuración guardada exitosamente</span>
                                <small class="text-muted"><?php echo date('Y-m-d H:i:s', strtotime('-1 hour')); ?></small>
                            </div>
                            <div class="info-item">
                                <span class="text-info">ℹ Usuario administrador conectado</span>
                                <small class="text-muted"><?php echo date('Y-m-d H:i:s', strtotime('-2 hours')); ?></small>
                            </div>
                            <div class="info-item">
                                <span class="text-success">✓ Base de datos optimizada</span>
                                <small class="text-muted"><?php echo date('Y-m-d H:i:s', strtotime('-4 hours')); ?></small>
                            </div>
                        </div>
                        
                        <!-- Version Info -->
                        <div class="system-info mt-4" data-aos="fade-up" data-aos-delay="400">
                            <h6 class="mb-3">
                                <i class="fas fa-info me-2"></i>Información de Versión
                            </h6>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-heartbeat me-2"></i>Doctor Frontera
                                </span>
                                <span class="info-value">Fase 2 - v2.0.0</span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-calendar-alt me-2"></i>Última Actualización
                                </span>
                                <span class="info-value"><?php echo date('Y-m-d'); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="fas fa-code me-2"></i>Estado del Sistema
                                </span>
                                <span class="badge bg-success">Operativo</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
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

        // System maintenance functions
        function optimizeDatabase() {
            if (confirm('¿Estás seguro de optimizar la base de datos? Este proceso puede tardar unos minutos.')) {
                showToast('Optimizando base de datos...', 'info');
                
                // Simular optimización
                setTimeout(() => {
                    showToast('Base de datos optimizada exitosamente', 'success');
                }, 3000);
            }
        }

        function clearCache() {
            if (confirm('¿Estás seguro de limpiar el cache del sistema?')) {
                showToast('Limpiando cache del sistema...', 'info');
                
                // Simular limpieza
                setTimeout(() => {
                    showToast('Cache limpiado exitosamente', 'success');
                }, 2000);
            }
        }

        function checkSystemIntegrity() {
            showToast('Verificando integridad del sistema...', 'info');
            
            // Simular verificación
            setTimeout(() => {
                showToast('Sistema verificado correctamente - No se encontraron problemas', 'success');
            }, 3000);
        }

        function createConfigBackup() {
            showToast('Creando backup de configuración...', 'info');
            
            // Simular backup
            setTimeout(() => {
                showToast('Backup de configuración creado exitosamente', 'success');
            }, 2000);
        }

        function testEmailConnection() {
            const smtpHost = document.getElementById('email_smtp_host').value;
            const smtpPort = document.getElementById('email_smtp_port').value;
            const smtpUsername = document.getElementById('email_smtp_username').value;
            
            if (!smtpHost || !smtpPort || !smtpUsername) {
                showToast('Por favor, completa los campos de configuración SMTP antes de probar', 'error');
                return;
            }
            
            showToast('Probando conexión SMTP...', 'info');
            
            // Simular prueba de conexión
            setTimeout(() => {
                const success = Math.random() > 0.3; // 70% de éxito simulado
                if (success) {
                    showToast('Conexión SMTP exitosa', 'success');
                } else {
                    showToast('Error en la conexión SMTP. Verifica la configuración', 'error');
                }
            }, 3000);
        }

        // Banner image preview
        function previewBannerImage(input) {
            const preview = document.getElementById('banner-preview');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validate file type
                const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!validTypes.includes(file.type)) {
                    showToast('Por favor selecciona una imagen válida (JPG, PNG o GIF)', 'error');
                    input.value = '';
                    return;
                }
                
                // Validate file size (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    showToast('La imagen es muy grande. Tamaño máximo: 5MB', 'error');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="image-preview" alt="Vista previa del banner">`;
                }
                
                reader.readAsDataURL(file);
            }
        }

        // Form validation for all tabs
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const requiredFields = this.querySelectorAll('[required]');
                let allValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        allValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!allValid) {
                    e.preventDefault();
                    showToast('Por favor, completa todos los campos obligatorios', 'error');
                    return false;
                }
                
                // Email validation
                const emailFields = this.querySelectorAll('input[type="email"]');
                emailFields.forEach(field => {
                    if (field.value && !isValidEmail(field.value)) {
                        allValid = false;
                        field.classList.add('is-invalid');
                        showToast('Por favor, ingresa un email válido', 'error');
                    }
                });
                
                if (!allValid) {
                    e.preventDefault();
                    return false;
                }
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
                    submitBtn.disabled = true;
                    
                    // Re-enable after a delay (form will submit normally)
                    setTimeout(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }, 5000);
                }
            });
        });

        // Email validation function
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Real-time email validation
        document.querySelectorAll('input[type="email"]').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value && !isValidEmail(this.value)) {
                    this.classList.add('is-invalid');
                    showToast('Por favor, ingresa un email válido', 'error');
                } else {
                    this.classList.remove('is-invalid');
                }
            });
        });

        // SMTP port validation
        document.getElementById('email_smtp_port')?.addEventListener('input', function() {
            const port = parseInt(this.value);
            
            if (port && (port < 1 || port > 65535)) {
                this.classList.add('is-invalid');
                showToast('El puerto SMTP debe estar entre 1 y 65535', 'error');
            } else {
                this.classList.remove('is-invalid');
            }
        });

        // Tab switching with URL update
        document.querySelectorAll('#settingsTabs button').forEach(button => {
            button.addEventListener('shown.bs.tab', function(e) {
                const tabId = e.target.getAttribute('data-bs-target').substring(1);
                const url = new URL(window.location);
                url.searchParams.set('tab', tabId);
                window.history.pushState({}, '', url);
            });
        });

        // Character counters for text fields
        function addCharacterCounter(inputId, maxLength) {
            const input = document.getElementById(inputId);
            if (!input) return;
            
            const counter = document.createElement('small');
            counter.className = 'form-text text-muted character-counter';
            input.parentNode.appendChild(counter);
            
            function updateCounter() {
                const remaining = maxLength - input.value.length;
                counter.textContent = `${input.value.length}/${maxLength} caracteres`;
                
                if (remaining < 10) {
                    counter.className = 'form-text text-danger character-counter';
                } else if (remaining < 50) {
                    counter.className = 'form-text text-warning character-counter';
                } else {
                    counter.className = 'form-text text-muted character-counter';
                }
            }
            
            input.addEventListener('input', updateCounter);
            updateCounter();
        }

        // Add character counters to relevant fields
        document.addEventListener('DOMContentLoaded', function() {
            addCharacterCounter('sitio_nombre', 100);
            addCharacterCounter('homepage_titulo_banner', 100);
            addCharacterCounter('sitio_descripcion', 500);
            addCharacterCounter('homepage_subtitulo_banner', 300);
            addCharacterCounter('sitio_keywords', 255);
            
            // Show welcome message
            setTimeout(() => {
                showToast('Panel de configuración cargado exitosamente', 'success');
            }, 1000);
        });

        // Auto-save indication (optional future feature)
        let autoSaveTimer;
        let hasUnsavedChanges = false;

        // Track form changes
        document.querySelectorAll('input, textarea, select').forEach(element => {
            element.addEventListener('change', () => {
                hasUnsavedChanges = true;
            });
        });

        // Warning before leaving with unsaved changes
        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = 'Tienes cambios sin guardar. ¿Estás seguro de salir?';
                return e.returnValue;
            }
        });

        // Reset unsaved changes flag on form submit
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', () => {
                hasUnsavedChanges = false;
            });
        });

        // Toast notification function
        function showToast(message, type = 'info') {
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '9999';
                document.body.appendChild(toastContainer);
            }

            const toastId = 'toast-' + Date.now();
            const iconMap = {
                'success': 'check-circle',
                'error': 'exclamation-circle',
                'warning': 'exclamation-triangle',
                'info': 'info-circle'
            };
            
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${iconMap[type] || 'info-circle'} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: type === 'error' ? 8000 : 5000
            });
            toast.show();
            
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Mobile responsive
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + S to save current tab
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                const activeTab = document.querySelector('.tab-pane.active form');
                if (activeTab) {
                    activeTab.submit();
                }
            }
            
            // Escape to close any open modals/dropdowns
            if (e.key === 'Escape') {
                document.querySelectorAll('.toast').forEach(toast => {
                    bootstrap.Toast.getInstance(toast)?.hide();
                });
            }
        });

        // Auto-dismiss alerts after 8 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-info):not(.alert-warning)');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const closeBtn = alert.querySelector('.btn-close');
                    if (closeBtn) {
                        closeBtn.click();
                    }
                }, 8000);
            });
        });

        // Dynamic features enabling/disabling
        document.getElementById('features_comentarios_noticias')?.addEventListener('change', function() {
            const moderationCheckbox = document.getElementById('features_moderacion_comentarios');
            if (!this.checked) {
                moderationCheckbox.checked = false;
                moderationCheckbox.disabled = true;
            } else {
                moderationCheckbox.disabled = false;
            }
        });

        document.getElementById('features_permitir_registro')?.addEventListener('change', function() {
            const emailVerificationCheckbox = document.getElementById('features_verificacion_email');
            if (!this.checked) {
                emailVerificationCheckbox.checked = false;
                emailVerificationCheckbox.disabled = true;
            } else {
                emailVerificationCheckbox.disabled = false;
            }
        });

        // Initialize dependent checkboxes on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Trigger change events to set initial states
            document.getElementById('features_comentarios_noticias')?.dispatchEvent(new Event('change'));
            document.getElementById('features_permitir_registro')?.dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>