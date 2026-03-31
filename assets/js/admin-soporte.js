/**
 * Admin Soporte - Cliente WebSocket para Operadores
 * Maneja la comunicación en tiempo real con usuarios
 */

const AdminSoporte = {
    ws: null,
    currentTicketId: null,
    reconnectAttempts: 0,
    maxReconnectAttempts: 5,
    sessionId: null,
    usuarioId: null,
    tipoUsuario: 'operador',

    /**
     * Inicializar
     */
    init() {
        console.log('🚀 Inicializando Admin Soporte');

        // Obtener datos del usuario desde PHP
        const userData = document.getElementById('adminUserData');
        if (userData) {
            try {
                const data = JSON.parse(userData.textContent);
                this.usuarioId = data.id;
                this.sessionId = data.session_id;
                this.tipoUsuario = data.tipo || 'operador';
                console.log('👤 Usuario admin:', this.usuarioId, 'Tipo:', this.tipoUsuario);
            } catch (e) {
                console.error('❌ Error parseando datos de usuario:', e);
            }
        }

        // Conectar a WebSocket
        this.conectarWebSocket();

        // Configurar eventos
        this.setupEventListeners();
    },

    /**
     * Configurar event listeners
     */
    setupEventListeners() {
        // Enter para enviar mensaje
        const mensajeInput = document.getElementById('mensajeInput');
        if (mensajeInput) {
            mensajeInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.enviarMensaje();
                }
            });
        }

        // Detectar cuando se cierra el modal
        const chatModal = document.getElementById('chatModal');
        if (chatModal) {
            chatModal.addEventListener('hidden.bs.modal', () => {
                this.currentTicketId = null;
                console.log('💬 Modal cerrado, ticket deseleccionado');
            });
        }
    },

    /**
     * Conectar a WebSocket
     */
    conectarWebSocket() {
        if (!window.SOPORTE_WS_URL) {
            console.error('❌ URL de WebSocket no configurada');
            return;
        }

        console.log('🔌 Conectando a WebSocket:', window.SOPORTE_WS_URL);

        try {
            this.ws = new WebSocket(window.SOPORTE_WS_URL);

            this.ws.onopen = () => {
                console.log('✅ WebSocket conectado');
                this.reconnectAttempts = 0;
                this.autenticar();
            };

            this.ws.onmessage = (event) => {
                try {
                    const message = JSON.parse(event.data);
                    this.handleMessage(message);
                } catch (e) {
                    console.error('❌ Error parseando mensaje:', e);
                }
            };

            this.ws.onerror = (error) => {
                console.error('❌ Error WebSocket:', error);
            };

            this.ws.onclose = () => {
                console.log('🔌 WebSocket desconectado');
                this.handleReconnect();
            };
        } catch (error) {
            console.error('❌ Error creando WebSocket:', error);
            this.handleReconnect();
        }
    },

    /**
     * Manejar reconexión
     */
    handleReconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            const delay = Math.min(1000 * Math.pow(2, this.reconnectAttempts), 10000);
            console.log(`🔄 Reconectando en ${delay}ms (intento ${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            setTimeout(() => this.conectarWebSocket(), delay);
        } else {
            console.error('❌ Máximo de intentos de reconexión alcanzado');
            this.mostrarError('Conexión perdida. Por favor recarga la página.');
        }
    },

    /**
     * Manejar mensajes del servidor
     */
    handleMessage(message) {
        console.log('📨 Mensaje recibido:', message);

        switch (message.type) {
            case 'connected':
                console.log('🔗 Conectado al servidor');
                break;

            case 'auth_success':
                console.log('✅ Autenticado como:', message.tipo);
                break;

            case 'ticket_joined':
                console.log('✅ Unido al ticket #' + message.ticket_id);
                this.mostrarHistorial(message.historial || []);
                break;

            case 'new_message':
                console.log('💬 Nuevo mensaje recibido');
                this.agregarMensaje(message);
                this.actualizarBadgeTicket(message.ticket_id);
                break;

            case 'user_typing':
                console.log('⌨️ Usuario escribiendo');
                this.mostrarIndicadorEscritura(message.is_typing);
                break;

            case 'user_joined':
                console.log('👋 Usuario se unió al ticket');
                break;

            case 'user_left':
                console.log('👋 Usuario salió del ticket');
                break;

            case 'ticket_notification':
                console.log('🔔 Notificación de ticket:', message.mensaje);
                this.mostrarNotificacion(message);
                break;

            case 'pong':
                console.log('🏓 Pong recibido');
                break;

            case 'error':
                console.error('❌ Error del servidor:', message.message);
                this.mostrarError(message.message);
                break;
        }
    },

    /**
     * Autenticar usuario
     */
    autenticar() {
        if (!this.usuarioId || !this.sessionId) {
            console.warn('⚠️ No hay usuario para autenticar');
            return;
        }

        const authMessage = {
            type: 'auth',
            usuario_id: parseInt(this.usuarioId),
            tipo_usuario: this.tipoUsuario,
            session_id: this.sessionId
        };

        console.log('🔐 Enviando autenticación:', authMessage);
        this.enviarAlServidor(authMessage);
    },

    /**
     * Abrir ticket y unirse al chat
     */
    abrirTicket(ticketId) {
        console.log('📂 Abriendo ticket #' + ticketId);
        this.currentTicketId = ticketId;

        // Limpiar contenido anterior
        const chatContent = document.getElementById('chatContent');
        if (chatContent) {
            chatContent.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                    <p class="mt-3">Cargando historial...</p>
                </div>
            `;
        }

        // Unirse al ticket via WebSocket
        this.enviarAlServidor({
            type: 'join_ticket',
            ticket_id: parseInt(ticketId)
        });

        // Actualizar título del modal
        const modalTitle = document.querySelector('#chatModal .modal-title');
        if (modalTitle) {
            modalTitle.innerHTML = `
                <i class="fas fa-comments me-2"></i>
                Ticket #${ticketId}
            `;
        }
    },

    /**
     * Mostrar historial de mensajes
     */
    mostrarHistorial(mensajes) {
        console.log('📜 Mostrando historial de', mensajes.length, 'mensajes');
        const chatContent = document.getElementById('chatContent');
        if (!chatContent) return;

        chatContent.innerHTML = '';

        if (mensajes.length === 0) {
            chatContent.innerHTML = `
                <div class="text-center text-muted py-5">
                    <i class="fas fa-comments fa-3x mb-3 opacity-25"></i>
                    <p>No hay mensajes en este ticket</p>
                </div>
            `;
            return;
        }

        mensajes.forEach(msg => this.renderizarMensaje(msg));
        this.scrollToBottom();
    },

    /**
     * Agregar nuevo mensaje
     */
    agregarMensaje(mensaje) {
        const chatContent = document.getElementById('chatContent');
        if (!chatContent) return;

        // Si está vacío, limpiar mensaje de "no hay mensajes"
        if (chatContent.querySelector('.text-center.text-muted')) {
            chatContent.innerHTML = '';
        }

        this.renderizarMensaje(mensaje);
        this.scrollToBottom();

        // Ocultar indicador de escritura
        this.mostrarIndicadorEscritura(false);
    },

    /**
     * Renderizar un mensaje
     */
    renderizarMensaje(mensaje) {
        const chatContent = document.getElementById('chatContent');
        if (!chatContent) return;

        const isOperador = mensaje.remitente_tipo === 'operador' || mensaje.remitente_tipo === 'admin';
        const messageDiv = document.createElement('div');
        messageDiv.className = `message-item ${isOperador ? 'message-operador' : 'message-usuario'}`;
        messageDiv.style.cssText = `
            margin-bottom: 1rem;
            display: flex;
            ${isOperador ? 'justify-content: flex-end;' : 'justify-content: flex-start;'}
        `;

        const bubbleColor = isOperador ? '#667eea' : '#e5e7eb';
        const textColor = isOperador ? 'white' : '#1f2937';

        messageDiv.innerHTML = `
            <div style="max-width: 70%;">
                <div style="
                    background: ${bubbleColor};
                    color: ${textColor};
                    padding: 0.75rem 1rem;
                    border-radius: 12px;
                    ${isOperador ? 'border-bottom-right-radius: 4px;' : 'border-bottom-left-radius: 4px;'}
                ">
                    ${!isOperador ? `<div style="font-weight: 600; margin-bottom: 0.25rem; font-size: 0.875rem;">${this.escapeHtml(mensaje.remitente_nombre || 'Usuario')}</div>` : ''}
                    <div style="white-space: pre-wrap; word-break: break-word;">
                        ${this.escapeHtml(mensaje.mensaje)}
                    </div>
                </div>
                <div style="font-size: 0.75rem; color: #9ca3af; margin-top: 0.25rem; ${isOperador ? 'text-align: right;' : 'text-align: left;'}">
                    ${this.formatearFecha(mensaje.created_at)}
                </div>
            </div>
        `;

        chatContent.appendChild(messageDiv);
    },

    /**
     * Enviar mensaje
     */
    enviarMensaje() {
        const input = document.getElementById('mensajeInput');
        if (!input) return;

        const mensaje = input.value.trim();
        if (!mensaje || !this.currentTicketId) return;

        console.log('📤 Enviando mensaje al ticket #' + this.currentTicketId);

        // Enviar via WebSocket
        this.enviarAlServidor({
            type: 'send_message',
            ticket_id: parseInt(this.currentTicketId),
            remitente_nombre: 'Operador', // Se podría usar el nombre real del admin
            mensaje: mensaje
        });

        // Limpiar input
        input.value = '';
    },

    /**
     * Mostrar indicador de escritura
     */
    mostrarIndicadorEscritura(isTyping) {
        let indicator = document.getElementById('typingIndicator');
        const chatContent = document.getElementById('chatContent');

        if (!chatContent) return;

        if (isTyping) {
            if (!indicator) {
                indicator = document.createElement('div');
                indicator.id = 'typingIndicator';
                indicator.style.cssText = 'margin: 1rem 0; color: #6b7280; font-size: 0.875rem;';
                indicator.innerHTML = `
                    <i class="fas fa-ellipsis-h fa-fade"></i>
                    Usuario escribiendo...
                `;
                chatContent.appendChild(indicator);
            }
            this.scrollToBottom();
        } else {
            if (indicator) {
                indicator.remove();
            }
        }
    },

    /**
     * Actualizar badge de mensajes no leídos
     */
    actualizarBadgeTicket(ticketId) {
        // Recargar la lista de tickets para actualizar badges
        // Por ahora solo log, se puede implementar actualización dinámica
        console.log('🔄 Actualizar badge del ticket #' + ticketId);
    },

    /**
     * Mostrar notificación
     */
    mostrarNotificacion(notificacion) {
        // Mostrar notificación de nuevo ticket o mensaje
        console.log('🔔 Notificación:', notificacion.mensaje);

        // Se puede implementar una notificación visual/sonora
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Doctor Frontera - Soporte', {
                body: notificacion.mensaje,
                icon: '/assets/img/logo.png'
            });
        }
    },

    /**
     * Scroll al final del chat
     */
    scrollToBottom() {
        const chatContent = document.getElementById('chatContent');
        if (chatContent) {
            setTimeout(() => {
                chatContent.scrollTop = chatContent.scrollHeight;
            }, 100);
        }
    },

    /**
     * Enviar mensaje al servidor WebSocket
     */
    enviarAlServidor(data) {
        if (!this.ws || this.ws.readyState !== WebSocket.OPEN) {
            console.warn('⚠️ WebSocket no está conectado');
            return;
        }

        const message = JSON.stringify(data);
        console.log('�� Enviando:', message);
        this.ws.send(message);
    },

    /**
     * Mostrar error
     */
    mostrarError(mensaje) {
        console.error('❌', mensaje);
        // Se puede implementar un toast o alert
        alert(mensaje);
    },

    /**
     * Escapar HTML
     */
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    /**
     * Formatear fecha
     */
    formatearFecha(fecha) {
        if (!fecha) return '';
        const date = new Date(fecha);
        const ahora = new Date();
        const diff = ahora - date;
        const minutos = Math.floor(diff / 60000);

        if (minutos < 1) return 'Ahora';
        if (minutos < 60) return `Hace ${minutos} min`;

        const horas = Math.floor(minutos / 60);
        if (horas < 24) return `Hace ${horas} hora${horas > 1 ? 's' : ''}`;

        return date.toLocaleDateString('es-MX', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
};

// Función global para abrir ticket (llamada desde onclick en PHP)
function abrirTicket(ticketId) {
    const modal = new bootstrap.Modal(document.getElementById('chatModal'));
    modal.show();
    AdminSoporte.abrirTicket(ticketId);
}

// Función global para enviar mensaje (llamada desde onclick en PHP)
function enviarMensaje() {
    AdminSoporte.enviarMensaje();
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    AdminSoporte.init();

    // Solicitar permiso para notificaciones
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
});
