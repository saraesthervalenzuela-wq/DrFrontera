<?php
/**
 * Política de Privacidad
 * Doctor Frontera
 */

require_once 'config/config.php';
require_once 'config/functions.php';

$pageTitle = 'Política de Privacidad';
$sitioNombre = getConfigValue('sitio_nombre', SITE_NAME);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo $sitioNombre; ?></title>
    <meta name="description" content="Política de privacidad de Doctor Frontera. Conoce cómo protegemos y manejamos tu información personal.">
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
        .privacy-main {
            flex: 1;
            padding: 60px 20px;
            background-color: var(--light-bg);
        }

        .privacy-container {
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 50px;
        }

        .privacy-header {
            text-align: center;
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 3px solid var(--secondary-color);
        }

        .privacy-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .privacy-subtitle {
            font-size: 1.1rem;
            color: #6c757d;
            font-weight: 400;
        }

        .privacy-section {
            margin-bottom: 40px;
        }

        .privacy-section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-bg);
        }

        .privacy-section-content {
            color: #495057;
            line-height: 1.9;
            font-size: 1rem;
        }

        .privacy-section-content p {
            margin-bottom: 15px;
        }

        .privacy-section-content ul,
        .privacy-section-content ol {
            margin-left: 25px;
            margin-bottom: 15px;
        }

        .privacy-section-content li {
            margin-bottom: 10px;
        }

        .privacy-highlight {
            background-color: #e8f4f8;
            border-left: 4px solid var(--secondary-color);
            padding: 20px;
            margin: 25px 0;
            border-radius: 4px;
        }

        .privacy-contact {
            background-color: var(--light-bg);
            padding: 30px;
            border-radius: 8px;
            margin-top: 40px;
        }

        .privacy-contact-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .privacy-contact-info {
            color: #495057;
        }

        .privacy-contact-info a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .privacy-contact-info a:hover {
            text-decoration: underline;
        }

        .privacy-updated {
            text-align: center;
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid var(--border-color);
        }

        /* Footer */
        .privacy-footer {
            background: #2c3e50;
            color: white;
            padding: 30px 0;
            margin-top: auto;
        }

        .privacy-footer-content {
            text-align: center;
            font-size: 0.9rem;
        }

        .privacy-footer-content a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        .privacy-footer-content a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .privacy-container {
                padding: 30px 20px;
            }

            .privacy-title {
                font-size: 2rem;
            }

            .privacy-section-title {
                font-size: 1.3rem;
            }

            .privacy-main {
                padding: 30px 15px;
            }
        }

        @media (max-width: 480px) {
            .privacy-title {
                font-size: 1.7rem;
            }

            .privacy-container {
                padding: 25px 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include __DIR__ . '/includes/navbar-universal.php'; ?>

    <!-- Main Content -->
    <main class="privacy-main">
        <div class="privacy-container">
            <div class="privacy-header">
                <h1 class="privacy-title">
                    <i class="fas fa-shield-alt"></i> Política de Privacidad
                </h1>
                <p class="privacy-subtitle">
                    Última actualización: <?php echo date('d/m/Y'); ?>
                </p>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">1. Introducción</h2>
                <div class="privacy-section-content">
                    <p>
                        En Doctor Frontera, nos comprometemos a proteger y respetar su privacidad. Esta Política de Privacidad 
                        explica cómo recopilamos, usamos, divulgamos y protegemos su información personal cuando utiliza nuestro 
                        sitio web y servicios.
                    </p>
                    <p>
                        Al acceder y utilizar nuestros servicios, usted acepta las prácticas descritas en esta política. 
                        Si no está de acuerdo con alguna parte de esta política, le recomendamos que no utilice nuestros servicios.
                    </p>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">2. Información que Recopilamos</h2>
                <div class="privacy-section-content">
                    <p>Recopilamos información que usted nos proporciona directamente, incluyendo:</p>
                    <ul>
                        <li><strong>Información de registro:</strong> Nombre, dirección de correo electrónico, contraseña y otros datos de contacto.</li>
                        <li><strong>Información de perfil:</strong> Especialidad médica, información profesional, fotografías y otros datos que decida compartir.</li>
                        <li><strong>Información de citas:</strong> Datos relacionados con citas médicas programadas, incluyendo información de pacientes.</li>
                        <li><strong>Información de comunicación:</strong> Mensajes, comentarios y otras comunicaciones que realice a través de nuestra plataforma.</li>
                    </ul>
                    <p>También recopilamos automáticamente cierta información cuando utiliza nuestros servicios:</p>
                    <ul>
                        <li><strong>Datos de uso:</strong> Información sobre cómo interactúa con nuestro sitio web y servicios.</li>
                        <li><strong>Información del dispositivo:</strong> Tipo de dispositivo, sistema operativo, identificadores únicos del dispositivo.</li>
                        <li><strong>Información de ubicación:</strong> Datos de ubicación aproximada basados en su dirección IP.</li>
                        <li><strong>Cookies y tecnologías similares:</strong> Utilizamos cookies para mejorar su experiencia y analizar el uso del sitio.</li>
                    </ul>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">3. Cómo Utilizamos su Información</h2>
                <div class="privacy-section-content">
                    <p>Utilizamos la información recopilada para:</p>
                    <ul>
                        <li>Proporcionar, mantener y mejorar nuestros servicios.</li>
                        <li>Procesar y gestionar citas médicas.</li>
                        <li>Enviar notificaciones relacionadas con citas, recordatorios y actualizaciones del servicio.</li>
                        <li>Responder a sus consultas y proporcionar soporte al cliente.</li>
                        <li>Personalizar su experiencia y mostrar contenido relevante.</li>
                        <li>Detectar, prevenir y abordar problemas técnicos y de seguridad.</li>
                        <li>Cumplir con obligaciones legales y proteger nuestros derechos legales.</li>
                    </ul>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">4. Compartir Información</h2>
                <div class="privacy-section-content">
                    <p>No vendemos su información personal. Podemos compartir su información en las siguientes circunstancias:</p>
                    <ul>
                        <li><strong>Con su consentimiento:</strong> Cuando usted nos autoriza explícitamente a compartir información.</li>
                        <li><strong>Proveedores de servicios:</strong> Con terceros que nos ayudan a operar nuestro negocio (procesamiento de pagos, hosting, análisis).</li>
                        <li><strong>Requisitos legales:</strong> Cuando sea necesario cumplir con leyes, regulaciones o procesos legales.</li>
                        <li><strong>Protección de derechos:</strong> Para proteger los derechos, propiedad o seguridad de Doctor Frontera, nuestros usuarios o terceros.</li>
                        <li><strong>Transferencias comerciales:</strong> En caso de fusión, adquisición o venta de activos, su información puede ser transferida.</li>
                    </ul>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">5. Seguridad de la Información</h2>
                <div class="privacy-section-content">
                    <p>
                        Implementamos medidas de seguridad técnicas, administrativas y físicas apropiadas para proteger su información 
                        personal contra acceso no autorizado, alteración, divulgación o destrucción. Sin embargo, ningún método de 
                        transmisión por Internet o almacenamiento electrónico es 100% seguro.
                    </p>
                    <div class="privacy-highlight">
                        <strong>Importante:</strong> Le recomendamos que mantenga la confidencialidad de sus credenciales de acceso 
                        y que nos notifique inmediatamente si sospecha de cualquier uso no autorizado de su cuenta.
                    </div>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">6. Sus Derechos</h2>
                <div class="privacy-section-content">
                    <p>Usted tiene derecho a:</p>
                    <ul>
                        <li><strong>Acceso:</strong> Solicitar una copia de la información personal que tenemos sobre usted.</li>
                        <li><strong>Rectificación:</strong> Corregir información inexacta o incompleta.</li>
                        <li><strong>Eliminación:</strong> Solicitar la eliminación de su información personal en ciertas circunstancias.</li>
                        <li><strong>Oposición:</strong> Oponerse al procesamiento de su información personal para ciertos fines.</li>
                        <li><strong>Portabilidad:</strong> Recibir su información personal en un formato estructurado y de uso común.</li>
                        <li><strong>Retirar consentimiento:</strong> Retirar su consentimiento en cualquier momento cuando el procesamiento se base en consentimiento.</li>
                    </ul>
                    <p>
                        Para ejercer estos derechos, puede contactarnos utilizando la información proporcionada en la sección de contacto.
                    </p>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">7. Cookies y Tecnologías de Seguimiento</h2>
                <div class="privacy-section-content">
                    <p>
                        Utilizamos cookies y tecnologías similares para mejorar su experiencia, analizar el uso del sitio y 
                        personalizar el contenido. Puede controlar el uso de cookies a través de la configuración de su navegador.
                    </p>
                    <p>
                        Los tipos de cookies que utilizamos incluyen:
                    </p>
                    <ul>
                        <li><strong>Cookies esenciales:</strong> Necesarias para el funcionamiento del sitio.</li>
                        <li><strong>Cookies de rendimiento:</strong> Nos ayudan a entender cómo los visitantes interactúan con el sitio.</li>
                        <li><strong>Cookies de funcionalidad:</strong> Permiten que el sitio recuerde sus preferencias.</li>
                    </ul>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">8. Retención de Datos</h2>
                <div class="privacy-section-content">
                    <p>
                        Conservamos su información personal durante el tiempo necesario para cumplir con los propósitos descritos 
                        en esta política, a menos que la ley requiera o permita un período de retención más largo. Cuando ya no 
                        necesitemos su información personal, la eliminaremos de forma segura.
                    </p>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">9. Menores de Edad</h2>
                <div class="privacy-section-content">
                    <p>
                        Nuestros servicios están dirigidos a profesionales de la salud y no están diseñados para menores de 18 años. 
                        No recopilamos intencionalmente información personal de menores. Si descubrimos que hemos recopilado información 
                        de un menor sin el consentimiento de los padres, tomaremos medidas para eliminar esa información.
                    </p>
                </div>
            </div>

            <div class="privacy-section">
                <h2 class="privacy-section-title">10. Cambios a esta Política</h2>
                <div class="privacy-section-content">
                    <p>
                        Podemos actualizar esta Política de Privacidad ocasionalmente. Le notificaremos sobre cambios significativos 
                        publicando la nueva política en esta página y actualizando la fecha de "Última actualización". Le recomendamos 
                        que revise esta política periódicamente para mantenerse informado sobre cómo protegemos su información.
                    </p>
                </div>
            </div>

            <div class="privacy-contact">
                <h3 class="privacy-contact-title">
                    <i class="fas fa-envelope"></i> Contacto
                </h3>
                <div class="privacy-contact-info">
                    <p>
                        Si tiene preguntas, inquietudes o solicitudes relacionadas con esta Política de Privacidad o el manejo de 
                        su información personal, puede contactarnos:
                    </p>
                    <p>
                        <strong>Email:</strong> <a href="mailto:contacto@doctorfrontera.com">contacto@doctorfrontera.com</a><br>
                        <strong>Sitio web:</strong> <a href="https://doctorfrontera.com">www.doctorfrontera.com</a>
                    </p>
                </div>
            </div>

            <div class="privacy-updated">
                <p>
                    <i class="fas fa-calendar-alt"></i> 
                    Esta política fue actualizada por última vez el <?php echo date('d/m/Y'); ?>
                </p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="privacy-footer">
        <div class="container">
            <div class="privacy-footer-content">
                <p>&copy; <?php echo date('Y'); ?> <?php echo $sitioNombre; ?>. Todos los derechos reservados.</p>
                <p style="margin-top: 10px;">
                    <a href="/">Inicio</a> | 
                    <a href="/privacy.php">Política de Privacidad</a>
                </p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


