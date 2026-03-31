<?php
/**
 * Gestión de Noticias - Doctor Frontera
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$noticiaId = $_GET['id'] ?? null;
$message = '';
$messageType = 'info';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'create' || $action === 'edit') {
            // Datos del formulario
            $data = [
                'titulo' => sanitize($_POST['titulo']),
                'subtitulo' => sanitize($_POST['subtitulo'] ?? ''),
                'contenido' => $_POST['contenido'], // No sanitizar para mantener HTML
                'resumen' => sanitize($_POST['resumen'] ?? ''),
                'categoria_id' => !empty($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : null,
                'estado' => $_POST['estado'] ?? 'borrador',
                'destacado' => isset($_POST['destacado']),
                'meta_title' => sanitize($_POST['meta_title'] ?? ''),
                'meta_description' => sanitize($_POST['meta_description'] ?? ''),
                'fecha_publicacion' => !empty($_POST['fecha_publicacion']) ? $_POST['fecha_publicacion'] : date('Y-m-d H:i:s')
            ];
            
            // Subir imagen destacada si se proporciona
            if (isset($_FILES['imagen_destacada']) && $_FILES['imagen_destacada']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['imagen_destacada'], 'noticias', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['imagen_destacada'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }
            
            $currentUser = getCurrentUser();
            
            if ($action === 'create') {
                $result = createNoticia($data, $currentUser['id']);
                if ($result['success']) {
                    $message = 'Noticia creada exitosamente';
                    $messageType = 'success';
                    $action = 'list'; // Redirigir a la lista
                } else {
                    throw new Exception($result['message']);
                }
            } else { // edit
                // Actualizar noticia existente
                $updateQuery = "UPDATE noticias SET 
                               titulo = ?, subtitulo = ?, contenido = ?, resumen = ?, 
                               categoria_id = ?, estado = ?, destacado = ?, 
                               meta_title = ?, meta_description = ?, fecha_publicacion = ?";
                $params = [
                    $data['titulo'], $data['subtitulo'], $data['contenido'], $data['resumen'],
                    $data['categoria_id'], $data['estado'], $data['destacado'] ? 1 : 0,
                    $data['meta_title'], $data['meta_description'], $data['fecha_publicacion']
                ];
                
                if (isset($data['imagen_destacada'])) {
                    $updateQuery .= ", imagen_destacada = ?";
                    $params[] = $data['imagen_destacada'];
                }
                
                $updateQuery .= " WHERE id = ?";
                $params[] = $noticiaId;
                
                if ($db->execute($updateQuery, $params)) {
                    $message = 'Noticia actualizada exitosamente';
                    $messageType = 'success';
                } else {
                    throw new Exception('Error al actualizar la noticia');
                }
            }
            
        } elseif ($action === 'delete' && $noticiaId) {
            // Eliminar noticia
            if ($db->execute("DELETE FROM noticias WHERE id = ?", [$noticiaId])) {
                $message = 'Noticia eliminada exitosamente';
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception('Error al eliminar la noticia');
            }
            
        } elseif ($action === 'toggle_status' && $noticiaId) {
            // Cambiar estado de la noticia
            $nuevoEstado = $_POST['nuevo_estado'];
            if ($db->execute("UPDATE noticias SET estado = ? WHERE id = ?", [$nuevoEstado, $noticiaId])) {
                $message = 'Estado de la noticia actualizado';
                $messageType = 'success';
            } else {
                throw new Exception('Error al cambiar el estado');
            }
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener datos según la acción
if ($action === 'list') {
    // Lista de noticias
    $page = $_GET['page'] ?? 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;
    
    $filtroEstado = $_GET['estado'] ?? '';
    $filtroCategoria = $_GET['categoria'] ?? '';
    $busqueda = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if ($filtroEstado) {
        $whereConditions[] = "n.estado = ?";
        $params[] = $filtroEstado;
    }
    
    if ($filtroCategoria) {
        $whereConditions[] = "n.categoria_id = ?";
        $params[] = $filtroCategoria;
    }
    
    if ($busqueda) {
        $whereConditions[] = "(n.titulo LIKE ? OR n.contenido LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $noticias = $db->select(
        "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color,
                u.nombre as autor_nombre, u.apellido as autor_apellido
         FROM noticias n 
         LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
         LEFT JOIN usuarios u ON n.autor_id = u.id 
         $whereClause
         ORDER BY n.created_at DESC 
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );
    
    // Contar total para paginación
    $totalNoticias = $db->selectOne(
        "SELECT COUNT(*) as total FROM noticias n $whereClause",
        $params
    )['total'];
    
    $totalPages = ceil($totalNoticias / $perPage);
    
} elseif ($action === 'edit' && $noticiaId) {
    // Obtener noticia para editar
    $noticia = $db->selectOne(
        "SELECT * FROM noticias WHERE id = ?",
        [$noticiaId]
    );
    
    if (!$noticia) {
        $message = 'Noticia no encontrada';
        $messageType = 'error';
        $action = 'list';
    }
}

// Obtener categorías para los formularios
$categorias = $db->select("SELECT * FROM categorias_noticias WHERE activo = 1 ORDER BY nombre");

$pageTitle = $action === 'create' ? 'Crear Noticia' : 
            ($action === 'edit' ? 'Editar Noticia' : 'Gestión de Noticias');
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
    
    <!-- Quill Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    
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

        /* Sidebar Styles (same as dashboard) */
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
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            padding: 20px 25px;
            margin: 0;
        }

        .content-body {
            padding: 25px;
        }

        /* Editor Styles */
        .editor-container {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }

        .ql-toolbar {
            border-bottom: 2px solid #e9ecef;
        }

        .ql-container {
            min-height: 300px;
            font-size: 16px;
        }

        /* Table Styles */
        .news-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .table thead th {
            border: none;
            background: var(--admin-primary);
            color: white;
            font-weight: 600;
            padding: 15px;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-color: #f1f3f4;
        }

        /* Badge Styles */
        .badge-status {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .news-image-thumb {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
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

        /* Filters */
        .filters-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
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
                <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
            </div>
            
            <div class="d-flex align-items-center">
                <?php if ($action === 'list'): ?>
                <a href="?action=create" class="btn btn-success btn-sm me-2">
                    <i class="fas fa-plus me-1"></i>Nueva Noticia
                </a>
                <?php endif; ?>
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

            <?php if ($action === 'list'): ?>
                <!-- Lista de Noticias -->
                
                <!-- Filtros -->
                <div class="filters-container" >
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="action" value="list">
                        
                        <div class="col-md-3">
                            <label class="form-label">Buscar</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                                   placeholder="Título o contenido...">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="estado">
                                <option value="">Todos</option>
                                <option value="borrador" <?php echo ($_GET['estado'] ?? '') === 'borrador' ? 'selected' : ''; ?>>Borrador</option>
                                <option value="publicado" <?php echo ($_GET['estado'] ?? '') === 'publicado' ? 'selected' : ''; ?>>Publicado</option>
                                <option value="archivado" <?php echo ($_GET['estado'] ?? '') === 'archivado' ? 'selected' : ''; ?>>Archivado</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Categoría</label>
                            <select class="form-select" name="categoria">
                                <option value="">Todas</option>
                                <?php foreach ($categorias as $categoria): ?>
                                <option value="<?php echo $categoria['id']; ?>" 
                                        <?php echo ($_GET['categoria'] ?? '') == $categoria['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categoria['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filtrar
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="?action=list" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Limpiar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Tabla de Noticias -->
                <div class="news-table"  data-aos-delay="100">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Imagen</th>
                                    <th>Título</th>
                                    <th>Categoría</th>
                                    <th>Estado</th>
                                    <th>Autor</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($noticias)): ?>
                                    <?php foreach ($noticias as $noticia): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($noticia['imagen_destacada'])): ?>
                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                                                     class="news-image-thumb" alt="Imagen">
                                            <?php else: ?>
                                                <div class="news-image-thumb bg-light d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($noticia['titulo']); ?></strong>
                                                <?php if ($noticia['destacado']): ?>
                                                    <i class="fas fa-star text-warning ms-2" title="Destacado"></i>
                                                <?php endif; ?>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-eye me-1"></i><?php echo number_format($noticia['visitas']); ?> visitas
                                                </small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($noticia['categoria_nombre']): ?>
                                                <span class="badge" style="background-color: <?php echo htmlspecialchars($noticia['categoria_color']); ?>">
                                                    <?php echo htmlspecialchars($noticia['categoria_nombre']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Sin categoría</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-status 
                                                <?php echo $noticia['estado'] === 'publicado' ? 'bg-success' : 
                                                          ($noticia['estado'] === 'borrador' ? 'bg-warning' : 'bg-secondary'); ?>">
                                                <?php echo ucfirst($noticia['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo formatDate($noticia['created_at'], 'd/m/Y'); ?><br>
                                                <?php echo formatDate($noticia['created_at'], 'H:i'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="?action=edit&id=<?php echo $noticia['id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="btn btn-outline-info btn-sm" 
                                                        onclick="toggleStatus(<?php echo $noticia['id']; ?>, '<?php echo $noticia['estado']; ?>')" 
                                                        title="Cambiar estado">
                                                    <i class="fas fa-toggle-<?php echo $noticia['estado'] === 'publicado' ? 'on' : 'off'; ?>"></i>
                                                </button>
                                                <button class="btn btn-outline-danger btn-sm" 
                                                        onclick="deleteNews(<?php echo $noticia['id']; ?>)" 
                                                        title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-newspaper fa-3x mb-3"></i>
                                                <p>No hay noticias que mostrar</p>
                                                <a href="?action=create" class="btn btn-primary">
                                                    <i class="fas fa-plus me-2"></i>Crear primera noticia
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Paginación -->
                <?php if ($totalPages > 1): ?>
                <nav class="mt-4"  data-aos-delay="200">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?action=list&page=<?php echo $page-1; ?>&<?php echo http_build_query($_GET); ?>">
                                Anterior
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?action=list&page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?action=list&page=<?php echo $page+1; ?>&<?php echo http_build_query($_GET); ?>">
                                Siguiente
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulario de Crear/Editar Noticia -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <!-- Columna Principal -->
                        <div class="col-lg-8">
                            <!-- Información Básica -->
                            <div class="content-card" >
                                <h5 class="content-header">
                                    <i class="fas fa-edit me-2"></i>Información de la Noticia
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <label for="titulo" class="form-label">
                                            <i class="fas fa-heading me-2"></i>Título *
                                        </label>
                                        <input type="text" class="form-control" id="titulo" name="titulo" 
                                               value="<?php echo htmlspecialchars($noticia['titulo'] ?? ''); ?>" 
                                               required maxlength="255">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="subtitulo" class="form-label">
                                            <i class="fas fa-text-height me-2"></i>Subtítulo
                                        </label>
                                        <input type="text" class="form-control" id="subtitulo" name="subtitulo" 
                                               value="<?php echo htmlspecialchars($noticia['subtitulo'] ?? ''); ?>" 
                                               maxlength="255">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="resumen" class="form-label">
                                            <i class="fas fa-align-left me-2"></i>Resumen
                                        </label>
                                        <textarea class="form-control" id="resumen" name="resumen" 
                                                  rows="3" maxlength="500"><?php echo htmlspecialchars($noticia['resumen'] ?? ''); ?></textarea>
                                        <small class="form-text text-muted">Breve descripción que aparecerá en las listas y SEO</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Editor de Contenido -->
                            <div class="content-card"  data-aos-delay="100">
                                <h5 class="content-header">
                                    <i class="fas fa-file-alt me-2"></i>Contenido
                                </h5>
                                <div class="content-body">
                                    <div class="editor-container">
                                        <div id="editor-toolbar">
                                            <!-- Toolbar será insertado por Quill -->
                                        </div>
                                        <div id="editor" style="min-height: 400px;">
                                            <?php echo $noticia['contenido'] ?? ''; ?>
                                        </div>
                                    </div>
                                    <textarea name="contenido" id="contenido-hidden" style="display: none;"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <div class="col-lg-4">
                            <!-- Publicación -->
                            <div class="content-card"  data-aos-delay="200">
                                <h5 class="content-header">
                                    <i class="fas fa-globe me-2"></i>Publicación
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <label for="estado" class="form-label">Estado</label>
                                        <select class="form-select" id="estado" name="estado">
                                            <option value="borrador" <?php echo ($noticia['estado'] ?? 'borrador') === 'borrador' ? 'selected' : ''; ?>>
                                                Borrador
                                            </option>
                                            <option value="publicado" <?php echo ($noticia['estado'] ?? '') === 'publicado' ? 'selected' : ''; ?>>
                                                Publicado
                                            </option>
                                            <option value="archivado" <?php echo ($noticia['estado'] ?? '') === 'archivado' ? 'selected' : ''; ?>>
                                                Archivado
                                            </option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="fecha_publicacion" class="form-label">Fecha de Publicación</label>
                                        <input type="datetime-local" class="form-control" id="fecha_publicacion" name="fecha_publicacion" 
                                               value="<?php echo isset($noticia['fecha_publicacion']) ? date('Y-m-d\TH:i', strtotime($noticia['fecha_publicacion'])) : date('Y-m-d\TH:i'); ?>">
                                    </div>
                                    
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="destacado" name="destacado" 
                                               <?php echo (!empty($noticia['destacado'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="destacado">
                                            <i class="fas fa-star text-warning me-1"></i>
                                            Noticia destacada
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Categoría -->
                            <div class="content-card"  data-aos-delay="300">
                                <h5 class="content-header">
                                    <i class="fas fa-tags me-2"></i>Categoría
                                </h5>
                                <div class="content-body">
                                    <select class="form-select" name="categoria_id">
                                        <option value="">Sin categoría</option>
                                        <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?php echo $categoria['id']; ?>" 
                                                <?php echo ($noticia['categoria_id'] ?? '') == $categoria['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($categoria['nombre']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Imagen Destacada -->
                            <div class="content-card"  data-aos-delay="400">
                                <h5 class="content-header">
                                    <i class="fas fa-image me-2"></i>Imagen Destacada
                                </h5>
                                <div class="content-body">
                                    <input type="file" class="form-control mb-3" name="imagen_destacada" 
                                           accept="image/*" onchange="previewImage(this)">
                                    
                                    <div id="image-preview" class="text-center">
                                        <?php if (!empty($noticia['imagen_destacada'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                                                 class="img-fluid rounded" style="max-height: 200px;" alt="Imagen actual">
                                        <?php else: ?>
                                            <div class="bg-light border rounded p-4">
                                                <i class="fas fa-image fa-2x text-muted"></i>
                                                <p class="text-muted mt-2 mb-0">Sin imagen</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- SEO -->
                            <div class="content-card"  data-aos-delay="500">
                                <h5 class="content-header">
                                    <i class="fas fa-search me-2"></i>SEO
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <label for="meta_title" class="form-label">Meta Título</label>
                                        <input type="text" class="form-control" id="meta_title" name="meta_title" 
                                               value="<?php echo htmlspecialchars($noticia['meta_title'] ?? ''); ?>" 
                                               maxlength="60">
                                        <small class="form-text text-muted">Recomendado: 50-60 caracteres</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="meta_description" class="form-label">Meta Descripción</label>
                                        <textarea class="form-control" id="meta_description" name="meta_description" 
                                                  rows="3" maxlength="160"><?php echo htmlspecialchars($noticia['meta_description'] ?? ''); ?></textarea>
                                        <small class="form-text text-muted">Recomendado: 150-160 caracteres</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="text-center mt-4"  data-aos-delay="600">
                        <button type="submit" class="btn btn-admin btn-lg me-3">
                            <i class="fas fa-save me-2"></i>
                            <?php echo $action === 'create' ? 'Crear Noticia' : 'Actualizar Noticia'; ?>
                        </button>
                        <a href="?action=list" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-arrow-left me-2"></i>Volver a la Lista
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <!-- Quill Editor -->
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    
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

        <?php if ($action === 'create' || $action === 'edit'): ?>
        // Handler personalizado DEBE definirse ANTES de inicializar Quill
        function imageHandler() {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/*');
            input.click();

            input.onchange = async () => {
                const file = input.files[0];
        
                if (!file) return;
        
                if (file.size > 5 * 1024 * 1024) {
                    alert('La imagen es demasiado grande (máximo 5MB)');
                    return;
                }
        
                if (!file.type.startsWith('image/')) {
                    alert('Solo se permiten imágenes');
                    return;
                }
        
                const range = quill.getSelection(true);
                quill.insertText(range.index, '⏳ Subiendo...');
        
                const formData = new FormData();
                formData.append('image', file);
        
                try {
                    const response = await fetch('upload-image.php', {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin'
                    });
            
                    // Leer la respuesta como texto primero
                    const responseText = await response.text();
                    console.log('📥 Respuesta del servidor (texto):', responseText);
                
                    quill.deleteText(range.index, 14);
                
                    // Intentar parsear como JSON
                    let result;
                    try {
                        result = JSON.parse(responseText);
                    } catch (e) {
                        console.error('❌ No se pudo parsear JSON:', e);
                        alert('Error: El servidor no devolvió JSON válido\n\n' + responseText.substring(0, 200));
                        return;
                    }
            
                    console.log('📥 Respuesta parseada:', result);
                
                    if (result.success) {
                        quill.insertEmbed(range.index, 'image', result.url);
                        quill.setSelection(range.index + 1);
                        console.log('✅ Imagen insertada:', result.url);
                    } else {
                        console.error('❌ Error del servidor:', result);
                        alert('Error al subir imagen:\n\n' + result.message + '\n\nArchivo: ' + result.file + '\nLínea: ' + result.line);
                    }
                
                } catch (error) {
                    quill.deleteText(range.index, 14);
                    console.error('❌ Error completo:', error);
                    alert('Error de red: ' + error.message);
                }
            };
        }

        // AHORA inicializar Quill con el handler
        var quill = new Quill('#editor', {
            theme: 'snow',
            modules: {
                toolbar: {
                    container: [
                        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ 'color': [] }, { 'background': [] }],
                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                        [{ 'align': [] }],
                        ['link', 'image', 'video'],
                        ['clean']
                    ],
                    handlers: {
                        image: imageHandler  // Usar nuestro handler personalizado
                    }
                }
            }
        });
        
        console.log('✅ Quill inicializado con handler personalizado');
        
        // Sincronizar con textarea oculto
        quill.on('text-change', function() {
            document.getElementById('contenido-hidden').value = quill.root.innerHTML;
        });

        // Contenido inicial
        document.getElementById('contenido-hidden').value = quill.root.innerHTML;
        
        // Al enviar formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            document.getElementById('contenido-hidden').value = quill.root.innerHTML;
            console.log('📤 Enviando contenido:', quill.root.innerHTML.length + ' caracteres');
        });

        // Preview image function
        function previewImage(input) {
            const preview = document.getElementById('image-preview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="img-fluid rounded" style="max-height: 200px;" alt="Vista previa">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Auto-generate meta title and description
        document.getElementById('titulo').addEventListener('input', function() {
            const metaTitle = document.getElementById('meta_title');
            if (!metaTitle.value) {
                metaTitle.value = this.value.substring(0, 60);
            }
        });

        document.getElementById('resumen').addEventListener('input', function() {
            const metaDescription = document.getElementById('meta_description');
            if (!metaDescription.value) {
                metaDescription.value = this.value.substring(0, 160);
            }
        });
        <?php endif; ?>

        // Functions for news management
        function toggleStatus(newsId, currentStatus) {
            const newStatus = currentStatus === 'publicado' ? 'borrador' : 'publicado';
            const statusText = newStatus === 'publicado' ? 'publicar' : 'despublicar';
            
            if (confirm(`¿Estás seguro de ${statusText} esta noticia?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="nuevo_estado" value="${newStatus}">
                `;
                
                window.location.href = `?action=toggle_status&id=${newsId}`;
                
                setTimeout(() => {
                    document.body.appendChild(form);
                    form.submit();
                }, 100);
            }
        }

        function deleteNews(newsId) {
            if (confirm('¿Estás seguro de eliminar esta noticia? Esta acción no se puede deshacer.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=delete&id=${newsId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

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

        // Mobile responsive
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }
    </script>
</body>
</html>