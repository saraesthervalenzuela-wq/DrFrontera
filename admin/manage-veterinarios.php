<?php
/**
 * Gestión de Veterinarios - Doctor Frontera
 * Panel de administración para gestionar usuarios con rol de veterinario
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$userId = $_GET['id'] ?? null;
$message = '';
$messageType = 'info';

// API endpoint para búsqueda de usuarios (AJAX)
if (isset($_GET['search_users']) && !empty($_GET['q'])) {
 $searchTerm = '%' . sanitize($_GET['q']) . '%';
 $usuarios = $db->select(
 "SELECT u.id, u.nombre, u.apellido, u.email 
 FROM usuarios u 
 WHERE u.rol_id = " . ROLE_VETERINARIO . "
 AND (u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)
 ORDER BY u.nombre, u.apellido
 LIMIT 10",
 [$searchTerm, $searchTerm, $searchTerm]
 );
 
 header('Content-Type: application/json');
 echo json_encode($usuarios);
 exit;
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 try {
 if ($action === 'edit' && $userId) {
 // Actualizar usuario veterinario
 $nombre = sanitize($_POST['nombre']);
 $apellido = sanitize($_POST['apellido']);
 $email = sanitize($_POST['email']);
 $telefono = sanitize($_POST['telefono'] ?? '');
 $activo = isset($_POST['activo']) ? 1 : 0;
 
 // Verificar que el email no exista en otro usuario
 $existingUser = $db->selectOne("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$email, $userId]);
 if ($existingUser) {
 throw new Exception('Ya existe otro usuario con este email');
 }
 
 // Asegurar que el rol sea veterinario
 $updateQuery = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, rol_id = ?, telefono = ?, activo = ?, updated_at = NOW() WHERE id = ?";
 $params = [$nombre, $apellido, $email, ROLE_VETERINARIO, $telefono, $activo, $userId];
 
 // Si se proporciona nueva contraseña
 if (!empty($_POST['password'])) {
 if (strlen($_POST['password']) < 6) {
 throw new Exception('La contraseña debe tener al menos 6 caracteres');
 }
 $updateQuery = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, rol_id = ?, telefono = ?, activo = ?, password = ?, updated_at = NOW() WHERE id = ?";
 $params = [$nombre, $apellido, $email, ROLE_VETERINARIO, $telefono, $activo, hashPassword($_POST['password']), $userId];
 }
 
 if ($db->execute($updateQuery, $params)) {
 $message = 'Veterinario actualizado exitosamente';
 $messageType = 'success';
 } else {
 throw new Exception('Error al actualizar veterinario');
 }
 
 } elseif ($action === 'delete' && $userId) {
 // Verificar que no se elimine a sí mismo
 $currentUser = getCurrentUser();
 if ($currentUser['id'] == $userId) {
 throw new Exception('No puedes eliminar tu propio usuario');
 }
 
 // Verificar que sea veterinario
 $userToDelete = $db->selectOne("SELECT rol_id FROM usuarios WHERE id = ?", [$userId]);
 if ($userToDelete['rol_id'] != ROLE_VETERINARIO) {
 throw new Exception('Este usuario no es un veterinario');
 }
 
 if ($db->execute("DELETE FROM usuarios WHERE id = ?", [$userId])) {
 $message = 'Veterinario eliminado exitosamente';
 $messageType = 'success';
 $action = 'list';
 } else {
 throw new Exception('Error al eliminar veterinario');
 }
 
 } elseif ($action === 'toggle_status' && $userId) {
 $current = $db->selectOne("SELECT activo FROM usuarios WHERE id = ?", [$userId]);
 $newValue = $current['activo'] ? 0 : 1;
 
 if ($db->execute("UPDATE usuarios SET activo = ?, updated_at = NOW() WHERE id = ?", [$newValue, $userId])) {
 $message = 'Estado del veterinario actualizado';
 $messageType = 'success';
 } else {
 throw new Exception('Error al actualizar estado');
 }
 } elseif ($action === 'create') {
 // Crear perfil de veterinario
 $usuario_id = (int)$_POST['usuario_id'];
 
 // Verificar que el usuario existe y tiene rol veterinario
 $usuario = $db->selectOne("SELECT nombre, apellido, rol_id FROM usuarios WHERE id = ?", [$usuario_id]);
 if (!$usuario) {
 throw new Exception('Usuario no encontrado');
 }
 
 if ($usuario['rol_id'] != ROLE_VETERINARIO) {
 throw new Exception('El usuario seleccionado no tiene el rol de veterinario');
 }
 
 // Redirigir a la edición del usuario veterinario
 setFlashMessage('success', 'Usuario veterinario seleccionado correctamente. Puedes editar sus datos desde aquí.');
 redirect('manage-veterinarios.php?action=edit&id=' . $usuario_id);
 }
 
 } catch (Exception $e) {
 $message = 'Error: ' . $e->getMessage();
 $messageType = 'error';
 }
}

// Obtener datos según la acción
if ($action === 'list') {
 $page = $_GET['page'] ?? 1;
 $perPage = 15;
 $offset = ($page - 1) * $perPage;
 
 $filtroActivo = $_GET['activo'] ?? '';
 $busqueda = $_GET['search'] ?? '';
 
 $whereConditions = ["u.rol_id = " . ROLE_VETERINARIO];
 $params = [];
 
 if ($filtroActivo !== '') {
 $whereConditions[] = "u.activo = ?";
 $params[] = (int)$filtroActivo;
 }
 
 if ($busqueda) {
 $whereConditions[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)";
 $params[] = "%$busqueda%";
 $params[] = "%$busqueda%";
 $params[] = "%$busqueda%";
 }
 
 $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
 
 $veterinarios = $db->select(
 "SELECT u.*, r.nombre as rol_nombre 
 FROM usuarios u 
 JOIN roles r ON u.rol_id = r.id 
 $whereClause
 ORDER BY u.created_at DESC 
 LIMIT ? OFFSET ?",
 array_merge($params, [$perPage, $offset])
 );
 
 // Contar total para paginación
 $totalVeterinarios = $db->selectOne(
 "SELECT COUNT(*) as total FROM usuarios u $whereClause",
 $params
 )['total'];
 
 $totalPages = ceil($totalVeterinarios / $perPage);
 
} elseif ($action === 'edit' && $userId) {
 $veterinario = $db->selectOne(
 "SELECT u.*, r.nombre as rol_nombre 
 FROM usuarios u 
 JOIN roles r ON u.rol_id = r.id 
 WHERE u.id = ? AND u.rol_id = ?",
 [$userId, ROLE_VETERINARIO]
 );
 
 if (!$veterinario) {
 $message = 'Veterinario no encontrado';
 $messageType = 'error';
 $action = 'list';
 }
}

$pageTitle = $action === 'create' ? 'Crear Veterinario' : 
 ($action === 'edit' ? 'Editar Veterinario' : 'Gestión de Veterinarios');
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
 --veterinario-color: #8b4513;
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

 .stat-card.veterinario { border-left-color: var(--veterinario-color); }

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

 /* Content Cards */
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
 font-size: 1rem;
 font-weight: 600;
 }

 .content-body {
 padding: 25px;
 }

 /* Tables */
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
 <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
 </div>
 
 <div class="d-flex align-items-center">
 <?php if ($action === 'list'): ?>
 <a href="manage-veterinarios.php?action=create" class="btn btn-success btn-sm me-2">
 <i class="fas fa-plus me-1"></i>Crear Nuevo Veterinario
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
 <?php 
 // Mostrar mensajes flash
 $flashMessages = getFlashMessages();
 if (!empty($flashMessages)) {
 foreach ($flashMessages as $flash) {
 echo '<div class="alert alert-' . ($flash['type'] === 'error' ? 'danger' : $flash['type']) . ' alert-dismissible fade show" role="alert">';
 echo '<i class="fas fa-' . ($flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle') . ' me-2"></i>';
 echo htmlspecialchars($flash['message']);
 echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
 echo '</div>';
 }
 }
 
 // Mostrar mensajes locales
 if ($message): ?>
 <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : $messageType; ?> alert-dismissible fade show" role="alert">
 <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
 <?php echo $message; ?>
 <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
 </div>
 <?php endif; ?>

 <?php if ($action === 'list'): ?>
 <!-- Statistics -->
 <?php
 $totalVeterinarios = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = " . ROLE_VETERINARIO)['total'];
 $veterinariosActivos = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = " . ROLE_VETERINARIO . " AND activo = 1")['total'];
 ?>
 
 <div class="row mb-4">
 <div class="col-lg-3 col-md-6">
 <div class="stat-card veterinario">
 <div class="stat-number" style="color: var(--veterinario-color);"><?php echo $totalVeterinarios; ?></div>
 <div class="stat-label">Total Veterinarios</div>
 <i class="fas fa-paw stat-icon" style="color: var(--veterinario-color);"></i>
 </div>
 </div>
 <div class="col-lg-3 col-md-6">
 <div class="stat-card success">
 <div class="stat-number text-success"><?php echo $veterinariosActivos; ?></div>
 <div class="stat-label">Veterinarios Activos</div>
 <i class="fas fa-user-check stat-icon text-success"></i>
 </div>
 </div>
 </div>

 <!-- Filtros -->
 <div class="content-card mb-4">
 <div class="content-header">
 <i class="fas fa-filter me-2"></i>Filtros de Búsqueda
 </div>
 <div class="content-body">
 <form method="GET" class="row g-3">
 <input type="hidden" name="action" value="list">
 
 <div class="col-md-4">
 <label class="form-label">Buscar</label>
 <input type="text" class="form-control" name="search" 
 value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
 placeholder="Nombre, apellido o email...">
 </div>
 
 <div class="col-md-2">
 <label class="form-label">Estado</label>
 <select class="form-select" name="activo">
 <option value="">Todos</option>
 <option value="1" <?php echo ($_GET['activo'] ?? '') === '1' ? 'selected' : ''; ?>>Activos</option>
 <option value="0" <?php echo ($_GET['activo'] ?? '') === '0' ? 'selected' : ''; ?>>Inactivos</option>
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
 </div>

 <!-- Lista de Veterinarios -->
 <div class="content-card">
 <div class="content-header d-flex justify-content-between align-items-center">
 <span><i class="fas fa-paw me-2"></i>Lista de Veterinarios</span>
 <span class="badge bg-light text-dark"><?php echo $totalVeterinarios; ?> registros</span>
 </div>
 <div class="content-body">
 <?php if (count($veterinarios)> 0): ?>
 <div class="table-responsive">
 <table class="table table-hover">
 <thead>
 <tr>
 <th>Nombre</th>
 <th>Email</th>
 <th>Teléfono</th>
 <th>Estado</th>
 <th>Fecha Registro</th>
 <th>Acciones</th>
 </tr>
 </thead>
 <tbody>
 <?php foreach ($veterinarios as $vet): ?>
 <tr>
 <td>
 <strong><?php echo htmlspecialchars($vet['nombre'] . ' ' . $vet['apellido']); ?></strong>
 </td>
 <td><?php echo htmlspecialchars($vet['email']); ?></td>
 <td><?php echo htmlspecialchars($vet['telefono'] ?? 'N/A'); ?></td>
 <td>
 <?php if ($vet['activo']): ?>
 <span class="badge bg-success">Activo</span>
 <?php else: ?>
 <span class="badge bg-secondary">Inactivo</span>
 <?php endif; ?>
 </td>
 <td><?php echo date('d/m/Y', strtotime($vet['created_at'])); ?></td>
 <td>
 <div class="btn-group btn-group-sm">
 <a href="?action=edit&id=<?php echo $vet['id']; ?>" class="btn btn-primary" title="Editar">
 <i class="fas fa-edit"></i>
 </a>
 <button type="button" class="btn btn-<?php echo $vet['activo'] ? 'warning' : 'success'; ?>" 
 onclick="toggleStatus(<?php echo $vet['id']; ?>)" 
 title="<?php echo $vet['activo'] ? 'Desactivar' : 'Activar'; ?>">
 <i class="fas fa-<?php echo $vet['activo'] ? 'ban' : 'check'; ?>"></i>
 </button>
 <button type="button" class="btn btn-danger" 
 onclick="deleteVeterinario(<?php echo $vet['id']; ?>, '<?php echo addslashes($vet['nombre'] . ' ' . $vet['apellido']); ?>')" 
 title="Eliminar">
 <i class="fas fa-trash"></i>
 </button>
 </div>
 </td>
 </tr>
 <?php endforeach; ?>
 </tbody>
 </table>
 </div>

 <!-- Paginación -->
 <?php if ($totalPages> 1): ?>
 <nav aria-label="Page navigation">
 <ul class="pagination justify-content-center">
 <?php if ($page> 1): ?>
 <li class="page-item">
 <a class="page-link" href="?action=list&page=<?php echo $page-1; ?><?php echo $filtroActivo !== '' ? '&activo='.$filtroActivo : ''; ?><?php echo $busqueda ? '&search='.urlencode($busqueda) : ''; ?>">
 <i class="fas fa-chevron-left"></i>
 </a>
 </li>
 <?php endif; ?>
 
 <?php for ($i = 1; $i <= $totalPages; $i++): ?>
 <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
 <a class="page-link" href="?action=list&page=<?php echo $i; ?><?php echo $filtroActivo !== '' ? '&activo='.$filtroActivo : ''; ?><?php echo $busqueda ? '&search='.urlencode($busqueda) : ''; ?>">
 <?php echo $i; ?>
 </a>
 </li>
 <?php endfor; ?>
 
 <?php if ($page < $totalPages): ?>
 <li class="page-item">
 <a class="page-link" href="?action=list&page=<?php echo $page+1; ?><?php echo $filtroActivo !== '' ? '&activo='.$filtroActivo : ''; ?><?php echo $busqueda ? '&search='.urlencode($busqueda) : ''; ?>">
 <i class="fas fa-chevron-right"></i>
 </a>
 </li>
 <?php endif; ?>
 </ul>
 </nav>
 <?php endif; ?>
 
 <?php else: ?>
 <div class="text-center py-5">
 <i class="fas fa-paw fa-4x text-muted mb-3"></i>
 <h4 class="text-muted">No se encontraron veterinarios</h4>
 <p class="text-muted">Puedes crear veterinarios desde la gestión de usuarios asignando el rol de veterinario.</p>
 <a href="manage-users.php?action=create&rol=4" class="btn btn-primary">
 <i class="fas fa-plus me-1"></i>Crear Nuevo Veterinario
 </a>
 </div>
 <?php endif; ?>
 </div>
 </div>
 
 <?php elseif ($action === 'create'): ?>
 <!-- Formulario de Creación -->
 <form method="POST" id="veterinarioForm">
 <input type="hidden" name="action" value="create">
 
 <div class="content-card">
 <div class="content-header">
 <i class="fas fa-paw me-2"></i>Seleccionar Usuario Veterinario
 </div>
 <div class="content-body">
 <div class="row">
 <div class="col-md-12 mb-3">
 <label class="form-label">Usuario <span class="text-danger">*</span></label>
 <div class="position-relative">
 <input type="text" 
 id="usuario-search" 
 class="form-control" 
 placeholder="Buscar por nombre, apellido o correo..." 
 autocomplete="off"
 required>
 <input type="hidden" name="usuario_id" id="usuario_id" required>

 <div id="usuario-dropdown" class="dropdown-menu position-absolute w-100" style="max-height: 200px; overflow-y: auto; display: none; z-index: 1050;">
 </div>

 <div id="loading-indicator" class="position-absolute" style="right: 10px; top: 50%; transform: translateY(-50%); display: none;">
 <i class="fas fa-spinner fa-spin text-muted"></i>
 </div>
 </div>
 <small class="text-muted">Escribe al menos 2 caracteres para buscar usuarios con rol de veterinario</small>
 </div>
 </div>
 </div>
 </div>
 
 <div class="d-flex justify-content-between mt-4">
 <a href="?action=list" class="btn btn-secondary">
 <i class="fas fa-arrow-left me-1"></i>Volver
 </a>
 <button type="submit" class="btn btn-primary">
 <i class="fas fa-save me-1"></i>Crear Perfil de Veterinario
 </button>
 </div>
 </form>
 
 <?php elseif ($action === 'edit' && isset($veterinario)): ?>
 <!-- Formulario de Edición -->
 <form method="POST" id="veterinarioForm">
 <input type="hidden" name="action" value="edit">
 <input type="hidden" name="id" value="<?php echo $userId; ?>">
 
 <div class="content-card">
 <div class="content-header">
 <i class="fas fa-paw me-2"></i>Información del Veterinario
 </div>
 <div class="content-body">
 <div class="row">
 <div class="col-md-6 mb-3">
 <label class="form-label">Nombre *</label>
 <input type="text" class="form-control" name="nombre" 
 value="<?php echo htmlspecialchars($veterinario['nombre']); ?>" required>
 </div>
 <div class="col-md-6 mb-3">
 <label class="form-label">Apellido *</label>
 <input type="text" class="form-control" name="apellido" 
 value="<?php echo htmlspecialchars($veterinario['apellido']); ?>" required>
 </div>
 <div class="col-md-6 mb-3">
 <label class="form-label">Email *</label>
 <input type="email" class="form-control" name="email" 
 value="<?php echo htmlspecialchars($veterinario['email']); ?>" required>
 </div>
 <div class="col-md-6 mb-3">
 <label class="form-label">Teléfono</label>
 <input type="tel" class="form-control" name="telefono" 
 value="<?php echo htmlspecialchars($veterinario['telefono'] ?? ''); ?>">
 </div>
 <div class="col-md-6 mb-3">
 <label class="form-label">Contraseña (dejar vacío para no cambiar)</label>
 <input type="password" class="form-control" name="password" minlength="6">
 </div>
 <div class="col-md-6 mb-3">
 <div class="form-check mt-4">
 <input class="form-check-input" type="checkbox" name="activo" id="activo" 
 <?php echo $veterinario['activo'] ? 'checked' : ''; ?>>
 <label class="form-check-label" for="activo">
 Usuario Activo
 </label>
 </div>
 </div>
 </div>
 </div>
 </div>
 
 <div class="d-flex justify-content-between mt-4">
 <a href="?action=list" class="btn btn-secondary">
 <i class="fas fa-arrow-left me-1"></i>Volver
 </a>
 <button type="submit" class="btn btn-primary">
 <i class="fas fa-save me-1"></i>Guardar Cambios
 </button>
 </div>
 </form>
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

 // Toggle Status
 function toggleStatus(userId) {
 if (confirm('¿Estás seguro de cambiar el estado de este veterinario?')) {
 const form = document.createElement('form');
 form.method = 'POST';
 form.innerHTML = `
 <input type="hidden" name="action" value="toggle_status">
 <input type="hidden" name="id" value="${userId}">
 `;
 document.body.appendChild(form);
 form.submit();
 }
 }

 // Delete Veterinario
 function deleteVeterinario(userId, nombre) {
 if (confirm(`¿Estás seguro de eliminar al veterinario "${nombre}"? Esta acción no se puede deshacer.`)) {
 const form = document.createElement('form');
 form.method = 'POST';
 form.innerHTML = `
 <input type="hidden" name="action" value="delete">
 <input type="hidden" name="id" value="${userId}">
 `;
 document.body.appendChild(form);
 form.submit();
 }
 }

 // Función para el buscador de usuarios
 function initUserSearch() { 
 const searchInput = document.getElementById('usuario-search');
 const hiddenInput = document.getElementById('usuario_id');
 const dropdown = document.getElementById('usuario-dropdown');
 const loadingIndicator = document.getElementById('loading-indicator');
 
 if (!searchInput) return;

 let users = [];
 let searchTimeout;

 // Búsqueda con delay
 searchInput.addEventListener('input', function() {
 const query = this.value.trim();
 hiddenInput.value = '';
 
 if (query.length < 2) {
 dropdown.style.display = 'none';
 loadingIndicator.style.display = 'none';
 return;
 }
 
 // Limpiar timeout anterior
 clearTimeout(searchTimeout);
 
 // Mostrar indicador de carga
 loadingIndicator.style.display = 'block';
 dropdown.style.display = 'none';
 
 // Buscar usuarios con delay
 searchTimeout = setTimeout(() => {
 fetch(`?search_users=1&q=${encodeURIComponent(query)}`)
 .then(response => response.json())
 .then(data => {
 users = data;
 loadingIndicator.style.display = 'none';
 mostrarResultados();
 })
 .catch(error => {
 console.error('Error:', error);
 loadingIndicator.style.display = 'none';
 dropdown.innerHTML = '<div class="dropdown-item text-danger">Error al buscar usuarios</div>';
 dropdown.style.display = 'block';
 });
 }, 300);
 });

 // Mostrar resultados
 function mostrarResultados() {
 if (users.length === 0) {
 dropdown.innerHTML = '<div class="dropdown-item text-muted">No se encontraron usuarios con rol veterinario</div>';
 } else {
 dropdown.innerHTML = users.map(user => `
 <div class="dropdown-item" onclick="seleccionarUsuario(${user.id}, '${user.nombre.replace(/'/g, "\\'")}', '${user.apellido.replace(/'/g, "\\'")}', '${user.email.replace(/'/g, "\\'")}')" style="cursor: pointer;">
 <div class="fw-semibold">${user.nombre} ${user.apellido}</div>
 <div class="text-muted small">${user.email}</div>
 </div>
 `).join('');
 }
 dropdown.style.display = 'block';
 }

 // Ocultar al hacer click fuera
 document.addEventListener('click', function(e) {
 if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
 dropdown.style.display = 'none';
 }
 });
 }

 // Función global para seleccionar usuario
 function seleccionarUsuario(id, nombre, apellido, email) {
 document.getElementById('usuario-search').value = `${nombre} ${apellido} (${email})`;
 document.getElementById('usuario_id').value = id;
 document.getElementById('usuario-dropdown').style.display = 'none';
 }

 // Inicializar búsqueda de usuarios si estamos en modo create
 <?php if ($action === 'create'): ?>
 document.addEventListener('DOMContentLoaded', function() {
 initUserSearch();
 
 // Validación del formulario
 const form = document.getElementById('veterinarioForm');
 if (form) {
 form.addEventListener('submit', function(e) {
 const usuarioId = document.getElementById('usuario_id');
 if (!usuarioId || !usuarioId.value) {
 e.preventDefault();
 alert('Por favor selecciona un usuario válido con rol de veterinario');
 document.getElementById('usuario-search').focus();
 return false;
 }
 });
 }
 });
 <?php endif; ?>
 </script>
</body>
</html>

