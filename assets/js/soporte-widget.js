/**
 * Widget de Soporte con WebSocket
 * Doctor Frontera
 */

const SoporteWidget = {
    // Estado
    ws: null,
    connected: false,
    authenticated: false,
    currentTicketId: null,
    currentView: 'inicio',
    socketId: null,
    usuarioId: null,
    tipoUsuario: null,
    esAdmin: false,
    sessionId: null,
    reconnectAttempts: 0,
    maxReconnectAttempts: 5,
    reconnectDelay: 3000,
    typingTimeout: null,
    isTyping: false,

    /**
     * Inicializar widget
     */
    init() {
        console.log('🎯 Inicializando widget de soporte...');

        // Obtener datos del usuario desde el DOM
        const widgetData = document.getElementById('soporteWidget');
        if (widgetData) {
            this.usuarioId = widgetData.dataset.usuarioId;
            this.tipoUsuario = widgetData.dataset.tipoUsuario;
            this.esAdmin = widgetData.dataset.esAdmin === '1';
            this.sessionId = widgetData.dataset.sessionId;
        }

        // Configurar eventos UI
        this.setupUIEvents();

        // Cargar FAQs
        this.cargarFAQs();

        // Conectar WebSocket si hay usuario logueado
        if (this.usuarioId && this.sessionId) {
            this.conectarWebSocket();
        }

        console.log('✅ Widget inicializado');
    },

    /**
     * Configurar eventos de UI
     */
    setupUIEvents() {
        // Toggle panel
        const toggleBtn = document.getElementById('soporteToggleBtn');
        const panel = document.getElementById('soportePanel');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                panel.classList.toggle('active');

                // Si se abre el panel y hay un ticket activo, marcar como leído
                if (panel.classList.contains('active') && this.currentTicketId) {
                    this.marcarComoLeido();
                }
            });
        }

        // Cerrar panel
        const closeBtn = document.getElementById('soporteCloseBtn');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                panel.classList.remove('active');
            });
        }

        // Minimizar panel
        const minimizeBtn = document.getElementById('soporteMinimizeBtn');
        if (minimizeBtn) {
            minimizeBtn.addEventListener('click', () => {
                panel.classList.remove('active');
            });
        }

        // Búsqueda de FAQs
        const faqSearch = document.getElementById('faqBuscar');
        if (faqSearch) {
            faqSearch.addEventListener('input', (e) => {
                this.buscarFAQ(e.target.value);
            });
        }

        // Enter para enviar mensaje
        const messageInput = document.getElementById('chatMensajeInput');
        if (messageInput) {
            messageInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.enviarMensaje();
                }
            });

            // Indicador de escritura
            messageInput.addEventListener('input', () => {
                this.handleTyping();
            });
        }

        // Botón volver en todas las vistas
        document.querySelectorAll('.soporte-volver-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                this.cambiarVista('inicio');
            });
        });

        // Formulario de chat
        const chatForm = document.getElementById('chatForm');
        if (chatForm) {
            chatForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.crearTicket(e);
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
                this.connected = true;
                this.reconnectAttempts = 0;
                this.updateConnectionStatus(true);
            };

            this.ws.onmessage = (event) => {
                this.handleMessage(JSON.parse(event.data));
            };

            this.ws.onerror = (error) => {
                console.error('❌ Error en WebSocket:', error);
                this.updateConnectionStatus(false);
            };

            this.ws.onclose = () => {
                console.log('📴 WebSocket desconectado');
                this.connected = false;
                this.authenticated = false;
                this.updateConnectionStatus(false);
                this.intentarReconectar();
            };

        } catch (error) {
            console.error('❌ Error creando WebSocket:', error);
            this.updateConnectionStatus(false);
        }
    },

    /**
     * Manejar mensajes del servidor
     */
    handleMessage(message) {
        console.log('📨 Mensaje recibido:', message);

        switch (message.type) {
            case 'connected':
                this.socketId = message.socket_id;
                this.autenticar();
                break;

            case 'auth_success':
                this.authenticated = true;
                console.log('✅ Autenticado correctamente');
                // Si hay un ticket activo, unirse
                if (this.currentTicketId) {
                    this.unirseATicket(this.currentTicketId);
                }
                break;

            case 'ticket_joined':
                console.log('✅ Unido al ticket #' + message.ticket_id);
                this.currentTicketId = message.ticket_id;
                this.mostrarHistorial(message.historial);
                this.cambiarVista('chat');
                break;

            case 'new_message':
                this.agregarMensaje(message);
                // Si el panel está cerrado, mostrar notificación
                if (!document.getElementById('soportePanel').classList.contains('active')) {
                    this.mostrarNotificacion();
                }
                break;

            case 'user_typing':
                this.mostrarIndicadorEscritura(message);
                break;

            case 'user_joined':
                console.log('👤 Usuario se unió al ticket');
                break;

            case 'user_left':
                console.log('👋 Usuario salió del ticket');
                this.ocultarIndicadorEscritura();
                break;

            case 'ticket_notification':
                // Para operadores: notificación de nuevo ticket
                if (this.tipoUsuario === 'operador') {
                    this.mostrarNotificacion(message.mensaje);
                }
                break;

            case 'pong':
                // Respuesta a ping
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
            tipo_usuario: this.tipoUsuario || 'usuario',
            session_id: this.sessionId
        };

        console.log('🔐 Enviando autenticación:', authMessage);
        this.enviarAlServidor(authMessage);
    },

    /**
     * Crear nuevo ticket
     */
    async crearTicket(event) {
        event.preventDefault();

        const asunto = document.getElementById('ticketAsunto').value.trim();
        const categoria = document.getElementById('ticketCategoria').value;
        const mensaje = document.getElementById('ticketMensaje').value.trim();

        if (!asunto || !mensaje) {
            this.mostrarError('Por favor completa todos los campos');
            return;
        }

        // Mostrar loading
        const submitBtn = event.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creando...';
        submitBtn.disabled = true;

        try {
            const response = await fetch(window.SOPORTE_API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'crear_ticket',
                    asunto: asunto,
                    categoria: categoria,
                    mensaje: mensaje
                })
            });

            const data = await response.json();

            if (data.success) {
                this.currentTicketId = data.ticket_id;

                // Limpiar formulario
                event.target.reset();

                // Unirse al ticket via WebSocket
                this.unirseATicket(data.ticket_id);
            } else {
                throw new Error(data.message || 'Error al crear ticket');
            }

        } catch (error) {
            console.error('❌ Error creando ticket:', error);
            this.mostrarError('No se pudo crear el ticket. Intenta nuevamente.');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    },

    /**
     * Unirse a un ticket
     */
    unirseATicket(ticketId) {
        if (!this.connected || !this.authenticated) {
            console.warn('⚠️ No conectado o no autenticado');
            return;
        }

        const message = {
            type: 'join_ticket',
            ticket_id: parseInt(ticketId)
        };

        console.log('🎫 Uniéndose al ticket:', message);
        this.enviarAlServidor(message);
    },

    /**
     * Enviar mensaje (versión con n8n)
     */
    async enviarMensaje() {
        const input = document.getElementById('chatMensajeInput');
        const mensaje = input.value.trim();

        if (!mensaje) return;

        if (!this.currentTicketId) {
            this.mostrarError('No hay un ticket activo');
            return;
        }

        // Obtener nombre del usuario
        const nombreUsuario = document.getElementById('soporteWidget').dataset.usuarioNombre || 'Usuario';

        // Agregar mensaje del usuario inmediatamente
        this.agregarMensaje({
            remitente_tipo: 'usuario',
            remitente_nombre: nombreUsuario,
            mensaje: mensaje,
            created_at: new Date().toISOString()
        });

        // Limpiar input
        input.value = '';

        // Mostrar indicador "escribiendo..."
        this.mostrarIndicadorEscritura({ is_typing: true });

        try {
            // Enviar a n8n a través de nuestra API
            const response = await fetch(window.N8N_WEBHOOK_URL || '/api/n8n-webhook.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    usuario_id: this.usuarioId,
                    usuario_nombre: nombreUsuario,
                    ticket_id: this.currentTicketId,
                    mensaje: mensaje,
                    session_id: this.sessionId
                })
            });

            const data = await response.json();

            // Ocultar indicador
            this.ocultarIndicadorEscritura();

            // Agregar respuesta del agente IA
            if (data.success && data.respuesta) {
                this.agregarMensaje({
                    remitente_tipo: 'agente_ia',
                    remitente_nombre: data.agente_nombre || 'Asistente Virtual',
                    mensaje: data.respuesta,
                    created_at: new Date().toISOString()
                });
            } else if (!data.success) {
                this.mostrarError(data.message || 'No se pudo enviar el mensaje');
            }

        } catch (error) {
            console.error('❌ Error comunicando con el servidor:', error);
            this.ocultarIndicadorEscritura();
            this.mostrarError('No se pudo enviar el mensaje. Intenta nuevamente.');
        }
    },

    /**
     * Agregar mensaje al chat
     */
    agregarMensaje(mensaje) {
        const container = document.getElementById('chatMensajes');
        if (!container) return;

        const isMine = mensaje.remitente_tipo === (this.tipoUsuario || 'usuario');
        const messageDiv = document.createElement('div');
        messageDiv.className = `chat-mensaje ${isMine ? 'mensaje-mio' : 'mensaje-otro'}`;

        const time = mensaje.created_at ? this.formatearFecha(mensaje.created_at) : 'Enviando...';

        messageDiv.innerHTML = `
            <div class="mensaje-header">
                <span class="mensaje-autor">${this.escapeHtml(mensaje.remitente_nombre)}</span>
                <span class="mensaje-hora">${time}</span>
            </div>
            <div class="mensaje-contenido">${this.escapeHtml(mensaje.mensaje)}</div>
        `;

        container.appendChild(messageDiv);

        // Scroll al final
        container.scrollTop = container.scrollHeight;

        // Ocultar indicador de escritura
        this.ocultarIndicadorEscritura();
    },

    /**
     * Mostrar historial de mensajes
     */
    mostrarHistorial(mensajes) {
        const container = document.getElementById('chatMensajes');
        if (!container) return;

        container.innerHTML = '';

        if (mensajes && mensajes.length > 0) {
            mensajes.forEach(mensaje => {
                this.agregarMensaje(mensaje);
            });
        } else {
            container.innerHTML = `
                <div class="chat-vacio">
                    <i class="fas fa-comments fa-3x mb-3 opacity-25"></i>
                    <p>Inicia la conversación</p>
                </div>
            `;
        }
    },

    /**
     * Manejar indicador de escritura
     */
    handleTyping() {
        if (!this.connected || !this.currentTicketId) return;

        // Si no estaba escribiendo, enviar inicio
        if (!this.isTyping) {
            this.isTyping = true;
            this.enviarAlServidor({
                type: 'typing',
                is_typing: true
            });
        }

        // Resetear timeout
        clearTimeout(this.typingTimeout);
        this.typingTimeout = setTimeout(() => {
            this.detenerTyping();
        }, 2000);
    },

    /**
     * Detener indicador de escritura
     */
    detenerTyping() {
        if (this.isTyping) {
            this.isTyping = false;
            this.enviarAlServidor({
                type: 'typing',
                is_typing: false
            });
        }
    },

    /**
     * Mostrar indicador de escritura
     */
    mostrarIndicadorEscritura(data) {
        const typing = document.getElementById('chatTyping');
        if (!typing) return;

        if (data.is_typing) {
            typing.style.display = 'flex';
            typing.innerHTML = `
                <div class="typing-indicator">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <span class="typing-text">Escribiendo...</span>
            `;
        } else {
            this.ocultarIndicadorEscritura();
        }
    },

    /**
     * Ocultar indicador de escritura
     */
    ocultarIndicadorEscritura() {
        const typing = document.getElementById('chatTyping');
        if (typing) {
            typing.style.display = 'none';
        }
    },

    /**
     * Marcar mensajes como leídos
     */
    marcarComoLeido() {
        if (!this.currentTicketId) return;

        this.enviarAlServidor({
            type: 'mark_read',
            ticket_id: this.currentTicketId
        });

        // Limpiar badge
        const badge = document.getElementById('soporteBadge');
        if (badge) {
            badge.style.display = 'none';
            badge.textContent = '0';
        }
    },

    /**
     * Mostrar notificación
     */
    mostrarNotificacion(mensaje = null) {
        const badge = document.getElementById('soporteBadge');
        if (badge) {
            const count = parseInt(badge.textContent) || 0;
            badge.textContent = count + 1;
            badge.style.display = 'flex';
        }

        // Reproducir sonido (opcional)
        // const audio = new Audio('/assets/sounds/notification.mp3');
        // audio.play().catch(() => {});
    },

    /**
     * Cargar FAQs
     */
    async cargarFAQs() {
        console.log('📋 Cargando FAQs desde:', window.SOPORTE_API_URL + '?action=get_faqs');
        try {
            const response = await fetch(window.SOPORTE_API_URL + '?action=get_faqs');
            console.log('📡 Respuesta recibida:', response.status);
            const data = await response.json();
            console.log('📊 Datos FAQs:', data);

            if (data.success && data.data && data.data.faqs) {
                console.log('✅ Renderizando', data.data.faqs.length, 'FAQs');
                this.renderizarFAQs(data.data.faqs);
            } else if (data.success && data.faqs) {
                console.log('✅ Renderizando', data.faqs.length, 'FAQs (formato alternativo)');
                this.renderizarFAQs(data.faqs);
            } else {
                console.warn('⚠️ No se encontraron FAQs en la respuesta');
            }
        } catch (error) {
            console.error('❌ Error cargando FAQs:', error);
        }
    },

    /**
     * Renderizar FAQs
     */
    renderizarFAQs(faqs) {
        const container = document.getElementById('faqList');
        console.log('🎨 Renderizando FAQs, contenedor:', container);
        if (!container) {
            console.error('❌ Contenedor faqList no encontrado!');
            return;
        }

        container.innerHTML = '';

        if (!faqs || faqs.length === 0) {
            container.innerHTML = '<p class="text-center text-muted p-4">No hay preguntas frecuentes disponibles.</p>';
            return;
        }

        console.log('📝 Renderizando', faqs.length, 'FAQs');
        faqs.forEach((faq, index) => {
            console.log(`FAQ ${index + 1}:`, faq);
            const faqCard = document.createElement('div');
            faqCard.className = 'faq-item';
            faqCard.dataset.pregunta = faq.pregunta.toLowerCase();
            faqCard.dataset.respuesta = faq.respuesta.toLowerCase();

            faqCard.innerHTML = `
                <div class="faq-question">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-question-circle" style="color: #667eea;"></i>
                        <span>${this.escapeHtml(faq.pregunta)}</span>
                    </div>
                    <i class="fas fa-chevron-down" style="color: #667eea; transition: transform 0.3s;"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        ${this.escapeHtml(faq.respuesta)}
                    </div>
                </div>
            `;

            faqCard.addEventListener('click', () => {
                faqCard.classList.toggle('active');
                // Rotar la flecha
                const arrow = faqCard.querySelector('.fa-chevron-down');
                if (arrow) {
                    arrow.style.transform = faqCard.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
                }
            });

            container.appendChild(faqCard);
        });

        console.log('✅ FAQs renderizadas. Total en DOM:', container.children.length);
    },

    /**
     * Buscar FAQs
     */
    buscarFAQ(query) {
        const items = document.querySelectorAll('.faq-item');
        const searchTerm = query.toLowerCase().trim();

        items.forEach(item => {
            const pregunta = item.dataset.pregunta;
            const respuesta = item.dataset.respuesta;

            if (searchTerm === '' || pregunta.includes(searchTerm) || respuesta.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    },

    /**
     * Mostrar vista de FAQs
     */
    mostrarFAQ() {
        this.cambiarVista('faq');
        // Cargar FAQs si aún no se han cargado
        const container = document.getElementById('faqList');
        if (container && container.children.length === 0) {
            this.cargarFAQs();
        }
    },

    /**
     * Iniciar chat (mostrar formulario)
     */
    iniciarChat() {
        this.cambiarVista('formulario');
    },

    /**
     * Iniciar chat con IA (automático, sin formulario)
     * Disponible para todos, sin necesidad de autenticación
     */
    async iniciarChatIA() {
        console.log('🤖 Iniciando chat con IA...');

        // Generar ID anónimo si no está autenticado
        if (!this.usuarioId) {
            // Generar o recuperar ID de usuario anónimo
            let anonId = localStorage.getItem('anon_user_id');
            if (!anonId) {
                anonId = 'anon_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                localStorage.setItem('anon_user_id', anonId);
            }
            this.usuarioId = anonId;
            console.log('👤 Usuario anónimo:', anonId);
        }

        // Mostrar loading en el panel
        const panelContent = document.querySelector('.soporte-content');
        const originalContent = panelContent.innerHTML;
        
        panelContent.innerHTML = `
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 400px;">
                <i class="fas fa-robot fa-3x mb-3" style="color: #667eea;"></i>
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p style="color: #667eea; font-weight: 500;">Conectando con Asistente Virtual...</p>
            </div>
        `;

        try {
            // Debug: Verificar que tenemos usuario_id
            console.log('🔍 Debug Chat IA:');
            console.log('- Usuario ID:', this.usuarioId);
            console.log('- API URL:', window.SOPORTE_API_URL);
            
            // Crear ticket automático para Chat con IA
            const requestBody = {
                action: 'crear_ticket',
                asunto: 'Chat con IA - Consulta',
                categoria: 'general',
                mensaje: 'Iniciando conversación con asistente virtual',
                usuario_id: this.usuarioId // Incluir ID (puede ser anónimo)
            };
            
            console.log('📤 Enviando:', requestBody);
            
            const response = await fetch(window.SOPORTE_API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestBody)
            });

            console.log('📥 Response status:', response.status);
            
            const data = await response.json();
            console.log('📥 Response data:', data);

            if (data.success) {
                this.currentTicketId = data.ticket_id;
                console.log('✅ Ticket creado:', this.currentTicketId);

                // Restaurar contenido original
                panelContent.innerHTML = originalContent;

                // Cambiar a vista de chat
                this.cambiarVista('chat');

                // Limpiar mensajes previos
                const chatContainer = document.getElementById('chatMensajes');
                if (chatContainer) {
                    chatContainer.innerHTML = '';
                }

                // Agregar mensaje de bienvenida de la IA
                setTimeout(() => {
                    this.agregarMensaje({
                        remitente_tipo: 'agente_ia',
                        remitente_nombre: 'Asistente Virtual',
                        mensaje: '¡Hola! 👋 Soy tu asistente virtual de Doctor Frontera.\n\nPuedo ayudarte con:\n\n🩺 Buscar médicos por especialidad\n📍 Encontrar médicos en tu ciudad\n⭐ Recomendarte los mejores profesionales\n📅 Información sobre horarios y disponibilidad\n💬 Responder tus preguntas generales\n\n¿En qué puedo ayudarte hoy?',
                        created_at: new Date().toISOString()
                    });
                }, 500);

            } else {
                throw new Error(data.message || 'Error al crear ticket');
            }

        } catch (error) {
            console.error('❌ Error iniciando chat con IA:', error);
            
            // Restaurar contenido
            panelContent.innerHTML = originalContent;
            
            this.mostrarError('No se pudo conectar con el asistente virtual. Intenta nuevamente.');
        }
    },

    /**
     * Mostrar contacto
     */
    mostrarContacto() {
        this.cambiarVista('contacto');
    },

    /**
     * Volver a inicio
     */
    volverInicio() {
        this.cambiarVista('inicio');
    },

    /**
     * Filtrar FAQs
     */
    filtrarFAQ(query) {
        this.buscarFAQ(query);
    },

    /**
     * Cambiar vista
     */
    cambiarVista(nombreVista) {
        console.log('🔄 Cambiando a vista:', nombreVista);

        // Ocultar todas las vistas
        document.querySelectorAll('.soporte-view').forEach(view => {
            view.classList.remove('active');
        });

        // Mapeo de nombres de vista a IDs (para manejar casos especiales como FAQ)
        const viewIds = {
            'inicio': 'soporteInicio',
            'faq': 'soporteFAQ',
            'formulario': 'soporteFormulario',
            'chat': 'soporteChat',
            'contacto': 'soporteContacto'
        };

        // Mostrar vista solicitada
        const vistaId = viewIds[nombreVista];
        const vista = document.getElementById(vistaId);

        console.log('🔍 Buscando vista:', vistaId, 'Encontrada:', !!vista);

        if (vista) {
            vista.classList.add('active');
            this.currentView = nombreVista;
            console.log('✅ Vista activada:', vistaId);
        } else {
            console.error('❌ Vista no encontrada:', vistaId);
        }

        // Actualizar título
        const titles = {
            'inicio': 'Centro de Soporte',
            'faq': 'Preguntas Frecuentes',
            'formulario': 'Iniciar Chat',
            'chat': 'Chat de Soporte',
            'contacto': 'Contacto'
        };

        const titleElement = document.querySelector('.soporte-header-text h3');
        if (titleElement) {
            titleElement.textContent = titles[nombreVista] || 'Soporte';
        }
    },

    /**
     * Enviar mensaje al servidor WebSocket
     */
    enviarAlServidor(data) {
        if (!this.ws || this.ws.readyState !== WebSocket.OPEN) {
            console.warn('⚠️ WebSocket no conectado');
            return false;
        }

        try {
            this.ws.send(JSON.stringify(data));
            return true;
        } catch (error) {
            console.error('❌ Error enviando mensaje:', error);
            return false;
        }
    },

    /**
     * Intentar reconectar
     */
    intentarReconectar() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts) {
            console.error('❌ Máximo de intentos de reconexión alcanzado');
            this.mostrarError('No se pudo conectar al servidor. Recarga la página.');
            return;
        }

        this.reconnectAttempts++;
        const delay = this.reconnectDelay * this.reconnectAttempts;

        console.log(`🔄 Intentando reconectar en ${delay}ms... (intento ${this.reconnectAttempts}/${this.maxReconnectAttempts})`);

        setTimeout(() => {
            this.conectarWebSocket();
        }, delay);
    },

    /**
     * Actualizar estado de conexión en UI
     */
    updateConnectionStatus(connected) {
        const statusElements = document.querySelectorAll('.connection-status');
        statusElements.forEach(el => {
            if (connected) {
                el.innerHTML = '<i class="fas fa-circle text-success me-1"></i>Conectado';
            } else {
                el.innerHTML = '<i class="fas fa-circle text-danger me-1"></i>Desconectado';
            }
        });
    },

    /**
     * Mostrar error
     */
    mostrarError(mensaje) {
        // Puedes usar un sistema de notificaciones toast aquí
        console.error('❌', mensaje);
        alert(mensaje); // Temporal
    },

    /**
     * Formatear fecha
     */
    formatearFecha(fecha) {
        const date = new Date(fecha);
        const now = new Date();
        const diff = now - date;

        // Si es hoy
        if (diff < 86400000 && date.getDate() === now.getDate()) {
            return date.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        }

        // Si es ayer
        const yesterday = new Date(now);
        yesterday.setDate(yesterday.getDate() - 1);
        if (date.getDate() === yesterday.getDate()) {
            return 'Ayer ' + date.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        }

        // Otra fecha
        return date.toLocaleDateString('es-MX', {
            day: '2-digit',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    /**
     * Escapar HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    /**
     * Ping periódico para mantener conexión viva
     */
    startPing() {
        setInterval(() => {
            if (this.connected) {
                this.enviarAlServidor({ type: 'ping' });
            }
        }, 30000); // Cada 30 segundos
    }
};

// Inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        SoporteWidget.init();
        SoporteWidget.startPing();
    });
} else {
    SoporteWidget.init();
    SoporteWidget.startPing();
}

// Exponer globalmente para uso en HTML
window.SoporteWidget = SoporteWidget;
