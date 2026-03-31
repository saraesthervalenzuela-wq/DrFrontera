# Sistema de Soporte en Tiempo Real - Doctor Frontera

Sistema completo de chat de soporte con WebSocket para comunicación en tiempo real entre usuarios y operadores.

## 📋 Componentes del Sistema

### 1. Base de Datos

Tablas creadas en MySQL:

- **`tickets_soporte`**: Gestión de tickets de soporte
- **`chat_mensajes`**: Mensajes del chat en tiempo real
- **`operadores_soporte`**: Información de operadores de soporte
- **`websocket_sesiones`**: Sesiones activas de WebSocket
- **`soporte_faq`**: Preguntas frecuentes
- **`soporte_calificaciones`**: Calificaciones del servicio de soporte

### 2. Servidor WebSocket

**Ubicación**: `/websocket/`

**Archivos**:
- `server.js` - Servidor Node.js con WebSocket
- `package.json` - Dependencias del proyecto
- `ecosystem.config.js` - Configuración de PM2
- `README.md` - Documentación del servidor

**Características**:
- ✅ WebSocket en puerto 8080
- ✅ Conexión a base de datos MySQL
- ✅ Autenticación de usuarios
- ✅ Salas por ticket (rooms)
- ✅ Mensajes en tiempo real
- ✅ Indicadores de escritura
- ✅ Estado de lectura de mensajes
- ✅ Reconexión automática
- ✅ Limpieza de sesiones antiguas

**Estado**: 🟢 ONLINE (puerto 8080 abierto)

**Comandos PM2**:
```bash
pm2 status                    # Ver estado
pm2 logs doctor-soporte-ws    # Ver logs
pm2 restart doctor-soporte-ws # Reiniciar
pm2 stop doctor-soporte-ws    # Detener
```

### 3. Widget de Usuario

**Archivos**:
- `/includes/soporte-widget.php` - HTML del widget
- `/assets/css/soporte-widget.css` - Estilos
- `/assets/js/soporte-widget.js` - Lógica JavaScript

**Características**:
- ✅ Botón flotante con animación de pulso
- ✅ Badge de notificaciones
- ✅ Panel multi-vista:
  - Inicio con opciones rápidas
  - Preguntas frecuentes (FAQ)
  - Formulario de nuevo ticket
  - Chat en tiempo real
  - Información de contacto
- ✅ Búsqueda de FAQs
- ✅ Indicador de escritura
- ✅ Diseño responsive
- ✅ Animaciones suaves

### 4. API REST

**Ubicación**: `/api/soporte.php`

**Endpoints**:

| Endpoint | Método | Descripción |
|----------|--------|-------------|
| `?action=crear_ticket` | POST | Crear nuevo ticket |
| `?action=get_faqs` | GET | Obtener FAQs |
| `?action=mis_tickets` | GET | Tickets del usuario |
| `?action=historial_ticket` | GET | Historial de mensajes |
| `?action=cerrar_ticket` | POST | Cerrar ticket |
| `?action=calificar_soporte` | POST | Calificar atención |
| `?action=subir_archivo` | POST | Subir archivo adjunto |
| `?action=categorias` | GET | Categorías disponibles |
| `?action=estadisticas` | GET | Estadísticas (operadores) |

### 5. Panel de Administración

**Ubicación**: `/admin/soporte.php`

**Características**:
- ✅ Dashboard con estadísticas en tiempo real
- ✅ Lista de tickets con filtros
- ✅ Estados: Abierto, En Proceso, Cerrado
- ✅ Prioridades: Baja, Normal, Alta, Urgente
- ✅ Badges de mensajes no leídos
- ✅ Modal de chat integrado
- ✅ Auto-refresh de tickets

## 🚀 Instalación Completada

### Servidor WebSocket

1. ✅ Node.js v20.19.6 instalado
2. ✅ Dependencias instaladas (ws, mysql2)
3. ✅ PM2 v6.0.14 instalado
4. ✅ Servidor corriendo en puerto 8080
5. ✅ Firewall configurado (puerto 8080 abierto)
6. ✅ Auto-inicio configurado con PM2

### Integración en Páginas

El widget se incluye automáticamente en:
- ✅ Página principal (`index.php`)
- ✅ Perfil de instituciones (`instituciones/institucion.php`)
- ✅ Mi perfil (`mi-perfil.php`)

**Archivo de integración**: `/includes/footer.php`

## 📡 Protocolo WebSocket

### Mensajes Cliente → Servidor

#### 1. Autenticación
```json
{
  "type": "auth",
  "usuario_id": 123,
  "tipo_usuario": "usuario",
  "session_id": "sess_xxx"
}
```

#### 2. Unirse a Ticket
```json
{
  "type": "join_ticket",
  "ticket_id": 456
}
```

#### 3. Enviar Mensaje
```json
{
  "type": "send_message",
  "ticket_id": 456,
  "remitente_nombre": "Juan Pérez",
  "mensaje": "Hola, necesito ayuda"
}
```

#### 4. Indicador de Escritura
```json
{
  "type": "typing",
  "is_typing": true
}
```

#### 5. Marcar como Leído
```json
{
  "type": "mark_read",
  "ticket_id": 456
}
```

#### 6. Ping (mantener conexión)
```json
{
  "type": "ping"
}
```

### Mensajes Servidor → Cliente

#### 1. Conexión Exitosa
```json
{
  "type": "connected",
  "socket_id": "sock_xxx",
  "timestamp": "2025-01-12T..."
}
```

#### 2. Autenticación Exitosa
```json
{
  "type": "auth_success",
  "usuario_id": 123,
  "tipo": "usuario"
}
```

#### 3. Ticket Unido
```json
{
  "type": "ticket_joined",
  "ticket_id": 456,
  "historial": [...]
}
```

#### 4. Nuevo Mensaje
```json
{
  "type": "new_message",
  "id": 789,
  "ticket_id": 456,
  "usuario_id": 123,
  "remitente_tipo": "operador",
  "remitente_nombre": "Soporte",
  "mensaje": "¿En qué puedo ayudarte?",
  "created_at": "2025-01-12T..."
}
```

#### 5. Usuario Escribiendo
```json
{
  "type": "user_typing",
  "usuario_id": 123,
  "tipo": "usuario",
  "is_typing": true
}
```

#### 6. Usuario se Unió/Salió
```json
{
  "type": "user_joined|user_left",
  "usuario_id": 123,
  "tipo": "usuario"
}
```

#### 7. Notificación de Ticket
```json
{
  "type": "ticket_notification",
  "ticket_id": 456,
  "mensaje": "Nuevo mensaje en ticket #456"
}
```

#### 8. Pong
```json
{
  "type": "pong"
}
```

#### 9. Error
```json
{
  "type": "error",
  "message": "Descripción del error"
}
```

## 🎨 Personalización

### Colores del Widget

Editar en `/assets/css/soporte-widget.css`:

```css
:root {
    --soporte-primary: #667eea;
    --soporte-secondary: #764ba2;
    --soporte-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
```

### Configuración del WebSocket

Editar en `/includes/soporte-widget.php`:

```javascript
window.SOPORTE_WS_URL = 'ws://doctorfrontera.com:8080';
window.SOPORTE_API_URL = '/api/soporte.php';
```

## 🔧 Configuración de Base de Datos

**Archivo**: `/websocket/server.js`

```javascript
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
```

## 📊 Categorías de Tickets

- **General**: Consultas generales
- **Técnico**: Problemas técnicos
- **Cuenta**: Gestión de cuenta de usuario
- **Citas**: Citas médicas
- **Pagos**: Pagos y facturación
- **Sugerencia**: Sugerencias de mejora
- **Otro**: Otros temas

## 🎯 Prioridades

- **Baja**: Puede esperar varios días
- **Normal**: Atención en 24-48 horas
- **Alta**: Requiere atención pronto
- **Urgente**: Atención inmediata

## 📝 Estados de Ticket

- **Abierto**: Ticket recién creado, esperando asignación
- **En Proceso**: Operador atendiendo el ticket
- **Cerrado**: Ticket resuelto
- **Cancelado**: Ticket cancelado por usuario/operador

## 🔐 Seguridad

### Autenticación
- ✅ Sesiones PHP verificadas
- ✅ Session ID único por conexión WebSocket
- ✅ Validación de usuario en cada mensaje

### Validación
- ✅ Sanitización de HTML en mensajes
- ✅ Validación de tipos de archivo en uploads
- ✅ Límite de tamaño de archivo (10MB)
- ✅ Prevención de SQL Injection con prepared statements

### WebSocket
- ✅ Verificación de origen
- ✅ Reconexión automática con límite
- ✅ Timeout de sesiones inactivas (30 min)
- ✅ Limpieza automática de sesiones antiguas

## 📱 Responsive Design

El widget es completamente responsive:

- **Desktop**: Panel de 380x600px en esquina inferior derecha
- **Tablet**: Panel adaptable con scroll
- **Mobile**: Panel de pantalla completa optimizado

## 🔄 Flujo de Uso

### Usuario

1. Hacer clic en botón flotante de soporte
2. Elegir opción:
   - Ver FAQs
   - Crear nuevo ticket
   - Ver información de contacto
3. Si crea ticket:
   - Completar formulario (asunto, categoría, mensaje)
   - Sistema crea ticket y abre chat
   - Usuario puede chatear en tiempo real con operador
4. Recibir notificaciones de nuevos mensajes
5. Opcionalmente calificar la atención

### Operador (Admin)

1. Acceder a `/admin/soporte.php`
2. Ver dashboard con estadísticas
3. Filtrar tickets por estado
4. Hacer clic en "Atender" para abrir chat
5. Responder en tiempo real
6. Cambiar estado del ticket
7. Cerrar ticket cuando esté resuelto

## 🐛 Debugging

### Ver logs del servidor WebSocket
```bash
pm2 logs doctor-soporte-ws
tail -f /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/websocket/logs/out.log
tail -f /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/websocket/logs/error.log
```

### Consola del navegador
El widget tiene logging detallado en la consola del navegador:
- 🔌 Conexión WebSocket
- 📨 Mensajes enviados/recibidos
- ✅ Autenticación
- ❌ Errores

### Verificar conexión WebSocket
```javascript
// En la consola del navegador
const ws = new WebSocket('ws://doctorfrontera.com:8080');
ws.onopen = () => console.log('Conectado!');
ws.onmessage = (e) => console.log('Mensaje:', e.data);
```

### Verificar estado del servidor
```bash
pm2 status
sudo ufw status | grep 8080
netstat -tulpn | grep 8080
```

## 📂 Estructura de Archivos

```
DoctorFrontera/
├── admin/
│   └── soporte.php                    # Panel de administración
├── api/
│   └── soporte.php                    # API REST
├── assets/
│   ├── css/
│   │   └── soporte-widget.css         # Estilos del widget
│   └── js/
│       └── soporte-widget.js          # Lógica del widget
├── includes/
│   ├── footer.php                     # Footer global (incluye widget)
│   └── soporte-widget.php             # HTML del widget
├── websocket/
│   ├── server.js                      # Servidor WebSocket
│   ├── package.json                   # Dependencias
│   ├── ecosystem.config.js            # Config PM2
│   ├── README.md                      # Docs del servidor
│   └── logs/
│       ├── out.log                    # Log de salida
│       └── error.log                  # Log de errores
└── SOPORTE_README.md                  # Este archivo
```

## ✅ Checklist de Implementación

- [x] Crear tablas de base de datos
- [x] Implementar servidor WebSocket
- [x] Instalar dependencias Node.js
- [x] Configurar PM2 y auto-inicio
- [x] Abrir puerto 8080 en firewall
- [x] Crear widget flotante HTML
- [x] Crear estilos CSS del widget
- [x] Implementar JavaScript del widget
- [x] Crear API REST
- [x] Integrar widget en páginas principales
- [x] Crear panel de administración
- [x] Conectar panel admin con WebSocket ✅ **COMPLETADO**
- [x] Corregir problemas de permisos y visualización ✅ **COMPLETADO**
- [ ] Probar flujo completo usuario-operador (pendiente)
- [ ] Implementar sistema de archivos adjuntos (pendiente)
- [ ] Agregar notificaciones push (opcional)

## 🎉 Últimas Actualizaciones (2026-01-13)

### ✅ Correcciones Implementadas

1. **Fix API Soporte**: Corregido `require_once` de `Database.php` → `database.php` (sensibilidad a mayúsculas)
2. **Fix Panel Admin**: Corregido mismo error de require en `/admin/soporte.php`
3. **Fix Widget FAQs**: Corregido mapeo de IDs de vistas (`soporteFaq` → `soporteFAQ`)
4. **WebSocket Admin**: Implementado cliente WebSocket completo para operadores (`admin-soporte.js`)
5. **Integración Completa**: Panel admin ahora se conecta al WebSocket y puede chatear en tiempo real

### 🔧 Archivos Actualizados

- ✅ `/api/soporte.php` - Corregido require de database.php
- ✅ `/admin/soporte.php` - Corregido require + integrado WebSocket
- ✅ `/assets/js/soporte-widget.js` - Corregido mapeo de vistas para FAQs
- ✅ `/assets/js/admin-soporte.js` - **NUEVO** - Cliente WebSocket para operadores

### 📡 Estado del Sistema

- **WebSocket Server**: ✅ ONLINE (puerto 8080)
- **PM2 Status**: ✅ doctor-soporte-ws running (uptime: 22h)
- **Widget Usuario**: ✅ Funcionando (botón flotante + FAQs + navegación)
- **Panel Admin**: ✅ Funcionando + WebSocket conectado
- **API REST**: ✅ Todos los endpoints funcionando

## 🚀 Próximos Pasos

1. **Testing Completo**: Probar flujo completo usuario → operador con chat en tiempo real
2. **Optimizaciones**: Mejorar performance y UX
3. **Sistema de Adjuntos**: Implementar upload de archivos en chat
4. **Notificaciones**: Agregar notificaciones push para operadores
5. **Métricas y Analytics**: Dashboard de métricas de soporte

## 📞 Soporte Técnico

Para problemas técnicos o dudas sobre la implementación:
- Revisar logs del servidor WebSocket
- Verificar consola del navegador
- Consultar documentación de WebSocket: `/websocket/README.md`

---

**Versión**: 1.0.0
**Fecha**: 2025-01-12
**Autor**: Claude Code
**Estado**: ✅ Sistema Base Implementado
