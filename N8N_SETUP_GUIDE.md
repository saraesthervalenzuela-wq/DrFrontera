# 🤖 Guía de Configuración de n8n Cloud - Chatbot con IA

## 📋 Archivos Modificados y Creados

### ✅ Archivos Creados:
- `/api/n8n-chat.php` - API intermedia segura para n8n
- `/api/n8n-webhook.php` - Receptor de mensajes del frontend
- `/backups/20260113_214841/` - Respaldos de archivos originales

### ✅ Archivos Modificados:
- `/assets/js/soporte-widget.js` - Función `enviarMensaje()` ahora usa API

---

## 🔐 Token de Seguridad

**Token generado para autenticación entre n8n y la API:**

```
a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77
```

⚠️ **IMPORTANTE**: Este token debe configurarse en n8n Cloud en cada nodo HTTP Request.

---

## 📡 Endpoints Disponibles en `/api/n8n-chat.php`

Todos los endpoints requieren:
- **Método**: POST
- **Header**: `X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77`
- **Content-Type**: `application/json`

### 1. **Obtener Historial de Mensajes**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "get_historial",
  "ticket_id": 123
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "historial": [
      {
        "id": 1,
        "usuario_id": 45,
        "remitente_tipo": "usuario",
        "remitente_nombre": "Juan Pérez",
        "mensaje": "Hola, necesito ayuda",
        "leido": 0,
        "created_at": "2026-01-13 20:30:00"
      }
    ],
    "total": 10
  }
}
```

---

### 2. **Guardar Mensaje del Usuario**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "guardar_mensaje_usuario",
  "ticket_id": 123,
  "usuario_id": 45,
  "usuario_nombre": "Juan Pérez",
  "mensaje": "¿Cómo agendo una cita?"
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "mensaje_id": 456,
    "ticket_id": 123
  },
  "message": "Mensaje guardado"
}
```

---

### 3. **Guardar Respuesta de IA**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "guardar_respuesta_ia",
  "ticket_id": 123,
  "respuesta": "Para agendar una cita, ve a la sección de médicos...",
  "agente_nombre": "Asistente Virtual"
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "mensaje_id": 457,
    "ticket_id": 123
  },
  "message": "Respuesta guardada"
}
```

---

### 4. **Actualizar Última Actividad del Ticket**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "actualizar_ticket",
  "ticket_id": 123
}
```

---

### 5. **Escalar a Operador Humano**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "escalar_operador",
  "ticket_id": 123
}
```

Esto cambia:
- `prioridad` → `alta`
- `estado` → `en_proceso`
- Inserta mensaje automático al usuario

---

### 6. **Obtener Información del Ticket**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "get_ticket_info",
  "ticket_id": 123
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "id": 123,
    "usuario_id": 45,
    "asunto": "Problema con citas",
    "categoria": "citas",
    "estado": "abierto",
    "prioridad": "normal",
    "created_at": "2026-01-13 20:00:00",
    "nombre": "Juan",
    "apellido": "Pérez",
    "email": "juan@example.com"
  }
}
```

---

### 7. **Obtener FAQs (para contexto)**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "get_faqs",
  "categoria": "citas"  // Opcional
}
```

---

### 8. **Procesar Mensaje Completo** (TODO EN UNO)

Este endpoint hace todo de una vez:
1. Guarda el mensaje del usuario
2. Obtiene historial
3. Obtiene info del ticket

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "procesar_mensaje_completo",
  "ticket_id": 123,
  "usuario_id": 45,
  "usuario_nombre": "Juan Pérez",
  "mensaje": "¿Cómo agendo una cita?"
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "mensaje_id": 456,
    "historial": [...],
    "ticket_info": {...}
  }
}
```

---

### 9. **Health Check**

```json
POST https://doctorfrontera.com/api/n8n-chat.php

{
  "action": "health"
}
```

---

## 🔧 Configuración de n8n Cloud

### **Paso 1: Crear Workflow en n8n Cloud**

1. Ir a tu n8n Cloud: https://app.n8n.cloud
2. Crear nuevo workflow: **"Chatbot IA - Doctor Frontera"**
3. Agregar nodos según el flujo siguiente

---

### **Paso 2: Nodo 1 - Webhook Trigger**

Agregar nodo: **Webhook**

**Configuración:**
- HTTP Method: `POST`
- Path: `chat-soporte`
- Response Mode: `Using 'Respond to Webhook' Node`

**URL resultante** (copiar para uso posterior):
```
https://tu-usuario.app.n8n.cloud/webhook/chat-soporte
```

---

### **Paso 3: Nodo 2 - Procesar Mensaje**

Agregar nodo: **HTTP Request**

**Configuración:**
- Method: `POST`
- URL: `https://doctorfrontera.com/api/n8n-chat.php`
- Authentication: `None`
- Headers:
  ```json
  {
    "X-N8N-Token": "a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77",
    "Content-Type": "application/json"
  }
  ```
- Body:
  ```json
  {
    "action": "procesar_mensaje_completo",
    "ticket_id": {{ $json.body.ticket_id }},
    "usuario_id": {{ $json.body.usuario_id }},
    "usuario_nombre": "{{ $json.body.usuario_nombre }}",
    "mensaje": "{{ $json.body.mensaje }}"
  }
  ```

---

### **Paso 4: Nodo 3 - Formatear Contexto**

Agregar nodo: **Code**

**Código JavaScript:**

```javascript
// Obtener datos del paso anterior
const data = items[0].json.data;
const historial = data.historial || [];
const ticketInfo = data.ticket_info || {};
const mensaje = $('Webhook').item.json.body.mensaje;

// Construir contexto para la IA
let contextoChat = "=== HISTORIAL DE CONVERSACIÓN ===\n\n";

historial.forEach(msg => {
  contextoChat += `${msg.remitente_nombre} (${msg.remitente_tipo}): ${msg.mensaje}\n`;
});

contextoChat += `\n=== INFORMACIÓN DEL TICKET ===\n`;
contextoChat += `Asunto: ${ticketInfo.asunto}\n`;
contextoChat += `Categoría: ${ticketInfo.categoria}\n`;
contextoChat += `Usuario: ${ticketInfo.nombre} ${ticketInfo.apellido}\n`;

return [{
  json: {
    contexto: contextoChat,
    mensaje_actual: mensaje,
    ticket_id: $('Webhook').item.json.body.ticket_id,
    usuario_id: $('Webhook').item.json.body.usuario_id,
    categoria: ticketInfo.categoria
  }
}];
```

---

### **Paso 5: Nodo 4 - OpenAI ChatGPT**

Agregar nodo: **OpenAI**

**Configuración:**
- Resource: `Chat`
- Operation: `Message a Model`
- Model: `gpt-4` o `gpt-3.5-turbo`

**Messages:**

**System Message:**
```
Eres un asistente virtual de soporte para Doctor Frontera, una plataforma médica en México.

TU MISIÓN:
- Ayudar con información sobre servicios médicos
- Explicar cómo agendar citas
- Resolver problemas técnicos
- Responder sobre instituciones médicas
- Gestión de cuentas de usuario

INSTRUCCIONES:
- Sé amable, profesional y conciso
- Responde en español de México
- Si no sabes algo, di "Déjame conectarte con un operador humano"
- Si el usuario está frustrado o el tema es complejo, recomienda hablar con un operador
- Usa emojis moderadamente para ser amigable 😊

CONTEXTO DEL TICKET:
{{ $json.contexto }}
```

**User Message:**
```
{{ $json.mensaje_actual }}
```

**Options:**
- Temperature: `0.7`
- Max Tokens: `500`

---

### **Paso 6: Nodo 5 - Guardar Respuesta IA**

Agregar nodo: **HTTP Request**

**Configuración:**
- Method: `POST`
- URL: `https://doctorfrontera.com/api/n8n-chat.php`
- Headers:
  ```json
  {
    "X-N8N-Token": "a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77",
    "Content-Type": "application/json"
  }
  ```
- Body:
  ```json
  {
    "action": "guardar_respuesta_ia",
    "ticket_id": {{ $('Formatear Contexto').item.json.ticket_id }},
    "respuesta": "{{ $json.choices[0].message.content }}",
    "agente_nombre": "Asistente Virtual"
  }
  ```

---

### **Paso 7: Nodo 6 - Detectar Escalamiento**

Agregar nodo: **IF**

**Condiciones:**
- Campo: `{{ $('OpenAI ChatGPT').item.json.choices[0].message.content }}`
- Operación: `contains`
- Valor: `operador humano`

**SI ES VERDADERO** (contiene "operador humano"):

---

### **Paso 8: Nodo 7 - Escalar a Operador** (conectar al TRUE del IF)

Agregar nodo: **HTTP Request**

**Configuración:**
- Method: `POST`
- URL: `https://doctorfrontera.com/api/n8n-chat.php`
- Headers: (mismo token)
- Body:
  ```json
  {
    "action": "escalar_operador",
    "ticket_id": {{ $('Formatear Contexto').item.json.ticket_id }}
  }
  ```

---

### **Paso 9: Nodo 8 - Actualizar Ticket**

Agregar nodo: **HTTP Request**

**Configuración:**
- Method: `POST`
- URL: `https://doctorfrontera.com/api/n8n-chat.php`
- Headers: (mismo token)
- Body:
  ```json
  {
    "action": "actualizar_ticket",
    "ticket_id": {{ $('Formatear Contexto').item.json.ticket_id }}
  }
  ```

---

### **Paso 10: Nodo 9 - Respond to Webhook** (FINAL)

Agregar nodo: **Respond to Webhook**

**Configuración:**
- Response Body:
  ```json
  {
    "success": true,
    "respuesta": "{{ $('OpenAI ChatGPT').item.json.choices[0].message.content }}",
    "agente_nombre": "Asistente Virtual",
    "tipo": "agente_ia",
    "escalado": {{ $('IF').item.json.value === true ? 'true' : 'false' }},
    "timestamp": "{{ $now }}"
  }
  ```

---

## 🔄 Flujo Completo del Workflow

```
1. [Webhook Trigger] - Recibe mensaje del usuario
   ↓
2. [HTTP Request] - Llama a "procesar_mensaje_completo"
   ↓
3. [Code] - Formatea contexto para IA
   ↓
4. [OpenAI ChatGPT] - Genera respuesta inteligente
   ↓
5. [HTTP Request] - Guarda respuesta en BD
   ↓
6. [IF] - ¿Requiere operador humano?
   ├─ TRUE → 7. [HTTP Request] - Escalar ticket
   └─ FALSE → Continúa
   ↓
8. [HTTP Request] - Actualiza última actividad del ticket
   ↓
9. [Respond to Webhook] - Devuelve respuesta al frontend
```

---

## ⚙️ Configuración Final en tu Servidor

### **Paso 1: Actualizar URL de n8n en `/api/n8n-webhook.php`**

```bash
nano /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/api/n8n-webhook.php
```

Buscar línea 73 y cambiar:
```php
// Cambiar esto:
$n8nWebhookUrl = 'https://tu-instancia.n8n.cloud/webhook/chat-soporte';

// Por tu URL real de n8n:
$n8nWebhookUrl = 'https://tu-usuario.app.n8n.cloud/webhook/chat-soporte';
```

---

### **Paso 2: Dar permisos a los archivos**

```bash
cd /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera
chmod 644 api/n8n-chat.php
chmod 644 api/n8n-webhook.php
chmod 644 assets/js/soporte-widget.js

# Crear carpeta de logs si no existe
mkdir -p logs
chmod 755 logs
```

---

### **Paso 3: Probar el Health Check**

```bash
curl -X POST https://doctorfrontera.com/api/n8n-chat.php \
  -H "Content-Type: application/json" \
  -H "X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77" \
  -d '{"action":"health"}'
```

**Respuesta esperada:**
```json
{
  "success": true,
  "data": {
    "status": "healthy",
    "database": "connected",
    "timestamp": "2026-01-13T21:48:41+00:00"
  }
}
```

---

## 🧪 Pruebas

### **1. Probar desde n8n Cloud (Test Webhook)**

En n8n, hacer clic en **"Test Workflow"** y enviar:

```json
{
  "usuario_id": 1,
  "usuario_nombre": "Test User",
  "ticket_id": 1,
  "mensaje": "¿Cómo puedo agendar una cita?"
}
```

### **2. Probar desde el Widget**

1. Ir a https://doctorfrontera.com
2. Hacer clic en el botón de soporte
3. Crear un ticket de prueba
4. Enviar un mensaje
5. Esperar respuesta de la IA

---

## 📊 Logs y Debugging

### **Ver logs de actividad:**
```bash
tail -f /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/logs/n8n-activity.log
```

### **Ver logs de PHP:**
```bash
tail -f /var/log/apache2/error.log
# o
tail -f /var/log/nginx/error.log
```

### **Ver ejecuciones en n8n Cloud:**
1. Ir a tu workflow
2. Click en **"Executions"**
3. Ver cada ejecución con detalles

---

## 🔐 Seguridad

✅ **Token único** de 64 caracteres  
✅ **Validación de sesión** en n8n-webhook.php  
✅ **Verificación de propiedad** del ticket  
✅ **MySQL no expuesto** al público  
✅ **Sanitización** de inputs  
✅ **HTTPS** en todas las comunicaciones  

---

## 📝 Notas Importantes

1. **API Key de OpenAI**: Necesitas configurar tu API key en n8n Cloud
2. **Costos**: OpenAI cobra por uso (GPT-4: ~$0.03 por 1K tokens)
3. **Rate Limits**: OpenAI tiene límites de requests por minuto
4. **Webhook URL**: Guardar la URL del webhook para futuras referencias
5. **Backups**: Los archivos originales están en `/backups/20260113_214841/`

---

## 🚀 Activar el Sistema

1. **Activar workflow en n8n Cloud** (botón "Active" en la esquina superior derecha)
2. **Actualizar URL en n8n-webhook.php** con tu webhook real
3. **Limpiar caché del navegador** (Ctrl+Shift+R)
4. **Probar** enviando un mensaje desde el widget

---

## ❓ Solución de Problemas

### Problema: "Token de autenticación inválido"
**Solución**: Verificar que el header `X-N8N-Token` esté correctamente configurado en n8n

### Problema: "No se pudo conectar con n8n"
**Solución**: Verificar que el workflow esté **activado** en n8n Cloud

### Problema: "Respuesta inválida de n8n"
**Solución**: Revisar logs de ejecución en n8n Cloud, verificar que el nodo "Respond to Webhook" esté configurado

### Problema: "Base de datos no conectada"
**Solución**: Verificar credenciales en `/config/database.php`

---

## 📞 Contacto y Soporte

Si tienes problemas con la configuración:
1. Revisar logs: `/logs/n8n-activity.log`
2. Verificar ejecuciones en n8n Cloud
3. Probar endpoint de health check

---

**¡Sistema listo para usar! 🎉**


