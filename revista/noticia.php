<?php
/**
 * Página Individual de Noticia - Doctor Frontera
 * Muestra el contenido completo de un artículo con comentarios y relacionados
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Obtener slug de la noticia
$slug = $_GET['slug'] ?? '';
$noticiaId = $_GET['id'] ?? null; // Fallback por ID si no hay slug

if (empty($slug) && empty($noticiaId)) {
    header('Location: index.php');
    exit;
}

$db = getDB();

// Obtener la noticia
if ($slug) {
    $noticia = $db->selectOne(
        "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color, c.id as categoria_id,
                u.nombre as autor_nombre, u.apellido as autor_apellido, u.foto_perfil as autor_foto,
                u.email as autor_email
         FROM noticias n 
         LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
         LEFT JOIN usuarios u ON n.autor_id = u.id 
         WHERE n.slug = ? AND n.estado = 'publicado'",
        [$slug]
    );
} else {
    $noticia = $db->selectOne(
        "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color, c.id as categoria_id,
                u.nombre as autor_nombre, u.apellido as autor_apellido, u.foto_perfil as autor_foto,
                u.email as autor_email
         FROM noticias n 
         LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
         LEFT JOIN usuarios u ON n.autor_id = u.id 
         WHERE n.id = ? AND n.estado = 'publicado'",
        [$noticiaId]
    );
}

if (!$noticia) {
    header('HTTP/1.0 404 Not Found');
    include '../404.php';
    exit;
}

// Incrementar contador de visitas
$db->execute("UPDATE noticias SET visitas = visitas + 1 WHERE id = ?", [$noticia['id']]);
$noticia['visitas']++; // Actualizar el valor local

// Obtener artículos relacionados
$articulosRelacionados = [];
if ($noticia['categoria_id']) {
    $articulosRelacionados = $db->select(
        "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color
         FROM noticias n 
         LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
         WHERE n.categoria_id = ? AND n.id != ? AND n.estado = 'publicado'
         ORDER BY n.fecha_publicacion DESC 
         LIMIT 4",
        [$noticia['categoria_id'], $noticia['id']]
    );
}

// Si no hay suficientes relacionados, completar con otros artículos
if (count($articulosRelacionados) < 4) {
    $idsExistentes = array_column($articulosRelacionados, 'id');
    $idsExistentes[] = $noticia['id'];
    $placeholders = str_repeat('?,', count($idsExistentes));
    $placeholders = rtrim($placeholders, ',');
    
    $adicionales = $db->select(
        "SELECT n.*, c.nombre as categoria_nombre, c.color as categoria_color
         FROM noticias n 
         LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
         WHERE n.id NOT IN ($placeholders) AND n.estado = 'publicado'
         ORDER BY n.visitas DESC, n.fecha_publicacion DESC 
         LIMIT ?",
        array_merge($idsExistentes, [4 - count($articulosRelacionados)])
    );
    
    $articulosRelacionados = array_merge($articulosRelacionados, $adicionales);
}

// Obtener navegación anterior/siguiente
$anterior = $db->selectOne(
    "SELECT id, titulo, slug FROM noticias 
     WHERE fecha_publicacion < ? AND estado = 'publicado' 
     ORDER BY fecha_publicacion DESC LIMIT 1",
    [$noticia['fecha_publicacion']]
);

$siguiente = $db->selectOne(
    "SELECT id, titulo, slug FROM noticias 
     WHERE fecha_publicacion > ? AND estado = 'publicado' 
     ORDER BY fecha_publicacion ASC LIMIT 1",
    [$noticia['fecha_publicacion']]
);

// Obtener comentarios (placeholder para futura implementación)
$comentarios = []; // En Fase 3 posterior implementaremos el sistema de comentarios

// Meta datos para SEO
$pageTitle = !empty($noticia['meta_title']) ? $noticia['meta_title'] : $noticia['titulo'];
$metaDescription = !empty($noticia['meta_description']) ? $noticia['meta_description'] : 
                   (!empty($noticia['resumen']) ? $noticia['resumen'] : substr(strip_tags($noticia['contenido']), 0, 160));
$metaImage = !empty($noticia['imagen_destacada']) ? SITE_URL . UPLOAD_URL . $noticia['imagen_destacada'] : '';

// Structured data para SEO
$structuredData = [
    "@context" => "https://schema.org",
    "@type" => "Article",
    "headline" => $noticia['titulo'],
    "description" => $metaDescription,
    "image" => $metaImage,
    "author" => [
        "@type" => "Person",
        "name" => $noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']
    ],
    "publisher" => [
        "@type" => "Organization",
        "name" => SITE_NAME,
        "logo" => [
            "@type" => "ImageObject",
            "url" => SITE_URL . "/assets/images/logo.png"
        ]
    ],
    "datePublished" => date('c', strtotime($noticia['fecha_publicacion'])),
    "dateModified" => !empty($noticia['updated_at']) ? date('c', strtotime($noticia['updated_at'])) : date('c', strtotime($noticia['fecha_publicacion']))
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle) . ' - ' . SITE_NAME; ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?php echo SITE_URL . '/revista/noticia.php?slug=' . urlencode($noticia['slug']); ?>">
    <?php if ($metaImage): ?>
    <meta property="og:image" content="<?php echo $metaImage; ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <?php endif; ?>
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <?php if ($metaImage): ?>
    <meta name="twitter:image" content="<?php echo $metaImage; ?>">
    <?php endif; ?>
    
    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo SITE_URL . '/revista/noticia.php?slug=' . urlencode($noticia['slug']); ?>">
    
    <!-- Structured Data -->
    <script type="application/ld+json">
    <?php echo json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
    </script>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism.min.css" rel="stylesheet">
    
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
            line-height: 1.7;
            color: var(--text-color);
            background-color: #ffffff;
        }

        /* Article Header */
        .article-header {
            background: var(--gradient-primary);
            color: white;
            padding: 2rem 0;
            position: relative;
            overflow: hidden;
        }

        .article-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M20 20c0 11.046-8.954 20-20 20v20h40V20c-11.046 0-20-8.954-20-20z'/%3E%3C/g%3E%3C/svg%3E") repeat;
            opacity: 0.1;
        }

        .article-header .container {
            position: relative;
            z-index: 2;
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

        /* Article Content */
        .article-content {
            font-size: 1.1rem;
            line-height: 1.8;
        }

        .article-content h1, 
        .article-content h2, 
        .article-content h3, 
        .article-content h4, 
        .article-content h5, 
        .article-content h6 {
            color: var(--primary-color);
            font-weight: 600;
            margin: 2rem 0 1rem 0;
        }

        .article-content p {
            margin-bottom: 1.5rem;
            text-align: justify;
        }

        .article-content img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin: 2rem 0;
        }

        .article-content blockquote {
            border-left: 4px solid var(--secondary-color);
            background: var(--light-bg);
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 0 8px 8px 0;
            font-style: italic;
        }

        .article-content ul, 
        .article-content ol {
            padding-left: 2rem;
            margin-bottom: 1.5rem;
        }

        .article-content li {
            margin-bottom: 0.5rem;
        }

        /* Featured Image */
        .featured-image {
            width: 100%;
            max-height: 400px;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin: 2rem 0;
        }

        /* Article Meta */
        .article-meta {
            background: var(--light-bg);
            padding: 1.5rem;
            border-radius: 15px;
            margin: 2rem 0;
        }

        .author-info {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--secondary-color);
            margin-right: 1rem;
        }

        .author-details h6 {
            margin: 0;
            color: var(--primary-color);
            font-weight: 600;
        }

        .author-details small {
            color: #6c757d;
        }

        /* Social Sharing */
        .social-sharing {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin: 2rem 0;
            text-align: center;
        }

        .social-sharing h6 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .social-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            color: white;
            text-decoration: none;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }

        .social-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }

        .social-btn.facebook { background: #3b5998; }
        .social-btn.twitter { background: #1da1f2; }
        .social-btn.linkedin { background: #0077b5; }
        .social-btn.whatsapp { background: #25d366; }
        .social-btn.email { background: #6c757d; }

        /* Navigation */
        .article-navigation {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin: 2rem 0;
        }

        .nav-article {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-color);
            transition: all 0.3s ease;
            background: var(--light-bg);
        }

        .nav-article:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateX(5px);
        }

        .nav-article.next:hover {
            transform: translateX(-5px);
        }

        /* Related Articles */
        .related-article {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }

        .related-article:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .related-article img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }

        .related-article .card-body {
            padding: 1rem;
        }

        .related-article h6 {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .related-article h6 a {
            color: var(--text-color);
            text-decoration: none;
        }

        .related-article h6 a:hover {
            color: var(--secondary-color);
        }

        /* Comments Section */
        .comments-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin: 2rem 0;
        }

        .comments-section h5 {
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--secondary-color);
        }

        /* Sticky Sidebar */
        .sticky-sidebar {
            position: sticky;
            top: 2rem;
        }

        /* Reading Progress */
        .reading-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: var(--secondary-color);
            z-index: 9999;
            transition: width 0.1s ease;
        }

        /* Print Styles */
        @media print {
            .navbar, .social-sharing, .article-navigation, .related-articles, .comments-section {
                display: none !important;
            }
            
            .article-content {
                font-size: 12pt;
                line-height: 1.5;
            }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .article-content {
                font-size: 1rem;
            }
            
            .author-info {
                flex-direction: column;
                text-align: center;
            }
            
            .author-avatar {
                margin-right: 0;
                margin-bottom: 1rem;
            }
            
            .social-btn {
                margin: 0.25rem;
            }
        }

        /* Table of Contents */
        .table-of-contents {
            background: var(--light-bg);
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 2rem 0;
        }

        .table-of-contents h6 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .table-of-contents ul {
            list-style: none;
            padding-left: 0;
        }

        .table-of-contents ul li {
            margin-bottom: 0.5rem;
        }

        .table-of-contents ul li a {
            color: var(--secondary-color);
            text-decoration: none;
            font-size: 0.9rem;
        }

        .table-of-contents ul li a:hover {
            text-decoration: underline;
        }

        /* Loading Animation */
        .content-loading {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Comentarios styles */
        .comentario {
            transition: all 0.3s ease;
            border: 1px solid #e9ecef !important;
        }

        .comentario:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-color: #3498db !important;
        }

        .comentario-avatar, .respuesta-avatar {
            border: 2px solid #e9ecef;
            transition: border-color 0.3s ease;
        }

        .comentario:hover .comentario-avatar {
            border-color: #3498db;
        }

        .comentario-acciones .btn, .respuesta-acciones .btn {
            transition: all 0.3s ease;
            margin-left: 0.25rem;
        }

        .comentario-respuestas {
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .respuesta {
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        #comentarioForm textarea {
            resize: vertical;
            min-height: 100px;
            transition: all 0.3s ease;
        }

        #comentarioForm textarea:focus {
            min-height: 120px;
        }

        .comment-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        #respuesta-info {
            animation: slideDown 0.3s ease;
        }

        .like-count {
            font-weight: 600;
        }

        .btn-primary .like-count {
            color: white;
        }

        /* Dark Mode */
        .dark-mode {
            background-color: #1a1a1a !important;
            color: #e0e0e0 !important;
        }
        
        .dark-mode .article-content {
            color: #e0e0e0 !important;
        }
        
        .dark-mode .article-content h1,
        .dark-mode .article-content h2,
        .dark-mode .article-content h3,
        .dark-mode .article-content h4,
        .dark-mode .article-content h5,
        .dark-mode .article-content h6 {
            color: #ffffff !important;
        }
        
        .dark-mode .bg-white {
            background-color: #2d2d2d !important;
        }
        
        .dark-mode .bg-light {
            background-color: #404040 !important;
        }
        
        .dark-mode .text-dark {
            color: #e0e0e0 !important;
        }
        
        .dark-mode .border {
            border-color: #404040 !important;
        }
        
        .dark-mode .card {
            background-color: #2d2d2d !important;
            border-color: #404040 !important;
        }
        
        .dark-mode .navbar {
            background-color: #2d2d2d !important;
        }
        
        .dark-mode .custom-breadcrumb {
            background-color: #404040 !important;
        }

        /* Responsive comentarios */
        @media (max-width: 768px) {
            .comentario-acciones .btn, .respuesta-acciones .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
            }
            
            .comentario-avatar {
                width: 40px !important;
                height: 40px !important;
            }
            
            .respuesta-avatar {
                width: 30px !important;
                height: 30px !important;
            }
            
            .respuesta {
                margin-left: 1rem !important;
            }
        }
    </style>
</head>
<body>
    <!-- Reading Progress Bar -->
    <div class="reading-progress" id="readingProgress"></div>

    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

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
                    <li class="breadcrumb-item">
                        <a href="index.php">Revista</a>
                    </li>
                    <?php if (!empty($noticia['categoria_nombre'])): ?>
                    <li class="breadcrumb-item">
                        <a href="index.php?categoria=<?php echo $noticia['categoria_id']; ?>">
                            <?php echo htmlspecialchars($noticia['categoria_nombre']); ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <?php echo htmlspecialchars(substr($noticia['titulo'], 0, 50)) . '...'; ?>
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Article Header -->
    <header class="article-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <?php if (!empty($noticia['categoria_nombre'])): ?>
                    <span class="badge mb-3" style="background-color: <?php echo htmlspecialchars($noticia['categoria_color']); ?>; font-size: 0.9rem; padding: 0.5rem 1rem;">
                        <?php echo htmlspecialchars($noticia['categoria_nombre']); ?>
                    </span>
                    <?php endif; ?>
                    
                    <h1 class="display-5 fw-bold mb-3" data-aos="fade-up">
                        <?php echo htmlspecialchars($noticia['titulo']); ?>
                    </h1>
                    
                    <?php if (!empty($noticia['subtitulo'])): ?>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="200">
                        <?php echo htmlspecialchars($noticia['subtitulo']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <div class="article-meta-header" data-aos="fade-up" data-aos-delay="400">
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-4 text-white-50">
                            <span>
                                <i class="fas fa-user me-1"></i>
                                Por <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                            </span>
                            <span>
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo formatDate($noticia['fecha_publicacion'], 'd \d\e F \d\e Y'); ?>
                            </span>
                            <span>
                                <i class="fas fa-clock me-1"></i>
                                <?php echo ceil(str_word_count(strip_tags($noticia['contenido'])) / 200); ?> min de lectura
                            </span>
                            <span>
                                <i class="fas fa-eye me-1"></i>
                                <?php echo number_format($noticia['visitas']); ?> visitas
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container my-5">
        <div class="row">
            <!-- Article Content -->
            <div class="col-lg-8">
                <article class="article-main" data-aos="fade-up">
                    <!-- Featured Image -->
                    <?php if (!empty($noticia['imagen_destacada'])): ?>
                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                         class="featured-image" 
                         alt="<?php echo htmlspecialchars($noticia['titulo']); ?>">
                    <?php endif; ?>
                    
                    <!-- Article Content -->
                    <div class="article-content">
                        <?php echo $noticia['contenido']; ?>
                    </div>
                    
                    <!-- Article Tags/Keywords (if available) -->
                    <?php if (!empty($noticia['tags'])): ?>
                    <div class="article-tags mt-4">
                        <h6><i class="fas fa-tags me-2"></i>Etiquetas:</h6>
                        <?php 
                        $tags = explode(',', $noticia['tags']);
                        foreach ($tags as $tag): 
                        ?>
                        <span class="badge bg-light text-dark me-1 mb-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </article>

                <!-- Author Info -->
                <div class="article-meta" data-aos="fade-up" data-aos-delay="200">
                    <div class="author-info">
                        <?php if (!empty($noticia['autor_foto'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['autor_foto']); ?>" 
                                 class="author-avatar" 
                                 alt="<?php echo htmlspecialchars($noticia['autor_nombre']); ?>">
                        <?php else: ?>
                            <div class="author-avatar bg-secondary d-flex align-items-center justify-content-center">
                                <i class="fas fa-user text-white"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="author-details">
                            <h6>Dr. <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?></h6>
                            <small>Autor del artículo</small>
                        </div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-md-3">
                            <strong class="text-primary"><?php echo formatDate($noticia['fecha_publicacion'], 'd/m/Y'); ?></strong>
                            <br><small class="text-muted">Fecha de publicación</small>
                        </div>
                        <div class="col-md-3">
                            <strong class="text-success"><?php echo number_format($noticia['visitas']); ?></strong>
                            <br><small class="text-muted">Visualizaciones</small>
                        </div>
                        <div class="col-md-3">
                            <strong class="text-info"><?php echo ceil(str_word_count(strip_tags($noticia['contenido'])) / 200); ?> min</strong>
                            <br><small class="text-muted">Tiempo de lectura</small>
                        </div>
                        <div class="col-md-3">
                            <strong class="text-warning"><?php echo str_word_count(strip_tags($noticia['contenido'])); ?></strong>
                            <br><small class="text-muted">Palabras</small>
                        </div>
                    </div>
                </div>

                <!-- Social Sharing -->
                <div class="social-sharing" data-aos="fade-up" data-aos-delay="300">
                    <h6><i class="fas fa-share-alt me-2"></i>Compartir este artículo</h6>
                    <div class="social-buttons">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . '/revista/noticia.php?slug=' . $noticia['slug']); ?>" 
                           target="_blank" class="social-btn facebook" title="Compartir en Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($noticia['titulo']); ?>&url=<?php echo urlencode(SITE_URL . '/revista/noticia.php?slug=' . $noticia['slug']); ?>" 
                           target="_blank" class="social-btn twitter" title="Compartir en Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode(SITE_URL . '/revista/noticia.php?slug=' . $noticia['slug']); ?>" 
                           target="_blank" class="social-btn linkedin" title="Compartir en LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="https://wa.me/?text=<?php echo urlencode($noticia['titulo'] . ' - ' . SITE_URL . '/revista/noticia.php?slug=' . $noticia['slug']); ?>" 
                           target="_blank" class="social-btn whatsapp" title="Compartir en WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="mailto:?subject=<?php echo urlencode($noticia['titulo']); ?>&body=<?php echo urlencode('Te recomiendo leer este artículo: ' . SITE_URL . '/revista/noticia.php?slug=' . $noticia['slug']); ?>" 
                           class="social-btn email" title="Compartir por email">
                            <i class="fas fa-envelope"></i>
                        </a>
                        <button onclick="copyToClipboard()" class="social-btn" style="background: #6f42c1;" title="Copiar enlace">
                            <i class="fas fa-link"></i>
                        </button>
                    </div>
                </div>

                <!-- Article Navigation -->
                <?php if ($anterior || $siguiente): ?>
                <div class="article-navigation" data-aos="fade-up" data-aos-delay="400">
                    <h6 class="mb-3"><i class="fas fa-arrows-alt-h me-2"></i>Navegación de Artículos</h6>
                    <div class="row g-3">
                        <?php if ($anterior): ?>
                        <div class="col-md-6">
                            <a href="noticia.php?slug=<?php echo urlencode($anterior['slug']); ?>" class="nav-article">
                                <div class="me-3">
                                    <i class="fas fa-chevron-left fa-2x text-muted"></i>
                                </div>
                                <div>
                                    <small class="text-muted">Artículo anterior</small>
                                    <h6 class="mb-0"><?php echo htmlspecialchars(substr($anterior['titulo'], 0, 60) . '...'); ?></h6>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($siguiente): ?>
                        <div class="col-md-6">
                            <a href="noticia.php?slug=<?php echo urlencode($siguiente['slug']); ?>" class="nav-article next text-end">
                                <div>
                                    <small class="text-muted">Siguiente artículo</small>
                                    <h6 class="mb-0"><?php echo htmlspecialchars(substr($siguiente['titulo'], 0, 60) . '...'); ?></h6>
                                </div>
                                <div class="ms-3">
                                    <i class="fas fa-chevron-right fa-2x text-muted"></i>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Comments Section -->
                <div class="comments-section" data-aos="fade-up" data-aos-delay="500" id="comentarios">
                    <h5><i class="fas fa-comments me-2"></i>Comentarios <span id="comentarios-count">(Cargando...)</span></h5>
                    
                    <!-- Comment Form -->
                    <div class="comment-form mb-4">
                        <h6>Deja tu comentario</h6>
                        <form id="comentarioForm">
                            <input type="hidden" name="noticia_id" value="<?php echo $noticia['id']; ?>">
                            <input type="hidden" name="comentario_padre_id" id="comentario_padre_id" value="">
                            
                            <div id="respuesta-info" class="alert alert-info" style="display: none;">
                                <i class="fas fa-reply me-2"></i>
                                Respondiendo a <strong id="respuesta-nombre"></strong>
                                <button type="button" class="btn-close float-end" onclick="cancelarRespuesta()"></button>
                            </div>
                            
                            <div class="row mb-3">
                                <?php if (!isLoggedIn()): ?>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="nombre" placeholder="Tu nombre *" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="email" class="form-control" name="email" placeholder="Tu email *" required>
                                </div>
                                <?php else: ?>
                                <div class="col-12">
                                    <div class="alert alert-light">
                                        <i class="fas fa-user-circle me-2"></i>
                                        Comentando como: <strong><?php echo htmlspecialchars(getCurrentUser()['nombre'] . ' ' . getCurrentUser()['apellido']); ?></strong>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <textarea class="form-control" name="contenido" rows="4" 
                                          placeholder="Escribe tu comentario aquí... (mínimo 10 caracteres)" 
                                          required minlength="10" maxlength="1000"></textarea>
                                <small class="form-text text-muted">
                                    <span id="char-count">0</span>/1000 caracteres
                                </small>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-shield-alt me-1"></i>
                                    Los comentarios son moderados antes de publicarse
                                </small>
                                <button type="submit" class="btn btn-primary" id="enviar-comentario">
                                    <i class="fas fa-paper-plane me-1"></i>
                                    <span id="respuesta-text">Enviar Comentario</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Comments Loading -->
                    <div id="comentarios-loading" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando comentarios...</span>
                        </div>
                        <p class="mt-2 text-muted">Cargando comentarios...</p>
                    </div>

                    <!-- Comments Container -->
                    <div id="comentarios-container"></div>

                    <!-- Load More Button -->
                    <div id="cargar-mas-container" class="text-center mt-4" style="display: none;">
                        <button class="btn btn-outline-primary" onclick="cargarMasComentarios()">
                            <i class="fas fa-plus me-1"></i>Cargar más comentarios
                        </button>
                    </div>

                    <!-- No Comments Message -->
                    <div id="sin-comentarios" class="text-center py-4" style="display: none;">
                        <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                        <h6 class="text-muted">Aún no hay comentarios</h6>
                        <p class="text-muted">¡Sé el primero en comentar este artículo!</p>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sticky-sidebar">
                    <!-- Table of Contents -->
                    <div class="table-of-contents" id="tableOfContents" data-aos="fade-left">
                        <h6><i class="fas fa-list me-2"></i>Contenido del artículo</h6>
                        <ul id="tocList">
                            <!-- Will be populated by JavaScript -->
                        </ul>
                    </div>

                    <!-- Related Articles -->
                    <?php if (!empty($articulosRelacionados)): ?>
                    <div class="sidebar-section" data-aos="fade-left" data-aos-delay="100">
                        <h6 class="mb-3">
                            <i class="fas fa-newspaper me-2"></i>
                            Artículos Relacionados
                        </h6>
                        
                        <div class="row g-3">
                            <?php foreach ($articulosRelacionados as $relacionado): ?>
                            <div class="col-12">
                                <div class="related-article">
                                    <?php if (!empty($relacionado['imagen_destacada'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($relacionado['imagen_destacada']); ?>" 
                                             alt="<?php echo htmlspecialchars($relacionado['titulo']); ?>">
                                    <?php else: ?>
                                        <div style="height: 150px; background: #f8f9fa;" class="d-flex align-items-center justify-content-center">
                                            <i class="fas fa-newspaper fa-2x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body">
                                        <?php if (!empty($relacionado['categoria_nombre'])): ?>
                                            <small class="badge mb-2" style="background-color: <?php echo htmlspecialchars($relacionado['categoria_color']); ?>">
                                                <?php echo htmlspecialchars($relacionado['categoria_nombre']); ?>
                                            </small>
                                        <?php endif; ?>
                                        
                                        <h6>
                                            <a href="noticia.php?slug=<?php echo urlencode($relacionado['slug']); ?>">
                                                <?php echo htmlspecialchars($relacionado['titulo']); ?>
                                            </a>
                                        </h6>
                                        
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo formatDate($relacionado['fecha_publicacion'], 'd/m/Y'); ?>
                                            <span class="ms-2">
                                                <i class="fas fa-eye me-1"></i>
                                                <?php echo number_format($relacionado['visitas']); ?>
                                            </span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Quick Actions -->
                    <div class="sidebar-section" data-aos="fade-left" data-aos-delay="200">
                        <h6><i class="fas fa-tools me-2"></i>Acciones Rápidas</h6>
                        
                        <div class="d-grid gap-2">
                            <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-print me-1"></i>Imprimir Artículo
                            </button>
                            
                            <button onclick="toggleFontSize()" class="btn btn-outline-secondary btn-sm" id="fontSizeBtn">
                                <i class="fas fa-text-height me-1"></i>Aumentar Texto
                            </button>
                            
                            <button onclick="toggleDarkMode()" class="btn btn-outline-dark btn-sm" id="darkModeBtn">
                                <i class="fas fa-moon me-1"></i>Modo Oscuro
                            </button>
                            
                            <a href="index.php" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-arrow-left me-1"></i>Volver a la Revista
                            </a>
                        </div>
                    </div>

                    <!-- Newsletter -->
                    <div class="sidebar-section" data-aos="fade-left" data-aos-delay="300">
                        <h6><i class="fas fa-envelope me-2"></i>Newsletter Médico</h6>
                        <p class="small text-muted">
                            Recibe los últimos artículos y noticias médicas directamente en tu correo.
                        </p>
                        <div class="input-group mb-2">
                            <input type="email" class="form-control form-control-sm" placeholder="Tu email" disabled>
                            <button class="btn btn-primary btn-sm" disabled>
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                        <small class="text-muted">Función disponible próximamente</small>
                    </div>

                    <!-- Back to Top -->
                    <div class="text-center mt-4">
                        <button onclick="scrollToTop()" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-arrow-up me-1"></i>Ir al inicio
                        </button>
                    </div>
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
                        Información médica confiable y actualizada para profesionales de la salud.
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-core.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Reading Progress Bar
        function updateReadingProgress() {
            const article = document.querySelector('.article-content');
            if (!article) return;
            
            const articleTop = article.offsetTop;
            const articleHeight = article.offsetHeight;
            const windowHeight = window.innerHeight;
            const scrollTop = window.pageYOffset;
            
            const progress = Math.min(
                Math.max((scrollTop - articleTop + windowHeight * 0.1) / articleHeight, 0),
                1
            );
            
            document.getElementById('readingProgress').style.width = (progress * 100) + '%';
        }

        window.addEventListener('scroll', updateReadingProgress);
        window.addEventListener('resize', updateReadingProgress);

        // Generate Table of Contents
        function generateTableOfContents() {
            const headings = document.querySelectorAll('.article-content h1, .article-content h2, .article-content h3, .article-content h4, .article-content h5, .article-content h6');
            const tocList = document.getElementById('tocList');
            const toc = document.getElementById('tableOfContents');
            
            if (headings.length === 0) {
                toc.style.display = 'none';
                return;
            }
            
            headings.forEach((heading, index) => {
                // Add ID to heading if it doesn't have one
                if (!heading.id) {
                    heading.id = 'heading-' + index;
                }
                
                // Create TOC item
                const li = document.createElement('li');
                const a = document.createElement('a');
                a.href = '#' + heading.id;
                a.textContent = heading.textContent;
                a.style.paddingLeft = (parseInt(heading.tagName.charAt(1)) - 1) * 15 + 'px';
                
                // Smooth scroll
                a.addEventListener('click', function(e) {
                    e.preventDefault();
                    heading.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
                
                li.appendChild(a);
                tocList.appendChild(li);
            });
        }

        // Copy to Clipboard
        function copyToClipboard() {
            const url = window.location.href;
            navigator.clipboard.writeText(url).then(() => {
                showToast('Enlace copiado al portapapeles', 'success');
            }).catch(() => {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = url;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Enlace copiado al portapapeles', 'success');
            });
        }

        // Font Size Toggle
        let currentFontSize = 1;
        function toggleFontSize() {
            const article = document.querySelector('.article-content');
            const btn = document.getElementById('fontSizeBtn');
            
            currentFontSize = currentFontSize >= 1.3 ? 1 : currentFontSize + 0.1;
            article.style.fontSize = currentFontSize + 'rem';
            
            if (currentFontSize > 1) {
                btn.innerHTML = '<i class="fas fa-text-height me-1"></i>Texto Normal';
            } else {
                btn.innerHTML = '<i class="fas fa-text-height me-1"></i>Aumentar Texto';
            }
        }

        // Dark Mode Toggle
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const btn = document.getElementById('darkModeBtn');
            
            if (document.body.classList.contains('dark-mode')) {
                btn.innerHTML = '<i class="fas fa-sun me-1"></i>Modo Claro';
                localStorage.setItem('darkMode', 'enabled');
            } else {
                btn.innerHTML = '<i class="fas fa-moon me-1"></i>Modo Oscuro';
                localStorage.setItem('darkMode', 'disabled');
            }
        }

        // Scroll to Top
        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Toast Notification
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
            const icon = type === 'success' ? 'check-circle' : 
                        type === 'error' ? 'exclamation-circle' : 'info-circle';
            const bgClass = type === 'error' ? 'danger' : type;
            
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${bgClass} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${icon} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: type === 'error' ? 8000 : 4000
            });
            toast.show();
            
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            generateTableOfContents();
            updateReadingProgress();
            
            // Load dark mode preference
            if (localStorage.getItem('darkMode') === 'enabled') {
                toggleDarkMode();
            }
            
            // Add click handlers to social buttons
            document.querySelectorAll('.social-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    if (this.href && (this.href.includes('mailto:') || this.href.includes('wa.me'))) {
                        // Let email and WhatsApp links work normally
                        return;
                    } else if (this.onclick) {
                        // Let onclick handlers work (like copy to clipboard)
                        return;
                    } else if (this.href) {
                        // Open social links in new window
                        e.preventDefault();
                        window.open(this.href, 'share', 'width=550,height=400');
                    }
                });
            });
            
            // Highlight current section in TOC
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    const id = entry.target.getAttribute('id');
                    const tocLink = document.querySelector(`#tocList a[href="#${id}"]`);
                    
                    if (tocLink) {
                        if (entry.isIntersecting) {
                            // Remove active class from all TOC links
                            document.querySelectorAll('#tocList a').forEach(link => {
                                link.classList.remove('text-primary', 'fw-bold');
                            });
                            // Add active class to current link
                            tocLink.classList.add('text-primary', 'fw-bold');
                        }
                    }
                });
            }, { threshold: 0.5 });
            
            // Observe all headings
            document.querySelectorAll('.article-content h1, .article-content h2, .article-content h3, .article-content h4, .article-content h5, .article-content h6').forEach(heading => {
                observer.observe(heading);
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K to copy link
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                copyToClipboard();
            }
            
            // Escape to close any modals or overlays
            if (e.key === 'Escape') {
                // Handle escape key for future modals
            }
        });

        // Track reading time
        let startTime = Date.now();
        let timeSpent = 0;
        
        window.addEventListener('beforeunload', function() {
            timeSpent = Date.now() - startTime;
            console.log('Time spent reading:', Math.round(timeSpent / 1000), 'seconds');
        });

        // Add smooth scroll behavior to all internal links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Sistema de Comentarios
        let paginaComentarios = 1;
        let totalComentarios = 0;
        let hayMasComentarios = false;

        // Cargar comentarios al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            cargarComentarios();
            
            // Character counter
            const textareaComentario = document.querySelector('textarea[name="contenido"]');
            const charCount = document.getElementById('char-count');
            
            if (textareaComentario && charCount) {
                textareaComentario.addEventListener('input', function() {
                    charCount.textContent = this.value.length;
                    charCount.className = this.value.length > 900 ? 'text-danger' : 'text-muted';
                });
            }
        });

        // Enviar comentario
        const comentarioForm = document.getElementById('comentarioForm');
        if (comentarioForm) {
            comentarioForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const submitBtn = document.getElementById('enviar-comentario');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Enviando...';
                submitBtn.disabled = true;
                
                const formData = new FormData(this);
                formData.append('action', 'crear');
                
                fetch('comentarios.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message, 'success');
                        this.reset();
                        const charCount = document.getElementById('char-count');
                        if (charCount) charCount.textContent = '0';
                        if (typeof cancelarRespuesta === 'function') {
                            cancelarRespuesta();
                        }
                        
                        // Recargar comentarios si fue aprobado inmediatamente
                        if (data.estado === 'aprobado') {
                            setTimeout(() => {
                                paginaComentarios = 1;
                                cargarComentarios();
                            }, 1000);
                        }
                    } else {
                        showToast(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Error al enviar comentario', 'error');
                })
                .finally(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
            });
        }

        // Cargar comentarios
        function cargarComentarios() {
            const loadingDiv = document.getElementById('comentarios-loading');
            const containerDiv = document.getElementById('comentarios-container');
            
            if (paginaComentarios === 1) {
                loadingDiv.style.display = 'block';
                containerDiv.innerHTML = '';
            }
            
            const formData = new FormData();
            formData.append('action', 'obtener');
            formData.append('noticia_id', <?php echo $noticia['id']; ?>);
            formData.append('pagina', paginaComentarios);
            
            fetch('comentarios.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                loadingDiv.style.display = 'none';
                
                if (data.success) {
                    totalComentarios = data.total;
                    hayMasComentarios = data.hay_mas;
                    
                    const comentariosCount = document.getElementById('comentarios-count');
                    if (comentariosCount) {
                        comentariosCount.textContent = `(${totalComentarios})`;
                    }
                    
                    const sinComentarios = document.getElementById('sin-comentarios');
                    const cargarMasContainer = document.getElementById('cargar-mas-container');
                    
                    if (data.comentarios.length === 0 && paginaComentarios === 1) {
                        if (sinComentarios) sinComentarios.style.display = 'block';
                        if (cargarMasContainer) cargarMasContainer.style.display = 'none';
                    } else {
                        if (sinComentarios) sinComentarios.style.display = 'none';
                        mostrarComentarios(data.comentarios);
                        
                        if (cargarMasContainer) {
                            cargarMasContainer.style.display = hayMasComentarios ? 'block' : 'none';
                        }
                    }
                } else {
                    showToast('Error al cargar comentarios', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                loadingDiv.style.display = 'none';
                showToast('Error al cargar comentarios', 'error');
            });
        }

        // Mostrar comentarios
        function mostrarComentarios(comentarios) {
            const container = document.getElementById('comentarios-container');
            
            comentarios.forEach(comentario => {
                const comentarioHtml = crearComentarioHTML(comentario);
                container.insertAdjacentHTML('beforeend', comentarioHtml);
            });
        }

        // Crear HTML de comentario
        function crearComentarioHTML(comentario) {
            const fechaComentario = new Date(comentario.created_at).toLocaleDateString('es-ES', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            const autorFoto = comentario.foto_perfil ? 
                `../uploads/${comentario.foto_perfil}` : 
                'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNmOGY5ZmEiLz4KPGF0aCBkPSJNMjAgMTBDMTcuNzkgMTAgMTYgMTEuNzkgMTYgMTRDMTYgMTYuMjEgMTcuNzkgMTggMjAgMThDMjIuMjEgMTggMjQgMTYuMjEgMjQgMTRDMjQgMTEuNzkgMjIuMjEgMTAgMjAgMTBaTTIwIDI4QzE2LjMzIDI4IDEzIDI5LjM0IDEzIDMxSDI3QzI3IDI5LjM0IDIzLjY3IDI4IDIwIDI4WiIgZmlsbD0iIzZjNzU3ZCIvPgo8L3N2Zz4K';
            
            const esVerificado = comentario.rol_id === 2 || comentario.rol_id === 1;
            const badgeVerificado = esVerificado ? 
                '<span class="badge bg-primary ms-2"><i class="fas fa-check-circle me-1"></i>Verificado</span>' : '';
            
            let respuestasHtml = '';
            if (comentario.respuestas && comentario.respuestas.length > 0) {
                respuestasHtml = '<div class="comentario-respuestas mt-3">';
                comentario.respuestas.forEach(respuesta => {
                    respuestasHtml += crearRespuestaHTML(respuesta);
                });
                respuestasHtml += '</div>';
            }
            
            return `
            <div class="comentario mb-4 p-3 border rounded" data-comentario-id="${comentario.id}">
                <div class="d-flex">
                    <img src="${autorFoto}" class="comentario-avatar me-3" 
                         style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;" 
                         alt="Avatar">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <strong>${comentario.nombre}</strong>
                                ${badgeVerificado}
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>${fechaComentario}
                                </small>
                            </div>
                            <div class="comentario-acciones">
                                <button class="btn btn-sm btn-outline-primary me-1" onclick="darLike(${comentario.id})">
                                    <i class="fas fa-thumbs-up me-1"></i>
                                    <span class="like-count">${comentario.likes || 0}</span>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary me-1" onclick="responder(${comentario.id}, '${comentario.nombre}')">
                                    <i class="fas fa-reply me-1"></i>Responder
                                </button>
                                <div class="dropdown d-inline">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" onclick="reportarComentario(${comentario.id})">
                                            <i class="fas fa-flag me-2"></i>Reportar
                                        </a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="comentario-contenido">
                            ${comentario.contenido.replace(/\n/g, '<br>')}
                        </div>
                        ${respuestasHtml}
                    </div>
                </div>
            </div>
            `;
        }

        // Crear HTML de respuesta
        function crearRespuestaHTML(respuesta) {
            const fechaRespuesta = new Date(respuesta.created_at).toLocaleDateString('es-ES', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            const autorFoto = respuesta.foto_perfil ? 
                `../uploads/${respuesta.foto_perfil}` : 
                'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNmOGY5ZmEiLz4KPGF0aCBkPSJNMjAgMTBDMTcuNzkgMTAgMTYgMTEuNzkgMTYgMTRDMTYgMTYuMjEgMTcuNzkgMTggMjAgMThDMjIuMjEgMTggMjQgMTYuMjEgMjQgMTRDMjQgMTEuNzkgMjIuMjEgMTAgMjAgMTBaTTIwIDI4QzE2LjMzIDI4IDEzIDI5LjM0IDEzIDMxSDI3QzI3IDI5LjM0IDIzLjY3IDI4IDIwIDI4WiIgZmlsbD0iIzZjNzU3ZCIvPgo8L3N2Zz4K';
            
            const esVerificado = respuesta.rol_id === 2 || respuesta.rol_id === 1;
            const badgeVerificado = esVerificado ? 
                '<span class="badge bg-success ms-1" style="font-size: 0.7rem;"><i class="fas fa-check me-1"></i>Verificado</span>' : '';
            
            return `
            <div class="respuesta p-2 ms-4 mt-2 border-start border-3 border-primary bg-light rounded-end" data-comentario-id="${respuesta.id}">
                <div class="d-flex">
                    <img src="${autorFoto}" class="respuesta-avatar me-2" 
                         style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover;" 
                         alt="Avatar">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <strong style="font-size: 0.9rem;">${respuesta.nombre}</strong>
                                ${badgeVerificado}
                                <br>
                                <small class="text-muted" style="font-size: 0.8rem;">
                                    <i class="fas fa-reply me-1"></i>${fechaRespuesta}
                                </small>
                            </div>
                            <div class="respuesta-acciones">
                                <button class="btn btn-sm btn-outline-primary" onclick="darLike(${respuesta.id})" style="font-size: 0.8rem;">
                                    <i class="fas fa-thumbs-up me-1"></i>
                                    <span class="like-count">${respuesta.likes || 0}</span>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary ms-1" onclick="reportarComentario(${respuesta.id})" style="font-size: 0.8rem;">
                                    <i class="fas fa-flag"></i>
                                </button>
                            </div>
                        </div>
                        <div class="respuesta-contenido" style="font-size: 0.9rem;">
                            ${respuesta.contenido.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                </div>
            </div>
            `;
        }

        // Cargar más comentarios
        function cargarMasComentarios() {
            paginaComentarios++;
            cargarComentarios();
        }

        // Responder a comentario
        function responder(comentarioId, nombreAutor) {
            const comentarioPadreId = document.getElementById('comentario_padre_id');
            const respuestaInfo = document.getElementById('respuesta-info');
            const respuestaNombre = document.getElementById('respuesta-nombre');
            const respuestaText = document.getElementById('respuesta-text');
            const comentarioForm = document.getElementById('comentarioForm');
            const textarea = document.querySelector('textarea[name="contenido"]');
            
            if (comentarioPadreId) comentarioPadreId.value = comentarioId;
            if (respuestaInfo) respuestaInfo.style.display = 'block';
            if (respuestaNombre) respuestaNombre.textContent = nombreAutor;
            if (respuestaText) respuestaText.textContent = 'Enviar Respuesta';
            
            // Scroll al formulario
            if (comentarioForm) {
                comentarioForm.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            }
            
            // Focus en textarea
            if (textarea) textarea.focus();
        }

        // Cancelar respuesta
        function cancelarRespuesta() {
            const comentarioPadreId = document.getElementById('comentario_padre_id');
            const respuestaInfo = document.getElementById('respuesta-info');
            const respuestaText = document.getElementById('respuesta-text');
            
            if (comentarioPadreId) comentarioPadreId.value = '';
            if (respuestaInfo) respuestaInfo.style.display = 'none';
            if (respuestaText) respuestaText.textContent = 'Enviar Comentario';
        }

        // Dar like a comentario
        function darLike(comentarioId) {
            const formData = new FormData();
            formData.append('action', 'like');
            formData.append('comentario_id', comentarioId);
            
            fetch('comentarios.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Encontrar el botón de like y actualizar el contador
                    const comentarioElement = document.querySelector(`[data-comentario-id="${comentarioId}"]`);
                    const likeCountElement = comentarioElement.querySelector('.like-count');
                    const likeButton = comentarioElement.querySelector('.btn-outline-primary');
                    
                    likeCountElement.textContent = data.likes;
                    
                    if (data.accion === 'added') {
                        likeButton.classList.remove('btn-outline-primary');
                        likeButton.classList.add('btn-primary');
                        showToast('¡Like agregado!', 'success');
                    } else {
                        likeButton.classList.remove('btn-primary');
                        likeButton.classList.add('btn-outline-primary');
                        showToast('Like removido', 'info');
                    }
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error al procesar like', 'error');
            });
        }

        // Reportar comentario
        function reportarComentario(comentarioId) {
            const motivos = [
                'Spam o contenido irrelevante',
                'Contenido ofensivo o inapropiado',
                'Información médica incorrecta',
                'Acoso o intimidación',
                'Otro motivo'
            ];
            
            let motivosHtml = '';
            motivos.forEach((motivo, index) => {
                motivosHtml += `
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="motivo_reporte" id="motivo${index}" value="${motivo}" ${index === 0 ? 'checked' : ''}>
                        <label class="form-check-label" for="motivo${index}">
                            ${motivo}
                        </label>
                    </div>
                `;
            });
            
            const modalHtml = `
                <div class="modal fade" id="reporteModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-flag me-2"></i>Reportar Comentario
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="text-muted">
                                    ¿Por qué quieres reportar este comentario? Tu reporte nos ayuda a mantener 
                                    una comunidad segura y respetuosa.
                                </p>
                                <form id="reporteForm">
                                    ${motivosHtml}
                                    <div class="mt-3">
                                        <label for="descripcion_reporte" class="form-label">Descripción adicional (opcional):</label>
                                        <textarea class="form-control" id="descripcion_reporte" rows="3" 
                                                  placeholder="Proporciona más detalles si es necesario..."></textarea>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="button" class="btn btn-danger" onclick="enviarReporte(${comentarioId})">
                                    <i class="fas fa-flag me-1"></i>Enviar Reporte
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remover modal existente si hay uno
            const existingModal = document.getElementById('reporteModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            // Agregar nuevo modal
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            const modal = new bootstrap.Modal(document.getElementById('reporteModal'));
            modal.show();
        }

        // Enviar reporte
        function enviarReporte(comentarioId) {
            const motivo = document.querySelector('input[name="motivo_reporte"]:checked').value;
            const descripcion = document.getElementById('descripcion_reporte').value;
            
            const formData = new FormData();
            formData.append('action', 'reportar');
            formData.append('comentario_id', comentarioId);
            formData.append('motivo', motivo);
            formData.append('descripcion', descripcion);
            
            fetch('comentarios.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('reporteModal'));
                modal.hide();
                
                if (data.success) {
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error al enviar reporte', 'error');
            });
        }

        // Función para refresh manual de comentarios
        function refrescarComentarios() {
            paginaComentarios = 1;
            document.getElementById('comentarios-container').innerHTML = '';
            cargarComentarios();
            showToast('Comentarios actualizados', 'success');
        }

        // Console info for developers
        console.log('%c📰 Artículo cargado: <?php echo addslashes($noticia['titulo']); ?>', 'color: #3498db; font-size: 14px; font-weight: bold;');
        console.log('%cAutor: <?php echo addslashes($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>', 'color: #27ae60;');
        console.log('%cVisitas: <?php echo $noticia['visitas']; ?>', 'color: #6c757d;');
        console.log('%cTiempo de lectura estimado: <?php echo ceil(str_word_count(strip_tags($noticia['contenido'])) / 200); ?> minutos', 'color: #f39c12;');
        console.log('Sistema de comentarios inicializado para el artículo ID: <?php echo $noticia['id']; ?>');
    </script>
</body>
</html>