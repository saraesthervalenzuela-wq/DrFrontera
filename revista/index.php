<?php
/**
 * Revista Médica - Doctor Frontera
 * Página principal de la revista con listado de noticias
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Configuración de paginación
// Detectar si es móvil para ajustar artículos por página
$isMobile = isset($_GET['mobile']) || (isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/(android|iphone|ipad|ipod|blackberry|iemobile|opera mini)/i', $_SERVER['HTTP_USER_AGENT']));
$noticiasPorPagina = $isMobile ? 4 : 12; // 4 artículos en móviles, 12 en desktop
$paginaActual = max(1, intval($_GET['page'] ?? 1));
$offset = ($paginaActual - 1) * $noticiasPorPagina;

// Filtros
$categoriaFiltro = intval($_GET['categoria'] ?? 0);
$busqueda = trim($_GET['search'] ?? '');
$ordenarPor = $_GET['sort'] ?? 'fecha_desc';

// Construir condiciones WHERE
$whereConditions = ["n.estado = 'publicado'"];
$params = [];

if ($categoriaFiltro > 0) {
    $whereConditions[] = "n.categoria_id = ?";
    $params[] = $categoriaFiltro;
}

if (!empty($busqueda)) {
    $whereConditions[] = "(n.titulo LIKE ? OR n.resumen LIKE ? OR n.contenido LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$whereClause = implode(' AND ', $whereConditions);

// Determinar ORDER BY
$orderBy = match($ordenarPor) {
    'fecha_asc' => 'n.fecha_publicacion ASC',
    'titulo' => 'n.titulo ASC',
    'visitas' => 'n.visitas DESC',
    'destacadas' => 'n.destacado DESC, n.fecha_publicacion DESC',
    default => 'n.fecha_publicacion DESC'
};

// Obtener noticias
$db = getDB();
$noticias = $db->select(
    "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color,
            u.nombre as autor_nombre, u.apellido as autor_apellido
     FROM noticias n 
     LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
     LEFT JOIN usuarios u ON n.autor_id = u.id 
     WHERE $whereClause
     ORDER BY $orderBy
     LIMIT ? OFFSET ?",
    array_merge($params, [$noticiasPorPagina, $offset])
);

// Contar total para paginación
$totalNoticias = $db->selectOne(
    "SELECT COUNT(*) as total FROM noticias n WHERE $whereClause",
    $params
)['total'];

$totalPaginas = ceil($totalNoticias / $noticiasPorPagina);

// Obtener categorías para filtros
$categorias = $db->select("SELECT * FROM categorias_noticias WHERE activo = 1 ORDER BY nombre");


// Obtener noticias destacadas para sidebar
$noticiasDestacadas = $db->select(
    "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color
     FROM noticias n 
     LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
     WHERE n.estado = 'publicado' AND n.destacado = 1
     ORDER BY n.fecha_publicacion DESC 
     LIMIT 5"
);

// Obtener estadísticas
$totalArticulos = $db->selectOne("SELECT COUNT(*) as total FROM noticias WHERE estado = 'publicado'")['total'];
$totalCategorias = count($categorias);

$pageTitle = 'Revista Médica';
$metaDescription = 'Artículos médicos, investigaciones y noticias de salud actualizadas. Información confiable para profesionales y pacientes.';

// Incrementar visitas de noticias si vienen de enlace directo
if (isset($_GET['from']) && $_GET['from'] === 'home') {
    // Lógica opcional para tracking
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    <meta name="description" content="<?php echo $metaDescription; ?>">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo $pageTitle . ' - ' . SITE_NAME; ?>">
    <meta property="og:description" content="<?php echo $metaDescription; ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL . '/revista/'; ?>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #27ae60;
            --text-color: #2c3e50;
            --light-bg: #f8f9fa;
            --gradient-primary: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
        }
        
        /* =================== NAVBAR STYLES =================== */
        .navbar {
            padding: 0.3rem 0;
            height: 70px;
            overflow: visible;
            position: sticky;
            top: 0;
            z-index: 1050;
            background-color: white !important;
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
            flex-shrink: 0;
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
    
        .navbar-nav .nav-link[href="../auth/login.php"] {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%) !important;
            color: white !important;
            border-radius: 25px;
            padding: 0.5rem 1.2rem !important;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.3);
            margin-left: 8px;
        }

        .navbar-nav .nav-link[href="../auth/login.php"]:hover {
            background: linear-gradient(135deg, #2980b9 0%, #1a252f 100%) !important;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
        }

        .navbar-collapse {
            flex-grow: 1;
            justify-content: flex-end;
        }
        
        .navbar-nav {
            gap: 8px;
            flex-wrap: nowrap;
        }
    
        .navbar-nav .nav-item {
            flex-shrink: 0;
        }

        .navbar-nav .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
            padding: 0.4rem 0.7rem !important;
            border-radius: 6px;
            white-space: nowrap;
            font-size: 0.9rem;
        }

        .navbar-nav .nav-link:hover {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--secondary-color) !important;
        }

        .navbar-nav .nav-link.active {
            background-color: rgba(52, 152, 219, 0.2) !important;
            color: var(--secondary-color) !important;
            font-weight: 600;
        }

        .navbar-nav .nav-link.active:hover {
            background-color: rgba(52, 152, 219, 0.3) !important;
        }

        /* Estilos para dropdown menus */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            z-index: 999999;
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

        .dropdown-divider {
            height: 0;
            margin: 0.5rem 0;
            overflow: hidden;
            border-top: 1px solid rgba(0,0,0,0.15);
        }

        .dropdown-menu-end {
            right: 0;
            left: auto;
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
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #ffffff;
        }

        /* Header */
        .revista-header {
            background: var(--gradient-primary);
            color: white;
            padding: 4rem 0 2rem;
            position: relative;
            overflow: hidden;
        }

        .revista-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='3'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            opacity: 0.1;
        }

        .revista-header .container {
            position: relative;
            z-index: 2;
        }

        .revista-header h1 {
            font-size: 3rem;
            font-weight: 300;
            margin-bottom: 1rem;
        }

        .revista-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0;
        }

        /* Breadcrumb */
        .custom-breadcrumb {
            background: var(--light-bg);
            padding: 1rem 0;
            border-bottom: 1px solid #e9ecef;
        }

        .breadcrumb {
            background: none;
            padding: 0;
            margin: 0;
        }

        .breadcrumb-item a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .breadcrumb-item a:hover {
            text-decoration: underline;
        }

        /* Filters and Search */
        .filters-section {
            background: white;
            padding: 2rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            border-radius: 25px;
            padding: 12px 50px 12px 20px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .search-box button {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: var(--secondary-color);
            color: white;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .filter-pills .btn {
            border-radius: 25px;
            margin: 0.25rem;
            padding: 0.5rem 1rem;
            border: 2px solid #e9ecef;
            background: white;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .filter-pills .btn:hover,
        .filter-pills .btn.active {
            background: var(--secondary-color);
            border-color: var(--secondary-color);
            color: white;
        }

        /* Statistics */
        .stats-bar {
            background: var(--light-bg);
            padding: 1rem 0;
            margin-bottom: 2rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        /* Stats Bar responsive - Grid 2x2 en móviles */
        @media (max-width: 991px) {
            .stats-bar .row {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 1rem !important;
                margin: 0 !important;
            }
            
            .stats-bar .col-6 {
                width: 100% !important;
                max-width: 100% !important;
                flex: none !important;
                padding: 0 !important;
            }
            
            .stat-item {
                margin-bottom: 0.5rem;
            }
        }

        /* Article Cards */
        .article-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            overflow: hidden;
            border: none;
        }

        .article-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .article-card .card-img-top {
            height: 220px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .article-card:hover .card-img-top {
            transform: scale(1.05);
        }

        .article-card .card-body {
            padding: 1.5rem;
        }

        .article-card .category-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
            z-index: 10;
        }

        .article-card .featured-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ffd700;
            color: #333;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: 600;
            z-index: 10;
        }

        .article-card h5 {
            font-weight: 600;
            margin: 1rem 0;
            line-height: 1.4;
            color: var(--text-color);
        }

        .article-card h5 a {
            color: inherit;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .article-card h5 a:hover {
            color: var(--secondary-color);
        }

        .article-card .article-excerpt {
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .article-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #f1f3f4;
            margin-top: auto;
        }

        .article-meta small {
            color: #6c757d;
        }

        .read-more-btn {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .read-more-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
            color: white;
        }

        /* Sidebar */
        .sidebar-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .sidebar-section h5 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--secondary-color);
        }

        .featured-article {
            padding: 1rem 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .featured-article:last-child {
            border-bottom: none;
        }

        .featured-article h6 {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .featured-article h6 a {
            color: var(--text-color);
            text-decoration: none;
        }

        .featured-article h6 a:hover {
            color: var(--secondary-color);
        }

        .featured-article small {
            color: #6c757d;
        }

        /* Pagination */
        .custom-pagination {
            margin-top: 3rem;
        }

        .page-link {
            border: none;
            border-radius: 8px;
            margin: 0 0.25rem;
            padding: 0.75rem 1rem;
            color: var(--text-color);
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .page-item.active .page-link {
            background: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        /* Paginación mejorada para móviles */
        @media (max-width: 991px) {
            .custom-pagination {
                margin-top: 2rem !important;
                padding: 1rem 0;
            }
            
            .pagination {
                flex-wrap: wrap;
                justify-content: center;
                gap: 0.5rem;
            }
            
            .page-item {
                margin: 0;
            }
            
            .page-link {
                padding: 0.75rem 1.25rem !important;
                font-size: 0.95rem;
                font-weight: 600;
                min-width: 44px;
                text-align: center;
                border-radius: 10px !important;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
            
            .page-link:hover,
            .page-item.active .page-link {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
            }
            
            /* Hacer los botones Anterior/Siguiente más prominentes en móviles */
            .page-item:first-child .page-link,
            .page-item:last-child .page-link {
                background: var(--secondary-color) !important;
                color: white !important;
                font-weight: 700;
                padding: 0.85rem 1.5rem !important;
                min-width: auto;
            }
            
            .page-item:first-child .page-link:hover,
            .page-item:last-child .page-link:hover {
                background: #2980b9 !important;
                transform: translateY(-3px);
                box-shadow: 0 6px 16px rgba(52, 152, 219, 0.4);
            }
            
            /* Ocultar números de página intermedios en móviles, solo mostrar Anterior/Siguiente y página actual */
            .page-item:not(:first-child):not(:last-child):not(.active) {
                display: none;
            }
            
            /* Mostrar página actual y puntos suspensivos */
            .page-item.active {
                display: block !important;
            }
            
            .page-item.disabled {
                display: block !important;
            }
            
            /* Texto informativo más visible en móviles */
            .custom-pagination .text-center {
                margin-top: 1rem !important;
            }
            
            .custom-pagination small {
                font-size: 0.9rem !important;
                font-weight: 500;
                color: var(--text-color) !important;
                padding: 0.75rem 1rem;
                background: #f8f9fa;
                border-radius: 8px;
                display: inline-block;
            }
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
        }

        .no-results i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 1rem;
        }

        .no-results h4 {
            color: #6c757d;
            margin-bottom: 1rem;
        }

        /* Loading */
        .loading-skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .revista-header h1 {
                font-size: 2rem;
            }
            
            .revista-header p {
                font-size: 1rem;
            }
            
            .filter-pills {
                text-align: center;
            }
            
            .article-card .card-img-top {
                height: 180px;
            }
            
            .stat-item {
                margin-bottom: 1rem;
            }
        }

        /* Mostrar solo 4 artículos en móviles (matriz 2x2) */
        @media (max-width: 991px) {
            /* Desactivar todas las animaciones AOS en móviles */
            [data-aos],
            [data-aos] *,
            .articulo-item,
            .articulo-item *,
            .article-card,
            .article-card * {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
                animation: none !important;
                -webkit-animation: none !important;
                -moz-animation: none !important;
                -o-animation: none !important;
            }
            
            /* Forzar que los elementos estén visibles inmediatamente */
            #articulosContainer .articulo-item[data-articulo-index="0"],
            #articulosContainer .articulo-item[data-articulo-index="1"],
            #articulosContainer .articulo-item[data-articulo-index="2"],
            #articulosContainer .articulo-item[data-articulo-index="3"] {
                opacity: 1 !important;
                visibility: visible !important;
                transform: none !important;
            }
            
            /* En móviles, mostrar todos los artículos cargados (ya vienen 4 por página del servidor) */
            #articulosContainer .articulo-item {
                display: flex !important;
            }
            
            #articulosContainer.row {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 0.75rem !important;
                margin: 0 !important;
                --bs-gutter-x: 0 !important;
                --bs-gutter-y: 0 !important;
            }
            
            #articulosContainer .articulo-item {
                width: 100% !important;
                max-width: 100% !important;
                flex: none !important;
                padding: 0 !important;
                margin-bottom: 0 !important;
            }
            
            /* Ajustar las tarjetas de artículos para que se vean bien en grid 2x2 */
            #articulosContainer .article-card {
                height: 100% !important;
                margin-bottom: 0 !important;
            }
            
            #articulosContainer .article-card .card-img-top {
                height: 140px !important;
                object-fit: cover;
            }
            
            #articulosContainer .article-card .card-body {
                padding: 1rem !important;
            }
            
            #articulosContainer .article-card h5 {
                font-size: 0.9rem !important;
                line-height: 1.3 !important;
                margin: 0.5rem 0 !important;
                min-height: 2.6em !important;
                overflow: hidden;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
            }
            
            #articulosContainer .article-card .article-excerpt {
                display: none !important;
            }
            
            #articulosContainer .article-card .article-meta {
                font-size: 0.75rem !important;
                margin-top: 0.5rem !important;
            }
            
            #articulosContainer .article-card .btn-sm {
                padding: 0.4rem 0.8rem !important;
                font-size: 0.75rem !important;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Header -->
    <header class="revista-header">
        <div class="container text-center">
            <h1 data-aos="fade-up">
                <i class="fas fa-newspaper me-3"></i>
                Revista Médica
            </h1>
            <p data-aos="fade-up" data-aos-delay="200">
                Investigaciones, artículos y noticias médicas actualizadas para profesionales de la salud
            </p>
        </div>
    </header>

    <!-- Breadcrumb -->
    <div class="custom-breadcrumb">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="../index.php">
                            <i class="fas fa-home me-1"></i>Inicio
                        </a>
                    </li>
                    <li class="breadcrumb-item active">Revista Médica</li>
                    <?php if ($categoriaFiltro > 0): ?>
                        <?php 
                        $categoriaActual = array_filter($categorias, fn($c) => $c['id'] == $categoriaFiltro)[0] ?? null;
                        if ($categoriaActual): 
                        ?>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($categoriaActual['nombre']); ?></li>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($busqueda)): ?>
                        <li class="breadcrumb-item active">Búsqueda: "<?php echo htmlspecialchars($busqueda); ?>"</li>
                    <?php endif; ?>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Statistics Bar -->
    <div class="stats-bar">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($totalArticulos); ?></div>
                        <div class="stat-label">Artículos Publicados</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $totalCategorias; ?></div>
                        <div class="stat-label">Categorías</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format(array_sum(array_column($noticias, 'visitas'))); ?></div>
                        <div class="stat-label">Total Visitas</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo count($noticiasDestacadas); ?></div>
                        <div class="stat-label">Destacados</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filters-section">
        <div class="container">
            <form method="GET" id="filtersForm">
                <div class="row align-items-center">
                    <!-- Search -->
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="search-box">
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($busqueda); ?>" 
                                   placeholder="Buscar artículos...">
                            <button type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Sort -->
                    <div class="col-lg-3 col-md-6 mb-3">
                        <select class="form-select" name="sort" onchange="document.getElementById('filtersForm').submit()">
                            <option value="fecha_desc" <?php echo $ordenarPor === 'fecha_desc' ? 'selected' : ''; ?>>
                                Más recientes
                            </option>
                            <option value="fecha_asc" <?php echo $ordenarPor === 'fecha_asc' ? 'selected' : ''; ?>>
                                Más antiguos
                            </option>
                            <option value="titulo" <?php echo $ordenarPor === 'titulo' ? 'selected' : ''; ?>>
                                Por título
                            </option>
                            <option value="visitas" <?php echo $ordenarPor === 'visitas' ? 'selected' : ''; ?>>
                                Más visitados
                            </option>
                            <option value="destacadas" <?php echo $ordenarPor === 'destacadas' ? 'selected' : ''; ?>>
                                Destacados primero
                            </option>
                        </select>
                    </div>

                    <!-- Results info -->
                    <div class="col-lg-5 mb-3">
                        <div class="results-info text-lg-end">
                            <span class="text-muted">
                                Mostrando <?php echo count($noticias); ?> de <?php echo $totalNoticias; ?> artículos
                                <?php if ($totalPaginas > 1): ?>
                                    (Página <?php echo $paginaActual; ?> de <?php echo $totalPaginas; ?>)
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Category Pills -->
                <div class="filter-pills text-center">
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['categoria' => '', 'page' => 1])); ?>" 
                       class="btn <?php echo $categoriaFiltro === 0 ? 'active' : ''; ?>">
                        <i class="fas fa-list me-1"></i>Todas
                    </a>
                    
                    <?php foreach ($categorias as $categoria): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['categoria' => $categoria['id'], 'page' => 1])); ?>" 
                       class="btn <?php echo $categoriaFiltro === $categoria['id'] ? 'active' : ''; ?>"
                       style="<?php echo $categoriaFiltro === $categoria['id'] ? 'background-color: ' . $categoria['color'] . '; border-color: ' . $categoria['color'] . ';' : ''; ?>">
                        <?php echo htmlspecialchars($categoria['nombre']); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <div class="row">
            <!-- Articles Grid -->
            <div class="col-lg-8">
                <?php if (!empty($noticias)): ?>
                    <div class="row g-4" id="articulosContainer">
                        <?php foreach ($noticias as $index => $noticia): ?>
                        <div class="col-lg-6 col-md-6 col-6 articulo-item" data-articulo-index="<?php echo $index; ?>" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                            <article class="card article-card">
                                <div class="position-relative">
                                    <?php if (!empty($noticia['imagen_destacada'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                                             class="card-img-top" 
                                             alt="<?php echo htmlspecialchars($noticia['titulo']); ?>"
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-newspaper fa-3x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($noticia['categoria_nombre'])): ?>
                                        <span class="category-badge" 
                                              style="background-color: <?php echo htmlspecialchars($noticia['categoria_color']); ?>">
                                            <?php echo htmlspecialchars($noticia['categoria_nombre']); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($noticia['destacado']): ?>
                                        <span class="featured-badge">
                                            <i class="fas fa-star me-1"></i>Destacado
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">
                                        <a href="noticia.php?slug=<?php echo urlencode($noticia['slug']); ?>">
                                            <?php echo htmlspecialchars($noticia['titulo']); ?>
                                        </a>
                                    </h5>
                                    
                                    <?php if (!empty($noticia['resumen'])): ?>
                                        <p class="article-excerpt">
                                            <?php echo htmlspecialchars($noticia['resumen']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="article-meta">
                                        <div>
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo formatDate($noticia['fecha_publicacion'], 'd/m/Y'); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <small class="text-muted">
                                                <i class="fas fa-eye me-1"></i>
                                                <?php echo number_format($noticia['visitas']); ?>
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <a href="noticia.php?slug=<?php echo urlencode($noticia['slug']); ?>" 
                                           class="btn read-more-btn">
                                            Leer más <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPaginas > 1 || (isset($_GET['page']) && $_GET['page'] > 1)): ?>
                    <nav aria-label="Paginación de artículos" class="custom-pagination">
                        <ul class="pagination justify-content-center">
                            <!-- Previous -->
                            <?php if ($paginaActual > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $paginaActual - 1])); ?>">
                                    <i class="fas fa-chevron-left me-1"></i>Anterior
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <!-- Page Numbers -->
                            <?php
                            $startPage = max(1, $paginaActual - 2);
                            $endPage = min($totalPaginas, $paginaActual + 2);
                            
                            // Show first page if not in range
                            if ($startPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                                </li>
                                <?php if ($startPage > 2): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <!-- Main page range -->
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?php echo $i === $paginaActual ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <!-- Show last page if not in range -->
                            <?php if ($endPage < $totalPaginas): ?>
                                <?php if ($endPage < $totalPaginas - 1): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $totalPaginas])); ?>">
                                        <?php echo $totalPaginas; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Next -->
                            <?php if ($paginaActual < $totalPaginas): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $paginaActual + 1])); ?>">
                                    Siguiente<i class="fas fa-chevron-right ms-1"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                Mostrando <?php echo (($paginaActual - 1) * $noticiasPorPagina) + 1; ?> - 
                                <?php echo min($paginaActual * $noticiasPorPagina, $totalNoticias); ?> de 
                                <?php echo number_format($totalNoticias); ?> artículos
                            </small>
                        </div>
                    </nav>
                    <?php endif; ?>
                    <?php if ($isMobile && $totalNoticias > 4): ?>
                    <!-- Paginación numérica para móviles (siempre visible cuando hay más de 4 artículos) -->
                    <nav aria-label="Paginación de artículos móvil" class="custom-pagination d-md-none">
                        <ul class="pagination justify-content-center">
                            <!-- Previous -->
                            <?php if ($paginaActual > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $paginaActual - 1, 'mobile' => '1'])); ?>">
                                    <i class="fas fa-chevron-left me-1"></i>Anterior
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <!-- Page Numbers -->
                            <?php
                            $startPage = max(1, $paginaActual - 1);
                            $endPage = min($totalPaginas, $paginaActual + 1);
                            
                            // Show first page if not in range
                            if ($startPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1, 'mobile' => '1'])); ?>">1</a>
                                </li>
                                <?php if ($startPage > 2): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <!-- Main page range -->
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?php echo $i === $paginaActual ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i, 'mobile' => '1'])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <!-- Show last page if not in range -->
                            <?php if ($endPage < $totalPaginas): ?>
                                <?php if ($endPage < $totalPaginas - 1): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $totalPaginas, 'mobile' => '1'])); ?>">
                                        <?php echo $totalPaginas; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Next -->
                            <?php if ($paginaActual < $totalPaginas): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $paginaActual + 1, 'mobile' => '1'])); ?>">
                                    Siguiente<i class="fas fa-chevron-right ms-1"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                Mostrando <?php echo (($paginaActual - 1) * $noticiasPorPagina) + 1; ?> - 
                                <?php echo min($paginaActual * $noticiasPorPagina, $totalNoticias); ?> de 
                                <?php echo number_format($totalNoticias); ?> artículos
                            </small>
                        </div>
                    </nav>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- No Results -->
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h4>No se encontraron artículos</h4>
                        <?php if (!empty($busqueda) || $categoriaFiltro > 0): ?>
                            <p class="text-muted">
                                Intenta ajustar tus filtros de búsqueda o 
                                <a href="index.php" class="text-decoration-none">ver todos los artículos</a>
                            </p>
                        <?php else: ?>
                            <p class="text-muted">Aún no hay artículos publicados. Vuelve pronto para ver contenido nuevo.</p>
                        <?php endif; ?>
                        
                        <?php if (!empty($busqueda) || $categoriaFiltro > 0): ?>
                        <div class="mt-3">
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-list me-2"></i>Ver todos los artículos
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Featured Articles -->
                <?php if (!empty($noticiasDestacadas)): ?>
                <div class="sidebar-section" data-aos="fade-left">
                    <h5>
                        <i class="fas fa-star me-2"></i>
                        Artículos Destacados
                    </h5>
                    
                    <?php foreach ($noticiasDestacadas as $destacada): ?>
                    <div class="featured-article">
                        <?php if (!empty($destacada['categoria_nombre'])): ?>
                            <small class="badge" style="background-color: <?php echo htmlspecialchars($destacada['categoria_color']); ?>">
                                <?php echo htmlspecialchars($destacada['categoria_nombre']); ?>
                            </small>
                        <?php endif; ?>
                        
                        <h6>
                            <a href="noticia.php?slug=<?php echo urlencode($destacada['slug']); ?>" 
                               class="text-decoration-none">
                                <?php echo htmlspecialchars($destacada['titulo']); ?>
                            </a>
                        </h6>
                        
                        <small class="text-muted">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo formatDate($destacada['fecha_publicacion'], 'd/m/Y'); ?>
                            
                            <span class="ms-3">
                                <i class="fas fa-eye me-1"></i>
                                <?php echo number_format($destacada['visitas']); ?>
                            </span>
                        </small>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Categories -->
                <?php if (!empty($categorias)): ?>
                <div class="sidebar-section" data-aos="fade-left" data-aos-delay="100">
                    <h5>
                        <i class="fas fa-tags me-2"></i>
                        Categorías
                    </h5>
                    
                    <div class="list-group list-group-flush">
                        <a href="index.php" 
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center border-0 <?php echo $categoriaFiltro === 0 ? 'active' : ''; ?>">
                            <span>Todas las categorías</span>
                            <span class="badge bg-secondary rounded-pill"><?php echo $totalArticulos; ?></span>
                        </a>
                        
                        <?php foreach ($categorias as $categoria): ?>
                            <?php 
                            $articulosCategoria = $db->selectOne(
                                "SELECT COUNT(*) as total FROM noticias WHERE categoria_id = ? AND estado = 'publicado'", 
                                [$categoria['id']]
                            )['total'];
                            ?>
                            <a href="?categoria=<?php echo $categoria['id']; ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center border-0 <?php echo $categoriaFiltro === $categoria['id'] ? 'active' : ''; ?>">
                                <span>
                                    <span class="category-dot me-2" 
                                          style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: <?php echo htmlspecialchars($categoria['color']); ?>"></span>
                                    <?php echo htmlspecialchars($categoria['nombre']); ?>
                                </span>
                                <span class="badge bg-secondary rounded-pill"><?php echo $articulosCategoria; ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quick Links -->
                <div class="sidebar-section" data-aos="fade-left" data-aos-delay="200">
                    <h5>
                        <i class="fas fa-external-link-alt me-2"></i>
                        Enlaces Útiles
                    </h5>
                    
                    <div class="list-group list-group-flush">
                        <a href="../medicos/" class="list-group-item list-group-item-action border-0">
                            <i class="fas fa-user-md me-2 text-primary"></i>
                            Directorio de Médicos
                        </a>
                        <a href="../instituciones/" class="list-group-item list-group-item-action border-0">
                            <i class="fas fa-hospital me-2 text-info"></i>
                            Instituciones de Salud
                        </a>
                        <?php if (!isLoggedIn()): ?>
                        <a href="../auth/register.php" class="list-group-item list-group-item-action border-0">
                            <i class="fas fa-user-plus me-2 text-success"></i>
                            Únete a la Comunidad
                        </a>
                        <?php endif; ?>
                        <?php if (isAdmin()): ?>
                        <a href="../admin/manage-news.php" class="list-group-item list-group-item-action border-0">
                            <i class="fas fa-cog me-2 text-warning"></i>
                            Gestionar Artículos
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Newsletter Section - REEMPLAZAR el placeholder existente -->
                <div class="sidebar-section" data-aos="fade-left" data-aos-delay="300">
                    <h5>
                        <i class="fas fa-envelope me-2"></i>
                        Newsletter Médico
                    </h5>
                    <p class="text-muted small">
                        Recibe los últimos artículos médicos directamente en tu correo.
                    </p>
                    <form id="newsletterForm" onsubmit="suscribirNewsletter(event)">
                        <div class="mb-3">
                            <input type="email" class="form-control" name="email" placeholder="Tu correo electrónico" required>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="nombre" placeholder="Tu nombre (opcional)">
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="newsletterBtn">
                            <i class="fas fa-paper-plane me-1"></i>
                            Suscribirse
                        </button>
                    </form>
                    <small class="text-muted mt-2 d-block">Puedes cancelar tu suscripción en cualquier momento.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h6><?php echo SITE_NAME; ?> - Revista Médica</h6>
                    <p class="text-muted small">
                        Información médica confiable y actualizada para profesionales de la salud y pacientes.
                    </p>
                </div>
                <div class="col-lg-6 text-lg-end">
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                    </div>
                    <small class="text-muted">
                        &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Todos los derechos reservados.
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS - Desactivado en móviles
        function initAOS() {
            if (window.innerWidth > 991) {
                AOS.init({
                    duration: 800,
                    once: true,
                    offset: 100,
                    disable: false
                });
            } else {
                // En móviles, desactivar AOS completamente
                AOS.init({
                    disable: true
                });
                
                // Forzar que todos los elementos con data-aos estén visibles sin animación
                document.querySelectorAll('[data-aos]').forEach(function(el) {
                    el.style.opacity = '1';
                    el.style.transform = 'none';
                    el.style.transition = 'none';
                    el.classList.remove('aos-animate');
                });
            }
        }
        
        // Inicializar AOS
        initAOS();
        
        // Re-inicializar AOS si cambia el tamaño de la ventana
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                if (window.innerWidth <= 991) {
                    // En móviles, forzar que no haya animaciones
                    document.querySelectorAll('[data-aos]').forEach(function(el) {
                        el.style.opacity = '1';
                        el.style.transform = 'none';
                        el.style.transition = 'none';
                        el.classList.remove('aos-animate');
                    });
                }
                AOS.refresh();
                initAOS();
            }, 250);
        });
        
        // Asegurar que en móviles no haya animaciones al cargar
        if (window.innerWidth <= 991) {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    document.querySelectorAll('[data-aos]').forEach(function(el) {
                        el.style.opacity = '1';
                        el.style.transform = 'none';
                        el.style.transition = 'none';
                        el.classList.remove('aos-animate');
                    });
                }, 100);
            });
            
            // Agregar parámetro 'mobile' a todos los enlaces de paginación si no existe
            document.querySelectorAll('.custom-pagination .page-link').forEach(function(link) {
                if (link.href && !link.href.includes('mobile=')) {
                    const url = new URL(link.href);
                    url.searchParams.set('mobile', '1');
                    link.href = url.toString();
                }
            });
        }

        // Auto-submit search form on input (with delay)
        let searchTimeout;
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (this.value.length >= 3 || this.value.length === 0) {
                        document.getElementById('filtersForm').submit();
                    }
                }, 1000);
            });
        }

        // Smooth scrolling for page navigation
        document.querySelectorAll('a[href*="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Loading state for pagination links
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function() {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            });
        });

        // Image lazy loading fallback
        document.querySelectorAll('img[loading="lazy"]').forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMzAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2Y4ZjlmYSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM2Yzc1N2QiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5JbWFnZW4gbm8gZGlzcG9uaWJsZTwvdGV4dD48L3N2Zz4=';
                this.alt = 'Imagen no disponible';
            });
        });

        // Article card hover effects
        document.querySelectorAll('.article-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Filter pills interaction
        document.querySelectorAll('.filter-pills .btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                // Remove active class from all buttons
                document.querySelectorAll('.filter-pills .btn').forEach(b => {
                    b.classList.remove('active');
                });
                // Add active class to clicked button
                this.classList.add('active');
            });
        });

        // Search input enhancement
        if (searchInput) {
            const searchContainer = searchInput.closest('.search-box');
            
            searchInput.addEventListener('focus', function() {
                searchContainer.style.transform = 'scale(1.02)';
                searchContainer.style.boxShadow = '0 5px 15px rgba(52, 152, 219, 0.2)';
            });
            
            searchInput.addEventListener('blur', function() {
                searchContainer.style.transform = 'scale(1)';
                searchContainer.style.boxShadow = 'none';
            });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
            
            // Escape to clear search
            if (e.key === 'Escape' && searchInput && searchInput === document.activeElement) {
                searchInput.value = '';
                searchInput.blur();
            }
        });

        // Scroll to top button (optional)
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const rate = scrolled * -0.5;
            const parallaxElements = document.querySelectorAll('.revista-header');
            
            parallaxElements.forEach(element => {
                element.style.transform = `translateY(${rate}px)`;
            });
        });

        // Show loading skeleton while navigating
        function showLoadingSkeleton() {
            const articlesContainer = document.querySelector('.row.g-4');
            if (articlesContainer) {
                articlesContainer.innerHTML = Array(6).fill(0).map(() => `
                    <div class="col-md-6">
                        <div class="card article-card">
                            <div class="loading-skeleton" style="height: 220px;"></div>
                            <div class="card-body">
                                <div class="loading-skeleton" style="height: 20px; margin-bottom: 10px;"></div>
                                <div class="loading-skeleton" style="height: 15px; width: 60%; margin-bottom: 10px;"></div>
                                <div class="loading-skeleton" style="height: 40px;"></div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }
        }

        // Performance optimization: Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in-up');
                }
            });
        }, observerOptions);

        // Observe article cards for performance
        document.querySelectorAll('.article-card').forEach(card => {
            observer.observe(card);
        });

        // Track article views (optional analytics)
        function trackArticleView(slug) {
            // This could send data to your analytics system
            console.log(`Article viewed: ${slug}`);
        }

        // Console info for developers
        console.log('%c🏥 Doctor Frontera - Revista Médica', 'color: #3498db; font-size: 16px; font-weight: bold;');
        console.log('%cFase 3 del proyecto cargada correctamente', 'color: #27ae60;');
        console.log(`%cMostrando ${document.querySelectorAll('.article-card').length} artículos`, 'color: #6c757d;');
    </script>

    <script>
    // Newsletter subscription
    function suscribirNewsletter(event) {
        event.preventDefault();
    
        const form = event.target;
        const formData = new FormData(form);
        formData.append('action', 'suscribir');
    
        const btn = document.getElementById('newsletterBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Suscribiendo...';
        btn.disabled = true;
    
        fetch('newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                form.reset();
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            showToast('Error al procesar suscripción', 'error');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }

    // Load popular tags
    function cargarTagsPopulares() {
        fetch('tags.php?action=popular_json')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.tags.length > 0) {
                const tagsContainer = document.getElementById('tagsCloud');
                let tagsHtml = '';
            
                data.tags.slice(0, 10).forEach(tag => {
                    tagsHtml += `
                        <a href="tags.php?action=view&tag=${encodeURIComponent(tag.slug)}" 
                           class="badge me-1 mb-1" 
                           style="background-color: ${tag.color}; text-decoration: none; font-size: 0.8rem;">
                            #${tag.nombre}
                        </a>
                    `;
                });
            
                tagsContainer.innerHTML = tagsHtml;
            }
        })
        .catch(error => console.error('Error loading tags:', error));
    }

    // Load tags on page load
    document.addEventListener('DOMContentLoaded', function() {
        // cargarTagsPopulares(); // Comentar hasta implementar endpoint
    });
    </script>
</body>
</html>