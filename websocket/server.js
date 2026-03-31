/**
 * Servidor WebSocket para Sistema de Soporte en Tiempo Real
 * Doctor Frontera
 */

const WebSocket = require('ws');
const http = require('http');
const mysql = require('mysql2/promise');
const url = require('url');

// Configuración
const PORT = process.env.WS_PORT || 8080;
const DB_CONFIG = {
    host: 'localhost',
    user: 'vacunam1_drfrontera',
    password: '@Alan935gg2k25',
    database: 'vacunam1_doctor_frontera',
    charset: 'utf8mb4',
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
};

// Pool de conexiones MySQL
const pool = mysql.createPool(DB_CONFIG);

// Crear servidor HTTP
const server = http.createServer();

// Crear servidor WebSocket
const wss = new WebSocket.Server({ server });

// Almacenar conexiones activas
const connections = new Map(); // Map<socket_id, {ws, usuario_id, tipo, ticket_id}>
const ticketRooms = new Map(); // Map<ticket_id, Set<socket_id>>

console.log('🚀 Iniciando servidor WebSocket para Soporte...');

/**
 * Broadcast a un ticket específico
 */
function broadcastToTicket(ticketId, message, excludeSocketId = null) {
    const room = ticketRooms.get(ticketId);
    if (!room) return;

    room.forEach(socketId => {
        if (socketId === excludeSocketId) return;

        const conn = connections.get(socketId);
        if (conn && conn.ws.readyState === WebSocket.OPEN) {
            conn.ws.send(JSON.stringify(message));
        }
    });
}

/**
 * Broadcast a todos los operadores
 */
function broadcastToOperators(message, excludeSocketId = null) {
    connections.forEach((conn, socketId) => {
        if (socketId === excludeSocketId) return;
        if (conn.tipo === 'operador' && conn.ws.readyState === WebSocket.OPEN) {
            conn.ws.send(JSON.stringify(message));
        }
    });
}

/**
 * Guardar mensaje en base de datos
 */
async function guardarMensaje(ticketId, usuarioId, remitentetipo, remitenteNombre, mensaje) {
    try {
        const [result] = await pool.execute(
            `INSERT INTO chat_mensajes (ticket_id, usuario_id, remitente_tipo, remitente_nombre, mensaje, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())`,
            [ticketId, usuarioId, remitente_tipo, remitenteNombre, mensaje]
        );

        // Actualizar última actividad del ticket
        await pool.execute(
            `UPDATE tickets_soporte SET ultima_actividad = NOW() WHERE id = ?`,
            [ticketId]
        );

        return result.insertId;
    } catch (error) {
        console.error('❌ Error guardando mensaje:', error);
        throw error;
    }
}

/**
 * Obtener historial de mensajes
 */
async function obtenerHistorialMensajes(ticketId, limit = 50) {
    try {
        const [rows] = await pool.execute(
            `SELECT id, usuario_id, remitente_tipo, remitente_nombre, mensaje,
                    leido, created_at
             FROM chat_mensajes
             WHERE ticket_id = ?
             ORDER BY created_at DESC
             LIMIT ?`,
            [ticketId, limit]
        );
        return rows.reverse();
    } catch (error) {
        console.error('❌ Error obteniendo historial:', error);
        return [];
    }
}

/**
 * Marcar mensajes como leídos
 */
async function marcarComoLeido(ticketId, usuarioId, tipoUsuario) {
    try {
        // Marcar como leídos todos los mensajes que NO son del usuario actual
        const remitenteContrario = tipoUsuario === 'operador' ? 'usuario' : 'operador';

        await pool.execute(
            `UPDATE chat_mensajes
             SET leido = 1, leido_at = NOW()
             WHERE ticket_id = ? AND remitente_tipo = ? AND leido = 0`,
            [ticketId, remitenteContrario]
        );
    } catch (error) {
        console.error('❌ Error marcando como leído:', error);
    }
}

/**
 * Actualizar estado del operador
 */
async function actualizarEstadoOperador(usuarioId, estado) {
    try {
        await pool.execute(
            `UPDATE operadores_soporte
             SET estado = ?, ultima_actividad = NOW()
             WHERE usuario_id = ?`,
            [estado, usuarioId]
        );
    } catch (error) {
        console.error('❌ Error actualizando estado operador:', error);
    }
}

/**
 * Registrar sesión WebSocket
 */
async function registrarSesion(sessionId, usuarioId, tipoUsuario, socketId, ticketId = null) {
    try {
        await pool.execute(
            `INSERT INTO websocket_sesiones (session_id, usuario_id, tipo_usuario, socket_id, ticket_id, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                socket_id = VALUES(socket_id),
                ticket_id = VALUES(ticket_id),
                ultima_actividad = NOW()`,
            [sessionId, usuarioId, tipoUsuario, socketId, ticketId]
        );
    } catch (error) {
        console.error('❌ Error registrando sesión:', error);
    }
}

/**
 * Eliminar sesión WebSocket
 */
async function eliminarSesion(socketId) {
    try {
        await pool.execute(
            `DELETE FROM websocket_sesiones WHERE socket_id = ?`,
            [socketId]
        );
    } catch (error) {
        console.error('❌ Error eliminando sesión:', error);
    }
}

// Manejo de conexiones WebSocket
wss.on('connection', (ws, req) => {
    const socketId = generateSocketId();
    const params = url.parse(req.url, true).query;

    console.log(`📱 Nueva conexión: ${socketId}`);

    // Almacenar conexión inicial
    connections.set(socketId, {
        ws,
        usuario_id: null,
        tipo: 'invitado',
        ticket_id: null,
        session_id: null
    });

    // Enviar ID de socket al cliente
    ws.send(JSON.stringify({
        type: 'connected',
        socket_id: socketId,
        timestamp: new Date().toISOString()
    }));

    // Manejo de mensajes entrantes
    ws.on('message', async (data) => {
        try {
            const message = JSON.parse(data);
            const conn = connections.get(socketId);

            switch (message.type) {
                case 'auth':
                    // Autenticar usuario
                    conn.usuario_id = message.usuario_id;
                    conn.tipo = message.tipo_usuario; // 'usuario' o 'operador'
                    conn.session_id = message.session_id;

                    await registrarSesion(
                        message.session_id,
                        message.usuario_id,
                        message.tipo_usuario,
                        socketId
                    );

                    if (message.tipo_usuario === 'operador') {
                        await actualizarEstadoOperador(message.usuario_id, 'disponible');
                    }

                    ws.send(JSON.stringify({
                        type: 'auth_success',
                        usuario_id: message.usuario_id,
                        tipo: message.tipo_usuario
                    }));

                    console.log(`✅ Autenticado: ${message.tipo_usuario} #${message.usuario_id}`);
                    break;

                case 'join_ticket':
                    // Unirse a un ticket (sala)
                    const ticketId = message.ticket_id;
                    conn.ticket_id = ticketId;

                    if (!ticketRooms.has(ticketId)) {
                        ticketRooms.set(ticketId, new Set());
                    }
                    ticketRooms.get(ticketId).add(socketId);

                    // Actualizar sesión con ticket
                    await registrarSesion(
                        conn.session_id,
                        conn.usuario_id,
                        conn.tipo,
                        socketId,
                        ticketId
                    );

                    // Enviar historial
                    const historial = await obtenerHistorialMensajes(ticketId);

                    ws.send(JSON.stringify({
                        type: 'ticket_joined',
                        ticket_id: ticketId,
                        historial: historial
                    }));

                    // Marcar mensajes como leídos
                    await marcarComoLeido(ticketId, conn.usuario_id, conn.tipo);

                    // Notificar a otros usuarios del ticket
                    broadcastToTicket(ticketId, {
                        type: 'user_joined',
                        usuario_id: conn.usuario_id,
                        tipo: conn.tipo
                    }, socketId);

                    console.log(`📥 Usuario unido al ticket #${ticketId}`);
                    break;

                case 'send_message':
                    // Enviar mensaje
                    const msgTicketId = conn.ticket_id || message.ticket_id;

                    if (!msgTicketId) {
                        ws.send(JSON.stringify({ type: 'error', message: 'No ticket specified' }));
                        break;
                    }

                    // Guardar en DB
                    const mensajeId = await guardarMensaje(
                        msgTicketId,
                        conn.usuario_id,
                        conn.tipo,
                        message.remitente_nombre,
                        message.mensaje
                    );

                    const nuevoMensaje = {
                        type: 'new_message',
                        id: mensajeId,
                        ticket_id: msgTicketId,
                        usuario_id: conn.usuario_id,
                        remitente_tipo: conn.tipo,
                        remitente_nombre: message.remitente_nombre,
                        mensaje: message.mensaje,
                        created_at: new Date().toISOString()
                    };

                    // Broadcast a todos en el ticket
                    broadcastToTicket(msgTicketId, nuevoMensaje);

                    // Si es mensaje de usuario, notificar a operadores
                    if (conn.tipo === 'usuario') {
                        broadcastToOperators({
                            type: 'ticket_notification',
                            ticket_id: msgTicketId,
                            mensaje: 'Nuevo mensaje en ticket #' + msgTicketId
                        });
                    }

                    console.log(`💬 Mensaje en ticket #${msgTicketId}`);
                    break;

                case 'typing':
                    // Indicador de escritura
                    if (conn.ticket_id) {
                        broadcastToTicket(conn.ticket_id, {
                            type: 'user_typing',
                            usuario_id: conn.usuario_id,
                            tipo: conn.tipo,
                            is_typing: message.is_typing
                        }, socketId);
                    }
                    break;

                case 'mark_read':
                    // Marcar mensajes como leídos
                    await marcarComoLeido(message.ticket_id, conn.usuario_id, conn.tipo);
                    break;

                case 'ping':
                    // Ping para mantener conexión viva
                    ws.send(JSON.stringify({ type: 'pong' }));
                    break;
            }
        } catch (error) {
            console.error('❌ Error procesando mensaje:', error);
            ws.send(JSON.stringify({
                type: 'error',
                message: 'Error procesando mensaje'
            }));
        }
    });

    // Manejo de desconexión
    ws.on('close', async () => {
        const conn = connections.get(socketId);

        if (conn) {
            // Remover de sala de ticket
            if (conn.ticket_id && ticketRooms.has(conn.ticket_id)) {
                ticketRooms.get(conn.ticket_id).delete(socketId);

                // Notificar salida
                broadcastToTicket(conn.ticket_id, {
                    type: 'user_left',
                    usuario_id: conn.usuario_id,
                    tipo: conn.tipo
                });
            }

            // Actualizar estado de operador
            if (conn.tipo === 'operador' && conn.usuario_id) {
                await actualizarEstadoOperador(conn.usuario_id, 'offline');
            }

            // Eliminar sesión
            await eliminarSesion(socketId);
        }

        connections.delete(socketId);
        console.log(`📤 Desconectado: ${socketId}`);
    });

    // Manejo de errores
    ws.on('error', (error) => {
        console.error(`❌ Error en conexión ${socketId}:`, error);
    });
});

// Generar ID único para socket
function generateSocketId() {
    return `sock_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
}

// Limpieza de sesiones antiguas cada 5 minutos
setInterval(async () => {
    try {
        await pool.execute(
            `DELETE FROM websocket_sesiones
             WHERE ultima_actividad < DATE_SUB(NOW(), INTERVAL 30 MINUTE)`
        );
    } catch (error) {
        console.error('❌ Error limpiando sesiones antiguas:', error);
    }
}, 5 * 60 * 1000);

// Iniciar servidor
server.listen(PORT, () => {
    console.log(`✅ Servidor WebSocket escuchando en puerto ${PORT}`);
    console.log(`📡 ws://localhost:${PORT}`);
});

// Manejo de señales para cierre graceful
process.on('SIGTERM', () => {
    console.log('📴 Cerrando servidor...');
    wss.clients.forEach(client => {
        client.close();
    });
    server.close(() => {
        pool.end();
        process.exit(0);
    });
});
