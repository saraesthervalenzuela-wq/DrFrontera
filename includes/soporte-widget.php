<?php
/**
 * Widget Flotante de Soporte con Chat en Tiempo Real
 * Se incluye en todas las páginas
 */

// Verificar si hay sesión de usuario
$usuarioSoporte = null;
$estaAutenticado = false;
$esAdmin = false;

if (isset($_SESSION['usuario_id'])) {
    $estaAutenticado = true;
    $usuarioSoporte = array(
        'id' => $_SESSION['usuario_id'],
        'nombre' => $_SESSION['nombre'] ?? 'Usuario',
        'apellido' => $_SESSION['apellido'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'tipo' => $_SESSION['tipo_usuario'] ?? 'usuario',
        'rol_id' => $_SESSION['rol_id'] ?? 0
    );
    
    // Verificar si es administrador (rol_id = 1 o tipo = 'admin')
    $esAdmin = (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1) || 
               (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin');
}
?>

<!-- Estilos del Widget de Soporte -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/soporte-widget.css">

<!-- Widget Flotante de Soporte -->
<div id="soporteWidget" class="soporte-widget"
     data-usuario-id="<?php echo $usuarioSoporte['id'] ?? ''; ?>"
     data-tipo-usuario="<?php echo $usuarioSoporte['tipo'] ?? 'usuario'; ?>"
     data-es-admin="<?php echo $esAdmin ? '1' : '0'; ?>"
     data-session-id="<?php echo session_id(); ?>"
     data-usuario-nombre="<?php echo htmlspecialchars($usuarioSoporte['nombre'] ?? 'Usuario'); ?>">
    <!-- Botón Flotante -->
    <button id="soporteToggleBtn" class="soporte-btn-float" aria-label="Abrir soporte">
        <div class="soporte-btn-icon">
            <i class="fas fa-headset"></i>
        </div>
        <div class="soporte-btn-pulse"></div>
        <span id="soporteBadge" class="soporte-badge" style="display: none;">0</span>
    </button>

    <!-- Panel de Soporte -->
    <div id="soportePanel" class="soporte-panel">
        <!-- Header -->
        <div class="soporte-header">
            <div class="soporte-header-content">
                <div class="soporte-header-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="soporte-header-text">
                    <h3>Centro de Soporte</h3>
                    <p id="soporteEstado">¿En qué podemos ayudarte?</p>
                </div>
            </div>
            <button id="soporteCloseBtn" class="soporte-close-btn">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Contenido -->
        <div class="soporte-content">
            <!-- Vista Inicial (antes de abrir ticket) -->
            <div id="soporteInicio" class="soporte-view active">
                <!-- Opciones Rápidas -->
                <div class="soporte-quick-actions">
                    <h4>¿Cómo podemos ayudarte?</h4>

                    <button class="soporte-action-btn soporte-action-ia" onclick="SoporteWidget.iniciarChatIA()">
                        <div class="action-icon">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="action-text">
                            <strong>Chat con IA</strong>
                            <small>Asistente virtual inteligente</small>
                        </div>
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <button class="soporte-action-btn" onclick="SoporteWidget.mostrarFAQ()">
                        <div class="action-icon">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div class="action-text">
                            <strong>Preguntas Frecuentes</strong>
                            <small>Encuentra respuestas rápidas</small>
                        </div>
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <button class="soporte-action-btn" onclick="SoporteWidget.iniciarChat()">
                        <div class="action-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="action-text">
                            <strong>Chat en Vivo</strong>
                            <small>Habla con un operador</small>
                        </div>
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <button class="soporte-action-btn" onclick="SoporteWidget.mostrarContacto()">
                        <div class="action-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="action-text">
                            <strong>Enviar Email</strong>
                            <small>soporte@doctorfrontera.com</small>
                        </div>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>

                <!-- Horarios -->
                <div class="soporte-horarios">
                    <i class="fas fa-clock me-2"></i>
                    <small>Lun-Vie: 9:00 AM - 6:00 PM</small>
                </div>
            </div>

            <!-- Vista de FAQs -->
            <div id="soporteFAQ" class="soporte-view">
                <div class="soporte-view-header">
                    <button class="soporte-back-btn" onclick="SoporteWidget.volverInicio()">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <h4>Preguntas Frecuentes</h4>
                </div>

                <div class="soporte-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="faqSearch" placeholder="Buscar pregunta..." onkeyup="SoporteWidget.filtrarFAQ(this.value)">
                </div>

                <div id="faqList" class="soporte-faq-list">
                    <!-- Se carga dinámicamente -->
                </div>
            </div>

            <!-- Vista de Formulario de Chat -->
            <div id="soporteFormulario" class="soporte-view">
                <div class="soporte-view-header">
                    <button class="soporte-back-btn" onclick="SoporteWidget.volverInicio()">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <h4>Iniciar Chat</h4>
                </div>

                <form id="chatForm" class="soporte-form">
                    <?php if (!$estaAutenticado): ?>
                    <div class="form-group">
                        <label>Nombre completo *</label>
                        <input type="text" name="nombre" required placeholder="Tu nombre">
                    </div>

                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required placeholder="tu@email.com">
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Asunto *</label>
                        <input type="text" name="asunto" required placeholder="¿En qué podemos ayudarte?">
                    </div>

                    <div class="form-group">
                        <label>Categoría</label>
                        <select name="categoria">
                            <option value="general">General</option>
                            <option value="tecnico">Técnico</option>
                            <option value="cuenta">Mi Cuenta</option>
                            <option value="citas">Citas</option>
                            <option value="pagos">Pagos</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Mensaje inicial</label>
                        <textarea name="mensaje_inicial" rows="3" placeholder="Describe brevemente tu consulta..."></textarea>
                    </div>

                    <button type="submit" class="soporte-submit-btn">
                        <i class="fas fa-paper-plane me-2"></i>
                        Iniciar Chat
                    </button>
                </form>
            </div>

            <!-- Vista de Chat -->
            <div id="soporteChat" class="soporte-view">
                <div class="soporte-chat-header">
                    <div class="chat-header-info">
                        <div class="chat-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="chat-info">
                            <strong id="chatOperadorNombre">Conectando...</strong>
                            <small id="chatEstado" class="chat-status">
                                <span class="status-dot"></span>
                                Buscando operador...
                            </small>
                        </div>
                    </div>
                    <div class="chat-header-actions">
                        <button class="chat-action-btn" onclick="SoporteWidget.cerrarChat()" title="Cerrar chat">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Mensajes -->
                <div id="chatMensajes" class="soporte-chat-mensajes">
                    <!-- Los mensajes se cargan aquí -->
                </div>

                <!-- Indicador de escritura -->
                <div id="chatTyping" class="chat-typing" style="display: none;">
                    <div class="typing-indicator">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <small>Operador escribiendo...</small>
                </div>

                <!-- Input de mensaje -->
                <div class="soporte-chat-input">
                    <button class="chat-attach-btn" title="Adjuntar archivo">
                        <i class="fas fa-paperclip"></i>
                    </button>
                    <input type="text"
                           id="chatMensajeInput"
                           placeholder="Escribe tu mensaje..."
                           onkeypress="SoporteWidget.handleKeyPress(event)">
                    <button class="chat-send-btn" onclick="SoporteWidget.enviarMensaje()">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>

            <!-- Vista de Contacto -->
            <div id="soporteContacto" class="soporte-view">
                <div class="soporte-view-header">
                    <button class="soporte-back-btn" onclick="SoporteWidget.volverInicio()">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <h4>Otras formas de contacto</h4>
                </div>

                <div class="soporte-contacto-info">
                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contacto-text">
                            <strong>Email</strong>
                            <a href="mailto:soporte@doctorfrontera.com">soporte@doctorfrontera.com</a>
                        </div>
                    </div>

                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contacto-text">
                            <strong>Teléfono</strong>
                            <a href="tel:+526641234567">+52 (664) 123-4567</a>
                        </div>
                    </div>

                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contacto-text">
                            <strong>Horario</strong>
                            <p>Lunes a Viernes<br>9:00 AM - 6:00 PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Datos del usuario para JavaScript -->
<script id="soporteUserData" type="application/json">
    <?php echo json_encode($usuarioSoporte, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
</script>

<script>
// Configuración del WebSocket
window.SOPORTE_WS_URL = 'ws://<?php echo $_SERVER['HTTP_HOST']; ?>:8080';
window.SOPORTE_API_URL = '<?php echo SITE_URL; ?>/api/soporte.php';
</script>
