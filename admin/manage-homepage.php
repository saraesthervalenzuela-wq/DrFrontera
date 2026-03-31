<?php
/**
 * Gestión de Página Principal - Doctor Frontera
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$message = '';
$messageType = 'info';

// Procesar formulario SOLO cuando sea POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Actualizar configuraciones del banner
        if (isset($_POST['banner_titulo'])) {
            updateConfigValue('banner_principal_titulo', sanitize($_POST['banner_titulo']));
        }
        
        if (isset($_POST['banner_subtitulo'])) {
            updateConfigValue('banner_principal_subtitulo', sanitize($_POST['banner_subtitulo']));
        }
        
        // Subir imagen del banner si se proporciona
        if (isset($_FILES['banner_imagen']) && $_FILES['banner_imagen']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['banner_imagen'], 'banners', ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                // Eliminar imagen anterior si existe
                $imagenAnterior = getConfigValue('banner_principal_imagen');
                if (!empty($imagenAnterior)) {
                    deleteFile('banners/' . $imagenAnterior);
                }
                updateConfigValue('banner_principal_imagen', $upload['path']);
            } else {
                throw new Exception($upload['message']);
            }
        }
        
        // Subir video del banner si se proporciona
        if (isset($_FILES['banner_video']) && $_FILES['banner_video']['error'] === UPLOAD_ERR_OK) {
            // Validar tamaño (máx 50MB)
            if ($_FILES['banner_video']['size'] > 50 * 1024 * 1024) {
                throw new Exception('El video no debe superar 50MB');
            }
    
            // Usar los tipos de video definidos en config
            $upload = uploadFile($_FILES['banner_video'], 'banners', ALLOWED_VIDEO_TYPES, 50);
    
            if ($upload['success']) {
                // Eliminar video anterior si existe
                $videoAnterior = getConfigValue('banner_video');
                if (!empty($videoAnterior)) {
                    deleteFile($videoAnterior);
                }
                // IMPORTANTE: Guardar solo el path relativo, NO la URL completa
                updateConfigValue('banner_video', $upload['path']);
                $message = 'Video subido exitosamente. ';
            } else {
                throw new Exception($upload['message']);
            }
        }
        
        // Eliminar video si se solicitó
        if (isset($_POST['remove_video']) && $_POST['remove_video'] === '1') {
            $videoAnterior = getConfigValue('banner_video');
            if (!empty($videoAnterior)) {
                deleteFile('banners/' . $videoAnterior);
                updateConfigValue('banner_video', '');
                $message = 'Video eliminado exitosamente. ';
            }
        }
        
        // Configuraciones de carruseles
        updateConfigValue('mostrar_carrusel_medicos', isset($_POST['mostrar_carrusel_medicos']) ? 1 : 0, 'boolean');
        updateConfigValue('mostrar_carrusel_instituciones', isset($_POST['mostrar_carrusel_instituciones']) ? 1 : 0, 'boolean');
        updateConfigValue('numero_noticias_inicio', (int)$_POST['numero_noticias_inicio'], 'texto');
        
        // Información del sitio
        updateConfigValue('sitio_nombre', sanitize($_POST['sitio_nombre']));
        updateConfigValue('sitio_descripcion', sanitize($_POST['sitio_descripcion']));
        updateConfigValue('sitio_email', sanitize($_POST['sitio_email']));
        updateConfigValue('sitio_telefono', sanitize($_POST['sitio_telefono']));
        
        $message .= 'Configuración actualizada exitosamente';
        $messageType = 'success';
        
    } catch (Exception $e) {
        $message = 'Error al actualizar configuración: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener configuraciones actuales (FUERA del bloque POST)
$config = [
    'banner_titulo' => getConfigValue('banner_principal_titulo', 'Bienvenido a Doctor Frontera'),
    'banner_subtitulo' => getConfigValue('banner_principal_subtitulo', 'Tu fuente confiable de información médica'),
    'banner_imagen' => getConfigValue('banner_principal_imagen', ''),
    'banner_video' => getConfigValue('banner_video', ''),
    'mostrar_carrusel_medicos' => getConfigValue('mostrar_carrusel_medicos', true),
    'mostrar_carrusel_instituciones' => getConfigValue('mostrar_carrusel_instituciones', true),
    'numero_noticias_inicio' => getConfigValue('numero_noticias_inicio', 6),
    'sitio_nombre' => getConfigValue('sitio_nombre', SITE_NAME),
    'sitio_descripcion' => getConfigValue('sitio_descripcion', 'Revista médica y red social para profesionales de la salud'),
    'sitio_email' => getConfigValue('sitio_email', SITE_EMAIL),
    'sitio_telefono' => getConfigValue('sitio_telefono', '')
];

// Obtener médicos para carrusel
$medicosCarrusel = getMedicosParaInicio(24);
$institucionesCarrusel = getInstitucionesParaInicio(20);

$pageTitle = 'Gestionar Página Principal';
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

        /* Import sidebar styles from dashboard */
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

        /* Content Styles */
        .config-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .config-header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            padding: 20px 25px;
            margin: 0;
        }

        .config-body {
            padding: 25px;
        }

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

        .preview-container {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            margin-top: 15px;
        }

        .preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .carousel-item-preview {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .doctor-avatar-small {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--admin-secondary);
            margin-bottom: 10px;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--admin-success);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        .live-preview {
            border: 3px solid var(--admin-info);
            border-radius: 15px;
            background: white;
            padding: 20px;
            margin-top: 20px;
        }

        .live-preview h4 {
            color: var(--admin-info);
            margin-bottom: 15px;
        }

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
                <h5 class="mb-0">Gestionar Página Principal</h5>
            </div>
            
            <div class="d-flex align-items-center">
                <a href="../index.php" target="_blank" class="btn btn-outline-primary btn-sm me-2">
                    <i class="fas fa-external-link-alt me-1"></i>Ver Página
                </a>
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

            <form method="POST" enctype="multipart/form-data">
                <!-- Banner Principal -->
                <div class="config-card" >
                    <h5 class="config-header">
                        <i class="fas fa-image me-2"></i>Banner Principal
                    </h5>
                    <div class="config-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="banner_titulo" class="form-label">
                                        <i class="fas fa-heading me-2"></i>Título Principal
                                    </label>
                                    <input type="text" class="form-control" id="banner_titulo" name="banner_titulo" 
                                           value="<?php echo htmlspecialchars($config['banner_titulo']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="banner_subtitulo" class="form-label">
                                        <i class="fas fa-text-height me-2"></i>Subtítulo
                                    </label>
                                    <textarea class="form-control" id="banner_subtitulo" name="banner_subtitulo" 
                                              rows="3" required><?php echo htmlspecialchars($config['banner_subtitulo']); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="banner_imagen" class="form-label">
                                        <i class="fas fa-upload me-2"></i>Imagen de Fondo
                                    </label>
                                    <input type="file" class="form-control" id="banner_imagen" name="banner_imagen" 
                                           accept="image/*" onchange="previewImage(this, 'banner-preview')">
                                    <small class="form-text text-muted">Formatos: JPG, PNG, WebP. Tamaño recomendado: 1920x1080px</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="banner_video" class="form-label">
                                        <i class="fas fa-video me-2"></i>Video de Fondo (Opcional)
                                    </label>
                                    <input type="file" class="form-control" id="banner_video" name="banner_video" 
                                           accept="video/mp4,video/webm,video/avi">
                                    <small class="form-text text-muted">
                                        Formatos: MP4, WebM, AVI. Tamaño máx: 50MB.<br>
                                        Recomendado: 1920x1080px, 10-30 segundos. El video se reproducirá en loop.
                                    </small>
                                </div>

                                <?php if (!empty($config['banner_video'])): ?>
                                <div class="alert alert-success d-flex align-items-center justify-content-between">
                                    <div>
                                        <i class="fas fa-check-circle me-2"></i>
                                        <strong>Video actual:</strong> <?php echo basename($config['banner_video']); ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeVideo()">
                                        <i class="fas fa-trash me-1"></i>Eliminar
                                    </button>
                                </div>
    
                                <!-- Preview del video actual -->
                                <div class="preview-container">
                                    <video controls style="max-width: 100%; max-height: 200px; border-radius: 8px;">
                                        <source src="<?php echo UPLOAD_URL . htmlspecialchars($config['banner_video']); ?>" type="video/mp4">
                                        Tu navegador no soporta el elemento de video.
                                    </video>
                                </div>
                                <?php endif; ?>
                            </div>
                                
                            <div class="col-md-6">
                                <div class="live-preview">
                                    <h4><i class="fas fa-eye me-2"></i>Vista Previa</h4>
                                    <div id="banner-preview" class="preview-container">
                                        <?php if (!empty($config['banner_imagen'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($config['banner_imagen']); ?>" 
                                                 class="preview-image" alt="Banner actual">
                                        <?php else: ?>
                                            <div class="text-muted">
                                                <i class="fas fa-image fa-3x mb-2"></i>
                                                <p>No hay imagen configurada</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3">
                                        <h6 id="preview-titulo"><?php echo htmlspecialchars($config['banner_titulo']); ?></h6>
                                        <p id="preview-subtitulo" class="text-muted"><?php echo htmlspecialchars($config['banner_subtitulo']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                

                <!-- Configuración de Carruseles -->
                <div class="config-card"  data-aos-delay="100">
                    <h5 class="config-header">
                        <i class="fas fa-sliders-h me-2"></i>Carruseles y Contenido
                    </h5>
                    <div class="config-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-user-md me-2"></i>Carrusel de Médicos
                                    </label>
                                    <div class="d-flex align-items-center">
                                        <label class="switch me-3">
                                            <input type="checkbox" name="mostrar_carrusel_medicos" 
                                                   <?php echo $config['mostrar_carrusel_medicos'] ? 'checked' : ''; ?>>
                                            <span class="slider"></span>
                                        </label>
                                        <span class="text-muted">Mostrar en página principal</span>
                                    </div>
                                    <small class="text-muted">Actualmente: <?php echo count($medicosCarrusel); ?> médicos disponibles</small>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-hospital me-2"></i>Carrusel de Instituciones
                                    </label>
                                    <div class="d-flex align-items-center">
                                        <label class="switch me-3">
                                            <input type="checkbox" name="mostrar_carrusel_instituciones" 
                                                   <?php echo $config['mostrar_carrusel_instituciones'] ? 'checked' : ''; ?>>
                                            <span class="slider"></span>
                                        </label>
                                        <span class="text-muted">Mostrar en página principal</span>
                                    </div>
                                    <small class="text-muted">Actualmente: <?php echo count($institucionesCarrusel); ?> instituciones disponibles</small>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-4">
                                    <label for="numero_noticias_inicio" class="form-label">
                                        <i class="fas fa-newspaper me-2"></i>Noticias en Inicio
                                    </label>
                                    <select class="form-select" id="numero_noticias_inicio" name="numero_noticias_inicio">
                                        <option value="3" <?php echo $config['numero_noticias_inicio'] == 3 ? 'selected' : ''; ?>>3 noticias</option>
                                        <option value="6" <?php echo $config['numero_noticias_inicio'] == 6 ? 'selected' : ''; ?>>6 noticias</option>
                                        <option value="9" <?php echo $config['numero_noticias_inicio'] == 9 ? 'selected' : ''; ?>>9 noticias</option>
                                        <option value="12" <?php echo $config['numero_noticias_inicio'] == 12 ? 'selected' : ''; ?>>12 noticias</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información del Sitio -->
                <div class="config-card"  data-aos-delay="200">
                    <h5 class="config-header">
                        <i class="fas fa-info-circle me-2"></i>Información del Sitio
                    </h5>
                    <div class="config-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sitio_nombre" class="form-label">
                                        <i class="fas fa-tag me-2"></i>Nombre del Sitio
                                    </label>
                                    <input type="text" class="form-control" id="sitio_nombre" name="sitio_nombre" 
                                           value="<?php echo htmlspecialchars($config['sitio_nombre']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="sitio_email" class="form-label">
                                        <i class="fas fa-envelope me-2"></i>Email de Contacto
                                    </label>
                                    <input type="email" class="form-control" id="sitio_email" name="sitio_email" 
                                           value="<?php echo htmlspecialchars($config['sitio_email']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="sitio_telefono" class="form-label">
                                        <i class="fas fa-phone me-2"></i>Teléfono de Contacto
                                    </label>
                                    <input type="tel" class="form-control" id="sitio_telefono" name="sitio_telefono" 
                                           value="<?php echo htmlspecialchars($config['sitio_telefono']); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sitio_descripcion" class="form-label">
                                        <i class="fas fa-align-left me-2"></i>Descripción del Sitio
                                    </label>
                                    <textarea class="form-control" id="sitio_descripcion" name="sitio_descripcion" 
                                              rows="5" required><?php echo htmlspecialchars($config['sitio_descripcion']); ?></textarea>
                                    <small class="form-text text-muted">Esta descripción aparece en el footer y metadatos SEO</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preview de Médicos en Carrusel -->
                <?php if (!empty($medicosCarrusel)): ?>
                <div class="config-card"  data-aos-delay="300">
                    <h5 class="config-header">
                        <i class="fas fa-users me-2"></i>Vista Previa - Médicos en Carrusel
                    </h5>
                    <div class="config-body">
                        <div class="row">
                            <?php foreach (array_slice($medicosCarrusel, 0, 8) as $medico): ?>
                            <div class="col-md-3">
                                <div class="carousel-item-preview">
                                    <?php if (!empty($medico['foto_perfil'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_perfil']); ?>" 
                                             class="doctor-avatar-small" alt="Dr. <?php echo htmlspecialchars($medico['nombre']); ?>">
                                    <?php else: ?>
                                        <div class="doctor-avatar-small bg-secondary d-flex align-items-center justify-content-center">
                                            <i class="fas fa-user-md text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h6>Dr. <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?></h6>
                                    <small class="text-primary"><?php echo htmlspecialchars($medico['especialidad'] ?? 'General'); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="manage-doctors.php" class="btn btn-outline-primary">
                                <i class="fas fa-cog me-2"></i>Gestionar Médicos en Carrusel
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Botones de Acción -->
                <div class="text-center mt-4"  data-aos-delay="400">
                    <button type="submit" class="btn btn-admin btn-lg me-3">
                        <i class="fas fa-save me-2"></i>Guardar Cambios
                    </button>
                    <a href="../index.php" target="_blank" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-eye me-2"></i>Ver Página Principal
                    </a>
                </div>
            </form>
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

        // Preview image function
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="preview-image" alt="Vista previa">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Live preview updates
        document.getElementById('banner_titulo').addEventListener('input', function() {
            document.getElementById('preview-titulo').textContent = this.value;
        });

        document.getElementById('banner_subtitulo').addEventListener('input', function() {
            document.getElementById('preview-subtitulo').textContent = this.value;
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const titulo = document.getElementById('banner_titulo').value.trim();
            const subtitulo = document.getElementById('banner_subtitulo').value.trim();
            const sitioNombre = document.getElementById('sitio_nombre').value.trim();
            const sitioEmail = document.getElementById('sitio_email').value.trim();
            
            if (!titulo || !subtitulo || !sitioNombre || !sitioEmail) {
                e.preventDefault();
                showToast('Por favor, completa todos los campos obligatorios', 'error');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
            submitBtn.disabled = true;
            
            // Re-enable after a delay (form will submit normally)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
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
            
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: 5000
            });
            toast.show();
            
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Auto-save draft functionality (every 30 seconds)
        let autoSaveTimer;
        function startAutoSave() {
            autoSaveTimer = setInterval(() => {
                // Could implement auto-save functionality here
                console.log('Auto-save draft...');
            }, 30000);
        }

        // Character counters
        function addCharacterCounter(inputId, maxLength = 100) {
            const input = document.getElementById(inputId);
            const counter = document.createElement('small');
            counter.className = 'form-text text-muted character-counter';
            input.parentNode.appendChild(counter);
            
            function updateCounter() {
                const remaining = maxLength - input.value.length;
                counter.textContent = `${input.value.length}/${maxLength} caracteres`;
                counter.className = remaining < 10 ? 'form-text text-danger' : 'form-text text-muted';
            }
            
            input.addEventListener('input', updateCounter);
            updateCounter();
        }

        // Add character counters to relevant fields
        document.addEventListener('DOMContentLoaded', function() {
            addCharacterCounter('banner_titulo', 60);
            addCharacterCounter('banner_subtitulo', 160);
            
            // Show welcome message
            setTimeout(() => {
                showToast('Editor de página principal cargado', 'success');
            }, 1000);
        });

        // Mobile responsive
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }

        // Confirm before leaving with unsaved changes
        let formChanged = false;
        document.querySelectorAll('input, textarea, select').forEach(element => {
            element.addEventListener('change', () => {
                formChanged = true;
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
                return 'Tienes cambios sin guardar. ¿Estás seguro de salir?';
            }
        });

        // Reset form changed flag on submit
        document.querySelector('form').addEventListener('submit', () => {
            formChanged = false;
        });
        
        // Preview video function mejorada
        function previewVideo(input, previewId) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const fileSize = file.size / 1024 / 1024; // MB
        
                // Validar tamaño
                if (fileSize > 50) {
                    showToast('El video no debe superar 50MB. Tamaño actual: ' + fileSize.toFixed(2) + 'MB', 'error');
                    input.value = '';
                    return;
                }
        
                // Validar tipo
                const allowedTypes = ['video/mp4', 'video/webm', 'video/x-msvideo'];
                if (!allowedTypes.includes(file.type)) {
                    showToast('Formato no permitido. Use MP4, WebM o AVI', 'error');
                    input.value = '';
                    return;
                }
        
                // Crear preview
                const videoUrl = URL.createObjectURL(file);
                const previewHtml = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Nuevo video seleccionado:</strong> ${file.name}
                        <br><small>Tamaño: ${fileSize.toFixed(2)} MB</small>
                    </div>
                    <video controls style="max-width: 100%; max-height: 250px; border-radius: 10px; margin-top: 10px;">
                        <source src="${videoUrl}" type="${file.type}">
                        Tu navegador no soporta el elemento de video.
                    </video>
                `;
        
                // Mostrar preview en un contenedor apropiado
                const container = input.closest('.col-md-6');
                let previewContainer = container.querySelector('.video-preview-temp');
                
                if (!previewContainer) {
                    previewContainer = document.createElement('div');
                    previewContainer.className = 'video-preview-temp mt-3';
                    container.appendChild(previewContainer);
                }
        
                previewContainer.innerHTML = previewHtml;
        
                showToast('Video cargado. Haz clic en "Guardar Cambios" para subirlo', 'success');
            }
        }

        // Mejorar función removeVideo
        function removeVideo() {
            if (confirm('¿Estás seguro de eliminar el video de fondo?\n\nEsta acción no se puede deshacer.')) {
                const form = document.querySelector('form');
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'remove_video';
                input.value = '1';
                form.appendChild(input);
                
                showToast('Eliminando video...', 'info');
                form.submit();
            }
        }
    </script>
</body>
</html>