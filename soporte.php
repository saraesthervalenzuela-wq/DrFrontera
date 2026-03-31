<?php
/**
 * Página de Soporte
 * Doctor Frontera
 */

require_once 'config/config.php';
require_once 'config/functions.php';

$pageTitle = 'Soporte';
$sitioNombre = getConfigValue('sitio_nombre', SITE_NAME);
$sitioEmail = getConfigValue('sitio_email', SITE_EMAIL);
$sitioTelefono = getConfigValue('sitio_telefono', '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo $sitioNombre; ?></title>
    <meta name="description" content="Centro de soporte de Doctor Frontera. Obtén ayuda con nuestra aplicación y servicios.">
    <meta name="robots" content="index, follow">
    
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
            --accent-color: #27ae60;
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
            line-height: 1.8;
            color: var(--text-color);
            background-color: #ffffff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Main Content */
        .support-main {
            flex: 1;
            padding: 60px 20px;
            background-color: var(--light-bg);
        }

        .support-container {
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 50px;
        }

        .support-header {
            text-align: center;
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 3px solid var(--secondary-color);
        }

        .support-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .support-subtitle {
            font-size: 1.1rem;
            color: #6c757d;
            font-weight: 400;
        }

        .support-section {
            margin-bottom: 40px;
        }

        .support-section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-bg);
        }

        .support-section-content {
            color: #495057;
            line-height: 1.9;
            font-size: 1rem;
        }

        .support-section-content p {
            margin-bottom: 15px;
        }

        .support-section-content ul {
            margin-left: 25px;
            margin-bottom: 15px;
        }

        .support-section-content li {
            margin-bottom: 10px;
        }

        .contact-card {
            background-color: #e8f4f8;
            border-left: 4px solid var(--secondary-color);
            padding: 30px;
            margin: 25px 0;
            border-radius: 8px;
        }

        .contact-info {
            margin-bottom: 20px;
        }

        .contact-info-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .contact-icon {
            font-size: 1.5rem;
            color: var(--secondary-color);
            margin-right: 20px;
            width: 40px;
            text-align: center;
        }

        .contact-details {
            flex: 1;
        }

        .contact-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .contact-value {
            color: #495057;
        }

        .contact-value a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .contact-value a:hover {
            text-decoration: underline;
        }

        .faq-item {
            background: var(--light-bg);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .faq-question {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .faq-answer {
            color: #495057;
        }

        .support-highlight {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            margin: 25px 0;
            border-radius: 4px;
        }

        .support-footer {
            background: #2c3e50;
            color: white;
            padding: 30px 0;
            margin-top: auto;
        }

        .support-footer-content {
            text-align: center;
            font-size: 0.9rem;
        }

        .support-footer-content a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .support-footer-content a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .support-container {
                padding: 30px 20px;
            }

            .support-title {
                font-size: 2rem;
            }

            .support-section-title {
                font-size: 1.3rem;
            }

            .support-main {
                padding: 30px 15px;
            }

            .contact-info-item {
                flex-direction: column;
                text-align: center;
            }

            .contact-icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
        }

        @media (max-width: 480px) {
            .support-title {
                font-size: 1.7rem;
            }

            .support-container {
                padding: 25px 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include __DIR__ . '/includes/navbar-universal.php'; ?>

    <!-- Main Content -->
    <main class="support-main">
        <div class="support-container">
            <div class="support-header">
                <h1 class="support-title">
                    <i class="fas fa-life-ring"></i> Centro de Soporte
                </h1>
                <p class="support-subtitle">
                    Estamos aquí para ayudarte
                </p>
            </div>

            <div class="support-section">
                <h2 class="support-section-title">
                    <i class="fas fa-info-circle"></i> Información de Contacto
                </h2>
                <div class="contact-card">
                    <div class="contact-info">
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-details">
                                <div class="contact-label">Email de Soporte</div>
                                <div class="contact-value">
                                    <a href="mailto:<?php echo htmlspecialchars($sitioEmail); ?>"><?php echo htmlspecialchars($sitioEmail); ?></a>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($sitioTelefono)): ?>
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-details">
                                <div class="contact-label">Teléfono</div>
                                <div class="contact-value">
                                    <a href="tel:<?php echo htmlspecialchars($sitioTelefono); ?>"><?php echo htmlspecialchars($sitioTelefono); ?></a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-details">
                                <div class="contact-label">Ubicación</div>
                                <div class="contact-value">Tijuana, Baja California, México</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="support-section">
                <h2 class="support-section-title">
                    <i class="fas fa-question-circle"></i> Preguntas Frecuentes
                </h2>
                <div class="support-section-content">
                    <div class="faq-item">
                        <div class="faq-question">
                            <i class="fas fa-mobile-alt"></i> ¿Cómo puedo usar la aplicación Doctor Frontera?
                        </div>
                        <div class="faq-answer">
                            La aplicación Doctor Frontera está disponible para dispositivos iOS. Puedes descargarla desde el App Store de Apple. 
                            Una vez instalada, puedes crear una cuenta o iniciar sesión para comenzar a usar los servicios de la plataforma.
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <i class="fas fa-user-md"></i> ¿Qué servicios ofrece Doctor Frontera?
                        </div>
                        <div class="faq-answer">
                            Doctor Frontera es una plataforma que conecta a profesionales de la salud con pacientes, permitiendo gestionar citas médicas, 
                            acceder a información médica relevante, y mantener comunicación eficiente entre médicos y pacientes.
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <i class="fas fa-shield-alt"></i> ¿Cómo protegen mi información personal?
                        </div>
                        <div class="faq-answer">
                            La seguridad y privacidad de tu información es nuestra prioridad. Utilizamos medidas de seguridad avanzadas para proteger tus datos. 
                            Puedes consultar nuestra <a href="/privacy.php">Política de Privacidad</a> para más información sobre cómo manejamos tus datos.
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <i class="fas fa-clock"></i> ¿Cuál es el tiempo de respuesta del soporte?
                        </div>
                        <div class="faq-answer">
                            Nos esforzamos por responder todas las consultas en un plazo de 24 a 48 horas hábiles. Para asuntos urgentes, 
                            puedes contactarnos directamente por email o teléfono.
                        </div>
                    </div>
                </div>
            </div>

            <div class="support-section">
                <h2 class="support-section-title">
                    <i class="fas fa-headset"></i> ¿Necesitas Ayuda?
                </h2>
                <div class="support-section-content">
                    <p>
                        Si tienes alguna pregunta, problema técnico o sugerencia, no dudes en contactarnos. Nuestro equipo de soporte está disponible 
                        para ayudarte con cualquier inquietud relacionada con la aplicación Doctor Frontera.
                    </p>
                    <div class="support-highlight">
                        <strong><i class="fas fa-exclamation-circle"></i> Importante:</strong> 
                        Al contactarnos, por favor incluye información relevante sobre tu consulta, como el tipo de dispositivo que estás usando, 
                        la versión de la aplicación, y una descripción detallada del problema o pregunta.
                    </div>
                </div>
            </div>

            <div class="support-section">
                <h2 class="support-section-title">
                    <i class="fas fa-bug"></i> Reportar un Problema
                </h2>
                <div class="support-section-content">
                    <p>Si encuentras algún error o problema en la aplicación, te agradecemos que nos lo reportes. Para ayudarnos a resolverlo más rápido, por favor incluye:</p>
                    <ul>
                        <li>Descripción detallada del problema</li>
                        <li>Pasos para reproducir el error</li>
                        <li>Tipo de dispositivo y versión del sistema operativo</li>
                        <li>Versión de la aplicación</li>
                        <li>Capturas de pantalla si es posible</li>
                    </ul>
                    <p>
                        Puedes enviar tu reporte a <a href="mailto:<?php echo htmlspecialchars($sitioEmail); ?>"><?php echo htmlspecialchars($sitioEmail); ?></a>
                    </p>
                </div>
            </div>

            <div class="support-section">
                <h2 class="support-section-title">
                    <i class="fas fa-lightbulb"></i> Sugerencias y Mejoras
                </h2>
                <div class="support-section-content">
                    <p>
                        Valoramos tus opiniones y sugerencias. Si tienes ideas para mejorar la aplicación o nuevas funcionalidades que te gustaría ver, 
                        no dudes en compartirlas con nosotros. Tu feedback nos ayuda a hacer de Doctor Frontera una mejor plataforma.
                    </p>
                    <p>
                        Puedes enviar tus sugerencias a <a href="mailto:<?php echo htmlspecialchars($sitioEmail); ?>"><?php echo htmlspecialchars($sitioEmail); ?></a>
                    </p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="support-footer">
        <div class="container">
            <div class="support-footer-content">
                <p>&copy; <?php echo date('Y'); ?> <?php echo $sitioNombre; ?>. Todos los derechos reservados.</p>
                <p style="margin-top: 10px;">
                    <a href="/">Inicio</a> | 
                    <a href="/privacy.php">Política de Privacidad</a> |
                    <a href="/soporte.php">Soporte</a>
                </p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


