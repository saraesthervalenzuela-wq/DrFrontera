<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Widget de Citas Médicas para WordPress - Guía Completa</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5282;
            --secondary: #3182ce;
            --accent: #00bcd4;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 4rem 0;
        }
        
        .feature-card {
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin-bottom: 1rem;
        }
        
        .code-block {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            position: relative;
        }
        
        .copy-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--primary);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
        }
        
        .copy-btn:hover {
            background: var(--secondary);
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        .demo-section {
            background: #f8f9fa;
            padding: 3rem 0;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2a4e7c, #2c7a9f);
        }
        
        pre {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .wp-step {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .wp-step-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1rem;
            font-weight: 600;
        }
        
        .wp-step-body {
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-4">Widget de Citas Médicas para WordPress</h1>
                    <p class="lead mb-4">
                        Integra fácilmente un sistema de agendamiento de citas médicas en tu sitio web de WordPress. 
                        Guía paso a paso completa y detallada.
                    </p>
                    <div class="d-flex gap-3">
                        <a href="#demo" class="btn btn-light btn-lg">
                            <i class="fas fa-play me-2"></i>Ver Demo
                        </a>
                        <a href="#wordpress-guide" class="btn btn-outline-light btn-lg">
                            <i class="fab fa-wordpress me-2"></i>Guía WordPress
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <div class="bg-white rounded-3 p-4 shadow-lg">
                        <i class="fab fa-wordpress fa-4x text-primary mb-3"></i>
                        <h5>Compatible con WordPress</h5>
                        <p class="text-muted mb-0">Fácil integración en cualquier tema</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-8 mx-auto">
                    <h2 class="fw-bold mb-4">Características Principales</h2>
                    <p class="lead text-muted">
                        Un widget completo y fácil de integrar para gestión de citas médicas
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fab fa-wordpress"></i>
                            </div>
                            <h5>WordPress Ready</h5>
                            <p class="text-muted">Integración directa con shortcodes y widgets</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <h5>Responsive</h5>
                            <p class="text-muted">Se adapta perfectamente a móviles y tablets</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h5>Tiempo Real</h5>
                            <p class="text-muted">Horarios actualizados automáticamente</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-palette"></i>
                            </div>
                            <h5>Personalizable</h5>
                            <p class="text-muted">Colores y textos adaptables a tu marca</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Demo Section -->
    <section id="demo" class="demo-section">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-8 mx-auto">
                    <h2 class="fw-bold mb-4">Demostración del Widget</h2>
                    <p class="lead text-muted">
                        Así se verá el widget en tu sitio web
                    </p>
                </div>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="bg-white rounded-3 p-4 shadow">
                        <h5 class="mb-4 text-center">Demo en Vivo del Widget</h5>
                        
                        <!-- Demo real embebido -->
                        <iframe 
                            src="https://doctorfrontera.com/widget/widget.php?medico_id=1&mode=iframe&button_text=Ver%20Demo%20Funcional"
                            width="100%" 
                            height="80"
                            frameborder="0"
                            style="border-radius: 8px; border: none;">
                        </iframe>
                        
                        <div class="mt-3 text-center">
                            <a href="https://doctorfrontera.com/widget/widget.php?medico_id=1&mode=full" 
                               target="_blank" 
                               class="btn btn-outline-primary btn-sm me-2">
                                <i class="fas fa-external-link-alt me-1"></i>
                                Demo Completo
                            </a>
                            <a href="https://doctorfrontera.com/widget/widget.php?medico_id=2&mode=full&theme_color=%23FF5722" 
                               target="_blank" 
                               class="btn btn-outline-success btn-sm">
                                <i class="fas fa-palette me-1"></i>
                                Demo con Colores
                            </a>
                        </div>
                        
                        <p class="text-muted mt-3 text-center small">
                            * Demo funcional real. Prueba el formulario completo de agendamiento de citas.
                        </p>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Ejemplo de implementación:</strong> Reemplaza el dominio y medico_id con los tuyos para usar en tu sitio.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- WordPress Installation Guide -->
    <section id="wordpress-guide" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-10 mx-auto">
                    <h2 class="fw-bold mb-5 text-center">
                        <i class="fab fa-wordpress me-3"></i>
                        Guía Completa para WordPress
                    </h2>
                    
                    <!-- Paso 1 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">1</div>
                                <h4 class="mb-0">Obtener tu ID de Médico</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <p>Antes de instalar el widget, necesitas obtener tu ID único de médico desde tu sistema de gestión médica.</p>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>¿Dónde encontrar tu ID?</strong>
                                <ol class="mb-0 mt-2">
                                    <li>Ingresa a tu panel de administración médica</li>
                                    <li>Ve a "Mi Perfil" o "Información Personal"</li>
                                    <li>Busca el campo "ID de Médico" o "Usuario ID"</li>
                                    <li>Anota este número (ejemplo: 123, 456, etc.)</li>
                                </ol>
                            </div>
                            
                            <p><strong>Ejemplo:</strong> Si tu ID es <code>123</code>, lo usarás en todos los pasos siguientes.</p>
                        </div>
                    </div>

                    <!-- Paso 2 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">2</div>
                                <h4 class="mb-0">Método 1: Usar Shortcode (Recomendado)</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <h5>2.1 Agregar el código a functions.php</h5>
                            <p>Accede a tu WordPress y agrega este código al archivo <code>functions.php</code> de tu tema activo:</p>
                            
                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('wp-functions')">
                                    <i class="fas fa-copy"></i> Copiar
                                </button>
                                <pre><code id="wp-functions" class="language-php">// Widget de Citas Médicas - Shortcode
function medical_widget_shortcode($atts) {
    // Configurar parámetros por defecto
    $atts = shortcode_atts(array(
        'medico_id' => '',
        'button_text' => 'Agendar Cita Médica',
        'theme_color' => '#2c5282',
        'height' => '80',
        'mode' => 'iframe'
    ), $atts);
    
    // Validar que se proporcionó el ID del médico
    if (empty($atts['medico_id'])) {
        return '&lt;div style="color: red; padding: 15px; border: 1px solid red; border-radius: 5px;"&gt;Error: Debes especificar el ID del médico. Ejemplo: [medical_widget medico_id="123"]&lt;/div&gt;';
    }
    
    // Construir la URL del widget
    $widget_url = 'https://doctorfrontera.com/widget/widget.php?' . http_build_query(array(
        'medico_id' => $atts['medico_id'],
        'mode' => $atts['mode'],
        'button_text' => $atts['button_text'],
        'theme_color' => str_replace('#', '%23', $atts['theme_color'])
    ));
    
    // Retornar el iframe
    return '&lt;iframe src="' . esc_url($widget_url) . '" width="100%" height="' . esc_attr($atts['height']) . '" frameborder="0" style="border-radius: 8px; border: none;"&gt;&lt;/iframe&gt;';
}
// Registrar el shortcode
add_shortcode('medical_widget', 'medical_widget_shortcode');</code></pre>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Importante:</strong> Reemplaza <code>doctorfrontera.com</code> con el dominio real donde está instalado tu sistema de citas médicas.
                            </div>

                            <h5>2.2 Cómo acceder a functions.php</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6><i class="fas fa-code me-2"></i>Opción A: Editor de WordPress</h6>
                                    <ol>
                                        <li>Ve a <strong>Apariencia > Editor de temas</strong></li>
                                        <li>Selecciona tu tema activo</li>
                                        <li>Busca <code>functions.php</code></li>
                                        <li>Agrega el código al final del archivo</li>
                                        <li>Haz clic en <strong>Actualizar archivo</strong></li>
                                    </ol>
                                </div>
                                <div class="col-md-6">
                                    <h6><i class="fas fa-server me-2"></i>Opción B: FTP/cPanel</h6>
                                    <ol>
                                        <li>Accede a tu hosting por FTP</li>
                                        <li>Ve a <code>/wp-content/themes/tu-tema/</code></li>
                                        <li>Descarga <code>functions.php</code></li>
                                        <li>Edítalo y agrega el código</li>
                                        <li>Súbelo de nuevo al servidor</li>
                                    </ol>
                                </div>
                            </div>

                            <h5>2.3 Usar en Widget HTML Personalizado</h5>
                            <p>Una vez agregado el código, puedes usar el widget de WordPress de varias maneras:</p>
                            
                            <h6><i class="fas fa-code me-2"></i>Opción A: Widget HTML Personalizado (Recomendado)</h6>
                            <ol>
                                <li>Ve a <strong>Apariencia > Widgets</strong></li>
                                <li>Agrega un widget de <strong>"HTML personalizado"</strong></li>
                                <li>Pega este código HTML:</li>
                            </ol>
                            
                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('html-widget-basic')">
                                    <i class="fas fa-copy"></i> Copiar
                                </button>
                                <pre><code id="html-widget-basic" class="language-html">&lt;!-- Widget básico --&gt;
&lt;iframe 
    src="https://doctorfrontera.com/widget/widget.php?medico_id=123&amp;mode=iframe"
    width="100%" 
    height="80"
    frameborder="0"
    style="border-radius: 8px; border: none;"&gt;
&lt;/iframe&gt;

&lt;!-- Widget centrado y con tamaño reducido --&gt;
&lt;div style="max-width: 300px; margin: 0 auto; padding: 20px 0;"&gt;
    &lt;iframe 
        src="https://doctorfrontera.com/widget/widget.php?medico_id=123&amp;mode=iframe&amp;theme_color=%232E7D32&amp;button_text=Reservar%20Cita"
        width="100%" 
        height="60"
        frameborder="0"
        style="border-radius: 8px; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.1);"&gt;
    &lt;/iframe&gt;
&lt;/div&gt;</code></pre>
                            </div>

                            <h6><i class="fas fa-shortcode me-2"></i>Opción B: Shortcode en Widget de Texto</h6>
                            <ol>
                                <li>Ve a <strong>Apariencia > Widgets</strong></li>
                                <li>Agrega un widget de <strong>"Texto"</strong> (no HTML personalizado)</li>
                                <li>Escribe: <code>[medical_widget medico_id="123"]</code></li>
                                <li>Guarda el widget</li>
                            </ol>

                            <h5>2.4 Personalización de colores</h5>
                            <p>Para elegir colores personalizados, sigue estos pasos:</p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>1. Obtener código de color</h6>
                                    <ul>
                                        <li>Ve a: <a href="https://htmlcolorcodes.com/color-picker/" target="_blank">htmlcolorcodes.com</a></li>
                                        <li>Selecciona tu color</li>
                                        <li>Copia el código (ej: #4CAF50)</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>2. Convertir para URL</h6>
                                    <ul>
                                        <li><code>#4CAF50</code> → <code>%234CAF50</code></li>
                                        <li><code>#FF5722</code> → <code>%23FF5722</code></li>
                                        <li>Reemplaza <code>#</code> por <code>%23</code></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 3 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">3</div>
                                <h4 class="mb-0">Método 2: HTML Directo</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <p>Para usuarios que prefieren agregar HTML directamente:</p>
                            
                            <h5>3.1 En páginas o entradas específicas</h5>
                            <p>Cambia el editor a modo "Texto" o "HTML" y agrega:</p>
                            
                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('html-direct')">
                                    <i class="fas fa-copy"></i> Copiar
                                </button>
                                <pre><code id="html-direct" class="language-html">&lt;!-- Solo botón (abre ventana nueva) --&gt;
&lt;iframe 
    src="https://TU-DOMINIO.com/widget/widget.php?medico_id=123&amp;mode=iframe"
    width="100%" 
    height="80"
    frameborder="0"
    style="border-radius: 8px; border: none;"&gt;
&lt;/iframe&gt;

&lt;!-- Widget completo embebido --&gt;
&lt;iframe 
    src="https://TU-DOMINIO.com/widget/widget.php?medico_id=123&amp;mode=button"
    width="100%" 
    height="500"
    frameborder="0"
    style="border-radius: 8px; border: none;"&gt;
&lt;/iframe&gt;</code></pre>
                            </div>

                            <h5>3.2 Personalización con parámetros</h5>
                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('html-custom')">
                                    <i class="fas fa-copy"></i> Copiar
                                </button>
                                <pre><code id="html-custom" class="language-html">&lt;!-- Con colores y texto personalizado --&gt;
&lt;iframe 
    src="https://TU-DOMINIO.com/widget/widget.php?medico_id=123&amp;mode=iframe&amp;theme_color=%23FF5722&amp;button_text=Reserva%20tu%20Cita"
    width="100%" 
    height="80"
    frameborder="0"
    style="border-radius: 8px; border: none;"&gt;
&lt;/iframe&gt;</code></pre>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 4 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">4</div>
                                <h4 class="mb-0">Personalización Avanzada</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <h5>4.1 Parámetros disponibles</h5>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Parámetro</th>
                                            <th>Descripción</th>
                                            <th>Ejemplo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>medico_id</code></td>
                                            <td>ID único del médico (obligatorio)</td>
                                            <td>123</td>
                                        </tr>
                                        <tr>
                                            <td><code>mode</code></td>
                                            <td>Modo de visualización</td>
                                            <td>iframe, button, full</td>
                                        </tr>
                                        <tr>
                                            <td><code>button_text</code></td>
                                            <td>Texto del botón</td>
                                            <td>Reserva tu Cita</td>
                                        </tr>
                                        <tr>
                                            <td><code>theme_color</code></td>
                                            <td>Color principal (hex)</td>
                                            <td>#FF5722</td>
                                        </tr>
                                        <tr>
                                            <td><code>height</code></td>
                                            <td>Altura del iframe</td>
                                            <td>80, 500</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <h5>4.2 Ejemplos de uso HTML</h5>
                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('examples')">
                                    <i class="fas fa-copy"></i> Copiar
                                </button>
                                <pre><code id="examples" class="language-html">&lt;!-- Botón básico --&gt;
&lt;iframe src="https://doctorfrontera.com/widget/widget.php?medico_id=123&amp;mode=iframe" width="100%" height="80" frameborder="0" style="border-radius: 8px; border: none;"&gt;&lt;/iframe&gt;

&lt;!-- Con colores personalizados --&gt;
&lt;iframe src="https://doctorfrontera.com/widget/widget.php?medico_id=123&amp;mode=iframe&amp;theme_color=%23FF5722" width="100%" height="80" frameborder="0" style="border-radius: 8px; border: none;"&gt;&lt;/iframe&gt;

&lt;!-- Widget centrado y personalizado --&gt;
&lt;div style="max-width: 300px; margin: 0 auto; padding: 20px 0;"&gt;
    &lt;iframe src="https://doctorfrontera.com/widget/widget.php?medico_id=123&amp;mode=iframe&amp;theme_color=%232E7D32&amp;button_text=Reservar%20Cita" width="100%" height="60" frameborder="0" style="border-radius: 8px; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.1);"&gt;&lt;/iframe&gt;
&lt;/div&gt;

&lt;!-- Para shortcodes (solo en widgets de Texto) --&gt;
[medical_widget medico_id="123" theme_color="#4CAF50" button_text="Agenda tu Consulta"]</code></pre>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 5 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">5</div>
                                <h4 class="mb-0">Solución de Problemas</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <div class="accordion" id="troubleshootingAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#problem1">
                                            El widget no aparece en mi página
                                        </button>
                                    </h2>
                                    <div id="problem1" class="accordion-collapse collapse show" data-bs-parent="#troubleshootingAccordion">
                                        <div class="accordion-body">
                                            <strong>Posibles causas:</strong>
                                            <ul>
                                                <li>El código no se agregó correctamente a functions.php</li>
                                                <li>Error en la sintaxis del shortcode</li>
                                                <li>El ID del médico es incorrecto</li>
                                            </ul>
                                            <strong>Soluciones:</strong>
                                            <ul>
                                                <li>Verifica que agregaste el código completo a functions.php</li>
                                                <li>Revisa que el shortcode tenga la sintaxis correcta: <code>[medical_widget medico_id="123"]</code></li>
                                                <li>Confirma que el ID del médico sea el correcto</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#problem2">
                                            El widget muestra un error
                                        </button>
                                    </h2>
                                    <div id="problem2" class="accordion-collapse collapse" data-bs-parent="#troubleshootingAccordion">
                                        <div class="accordion-body">
                                            <strong>Posibles causas:</strong>
                                            <ul>
                                                <li>La URL del dominio es incorrecta</li>
                                                <li>El sistema de citas no está funcionando</li>
                                                <li>Problemas de conectividad</li>
                                            </ul>
                                            <strong>Soluciones:</strong>
                                            <ul>
                                                <li>Verifica que reemplazaste <code>TU-DOMINIO.com</code> con tu dominio real</li>
                                                <li>Prueba acceder directamente a la URL del widget</li>
                                                <li>Contacta al administrador del sistema de citas</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <h2 class="fw-bold mb-5 text-center">Preguntas Frecuentes</h2>
                    
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    ¿Necesito conocimientos técnicos para instalarlo?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    No necesitas conocimientos avanzados. Si puedes acceder al editor de WordPress y copiar/pegar código, podrás instalar el widget. La opción de shortcode es la más simple.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    ¿Funciona con cualquier tema de WordPress?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Sí, el widget está diseñado para funcionar con cualquier tema de WordPress. Utiliza tecnología estándar (iframes) que es compatible con todos los temas modernos.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    ¿Puedo usar múltiples widgets para diferentes médicos?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Absolutamente. Puedes crear múltiples shortcodes con diferentes <code>medico_id</code> en la misma página o en páginas diferentes.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-core.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
    
    <script>
        // Función para copiar código
        function copyCode(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            
            navigator.clipboard.writeText(text).then(() => {
                const btn = event.target.closest('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copiado';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
            }).catch(() => {
                // Fallback para navegadores que no soportan clipboard API
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                
                const btn = event.target.closest('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copiado';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
            });
        }
        
        // Smooth scroll para enlaces de anclaje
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
        
        // Detectar carga de página y mostrar primer accordion
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-expandir el primer problema en troubleshooting
            const firstProblem = document.getElementById('problem1');
            if (firstProblem) {
                firstProblem.classList.add('show');
            }
            
            // Auto-expandir la primera FAQ
            const firstFaq = document.getElementById('faq1');
            if (firstFaq) {
                firstFaq.classList.add('show');
            }
        });
    </script>
</body>
</html>