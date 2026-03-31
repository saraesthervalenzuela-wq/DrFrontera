<?php
/**
 * Header Universal - Doctor Frontera
 * Header unificado para todas las páginas del sitio
 * Basado en el header de index.php (landing page)
 */

// Asegurar que las funciones estén disponibles
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/functions.php';
}
?>
<style>
    /* ============================================
       ESTILOS GLOBALES PARA RESPONSIVIDAD MÓVIL
       Asegurar ancho completo en todas las páginas
       ============================================ */
    @media (max-width: 991px) {
        html, body {
            overflow-x: clip !important;
            width: 100% !important;
            max-width: 100vw !important;
            box-sizing: border-box !important;
        }
        
        * {
            box-sizing: border-box;
        }
        
        .container,
        .container-fluid {
            width: 100% !important;
            max-width: 100% !important;
            padding-left: 15px !important;
            padding-right: 15px !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        
        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
            width: 100% !important;
        }
        
        [class*="col-"] {
            padding-left: 10px !important;
            padding-right: 10px !important;
        }
        
        /* Asegurar que las secciones no se salgan */
        section,
        header,
        footer,
        main {
            width: 100% !important;
            max-width: 100vw !important;
            overflow-x: clip !important;
        }
        
        /* Prevenir scroll horizontal */
        body {
            position: relative !important;
        }
    }
    
    /* Header Navigation - Estilos Universales */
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

    /* ============================================
       NAVBAR MÓVIL - DISEÑO MODERNO Y ELEGANTE
       ============================================ */
    
    /* Overlay elegante con blur */
    .mobile-menu-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(0, 0, 0, 0.4) 0%, rgba(0, 0, 0, 0.6) 100%);
        z-index: 1055;
        opacity: 0;
        transition: opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }

    .mobile-menu-overlay.show {
        display: block;
        opacity: 1;
        /* Mantener el overlay fijo incluso con scroll */
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        z-index: 1055 !important;
    }

    /* Asegurar que el overlay se mantenga fijo cuando el body hace scroll */
    body.menu-open .mobile-menu-overlay.show {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
    }

    @media (max-width: 991px) {
        .navbar {
            padding: 0 !important;
            height: 60px !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: sticky !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 1060 !important;
            background-color: white !important;
            width: 100% !important;
        }

        /* Asegurar que el navbar se mantenga fijo incluso cuando hay scroll */
        body:not(.menu-open) .navbar,
        body.menu-open .navbar {
            position: sticky !important;
            top: 0 !important;
        }

        .navbar-logo {
            position: relative;
            left: auto;
            top: auto;
            transform: none;
            height: 42px;
            margin: 0;
            display: block;
            max-width: 180px;
            width: auto;
        }

        .navbar-brand {
            justify-content: flex-start;
            width: auto;
            flex: 1 1 auto;
            padding: 0.2rem 0;
            margin-right: 0.5rem;
        }

        .navbar .container {
            padding: 0 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: nowrap;
            height: 100%;
        }

        .navbar-toggler {
            padding: 0.5rem 0.75rem;
            font-size: 1.2rem;
            border: 2px solid rgba(52, 152, 219, 0.2);
            border-radius: 10px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            flex-shrink: 0;
            order: 2;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1051;
            position: relative;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.15);
        }

        /* Ocultar elementos del navbar original cuando el menú lateral está abierto */
        body.menu-open .navbar {
            background-color: transparent !important;
            box-shadow: none !important;
            pointer-events: none !important;
        }
        
        body.menu-open .navbar-collapse {
            pointer-events: auto !important;
        }

        body.menu-open .navbar-brand,
        body.menu-open .navbar-toggler {
            opacity: 0 !important;
            visibility: hidden !important;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        .navbar-toggler:focus {
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.3);
            outline: none;
        }

        .navbar-toggler:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-color: rgba(52, 152, 219, 0.4);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.25);
        }

        .navbar-toggler:active {
            transform: translateY(0);
        }

        /* Menú lateral moderno (Drawer izquierdo) */
        .navbar-collapse {
            position: fixed !important;
            top: 0 !important;
            left: -100% !important;
            bottom: 0 !important;
            width: 85vw !important;
            max-width: 400px !important;
            height: 100vh !important;
            height: 100dvh !important;
            max-height: 100dvh !important;
            margin: 0 !important;
            padding: 0 !important;
            background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 100%) !important;
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15) !important;
            border-right: 1px solid rgba(52, 152, 219, 0.1) !important;
            overflow-y: auto !important; /* Permitir scroll nativo */
            overflow-x: hidden !important;
            -webkit-overflow-scrolling: touch !important; /* Scroll suave en iOS */
            z-index: 1060 !important;
            display: block !important; 
            box-sizing: border-box !important;
            transition: left 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94) !important;
            /* Optimización de renderizado */
            will-change: left;
            transform: translateZ(0); 
        }

        .navbar-collapse.show {
            left: 0 !important;
        }
        
        /* Contenedor extra superior para espaciar e incluir botón de cierre X */
        .mobile-menu-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            background: #ffffff;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .mobile-menu-header-logo {
            height: 35px;
            width: auto;
        }
        
        .mobile-menu-close {
            background: transparent;
            border: none;
            color: #333;
            font-size: 1.75rem;
            line-height: 1;
            padding: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s ease, transform 0.3s ease;
            width: 32px;
            height: 32px;
            border-radius: 50%;
        }
        
        .mobile-menu-close:hover {
            color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
            transform: rotate(90deg);
        }

        /* Bloquear overscroll del menú en iOS */
        .navbar-collapse {
            overscroll-behavior: none !important;
        }

        .navbar-nav {
            padding: 0;
            margin: 0;
            width: 100%;
            box-sizing: border-box;
            position: relative;
            display: block;
            padding-bottom: 2rem; /* Espacio extra al fondo de los menús */
        }

        /* Scrollbar personalizado elegante */
        .navbar-nav::-webkit-scrollbar {
            width: 4px;
        }

        .navbar-nav::-webkit-scrollbar-track {
            background: transparent;
        }

        .navbar-nav::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, rgba(52, 152, 219, 0.4) 0%, rgba(52, 152, 219, 0.6) 100%);
            border-radius: 10px;
        }

        .navbar-nav::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, rgba(52, 152, 219, 0.6) 0%, rgba(52, 152, 219, 0.8) 100%);
        }

        .navbar-nav .nav-item {
            margin: 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            /* Aumentar espacio entre items */
            margin-bottom: 2px;
        }

        .navbar-nav .nav-item:last-child {
            border-bottom: none;
        }

        /* Items del menú principal - diseño moderno */
        .navbar-nav .nav-link {
            padding: 1.25rem 1.5rem !important;
            font-size: 1rem;
            font-weight: 500;
            color: #2c3e50 !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            border-radius: 0;
            min-height: 56px;
        }

        /* Iconos para items del menú - posicionamiento mejorado */
        .navbar-nav .nav-link:not(.dropdown-toggle) {
            padding-left: 2.75rem !important; /* Espacio para el circulito - aumentado */
        }

        .navbar-nav .nav-link:not(.dropdown-toggle)::before {
            content: '';
            position: absolute;
            left: 1.5rem;
            top: 50%;
            transform: translateY(-50%) scale(0);
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: var(--secondary-color);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1;
            pointer-events: none; /* Evitar que interfiera con clics */
        }

        .navbar-nav .nav-link:not(.dropdown-toggle):hover::before,
        .navbar-nav .nav-link:not(.dropdown-toggle).active::before {
            opacity: 1;
            transform: translateY(-50%) scale(1);
        }

        /* Asegurar que el texto no se superponga con el circulito */
        .navbar-nav .nav-link:not(.dropdown-toggle) {
            text-indent: 0; /* Resetear cualquier indentación */
        }

        .navbar-nav .nav-link:not(.dropdown-toggle):hover {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.1) 0%, rgba(52, 152, 219, 0.05) 100%);
            color: var(--secondary-color) !important;
            padding-left: 2.75rem !important; /* Mantener el mismo padding aumentado */
        }

        .navbar-nav .nav-link:not(.dropdown-toggle).active {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.15) 0%, rgba(52, 152, 219, 0.08) 100%);
            color: var(--secondary-color) !important;
            font-weight: 600;
            border-left: 5px solid var(--secondary-color);
            box-shadow: inset 0 0 15px rgba(52, 152, 219, 0.08);
            padding-left: 2.75rem !important; /* Mantener el mismo padding aumentado */
        }

        /* Dropdown toggles - diseño mejorado */
        .navbar-nav .nav-item.dropdown {
            display: block;
            position: relative;
        }

        .navbar-nav .nav-item.dropdown .nav-link {
            position: relative;
            z-index: 2;
            background-color: transparent;
            padding-left: 1.75rem !important; /* Padding aumentado para dropdowns */
            padding-right: 2rem !important; /* Espacio para la flecha */
        }

        /* Asegurar que el item padre no se mueva cuando se abre el dropdown */
        .navbar-nav .nav-item.dropdown .nav-link {
            position: relative;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            transform: none !important;
            will-change: auto;
            margin: 0 !important;
            padding: 1.25rem 1.5rem !important;
        }

        /* Asegurar que el item padre mantenga su posición cuando el dropdown está abierto */
        .navbar-nav .nav-item.dropdown.show .nav-link {
            position: relative !important;
            top: 0 !important;
            left: 0 !important;
            transform: none !important;
            margin: 0 !important;
            padding: 1.25rem 1.5rem !important;
        }

        /* Flecha para dropdowns - diseño moderno */
        .navbar-nav .nav-link.dropdown-toggle::after {
            content: '';
            position: absolute;
            right: 1.5rem;
            top: 50%;
            transform: translateY(-50%) rotate(0deg);
            width: 8px;
            height: 8px;
            border-right: 2px solid #6c757d;
            border-bottom: 2px solid #6c757d;
            border-top: none;
            border-left: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transform-origin: center;
        }

        .navbar-nav .nav-link.dropdown-toggle[aria-expanded="true"]::after,
        .navbar-nav .dropdown.show .nav-link.dropdown-toggle::after {
            transform: translateY(-50%) rotate(45deg);
            border-color: var(--secondary-color);
        }



        /* Botón de iniciar sesión como item del menú en móviles */
        .btn-login-mobile-item {
            padding: 1.5rem 1.75rem !important;
            font-size: 1.1rem !important;
            font-weight: 600 !important;
            border-radius: 12px !important; /* Bordes redondeados */
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%) !important;
            color: white !important;
            text-decoration: none;
            display: flex !important;
            align-items: center;
            justify-content: flex-start;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
            margin: 0.75rem 1.5rem 0.5rem 1.5rem; /* Márgenes para los bordes redondeados */
            border-top: none; /* Eliminar borde superior ya que tiene bordes redondeados */
            min-height: 64px;
        }

        .btn-login-mobile-item:hover {
            background: linear-gradient(135deg, #2980b9 0%, #1a252f 100%) !important;
            color: white !important;
            transform: translateX(5px);
            box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.15);
        }

        .btn-login-mobile-item:active {
            transform: translateX(3px);
        }

        .btn-login-mobile-item i {
            font-size: 1.1rem;
            margin-right: 0.75rem;
        }
    }

    @media (max-width: 576px) {
        .navbar {
            min-height: 52px;
            padding: 0.35rem 0;
        }

        .navbar-logo {
            height: 38px;
            max-width: 150px;
        }

        .navbar .container {
            padding: 0 10px;
        }

        .navbar-toggler {
            padding: 0.3rem 0.6rem;
            font-size: 1rem;
        }

        /* Ajustar ancho del menú en pantallas pequeñas */
        .navbar-collapse {
            width: 90vw !important;
            max-width: 90vw !important;
        }
    }

    @media (max-width: 480px) {
        .navbar {
            min-height: 48px;
            padding: 0.3rem 0;
        }

        .navbar-logo {
            height: 34px;
            max-width: 130px;
        }

        .navbar .container {
            padding: 0 8px;
        }

        .navbar-toggler {
            padding: 0.25rem 0.5rem;
            font-size: 0.95rem;
        }

        /* Ajustar ancho del menú en pantallas muy pequeñas */
        .navbar-collapse {
            width: 90vw !important;
            max-width: 90vw !important;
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
    /* Solo aplicar en desktop */
    @media (min-width: 992px) {
    .navbar-collapse {
        flex-grow: 1;
        justify-content: flex-end;
        }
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
        margin: 0;
        margin-top: -2px; /* Área de tolerancia para el mouse */
        padding-top: 7px; /* Espacio extra arriba */
        font-size: 0.875rem;
        color: #212529;
        text-align: left;
        list-style: none;
        background-color: #fff;
        background-clip: padding-box;
        border: 1px solid rgba(0,0,0,.15);
        border-radius: 8px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        opacity: 0;
        transform: translateY(-10px) scale(0.95);
        transition: opacity 0.3s ease, transform 0.3s ease, visibility 0.3s ease;
        visibility: hidden;
        pointer-events: none;
    }

    /* Pseudo-elemento para crear área de "puente" entre botón y menú en desktop */
    @media (min-width: 992px) {
        .dropdown::before {
            content: '';
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            height: 8px; /* Área invisible que mantiene el hover activo */
            z-index: 999998;
            pointer-events: auto;
        }
    }

    /* Mostrar dropdown al hacer hover */
    .dropdown:hover .dropdown-menu,
    .dropdown.show .dropdown-menu {
        display: block !important;
        opacity: 1;
        transform: translateY(0) scale(1);
        visibility: visible;
        pointer-events: auto;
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
        transition: all 0.25s ease;
        position: relative;
        transform: translateX(0);
    }

    .dropdown-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background-color: var(--secondary-color);
        transform: scaleY(0);
        transition: transform 0.25s ease;
    }

    .dropdown-item:hover,
    .dropdown-item:focus {
        color: #1e2125;
        transform: translateX(5px);
        background-color: rgba(52, 152, 219, 0.08);
        padding-left: 1.3rem;
    }

    .dropdown-item:hover::before,
    .dropdown-item:focus::before {
        transform: scaleY(1);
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
        /* Dropdowns en móviles - diseño premium */
        .dropdown-menu {
            position: relative !important;
            float: none;
            width: 100%;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            background: linear-gradient(180deg, rgba(52, 152, 219, 0.08) 0%, rgba(248, 249, 250, 0.95) 100%) !important;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), 
                        padding 0.5s cubic-bezier(0.34, 1.56, 0.64, 1),
                        opacity 0.4s ease 0.1s,
                        margin 0.3s ease;
            display: block !important;
            opacity: 0;
            visibility: hidden;
            border-left: 4px solid transparent;
            will-change: max-height, padding, opacity;
            transform: none !important;
        }

        .dropdown.show .dropdown-menu {
            max-height: 1200px !important; /* Suficiente para el contenido, permite transición CSS nativa */
            padding: 0.75rem 0 1rem 0 !important; /* Aumentado el padding vertical */
            border-left: 5px solid var(--secondary-color) !important; /* Borde más grueso */
            margin-left: 1.5rem !important; /* Más margen izquierdo */
            margin-top: 0 !important;
            margin-bottom: 0.75rem !important; /* Más margen inferior */
            opacity: 1 !important;
            visibility: visible !important;
            box-shadow: inset 6px 0 12px rgba(52, 152, 219, 0.12),
                        inset 0 2px 8px rgba(52, 152, 219, 0.08);
            transform: none !important;
            position: relative !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
        }

        /* Asegurar que el item padre mantenga su posición cuando el dropdown está abierto */
        .navbar-nav .nav-item.dropdown.show {
            position: relative;
        }

        .navbar-nav .nav-item.dropdown.show .nav-link {
            position: relative !important;
            top: 0 !important;
            left: 0 !important;
            transform: none !important;
            margin: 0 !important;
            padding: 1.25rem 1.5rem !important;
        }

        /* Asegurar que el dropdown se despliegue debajo del item padre sin moverlo */
        .navbar-nav .nav-item.dropdown .dropdown-menu {
            position: relative !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            transform: none !important;
            margin-top: 0 !important;
        }

        
        .dropdown-item {
            padding: 1.25rem 1.75rem 1.25rem 3.25rem !important; /* Padding aumentado */
            color: #495057 !important;
            font-size: 1rem; /* Tamaño de fuente aumentado */
            font-weight: 400;
            border-bottom: 1px solid rgba(0, 0, 0, 0.03);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            display: flex;
            align-items: center;
            line-height: 1.6; /* Line-height aumentado para mejor legibilidad */
            min-height: 52px; /* Altura mínima para mejor área de toque */
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        /* Icono de bullet para items del dropdown */
        .dropdown-item::before {
            content: '●';
            position: absolute;
            left: 2rem; /* Posición ajustada */
            color: var(--secondary-color);
            opacity: 0;
            transform: scale(0);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 0.6rem; /* Tamaño aumentado */
            font-weight: 300;
        }

        /* Barra lateral animada */
        .dropdown-item::after {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.18) 0%, rgba(52, 152, 219, 0.08) 100%);
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 0;
        }

        .dropdown-item > * {
            position: relative;
            z-index: 1;
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.15) 0%, rgba(52, 152, 219, 0.08) 100%) !important;
            color: var(--secondary-color) !important;
            padding-left: 3.5rem !important; /* Padding aumentado en hover */
            transform: translateX(3px);
        }

        .dropdown-item:hover::before,
        .dropdown-item:focus::before {
            opacity: 1;
            transform: scale(1);
        }

        .dropdown-item:hover::after,
        .dropdown-item:focus::after {
            width: 5px;
        }

        /* Separador elegante */
        .dropdown-divider {
            margin: 0.75rem 1.5rem;
            border-top: 1px solid rgba(52, 152, 219, 0.15);
            height: 0;
            opacity: 0.8;
            position: relative;
        }

        .dropdown-divider::before {
            content: '';
            position: absolute;
            left: 50%;
            top: -1px;
            transform: translateX(-50%);
            width: 40px;
            height: 2px;
            background: linear-gradient(90deg, transparent 0%, var(--secondary-color) 50%, transparent 100%);
            opacity: 0.5;
        }

        /* Estilo para items desactivados (gris e inaccesible) */
        .dropdown-item.disabled, 
        .dropdown-item[disabled] {
            color: #adb5bd !important;
            background: transparent !important;
            cursor: not-allowed !important;
            pointer-events: none !important;
            text-decoration: none;
            opacity: 0.6;
        }

        .dropdown-item.disabled::before,
        .dropdown-item.disabled::after {
            display: none !important;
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
</style>

<!-- Overlay para móviles -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="/index.php">
            <img src="/logo.png" alt="Doctor Frontera" class="navbar-logo">
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Encabezado del menú lateral (solo móvil) -->
            <div class="mobile-menu-header d-lg-none">
                <img src="/logo.png" alt="Doctor Frontera" class="mobile-menu-header-logo">
                <button class="mobile-menu-close" type="button" aria-label="Cerrar menú">
                    <span>&times;</span>
                </button>
            </div>
            
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php' && empty($_SERVER['REQUEST_URI']) || strpos($_SERVER['REQUEST_URI'], '/index.php') !== false || $_SERVER['REQUEST_URI'] == '/') ? 'active' : ''; ?>" href="/index.php">Inicio</a>
                </li>
                
                <!-- Médicos & Especialidades -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo (strpos($_SERVER['REQUEST_URI'], '/medicos/') !== false || strpos($_SERVER['REQUEST_URI'], '/enfermeria/') !== false) ? 'active' : ''; ?>" href="#" id="medicosDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Médicos & Especialidades
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="medicosDropdown">
                        <li><a class="dropdown-item" href="/medicos/">Especialistas</a></li>
                        <li><a class="dropdown-item disabled" href="#">Cirujanos Certificados</a></li>
                        <li><a class="dropdown-item" href="/enfermeria/">Servicios de Enfermería</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/auth/register.php">Regístrate Gratis</a></li>
                    </ul>
                </li>

                <!-- Instituciones -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo (strpos($_SERVER['REQUEST_URI'], '/instituciones/') !== false) ? 'active' : ''; ?>" href="#" id="institucionesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Instituciones
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="institucionesDropdown">
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Hospital&ciudad=&search=">Hospitales</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Clínica&ciudad=&search=">Clínicas</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Quirofanos&ciudad=&search=">Quirófanos</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Laboratorio&ciudad=&search=">Laboratorios</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Farmacia&ciudad=&search=">Farmacias</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Medical+Spa&ciudad=&search=">Medical Spa</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Casas+de+recuperacion&ciudad=&search=">Casas de Recuperación</a></li>
                        <li><a class="dropdown-item" href="/instituciones/?tipo=Hotel&ciudad=&search=">Hoteles</a></li>
                    </ul>
                </li>

                <!-- Servicios -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo (strpos($_SERVER['REQUEST_URI'], '/revista/') !== false || strpos($_SERVER['REQUEST_URI'], '/plataforma-digital/') !== false || strpos($_SERVER['REQUEST_URI'], '/vacunamex/') !== false || strpos($_SERVER['REQUEST_URI'], 'cuponera.php') !== false || strpos($_SERVER['REQUEST_URI'], '/agentes-ia/') !== false) ? 'active' : ''; ?>" href="#" id="serviciosDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Servicios
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="serviciosDropdown">
                        <li><a class="dropdown-item" href="/revista/">Revista Impresa</a></li>
                        <li><a class="dropdown-item" href="/plataforma-digital/">Plataforma Digital</a></li>
                        <li><a class="dropdown-item" href="/vacunamex/">Plataforma Vacunamex</a></li>
                        <li><a class="dropdown-item" href="/cuponera.php">Cupones de la salud</a></li>
                        <li><a class="dropdown-item" href="/agentes-ia/">Agentes IA</a></li>
                    </ul>
                </li>

                <!-- Doctor TV -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo (strpos($_SERVER['REQUEST_URI'], '/podcast/') !== false) ? 'active' : ''; ?>" href="#" id="doctorTvDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Doctor TV
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="doctorTvDropdown">
                        <li><a class="dropdown-item" href="https://www.youtube.com/@doctorfrontera/videos" target="_blank">YouTube</a></li>
                        <li><a class="dropdown-item" href="https://www.facebook.com/DoctorFrontera" target="_blank">Facebook</a></li>
                        <li><a class="dropdown-item disabled" href="#">PodCast</a></li>
                        <li><a class="dropdown-item disabled" href="#">Consultorio 7 PodCast</a></li>
                        <li><a class="dropdown-item" href="https://www.instagram.com/doctorfrontera/">Instagram</a></li>
                    </ul>
                </li>

                <!-- Conócenos -->
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/conocenos/') !== false) ? 'active' : ''; ?>" href="/conocenos/">Conócenos</a>
                </li>
                
                <!-- Botón de Iniciar Sesión en móviles (después de Conócenos) -->
                <?php if (!isLoggedIn()): ?>
                <li class="nav-item d-lg-none">
                    <a class="nav-link btn-login-mobile-item" href="/auth/login.php">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Iniciar Sesión
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            
            <!-- User Menu (moved to far right) -->
            <ul class="navbar-nav">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php 
                            $currentUser = getCurrentUser();
                            if (!empty($currentUser['foto_perfil'])): 
                            ?>
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($currentUser['foto_perfil']); ?>" 
                                     class="rounded-circle me-1" width="20" height="20" alt="Avatar">
                            <?php endif; ?>
                            <?php echo htmlspecialchars($currentUser['nombre']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="/mi-perfil.php">Mi Perfil</a></li>
                            <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="/admin/">Panel Admin</a></li>
                            <?php endif; ?>
                            <?php if (isMedico()): ?>
                            <li><a class="dropdown-item" href="#social-medic">Social Medic</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/auth/logout.php">Cerrar Sesión</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <!-- Botón de Iniciar Sesión para escritorio -->
                    <li class="nav-item d-none d-lg-block">
                        <a class="nav-link" href="/auth/login.php">Iniciar Sesión</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Enlace al JS externo del menú -->
<script src="/assets/js/navbar.js"></script>

