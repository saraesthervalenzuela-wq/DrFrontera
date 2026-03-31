<?php
/**
 * Gestión de Cupones - Doctor Frontera
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$cuponId = $_GET['id'] ?? null;
$message = '';
$messageType = 'info';

// Manejar AJAX para agregar tipo
if (isset($_POST['ajax_add_tipo']) && $_POST['ajax_add_tipo'] === '1') {
    header('Content-Type: application/json');
    
    $nuevoTipo = trim($_POST['nuevo_tipo'] ?? '');
    
    if (empty($nuevoTipo)) {
        echo json_encode(['success' => false, 'message' => 'El tipo no puede estar vacío']);
        exit;
    }
    
    try {
        $result = $db->select("SHOW COLUMNS FROM cupones LIKE 'tipo'");
        preg_match('/enum\((.*)\)/i', $result[0]['Type'], $matches);
        $tiposActuales = array_map(function($v) {
            return trim($v, "'\"");
        }, str_getcsv($matches[1], ',', "'"));
        
        if (in_array($nuevoTipo, $tiposActuales)) {
            echo json_encode(['success' => false, 'message' => 'Este tipo ya existe']);
            exit;
        }
        
        $tiposActuales[] = $nuevoTipo;
        $enumList = "'" . implode("','", array_map(function($t) {
            return str_replace("'", "''", $t);
        }, $tiposActuales)) . "'";
        
        $alterQuery = "ALTER TABLE cupones MODIFY COLUMN tipo ENUM($enumList) NOT NULL DEFAULT 'Hospital'";
        $db->execute($alterQuery);
        
        echo json_encode(['success' => true, 'tipo' => $nuevoTipo, 'message' => 'Tipo agregado exitosamente']);
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Función para generar códigos de cupón
function generarCodigosCupon($cuponId, $cantidad, $prefijo = 'CUP') {
    global $db;
    
    try {
        $codigos = [];
        for ($i = 1; $i <= $cantidad; $i++) {
            $numero = str_pad($i, 3, '0', STR_PAD_LEFT);
            $codigo = $prefijo . $cuponId . $numero;
            $codigos[] = [
                'cupon_id' => $cuponId,
                'codigo' => $codigo
            ];
        }
        
        // Insertar códigos en lotes
        $values = [];
        $params = [];
        foreach ($codigos as $codigo) {
            $values[] = "(?, ?)";
            $params[] = $codigo['cupon_id'];
            $params[] = $codigo['codigo'];
        }
        
        $sql = "INSERT INTO cupon_codigos (cupon_id, codigo) VALUES " . implode(', ', $values);
        $result = $db->execute($sql, $params);
        
        error_log("✅ Códigos generados: " . count($codigos) . " para cupón ID: $cuponId");
        return $result;
        
    } catch (Exception $e) {
        error_log("❌ ERROR generando códigos: " . $e->getMessage());
        throw $e;
    }
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax_add_tipo'])) {
    try {
        if ($action === 'create' || $action === 'edit') {
            // CORREGIDO: Verificar correctamente el checkbox de ilimitado
            $esIlimitado = isset($_POST['cantidad_ilimitada']) && $_POST['cantidad_ilimitada'] == '1';
            
            // DEBUG: Log para ver qué se está recibiendo
            error_log("POST cantidad_ilimitada: " . (isset($_POST['cantidad_ilimitada']) ? $_POST['cantidad_ilimitada'] : 'NO SET'));
            error_log("POST cantidad_total: " . ($_POST['cantidad_total'] ?? 'NO SET'));
            
            $data = [
                'nombre' => sanitize($_POST['nombre']),
                'tipo' => $_POST['tipo'],
                'descripcion' => sanitize($_POST['descripcion'] ?? ''),
                'cantidad_total' => $esIlimitado ? 0 : (int)($_POST['cantidad_total'] ?? 0),
                'cantidad_ilimitada' => $esIlimitado ? 1 : 0,
                'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?: null
            ];
            
            $instituciones = $_POST['instituciones'] ?? [];
            
            // Validaciones
            if (empty($data['nombre'])) {
                throw new Exception('El nombre del cupón es obligatorio');
            }
            
            // CORREGIDO: Validación más clara
            if (!$esIlimitado && $data['cantidad_total'] <= 0) {
                throw new Exception('La cantidad debe ser mayor a 0 o marcar como ilimitado');
            }
            
            if (empty($instituciones)) {
                throw new Exception('Debe seleccionar al menos una institución');
            }
            
            // Subir imagen del cupón (logo/icono)
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['imagen'], 'cupones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['imagen'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }

            // Subir imagen de fondo para la tarjeta
            if (isset($_FILES['bg_imagen']) && $_FILES['bg_imagen']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['bg_imagen'], 'cupones/backgrounds', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['bg_imagen'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }

            // Subir imagen oficial del cupón (para mostrar al reclamar)
            if (isset($_FILES['imagen_oficial']) && $_FILES['imagen_oficial']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['imagen_oficial'], 'cupones/oficiales', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['imagen_oficial'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }
            
            if ($action === 'create') {
            // Iniciar transacción
            $db->beginTransaction();
    
            try {
                // 1. CREAR CUPÓN
                $fields = implode(', ', array_keys($data));
                $placeholders = implode(', ', array_fill(0, count($data), '?'));
                $sql = "INSERT INTO cupones ($fields) VALUES ($placeholders)";
        
                error_log("=== CREANDO CUPÓN ===");
                error_log("SQL: " . $sql);
                error_log("Data: " . print_r($data, true));
        
                // Ejecutar INSERT
                $cuponId = $db->execute($sql, array_values($data));
        
                // CRÍTICO: Verificar que obtuvimos un ID válido
                if (!$cuponId || $cuponId === 0) {
                    // Intentar obtener el último ID manualmente
                    $lastIdQuery = $db->selectOne("SELECT LAST_INSERT_ID() as id");
                    $cuponId = $lastIdQuery['id'] ?? 0;
                    error_log("ID obtenido con LAST_INSERT_ID(): " . $cuponId);
                }
        
                if (!$cuponId || $cuponId === 0) {
                    throw new Exception('No se pudo obtener el ID del cupón creado');
                }
        
                error_log("✅ Cupón creado con ID: $cuponId");
                
                // 2. INSERTAR INSTITUCIONES
                if (!empty($instituciones)) {
                    foreach ($instituciones as $instId) {
                        $instId = (int)$instId;
                        $insertInst = $db->execute(
                            "INSERT INTO cupon_instituciones (cupon_id, institucion_id) VALUES (?, ?)",
                            [$cuponId, $instId]
                        );
                
                        if (!$insertInst) {
                            error_log("❌ Error insertando institución ID: $instId");
                        } else {
                            error_log("✅ Institución $instId asociada");
                        }
                    }
                }
        
                // 3. GENERAR CÓDIGOS (solo si NO es ilimitado)
                $cantidadGenerada = 0;
                if (!$data['cantidad_ilimitada'] && $data['cantidad_total'] > 0) {
                    error_log("🎟️ Generando {$data['cantidad_total']} códigos...");
            
                    try {
                        // Generar códigos en lotes de 100
                        $cantidad = (int)$data['cantidad_total'];
                        $batchSize = 100;
                        $batches = ceil($cantidad / $batchSize);
                
                        for ($batch = 0; $batch < $batches; $batch++) {
                            $startNum = ($batch * $batchSize) + 1;
                            $endNum = min(($batch + 1) * $batchSize, $cantidad);
                            
                            $values = [];
                            $params = [];
                    
                            for ($i = $startNum; $i <= $endNum; $i++) {
                                $numero = str_pad($i, 3, '0', STR_PAD_LEFT);
                                $codigo = 'CUP' . $cuponId . $numero;
                        
                                $values[] = "(?, ?)";
                                $params[] = $cuponId;
                                $params[] = $codigo;
                            }
                    
                            $sqlCodigos = "INSERT INTO cupon_codigos (cupon_id, codigo) VALUES " . implode(', ', $values);
                        
                            if ($db->execute($sqlCodigos, $params)) {
                                $cantidadGenerada += count($values);
                                error_log("✅ Batch $batch generado: " . count($values) . " códigos");
                            } else {
                                throw new Exception("Error generando batch $batch de códigos");
                            }
                        }
                
                        error_log("✅ Total códigos generados: $cantidadGenerada");
                
                    } catch (Exception $e) {
                        error_log("❌ Error generando códigos: " . $e->getMessage());
                        throw new Exception("Error al generar códigos: " . $e->getMessage());
                    }
                } else {
                    error_log("♾️ Cupón ilimitado - No se generan códigos ahora");
                }
        
                // 4. COMMIT - Todo salió bien
                $db->commit();
                
                // Mensaje de éxito
                if ($data['cantidad_ilimitada']) {
                    $_SESSION['message'] = 'Cupón ilimitado creado exitosamente';
                } else {
                    $_SESSION['message'] = "Cupón creado exitosamente con $cantidadGenerada código(s) generado(s)";
                }
                $_SESSION['messageType'] = 'success';
        
                // Redirigir
                header('Location: manage-cupons.php');
                exit;
            
            } catch (Exception $e) {
                // ROLLBACK en caso de error
                $db->rollback();
                
                error_log("❌ Error completo: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
            
                $_SESSION['message'] = 'Error al crear cupón: ' . $e->getMessage();
                $_SESSION['messageType'] = 'error';
        
                // NO redirigir, mostrar el error en la misma página
                $message = $_SESSION['message'];
                $messageType = $_SESSION['messageType'];
            }
        }
            
        } elseif ($action === 'delete' && $cuponId) {
            // CORREGIDO: Eliminar cupón
            if ($db->execute("DELETE FROM cupones WHERE id = ?", [$cuponId])) {
                $_SESSION['message'] = 'Cupón eliminado exitosamente';
                $_SESSION['messageType'] = 'success';
            } else {
                $_SESSION['message'] = 'Error al eliminar el cupón';
                $_SESSION['messageType'] = 'error';
            }
            header('Location: manage-cupons.php');
            exit;
            
        } elseif ($action === 'toggle_status' && $cuponId) {
            $current = $db->selectOne("SELECT activo FROM cupones WHERE id = ?", [$cuponId]);
            $newValue = $current['activo'] ? 0 : 1;
            
            if ($db->execute("UPDATE cupones SET activo = ? WHERE id = ?", [$newValue, $cuponId])) {
                $_SESSION['message'] = $newValue ? 'Cupón activado' : 'Cupón desactivado';
                $_SESSION['messageType'] = 'success';
            } else {
                $_SESSION['message'] = 'Error al cambiar estado';
                $_SESSION['messageType'] = 'error';
            }
            header('Location: manage-cupons.php');
            exit;
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Manejar eliminación por GET
if ($action === 'delete' && $cuponId && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($db->execute("DELETE FROM cupones WHERE id = ?", [$cuponId])) {
        $_SESSION['message'] = 'Cupón eliminado exitosamente';
        $_SESSION['messageType'] = 'success';
    } else {
        $_SESSION['message'] = 'Error al eliminar el cupón';
        $_SESSION['messageType'] = 'error';
    }
    header('Location: manage-cupons.php');
    exit;
}

// Manejar toggle status por GET
if ($action === 'toggle_status' && $cuponId && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $current = $db->selectOne("SELECT activo FROM cupones WHERE id = ?", [$cuponId]);
    if ($current) {
        $newValue = $current['activo'] ? 0 : 1;
        if ($db->execute("UPDATE cupones SET activo = ? WHERE id = ?", [$newValue, $cuponId])) {
            $_SESSION['message'] = $newValue ? 'Cupón activado' : 'Cupón desactivado';
            $_SESSION['messageType'] = 'success';
        }
    }
    header('Location: manage-cupons.php');
    exit;
}

// Mostrar mensajes de sesión
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $messageType = $_SESSION['messageType'] ?? 'info';
    unset($_SESSION['message']);
    unset($_SESSION['messageType']);
}

// Obtener datos según la acción
if ($action === 'list') {
    $cupones = $db->select("
        SELECT c.*, 
               GROUP_CONCAT(DISTINCT i.nombre SEPARATOR ', ') as instituciones,
               (SELECT COUNT(*) FROM cupon_codigos cc WHERE cc.cupon_id = c.id) as codigos_generados,
               (SELECT COUNT(*) FROM cupon_codigos cc WHERE cc.cupon_id = c.id AND cc.canjeado = 1) as codigos_canjeados,
               (SELECT COUNT(*) FROM cupon_codigos cc WHERE cc.cupon_id = c.id AND cc.asignado_a_usuario_id IS NOT NULL) as codigos_asignados
        FROM cupones c
        LEFT JOIN cupon_instituciones ci ON c.id = ci.cupon_id
        LEFT JOIN instituciones i ON ci.institucion_id = i.id
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    
} elseif ($action === 'edit' && $cuponId) {
    $cupon = $db->selectOne("SELECT * FROM cupones WHERE id = ?", [$cuponId]);
    if (!$cupon) {
        $_SESSION['message'] = 'Cupón no encontrado';
        $_SESSION['messageType'] = 'error';
        header('Location: manage-cupons.php');
        exit;
    } else {
        // Obtener instituciones del cupón
        $institucionesSeleccionadas = $db->select(
            "SELECT institucion_id FROM cupon_instituciones WHERE cupon_id = ?", 
            [$cuponId]
        );
        $institucionesIds = array_column($institucionesSeleccionadas, 'institucion_id');
        
        // Obtener códigos generados
        $codigos = $db->select("
            SELECT cc.*, u1.nombre as asignado_nombre, u2.nombre as medico_nombre
            FROM cupon_codigos cc
            LEFT JOIN usuarios u1 ON cc.asignado_a_usuario_id = u1.id
            LEFT JOIN usuarios u2 ON cc.canjeado_por_medico_id = u2.id
            WHERE cc.cupon_id = ?
            ORDER BY cc.codigo
        ", [$cuponId]);
    }
}

// Obtener tipos de cupón disponibles
$enumQuery = "SHOW COLUMNS FROM cupones LIKE 'tipo'";
$enumResult = $db->select($enumQuery);
$enumType = $enumResult[0]['Type'];

preg_match('/^enum\((.+)\)$/', $enumType, $matches);
$enumValues = array();
if (isset($matches[1])) {
    $enumString = $matches[1];
    $enumValues = array_map(function($value) {
        return trim($value, "'\"");
    }, str_getcsv($enumString, ',', "'"));
}

$tipos = $enumValues;

// Obtener instituciones activas
$instituciones = $db->select("
    SELECT id, nombre, tipo, ciudad 
    FROM instituciones 
    WHERE activo = 1 
    ORDER BY nombre
");

$pageTitle = $action === 'create' ? 'Crear Cupón' : 
            ($action === 'edit' ? 'Editar Cupón' : 'Gestión de Cupones');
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

        /* Cupón Cards */
        .cupon-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            overflow: hidden;
            border-left: 5px solid var(--admin-info);
        }

        .cupon-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .cupon-header {
            background: linear-gradient(135deg, var(--admin-info) 0%, #5dade2 100%);
            color: white;
            padding: 20px;
            position: relative;
        }

        .cupon-image {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: cover;
            background: white;
            padding: 5px;
            margin-bottom: 15px;
        }

        .cupon-info {
            padding: 20px;
        }

        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-badge.active {
            background: var(--admin-success);
            color: white;
        }

        .status-badge.inactive {
            background: var(--admin-danger);
            color: white;
        }

        .type-badge {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 4px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Stats Cards */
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
        }

        .content-body {
            padding: 25px;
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

        /* Institution Search */
        .institution-search {
            margin-bottom: 15px;
        }

        .institution-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .stat-icon {
                display: none;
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
                    <i class="fas fa-plus me-1"></i>Nuevo Cupón
                </a>
                <?php endif; ?>
                <span class="me-3">
                    <i class="fas fa-user-circle me-2"></i>
                    <?php 
                    $currentUser = getCurrentUser();
                    echo htmlspecialchars($currentUser['nombre'] . ' ' . ($currentUser['apellido'] ?? '')); 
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
                <!-- Statistics -->
                <?php
                $totalCupones = $db->selectOne("SELECT COUNT(*) as total FROM cupones")['total'] ?? 0;
                $cuponesActivos = $db->selectOne("SELECT COUNT(*) as total FROM cupones WHERE activo = 1")['total'] ?? 0;
                $codigosGenerados = $db->selectOne("SELECT COUNT(*) as total FROM cupon_codigos")['total'] ?? 0;
                $codigosCanjeados = $db->selectOne("SELECT COUNT(*) as total FROM cupon_codigos WHERE canjeado = 1")['total'] ?? 0;
                ?>
                
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card primary" >
                            <div class="stat-number text-primary"><?php echo $totalCupones; ?></div>
                            <div class="stat-label">Total Cupones</div>
                            <i class="fas fa-ticket-alt stat-icon text-primary"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card success"  data-aos-delay="100">
                            <div class="stat-number text-success"><?php echo $cuponesActivos; ?></div>
                            <div class="stat-label">Activos</div>
                            <i class="fas fa-check-circle stat-icon text-success"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card info"  data-aos-delay="200">
                            <div class="stat-number text-info"><?php echo $codigosGenerados; ?></div>
                            <div class="stat-label">Códigos Generados</div>
                            <i class="fas fa-qrcode stat-icon text-info"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card warning"  data-aos-delay="300">
                            <div class="stat-number text-warning"><?php echo $codigosCanjeados; ?></div>
                            <div class="stat-label">Canjeados</div>
                            <i class="fas fa-shopping-cart stat-icon text-warning"></i>
                        </div>
                    </div>
                </div>

                <!-- Lista de Cupones -->
                <div class="row">
                    <?php if (!empty($cupones)): ?>
                        <?php foreach ($cupones as $index => $cupon): ?>
                        <div class="col-lg-6 col-xl-4"  data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="cupon-card">
                                <div class="cupon-header">
                                    <?php if ($cupon['activo']): ?>
                                        <div class="status-badge active">
                                            <i class="fas fa-check-circle me-1"></i>Activo
                                        </div>
                                    <?php else: ?>
                                        <div class="status-badge inactive">
                                            <i class="fas fa-times-circle me-1"></i>Inactivo
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="text-center">
                                        <?php if (!empty($cupon['imagen'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($cupon['imagen']); ?>" 
                                                 class="cupon-image" alt="<?php echo htmlspecialchars($cupon['nombre']); ?>">
                                        <?php else: ?>
                                            <div class="cupon-image bg-light d-flex align-items-center justify-content-center mx-auto">
                                                <i class="fas fa-ticket-alt fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <h5 class="mb-2"><?php echo htmlspecialchars($cupon['nombre']); ?></h5>
                                        <span class="type-badge"><?php echo htmlspecialchars($cupon['tipo']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="cupon-info">
                                    <?php if ($cupon['descripcion']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">Descripción:</small>
                                        <p class="mb-0"><?php echo htmlspecialchars(substr($cupon['descripcion'], 0, 100)) . (strlen($cupon['descripcion']) > 100 ? '...' : ''); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">Instituciones:</small>
                                        <p class="mb-0"><?php echo htmlspecialchars($cupon['instituciones'] ?? 'No especificadas'); ?></p>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">Códigos:</small>
                                            <p class="mb-0 fw-bold">
                                                <?php if ($cupon['cantidad_ilimitada']): ?>
                                                    <span class="text-success">Ilimitado</span>
                                                <?php else: ?>
                                                    <?php echo $cupon['codigos_generados']; ?> generados
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Canjeados:</small>
                                            <p class="mb-0 fw-bold text-warning"><?php echo $cupon['codigos_canjeados']; ?></p>
                                        </div>
                                    </div>
                                    
                                    <?php if ($cupon['fecha_vencimiento']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">Vence:</small>
                                        <p class="mb-0"><?php echo formatDate($cupon['fecha_vencimiento'], 'd/m/Y'); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Acciones -->
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="?action=edit&id=<?php echo $cupon['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-edit me-1"></i>Editar
                                        </a>
                                        
                                        <a href="?action=toggle_status&id=<?php echo $cupon['id']; ?>" 
                                           class="btn btn-<?php echo $cupon['activo'] ? 'warning' : 'success'; ?> btn-sm"
                                           onclick="return confirm('¿Estás seguro?')">
                                            <i class="fas fa-<?php echo $cupon['activo'] ? 'pause' : 'play'; ?> me-1"></i>
                                            <?php echo $cupon['activo'] ? 'Desactivar' : 'Activar'; ?>
                                        </a>
                                        
                                        <a href="?action=delete&id=<?php echo $cupon['id']; ?>" 
                                           class="btn btn-outline-danger btn-sm"
                                           onclick="return confirm('¿Estás seguro de eliminar este cupón? Esta acción no se puede deshacer.')">
                                            <i class="fas fa-trash me-1"></i>Eliminar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-ticket-alt fa-5x text-muted mb-4"></i>
                                <h4 class="text-muted">No hay cupones creados</h4>
                                <p class="text-muted">Crea tu primer cupón para comenzar</p>
                                <a href="?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Crear primer cupón
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulario de Crear/Editar Cupón -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <!-- Información Básica -->
                        <div class="col-lg-8">
                            <div class="content-card" >
                                <h5 class="content-header">
                                    <i class="fas fa-info-circle me-2"></i>Información Básica
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-md-8 mb-3">
                                            <label for="nombre" class="form-label">
                                                <i class="fas fa-ticket-alt me-2"></i>Nombre del Cupón *
                                            </label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                                   value="<?php echo htmlspecialchars($cupon['nombre'] ?? ''); ?>" 
                                                   required maxlength="200">
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label for="tipo" class="form-label d-flex justify-content-between align-items-center">
                                                <span><i class="fas fa-tag me-2"></i>Tipo *</span>
                                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addTipoModal" style="font-size: 0.75rem;">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </label>
                                            <select class="form-select" id="tipo" name="tipo" required>
                                                <option value="">Seleccionar tipo</option>
                                                <?php foreach ($tipos as $tipo): ?>
                                                    <option value="<?php echo htmlspecialchars($tipo); ?>" 
                                                            <?php echo (isset($cupon['tipo']) && $cupon['tipo'] === $tipo) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($tipo); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="descripcion" class="form-label">
                                            <i class="fas fa-align-left me-2"></i>Descripción
                                        </label>
                                        <textarea class="form-control" id="descripcion" name="descripcion" 
                                                  rows="4" maxlength="500"><?php echo htmlspecialchars($cupon['descripcion'] ?? ''); ?></textarea>
                                        <div class="form-text">Máximo 500 caracteres</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="imagen" class="form-label">
                                            <i class="fas fa-image me-2"></i>Imagen del Cupón (Logo/Icono)
                                        </label>
                                        <input type="file" class="form-control" id="imagen" name="imagen"
                                               accept="image/*">
                                        <?php if (isset($cupon['imagen']) && !empty($cupon['imagen'])): ?>
                                            <div class="mt-2">
                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($cupon['imagen']); ?>"
                                                     alt="Imagen actual" style="max-width: 200px; max-height: 150px;" class="img-thumbnail">
                                            </div>
                                        <?php endif; ?>
                                        <div class="form-text">Logo o icono que aparece en la tarjeta del cupón</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="bg_imagen" class="form-label">
                                            <i class="fas fa-images me-2"></i>Imagen de Fondo (Tarjeta)
                                        </label>
                                        <input type="file" class="form-control" id="bg_imagen" name="bg_imagen"
                                               accept="image/*">
                                        <?php if (isset($cupon['bg_imagen']) && !empty($cupon['bg_imagen'])): ?>
                                            <div class="mt-2">
                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($cupon['bg_imagen']); ?>"
                                                     alt="Fondo actual" style="max-width: 200px; max-height: 150px;" class="img-thumbnail">
                                            </div>
                                        <?php endif; ?>
                                        <div class="form-text">Imagen de fondo para la tarjeta del cupón en la cuponera</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="imagen_oficial" class="form-label">
                                            <i class="fas fa-file-image me-2"></i>Imagen Oficial del Cupón
                                        </label>
                                        <input type="file" class="form-control" id="imagen_oficial" name="imagen_oficial"
                                               accept="image/*">
                                        <?php if (isset($cupon['imagen_oficial']) && !empty($cupon['imagen_oficial'])): ?>
                                            <div class="mt-2">
                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($cupon['imagen_oficial']); ?>"
                                                     alt="Cupón oficial" style="max-width: 300px; max-height: 200px;" class="img-thumbnail">
                                            </div>
                                        <?php endif; ?>
                                        <div class="form-text">Imagen oficial que se muestra al reclamar el cupón (con espacio para el código)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Instituciones -->
                            <div class="content-card"  data-aos-delay="100">
                                <h5 class="content-header">
                                    <i class="fas fa-hospital me-2"></i>Instituciones Asociadas *
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <p class="text-muted">Selecciona las instituciones donde estará disponible este cupón:</p>
                                        
                                        <!-- NUEVO: Buscador de instituciones -->
                                        <div class="institution-search mb-3">
                                            <input type="text" class="form-control" id="searchInstitution" 
                                                   placeholder="🔍 Buscar institución...">
                                        </div>
                                        
                                        <div class="institution-list">
                                            <div class="row" id="institutionCheckboxes">
                                                <?php foreach ($instituciones as $institucion): ?>
                                                <div class="col-md-6 mb-2 institution-item" 
                                                     data-name="<?php echo strtolower(htmlspecialchars($institucion['nombre'])); ?>"
                                                     data-type="<?php echo strtolower(htmlspecialchars($institucion['tipo'])); ?>"
                                                     data-city="<?php echo strtolower(htmlspecialchars($institucion['ciudad'])); ?>">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" 
                                                               name="instituciones[]" 
                                                               value="<?php echo $institucion['id']; ?>" 
                                                               id="inst_<?php echo $institucion['id']; ?>"
                                                               <?php echo (isset($institucionesIds) && in_array($institucion['id'], $institucionesIds)) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="inst_<?php echo $institucion['id']; ?>">
                                                            <?php echo htmlspecialchars($institucion['nombre']); ?>
                                                            <small class="text-muted">(<?php echo htmlspecialchars($institucion['tipo']); ?> - <?php echo htmlspecialchars($institucion['ciudad']); ?>)</small>
                                                        </label>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        
                                        <?php if (empty($instituciones)): ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            No hay instituciones activas. 
                                            <a href="manage-institutions.php" class="alert-link">Crear instituciones primero</a>.
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Configuración y Cantidad -->
                        <div class="col-lg-4">
                            <!-- Cantidad -->
                            <div class="content-card"  data-aos-delay="150">
                                <h5 class="content-header">
                                    <i class="fas fa-hashtag me-2"></i>Cantidad
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="cantidad_ilimitada" 
                                                   name="cantidad_ilimitada" value="1"
                                                   <?php echo (isset($cupon['cantidad_ilimitada']) && $cupon['cantidad_ilimitada']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="cantidad_ilimitada">
                                                Cupón ilimitado
                                            </label>
                                        </div>
                                        
                                        <div id="cantidadContainer" style="<?php echo (isset($cupon['cantidad_ilimitada']) && $cupon['cantidad_ilimitada']) ? 'display: none;' : ''; ?>">
                                            <label for="cantidad_total" class="form-label">Cantidad total *</label>
                                            <input type="number" class="form-control" id="cantidad_total" 
                                                   name="cantidad_total" min="1" max="10000"
                                                   value="<?php echo $cupon['cantidad_total'] ?? 100; ?>">
                                            <div class="form-text">Número de códigos únicos a generar</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Fecha de Vencimiento -->
                            <div class="content-card"  data-aos-delay="200">
                                <h5 class="content-header">
                                    <i class="fas fa-calendar-alt me-2"></i>Vigencia
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <label for="fecha_vencimiento" class="form-label">Fecha de vencimiento</label>
                                        <input type="date" class="form-control" id="fecha_vencimiento" 
                                               name="fecha_vencimiento" 
                                               value="<?php echo $cupon['fecha_vencimiento'] ?? ''; ?>"
                                               min="<?php echo date('Y-m-d'); ?>">
                                        <div class="form-text">Dejar vacío para que no expire</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Acciones -->
                            <div class="content-card"  data-aos-delay="250">
                                <h5 class="content-header">
                                    <i class="fas fa-cog me-2"></i>Acciones
                                </h5>
                                <div class="content-body">
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-admin">
                                            <i class="fas fa-save me-2"></i>
                                            <?php echo $action === 'create' ? 'Crear Cupón' : 'Actualizar Cupón'; ?>
                                        </button>
                                        
                                        <a href="manage-cupons.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-2"></i>Cancelar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if ($action === 'edit' && isset($codigos)): ?>
                <!-- Lista de Códigos Generados -->
                <div class="content-card mt-4" >
                    <h5 class="content-header">
                        <i class="fas fa-qrcode me-2"></i>Códigos Generados
                        <span class="badge bg-light text-dark ms-2"><?php echo count($codigos); ?> códigos</span>
                    </h5>
                    <div class="content-body">
                        <?php if (!empty($codigos)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Estado</th>
                                            <th>Asignado a</th>
                                            <th>Médico Canjeó</th>
                                            <th>Fecha Canje</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($codigos as $codigo): ?>
                                        <tr>
                                            <td><code><?php echo htmlspecialchars($codigo['codigo']); ?></code></td>
                                            <td>
                                                <?php if ($codigo['canjeado']): ?>
                                                    <span class="badge bg-danger">Canjeado</span>
                                                <?php elseif ($codigo['asignado_a_usuario_id']): ?>
                                                    <span class="badge bg-warning">Asignado</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Disponible</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo $codigo['asignado_nombre'] ? htmlspecialchars($codigo['asignado_nombre']) : '-'; ?>
                                            </td>
                                            <td>
                                                <?php echo $codigo['medico_nombre'] ? htmlspecialchars($codigo['medico_nombre']) : '-'; ?>
                                            </td>
                                            <td>
                                                <?php echo $codigo['fecha_canje'] ? formatDate($codigo['fecha_canje'], 'd/m/Y H:i') : '-'; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-qrcode fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No se han generado códigos para este cupón</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal para agregar tipo -->
    <div class="modal fade" id="addTipoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Nuevo Tipo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nuevo_tipo" class="form-label">Nombre del tipo</label>
                        <input type="text" class="form-control" id="nuevo_tipo" placeholder="Ej: Consulta, Emergencia, etc.">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnAgregarTipo">Agregar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & AOS JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Inicializar AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Toggle sidebar
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const main = document.getElementById('main');
            
            sidebar.classList.toggle('collapsed');
            main.classList.toggle('expanded');
        });

        // Toggle cantidad ilimitada
        const cantidadCheckbox = document.getElementById('cantidad_ilimitada');
        if (cantidadCheckbox) {
            cantidadCheckbox.addEventListener('change', function() {
                const container = document.getElementById('cantidadContainer');
                const cantidadInput = document.getElementById('cantidad_total');
                
                if (this.checked) {
                    container.style.display = 'none';
                    cantidadInput.removeAttribute('required');
                    cantidadInput.value = '0'; // Asegurar que sea 0 cuando es ilimitado
                } else {
                    container.style.display = 'block';
                    cantidadInput.setAttribute('required', 'required');
                    if (!cantidadInput.value || cantidadInput.value === '0') {
                        cantidadInput.value = '100'; // Valor por defecto
                    }
                }
            });
        }

        // NUEVO: Buscador de instituciones
        const searchInput = document.getElementById('searchInstitution');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const items = document.querySelectorAll('.institution-item');
                
                items.forEach(item => {
                    const name = item.getAttribute('data-name');
                    const type = item.getAttribute('data-type');
                    const city = item.getAttribute('data-city');
                    
                    if (name.includes(searchTerm) || type.includes(searchTerm) || city.includes(searchTerm)) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }

        // Agregar nuevo tipo
        const btnAgregarTipo = document.getElementById('btnAgregarTipo');
        if (btnAgregarTipo) {
            btnAgregarTipo.addEventListener('click', function() {
                const nuevoTipo = document.getElementById('nuevo_tipo').value.trim();
                
                if (!nuevoTipo) {
                    alert('Por favor ingresa un nombre para el tipo');
                    return;
                }
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'ajax_add_tipo=1&nuevo_tipo=' + encodeURIComponent(nuevoTipo)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Agregar la nueva opción al select
                        const select = document.getElementById('tipo');
                        const option = document.createElement('option');
                        option.value = data.tipo;
                        option.textContent = data.tipo;
                        option.selected = true;
                        select.appendChild(option);
                        
                        // Cerrar modal y limpiar
                        const modal = bootstrap.Modal.getInstance(document.getElementById('addTipoModal'));
                        modal.hide();
                        document.getElementById('nuevo_tipo').value = '';
                        
                        alert(data.message);
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al agregar el tipo');
                });
            });
        }
    </script>
</body>
</html>