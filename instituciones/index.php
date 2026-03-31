<?php
/**
 * Directorio Público de Instituciones - Doctor Frontera
 * Directorio de hospitales, clínicas y centros médicos
 */

require_once '../config/config.php';
require_once '../config/functions.php';

$db = getDB();

$bannerImagen = getConfigValue('banner_principal_imagen', '');

// Parámetros de filtro y búsqueda
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$tipo = $_GET['tipo'] ?? '';
$ciudad = $_GET['ciudad'] ?? '';
$busqueda = trim($_GET['search'] ?? '');
$orden = $_GET['orden'] ?? 'nombre';

// Construir WHERE clause
$whereConditions = ['activo = 1']; // Solo instituciones activas
$params = [];

if ($tipo) {
    $whereConditions[] = "tipo = ?";
    $params[] = $tipo;
}

if ($ciudad) {
    $whereConditions[] = "ciudad LIKE ?";
    $params[] = "%$ciudad%";
}

if ($busqueda) {
    $whereConditions[] = "(nombre LIKE ? OR descripcion LIKE ? OR tipo LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// Determinar ORDER BY
$orderClause = match($orden) {
    'tipo' => 'ORDER BY tipo, nombre',
    'ciudad' => 'ORDER BY ciudad, nombre',
    'recientes' => 'ORDER BY created_at DESC',
    default => 'ORDER BY nombre'
};

// Consulta principal
$instituciones = $db->select(
    "SELECT * FROM instituciones 
     $whereClause
     $orderClause
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);

// Contar total para paginación
$totalInstituciones = $db->selectOne(
    "SELECT COUNT(*) as total FROM instituciones $whereClause",
    $params
)['total'];

$totalPages = ceil($totalInstituciones / $perPage);

// Obtener tipos para filtro - MEJORADO
$tipos = $db->select(
    "SELECT DISTINCT tipo, COUNT(*) as total 
     FROM instituciones 
     WHERE activo = 1 AND tipo IS NOT NULL AND tipo != ''
     GROUP BY tipo 
     ORDER BY tipo"
);

// Obtener ciudades disponibles
$ciudades = $db->select(
    "SELECT DISTINCT ciudad, COUNT(*) as total 
     FROM instituciones 
     WHERE ciudad IS NOT NULL AND ciudad != '' AND activo = 1 
     GROUP BY ciudad 
     ORDER BY ciudad"
);

// Estadísticas para mostrar
$stats = [
    'total_instituciones' => $totalInstituciones,
    'tipos' => count($tipos),
    'ciudades' => count($ciudades),
    'destacadas' => $db->selectOne("SELECT COUNT(*) as total FROM instituciones WHERE activo = 1 AND mostrar_en_inicio = 1")['total']
];

$pageTitle = 'Directorio de Instituciones Médicas';
$pageDescription = 'Encuentra hospitales, clínicas y centros médicos en México. Directorio completo de instituciones de salud verificadas.';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="hospitales, clínicas, centros médicos, instituciones de salud, México">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo SITE_URL; ?>/instituciones/">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL; ?>/instituciones/">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="<?php echo $pageDescription; ?>">
    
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
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--light-gray);
        }

        /* Header Navigation */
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

        .navbar-nav .nav-link.active {
            background-color: rgba(52, 152, 219, 0.2) !important;
            color: var(--secondary-color) !important;
            font-weight: 600;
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

        /* Header Styles */
        .directory-header {
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.6), rgba(52, 152, 219, 0.6)), 
                        url('<?php echo !empty($bannerImagen) ? UPLOAD_URL . $bannerImagen : "data:image/svg+xml,%3Csvg width='1200' height='600' xmlns='http://www.w3.org/2000/svg'%3E%3Crect width='1200' height='600' fill='%23f0f8ff'/%3E%3C/svg%3E"; ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 80px 0 60px;
            position: relative;
            overflow: hidden;
            min-height: 80vh;
        }

        .directory-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="white" opacity="0.1"><path d="M0,0v46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1047.74,0,1000,0Z"></path></svg>') repeat-x;
            background-size: 100% 100px;
        }

        .stats-bar {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
        }

        .stat-item {
            text-align: center;
            color: white;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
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

        /* Institution Cards - MEJORADO */
        .institution-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .institution-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: var(--secondary-color);
        }

        .institution-header {
            position: relative;
            height: 250px;
            background: linear-gradient(135deg, #2c5282 0%, #3182ce 100%);
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .institution-header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(44, 82, 130, 0.7) 0%, rgba(49, 130, 206, 0.7) 100%);
            z-index: 1;
        }
        
        .institution-header > * {
            position: relative;
            z-index: 2;
        }

        .institution-logo {
            max-width: 180px;
            max-height: 180px;
            width: auto;
            height: auto;
            object-fit: contain;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .type-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            color: var(--primary-blue);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            z-index: 3;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .institution-body {
            padding: 1.5rem;
            text-align: center;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .institution-name {
            color: var(--primary-color);
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0.8rem;
            min-height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.3;
        }

        .institution-location {
            color: var(--text-gray);
            font-size: 0.95rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .institution-description {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 1.2rem;
            line-height: 1.5;
            flex-grow: 1;
        }

        .view-institution-btn {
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
        }

        .view-institution-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(52, 152, 219, 0.3);
            color: white;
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

        /* Sort buttons */
        .sort-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .sort-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: var(--text-gray);
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .sort-btn.active, .sort-btn:hover {
            background: var(--primary-blue);
            color: white;
            border-color: var(--primary-blue);
            text-decoration: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .directory-header {
                padding: 60px 0 40px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .filters-section {
                margin-top: -20px;
                padding: 20px;
            }
            
            .institution-card {
                margin-bottom: 20px;
            }

            .institution-header {
                height: 200px;
            }

            .institution-logo {
                max-width: 150px;
                max-height: 150px;
            }
        }

        /* Mostrar solo 4 instituciones en móviles (matriz 2x2) */
        @media (max-width: 991px) {
            /* Desactivar todas las animaciones AOS en móviles */
            [data-aos] {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            
            #institucionesContainer .institucion-item {
                display: none !important;
            }
            
            #institucionesContainer .institucion-item[data-institucion-index="0"],
            #institucionesContainer .institucion-item[data-institucion-index="1"],
            #institucionesContainer .institucion-item[data-institucion-index="2"],
            #institucionesContainer .institucion-item[data-institucion-index="3"] {
                display: block !important;
            }
            
            #institucionesContainer.row {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 1rem !important;
                margin: 0 !important;
            }
            
            #institucionesContainer .institucion-item {
                width: 100% !important;
                max-width: 100% !important;
                flex: none !important;
                padding: 0 !important;
                margin-bottom: 1rem !important;
            }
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
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Header -->
    <header class="directory-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-4 fw-bold mb-3" data-aos="fade-up">
                        <i class="fas fa-hospital me-3"></i>Directorio de Instituciones
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                        Encuentra hospitales, clínicas y centros médicos cerca de ti. Instituciones de salud verificadas y confiables.
                    </p>
                    
                    <!-- Quick Search -->
                    <div class="row" data-aos="fade-up" data-aos-delay="200">
                        <div class="col-md-8 mx-auto">
                            <form method="GET" class="d-flex">
                                <input type="text" class="form-control form-control-lg me-2" 
                                       name="search" placeholder="Buscar institución..." 
                                       value="<?php echo htmlspecialchars($busqueda); ?>">
                                <button type="submit" class="btn btn-light btn-lg">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stats Bar -->
            <div class="stats-bar" data-aos="fade-up" data-aos-delay="300">
                <div class="row">
                    <div class="col-lg-3 col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($stats['total_instituciones']); ?></span>
                            <span class="stat-label">Instituciones</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['tipos']; ?></span>
                            <span class="stat-label">Tipos</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['ciudades']; ?></span>
                            <span class="stat-label">Ciudades</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['destacadas']; ?></span>
                            <span class="stat-label">Destacadas</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Filters Section -->
    <div class="container">
        <div class="filters-section" data-aos="fade-up">
            <h5 class="filter-title">
                <i class="fas fa-filter me-2"></i>Filtros de Búsqueda
            </h5>
            
            <form method="GET" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tipo</label>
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
                    
                    <div class="col-md-3">
                        <label class="form-label">Ciudad</label>
                        <select class="form-select" name="ciudad">
                            <option value="">Todas las ciudades</option>
                            <?php foreach ($ciudades as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['ciudad']); ?>" 
                                    <?php echo $ciudad == $c['ciudad'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['ciudad']); ?> (<?php echo $c['total']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Buscar</label>
                        <input type="text" class="form-control" name="search" 
                               placeholder="Nombre de la institución..." 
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
                
                <div class="row mt-3">
                    <div class="col-12">
                        <label class="form-label">Ordenar por:</label>
                        <div class="sort-buttons">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['orden' => 'nombre'])); ?>" 
                               class="sort-btn <?php echo $orden == 'nombre' ? 'active' : ''; ?>">
                                <i class="fas fa-sort-alpha-down me-1"></i>Nombre
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['orden' => 'tipo'])); ?>" 
                               class="sort-btn <?php echo $orden == 'tipo' ? 'active' : ''; ?>">
                                <i class="fas fa-layer-group me-1"></i>Tipo
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['orden' => 'ciudad'])); ?>" 
                               class="sort-btn <?php echo $orden == 'ciudad' ? 'active' : ''; ?>">
                                <i class="fas fa-map-marker-alt me-1"></i>Ciudad
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['orden' => 'recientes'])); ?>" 
                               class="sort-btn <?php echo $orden == 'recientes' ? 'active' : ''; ?>">
                                <i class="fas fa-clock me-1"></i>Más Recientes
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Section -->
    <div class="container mt-5">
        <?php if (!empty($instituciones)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="text-muted">
                    <i class="fas fa-hospital me-2"></i>
                    <?php echo number_format($totalInstituciones); ?> instituciones encontradas
                    <?php if ($busqueda): ?>
                        para "<?php echo htmlspecialchars($busqueda); ?>"
                    <?php endif; ?>
                </h4>
            </div>
        </div>
        
        <div class="row" id="institucionesContainer">
            <?php foreach ($instituciones as $index => $inst): ?>
            <div class="col-lg-4 col-md-6 col-6 mb-4 institucion-item" data-institucion-index="<?php echo $index; ?>" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                <div class="institution-card">
                    <div class="institution-header" <?php if (!empty($inst['banner_personalizado'])): ?>style="background-image: url('<?php echo UPLOAD_URL . htmlspecialchars($inst['banner_personalizado']); ?>');"<?php endif; ?>>
                        <span class="type-badge">
                            <?php echo htmlspecialchars($inst['tipo']); ?>
                        </span>
                        
                        <?php if (!empty($inst['logo'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($inst['logo']); ?>"  
                                 class="institution-logo" 
                                 alt="<?php echo htmlspecialchars($inst['nombre']); ?>">
                        <?php else: ?>
                            <div class="institution-logo bg-white d-flex align-items-center justify-content-center">
                                <i class="fas fa-hospital fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="institution-body">
                        <div>
                            <h5 class="institution-name">
                                <?php echo htmlspecialchars($inst['nombre']); ?>
                            </h5>
        
                            <?php if (!empty($inst['ciudad'])): ?>
                            <p class="institution-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($inst['ciudad'] . ', ' . $inst['estado']); ?>
                            </p>
                            <?php endif; ?>
                            
                            <?php if (!empty($inst['descripcion'])): ?>
                            <p class="institution-description">
                                <?php echo htmlspecialchars(substr($inst['descripcion'], 0, 100)) . (strlen($inst['descripcion']) > 100 ? '...' : ''); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <a href="institucion.php?id=<?php echo $inst['id']; ?>" class="view-institution-btn">
                            <i class="fas fa-eye me-2"></i>Ver Institución
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Paginación de instituciones" data-aos="fade-up">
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
                    <?php echo min($page * $perPage, $totalInstituciones); ?> de 
                    <?php echo number_format($totalInstituciones); ?> instituciones
                </small>
            </div>
        </nav>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state" data-aos="fade-up">
            <i class="fas fa-hospital empty-icon"></i>
            <h3>No se encontraron instituciones</h3>
            <p class="mb-4">
                <?php if ($busqueda || $tipo || $ciudad): ?>
                    No hay instituciones que coincidan con los filtros seleccionados.
                    <br>Intenta ajustar los criterios de búsqueda.
                <?php else: ?>
                    Aún no hay instituciones registradas en el directorio.
                <?php endif; ?>
            </p>
            
            <?php if ($busqueda || $tipo || $ciudad): ?>
            <a href="index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-refresh me-2"></i>Ver Todas las Instituciones
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Cargando...</span>
        </div>
        <p class="mt-2">Cargando instituciones...</p>
    </div>

    <!-- Back to Top Button -->
    <button type="button" class="btn btn-primary position-fixed bottom-0 end-0 m-4 rounded-circle d-none" 
            id="backToTop" style="width: 50px; height: 50px; z-index: 1000;">
        <i class="fas fa-chevron-up"></i>
    </button>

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
            }
        }
        
        // Inicializar AOS
        initAOS();
        
        // Re-inicializar AOS si cambia el tamaño de la ventana
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                AOS.refresh();
                initAOS();
            }, 250);
        });

        // Auto-submit form on filter change
        document.querySelectorAll('#filterForm select').forEach(select => {
            select.addEventListener('change', function() {
                document.getElementById('loadingSpinner').style.display = 'block';
                document.getElementById('institucionesContainer').style.opacity = '0.5';
                
                setTimeout(() => {
                    this.form.submit();
                }, 300);
            });
        });

        // Back to top button
        const backToTop = document.getElementById('backToTop');
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTop.classList.remove('d-none');
            } else {
                backToTop.classList.add('d-none');
            }
        });

        backToTop.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Search input enhancement
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                
                searchTimeout = setTimeout(() => {
                    if (this.value.length >= 3 || this.value.length === 0) {
                        document.getElementById('filterForm').submit();
                    }
                }, 1000);
            });
        }

        // Add hover effects to institution cards
        document.querySelectorAll('.institution-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Track clicks on view buttons
        document.querySelectorAll('.view-institution-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Cargando...';
            });
        });

        // Mobile improvements
        if (window.innerWidth <= 768) {
            document.querySelectorAll('.institution-card').forEach(card => {
                card.style.marginBottom = '20px';
            });
        }

        // Smooth scroll for sort buttons
        document.querySelectorAll('.sort-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('loadingSpinner').style.display = 'block';
                setTimeout(() => {
                    window.location.href = this.href;
                }, 300);
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                document.querySelector('input[name="search"]').focus();
            }
            
            if (e.key === 'Escape') {
                const currentUrl = new URL(window.location);
                if (currentUrl.search) {
                    window.location.href = 'index.php';
                }
            }
        });

        console.log('Directorio de Instituciones cargado - Total:', <?php echo $totalInstituciones; ?>);
    </script>

    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "ItemList",
        "name": "Directorio de Instituciones Médicas",
        "description": "<?php echo $pageDescription; ?>",
        "numberOfItems": <?php echo $totalInstituciones; ?>,
        "itemListElement": [
            <?php foreach (array_slice($instituciones, 0, 10) as $index => $inst): ?>
            {
                "@type": "MedicalClinic",
                "@id": "<?php echo SITE_URL; ?>/instituciones/institucion.php?id=<?php echo $inst['id']; ?>",
                "name": "<?php echo htmlspecialchars($inst['nombre']); ?>",
                "medicalSpecialty": "<?php echo htmlspecialchars($inst['tipo']); ?>",
                <?php if (!empty($inst['logo'])): ?>
                "image": "<?php echo UPLOAD_URL . htmlspecialchars($inst['logo']); ?>",
                <?php endif; ?>
                <?php if (!empty($inst['direccion'])): ?>
                "address": {
                    "@type": "PostalAddress",
                    "streetAddress": "<?php echo htmlspecialchars($inst['direccion']); ?>",
                    "addressLocality": "<?php echo htmlspecialchars($inst['ciudad']); ?>",
                    "addressRegion": "<?php echo htmlspecialchars($inst['estado']); ?>",
                    "addressCountry": "MX"
                },
                <?php endif; ?>
                <?php if (!empty($inst['telefono'])): ?>
                "telephone": "<?php echo htmlspecialchars($inst['telefono']); ?>",
                <?php endif; ?>
                "url": "<?php echo SITE_URL; ?>/instituciones/institucion.php?id=<?php echo $inst['id']; ?>"
            }<?php echo $index < min(9, count($instituciones) - 1) ? ',' : ''; ?>
            <?php endforeach; ?>
        ]
    }
    </script>
</body>
</html>