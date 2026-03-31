<?php
/**
 * Cuponera Pública - Doctor Frontera
 * Interfaz para ver y reclamar cupones
 */

// CORREGIDO: Rutas desde la raíz
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/functions.php';

$db = getDB();

// Parámetros de filtro y búsqueda
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$tipo = $_GET['tipo'] ?? '';
$institucion = $_GET['institucion'] ?? '';
$busqueda = trim($_GET['search'] ?? '');

// Construir WHERE clause - solo cupones activos y no vencidos
$whereConditions = [
    'c.activo = 1',
    '(c.fecha_vencimiento IS NULL OR c.fecha_vencimiento >= CURDATE())'
];
$params = [];

if ($tipo) {
    $whereConditions[] = "c.tipo = ?";
    $params[] = $tipo;
}

if ($institucion) {
    $whereConditions[] = "ci.institucion_id = ?";
    $params[] = $institucion;
}

if ($busqueda) {
    $whereConditions[] = "(c.nombre LIKE ? OR c.descripcion LIKE ? OR c.tipo LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// CORREGIDO: Consulta principal con GROUP BY correcto
$cupones = $db->select("
    SELECT c.id, c.nombre, c.tipo, c.descripcion, c.imagen, c.bg_imagen, c.imagen_oficial, c.cantidad_ilimitada, c.fecha_vencimiento, c.activo,
           GROUP_CONCAT(DISTINCT i.nombre ORDER BY i.nombre SEPARATOR ', ') as instituciones_nombres,
           COUNT(DISTINCT cc.id) as codigos_totales,
           COUNT(DISTINCT CASE WHEN cc.asignado_a_usuario_id IS NULL AND cc.canjeado = 0 THEN cc.id END) as codigos_disponibles,
           COUNT(DISTINCT CASE WHEN cc.canjeado = 1 THEN cc.id END) as codigos_canjeados
    FROM cupones c
    LEFT JOIN cupon_instituciones ci ON c.id = ci.cupon_id
    LEFT JOIN instituciones i ON ci.institucion_id = i.id
    LEFT JOIN cupon_codigos cc ON c.id = cc.cupon_id
    $whereClause
    GROUP BY c.id, c.nombre, c.tipo, c.descripcion, c.imagen, c.bg_imagen, c.imagen_oficial, c.cantidad_ilimitada, c.fecha_vencimiento, c.activo
    HAVING (c.cantidad_ilimitada = 1 OR codigos_disponibles > 0)
    ORDER BY c.created_at DESC
    LIMIT ? OFFSET ?
", array_merge($params, [$perPage, $offset]));

// Contar total para paginación
$countQuery = "
    SELECT COUNT(DISTINCT subquery.id) as total
    FROM (
        SELECT c.id, c.cantidad_ilimitada,
               COUNT(DISTINCT CASE WHEN cc.asignado_a_usuario_id IS NULL AND cc.canjeado = 0 THEN cc.id END) as codigos_disponibles
        FROM cupones c
        LEFT JOIN cupon_instituciones ci ON c.id = ci.cupon_id
        LEFT JOIN cupon_codigos cc ON c.id = cc.cupon_id
        $whereClause
        GROUP BY c.id, c.cantidad_ilimitada
        HAVING (c.cantidad_ilimitada = 1 OR codigos_disponibles > 0)
    ) as subquery
";

$totalResult = $db->select($countQuery, $params);
$totalCupones = $totalResult[0]['total'] ?? 0;
$totalPages = ceil($totalCupones / $perPage);

// Obtener tipos para filtro
$tipos = $db->select("
    SELECT DISTINCT c.tipo, COUNT(*) as total 
    FROM cupones c
    WHERE c.activo = 1 AND (c.fecha_vencimiento IS NULL OR c.fecha_vencimiento >= CURDATE())
    GROUP BY c.tipo 
    ORDER BY c.tipo
");

// Obtener instituciones para filtro
$instituciones = $db->select("
    SELECT DISTINCT i.id, i.nombre, COUNT(*) as total
    FROM instituciones i
    JOIN cupon_instituciones ci ON i.id = ci.institucion_id
    JOIN cupones c ON ci.cupon_id = c.id
    WHERE i.activo = 1 AND c.activo = 1 AND (c.fecha_vencimiento IS NULL OR c.fecha_vencimiento >= CURDATE())
    GROUP BY i.id, i.nombre
    ORDER BY i.nombre
");

// Procesar reclamo de cupón (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para reclamar cupones']);
        exit;
    }
    
    if ($_POST['action'] === 'reclamar_cupon') {
        $cuponId = (int)$_POST['cupon_id'];
        $userId = getCurrentUser()['id'];
        
        try {
            $db->beginTransaction();
            
            // Verificar que el cupón existe y está activo
            $cupon = $db->selectOne("
                SELECT c.*, GROUP_CONCAT(DISTINCT i.nombre ORDER BY i.nombre SEPARATOR ', ') as instituciones_nombres
                FROM cupones c
                LEFT JOIN cupon_instituciones ci ON c.id = ci.cupon_id
                LEFT JOIN instituciones i ON ci.institucion_id = i.id
                WHERE c.id = ? AND c.activo = 1 AND (c.fecha_vencimiento IS NULL OR c.fecha_vencimiento >= CURDATE())
                GROUP BY c.id
            ", [$cuponId]);
            
            if (!$cupon) {
                throw new Exception('Cupón no válido o expirado');
            }
            
            // Si no es ilimitado, buscar un código disponible
            if (!$cupon['cantidad_ilimitada']) {
                $codigoDisponible = $db->selectOne("
                    SELECT id, codigo FROM cupon_codigos 
                    WHERE cupon_id = ? AND asignado_a_usuario_id IS NULL AND canjeado = 0 
                    LIMIT 1
                ", [$cuponId]);
                
                if (!$codigoDisponible) {
                    throw new Exception('No hay cupones disponibles');
                }
                
                // Asignar el código al usuario
                $db->execute("
                    UPDATE cupon_codigos 
                    SET asignado_a_usuario_id = ?, fecha_asignacion = NOW() 
                    WHERE id = ?
                ", [$userId, $codigoDisponible['id']]);
                
                $codigoAsignado = $codigoDisponible['codigo'];
                
            } else {
                // Para cupones ilimitados, generar un código único
                $codigoBase = 'CUP' . $cuponId;
                $timestamp = time();
                $codigoAsignado = $codigoBase . 'INF' . $timestamp;
                
                // Insertar el nuevo código
                $db->execute("
                    INSERT INTO cupon_codigos (cupon_id, codigo, asignado_a_usuario_id, fecha_asignacion) 
                    VALUES (?, ?, ?, NOW())
                ", [$cuponId, $codigoAsignado, $userId]);
            }
            
            $db->commit();

            echo json_encode([
                'success' => true,
                'codigo' => $codigoAsignado,
                'cupon_nombre' => $cupon['nombre'],
                'imagen_oficial' => $cupon['imagen_oficial'] ?? null,
                'message' => 'Cupón reclamado exitosamente'
            ]);
            
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // Funcionalidad para médicos - canjear cupón
    if ($_POST['action'] === 'canjear_cupon') {
        $currentUser = getCurrentUser();
        
        // Verificar que sea médico
        if ($currentUser['rol_id'] != 2) {
            echo json_encode(['success' => false, 'message' => 'Solo los médicos pueden canjear cupones']);
            exit;
        }
        
        $codigoCupon = trim($_POST['codigo_cupon']);
        
        try {
            $db->beginTransaction();
            
            // Buscar el código
            $codigo = $db->selectOne("
                SELECT cc.*, c.nombre as cupon_nombre, u.nombre as paciente_nombre
                FROM cupon_codigos cc
                JOIN cupones c ON cc.cupon_id = c.id
                LEFT JOIN usuarios u ON cc.asignado_a_usuario_id = u.id
                WHERE cc.codigo = ?
            ", [$codigoCupon]);
            
            if (!$codigo) {
                throw new Exception('Cupón inválido');
            }
            
            if ($codigo['canjeado']) {
                throw new Exception('Este cupón ya ha sido canjeado');
            }
            
            if (!$codigo['asignado_a_usuario_id']) {
                throw new Exception('Este cupón aún no ha sido reclamado por ningún paciente');
            }
            
            // Canjear el cupón
            $db->execute("
                UPDATE cupon_codigos 
                SET canjeado = 1, canjeado_por_medico_id = ?, fecha_canje = NOW() 
                WHERE id = ?
            ", [$currentUser['id'], $codigo['id']]);
            
            $db->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Cupón canjeado exitosamente',
                'cupon_nombre' => $codigo['cupon_nombre'],
                'paciente_nombre' => $codigo['paciente_nombre']
            ]);
            
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

$pageTitle = 'Cuponera - Ofertas y Descuentos';
$pageDescription = 'Descubre cupones y ofertas especiales en hospitales, clínicas y centros médicos. Ahorra en servicios de salud con Doctor Frontera.';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="cupones, descuentos, ofertas médicas, servicios de salud, hospital, clínica">
    <meta name="robots" content="index, follow">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #27ae60;
            --text-color: #2c3e50;
            --light-bg: #f8f9fa;
            --primary-blue: #2c5282;
            --light-blue: #ebf8ff;
            --success-green: #38a169;
            --warning-orange: #ed8936;
            --text-gray: #4a5568;
            --light-gray: #f7fafc;
            --coupon-gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --coupon-gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --coupon-gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --coupon-gradient-4: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --coupon-gradient-5: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--light-gray);
        }

        /* Header */
        .navbar {
            padding: 0.3rem 0;
            height: 70px;
            overflow: visible; /* Cambié de hidden a visible */
            position: sticky;
            top: 0;
            z-index: 1050;
            background-color: white !important; /* Asegurar fondo blanco */
        }

        .navbar-brand {
            font-weight: bold;
            color: var(--primary-color) !important;
            display: flex;
            align-items: center;
            padding: 0;
            margin: 0;
            line-height: 1;
            position: relative;
            flex-shrink: 0; /* No se encoge */
        }

        .navbar-logo {
            left: 20px;
            height: 60px;
            width: auto;
            object-fit: contain;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 1000;
        }

        /* Ajustes responsivos para el logo */
        @media (max-width: 1200px) {
            .navbar-logo {
                left: 150px;
                height: 50px;
            }
        }

        @media (max-width: 992px) {
            .navbar-logo {
                left: 120px;
                height: 45px;
            }
        }

        @media (max-width: 768px) {
            .navbar-logo {
                position: relative;
                left: auto;
                top: auto;
                transform: none;
                height: 40px;
                margin: 0 auto;
                display: block;
            }
    
            .navbar-brand {
                justify-content: center;
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .navbar-logo {
                height: 35px;
            }
        }

        @media (max-width: 480px) {
            .navbar-logo {
                height: 30px;
                max-width: 180px;
            }
        }

        .navbar .container {
            align-items: center;
            height: 100%;
            max-width: 100%;
            padding: 0 5px;
        }

        .navbar-brand::after {
            content: "";
            width: 100px;
            height: 1px;
            display: block;
        }
        
        .navbar-nav .nav-link[href="/auth/login.php"],
        .navbar-nav .nav-link[href="auth/login.php"] {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%) !important;
            color: white !important;
            border-radius: 25px;
            padding: 0.5rem 1.2rem !important;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.3);
            margin-left: 8px;
        }

        .navbar-nav .nav-link[href="/auth/login.php"]:hover,
        .navbar-nav .nav-link[href="auth/login.php"]:hover {
            background: linear-gradient(135deg, #2980b9 0%, #1a252f 100%) !important;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
        }

        /* Modificaciones para mover la navegación a la derecha */
        .navbar-collapse {
            flex-grow: 1;
            justify-content: flex-end;
        }

        .navbar-nav {
            gap: 8px; /* Reducido significativamente */
            flex-wrap: nowrap; /* No permite que se rompa en líneas */
        }

        .navbar-nav .nav-item {
            flex-shrink: 0; /* No se encoge */
        }

        .navbar-nav .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
            padding: 0.4rem 0.7rem !important; /* Padding compacto */
            border-radius: 6px;
            white-space: nowrap;
            font-size: 0.9rem; /* Texto más pequeño */
        }

        .navbar-nav .nav-link:hover {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--secondary-color) !important;
        }

        .navbar-nav .nav-link:hover {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--secondary-color) !important;
        }

        .navbar-nav .nav-link:hover {
            color: var(--secondary-color) !important;
        }
        
        /* Footer logo styles */
        .footer-logo {
            transition: all 0.3s ease;
        }

        .footer-logo:hover {
            opacity: 0.8;
            transform: scale(1.05);
        }

        /* Responsive para el logo del footer */
        @media (max-width: 768px) {
            .footer-logo {
                max-height: 45px;
                display: block;
                margin: 0 auto 1rem auto;
            }
        }

        /* Estilos para dropdown menus - volvemos a position absolute pero con z-index más alto */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            z-index: 999999; /* Z-index extremadamente alto */
            display: none;
            min-width: 200px;
            padding: 0.5rem 0;
            margin: 0.125rem 0 0;
            font-size: 0.875rem;
            color: #212529;
            text-align: left;
            list-style: none;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid rgba(0,0,0,.15);
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }

        /* Mostrar dropdown al hacer hover */
        .dropdown:hover .dropdown-menu {
            display: block !important;
        }

        .dropdown-item {
            display: block;
            width: 100%;
            padding: 0.5rem 1rem;
            clear: both;
            font-weight: 400;
            color: #212529;
            text-align: inherit;
            text-decoration: none;
            white-space: nowrap;
            background-color: transparent;
            border: 0;
            font-size: 0.85rem;
            transition: background-color 0.15s ease-in-out, color 0.15s ease-in-out;
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            color: #1e2125;
            background-color: rgba(52, 152, 219, 0.1);
            text-decoration: none;
        }

        .dropdown-item:active {
            color: #fff;
            background-color: var(--secondary-color);
            text-decoration: none;
        }

        /* Dropdown toggle arrow */
        .dropdown-toggle::after {
            display: inline-block;
            margin-left: 0.255em;
            vertical-align: 0.255em;
            content: "";
            border-top: 0.3em solid;
            border-right: 0.3em solid transparent;
            border-bottom: 0;
            border-left: 0.3em solid transparent;
            transition: transform 0.2s ease;
        }

        .dropdown:hover .dropdown-toggle::after {
            transform: rotate(180deg);
        }

        /* Mega dropdowns */
        .mega-dropdown .dropdown-menu {
            min-width: 350px;
            z-index: 999999;
        }

        @media (min-width: 992px) {
            .mega-dropdown .dropdown-menu {
                width: 400px;
                left: 50%;
                transform: translateX(-50%);
                padding: 0.8rem;
            }
            
            .mega-dropdown:hover .dropdown-menu {
                display: flex !important;
                flex-wrap: wrap;
            }
            
            .mega-dropdown .dropdown-menu .dropdown-item {
                width: 50%;
                flex: 0 0 50%;
            }
        }

        /* Separadores en dropdowns */
        .dropdown-divider {
            height: 0;
            margin: 0.5rem 0;
            overflow: hidden;
            border-top: 1px solid rgba(0,0,0,0.15);
        }

        /* Dropdown menu end (alineado a la derecha) */
        .dropdown-menu-end {
            right: 0;
            left: auto;
        }

        /* Hero section con z-index más bajo */
        .hero-section {
            position: relative;
            z-index: 1;
        }

        /* Responsive navbar adjustments */
        @media (max-width: 991px) {
            .navbar-nav {
                gap: 5px;
                padding-top: 0.5rem;
            }
            
            .navbar-nav .nav-item {
                margin: 2px 0;
            }
            
            .dropdown-menu {
                position: static !important;
                float: none;
                width: auto;
                margin-top: 0.3rem;
                background-color: rgba(248, 249, 250, 0.95);
                border: 1px solid rgba(52, 152, 219, 0.2);
                box-shadow: inset 0 1px 4px rgba(0,0,0,0.1);
                border-radius: 6px;
            }
            
            .dropdown-item {
                padding: 0.4rem 1rem;
                color: var(--text-color);
                font-size: 0.8rem;
            }
            
            .navbar {
                height: auto;
                min-height: 70px;
                padding: 0.5rem 0;
            }

            .navbar-brand {
                position: relative;
                padding: 0.5rem 0;
            }
        }

        /* Prevenir overflow horizontal */
        body {
            overflow-x: hidden;
        }

        .container {
            max-width: 100%;
            padding-left: 10px;
            padding-right: 10px;
        }

        /* Compactar aún más en pantallas pequeñas */
        @media (max-width: 1200px) {
            .navbar-nav .nav-link {
                font-size: 0.85rem;
                padding: 0.3rem 0.5rem !important;
            }
        }

        @media (max-width: 1400px) {
            .navbar-nav {
                gap: 5px;
            }
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }

        .loading-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #e3e3e3;
            border-top: 5px solid var(--secondary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Botones flotantes de redes sociales */
        .social-floating-buttons {
            position: fixed;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .social-btn-float {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: white;
            font-size: 24px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }

        .social-btn-float:hover {
            transform: scale(1.1);
            color: white;
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
        }

        .social-btn-float.facebook {
            background: #1877f2;
        }

        .social-btn-float.youtube {
            background: #ff0000;
        }
        
        .social-btn-float.instagram {
            background: linear-gradient(45deg, #405de6, #5851db, #833ab4, #c13584, #e1306c, #fd1d1d);
        }

        .social-btn-float.whatsapp {
            background: #25d366;
        }

        .social-btn-float.facebook:hover {
            background: #166fe5;
        }

        .social-btn-float.youtube:hover {
            background: #e60000;
        }
        
        .social-btn-float.instagram:hover {
            background: linear-gradient(45deg, #3a52cc, #4a47c4, #72309a, #a82d75, #c72a5c, #e01919);
        }

        .social-btn-float.whatsapp:hover {
            background: #20bd5a;
        }

        /* Responsive para móviles */
        @media (max-width: 768px) {
            .social-floating-buttons {
                left: 10px;
                top: auto;
                bottom: 20px;
                transform: none;
                flex-direction: row;
                justify-content: center;
                left: 50%;
                transform: translateX(-50%);
            }
            
            .social-btn-float {
                width: 45px;
                height: 45px;
                font-size: 20px;
            }
        }

        /* Header Styles */
        .cuponera-header {
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.9), rgba(52, 152, 219, 0.9)), 
                        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 300" fill="none"><defs><pattern id="coupon-pattern" x="0" y="0" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="20" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="1000" height="300" fill="url(%23coupon-pattern)"/></svg>');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0 60px;
            position: relative;
            overflow: hidden;
        }

        .cuponera-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="white" opacity="0.1"><path d="M0,0v46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1047.74,0,1000,0Z"></path></svg>') repeat-x;
            background-size: 100% 100px;
        }

        /* Filters Section */
        .filters-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-top: -40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
        }

        .filter-title {
            color: var(--primary-blue);
            font-weight: 600;
            margin-bottom: 20px;
        }

        /* Cupón Cards */
        .cupon-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .cupon-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: var(--secondary-color);
        }

        .cupon-card::before {
            content: '';
            position: absolute;
            top: 20px;
            right: 20px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: white;
            box-shadow: 0 30px 0 white, 0 60px 0 white, 0 90px 0 white, 0 120px 0 white, 0 150px 0 white;
            z-index: 2;
        }

        .cupon-header {
            position: relative;
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: var(--coupon-gradient-1);
            background-size: cover;
            background-position: center;
        }

        .cupon-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 1;
        }

        .cupon-header.gradient-2 { background: var(--coupon-gradient-2); }
        .cupon-header.gradient-3 { background: var(--coupon-gradient-3); }
        .cupon-header.gradient-4 { background: var(--coupon-gradient-4); }
        .cupon-header.gradient-5 { background: var(--coupon-gradient-5); }

        .cupon-image {
            max-width: 120px;
            max-height: 120px;
            width: auto;
            height: auto;
            object-fit: contain;
            background: white;
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: relative;
            z-index: 2;
        }

        .type-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(255,255,255,0.95);
            color: var(--primary-blue);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            z-index: 3;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .availability-badge {
            position: absolute;
            bottom: 15px;
            right: 35px;
            background: rgba(255,255,255,0.95);
            color: var(--success-green);
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 3;
        }

        .availability-badge.limited {
            color: var(--warning-orange);
        }

        .cupon-body {
            padding: 1.5rem;
            text-align: center;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .cupon-name {
            color: var(--primary-color);
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.8rem;
            min-height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.3;
        }

        .cupon-institutions {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .cupon-description {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 1.2rem;
            line-height: 1.5;
            flex-grow: 1;
        }

        .cupon-expiry {
            color: var(--warning-orange);
            font-size: 0.8rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .claim-cupon-btn {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #3182ce 100%);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            width: 100%;
            text-align: center;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
        }

        .claim-cupon-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(52, 152, 219, 0.3);
            color: white;
        }

        .claim-cupon-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: var(--text-gray);
        }

        .empty-icon {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        /* Medico Panel */
        .medico-panel {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            border-left: 5px solid var(--success-green);
        }

        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .modal-header {
            border-bottom: 1px solid #e9ecef;
            border-radius: 15px 15px 0 0;
        }

        .cupon-code {
            background: #f8f9fa;
            border: 2px dashed var(--primary-blue);
            border-radius: 10px;
            padding: 20px;
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            font-weight: bold;
            text-align: center;
            letter-spacing: 2px;
            color: var(--primary-blue);
        }

        /* Pagination */
        .pagination {
            margin-top: 40px;
        }

        .page-link {
            border: none;
            color: var(--primary-blue);
            font-weight: 500;
            margin: 0 2px;
            border-radius: 8px;
        }

        .page-link:hover, .page-item.active .page-link {
            background-color: var(--primary-blue);
            color: white;
            box-shadow: 0 4px 10px rgba(44, 82, 130, 0.3);
        }

        /* Loading Animation */
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .spinner-border {
            color: var(--primary-blue);
        }

        /* Responsive */
        @media (max-width: 991px) {
            .navbar-nav {
                gap: 5px;
                padding-top: 0.5rem;
            }
            
            .dropdown-menu {
                position: static !important;
                float: none;
                width: auto;
                margin-top: 0.3rem;
                background-color: rgba(248, 249, 250, 0.95);
                border: 1px solid rgba(52, 152, 219, 0.2);
                box-shadow: inset 0 1px 4px rgba(0,0,0,0.1);
                border-radius: 6px;
            }
        }

        @media (max-width: 768px) {
            .cuponera-header {
                padding: 60px 0 40px;
            }
            
            .filters-section {
                margin-top: -20px;
                padding: 20px;
            }
            
            .cupon-card {
                margin-bottom: 20px;
            }

            .cupon-header {
                height: 160px;
            }

            .cupon-image {
                max-width: 100px;
                max-height: 100px;
            }
            
            .medico-panel {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Botones flotantes de redes sociales -->
    <div class="social-floating-buttons">
        <a href="https://www.facebook.com/DoctorFrontera" target="_blank" class="social-btn-float facebook">
            <i class="fab fa-facebook-f"></i>
        </a>
        <a href="https://www.youtube.com/@doctorfrontera/videos" target="_blank" class="social-btn-float youtube">
            <i class="fab fa-youtube"></i>
        </a>
        <a href="https://www.instagram.com/doctorfrontera/" target="_blank" class="social-btn-float instagram">
            <i class="fab fa-instagram"></i>
        </a>
        <a href="https://wa.me/16198911151" target="_blank" class="social-btn-float whatsapp">
            <i class="fab fa-whatsapp"></i>
        </a>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay show" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <?php include __DIR__ . '/includes/navbar-universal.php'; ?>

    <!-- Header -->
    <header class="cuponera-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-4 fw-bold mb-3" data-aos="fade-up">
                        <i class="fas fa-ticket-alt me-3"></i>Cuponera de la Salud
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                        Descubre ofertas exclusivas y descuentos especiales en servicios médicos. 
                        Ahorra en tu salud con cupones verificados.
                    </p>
                    
                    <!-- Quick Search -->
                    <div class="row" data-aos="fade-up" data-aos-delay="200">
                        <div class="col-md-8 mx-auto">
                            <form method="GET" class="d-flex">
                                <input type="text" class="form-control form-control-lg me-2" 
                                       name="search" placeholder="Buscar cupón o servicio..." 
                                       value="<?php echo htmlspecialchars($busqueda); ?>">
                                <button type="submit" class="btn btn-light btn-lg">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Panel para Médicos -->
    <?php if (isLoggedIn() && getCurrentUser()['rol_id'] == 2): ?>
    <div class="container mt-4">
        <div class="medico-panel" data-aos="fade-up">
            <h5 class="mb-3">
                <i class="fas fa-user-md me-2"></i>Panel de Médico - Canjear Cupón
            </h5>
            <p class="text-muted mb-3">
                Introduce el código del cupón que te proporcionó el paciente para canjearlo.
            </p>
            <form id="canjearCuponForm">
                <div class="row">
                    <div class="col-md-8">
                        <input type="text" class="form-control" id="codigoCanjear" 
                               placeholder="Ej: CUP123001" required 
                               style="text-transform: uppercase;">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-check me-2"></i>Canjear Cupón
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filters Section -->
    <div class="container">
        <div class="filters-section" data-aos="fade-up">
            <h5 class="filter-title">
                <i class="fas fa-filter me-2"></i>Filtros de Búsqueda
            </h5>
            
            <form method="GET" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tipo de Cupón</label>
                        <select class="form-select" name="tipo">
                            <option value="">Todos los tipos</option>
                            <?php foreach ($tipos as $t): ?>
                            <option value="<?php echo htmlspecialchars($t['tipo']); ?>" 
                                    <?php echo $tipo == $t['tipo'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['tipo']); ?> (<?php echo $t['total']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Institución</label>
                        <select class="form-select" name="institucion">
                            <option value="">Todas las instituciones</option>
                            <?php foreach ($instituciones as $inst): ?>
                            <option value="<?php echo $inst['id']; ?>" 
                                    <?php echo $institucion == $inst['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($inst['nombre']); ?> (<?php echo $inst['total']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Buscar</label>
                        <input type="text" class="form-control" name="search" 
                               placeholder="Nombre del cupón..." 
                               value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>Buscar
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Section -->
    <div class="container mt-5">
        <?php if (!empty($cupones)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="text-muted">
                    <i class="fas fa-ticket-alt me-2"></i>
                    <?php echo count($cupones); ?> cupones disponibles
                    <?php if ($busqueda): ?>
                        para "<?php echo htmlspecialchars($busqueda); ?>"
                    <?php endif; ?>
                </h4>
            </div>
        </div>
        
        <div class="row" id="cuponesContainer">
            <?php foreach ($cupones as $index => $cupon): ?>
            <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                <div class="cupon-card">
                    <div class="cupon-header gradient-<?php echo (($index % 5) + 1); ?>"
                         <?php if (!empty($cupon['bg_imagen'])): ?>
                         style="background-image: url('<?php echo UPLOAD_URL . htmlspecialchars($cupon['bg_imagen']); ?>');"
                         <?php endif; ?>>
                        <span class="type-badge">
                            <?php echo htmlspecialchars($cupon['tipo']); ?>
                        </span>

                        <?php if ($cupon['cantidad_ilimitada']): ?>
                            <span class="availability-badge">
                                <i class="fas fa-infinity me-1"></i>Ilimitado
                            </span>
                        <?php else: ?>
                            <span class="availability-badge <?php echo $cupon['codigos_disponibles'] <= 5 ? 'limited' : ''; ?>">
                                <?php echo $cupon['codigos_disponibles']; ?> disponibles
                            </span>
                        <?php endif; ?>

                        <?php if (!empty($cupon['imagen'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($cupon['imagen']); ?>"
                                 class="cupon-image"
                                 alt="<?php echo htmlspecialchars($cupon['nombre']); ?>">
                        <?php else: ?>
                            <div class="cupon-image bg-white d-flex align-items-center justify-content-center">
                                <i class="fas fa-ticket-alt fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="cupon-body">
                        <div>
                            <h5 class="cupon-name">
                                <?php echo htmlspecialchars($cupon['nombre']); ?>
                            </h5>
        
                            <p class="cupon-institutions">
                                <i class="fas fa-hospital"></i>
                                <?php echo htmlspecialchars($cupon['instituciones_nombres'] ?? 'Varias instituciones'); ?>
                            </p>
                            
                            <?php if (!empty($cupon['descripcion'])): ?>
                            <p class="cupon-description">
                                <?php echo htmlspecialchars($cupon['descripcion']); ?>
                            </p>
                            <?php endif; ?>
                            
                            <?php if ($cupon['fecha_vencimiento']): ?>
                            <p class="cupon-expiry">
                                <i class="fas fa-clock me-1"></i>
                                Válido hasta: <?php echo formatDate($cupon['fecha_vencimiento'], 'd/m/Y'); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (isLoggedIn()): ?>
                            <button class="claim-cupon-btn" onclick="reclamarCupon(<?php echo $cupon['id']; ?>, '<?php echo htmlspecialchars(addslashes($cupon['nombre'])); ?>')">
                                <i class="fas fa-gift me-2"></i>Reclamar Cupón
                            </button>
                        <?php else: ?>
                            <a href="/auth/login.php" class="claim-cupon-btn">
                                <i class="fas fa-sign-in-alt me-2"></i>Inicia Sesión para Reclamar
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Paginación de cupones" data-aos="fade-up">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page-1])); ?>">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page+1])); ?>">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            
            <div class="text-center mt-3">
                <small class="text-muted">
                    Mostrando <?php echo (($page-1) * $perPage) + 1; ?> - 
                    <?php echo min($page * $perPage, $totalCupones); ?> de 
                    <?php echo $totalCupones; ?> cupones
                </small>
            </div>
        </nav>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state" data-aos="fade-up">
            <i class="fas fa-ticket-alt empty-icon"></i>
            <h3>No se encontraron cupones</h3>
            <p class="mb-4">
                <?php if ($busqueda || $tipo || $institucion): ?>
                    No hay cupones disponibles que coincidan con los filtros seleccionados.
                    <br>Intenta ajustar los criterios de búsqueda.
                <?php else: ?>
                    Aún no hay cupones disponibles en la cuponera.
                <?php endif; ?>
            </p>
            
            <?php if ($busqueda || $tipo || $institucion): ?>
            <a href="/cuponera.php/" class="btn btn-primary btn-lg">
                <i class="fas fa-refresh me-2"></i>Ver Todos los Cupones
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal Cupón Reclamado -->
    <div class="modal fade" id="cuponReclamadoModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-check-circle me-2"></i>¡Cupón Reclamado!
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="mb-3">
                        <h4 id="cuponNombreModal"></h4>
                        <p class="text-muted">Tu cupón ha sido reclamado exitosamente</p>
                    </div>

                    <!-- Contenedor para imagen oficial o código simple -->
                    <div id="cuponImagenContainer" class="position-relative" style="display: none;">
                        <img id="cuponImagenOficial" src="" alt="Cupón" class="img-fluid rounded" style="max-width: 100%; height: auto;">
                        <div id="cuponCodigoOverlay" class="position-absolute" style="top: 50%; left: 50%; transform: translate(-50%, -50%); font-family: 'Courier New', monospace; font-size: 1.8rem; font-weight: bold; color: #000; text-shadow: 2px 2px 4px rgba(255,255,255,0.8);">
                            <!-- Código se posicionará aquí -->
                        </div>
                    </div>

                    <!-- Fallback: Código simple sin imagen -->
                    <div class="cupon-code" id="cuponCodigoSimple" style="display: none;">
                        <!-- Código se insertará aquí -->
                    </div>

                    <div class="mt-4">
                        <p class="text-muted mb-2">
                            <i class="fas fa-info-circle me-2"></i>
                            Presenta este código en la institución médica para obtener tu descuento
                        </p>
                        <button type="button" class="btn btn-outline-primary me-2" onclick="copiarCodigo()">
                            <i class="fas fa-copy me-2"></i>Copiar Código
                        </button>
                        <button type="button" class="btn btn-outline-success" onclick="descargarCupon()">
                            <i class="fas fa-download me-2"></i>Descargar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Canjear Cupón (Médicos) -->
    <div class="modal fade" id="canjearResultModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" id="canjearModalHeader">
                    <h5 class="modal-title" id="canjearModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="canjearModalBody">
                    <!-- Contenido dinámico -->
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Ocultar loading overlay rápidamente cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                // Ocultar inmediatamente cuando el DOM esté listo
                setTimeout(() => {
                    loadingOverlay.classList.remove('show');
                    setTimeout(() => {
                        loadingOverlay.style.display = 'none';
                    }, 200);
                }, 100); // Solo mostrar por 100ms si la página carga rápido
            }
        });

        // Fallback: ocultar cuando todo esté cargado (por si acaso)
        window.addEventListener('load', function() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay && loadingOverlay.classList.contains('show')) {
                loadingOverlay.classList.remove('show');
                setTimeout(() => {
                    loadingOverlay.style.display = 'none';
                }, 200);
            }
        });

        // Función para reclamar cupón
        function reclamarCupon(cuponId, cuponNombre) {
            if (!<?php echo isLoggedIn() ? 'true' : 'false'; ?>) {
                window.location.href = '/auth/login.php';
                return;
            }

            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Reclamando...';
            btn.disabled = true;

            fetch('/cuponera.php/', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=reclamar_cupon&cupon_id=${cuponId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('cuponNombreModal').textContent = data.cupon_nombre;

                    // Verificar si hay imagen oficial
                    if (data.imagen_oficial) {
                        // Mostrar imagen oficial con código
                        const imagenContainer = document.getElementById('cuponImagenContainer');
                        const imagenOficial = document.getElementById('cuponImagenOficial');
                        const codigoOverlay = document.getElementById('cuponCodigoOverlay');
                        const codigoSimple = document.getElementById('cuponCodigoSimple');

                        imagenOficial.src = '<?php echo UPLOAD_URL; ?>' + data.imagen_oficial;
                        codigoOverlay.textContent = data.codigo;

                        imagenContainer.style.display = 'block';
                        codigoSimple.style.display = 'none';
                    } else {
                        // Mostrar código simple sin imagen
                        const imagenContainer = document.getElementById('cuponImagenContainer');
                        const codigoSimple = document.getElementById('cuponCodigoSimple');

                        codigoSimple.textContent = data.codigo;

                        imagenContainer.style.display = 'none';
                        codigoSimple.style.display = 'block';
                    }

                    // Guardar código globalmente para funciones de copiar/descargar
                    window.currentCuponCodigo = data.codigo;
                    window.currentCuponImagen = data.imagen_oficial;

                    // Mostrar modal
                    const modal = new bootstrap.Modal(document.getElementById('cuponReclamadoModal'));
                    modal.show();

                    // Deshabilitar botón permanentemente
                    btn.innerHTML = '<i class="fas fa-check me-2"></i>Reclamado';
                    btn.disabled = true;
                    btn.style.background = '#6c757d';

                } else {
                    showToast(data.message, 'error');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error al reclamar el cupón', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        // Función para copiar código
        function copiarCodigo() {
            const codigo = window.currentCuponCodigo || '';

            navigator.clipboard.writeText(codigo).then(function() {
                showToast('Código copiado al portapapeles', 'success');
            }).catch(function() {
                // Fallback para navegadores más antiguos
                const textArea = document.createElement('textarea');
                textArea.value = codigo;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Código copiado al portapapeles', 'success');
            });
        }

        // Función para descargar cupón
        function descargarCupon() {
            if (window.currentCuponImagen) {
                // Descargar la imagen oficial
                const link = document.createElement('a');
                link.href = '<?php echo UPLOAD_URL; ?>' + window.currentCuponImagen;
                link.download = 'cupon-' + window.currentCuponCodigo + '.png';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                showToast('Cupón descargado exitosamente', 'success');
            } else {
                showToast('No hay imagen disponible para descargar', 'info');
            }
        }

        <?php if (isLoggedIn() && getCurrentUser()['rol_id'] == 2): ?>
        // Funcionalidad para médicos - canjear cupón
        document.getElementById('canjearCuponForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const codigo = document.getElementById('codigoCanjear').value.trim().toUpperCase();
            const submitBtn = e.target.querySelector('button[type="submit"]');
            
            if (!codigo) {
                showToast('Por favor ingresa un código de cupón', 'error');
                return;
            }

            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Canjeando...';
            submitBtn.disabled = true;

            fetch('/cuponera.php/', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=canjear_cupon&codigo_cupon=${encodeURIComponent(codigo)}`
            })
            .then(response => response.json())
            .then(data => {
                const modal = document.getElementById('canjearResultModal');
                const header = document.getElementById('canjearModalHeader');
                const title = document.getElementById('canjearModalTitle');
                const body = document.getElementById('canjearModalBody');
                
                if (data.success) {
                    header.className = 'modal-header bg-success text-white';
                    title.innerHTML = '<i class="fas fa-check-circle me-2"></i>Cupón Canjeado Exitosamente';
                    body.innerHTML = `
                        <div class="text-center">
                            <i class="fas fa-check-circle fa-5x text-success mb-3"></i>
                            <h4>${data.cupon_nombre}</h4>
                            <p class="text-muted">Paciente: ${data.paciente_nombre || 'N/A'}</p>
                            <p class="text-success fw-bold">El cupón ha sido canjeado correctamente</p>
                        </div>
                    `;
                    
                    // Limpiar formulario
                    document.getElementById('codigoCanjear').value = '';
                    
                } else {
                    header.className = 'modal-header bg-danger text-white';
                    title.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Error al Canjear';
                    body.innerHTML = `
                        <div class="text-center">
                            <i class="fas fa-exclamation-circle fa-5x text-danger mb-3"></i>
                            <h4>No se pudo canjear el cupón</h4>
                            <p class="text-danger">${data.message}</p>
                        </div>
                    `;
                }
                
                const modalInstance = new bootstrap.Modal(modal);
                modalInstance.show();
                
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error al procesar la solicitud', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Auto-transform to uppercase
        document.getElementById('codigoCanjear').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
        <?php endif; ?>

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
            const bgClass = type === 'error' ? 'danger' : type;
            const iconClass = type === 'success' ? 'check-circle' : (type === 'error' ? 'exclamation-circle' : 'info-circle');
            
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${bgClass} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${iconClass} me-2"></i>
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

        console.log('Cuponera cargada - Total cupones:', <?php echo count($cupones); ?>);
    </script>
</body>
</html>