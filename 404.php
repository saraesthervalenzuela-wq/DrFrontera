<?php
/**
 * Página 404 - Página no encontrada
 * Doctor Frontera
 */

require_once 'config/config.php';
require_once 'config/functions.php';

// Establecer código de estado HTTP 404
http_response_code(404);

$pageTitle = 'Página no encontrada';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <meta name="description" content="La página que buscas no está disponible. Estamos trabajando para mejorar nuestros servicios.">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/favicon-32x32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --text-color: #2c3e50;
            --light-bg: #f8f9fa;
            --border-color: #e0e0e0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #ffffff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Main Content */
        .error-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
        }

        .error-container {
            max-width: 700px;
            width: 100%;
            text-align: center;
        }

        .error-code {
            font-size: 8rem;
            font-weight: 300;
            color: var(--primary-color);
            line-height: 1;
            margin-bottom: 20px;
            letter-spacing: -5px;
        }

        .error-title {
            font-size: 2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .error-message {
            font-size: 1.1rem;
            color: #6c757d;
            line-height: 1.8;
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Working Notice */
        .working-notice {
            background: #f8f9fa;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 30px;
            margin: 40px 0;
            text-align: left;
        }

        .working-notice-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .working-notice-icon {
            width: 40px;
            height: 40px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .working-notice-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
        }

        .working-notice-text {
            color: #495057;
            line-height: 1.7;
            margin: 0;
            font-size: 1rem;
        }

        /* Buttons */
        .error-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 40px;
        }

        .btn-error {
            padding: 12px 32px;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 6px;
            text-decoration: none;
            transition: background-color 0.2s ease, border-color 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid transparent;
        }

        .btn-error-primary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn-error-primary:hover {
            background-color: #2980b9;
            color: white;
        }

        .btn-error-secondary {
            background-color: white;
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-error-secondary:hover {
            background-color: #f8f9fa;
            color: var(--primary-color);
        }

        /* Footer */
        .error-footer {
            background: #f8f9fa;
            border-top: 1px solid var(--border-color);
            padding: 30px 0;
            margin-top: auto;
        }

        .error-footer-content {
            text-align: center;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .error-footer-content a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .error-footer-content a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .error-code {
                font-size: 6rem;
            }

            .error-title {
                font-size: 1.5rem;
            }

            .error-message {
                font-size: 1rem;
            }

            .working-notice {
                padding: 20px;
            }

            .error-actions {
                flex-direction: column;
            }

            .btn-error {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .error-code {
                font-size: 4.5rem;
            }

            .error-title {
                font-size: 1.3rem;
            }

            .working-notice-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include __DIR__ . '/includes/navbar-universal.php'; ?>

    <!-- Main Content -->
    <main class="error-main">
        <div class="error-container">
            <div class="error-code">404</div>
            <h1 class="error-title">Página no encontrada</h1>
            
            <p class="error-message">
                Lo sentimos, la página que estás buscando no está disponible en este momento.
            </p>

            <div class="working-notice">
                <div class="working-notice-header">
                    <div class="working-notice-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h2 class="working-notice-title">Estamos trabajando para ti</h2>
                </div>
                <p class="working-notice-text">
                    Nuestro equipo está trabajando constantemente para mejorar y optimizar nuestro sitio web. 
                    Tu experiencia es nuestra prioridad, y estamos comprometidos en ofrecerte un servicio 
                    de la más alta calidad. Agradecemos tu paciencia y comprensión mientras continuamos 
                    mejorando nuestros servicios.
                </p>
            </div>

            <div class="error-actions">
                <a href="/" class="btn-error btn-error-primary">
                    <i class="fas fa-home"></i>
                    Volver al inicio
                </a>
                <a href="javascript:history.back()" class="btn-error btn-error-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Página anterior
                </a>
            </div>

            <div style="margin-top: 40px;">
                <p style="color: #6c757d; font-size: 0.9rem;">
                    Si crees que esto es un error, por favor 
                    <a href="/" style="color: var(--secondary-color); text-decoration: none;">contáctanos</a> 
                    y te ayudaremos.
                </p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="error-footer">
        <div class="container">
            <div class="error-footer-content">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
