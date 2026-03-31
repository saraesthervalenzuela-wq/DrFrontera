<?php
/**
 * Página principal de Doctor Frontera - VERSIÓN TEST MODERNA
 * Rediseño completo con animaciones avanzadas y efectos visuales únicos
 */

require_once 'config/config.php';
require_once 'config/functions.php';

$db = getDB();

// Obtener configuraciones del sitio
$sitioNombre = getConfigValue('sitio_nombre', SITE_NAME);
$bannerTitulo = getConfigValue('banner_principal_titulo', 'Bienvenido a Doctor Frontera');
$bannerSubtitulo = getConfigValue('banner_principal_subtitulo', 'Tu fuente confiable de información médica');
$bannerImagen = getConfigValue('banner_principal_imagen', '');
$bannerVideo = getConfigValue('banner_video', '');

$mostrarCarruselMedicos = getConfigValue('mostrar_carrusel_medicos', true);
$mostrarCarruselInstituciones = getConfigValue('mostrar_carrusel_instituciones', true);
$numeroNoticiasInicio = getConfigValue('numero_noticias_inicio', 6);

// Obtener datos para la página de inicio
$noticias = getNoticiasInicio($numeroNoticiasInicio);
$medicos = $mostrarCarruselMedicos ? getMedicosParaInicio(36) : [];
$instituciones = $mostrarCarruselInstituciones ? getInstitucionesParaInicio(20) : [];
$especialidades = getEspecialidades();

// Eliminar duplicados de especialidades
$especialidadesUnicas = [];
$idsVistos = [];
foreach ($especialidades as $esp) {
    if (!in_array($esp['id'], $idsVistos) && !empty(trim($esp['descripcion'] ?? ''))) {
        $especialidadesUnicas[] = $esp;
        $idsVistos[] = $esp['id'];
    }
}
$especialidades = $especialidadesUnicas;

$totalInstituciones = $db->selectOne("SELECT COUNT(*) as total FROM instituciones WHERE activo = 1")['total'];
$totalMedicosVerificados = $db->selectOne("SELECT COUNT(*) as total FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.verificado = 1 AND u.activo = 1")['total'];
$totalMedicos = $db->selectOne("SELECT COUNT(*) as total FROM medicos_perfiles mp JOIN medicos m ON mp.medico_id = m.id JOIN usuarios u ON m.usuario_id = u.id WHERE u.activo = 1")['total'];

$pageTitle = 'Inicio - Versión Test';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $sitioNombre; ?> - Versión Test Moderna</title>
    <meta name="description" content="Plataforma médica de nueva generación con diseño revolucionario">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon-32x32.png">

    <!-- Fuentes modernas -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Swiper.js para carousels modernos -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <!-- AOS - Animate On Scroll -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        /* ==================== VARIABLES GLOBALES - COLORES AZULES ==================== */
        :root {
            /* Colores principales - Paleta azul Doctor Frontera */
            --primary: #2c5282;
            --primary-dark: #1e3a5f;
            --primary-light: #3182ce;
            --primary-lighter: #63b3ed;

            --secondary: #10B981; /* Verde médico */
            --secondary-dark: #059669;
            --secondary-light: #34D399;

            --accent: #3498db; /* Azul brillante */
            --accent-dark: #2980b9;

            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --info: #3B82F6;

            /* Grises modernos */
            --gray-50: #F9FAFB;
            --gray-100: #F3F4F6;
            --gray-200: #E5E7EB;
            --gray-300: #D1D5DB;
            --gray-400: #9CA3AF;
            --gray-500: #6B7280;
            --gray-600: #4B5563;
            --gray-700: #374151;
            --gray-800: #1F2937;
            --gray-900: #111827;

            /* Gradientes azules */
            --gradient-primary: linear-gradient(135deg, #2c5282 0%, #3182ce 100%);
            --gradient-secondary: linear-gradient(135deg, #10B981 0%, #059669 100%);
            --gradient-blue-ocean: linear-gradient(135deg, #2c5282 0%, #1e3a5f 50%, #2980b9 100%);
            --gradient-sky: linear-gradient(135deg, #63b3ed 0%, #3182ce 100%);
            --gradient-medical: linear-gradient(135deg, #2c5282 0%, #10B981 100%);

            /* Sombras modernas */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(44, 82, 130, 0.1), 0 2px 4px -1px rgba(44, 82, 130, 0.06);
            --shadow-md: 0 10px 15px -3px rgba(44, 82, 130, 0.1), 0 4px 6px -2px rgba(44, 82, 130, 0.05);
            --shadow-lg: 0 20px 25px -5px rgba(44, 82, 130, 0.15), 0 10px 10px -5px rgba(44, 82, 130, 0.04);
            --shadow-xl: 0 25px 50px -12px rgba(44, 82, 130, 0.25);
            --shadow-2xl: 0 35px 60px -15px rgba(44, 82, 130, 0.35);

            /* Glassmorphism */
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.18);

            /* Transiciones */
            --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-base: 300ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 500ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-bounce: 600ms cubic-bezier(0.68, -0.55, 0.265, 1.55);

            /* Espaciado */
            --spacing-xs: 0.5rem;
            --spacing-sm: 1rem;
            --spacing-md: 1.5rem;
            --spacing-lg: 2rem;
            --spacing-xl: 3rem;
            --spacing-2xl: 4rem;

            /* Border radius */
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            --radius-full: 9999px;
        }

        /* ==================== RESET Y BASE ==================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        html {
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
            color: var(--gray-800);
            background: var(--gradient-blue-ocean);
            background-attachment: fixed;
            overflow-x: hidden;
            position: relative;
        }

        /* Fondo animado con partículas */
        #particles-js {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
            opacity: 0.4;
        }

        /* Contenedor principal */
        .main-container {
            position: relative;
            z-index: 1;
        }

        /* ==================== NAVBAR MODERNA ==================== */
        .modern-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(44, 82, 130, 0.1);
            box-shadow: 0 4px 30px rgba(44, 82, 130, 0.08);
            transition: all var(--transition-base);
        }

        .modern-navbar.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 8px 40px rgba(44, 82, 130, 0.15);
        }

        .navbar-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-logo {
            font-family: 'Outfit', sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-decoration: none;
            transition: transform var(--transition-base);
        }

        .navbar-logo:hover {
            transform: scale(1.05);
        }

        .navbar-menu {
            display: flex;
            gap: 2rem;
            align-items: center;
            list-style: none;
        }

        .navbar-link {
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            font-size: 0.95rem;
            position: relative;
            padding: 0.5rem 0;
            transition: color var(--transition-base);
        }

        .navbar-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            transition: width var(--transition-base);
        }

        .navbar-link:hover {
            color: var(--primary);
        }

        .navbar-link:hover::after {
            width: 100%;
        }

        .navbar-cta {
            padding: 0.75rem 1.5rem;
            background: var(--gradient-primary);
            color: white;
            border-radius: var(--radius-full);
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition-base);
            box-shadow: 0 4px 15px rgba(44, 82, 130, 0.3);
        }

        .navbar-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(44, 82, 130, 0.5);
            color: white;
        }

        /* ==================== HERO SECTION ==================== */
        .hero-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 8rem 2rem 4rem;
        }

        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .hero-text {
            z-index: 2;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.25rem;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-full);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 2rem;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .hero-title {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(2.5rem, 8vw, 5rem);
            font-weight: 900;
            line-height: 1.1;
            color: white;
            margin-bottom: 1.5rem;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .hero-title .gradient-text {
            background: linear-gradient(135deg, #FFD700 0%, #10B981 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 2rem;
            line-height: 1.8;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .hero-cta-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-primary-modern {
            padding: 1rem 2rem;
            background: white;
            color: var(--primary);
            border: none;
            border-radius: var(--radius-xl);
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all var(--transition-base);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
            color: var(--primary);
        }

        .btn-secondary-modern {
            padding: 1rem 2rem;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--radius-xl);
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all var(--transition-base);
            backdrop-filter: blur(10px);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary-modern:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-3px);
            color: white;
        }

        .hero-visual {
            position: relative;
            z-index: 2;
        }

        .hero-image-wrapper {
            position: relative;
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
            animation: floatSlow 6s ease-in-out infinite;
            border: 4px solid rgba(255, 255, 255, 0.2);
        }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(2deg); }
        }

        .hero-image-wrapper img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Stats en el hero */
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-top: 3rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            text-align: center;
            transition: all var(--transition-base);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .stat-number {
            font-family: 'Outfit', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            color: white;
            display: block;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* ==================== SECCIÓN DE CARACTERÍSTICAS ==================== */
        .features-section {
            padding: 6rem 2rem;
            background: white;
            position: relative;
        }

        .section-header {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 4rem;
        }

        .section-badge {
            display: inline-block;
            padding: 0.5rem 1.25rem;
            background: var(--gradient-primary);
            color: white;
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1rem;
            box-shadow: 0 4px 15px rgba(44, 82, 130, 0.3);
        }

        .section-title {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 900;
            color: var(--gray-900);
            margin-bottom: 1rem;
        }

        .section-subtitle {
            font-size: 1.125rem;
            color: var(--gray-600);
            line-height: 1.8;
        }

        .features-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            background: white;
            border-radius: var(--radius-2xl);
            padding: 2.5rem;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            border: 1px solid var(--gray-100);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            transform: scaleX(0);
            transition: transform var(--transition-base);
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-2xl);
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: var(--gradient-primary);
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 2rem;
            color: white;
            transition: all var(--transition-base);
            box-shadow: 0 8px 20px rgba(44, 82, 130, 0.25);
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 12px 30px rgba(44, 82, 130, 0.4);
        }

        .feature-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 1rem;
        }

        .feature-description {
            color: var(--gray-600);
            line-height: 1.8;
        }

        /* ==================== SECCIÓN MÉDICOS (MODERNA) ==================== */
        .doctors-section {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
        }

        .doctors-carousel {
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
        }

        .doctor-card-modern {
            background: white;
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 2px solid transparent;
        }

        .doctor-card-modern:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-2xl);
            border-color: var(--primary-light);
        }

        .doctor-image-container {
            position: relative;
            width: 100%;
            height: 300px;
            overflow: hidden;
        }

        .doctor-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-slow);
        }

        .doctor-card-modern:hover .doctor-image {
            transform: scale(1.1);
        }

        .doctor-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--success);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
            z-index: 2;
        }

        .doctor-info {
            padding: 2rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .doctor-name {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .doctor-specialty {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .doctor-btn {
            margin-top: auto;
            padding: 0.75rem 1.5rem;
            background: var(--gradient-primary);
            color: white;
            border: none;
            border-radius: var(--radius-xl);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-base);
            text-align: center;
            text-decoration: none;
            display: block;
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
        }

        .doctor-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 82, 130, 0.5);
            color: white;
        }

        /* ==================== SECCIÓN ESPECIALIDADES ==================== */
        .specialties-section {
            padding: 6rem 2rem;
            background: var(--gradient-blue-ocean);
            position: relative;
            overflow: hidden;
        }

        .specialties-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .specialty-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-xl);
            padding: 2rem;
            text-align: center;
            transition: all var(--transition-base);
            cursor: pointer;
            text-decoration: none;
            display: block;
        }

        .specialty-card:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px) scale(1.03);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .specialty-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            transition: all var(--transition-base);
        }

        .specialty-card:hover .specialty-icon {
            transform: scale(1.15) rotate(10deg);
            background: rgba(255, 255, 255, 0.3);
        }

        .specialty-name {
            font-family: 'Outfit', sans-serif;
            font-size: 1.125rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }

        .specialty-description {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
        }

        /* ==================== SECCIÓN INSTITUCIONES ==================== */
        .institutions-section {
            padding: 6rem 2rem;
            background: white;
        }

        .institution-card {
            background: white;
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 2px solid transparent;
        }

        .institution-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-2xl);
            border-color: var(--primary-light);
        }

        .institution-image-container {
            position: relative;
            width: 100%;
            height: 200px;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .institution-logo {
            max-width: 150px;
            max-height: 150px;
            object-fit: contain;
            padding: 1rem;
            transition: transform var(--transition-base);
        }

        .institution-card:hover .institution-logo {
            transform: scale(1.1);
        }

        .institution-info {
            padding: 2rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .institution-name {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .institution-type {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .institution-location {
            color: var(--gray-600);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .institution-btn {
            margin-top: auto;
            padding: 0.75rem 1.5rem;
            background: var(--gradient-medical);
            color: white;
            border: none;
            border-radius: var(--radius-xl);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-base);
            text-align: center;
            text-decoration: none;
            display: block;
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
        }

        .institution-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 82, 130, 0.5);
            color: white;
        }

        /* ==================== SECCIÓN NOTICIAS ==================== */
        .news-section {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
        }

        .news-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .news-card {
            background: white;
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            display: flex;
            flex-direction: column;
            border: 2px solid transparent;
        }

        .news-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-2xl);
            border-color: var(--primary-light);
        }

        .news-image-container {
            position: relative;
            width: 100%;
            height: 250px;
            overflow: hidden;
        }

        .news-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-slow);
        }

        .news-card:hover .news-image {
            transform: scale(1.1);
        }

        .news-category {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: var(--gradient-primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.4);
        }

        .news-content {
            padding: 2rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .news-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 1rem;
            line-height: 1.4;
        }

        .news-excerpt {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
            line-height: 1.8;
            flex-grow: 1;
        }

        .news-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }

        .news-date {
            color: var(--gray-500);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .news-read-more {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: gap var(--transition-base);
        }

        .news-read-more:hover {
            gap: 0.75rem;
        }

        /* ==================== SECCIÓN CTA FINAL ==================== */
        .cta-section {
            padding: 8rem 2rem;
            background: var(--gradient-blue-ocean);
            position: relative;
            overflow: hidden;
        }

        .cta-content {
            max-width: 900px;
            margin: 0 auto;
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .cta-title {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(2rem, 6vw, 4rem);
            font-weight: 900;
            color: white;
            margin-bottom: 1.5rem;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .cta-subtitle {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 2.5rem;
            line-height: 1.8;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* ==================== SWIPER CUSTOMIZATION ==================== */
        .swiper-button-next,
        .swiper-button-prev {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
        }

        .swiper-button-next:after,
        .swiper-button-prev:after {
            font-size: 20px;
            color: var(--primary);
            font-weight: bold;
        }

        .swiper-button-next:hover,
        .swiper-button-prev:hover {
            background: var(--primary);
            transform: scale(1.1);
        }

        .swiper-button-next:hover:after,
        .swiper-button-prev:hover:after {
            color: white;
        }

        .swiper-pagination-bullet {
            width: 12px;
            height: 12px;
            background: var(--primary);
            opacity: 0.3;
            transition: all var(--transition-base);
        }

        .swiper-pagination-bullet-active {
            opacity: 1;
            background: var(--primary);
            transform: scale(1.3);
        }

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 1024px) {
            .hero-content {
                grid-template-columns: 1fr;
                gap: 3rem;
            }

            .navbar-menu {
                display: none;
            }

            .hero-stats {
                grid-template-columns: 1fr;
            }

            .specialties-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                padding: 6rem 1rem 2rem;
            }

            .hero-title {
                font-size: 2.5rem;
            }

            .hero-cta-group {
                flex-direction: column;
            }

            .features-grid,
            .news-grid {
                grid-template-columns: 1fr;
            }

            .specialties-grid {
                grid-template-columns: 1fr;
            }

            .cta-buttons {
                flex-direction: column;
            }
        }

        /* ==================== ANIMACIONES PERSONALIZADAS ==================== */
        @keyframes gradient-shift {
            0%, 100% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
        }

        .animated-gradient {
            background-size: 200% 200%;
            animation: gradient-shift 15s ease infinite;
        }

        .parallax {
            will-change: transform;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Pulse animation */
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        .pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</head>
<body>
    <!-- Fondo de partículas -->
    <div id="particles-js"></div>

    <!-- Contenedor principal -->
    <div class="main-container">
        <!-- Navbar Moderna -->
        <nav class="modern-navbar">
            <div class="navbar-content">
                <a href="index.php" class="navbar-logo">
                    <?php echo htmlspecialchars($sitioNombre); ?>
                </a>

                <ul class="navbar-menu">
                    <li><a href="index.php" class="navbar-link">Inicio</a></li>
                    <li><a href="medicos/" class="navbar-link">Médicos</a></li>
                    <li><a href="instituciones/" class="navbar-link">Instituciones</a></li>
                    <li><a href="revista/" class="navbar-link">Revista</a></li>
                    <li><a href="auth/login.php" class="navbar-cta">Acceder</a></li>
                </ul>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero-section">
            <div class="hero-content">
                <div class="hero-text" data-aos="fade-right">
                    <div class="hero-badge">
                        <i class="fas fa-star"></i>
                        <span>Plataforma Médica de Nueva Generación</span>
                    </div>

                    <h1 class="hero-title">
                        Tu salud en <span class="gradient-text">manos expertas</span>
                    </h1>

                    <p class="hero-subtitle">
                        Conectamos a los mejores profesionales de la salud con pacientes que buscan atención de calidad. Descubre una nueva forma de cuidar tu bienestar.
                    </p>

                    <div class="hero-cta-group">
                        <a href="medicos/" class="btn-primary-modern">
                            <span>Buscar Médico</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="auth/register.php" class="btn-secondary-modern">
                            <span>Registrarse Gratis</span>
                            <i class="fas fa-user-plus"></i>
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="hero-stats">
                        <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                            <span class="stat-number" data-target="<?php echo $totalMedicosVerificados; ?>">0</span>
                            <span class="stat-label">Médicos Verificados</span>
                        </div>
                        <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                            <span class="stat-number" data-target="<?php echo $totalInstituciones; ?>">0</span>
                            <span class="stat-label">Instituciones</span>
                        </div>
                        <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                            <span class="stat-number" data-target="<?php echo count($especialidades); ?>">0</span>
                            <span class="stat-label">Especialidades</span>
                        </div>
                    </div>
                </div>

                <div class="hero-visual" data-aos="fade-left">
                    <div class="hero-image-wrapper">
                        <img src="https://images.unsplash.com/photo-1631217868264-e5b90bb7e133?w=800&auto=format&fit=crop" alt="Profesionales de la salud">
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="features-section">
            <div class="section-header" data-aos="fade-up">
                <span class="section-badge">¿Por qué elegirnos?</span>
                <h2 class="section-title">Beneficios exclusivos para ti</h2>
                <p class="section-subtitle">Descubre todo lo que nuestra plataforma tiene para ofrecerte</p>
            </div>

            <div class="features-grid">
                <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h3 class="feature-title">Médicos Verificados</h3>
                    <p class="feature-description">Todos nuestros profesionales están certificados y verificados para garantizar la mejor atención médica.</p>
                </div>

                <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3 class="feature-title">Citas Fáciles</h3>
                    <p class="feature-description">Agenda tus citas médicas de forma rápida y sencilla desde cualquier dispositivo.</p>
                </div>

                <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-icon">
                        <i class="fas fa-hospital"></i>
                    </div>
                    <h3 class="feature-title">Red de Instituciones</h3>
                    <p class="feature-description">Accede a las mejores clínicas y hospitales en tu zona con un solo clic.</p>
                </div>

                <div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3 class="feature-title">Seguridad Total</h3>
                    <p class="feature-description">Tus datos están protegidos con los más altos estándares de seguridad y privacidad.</p>
                </div>

                <div class="feature-card" data-aos="fade-up" data-aos-delay="500">
                    <div class="feature-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <h3 class="feature-title">Contenido Educativo</h3>
                    <p class="feature-description">Mantente informado con artículos y noticias médicas actualizadas constantemente.</p>
                </div>

                <div class="feature-card" data-aos="fade-up" data-aos-delay="600">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 class="feature-title">100% Responsive</h3>
                    <p class="feature-description">Accede desde cualquier dispositivo: móvil, tablet o computadora.</p>
                </div>
            </div>
        </section>

        <!-- Médicos Destacados Section -->
        <?php if (!empty($medicos)): ?>
        <section class="doctors-section">
            <div class="section-header" data-aos="fade-up">
                <span class="section-badge">Nuestro Equipo</span>
                <h2 class="section-title">Médicos Destacados</h2>
                <p class="section-subtitle">Conoce a los mejores profesionales de la salud</p>
            </div>

            <div class="doctors-carousel">
                <div class="swiper doctors-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach (array_slice($medicos, 0, 12) as $medico): ?>
                        <div class="swiper-slide">
                            <div class="doctor-card-modern" data-aos="zoom-in">
                                <div class="doctor-image-container">
                                    <?php if (!empty($medico['foto_perfil'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_perfil']); ?>"
                                             class="doctor-image"
                                             alt="<?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?>">
                                    <?php else: ?>
                                        <div class="doctor-image" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-user-md fa-4x" style="color: white; opacity: 0.7;"></i>
                                        </div>
                                    <?php endif; ?>

                                    <span class="doctor-badge">
                                        <i class="fas fa-check-circle"></i>
                                        Verificado
                                    </span>
                                </div>

                                <div class="doctor-info">
                                    <h3 class="doctor-name">
                                        <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>
                                    </h3>
                                    <p class="doctor-specialty">
                                        <i class="fas fa-stethoscope"></i>
                                        <?php echo htmlspecialchars($medico['especialidad_nombre'] ?? 'Medicina General'); ?>
                                    </p>
                                    <a href="medicos/perfil.php?slug=<?php echo htmlspecialchars($medico['slug'] ?? ''); ?>" class="doctor-btn">
                                        Ver Perfil Completo
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Controles -->
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-pagination"></div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Especialidades Section -->
        <?php if (!empty($especialidades)): ?>
        <section class="specialties-section">
            <div class="section-header" data-aos="fade-up">
                <span class="section-badge" style="background: rgba(255, 255, 255, 0.2); color: white;">Especialidades Médicas</span>
                <h2 class="section-title" style="color: white;">Encuentra el especialista que necesitas</h2>
                <p class="section-subtitle" style="color: rgba(255, 255, 255, 0.9);">Contamos con profesionales en más de <?php echo count($especialidades); ?> especialidades diferentes</p>
            </div>

            <div class="specialties-grid">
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
                    'Odontología' => 'fa-tooth',
                ];

                foreach (array_slice($especialidades, 0, 12) as $index => $especialidad):
                    $icono = $iconos[$especialidad['nombre']] ?? 'fa-stethoscope';
                ?>
                <a href="medicos/?especialidad=<?php echo $especialidad['id']; ?>" class="specialty-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                    <div class="specialty-icon">
                        <i class="fas <?php echo $icono; ?>"></i>
                    </div>
                    <h3 class="specialty-name"><?php echo htmlspecialchars($especialidad['nombre']); ?></h3>
                    <p class="specialty-description"><?php echo htmlspecialchars(substr($especialidad['descripcion'], 0, 60)); ?>...</p>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5" data-aos="fade-up">
                <a href="medicos/" class="btn-primary-modern">
                    <span>Ver Todas las Especialidades</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </section>
        <?php endif; ?>

        <!-- Instituciones Section -->
        <?php if (!empty($instituciones)): ?>
        <section class="institutions-section">
            <div class="section-header" data-aos="fade-up">
                <span class="section-badge">Instituciones de Confianza</span>
                <h2 class="section-title">Clínicas y Hospitales Asociados</h2>
                <p class="section-subtitle">Las mejores instituciones médicas al alcance de tu mano</p>
            </div>

            <div class="doctors-carousel">
                <div class="swiper institutions-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach (array_slice($instituciones, 0, 10) as $institucion): ?>
                        <div class="swiper-slide">
                            <div class="institution-card" data-aos="zoom-in">
                                <div class="institution-image-container">
                                    <?php if (!empty($institucion['logo'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>"
                                             class="institution-logo"
                                             alt="<?php echo htmlspecialchars($institucion['nombre']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-hospital fa-4x" style="color: white; opacity: 0.7;"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="institution-info">
                                    <h3 class="institution-name"><?php echo htmlspecialchars($institucion['nombre']); ?></h3>
                                    <p class="institution-type">
                                        <i class="fas fa-building"></i>
                                        <?php echo htmlspecialchars($institucion['tipo'] ?? 'Institución Médica'); ?>
                                    </p>
                                    <?php if (!empty($institucion['ciudad'])): ?>
                                    <p class="institution-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($institucion['ciudad']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <a href="instituciones/institucion.php?id=<?php echo $institucion['id']; ?>" class="institution-btn">
                                        Ver Información
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Controles -->
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-pagination"></div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Noticias Section -->
        <?php if (!empty($noticias)): ?>
        <section class="news-section">
            <div class="section-header" data-aos="fade-up">
                <span class="section-badge">Mantente Informado</span>
                <h2 class="section-title">Últimas Noticias Médicas</h2>
                <p class="section-subtitle">Contenido actualizado para tu bienestar y salud</p>
            </div>

            <div class="news-grid">
                <?php foreach (array_slice($noticias, 0, 6) as $index => $noticia): ?>
                <div class="news-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="news-image-container">
                        <?php if (!empty($noticia['imagen_principal'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_principal']); ?>"
                                 class="news-image"
                                 alt="<?php echo htmlspecialchars($noticia['titulo']); ?>">
                        <?php else: ?>
                            <div class="news-image" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-newspaper fa-4x" style="color: white; opacity: 0.5;"></i>
                            </div>
                        <?php endif; ?>
                        <span class="news-category">
                            <?php echo htmlspecialchars($noticia['categoria'] ?? 'Salud'); ?>
                        </span>
                    </div>

                    <div class="news-content">
                        <h3 class="news-title"><?php echo htmlspecialchars($noticia['titulo']); ?></h3>
                        <p class="news-excerpt">
                            <?php echo htmlspecialchars(substr(strip_tags($noticia['contenido']), 0, 120)); ?>...
                        </p>
                        <div class="news-meta">
                            <span class="news-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('d M Y', strtotime($noticia['fecha_publicacion'])); ?>
                            </span>
                            <a href="revista/noticia.php?id=<?php echo $noticia['id']; ?>" class="news-read-more">
                                Leer más
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5" data-aos="fade-up">
                <a href="revista/" class="btn-primary-modern">
                    <span>Ver Todas las Noticias</span>
                    <i class="fas fa-newspaper"></i>
                </a>
            </div>
        </section>
        <?php endif; ?>

        <!-- CTA Final Section -->
        <section class="cta-section">
            <div class="cta-content" data-aos="zoom-in">
                <h2 class="cta-title">¿Listo para cuidar tu salud?</h2>
                <p class="cta-subtitle">
                    Únete a miles de personas que ya confían en Doctor Frontera para encontrar los mejores profesionales de la salud.
                </p>
                <div class="cta-buttons">
                    <a href="auth/register.php" class="btn-primary-modern">
                        <span>Crear Cuenta Gratis</span>
                        <i class="fas fa-user-plus"></i>
                    </a>
                    <a href="medicos/" class="btn-secondary-modern">
                        <span>Explorar Médicos</span>
                        <i class="fas fa-search"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>

    <script>
        // Inicializar AOS
        AOS.init({
            duration: 1000,
            once: true,
            easing: 'ease-out-cubic'
        });

        // Particles.js config - Azul
        particlesJS('particles-js', {
            particles: {
                number: { value: 80, density: { enable: true, value_area: 800 } },
                color: { value: '#ffffff' },
                shape: { type: 'circle' },
                opacity: { value: 0.6, random: true },
                size: { value: 3, random: true },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: '#ffffff',
                    opacity: 0.5,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 2,
                    direction: 'none',
                    random: false,
                    straight: false,
                    out_mode: 'out',
                    bounce: false
                }
            },
            interactivity: {
                detect_on: 'canvas',
                events: {
                    onhover: { enable: true, mode: 'grab' },
                    onclick: { enable: true, mode: 'push' },
                    resize: true
                },
                modes: {
                    grab: {
                        distance: 140,
                        line_linked: { opacity: 1 }
                    },
                    push: { particles_nb: 4 }
                }
            },
            retina_detect: true
        });

        // Navbar scroll effect
        const navbar = document.querySelector('.modern-navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Doctors Swiper
        new Swiper('.doctors-swiper', {
            slidesPerView: 1,
            spaceBetween: 30,
            loop: true,
            autoplay: {
                delay: 3000,
                disableOnInteraction: false
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev'
            },
            breakpoints: {
                640: { slidesPerView: 2 },
                768: { slidesPerView: 3 },
                1024: { slidesPerView: 4 }
            }
        });

        // Institutions Swiper
        new Swiper('.institutions-swiper', {
            slidesPerView: 1,
            spaceBetween: 30,
            loop: true,
            autoplay: {
                delay: 3500,
                disableOnInteraction: false
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev'
            },
            breakpoints: {
                640: { slidesPerView: 2 },
                768: { slidesPerView: 3 },
                1024: { slidesPerView: 4 }
            }
        });

        // GSAP Animations
        gsap.registerPlugin(ScrollTrigger);

        // Parallax effect for hero
        gsap.to('.hero-visual', {
            y: 100,
            scrollTrigger: {
                trigger: '.hero-section',
                start: 'top top',
                end: 'bottom top',
                scrub: true
            }
        });

        // Counter animation for stats
        const counters = document.querySelectorAll('.stat-number');
        counters.forEach(counter => {
            const target = parseInt(counter.getAttribute('data-target'));
            const duration = 2000;
            const increment = target / (duration / 16);
            let current = 0;

            const updateCounter = () => {
                current += increment;
                if (current < target) {
                    counter.textContent = Math.floor(current) + '+';
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.textContent = target + '+';
                }
            };

            ScrollTrigger.create({
                trigger: counter,
                start: 'top 80%',
                once: true,
                onEnter: updateCounter
            });
        });
    </script>
</body>
</html>
