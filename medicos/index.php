<?php
/**
 * Directorio Público de Médicos - Doctor Frontera
 * Fase 4: Perfiles Públicos de Médicos
 */

require_once '../config/config.php';
require_once '../config/functions.php';

$db = getDB();

$bannerImagen = getConfigValue('banner_principal_imagen', '');

// Parámetros de filtro y búsqueda
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$especialidad = $_GET['especialidad'] ?? '';
$ciudad = $_GET['ciudad'] ?? '';
$busqueda = trim($_GET['search'] ?? '');
$verificado = $_GET['verificado'] ?? '';
$orden = $_GET['orden'] ?? 'nombre';

// Construir WHERE clause
// Mostrar médicos verificados y no verificados, pero solo con perfil completo
$whereConditions = [
    'm.cedula_profesional IS NOT NULL',
    'm.especialidad_id IS NOT NULL'
];
$params = [];

if ($especialidad) {
    $whereConditions[] = "m.especialidad_id = ?";
    $params[] = $especialidad;
}

if ($ciudad) {
    $whereConditions[] = "mp.ciudad LIKE ?";
    $params[] = "%$ciudad%";
}

if ($busqueda) {
    $whereConditions[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR e.nombre LIKE ? OR mp.titulo_profesional LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// Determinar ORDER BY
$orderClause = match($orden) {
    'experiencia' => 'ORDER BY m.anos_experiencia DESC',
    'calificacion' => 'ORDER BY mp.calificacion_promedio DESC',
    'recientes' => 'ORDER BY m.created_at DESC',
    default => 'ORDER BY u.nombre, u.apellido'
};

// Consulta principal
$medicos = $db->select(
    "SELECT DISTINCT 
        m.*, 
        u.nombre, 
        u.apellido,
        e.nombre as especialidad_nombre,
        e.prefijo as especialidad_prefijo,
        e.logo as especialidad_logo,
        mp.slug,
        mp.calificacion_promedio,
        mp.total_reseñas,
        mp.consulta_online,
        mp.consulta_presencial,
        mp.ciudad as ciudad,
        COALESCE(u.telefono, mp.celular_publico, mu.telefono) as telefono_principal,
        COALESCE(u.foto_perfil, mp.foto_perfil, m.foto_perfil) as foto_principal
    FROM medicos m
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN especialidades e ON m.especialidad_id = e.id
    LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
    LEFT JOIN medicos_consultorios mu ON m.id = mu.medico_id AND mu.es_principal = 1
    $whereClause
    AND u.activo = 1
    $orderClause
    LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);

// Contar total para paginación CORREGIDA
$totalMedicos = $db->selectOne(
    "SELECT COUNT(DISTINCT m.id) as total
    FROM medicos m
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN especialidades e ON m.especialidad_id = e.id
    LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
    LEFT JOIN medicos_consultorios mu ON m.id = mu.medico_id
    $whereClause
    AND u.activo = 1",
    $params
)['total'];

$totalPages = ceil($totalMedicos / $perPage);

// Obtener especialidades para filtro
$especialidades = $db->select(
    "SELECT e.id, e.nombre, COUNT(m.id) as total_medicos
    FROM especialidades e
    LEFT JOIN medicos m ON e.id = m.especialidad_id
        AND m.cedula_profesional IS NOT NULL
        AND m.especialidad_id IS NOT NULL
    LEFT JOIN usuarios u ON m.usuario_id = u.id AND u.activo = 1
    WHERE e.activo = 1
    GROUP BY e.id, e.nombre
    HAVING total_medicos > 0
    ORDER BY e.nombre"
);

// Obtener ciudades disponibles
$ciudades = $db->select(
    "SELECT ciudad, COUNT(*) as total_medicos FROM (
        SELECT DISTINCT mp.ciudad as ciudad, m.id
        FROM medicos_perfiles mp
        JOIN medicos m ON mp.medico_id = m.id
        JOIN usuarios u ON m.usuario_id = u.id
        WHERE mp.ciudad IS NOT NULL
        AND mp.ciudad != ''
        AND m.cedula_profesional IS NOT NULL
        AND m.especialidad_id IS NOT NULL
        AND u.activo = 1

    ) as ciudades_unificadas
    GROUP BY ciudad
    ORDER BY ciudad"
);

// Estadísticas para mostrar
$stats = [
    'total_medicos' => $db->selectOne("SELECT COUNT(*) as total FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.cedula_profesional IS NOT NULL AND m.especialidad_id IS NOT NULL AND u.activo = 1")['total'],
    'medicos_verificados' => $db->selectOne("SELECT COUNT(*) as total FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.verificado = 1 AND m.cedula_profesional IS NOT NULL AND m.especialidad_id IS NOT NULL AND u.activo = 1")['total'],
    'especialidades' => count($especialidades),
    'ciudades' => count($ciudades),
];

$pageTitle = 'Directorio de Médicos';
$pageDescription = 'Encuentra médicos en México. Directorio completo con especialidades, ubicaciones y calificaciones de pacientes.';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="médicos verificados, doctores México, especialistas médicos, consulta médica">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo SITE_URL; ?>/medicos/">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL; ?>/medicos/">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="<?php echo $pageDescription; ?>">
    <meta property="og:image" content="<?php echo SITE_URL; ?>/assets/images/og-medicos.jpg">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo SITE_URL; ?>/medicos/">
    <meta property="twitter:title" content="<?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="<?php echo $pageDescription; ?>">
    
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

        /* Header */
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
        }

        body {
            overflow-x: hidden;
        }

        .container {
            max-width: 100%;
            padding-left: 10px;
            padding-right: 10px;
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

        /* Header Styles */
        .directory-header {
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.6), rgba(52, 152, 219, 0.6)), 
                        url('<?php echo !empty($bannerImagen) ? UPLOAD_URL . $bannerImagen : "data:image/svg+xml,%3Csvg width='1200' height='600' xmlns='http://www.w3.org/2000/svg'%3E%3Crect width='1200' height='600' fill='%23f0f8ff'/%3E%3C/svg%3E"; ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 100px 0 80px;
            position: relative;
            overflow: hidden;
            min-height: 80vh;
        }
        
        /* Título más grande */
        .directory-header h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        
        .directory-header h1 i {
            font-size: 3.5rem;
        }
        
        /* Descripción más grande */
        .directory-header .lead {
            font-size: 1.5rem;
            margin-bottom: 2.5rem;
        }
        
        /* Buscador más grande */
        .directory-header .form-control-lg {
            font-size: 1.25rem;
            padding: 1rem 1.5rem;
            height: auto;
        }
        
        .directory-header .btn-lg {
            font-size: 1.25rem;
            padding: 1rem 1.5rem;
            min-width: 60px;
        }
        
        .directory-header .btn-lg i {
            font-size: 1.3rem;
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
            pointer-events: none; /* Permitir interacción con elementos debajo */
            z-index: 0;
        }
        
        /* Asegurar que el contenido del header esté por encima del ::before */
        .directory-header > .container {
            position: relative;
            z-index: 1;
        }
        
        /* Asegurar que el formulario sea interactuable */
        #headerSearchForm {
            position: relative;
            z-index: 2;
        }
        
        #headerSearchInput {
            position: relative;
            z-index: 2;
            pointer-events: auto;
        }
        
        /* Título más grande */
        .directory-header h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        
        .directory-header h1 i {
            font-size: 3.5rem;
        }
        
        /* Descripción más grande */
        .directory-header .lead {
            font-size: 1.5rem;
            margin-bottom: 2.5rem;
        }
        
        /* Buscador más grande */
        .directory-header .form-control-lg {
            font-size: 1.25rem;
            padding: 1rem 1.5rem;
            height: auto;
        }
        
        .directory-header .btn-lg {
            font-size: 1.25rem;
            padding: 1rem 1.5rem;
            min-width: 60px;
        }
        
        .directory-header .btn-lg i {
            font-size: 1.3rem;
        }

        .stats-bar {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 35px 25px;
            margin-top: 40px;
        }

        .stat-item {
            text-align: center;
            color: white;
            padding: 0.5rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            display: block;
            margin-bottom: 0.5rem;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.95;
            font-weight: 500;
        }
        
        /* Matriz 2x2 en móviles para estadísticas */
        @media (max-width: 991px) {
            .stats-bar .stats-row {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 1rem !important;
                margin: 0 !important;
            }
            
            .stats-bar .col-6 {
                width: 100% !important;
                max-width: 100% !important;
                flex: none !important;
                padding: 0 0.5rem !important;
            }
            
            .stats-bar .stat-number {
                font-size: 1.75rem;
            }
            
            .stats-bar .stat-label {
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 576px) {
            .stats-bar {
                padding: 15px;
            }
            
            .stats-bar .stat-number {
                font-size: 1.5rem;
            }
            
            .stats-bar .stat-label {
                font-size: 0.75rem;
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

        /* TARJETAS DE DOCTOR - ESTILO DEL INDEX.PHP */
        .doctor-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            height: 100%;
        }

        .doctor-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: var(--secondary-color);
        }

        .doctor-header {
            position: relative;
            height: 280px;
            overflow: hidden;
        }

        .doctor-avatar {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 30%;
        }

        .verified-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            color: var(--accent-color);
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: 600;
            z-index: 3;
        }

        .doctor-body {
            background: white;
            padding: 1.5rem;
            text-align: center;
        }

        .doctor-name {
            color: var(--primary-color);
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .doctor-specialty {
            color: var(--secondary-color);
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .view-profile-btn {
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
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .view-profile-btn:hover {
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

        /* Responsive */
        @media (max-width: 768px) {
            .directory-header {
                padding: 80px 0 60px;
            }
            
            .directory-header h1 {
                font-size: 2.5rem;
            }
            
            .directory-header h1 i {
                font-size: 2.5rem;
            }
            
            .directory-header .lead {
                font-size: 1.25rem;
            }
            
            .stats-bar {
                padding: 30px 20px;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            .stat-label {
                font-size: 1rem;
            }
            
            .filters-section {
                margin-top: -20px;
                padding: 20px;
            }
            
            .doctor-card {
                margin-bottom: 20px;
            }
        }
        
        /* Mostrar solo 4 médicos en móviles (matriz 2x2) */
        @media (max-width: 991px) {
            #medicosContainer .medico-item {
                display: none !important;
            }
            
            #medicosContainer .medico-item[data-medico-index="0"],
            #medicosContainer .medico-item[data-medico-index="1"],
            #medicosContainer .medico-item[data-medico-index="2"],
            #medicosContainer .medico-item[data-medico-index="3"] {
                display: block !important;
            }
            
            #medicosContainer.row {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 1rem !important;
                margin: 0 !important;
            }
            
            #medicosContainer .medico-item {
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
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Header -->
    <header class="directory-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-4 fw-bold mb-3">
                        <i class="fas fa-user-md me-3"></i>Directorio Médico
                    </h1>
                    <p class="lead mb-4">
                        Encuentra médicos cerca de ti. Profesionales certificados listos para atenderte.
                    </p>
                    
                    <!-- Quick Search -->
                    <div class="row">
                        <div class="col-md-8 mx-auto">
                            <form method="GET" action="" class="d-flex" id="headerSearchForm">
                                <input type="text" class="form-control form-control-lg me-2" 
                                       name="search" placeholder="Buscar médico o especialidad..." 
                                       value="<?php echo htmlspecialchars($busqueda); ?>"
                                       id="headerSearchInput">
                                <button type="submit" class="btn btn-light btn-lg">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stats Bar -->
            <div class="stats-bar">
                <div class="row stats-row">
                    <div class="col-lg-3 col-md-6 col-6 mb-3 mb-md-0">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($stats['total_medicos']); ?></span>
                            <span class="stat-label">Médicos Totales</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6 mb-3 mb-md-0">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($stats['medicos_verificados']); ?></span>
                            <span class="stat-label">Médicos Verificados</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6 mb-3 mb-md-0">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['especialidades']; ?></span>
                            <span class="stat-label">Especialidades</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6 mb-3 mb-md-0">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['ciudades']; ?></span>
                            <span class="stat-label">Ciudades</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Filters Section -->
    <div class="container">
        <div class="filters-section">
            <h5 class="filter-title">
                <i class="fas fa-filter me-2"></i>Filtros de Búsqueda
            </h5>
            
            <form method="GET" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Especialidad</label>
                        <select class="form-select" name="especialidad">
                            <option value="">Todas las especialidades</option>
                            <?php foreach ($especialidades as $esp): ?>
                            <option value="<?php echo $esp['id']; ?>" 
                                    <?php echo $especialidad == $esp['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($esp['nombre']); ?> (<?php echo $esp['total_medicos']; ?>)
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
                                <?php echo htmlspecialchars($c['ciudad']); ?> (<?php echo $c['total_medicos']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Buscar</label>
                        <input type="text" class="form-control" name="search" 
                               placeholder="Nombre del médico..." 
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
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['orden' => 'experiencia'])); ?>" 
                               class="sort-btn <?php echo $orden == 'experiencia' ? 'active' : ''; ?>">
                                <i class="fas fa-briefcase me-1"></i>Experiencia
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['orden' => 'calificacion'])); ?>" 
                               class="sort-btn <?php echo $orden == 'calificacion' ? 'active' : ''; ?>">
                                <i class="fas fa-star me-1"></i>Calificación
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
        <?php if (!empty($medicos)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="text-muted">
                    <i class="fas fa-search-location me-2"></i>
                    <?php echo number_format($totalMedicos); ?> médicos encontrados
                    <?php if ($busqueda): ?>
                        para "<?php echo htmlspecialchars($busqueda); ?>"
                    <?php endif; ?>
                </h4>
            </div>
        </div>
        
        <div class="row" id="medicosContainer">
            <?php foreach ($medicos as $index => $medico): ?>
            <div class="col-lg-4 col-md-6 col-6 mb-4 medico-item" data-medico-index="<?php echo $index; ?>">
                <div class="doctor-card">
                    <div class="doctor-header">
                        <?php if ($medico['verificado'] == 1): ?>
                        <div class="verified-badge">
                            <i class="fas fa-check-circle me-1"></i>Verificado
                        </div>
                        <?php else: ?>
                        <div class="verified-badge" style="background: #f8d7da; color: #721c24;">
                            <i class="fas fa-clock me-1"></i>No Verificado
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['foto_principal'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_principal']); ?>"  
                                 class="doctor-avatar" alt="Dr. <?php echo htmlspecialchars($medico['nombre']); ?>">
                        <?php else: ?>
                            <div class="doctor-avatar bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-user-md fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="doctor-body">
                        <h5 class="doctor-name">
                            <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>
                        </h5>
    
                        <p class="doctor-specialty">
                            <?php if (!empty($medico['especialidad_logo'])): ?>
                                <i class="fas fa-<?php echo htmlspecialchars($medico['especialidad_logo']); ?> me-2"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($medico['especialidad_nombre'] ?? 'Medicina General'); ?>
                        </p>
                        
                        <?php
                        $profileUrl = !empty($medico['slug']) 
                            ? "perfil.php?slug=" . urlencode($medico['slug'])
                            : "perfil.php?id=" . $medico['id'];
                        ?>
                        
                        <a href="<?php echo $profileUrl; ?>" class="view-profile-btn">
                            Ver Perfil
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Paginación de médicos">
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
                    <?php echo min($page * $perPage, $totalMedicos); ?> de 
                    <?php echo number_format($totalMedicos); ?> médicos
                </small>
            </div>
        </nav>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="fas fa-user-md empty-icon"></i>
            <h3>No se encontraron médicos</h3>
            <p class="mb-4">
                <?php if ($busqueda || $especialidad || $ciudad): ?>
                    No hay médicos que coincidan con los filtros seleccionados.
                    <br>Intenta ajustar los criterios de búsqueda.
                <?php else: ?>
                    Aún no hay médicos registrados en el directorio.
                <?php endif; ?>
            </p>
            
            <?php if ($busqueda || $especialidad || $ciudad): ?>
            <a href="index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-refresh me-2"></i>Ver Todos los Médicos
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
        <p class="mt-2">Cargando médicos...</p>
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
        // AOS desactivado para mejor rendimiento y carga inmediata de la paginación
        // AOS.init({
        //     duration: 800,
        //     once: true,
        //     offset: 100
        // });

        // Auto-submit form on filter change
        document.querySelectorAll('#filterForm select').forEach(select => {
            select.addEventListener('change', function() {
                // Show loading
                document.getElementById('loadingSpinner').style.display = 'block';
                document.getElementById('medicosContainer').style.opacity = '0.5';
                
                // Submit form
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

        // Asegurar que el formulario de búsqueda del header funcione
        const headerSearchForm = document.getElementById('headerSearchForm');
        if (headerSearchForm) {
            headerSearchForm.addEventListener('submit', function(e) {
                e.preventDefault(); // Prevenir el envío por defecto
                const searchValue = this.querySelector('input[name="search"]').value.trim();
                const url = new URL(window.location.href);
                
                // Si está vacío, limpiar la búsqueda
                if (searchValue.length === 0) {
                    url.searchParams.delete('search');
                } else {
                    // Si tiene valor, establecer el parámetro de búsqueda
                    url.searchParams.set('search', searchValue);
                }
                
                // Resetear a página 1 cuando se busca
                url.searchParams.set('page', '1');
                
                // Redirigir a la nueva URL
                window.location.href = url.toString();
            });
        }
        
        // Search input enhancement para el formulario de filtros
        const searchInput = document.querySelector('#filterForm input[name="search"]');
        if (searchInput) {
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                
                // Auto-search after user stops typing for 1 second
                searchTimeout = setTimeout(() => {
                    if (this.value.length >= 3 || this.value.length === 0) {
                        document.getElementById('filterForm').submit();
                    }
                }, 1000);
            });
            
            // Clear button for search
            if (searchInput.value) {
                const clearBtn = document.createElement('button');
                clearBtn.type = 'button';
                clearBtn.className = 'btn btn-outline-secondary btn-sm ms-2';
                clearBtn.innerHTML = '<i class="fas fa-times"></i>';
                clearBtn.onclick = () => {
                    searchInput.value = '';
                    document.getElementById('filterForm').submit();
                };
                searchInput.parentNode.appendChild(clearBtn);
            }
        }

        // Add hover effects to doctor cards
        document.querySelectorAll('.doctor-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Analytics tracking (placeholder for future implementation)
        function trackDoctorView(doctorId) {
            // Future: Send analytics data
            console.log('Doctor viewed:', doctorId);
        }

        // Track clicks on profile buttons
        document.querySelectorAll('.view-profile-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const card = this.closest('.doctor-card');
                const doctorName = card.querySelector('.doctor-name').textContent;
                
                // Track event
                trackDoctorView(doctorName);
                
                // Add loading state
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Cargando perfil...';
            });
        });

        // Mobile improvements
        if (window.innerWidth <= 768) {
            // Make cards more touch-friendly
            document.querySelectorAll('.doctor-card').forEach(card => {
                card.style.marginBottom = '20px';
            });
            
            // Adjust stats bar for mobile
            document.querySelectorAll('.stat-label').forEach(label => {
                label.style.fontSize = '0.7rem';
            });
        }

        // Intersection Observer for lazy loading future images
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.classList.remove('lazy');
                            observer.unobserve(img);
                        }
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }

        // Form validation
        document.getElementById('filterForm').addEventListener('submit', function(e) {
            const formData = new FormData(this);
            let hasFilter = false;
            
            for (let [key, value] of formData.entries()) {
                if (value && key !== 'page') {
                    hasFilter = true;
                    break;
                }
            }
            
            if (!hasFilter && this.querySelector('input[name="search"]').value.length > 0 && this.querySelector('input[name="search"]').value.length < 3) {
                e.preventDefault();
                alert('Por favor ingresa al menos 3 caracteres para buscar');
                return false;
            }
        });

        // Smooth scroll for sort buttons
        document.querySelectorAll('.sort-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Show loading
                document.getElementById('loadingSpinner').style.display = 'block';
                
                // Navigate after animation
                setTimeout(() => {
                    window.location.href = this.href;
                }, 300);
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Focus search with Ctrl+F or Cmd+F
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                document.querySelector('input[name="search"]').focus();
            }
            
            // Clear filters with Escape
            if (e.key === 'Escape') {
                const currentUrl = new URL(window.location);
                if (currentUrl.search) {
                    window.location.href = 'index.php';
                }
            }
        });

        // Show total results in page title
        document.addEventListener('DOMContentLoaded', function() {
            const totalResults = <?php echo $totalMedicos; ?>;
            if (totalResults > 0) {
                document.title = `${totalResults} Médicos Encontrados - <?php echo SITE_NAME; ?>`;
            }
        });

        // Auto-refresh every 5 minutes to get updated data
        setTimeout(() => {
            window.location.reload();
        }, 300000); // 5 minutes

        console.log('Directorio de Médicos cargado - Total:', <?php echo $totalMedicos; ?>);
    </script>

    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "ItemList",
        "name": "Directorio de Médicos Verificados",
        "description": "<?php echo $pageDescription; ?>",
        "numberOfItems": <?php echo $totalMedicos; ?>,
        "itemListElement": [
            <?php foreach (array_slice($medicos, 0, 10) as $index => $medico): ?>
            {
                "@type": "Person",
                "@id": "<?php echo SITE_URL; ?>/medicos/perfil.php?id=<?php echo $medico['id']; ?>",
                "name": "Dr. <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?>",
                "jobTitle": "<?php echo htmlspecialchars($medico['especialidad_nombre'] ?? 'Médico'); ?>",
                "worksFor": {
                    "@type": "Organization",
                    "name": "<?php echo SITE_NAME; ?>"
                },
                <?php if (!empty($medico['foto_perfil'])): ?>
                "image": "<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_perfil']); ?>",
                <?php endif; ?>
                "url": "<?php echo SITE_URL; ?>/medicos/perfil.php?id=<?php echo $medico['id']; ?>"
            }<?php echo $index < min(9, count($medicos) - 1) ? ',' : ''; ?>
            <?php endforeach; ?>
        ]
    }
    </script>
</body>
</html>