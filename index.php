<?php
/**
 * Página principal de Doctor Frontera
 */

require_once 'config/config.php';
require_once 'config/functions.php';

// Verificar si la ruta solicitada es realmente la página principal
// Si se accede a una ruta que no existe, mostrar 404
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$requestPath = parse_url($requestUri, PHP_URL_PATH);
$requestPath = rtrim($requestPath, '/');

// Si la ruta no es la raíz y no es un archivo/directorio existente, mostrar 404
if ($requestPath !== '' && $requestPath !== '/') {
    // Verificar si es un archivo o directorio existente
    $fullPath = __DIR__ . $requestPath;
    $fullPathWithIndex = $fullPath . '/index.php';
    
    // Si no es un archivo ni un directorio con index.php, mostrar 404
    if (!file_exists($fullPath) && !file_exists($fullPathWithIndex)) {
        // Verificar si es una ruta especial que debería ser manejada
        $specialRoutes = [
            '/medicos',
            '/instituciones',
            '/revista',
            '/admin',
            '/auth',
            '/api',
            '/perfil',
            '/mi-perfil',
            '/cuponera',
            '/widget',
            '/newsletter-widget',
            '/check_smtp',
            '/test_email',
            '/verificar-datos-bd',
            '/debug_cupones',
            '/debug_cupon_display'
        ];
        
        $isSpecialRoute = false;
        foreach ($specialRoutes as $route) {
            if (strpos($requestPath, $route) === 0) {
                $isSpecialRoute = true;
                break;
            }
        }
        
        // Si no es una ruta especial, mostrar 404
        if (!$isSpecialRoute) {
            http_response_code(404);
            include __DIR__ . '/404.php';
            exit;
        }
    }
}

$db = getDB();

// Obtener configuraciones del sitio
$sitioNombre = getConfigValue('sitio_nombre', SITE_NAME);
$bannerTitulo = getConfigValue('banner_principal_titulo', 'Bienvenido a Doctor Frontera');
$bannerSubtitulo = getConfigValue('banner_principal_subtitulo', 'Tu fuente confiable de información médica');
$bannerImagen = getConfigValue('banner_principal_imagen', '');
$bannerVideo = getConfigValue('banner_video', '');

echo "<!-- DEBUG: bannerVideo = " . htmlspecialchars($bannerVideo) . " -->";
echo "<!-- DEBUG: Video URL completa = " . UPLOAD_URL . htmlspecialchars($bannerVideo) . " -->";
echo "<!-- DEBUG: ¿Vacío? = " . (empty($bannerVideo) ? 'SÍ' : 'NO') . " -->";

$mostrarCarruselMedicos = getConfigValue('mostrar_carrusel_medicos', true);
$mostrarCarruselInstituciones = getConfigValue('mostrar_carrusel_instituciones', true);
$numeroNoticiasInicio = getConfigValue('numero_noticias_inicio', 6);

// Obtener datos para la página de inicio
$noticias = getNoticiasInicio($numeroNoticiasInicio);
$medicos = $mostrarCarruselMedicos ? getMedicosParaInicio(36) : [];
$instituciones = $mostrarCarruselInstituciones ? getInstitucionesParaInicio(20) : [];
$especialidades = getEspecialidades();

// Eliminar duplicados de especialidades por ID y filtrar las que no tienen descripción
$especialidadesUnicas = [];
$idsVistos = [];
foreach ($especialidades as $esp) {
    // Solo incluir si no está duplicada Y tiene descripción
    if (!in_array($esp['id'], $idsVistos) && !empty(trim($esp['descripcion'] ?? ''))) {
        $especialidadesUnicas[] = $esp;
        $idsVistos[] = $esp['id'];
    }
}
$especialidades = $especialidadesUnicas;
$totalInstituciones = $db->selectOne("SELECT COUNT(*) as total FROM instituciones WHERE activo = 1")['total'];
$totalMedicosVerificados = $db->selectOne("SELECT COUNT(*) as total FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.verificado = 1 AND u.activo = 1")['total'];
$totalMedicos = $db->selectOne("SELECT COUNT(*) as total FROM medicos_perfiles mp JOIN medicos m ON mp.medico_id = m.id JOIN usuarios u ON m.usuario_id = u.id WHERE u.activo = 1")['total'];


$pageTitle = 'Inicio';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $sitioNombre; ?> - Revista médica y red social</title>
    <meta name="description" content="<?php echo getConfigValue('sitio_descripcion', 'Revista médica y red social para profesionales de la salud'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon-32x32.png">
    <link rel="apple-touch-icon" href="apple-touch-icon.png">
    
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
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
        }
        
        /* Optimización de renderizado */
        * {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Optimizar imágenes */
        img {
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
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
            will-change: background-color, box-shadow;
            transform: translateZ(0); /* Aceleración por hardware */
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

        /* Prevenir overflow horizontal - Reglas globales para móviles */
        * {
            box-sizing: border-box;
        }

        html {
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
        }

        body {
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
            margin: 0;
            padding: 0;
            position: relative;
        }

        /* Contenedores principales */
        .container,
        .container-fluid {
            width: 100%;
            max-width: 100%;
            padding-left: 15px;
            padding-right: 15px;
            margin-left: auto;
            margin-right: auto;
            box-sizing: border-box;
        }

        /* Ajustes específicos para móviles */
        @media (max-width: 991px) {
            html {
                overflow-x: hidden;
                width: 100%;
                max-width: 100vw;
            }

            body {
                overflow-x: hidden;
                width: 100%;
                max-width: 100vw;
                position: relative;
            }

            .container,
            .container-fluid {
                width: 100%;
                max-width: 100%;
                padding-left: 12px;
                padding-right: 12px;
                margin-left: 0;
                margin-right: 0;
            }

            /* Prevenir que elementos se salgan */
            .row {
                margin-left: -12px;
                margin-right: -12px;
            }

            .row > * {
                padding-left: 12px;
                padding-right: 12px;
            }

            /* Asegurar que imágenes no se desborden */
            img {
                max-width: 100%;
                height: auto;
                display: block;
            }

            /* Asegurar que videos no se desborden */
            video,
            iframe,
            embed,
            object {
                max-width: 100%;
                width: 100%;
                height: auto;
            }

            /* Prevenir overflow en elementos con ancho fijo */
            * {
                max-width: 100%;
            }

            /* Excepciones para elementos que necesitan mantener su tamaño */
            .navbar-collapse,
            .mobile-menu-overlay {
                max-width: none;
            }

            /* Asegurar que los elementos absolutos no se salgan */
            [style*="position: absolute"],
            [style*="position: fixed"] {
                max-width: 100vw;
            }

            /* Prevenir overflow en elementos con transform */
            *[style*="transform"] {
                max-width: 100%;
            }

            /* Asegurar que las tablas sean responsivas */
            table {
                width: 100%;
                max-width: 100%;
                table-layout: auto;
            }

            /* Prevenir overflow en elementos con padding grande */
            .p-5, .px-5, .py-5 {
                box-sizing: border-box;
            }
        }

        @media (max-width: 576px) {
            .container,
            .container-fluid {
            padding-left: 10px;
            padding-right: 10px;
            }

            .row {
                margin-left: -10px;
                margin-right: -10px;
            }

            .row > * {
                padding-left: 10px;
                padding-right: 10px;
            }
        }

        @media (max-width: 480px) {
            .container,
            .container-fluid {
                padding-left: 8px;
                padding-right: 8px;
            }

            .row {
                margin-left: -8px;
                margin-right: -8px;
            }

            .row > * {
                padding-left: 8px;
                padding-right: 8px;
            }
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

        /* Hero Section */
        .hero-section {
            position: relative;
            min-height: 80vh;
            display: flex;
            align-items: center;
            color: white;
            text-align: center;
            overflow: hidden;
            z-index: 1;
            width: 100%;
            max-width: 100vw;
            box-sizing: border-box;
        }

        /* Video de fondo */
        .hero-video-background {
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translate(-50%, -50%);
            z-index: -2;
            object-fit: cover;
            max-width: none; /* Permitir que el video de fondo se extienda */
        }

        /* Asegurar que todas las secciones respeten el ancho */
        section {
            width: 100%;
            max-width: 100vw;
            box-sizing: border-box;
            overflow-x: hidden;
        }

        /* Carruseles y contenedores deslizables */
        .carousel,
        .carousel-inner,
        .carousel-item {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }

        /* Cards y elementos con padding */
        .card,
        .card-body {
            max-width: 100%;
            box-sizing: border-box;
        }

        /* Ajustes adicionales para móviles */
        @media (max-width: 991px) {
            .hero-section {
                min-height: 60vh;
                padding-left: 0;
                padding-right: 0;
            }

            .hero-video-background {
                min-width: 100%;
                width: 100%;
            }

            section {
                padding-left: 0;
                padding-right: 0;
            }

            /* Asegurar que los carruseles no se desborden */
            .carousel-inner {
                overflow: hidden;
            }

            .carousel-item {
                width: 100%;
            }
        }

        /* Overlay sobre el video para mejorar legibilidad */
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.6), rgba(52, 152, 219, 0.6));
            z-index: -1;
        }

        /* Imagen de fondo (fallback si no hay video) */
        .hero-section.no-video {
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.45), rgba(52, 152, 219, 0.45)), 
                        url('<?php echo !empty($bannerImagen) ? UPLOAD_URL . $bannerImagen : "data:image/svg+xml,%3Csvg width='1200' height='600' xmlns='http://www.w3.org/2000/svg'%3E%3Crect width='1200' height='600' fill='%23f0f8ff'/%3E%3C/svg%3E"; ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        /* Responsive para video */
        @media (max-width: 768px) {
            .hero-video-background {
                width: 100%;
                height: 100%;
                object-fit: cover;
                max-width: 100vw;
            }

            .hero-section {
                width: 100%;
                max-width: 100vw;
                overflow-x: hidden;
            }
        }

        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 300;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        .btn-hero {
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0 10px;
            transition: all 0.3s ease;
        }

        .btn-hero:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        
        /* Estilos para la imagen principal del hero */
        .hero-image {
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        .hero-main-image {
            max-width: 400px;
            width: auto;
            height: auto;
            margin: 0 auto;
            display: block;
            filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.3));
            transition: all 0.3s ease;
        }

        .hero-main-image:hover {
            transform: scale(1.05);
            filter: drop-shadow(0 12px 25px rgba(0, 0, 0, 0.4));
        }
    
        /* Responsive adjustments para la imagen del hero */
        @media (max-width: 768px) {
            .hero-main-image {
                max-width: 300px;
            }
        }

        @media (max-width: 576px) {
            .hero-main-image {
                max-width: 280px;
            }
        }

        @media (max-width: 480px) {
            .hero-main-image {
                max-width: 250px;
            }
        }

        /* Sections */
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 300;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .section-title p {
            font-size: 1.1rem;
            color: #6c757d;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Cards */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .news-card .card-img-top {
            height: 200px;
            object-fit: cover;
            border-radius: 15px 15px 0 0;
        }

        .news-card .card-body {
            padding: 1.5rem;
        }
        
        /* Asegurar que las tarjetas de noticias tengan el mismo tamaño */
        .news-card {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .news-card .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .news-card .card-body .mt-3 {
            margin-top: auto;
        }

        .news-card .badge {
            font-size: 0.8rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
        }

        .news-card h5 {
            font-weight: 600;
            margin: 1rem 0;
            line-height: 1.4;
        }

        .news-card p {
            color: #6c757d;
            font-size: 0.95rem;
        }

        /* Controles del carousel de médicos */
    #medicosCarousel .carousel-control-prev,
    #medicosCarousel .carousel-control-next {
        width: 45px;
        height: 45px;
        top: 50%;
        transform: translateY(-50%);
        background-color: rgba(52, 152, 219, 0.9);
        border-radius: 50%;
        opacity: 0.7;
        transition: all 0.3s ease;
        border: 2px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    #medicosCarousel .carousel-control-prev {
        left: -20px;
    }
    
    #medicosCarousel .carousel-control-next {
        right: -20px;
    }
    
    #medicosCarousel .carousel-control-prev:hover,
    #medicosCarousel .carousel-control-next:hover {
        opacity: 1;
        background-color: var(--secondary-color);
        transform: translateY(-50%) scale(1.15);
        box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
    }

    #medicosCarousel .carousel-control-prev-icon,
    #medicosCarousel .carousel-control-next-icon {
        background-size: 60%;
        width: 16px;
        height: 16px;
    }
    
    /* Indicadores del carousel de médicos */
    #medicosCarousel .carousel-indicators {
        position: relative;
        margin: 30px 0 0 0;
        padding: 0;
        justify-content: center;
        gap: 8px;
    }
    
    #medicosCarousel .carousel-indicators button {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background-color: rgba(52, 152, 219, 0.4);
        border: 2px solid rgba(52, 152, 219, 0.6);
        opacity: 0.6;
        transition: all 0.3s ease;
        margin: 0;
    }
    
    #medicosCarousel .carousel-indicators button.active {
        background-color: var(--secondary-color);
        border-color: var(--secondary-color);
        opacity: 1;
        transform: scale(1.2);
        width: 14px;
        height: 14px;
    }
    
    #medicosCarousel .carousel-indicators button:hover {
        opacity: 0.8;
        transform: scale(1.1);
    }

        /* Instituciones - estilo carousel con imágenes que cubren todo el recuadro */
        .institucion-card-large {
            background: white;
            border-radius: 20px;
            padding: 0; /* Removido el padding para que la imagen ocupe todo */
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative; /* Añadido para posicionamiento */
        }
        
        .institucion-card-large:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .institucion-logo-large {
            width: 100%;
            height: 100%;
            object-fit: cover; /* Cambiado de contain a cover para cubrir todo */
            object-position: center; /* Centra la imagen */
            border-radius: 20px; /* Mantiene los bordes redondeados */
            transition: transform 0.3s ease;
        }

        /* Efecto hover en la imagen */
        .institucion-card-large:hover .institucion-logo-large {
            transform: scale(1.05); /* Ligero zoom al hacer hover */
        }

        /* Para instituciones sin logo - mantener el estilo original */
        .institucion-card-large .institucion-logo-fallback {
            background: #f8f9fa;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
        }

        .institucion-card-large .institucion-logo-fallback i {
            font-size: 4rem;
            color: #6c757d;
            opacity: 0.5;
        }

        /* Overlay opcional para mejorar legibilidad si necesitas texto sobre la imagen */
        .institucion-card-large::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.1) 100%);
            border-radius: 20px;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .institucion-card-large:hover::after {
            opacity: 1;
        }

        /* Si necesitas agregar el nombre de la institución sobre la imagen */
        .institucion-name-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, transparent 100%);
            color: white;
            padding: 15px;
            border-radius: 0 0 20px 20px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }

        .institucion-card-large:hover .institucion-name-overlay {
            opacity: 1;
            transform: translateY(0);
        }

        .institucion-name-overlay h6 {
            margin: 0;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Controles del carousel de instituciones más pequeños */
        #institucionesCarousel .carousel-control-prev,
        #institucionesCarousel .carousel-control-next {
            width: 45px;
            height: 45px;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(52, 152, 219, 0.9);
            border-radius: 50%;
            opacity: 0.7;
            transition: all 0.3s ease;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        #institucionesCarousel .carousel-control-prev {
            left: -20px;
        }

        #institucionesCarousel .carousel-control-next {
            right: -20px;
        }

        #institucionesCarousel .carousel-control-prev:hover,
        #institucionesCarousel .carousel-control-next:hover {
            opacity: 1;
            background-color: var(--secondary-color);
            transform: translateY(-50%) scale(1.15);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
        }

        #institucionesCarousel .carousel-control-prev-icon,
        #institucionesCarousel .carousel-control-next-icon {
            background-size: 60%;
            width: 16px;
            height: 16px;
        }
        
        /* Indicadores del carousel de instituciones */
        #institucionesCarousel .carousel-indicators {
            position: relative;
            margin: 30px 0 0 0;
            padding: 0;
            justify-content: center;
            gap: 8px;
        }
        
        #institucionesCarousel .carousel-indicators button {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: rgba(52, 152, 219, 0.4);
            border: 2px solid rgba(52, 152, 219, 0.6);
            opacity: 0.6;
            transition: all 0.3s ease;
            margin: 0;
        }
        
        #institucionesCarousel .carousel-indicators button.active {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            opacity: 1;
            transform: scale(1.2);
            width: 14px;
            height: 14px;
        }
        
        #institucionesCarousel .carousel-indicators button:hover {
            opacity: 0.8;
            transform: scale(1.1);
        }

        /* Controles del carousel de especialidades */
        #especialidadesCarousel .carousel-control-prev,
        #especialidadesCarousel .carousel-control-next {
            width: 45px;
            height: 45px;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(52, 152, 219, 0.9);
            border-radius: 50%;
            opacity: 0.7;
            transition: all 0.3s ease;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        #especialidadesCarousel .carousel-control-prev {
            left: -20px;
        }

        #especialidadesCarousel .carousel-control-next {
            right: -20px;
        }

        #especialidadesCarousel .carousel-control-prev:hover,
        #especialidadesCarousel .carousel-control-next:hover {
            opacity: 1;
            background-color: var(--secondary-color);
            transform: translateY(-50%) scale(1.15);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
        }

        #especialidadesCarousel .carousel-control-prev-icon,
        #especialidadesCarousel .carousel-control-next-icon {
            background-size: 60%;
            width: 16px;
            height: 16px;
        }
        
        /* Indicadores del carousel de especialidades */
        #especialidadesCarousel .carousel-indicators {
            position: relative;
            margin: 30px 0 0 0;
            padding: 0;
            justify-content: center;
            gap: 8px;
        }
        
        #especialidadesCarousel .carousel-indicators button {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: rgba(52, 152, 219, 0.4);
            border: 2px solid rgba(52, 152, 219, 0.6);
            opacity: 0.6;
            transition: all 0.3s ease;
            margin: 0;
        }
        
        #especialidadesCarousel .carousel-indicators button.active {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            opacity: 1;
            transform: scale(1.2);
            width: 14px;
            height: 14px;
        }
        
        #especialidadesCarousel .carousel-indicators button:hover {
            opacity: 0.8;
            transform: scale(1.1);
        }
        
        /* Estilos para carruseles de revista y noticias en móviles */
        @media (max-width: 991px) {
            #revistaCarousel .carousel-control-prev,
            #revistaCarousel .carousel-control-next,
            #noticiasCarousel .carousel-control-prev,
            #noticiasCarousel .carousel-control-next {
                width: 40px;
                height: 40px;
                opacity: 0.9;
                background-color: rgba(52, 152, 219, 0.8);
                border-radius: 50%;
                top: 50% !important;
                transform: translateY(-50%) !important;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            #revistaCarousel .carousel-control-prev {
                left: 10px;
            }
            
            #revistaCarousel .carousel-control-next {
                right: 10px;
            }
            
            #noticiasCarousel .carousel-control-prev {
                left: 10px;
            }
            
            #noticiasCarousel .carousel-control-next {
                right: 10px;
            }
            
            #revistaCarousel .carousel-control-prev-icon,
            #revistaCarousel .carousel-control-next-icon,
            #noticiasCarousel .carousel-control-prev-icon,
            #noticiasCarousel .carousel-control-next-icon {
                width: 16px;
                height: 16px;
                margin: 0;
                position: relative;
                top: 0;
                left: 0;
                transform: none;
            }
            
            /* Asegurar que las tarjetas tengan el mismo tamaño */
            #revistaCarousel .revista-item,
            #noticiasCarousel .news-card {
                height: 100%;
                min-height: 450px;
                display: flex;
                flex-direction: column;
            }
            
            #revistaCarousel .revista-cover {
                height: 250px;
                object-fit: cover;
                flex-shrink: 0;
            }
            
            #revistaCarousel .revista-info {
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }
            
            #noticiasCarousel .card-img-top {
                height: 200px;
                object-fit: cover;
                flex-shrink: 0;
            }
            
            #noticiasCarousel .card-body {
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }
        }
            
            #revistaCarousel .carousel-indicators,
            #noticiasCarousel .carousel-indicators {
                margin: 20px 0 0 0;
                gap: 8px;
            }
            
            #revistaCarousel .carousel-indicators button,
            #noticiasCarousel .carousel-indicators button {
                width: 10px;
                height: 10px;
                border-radius: 50%;
                background-color: rgba(52, 152, 219, 0.5);
                border: 2px solid rgba(52, 152, 219, 0.7);
            }
            
            #revistaCarousel .carousel-indicators button.active,
            #noticiasCarousel .carousel-indicators button.active {
                background-color: var(--secondary-color);
                border-color: var(--secondary-color);
                width: 12px;
                height: 12px;
            }
        }
        
        /* Responsive para controles de carousel */
        @media (max-width: 768px) {
            #medicosCarousel .carousel-control-prev,
            #medicosCarousel .carousel-control-next,
            #institucionesCarousel .carousel-control-prev,
            #institucionesCarousel .carousel-control-next,
            #especialidadesCarousel .carousel-control-prev,
            #especialidadesCarousel .carousel-control-next {
                width: 40px;
                height: 40px;
                opacity: 0.8;
            }
            
            #medicosCarousel .carousel-control-prev,
            #institucionesCarousel .carousel-control-prev,
            #especialidadesCarousel .carousel-control-prev {
                left: -15px;
            }
            
            #medicosCarousel .carousel-control-next,
            #institucionesCarousel .carousel-control-next,
            #especialidadesCarousel .carousel-control-next {
                right: -15px;
            }
            
            #medicosCarousel .carousel-control-prev-icon,
            #medicosCarousel .carousel-control-next-icon,
            #institucionesCarousel .carousel-control-prev-icon,
            #institucionesCarousel .carousel-control-next-icon,
            #especialidadesCarousel .carousel-control-prev-icon,
            #especialidadesCarousel .carousel-control-next-icon {
                width: 14px;
                height: 14px;
            }
            
            #medicosCarousel .carousel-indicators,
            #institucionesCarousel .carousel-indicators,
            #especialidadesCarousel .carousel-indicators {
                margin: 25px 0 0 0;
                gap: 6px;
            }
            
            #medicosCarousel .carousel-indicators button,
            #institucionesCarousel .carousel-indicators button,
            #especialidadesCarousel .carousel-indicators button {
                width: 10px;
                height: 10px;
            }
            
            #medicosCarousel .carousel-indicators button.active,
            #institucionesCarousel .carousel-indicators button.active,
            #especialidadesCarousel .carousel-indicators button.active {
                width: 12px;
                height: 12px;
            }
        }

        /* Especialidades - más compacto */
        .especialidad-item {
            background: white;
            border-radius: 10px;
            padding: 1.5rem 1rem;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease; /* Optimizado: solo transiciones necesarias */
            border: 2px solid transparent;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            min-height: 260px;
            max-height: 260px;
            will-change: transform;
            transform: translateZ(0); /* Aceleración por hardware */
        }
        
        .col-lg-3.col-md-4.col-sm-6 {
            display: flex;
            margin-bottom: 1rem;
        }
        
        .col-lg-3.col-md-4.col-sm-6 > a {
            height: 100%;
            width: 100%;
            display: flex;
            color: inherit;
        }
        
        .col-lg-3.col-md-4.col-sm-6 > a:hover {
            color: inherit;
            text-decoration: none;
        }
        
        #especialidadesCarousel .row {
            align-items: stretch;
        }
        
        /* Optimización de carousels */
        .carousel-inner {
            will-change: transform;
        }
        
        .carousel-item {
            will-change: opacity;
        }
        
        /* Optimizar transiciones en elementos animados */
        .especialidad-item,
        .doctor-card-directorio,
        .carousel-item,
        .navbar {
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
        }

        /* Médicos - estilo con imagen que ocupa el área superior y texto en área blanca */
        .doctor-card-directorio {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease; /* Optimizado: solo transiciones necesarias */
            overflow: hidden;
            border: 1px solid #e2e8f0;
            height: 100%;
            display: flex;
            flex-direction: column;
            will-change: transform;
            transform: translateZ(0); /* Aceleración por hardware */
        }

        .doctor-card-directorio:hover {
            transform: translate3d(0, -8px, 0); /* Usar translate3d para mejor rendimiento */
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: var(--secondary-color);
        }

        .doctor-header-directorio {
            position: relative;
            height: 280px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .doctor-avatar-directorio {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        .verified-badge-directorio {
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

        .doctor-info-directorio {
            background: white;
            padding: 1.5rem;
            text-align: center;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            justify-content: space-between;
        }

        .doctor-name-directorio {
            color: var(--primary-color);
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            line-height: 1.3;
            min-height: 2.6em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .doctor-specialty-directorio {
            color: var(--secondary-color);
            font-size: 0.9rem;
            margin-bottom: 1rem;
            font-weight: 500;
            line-height: 1.4;
            min-height: 2.8em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .view-profile-btn-directorio {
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
            flex-shrink: 0;
            margin-top: auto;
        }

        .view-profile-btn-directorio:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(52, 152, 219, 0.3);
            color: white;
        }
        
        /* Responsive para tarjetas de médicos */
        @media (max-width: 992px) {
            .doctor-header-directorio {
                height: 250px;
            }
            
            .doctor-name-directorio {
                font-size: 1rem;
                min-height: 2.4em;
            }
            
            .doctor-specialty-directorio {
                font-size: 0.85rem;
                min-height: 2.6em;
            }
            
            .doctor-info-directorio {
                padding: 1.25rem;
            }
        }
        
        @media (max-width: 768px) {
            .doctor-header-directorio {
                height: 220px;
            }
            
            .doctor-name-directorio {
                font-size: 0.95rem;
                min-height: 2.2em;
            }
            
            .doctor-specialty-directorio {
                font-size: 0.8rem;
                min-height: 2.4em;
            }
            
            .doctor-info-directorio {
                padding: 1rem;
            }
            
            .view-profile-btn-directorio {
                padding: 10px 20px;
                font-size: 0.85rem;
            }
        }

        .especialidad-item {
            will-change: transform;
            transform: translateZ(0); /* Aceleración por hardware */
        }

        .especialidad-item:hover {
            border-color: var(--secondary-color);
            transform: translate3d(0, -3px, 0); /* Usar translate3d para mejor rendimiento */
        }

        .especialidad-item i {
            font-size: 2.5rem;
            color: var(--secondary-color);
            margin-bottom: 0.75rem;
            flex-shrink: 0;
        }
        
        .especialidad-item h6 {
            color: var(--primary-color);
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            line-height: 1.3;
            flex-shrink: 0;
            min-height: 2.6em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .especialidad-item small {
            color: #6c757d;
            font-size: 0.85rem;
            line-height: 1.5;
            flex-grow: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            margin-top: auto;
        }
        
        /* Mejoras para carousel touch en móviles */
        .carousel-touch {
            touch-action: pan-y;
            -webkit-overflow-scrolling: touch;
        }

        .carousel-touch .carousel-inner {
            overflow: visible;
        }
        
        /* Responsive para especialidades */
        @media (max-width: 768px) {
            .especialidades-row {
                margin: 0 -8px;
            }

            .especialidades-row > div {
                padding: 0 8px;
                margin-bottom: 12px;
            }

            .especialidad-item {
                min-height: 140px;
                max-height: 140px;
                padding: 0.9rem 0.75rem;
                border-radius: 8px;
            }
            
            .especialidad-item i {
                font-size: 1.5rem;
                margin-bottom: 0.4rem;
            }
            
            .especialidad-item h6 {
                font-size: 0.8rem;
                margin-bottom: 0.35rem;
                min-height: 2em;
                line-height: 1.2;
            }
            
            .especialidad-item small {
                font-size: 0.65rem;
                line-height: 1.25;
                -webkit-line-clamp: 2;
            }

            /* Mejorar controles del carousel en móviles */
            #especialidadesCarousel .carousel-control-prev,
            #especialidadesCarousel .carousel-control-next {
                width: 35px;
                height: 35px;
                opacity: 0.9;
                background-color: rgba(52, 152, 219, 0.95);
                border: 2px solid white;
            }

            #especialidadesCarousel .carousel-control-prev {
                left: 5px;
            }

            #especialidadesCarousel .carousel-control-next {
                right: 5px;
            }

            #especialidadesCarousel .carousel-control-prev-icon,
            #especialidadesCarousel .carousel-control-next-icon {
                width: 12px;
                height: 12px;
            }

            #especialidadesCarousel .carousel-indicators {
                margin: 20px 0 0 0;
                gap: 6px;
            }

            #especialidadesCarousel .carousel-indicators button {
                width: 8px;
                height: 8px;
            }

            #especialidadesCarousel .carousel-indicators button.active {
                width: 10px;
                height: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .especialidades-row {
                margin: 0 -6px;
            }

            .especialidades-row > div {
                padding: 0 6px;
                margin-bottom: 10px;
            }

            .especialidad-item {
                min-height: 130px;
                max-height: 130px;
                padding: 0.8rem 0.6rem;
                border-radius: 8px;
            }
            
            .especialidad-item i {
                font-size: 1.4rem;
                margin-bottom: 0.35rem;
            }
            
            .especialidad-item h6 {
                font-size: 0.75rem;
                margin-bottom: 0.3rem;
                min-height: 1.8em;
                line-height: 1.15;
            }
            
            .especialidad-item small {
                font-size: 0.6rem;
                line-height: 1.2;
                -webkit-line-clamp: 2;
            }

            /* Controles aún más pequeños en móviles muy pequeños */
            #especialidadesCarousel .carousel-control-prev,
            #especialidadesCarousel .carousel-control-next {
                width: 30px;
                height: 30px;
            }

            #especialidadesCarousel .carousel-control-prev {
                left: 3px;
            }

            #especialidadesCarousel .carousel-control-next {
                right: 3px;
            }

            #especialidadesCarousel .carousel-control-prev-icon,
            #especialidadesCarousel .carousel-control-next-icon {
                width: 10px;
                height: 10px;
            }
        }

        @media (max-width: 480px) {
            .especialidades-row {
                margin: 0 -5px;
            }

            .especialidades-row > div {
                padding: 0 5px;
                margin-bottom: 8px;
            }

            .especialidad-item {
                min-height: 120px;
                max-height: 120px;
                padding: 0.7rem 0.5rem;
                border-radius: 6px;
            }

            .especialidad-item i {
                font-size: 1.3rem;
                margin-bottom: 0.3rem;
            }

            .especialidad-item h6 {
                font-size: 0.7rem;
                margin-bottom: 0.25rem;
                min-height: 1.6em;
            }

            .especialidad-item small {
                font-size: 0.55rem;
                line-height: 1.15;
                -webkit-line-clamp: 2;
            }
        }

        /* YouTube Video Section */
        .video-section {
            background: var(--light-bg);
            padding: 4rem 0;
        }

        .video-container {
            position: relative;
            width: 100%;
            height: 0;
            padding-bottom: 56.25%; /* 16:9 aspect ratio */
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .video-banner {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .video-banner h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .video-banner p {
            color: #6c757d;
            margin-bottom: 1.5rem;
        }

        /* Cupones Section*/
        .cupones-section {
            background: linear-gradient(135deg, #005377, #04acb2);
            color: white;
            padding: 2rem 0;
        }

        .cupon-banner {
            background: rgba(255,255,255,0.15);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            border: 2px solid rgba(255,255,255,0.3);
            backdrop-filter: blur(10px);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .cupon-banner h3 {
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
            color: #ffffff;
        }

        .cupon-banner p {
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: rgba(255,255,255,0.95);
        }

        .cupon-banner .btn {
            background: white;
            color: #1a8a8a;
            border: none;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
        }

        .cupon-banner .btn:hover {
            background: rgba(255,255,255,0.9);
            color: #156b6b;
            transform: translateY(-2px);
        }

        .cupon-banner i {
            font-size: 2rem;
            color: #ffffff;
        }

        /* Revista Section */
        .revista-section {
            padding: 4rem 0;
        }

        .revista-item {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .revista-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .revista-cover {
            width: 100%;
            height: 300px;
            object-fit: cover;
            flex-shrink: 0;
        }

        .revista-info {
            padding: 1.5rem;
            text-align: center;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .revista-info h6 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        /* Statistics */
        .stats-section {
            background: var(--primary-color);
            color: white;
            padding: 4rem 0;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--secondary-color);
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Ajustes para móviles - matriz 2x2 */
        @media (max-width: 991px) {
            .stats-section .row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }
            
            .stats-section .col-6 {
                width: 100%;
                margin-bottom: 1rem;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            .stat-label {
                font-size: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .stat-number {
                font-size: 2rem;
            }
            
            .stat-label {
                font-size: 0.9rem;
            }
        }

        /* Footer */
        .footer {
            background: var(--primary-color);
            color: white;
            padding: 3rem 0 1rem;
        }

        .footer h5 {
            color: var(--secondary-color);
            margin-bottom: 1rem;
        }

        .footer a {
            color: #ecf0f1;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer a:hover {
            color: var(--secondary-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }

            .hero-content p {
                font-size: 1.1rem;
            }

            .btn-hero {
                display: block;
                margin: 10px auto;
                width: fit-content;
            }

            .video-container {
                margin-bottom: 2rem;
            }
        }

        /* Loading Animation */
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
        
        /* Botón Back to Top (solo móviles) */
        #backToTop {
            display: none !important;
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--secondary-color);
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        
        #backToTop:hover {
            background: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.4);
        }
        
        #backToTop:active {
            transform: translateY(-1px);
        }
        
        @media (max-width: 991px) {
            #backToTop {
                display: block !important;
            }
        }
        
        @media (min-width: 992px) {
            #backToTop {
                display: none !important;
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

    <!-- Hero Section -->
    <section class="hero-section <?php echo empty($bannerVideo) ? 'no-video' : ''; ?>">
        <?php if (!empty($bannerVideo)): ?>
        <!-- Video de fondo -->
        <video autoplay muted loop playsinline class="hero-video-background" id="heroVideo">
            <source src="<?php echo UPLOAD_URL . htmlspecialchars($bannerVideo); ?>" type="video/mp4">
            <!-- Fallback a imagen si el video no carga -->
            <?php if (!empty($bannerImagen)): ?>
            <img src="<?php echo UPLOAD_URL . htmlspecialchars($bannerImagen); ?>" alt="Background">
            <?php endif; ?>
        </video>
        <?php endif; ?>
    
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="hero-content" data-aos="fade-up">
                        <!-- IMAGEN DEL LOGO -->
                        <div class="hero-image mb-4" data-aos="zoom-in" data-aos-delay="200">
                            <img src="img/logo_dr_frontera.png" alt="Doctor Frontera Logo" class="hero-main-image">
                        </div>
                    
                        <?php if (isLoggedIn()): ?>
                            <?php $currentUser = getCurrentUser(); ?>
                            <h1>¡Bienvenido, <?php echo htmlspecialchars($currentUser['nombre']); ?>!</h1>
                            <?php if (isAdmin()): ?>
                                <p>Acceso de Administrador - En la Fase 2 podrás gestionar todo el contenido desde el panel de administración</p>
                            <?php elseif (isMedico()): ?>
                                <p>Perfil Médico - En la Fase 4 tendrás acceso completo a Social Medic</p>
                            <?php else: ?>
                                <p><?php echo htmlspecialchars($bannerSubtitulo); ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <h1><?php echo htmlspecialchars($bannerTitulo); ?></h1>
                            <p><?php echo htmlspecialchars($bannerSubtitulo); ?></p>
                        <?php endif; ?>
                    
                        <div class="hero-buttons">
                                <a href="revista/" class="btn btn-light btn-hero">
                                <i class="fas fa-newspaper me-2"></i>Revista Médica
                            </a>
                            <?php if (!isLoggedIn()): ?>
                            <a href="auth/register.php" class="btn btn-outline-light btn-hero">
                                <i class="fas fa-user-plus me-2"></i>Regístrate
                            </a>
                            <?php elseif (isAdmin()): ?>
                            <a href="admin/" class="btn btn-outline-light btn-hero">
                                <i class="fas fa-rocket me-2"></i>Panel Admin
                            </a>
                            <?php else: ?>
                            <a href="#" class="btn btn-outline-light btn-hero">
                                <i class="fas fa-users me-2"></i>Comunidad Médica
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Médicos Destacados -->
    <?php if (!empty($medicos)): ?>
    <section class="py-5">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Médicos Destacados</h2>
                <p>Conoce a nuestros especialistas verificados y encuentra el profesional ideal para ti</p>
            </div>

            <!-- Carousel de médicos -->
            <div id="medicosCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php
                    $chunkedMedicos = array_chunk($medicos, 4); // 4 médicos por slide
                    foreach ($chunkedMedicos as $slideIndex => $medicosGroup):
                    ?>
                    <div class="carousel-item <?php echo $slideIndex === 0 ? 'active' : ''; ?>">
                        <div class="row g-4 justify-content-center">
                            <?php foreach ($medicosGroup as $index => $medico): ?>
                            <div class="col-lg-3 col-md-6 d-flex">
                                <div class="doctor-card-directorio w-100" data-aos="zoom-in" data-aos-delay="<?php echo $index * 100; ?>">
                                    <div class="doctor-header-directorio">
                                        <div class="verified-badge-directorio">
                                            <i class="fas fa-check-circle me-1"></i>Verificado
                                        </div>

                                        <?php if (!empty($medico['foto_perfil'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_perfil']); ?>"
                                                 class="doctor-avatar-directorio" alt="<?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>">
                                        <?php else: ?>
                                            <div class="doctor-avatar-directorio bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user-md fa-4x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="doctor-info-directorio">
                                        <h5 class="doctor-name-directorio">
                                            <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>
                                        </h5>
                                       <p class="doctor-specialty-directorio">
                                            <?php if (!empty($medico['especialidad_logo'])): ?>
                                                <i class="fas fa-<?php echo htmlspecialchars($medico['especialidad_logo']); ?> me-2"></i>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($medico['especialidad_nombre'] ?? 'Medicina General'); ?>
                                        </p>

                                        <a href="medicos/perfil.php?slug=<?php echo htmlspecialchars($medico['slug'] ?? ''); ?>" class="view-profile-btn-directorio">
                                            Ver Perfil
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Controles del carousel -->
                <?php if (count($chunkedMedicos) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#medicosCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#medicosCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Siguiente</span>
                </button>

                <!-- Indicadores -->
                <div class="carousel-indicators">
                    <?php for ($i = 0; $i < count($chunkedMedicos); $i++): ?>
                    <button type="button" data-bs-target="#medicosCarousel" data-bs-slide-to="<?php echo $i; ?>"
                            <?php echo $i === 0 ? 'class="active"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="text-center mt-4">
                <a href="medicos/" class="btn btn-primary btn-lg">
                    <i class="fas fa-users me-2"></i>Ver Todos los Médicos
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Especialidades Section -->
    <?php if (!empty($especialidades)): ?>
    <section class="py-4 bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Especialidades Médicas</h2>
                <p>Encuentra especialistas en diferentes áreas de la medicina</p>
            </div>

            <!-- Carousel de especialidades -->
            <div id="especialidadesCarousel" class="carousel slide carousel-touch" data-bs-ride="carousel" data-bs-interval="8000" data-bs-touch="true">
                <div class="carousel-inner">
                    <?php
                    // En móviles mostrar 2 por slide, en tablets 4, en desktop 8
                    // Usaremos JavaScript para detectar el tamaño de pantalla y ajustar dinámicamente
                    // Por ahora, usamos 8 para desktop, pero en móviles se mostrará 1 por fila (col-12)
                    $itemsPerSlide = 8; // Desktop default
                    $chunkedEspecialidades = array_chunk($especialidades, $itemsPerSlide);
                    foreach ($chunkedEspecialidades as $slideIndex => $especialidadesGroup):
                    ?>
                    <div class="carousel-item <?php echo $slideIndex === 0 ? 'active' : ''; ?>">
                        <div class="row g-2 g-md-3 justify-content-center especialidades-row">
                            <?php
                            $iconos = [
                                'Cardiología' => 'fa-heartbeat',
                                'Neurología' => 'fa-brain',
                                'Pediatría' => 'fa-baby',
                                'Ginecología' => 'fa-venus',
                                'Dermatología' => 'fa-hand-paper',
                                'Traumatología' => 'fa-bone',
                                'Psiquiatría' => 'fa-brain',
                                'Oftalmología' => 'fa-eye',
                                'Medicina General' => 'fa-stethoscope',
                                'Cirugía General' => 'fa-cut',
                                'Anestesiología' => 'fa-syringe',
                                'Radiología' => 'fa-radiation',
                                'Urología' => 'fa-tint',
                                'Endocrinología' => 'fa-dna',
                                'Neumología' => 'fa-lungs',
                                'Gastroenterología' => 'fa-capsules',
                                'Oncología' => 'fa-ribbon',
                                'Hematología' => 'fa-tint',
                                'Nefrología' => 'fa-filter',
                                'Reumatología' => 'fa-hand-rock',
                                'Infectología' => 'fa-bug',
                                'Geriatría' => 'fa-wheelchair',
                                'Medicina Interna' => 'fa-user-md',
                                'Patología' => 'fa-microscope',
                                'Medicina Física y Rehabilitación' => 'fa-dumbbell',
                                'Otorrinolaringología' => 'fa-assistive-listening-systems',
                                'Cirugía Plástica' => 'fa-magic',
                                'Medicina de Emergencia' => 'fa-ambulance',
                                'Medicina Familiar' => 'fa-home',
                                'Psicología' => 'fa-head-side-virus',
                                'Nutrición' => 'fa-apple-alt',
                                'Medicina del Trabajo' => 'fa-hard-hat',
                                'Medicina Deportiva' => 'fa-running',
                                'Genética Médica' => 'fa-dna',
                                'Medicina Nuclear' => 'fa-atom',
                                'Cirugía Cardiovascular' => 'fa-heart',
                                'Neurocirugía' => 'fa-brain',
                                'Cirugía Pediátrica' => 'fa-baby-carriage',
                                'Medicina Intensiva' => 'fa-heartbeat',
                                'Alergología' => 'fa-leaf',
                                'Ortopedia' => 'fa-bone',
                                'Medicina Preventiva' => 'fa-shield-alt',
                                'Toxicología' => 'fa-flask',
                                'Cirugía Maxilofacial' => 'fa-head-side-mask',
                                'Cirugía Bariátrica' => 'fa-weight-scale',
                                'Coloproctología' => 'fa-pills',
                                'Cosmetología' => 'fa-spa',
                                'Fisioterapia' => 'fa-hands-helping',
                                'Injerto Capilar' => 'fa-seedling',
                                'Medicina de Urgencias' => 'fa-plus-square',
                                'Medicina Estética' => 'fa-gem',
                                'Odontología' => 'fa-tooth',
                                'Odontopediatría' => 'fa-child',
                                'Periodoncia' => 'fa-teeth'
                            ];

                            foreach ($especialidadesGroup as $index => $especialidad):
                                $icono = $iconos[$especialidad['nombre']] ?? 'fa-stethoscope';
                            ?>
                            <div class="col-lg-3 col-md-4 col-sm-6 col-12 d-flex">
                                <a href="medicos/?especialidad=<?php echo $especialidad['id']; ?>" class="text-decoration-none w-100">
                                    <div class="especialidad-item" data-aos="zoom-in" data-aos-delay="<?php echo $index * 100; ?>">
                                        <i class="fas <?php echo $icono; ?>"></i>
                                        <h6><?php echo htmlspecialchars($especialidad['nombre']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($especialidad['descripcion']); ?></small>
                                    </div>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Controles del carousel -->
                <?php if (count($chunkedEspecialidades) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#especialidadesCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#especialidadesCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Siguiente</span>
                </button>

                <!-- Indicadores -->
                <div class="carousel-indicators">
                    <?php for ($i = 0; $i < count($chunkedEspecialidades); $i++): ?>
                    <button type="button" data-bs-target="#especialidadesCarousel" data-bs-slide-to="<?php echo $i; ?>"
                            <?php echo $i === 0 ? 'class="active"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Video Promocional de YouTube y Banner -->
    <section class="video-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Doctor TV</h2>
                <p>Mantente informado con nuestro contenido audiovisual</p>
            </div>
            
            <div class="row g-4 align-items-center">
                <!-- Video de YouTube -->
                <div class="col-lg-8">
                    <div class="video-container" data-aos="fade-right">
                        <!-- Imagen personalizada clickeable -->
                        <div class="youtube-custom-thumbnail" data-bs-toggle="modal" data-bs-target="#youtubeModal">
                            <img src="img/yt.png" 
                                 alt="Doctor TV - Ver video" 
                                 loading="lazy"
                                 class="youtube-custom-img">
                        </div>
                    </div>
                </div>
                
                <!-- Modal de YouTube -->
                <div class="modal fade" id="youtubeModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-xl">
                        <div class="modal-content bg-transparent border-0">
                            <div class="modal-header border-0">
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-0">
                                <div class="ratio ratio-16x9">
                                    <iframe id="youtubeIframe" 
                                            src="" 
                                            frameborder="0" 
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                            allowfullscreen>
                                    </iframe>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Banner lateral con video -->
                <div class="col-lg-4">
                    <div class="video-banner" data-aos="fade-left" style="padding: 0; overflow: hidden;">
                        <!-- Video local -->
                        <video 
                            autoplay 
                            muted 
                            loop 
                            playsinline
                            style="width: 100%; height: 100%; object-fit: cover; border-radius: 15px;">
                            <source src="videos/banner-video.mp4" type="video/mp4">
                            <source src="videos/banner-video.webm" type="video/webm">
                            <!-- Fallback para navegadores que no soportan video -->
                            Tu navegador no soporta video HTML5.
                            <img src="ruta/a/banner-doctor-tv.jpg" alt="Banner Doctor TV" 
                                 style="width: 100%; height: 100%; object-fit: cover;">
                        </video>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección Cuponera -->
    <section class="cupones-section">
        <div class="container">
            <div class="row g-3 align-items-center">
                <div class="col-lg-6">
                    <div class="cupon-banner" data-aos="zoom-in">
                        <i class="fas fa-ticket fa-2x mb-2"></i>
                        <h3>Cupones de Salud</h3>
                        <p>Plataforma donde clínicas, médicos y negocios del sector salud ofrecen promociones exclusivas y descuentos especiales para el bienestar de la comunidad.</p>
                        <a href="cuponera.php/" class="btn btn-light">
                            <i class="fas fa-tags me-2"></i>Ver Cupones
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="cupon-banner" data-aos="zoom-in" data-aos-delay="200">
                        <i class="fas fa-bullhorn fa-2x mb-2"></i>
                        <h3>Tu Publicidad con Nosotros</h3>
                        <p>Promociona tu marca en revista, Televisa, pantallas y medios digitales con estrategias integrales que impulsan tu visibilidad y posicionamiento en el sector salud.</p>
                        <a href="cupones_salud/" class="btn btn-light">
                            <i class="fas fa-star me-2"></i>Explorar Ofertas
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Banners después de cupones -->
    <section class="py-4">
        <div class="container">
            <div class="row g-1">
                <div class="col-lg-5">
                    <div class="banner-placeholder" data-aos="fade-right">
                        <!-- Banner 1 - más ancho para el doctor -->
                        <img src="img/Banner1.jpg" alt="Banner 1" class="img-fluid" style="width: 100%; height: 200px; object-fit: cover; border-radius: 8px 0 0 8px;">
                    </div>
                </div>
                
                <div class="col-lg-7">
                    <div class="banner-placeholder" data-aos="fade-left">
                        <!-- Banner 2 - más compacto para el edificio -->
                        <img src="img/Banner2.jpg" alt="Banner 2" class="img-fluid" style="width: 100%; height: 200px; object-fit: cover; border-radius: 0 8px 8px 0;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Revista Mensual -->
    <section class="revista-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Revista Médica Mensual</h2>
                <p>Descarga y lee los últimos ejemplares de nuestra revista especializada</p>
            </div>
            
            <!-- Desktop: Grid normal, Mobile: Carrusel -->
            <div class="d-none d-lg-block">
            <div class="row g-4 justify-content-center">
                <!-- Ejemplar más reciente -->
                <div class="col-lg-4 col-md-6">
                    <div class="revista-item" data-aos="flip-left">
                        <img src="img/revistas/abril-mayo.jpg" alt="Revista Abril-Mayo 2025" class="revista-cover">
                        <div class="revista-info">
                            <h6>Revista Abril-Mayo 2025</h6>
                            <p class="text-muted">Avances en cardiología intervencionista</p>
                            <a href="revista/enero-2025.pdf" target="_blank" class="btn btn-outline-primary">
                                <i class="fas fa-download me-2"></i>Descargar PDF
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Segundo ejemplar -->
                <div class="col-lg-4 col-md-6">
                    <div class="revista-item" data-aos="flip-left" data-aos-delay="200">
                        <img src="img/revistas/junio-julio.jpg" alt="Revista Junio-Julio 2025" class="revista-cover">
                        <div class="revista-info">
                            <h6>Revista Junio-Julio 2025</h6>
                            <p class="text-muted">Medicina preventiva en 2025</p>
                            <a href="ejemplares/Junio-Julio.pdf" target="_blank" class="btn btn-outline-primary">
                                <i class="fas fa-download me-2"></i>Descargar PDF
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Tercer ejemplar -->
                <div class="col-lg-4 col-md-6">
                    <div class="revista-item" data-aos="flip-left" data-aos-delay="400">
                        <img src="img/revistas/agosto-septiembre.jpg" alt="Revista Agosto-Septiembre 2025" class="revista-cover">
                        <div class="revista-info">
                            <h6>Revista Agosto-Septiembre 2025</h6>
                            <p class="text-muted">Neurología moderna</p>
                            <a href="revista/noviembre-2024.pdf" target="_blank" class="btn btn-outline-primary">
                                <i class="fas fa-download me-2"></i>Descargar PDF
                            </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Mobile: Carrusel uno por uno -->
            <div class="d-lg-none">
                <div id="revistaCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <div class="carousel-item active">
                            <div class="row justify-content-center">
                                <div class="col-12">
                                    <div class="revista-item">
                                        <img src="img/revistas/abril-mayo.jpg" alt="Revista Abril-Mayo 2025" class="revista-cover">
                                        <div class="revista-info">
                                            <h6>Revista Abril-Mayo 2025</h6>
                                            <p class="text-muted">Avances en cardiología intervencionista</p>
                                            <a href="revista/enero-2025.pdf" target="_blank" class="btn btn-outline-primary">
                                                <i class="fas fa-download me-2"></i>Descargar PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="carousel-item">
                            <div class="row justify-content-center">
                                <div class="col-12">
                                    <div class="revista-item">
                                        <img src="img/revistas/junio-julio.jpg" alt="Revista Junio-Julio 2025" class="revista-cover">
                                        <div class="revista-info">
                                            <h6>Revista Junio-Julio 2025</h6>
                                            <p class="text-muted">Medicina preventiva en 2025</p>
                                            <a href="ejemplares/Junio-Julio.pdf" target="_blank" class="btn btn-outline-primary">
                                                <i class="fas fa-download me-2"></i>Descargar PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="carousel-item">
                            <div class="row justify-content-center">
                                <div class="col-12">
                                    <div class="revista-item">
                                        <img src="img/revistas/agosto-septiembre.jpg" alt="Revista Agosto-Septiembre 2025" class="revista-cover">
                                        <div class="revista-info">
                                            <h6>Revista Agosto-Septiembre 2025</h6>
                                            <p class="text-muted">Neurología moderna</p>
                                            <a href="revista/noviembre-2024.pdf" target="_blank" class="btn btn-outline-primary">
                                                <i class="fas fa-download me-2"></i>Descargar PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Controles del carousel -->
                    <button class="carousel-control-prev" type="button" data-bs-target="#revistaCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Anterior</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#revistaCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Siguiente</span>
                    </button>
                    
                    <!-- Indicadores -->
                    <div class="carousel-indicators">
                        <button type="button" data-bs-target="#revistaCarousel" data-bs-slide-to="0" class="active" aria-label="Slide 1"></button>
                        <button type="button" data-bs-target="#revistaCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                        <button type="button" data-bs-target="#revistaCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="revista/" class="btn btn-primary btn-lg">
                    <i class="fas fa-book me-2"></i>Ver Todas las Ediciones
                </a>
            </div>
        </div>
    </section>

    <!-- Últimas Noticias Médicas -->
    <?php if (!empty($noticias)): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Últimas Noticias Médicas</h2>
                <p>Mantente actualizado con las últimas investigaciones y avances en medicina</p>
            </div>
            
            <!-- Desktop: Grid normal -->
            <div class="d-none d-lg-block">
            <div class="row g-4">
                <?php foreach ($noticias as $index => $noticia): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card news-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                        <?php if (!empty($noticia['imagen_destacada'])): ?>
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($noticia['titulo']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="fas fa-newspaper fa-3x text-muted"></i>
                        </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <?php if (!empty($noticia['categoria'])): ?>
                            <span class="badge" style="background-color: <?php echo htmlspecialchars($noticia['categoria_color']); ?>">
                                <?php echo htmlspecialchars($noticia['categoria']); ?>
                            </span>
                            <?php endif; ?>
                            
                            <h5 class="card-title">
                                <a href="revista/noticia.php?slug=<?php echo htmlspecialchars($noticia['slug']); ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($noticia['titulo']); ?>
                                </a>
                            </h5>
                            
                            <?php if (!empty($noticia['resumen'])): ?>
                            <p class="card-text"><?php echo htmlspecialchars(substr($noticia['resumen'], 0, 120)) . '...'; ?></p>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo formatDate($noticia['fecha_publicacion'], 'd/m/Y'); ?>
                                </small>
                            </div>
                            
                            <div class="mt-3">
                                <a href="revista/noticia.php?slug=<?php echo htmlspecialchars($noticia['slug']); ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    Leer más <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Mobile: Carrusel uno por uno -->
            <div class="d-lg-none">
                <div id="noticiasCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php foreach ($noticias as $index => $noticia): ?>
                        <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                            <div class="row justify-content-center">
                                <div class="col-12">
                                    <div class="card news-card">
                                        <?php if (!empty($noticia['imagen_destacada'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                                             class="card-img-top" alt="<?php echo htmlspecialchars($noticia['titulo']); ?>">
                                        <?php else: ?>
                                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                            <i class="fas fa-newspaper fa-3x text-muted"></i>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="card-body">
                                            <?php if (!empty($noticia['categoria'])): ?>
                                            <span class="badge" style="background-color: <?php echo htmlspecialchars($noticia['categoria_color']); ?>">
                                                <?php echo htmlspecialchars($noticia['categoria']); ?>
                                            </span>
                                            <?php endif; ?>
                                            
                                            <h5 class="card-title">
                                                <a href="revista/noticia.php?slug=<?php echo htmlspecialchars($noticia['slug']); ?>" 
                                                   class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars($noticia['titulo']); ?>
                                                </a>
                                            </h5>
                                            
                                            <?php if (!empty($noticia['resumen'])): ?>
                                            <p class="card-text"><?php echo htmlspecialchars(substr($noticia['resumen'], 0, 120)) . '...'; ?></p>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo formatDate($noticia['fecha_publicacion'], 'd/m/Y'); ?>
                                                </small>
                                            </div>
                                            
                                            <div class="mt-3">
                                                <a href="revista/noticia.php?slug=<?php echo htmlspecialchars($noticia['slug']); ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    Leer más <i class="fas fa-arrow-right ms-1"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Controles del carousel -->
                    <?php if (count($noticias) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#noticiasCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Anterior</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#noticiasCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Siguiente</span>
                    </button>
                    
                    <!-- Indicadores -->
                    <div class="carousel-indicators">
                        <?php for ($i = 0; $i < count($noticias); $i++): ?>
                        <button type="button" data-bs-target="#noticiasCarousel" data-bs-slide-to="<?php echo $i; ?>" 
                                <?php echo $i === 0 ? 'class="active"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
                        <?php endfor; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="revista/" class="btn btn-primary btn-lg">
                    <i class="fas fa-newspaper me-2"></i>
                    Ver todas las noticias
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Instituciones Asociadas -->
    <?php if (!empty($instituciones)): ?>
    <section class="py-5">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Instituciones Asociadas</h2>
                <p>Hospitales y centros médicos de confianza</p>
            </div>
            
            <!-- Carousel de instituciones -->
            <div id="institucionesCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php 
                    // Crear slides iniciales con 4 instituciones (se reorganizará dinámicamente con JS)
                    $chunkedInstituciones = array_chunk($instituciones, 4); // 4 instituciones por slide en desktop
                    foreach ($chunkedInstituciones as $slideIndex => $institucionesGroup): 
                    ?>
                    <div class="carousel-item <?php echo $slideIndex === 0 ? 'active' : ''; ?>">
                        <div class="row g-4 justify-content-center">
                            <?php foreach ($institucionesGroup as $index => $institucion): ?>
                            <div class="col-lg-3 col-md-6">
                                <a href="instituciones/institucion.php?id=<?php echo $institucion['id']; ?>" class="text-decoration-none d-block h-100">
                                    <div class="institucion-card-large" data-aos="zoom-in" data-aos-delay="<?php echo $index * 100; ?>">
                                        <?php if (!empty($institucion['logo'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>" 
                                             class="institucion-logo-large" alt="<?php echo htmlspecialchars($institucion['nombre']); ?>">
                                        <?php else: ?>
                                        <div class="institucion-logo-large bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-hospital fa-4x text-muted"></i>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Controles del carousel -->
                <?php if (count($chunkedInstituciones) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#institucionesCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#institucionesCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Siguiente</span>
                </button>
                
                <!-- Indicadores (se actualizarán dinámicamente con JS) -->
                <div class="carousel-indicators">
                    <?php for ($i = 0; $i < count($chunkedInstituciones); $i++): ?>
                    <button type="button" data-bs-target="#institucionesCarousel" data-bs-slide-to="<?php echo $i; ?>" 
                            <?php echo $i === 0 ? 'class="active"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="instituciones/" class="btn btn-primary btn-lg">
                    <i class="fas fa-hospital me-2"></i>Ver Todas las Instituciones
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="stat-item" data-aos="fade-up" data-aos-delay="0">
                        <div class="stat-number" data-count="<?php echo $totalMedicos; ?>">0</div>
                        <div class="stat-label">Médicos Totales</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="stat-item" data-aos="fade-up" data-aos-delay="100">
                        <div class="stat-number" data-count="<?php echo $totalMedicosVerificados; ?>">0</div>
                        <div class="stat-label">Médicos Verificados</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="stat-item" data-aos="fade-up" data-aos-delay="200">
                        <div class="stat-number" data-count="<?php echo count($especialidades); ?>">0</div>
                        <div class="stat-label">Especialidades</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="stat-item" data-aos="fade-up" data-aos-delay="300">
                        <div class="stat-number" data-count="<?php echo $totalInstituciones; ?>">0</div>
                        <div class="stat-label">Instituciones</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4">
                      <img src="logodf.png" alt="Doctor Frontera" class="footer-logo mb-3" style="max-height: 100px; width: auto;">
                    <p><?php echo getConfigValue('sitio_descripcion', 'Revista médica y red social para profesionales de la salud'); ?></p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/DoctorFrontera" class="me-3"><i class="fab fa-facebook-f fa-lg"></i></a>
                        <a href="https://www.instagram.com/doctorfrontera/" class="me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Enlaces Rápidos</h5>
                    <ul class="list-unstyled">
                        <li><a href="revista/">Revista Médica</a></li>
                        <li><a href="medicos/">Directorio de Médicos</a></li>
                        <li><a href="instituciones/">Instituciones</a></li>
                        <li><a href="social-medic/">Social Medic</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Información</h5>
                    <ul class="list-unstyled">
                        <li><a href="about.php">Acerca de</a></li>
                        <li><a href="contact.php">Contacto</a></li>
                        <li><a href="privacy.php">Política de Privacidad</a></li>
                        <li><a href="terms.php">Términos de Uso</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Contacto</h5>
                    <p><i class="fas fa-envelope me-2"></i> <?php echo getConfigValue('sitio_email', SITE_EMAIL); ?></p>
                    <?php if (getConfigValue('sitio_telefono')): ?>
                    <p><i class="fas fa-phone me-2"></i> <?php echo getConfigValue('sitio_telefono'); ?></p>
                    <?php endif; ?>
                    <p><i class="fas fa-map-marker-alt me-2"></i> Tijuana, Baja California, México</p>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($sitioNombre); ?>. Todos los derechos reservados.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button (Solo móviles) -->
    <button type="button" class="btn btn-primary position-fixed bottom-0 end-0 m-3 rounded-circle d-none d-md-none" 
            id="backToTop" style="width: 50px; height: 50px; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
        <i class="fas fa-chevron-up"></i>
    </button>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Throttle function para optimizar eventos de scroll
        function throttle(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        // RequestAnimationFrame para animaciones suaves
        function rafThrottle(func) {
            let rafId = null;
            return function(...args) {
                if (rafId === null) {
                    rafId = requestAnimationFrame(() => {
                        func(...args);
                        rafId = null;
                    });
                }
            };
        }

        // Inicializar AOS (Animate On Scroll) - Optimizado
        AOS.init({
            duration: 600, // Reducido de 1000 a 600ms
            once: true,
            offset: 50, // Reducido de -200 a 50 para mejor rendimiento
            easing: 'ease-out', // Easing más rápido
            delay: 0,
            disable: window.innerWidth < 768 ? 'mobile' : false // Deshabilitar en móviles si es necesario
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

        // Counter animation para las estadísticas - Optimizado con requestAnimationFrame
        function animateCounter(element) {
            const target = parseInt(element.getAttribute('data-count'));
            const duration = 1500; // Reducido de 2000 a 1500ms
            const startTime = performance.now();
            const startValue = 0;
            
            function updateCounter(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                // Easing function (ease-out)
                const easeOut = 1 - Math.pow(1 - progress, 3);
                const current = Math.floor(startValue + (target - startValue) * easeOut);
                
                element.textContent = current;
                
                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                } else {
                    element.textContent = target;
                }
            }
            
            requestAnimationFrame(updateCounter);
        }

        // Activar contadores cuando entren en viewport - Optimizado
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '100px 0px 100px 0px' // Reducido de 300px a 100px para mejor rendimiento
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                    animateCounter(entry.target);
                    entry.target.classList.add('counted');
                }
            });
        }, observerOptions);

        // Observar todos los elementos con data-count
        document.addEventListener('DOMContentLoaded', function() {
            const counters = document.querySelectorAll('[data-count]');
            counters.forEach(counter => {
                observer.observe(counter);
            });
        });

        // Auto-carousel para médicos (opcional) - Optimizado
        document.addEventListener('DOMContentLoaded', function() {
            const medicosCarousel = document.getElementById('medicosCarousel');
            if (medicosCarousel && medicosCarousel.querySelectorAll('.carousel-item').length > 1) {
                // Solo activar auto-carousel si la página está visible (no en background tab)
                let carouselInterval;
                const startCarousel = () => {
                    carouselInterval = setInterval(() => {
                        if (!document.hidden) {
                            const carousel = bootstrap.Carousel.getInstance(medicosCarousel) || new bootstrap.Carousel(medicosCarousel);
                    carousel.next();
                        }
                }, 20000);
                };
                
                const stopCarousel = () => {
                    if (carouselInterval) {
                        clearInterval(carouselInterval);
                    }
                };
                
                // Pausar cuando la pestaña no está visible
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        stopCarousel();
                    } else {
                        startCarousel();
                    }
                });
                
                startCarousel();
            }

            // Reorganizar carousel de especialidades para móviles (4 por slide)
            function reorganizeEspecialidadesCarousel() {
                const especialidadesCarousel = document.getElementById('especialidadesCarousel');
                if (!especialidadesCarousel) return;

                const carouselInner = especialidadesCarousel.querySelector('.carousel-inner');
                if (!carouselInner) return;

                const isMobile = window.innerWidth <= 991;
                const itemsPerSlide = isMobile ? 4 : 8;

                // Obtener todos los items de especialidades
                const allItems = Array.from(carouselInner.querySelectorAll('.col-lg-3, .col-md-4, .col-sm-6, .col-12'));
                
                if (allItems.length === 0) return;

                // Si ya está reorganizado y el tamaño no ha cambiado, no hacer nada
                const currentItemsPerSlide = carouselInner.dataset.itemsPerSlide;
                if (currentItemsPerSlide == itemsPerSlide) return;

                // Guardar el estado actual del carousel
                const currentActiveIndex = Array.from(carouselInner.querySelectorAll('.carousel-item')).findIndex(item => item.classList.contains('active'));

                // Limpiar el carousel inner
                carouselInner.innerHTML = '';

                // Crear nuevos slides con el número correcto de items
                for (let i = 0; i < allItems.length; i += itemsPerSlide) {
                    const slideItems = allItems.slice(i, i + itemsPerSlide);
                    const carouselItem = document.createElement('div');
                    carouselItem.className = 'carousel-item' + (i === 0 ? ' active' : '');
                    
                    const row = document.createElement('div');
                    row.className = 'row g-2 g-md-3 justify-content-center especialidades-row';
                    
                    slideItems.forEach(item => {
                        row.appendChild(item);
                    });
                    
                    carouselItem.appendChild(row);
                    carouselInner.appendChild(carouselItem);
                }

                // Actualizar indicadores
                const indicators = especialidadesCarousel.querySelector('.carousel-indicators');
                if (indicators) {
                    indicators.innerHTML = '';
                    const totalSlides = Math.ceil(allItems.length / itemsPerSlide);
                    for (let i = 0; i < totalSlides; i++) {
                        const indicator = document.createElement('button');
                        indicator.type = 'button';
                        indicator.setAttribute('data-bs-target', '#especialidadesCarousel');
                        indicator.setAttribute('data-bs-slide-to', i);
                        indicator.setAttribute('aria-label', 'Slide ' + (i + 1));
                        if (i === 0) indicator.classList.add('active');
                        indicators.appendChild(indicator);
                    }
                }

                // Guardar el número de items por slide
                carouselInner.dataset.itemsPerSlide = itemsPerSlide;

                // Reinicializar el carousel
                const carousel = bootstrap.Carousel.getInstance(especialidadesCarousel);
                if (carousel) {
                    carousel.dispose();
                }
                
                const newCarousel = new bootstrap.Carousel(especialidadesCarousel, {
                    interval: 8000,
                    ride: 'carousel'
                });
            }

            // Ejecutar al cargar y al redimensionar
            reorganizeEspecialidadesCarousel();
            
            let resizeTimer;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    reorganizeEspecialidadesCarousel();
                }, 250);
            });

            // Reorganizar carousel de médicos para móviles (2 por slide)
            function reorganizeMedicosCarousel() {
                const medicosCarousel = document.getElementById('medicosCarousel');
                if (!medicosCarousel) return;

                const carouselInner = medicosCarousel.querySelector('.carousel-inner');
                if (!carouselInner) return;

                const isMobile = window.innerWidth <= 991;
                const itemsPerSlide = isMobile ? 2 : 4;

                // Obtener todos los items de médicos
                const allItems = Array.from(carouselInner.querySelectorAll('.col-lg-3, .col-md-6'));
                
                if (allItems.length === 0) return;

                // Si ya está reorganizado y el tamaño no ha cambiado, no hacer nada
                const currentItemsPerSlide = carouselInner.dataset.itemsPerSlide;
                if (currentItemsPerSlide == itemsPerSlide) return;

                // Guardar el estado actual del carousel
                const currentActiveIndex = Array.from(carouselInner.querySelectorAll('.carousel-item')).findIndex(item => item.classList.contains('active'));

                // Limpiar el carousel inner
                carouselInner.innerHTML = '';

                // Crear nuevos slides con el número correcto de items
                for (let i = 0; i < allItems.length; i += itemsPerSlide) {
                    const slideItems = allItems.slice(i, i + itemsPerSlide);
                    const carouselItem = document.createElement('div');
                    carouselItem.className = 'carousel-item' + (i === 0 ? ' active' : '');
                    
                    const row = document.createElement('div');
                    row.className = 'row g-4 justify-content-center';
                    
                    slideItems.forEach(item => {
                        row.appendChild(item);
                    });
                    
                    carouselItem.appendChild(row);
                    carouselInner.appendChild(carouselItem);
                }

                // Actualizar indicadores
                const indicators = medicosCarousel.querySelector('.carousel-indicators');
                if (indicators) {
                    indicators.innerHTML = '';
                    const totalSlides = Math.ceil(allItems.length / itemsPerSlide);
                    for (let i = 0; i < totalSlides; i++) {
                        const indicator = document.createElement('button');
                        indicator.type = 'button';
                        indicator.setAttribute('data-bs-target', '#medicosCarousel');
                        indicator.setAttribute('data-bs-slide-to', i);
                        indicator.setAttribute('aria-label', 'Slide ' + (i + 1));
                        if (i === 0) indicator.classList.add('active');
                        indicators.appendChild(indicator);
                    }
                }

                // Guardar el número de items por slide
                carouselInner.dataset.itemsPerSlide = itemsPerSlide;

                // Reinicializar el carousel
                const carousel = bootstrap.Carousel.getInstance(medicosCarousel);
                if (carousel) {
                    carousel.dispose();
                }
                
                const newCarousel = new bootstrap.Carousel(medicosCarousel, {
                    interval: 20000,
                    ride: 'carousel'
                });
            }

            // Ejecutar al cargar y al redimensionar
            reorganizeMedicosCarousel();
            
            let resizeTimerMedicos;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimerMedicos);
                resizeTimerMedicos = setTimeout(function() {
                    reorganizeMedicosCarousel();
                }, 250);
            });

            // Reorganizar carousel de instituciones para móviles (2 por slide) y desktop (4 por slide)
            function reorganizeInstitucionesCarousel() {
                const institucionesCarousel = document.getElementById('institucionesCarousel');
                if (!institucionesCarousel) return;

                const carouselInner = institucionesCarousel.querySelector('.carousel-inner');
                if (!carouselInner) return;

                const isMobile = window.innerWidth <= 991;
                const itemsPerSlide = isMobile ? 2 : 4;

                // Obtener todos los items de instituciones
                const allItems = Array.from(carouselInner.querySelectorAll('.col-lg-3, .col-md-6'));
                
                if (allItems.length === 0) return;

                // Si ya está reorganizado y el tamaño no ha cambiado, no hacer nada
                const currentItemsPerSlide = carouselInner.dataset.itemsPerSlide;
                if (currentItemsPerSlide == itemsPerSlide) return;

                // Guardar el estado actual del carousel
                const currentActiveIndex = Array.from(carouselInner.querySelectorAll('.carousel-item')).findIndex(item => item.classList.contains('active'));

                // Limpiar el carousel inner
                carouselInner.innerHTML = '';

                // Crear nuevos slides con el número correcto de items
                for (let i = 0; i < allItems.length; i += itemsPerSlide) {
                    const slideItems = allItems.slice(i, i + itemsPerSlide);
                    const carouselItem = document.createElement('div');
                    carouselItem.className = 'carousel-item' + (i === 0 ? ' active' : '');
                    
                    const row = document.createElement('div');
                    row.className = 'row g-4 justify-content-center';
                    
                    slideItems.forEach(item => {
                        row.appendChild(item);
                    });
                    
                    carouselItem.appendChild(row);
                    carouselInner.appendChild(carouselItem);
                }

                // Actualizar indicadores
                const indicators = institucionesCarousel.querySelector('.carousel-indicators');
                if (indicators) {
                    indicators.innerHTML = '';
                    const totalSlides = Math.ceil(allItems.length / itemsPerSlide);
                    for (let i = 0; i < totalSlides; i++) {
                        const indicator = document.createElement('button');
                        indicator.type = 'button';
                        indicator.setAttribute('data-bs-target', '#institucionesCarousel');
                        indicator.setAttribute('data-bs-slide-to', i);
                        indicator.setAttribute('aria-label', `Slide ${i + 1}`);
                        if (i === 0) indicator.classList.add('active');
                        indicators.appendChild(indicator);
                    }
                }

                // Guardar el número actual de items por slide
                carouselInner.dataset.itemsPerSlide = itemsPerSlide;

                // Re-inicializar carousel
                const carouselInstance = bootstrap.Carousel.getInstance(institucionesCarousel);
                if (carouselInstance) {
                    carouselInstance.dispose();
                }
                new bootstrap.Carousel(institucionesCarousel, {
                    interval: 20000,
                    ride: 'carousel'
                });
            }

            // Inicializar carousel de instituciones
            reorganizeInstitucionesCarousel();
            
            let resizeTimerInstituciones;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimerInstituciones);
                resizeTimerInstituciones = setTimeout(function() {
                    reorganizeInstitucionesCarousel();
                }, 250);
            });
        });

        // Smooth scrolling para enlaces internos
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                // Validar que el href no sea solo "#" y que tenga un id válido
                if (href && href !== '#' && href.length > 1) {
                e.preventDefault();
                    const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    }
                }
                // Si es solo "#", prevenir el comportamiento por defecto pero no hacer nada más
                else if (href === '#') {
                    e.preventDefault();
                }
            });
        });

        // Navbar background change on scroll - Optimizado con throttle
            const navbar = document.querySelector('.navbar');
        if (navbar) {
            let lastScrollY = window.scrollY;
            let ticking = false;
            
            function updateNavbar() {
                if (lastScrollY > 100) {
                navbar.classList.add('bg-white', 'shadow');
            } else {
                navbar.classList.remove('shadow');
            }
                ticking = false;
            }
            
            window.addEventListener('scroll', function() {
                lastScrollY = window.scrollY;
                if (!ticking) {
                    window.requestAnimationFrame(updateNavbar);
                    ticking = true;
                }
            }, { passive: true });
        }

        // Lazy loading para imágenes - Optimizado
        if ('IntersectionObserver' in window) {
            const imageObserverOptions = {
                rootMargin: '50px', // Cargar imágenes 50px antes de que entren al viewport
                threshold: 0.01
            };
            
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                            img.removeAttribute('data-src');
                        }
                        imageObserver.unobserve(img);
                    }
                });
            }, imageObserverOptions);

            // Usar requestIdleCallback si está disponible para mejor rendimiento
            const observeImages = () => {
            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
            };
            
            if ('requestIdleCallback' in window) {
                requestIdleCallback(observeImages, { timeout: 2000 });
            } else {
                document.addEventListener('DOMContentLoaded', observeImages);
            }
        }

        // Mostrar mensajes flash si existen
        <?php 
        $flashMessages = getFlashMessages();
        if (!empty($flashMessages)): 
        ?>
        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($flashMessages as $message): ?>
            showToast('<?php echo addslashes($message['message']); ?>', '<?php echo $message['type']; ?>');
            <?php endforeach; ?>
        });
        <?php endif; ?>

        // Función para mostrar toasts

        // Control del modal de YouTube
        const youtubeModal = document.getElementById('youtubeModal');
        const youtubeIframe = document.getElementById('youtubeIframe');

        if (youtubeModal && youtubeIframe) {
            // Cargar video cuando se abre el modal
            youtubeModal.addEventListener('show.bs.modal', function () {
                // Usar formato embed de YouTube (no la URL de visualización)
                youtubeIframe.src = 'https://www.youtube.com/embed/XsYuhTe_Qs0?autoplay=1&rel=0';
            });
            
            // Limpiar iframe cuando se cierra el modal
            youtubeModal.addEventListener('hidden.bs.modal', function () {
                youtubeIframe.src = '';
            });
        }
        function showToast(message, type = 'info') {
            // Crear contenedor de toasts si no existe
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '1055';
                document.body.appendChild(toastContainer);
            }

            // Crear toast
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
            
            // Mostrar toast
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: 5000
            });
            toast.show();
            
            // Limpiar después de ocultar
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }
        
        // Control de video de fondo
        document.addEventListener('DOMContentLoaded', function() {
            const heroVideo = document.getElementById('heroVideo');
    
            if (heroVideo) {
                // Asegurar que el video se reproduce
                heroVideo.play().catch(function(error) {
                    console.log('Autoplay prevented:', error);
                });
        
                // Pausar video cuando no está visible (para ahorrar recursos)
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            heroVideo.play();
                        } else {
                            heroVideo.pause();
                        }
                    });
                }, { threshold: 0.5 });
                
                observer.observe(heroVideo);
            }
        });
        
        // Back to top button (solo móviles)
        const backToTop = document.getElementById('backToTop');
        
        if (backToTop) {
            // Solo mostrar en móviles
            function checkMobile() {
                if (window.innerWidth <= 991) {
                    backToTop.classList.remove('d-md-none');
                    backToTop.classList.add('d-block');
                } else {
                    backToTop.classList.add('d-none');
                    backToTop.classList.remove('d-block');
                }
            }
            
            // Verificar al cargar y al redimensionar
            checkMobile();
            window.addEventListener('resize', checkMobile);
            
            // Mostrar/ocultar según scroll
            window.addEventListener('scroll', () => {
                if (window.innerWidth <= 991) {
                    if (window.pageYOffset > 300) {
                        backToTop.classList.remove('d-none');
                    } else {
                        backToTop.classList.add('d-none');
                    }
                }
            });
            
            // Scroll suave al hacer clic
            backToTop.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
    </script>


</body>
</html>