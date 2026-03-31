# Servidor WebSocket - Sistema de Soporte

Servidor WebSocket en Node.js para chat de soporte en tiempo real.

## Instalación

1. **Instalar Node.js y npm** (si no está instalado):
```bash
curl -fsSL https://deb.nodesource.com/setup_lts.x | sudo -E bash -
sudo apt-get install -y nodejs
```

2. **Verificar instalación**:
```bash
node --version
npm --version
```

3. **Instalar dependencias**:
```bash
cd /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/websocket
npm install
```

4. **Instalar PM2 globalmente** (administrador de procesos):
```bash
sudo npm install -g pm2
```

## Ejecución

### Desarrollo (con auto-reload):
```bash
npm run dev
```

### Producción con PM2:
```bash
# Iniciar
npm run pm2-start

# Ver logs
npm run pm2-logs

# Reiniciar
npm run pm2-restart

# Detener
npm run pm2-stop

# Ver estado
pm2 status
```

### Configurar PM2 para iniciarse con el sistema:
```bash
pm2 startup
pm2 save
```

## Configuración del Firewall

Abrir puerto 8080 para WebSocket:
```bash
sudo ufw allow 8080/tcp
```

## Verificar que está funcionando

```bash
# Ver logs en tiempo real
pm2 logs doctor-soporte-ws

# O con tail
tail -f /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/websocket/logs/out.log
```

## Probar conexión

Desde el navegador (consola de desarrollador):
```javascript
const ws = new WebSocket('ws://doctorfrontera.com:8080');
ws.onopen = () => console.log('Conectado!');
ws.onmessage = (e) => console.log('Mensaje:', e.data);
```

## Endpoints WebSocket

El servidor escucha en: `ws://doctorfrontera.com:8080`

## Tipos de Mensajes

### Cliente → Servidor:

1. **Autenticación**:
```json
{
  "type": "auth",
  "usuario_id": 123,
  "tipo_usuario": "usuario",
  "session_id": "sess_xxx"
}
```

2. **Unirse a Ticket**:
```json
{
  "type": "join_ticket",
  "ticket_id": 456
}
```

3. **Enviar Mensaje**:
```json
{
  "type": "send_message",
  "ticket_id": 456,
  "remitente_nombre": "Juan Pérez",
  "mensaje": "Hola, necesito ayuda"
}
```

4. **Indicador de Escritura**:
```json
{
  "type": "typing",
  "is_typing": true
}
```

### Servidor → Cliente:

1. **Conexión Exitosa**:
```json
{
  "type": "connected",
  "socket_id": "sock_xxx"
}
```

2. **Nuevo Mensaje**:
```json
{
  "type": "new_message",
  "id": 789,
  "ticket_id": 456,
  "remitente_nombre": "Operador",
  "mensaje": "¿En qué puedo ayudarte?"
}
```

3. **Usuario Escribiendo**:
```json
{
  "type": "user_typing",
  "usuario_id": 123,
  "tipo": "usuario",
  "is_typing": true
}
```

## Logs

Los logs se guardan en:
- `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/websocket/logs/out.log`
- `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/websocket/logs/error.log`

## Troubleshooting

### El servidor no inicia:
```bash
# Ver logs de error
pm2 logs doctor-soporte-ws --err

# Reiniciar
pm2 restart doctor-soporte-ws
```

### Problemas de conexión:
1. Verificar que el puerto 8080 esté abierto
2. Verificar firewall: `sudo ufw status`
3. Verificar que el servidor esté corriendo: `pm2 status`

### Base de datos no conecta:
1. Verificar credenciales en `server.js`
2. Verificar que MySQL esté corriendo: `sudo systemctl status mysql`
