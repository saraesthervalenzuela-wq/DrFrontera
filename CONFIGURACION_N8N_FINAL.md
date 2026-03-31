# 🎯 Configuración Final de n8n - Doctor Frontera

## ✅ URL del Webhook Configurada

**Webhook n8n:** `https://otueamon212.app.n8n.cloud/webhook/chat-soporte`
**Modelo IA:** Groq

---

## 🔧 Configuración de Cada Nodo en n8n

### 1️⃣ **Webhook - Recibir Mensaje**

**Configuración:**
- HTTP Method: `POST`
- Path: `chat-soporte`
- Response Mode: `Wait for Webhook Completion`

**Datos que recibirá del frontend:**
```json
{
  "usuario_id": "anon_1768346445797_23x4dbpot",
  "usuario_nombre": "Usuario Anónimo",
  "ticket_id": 123,
  "mensaje": "Busco un cardiólogo",
  "es_anonimo": true,
  "timestamp": "2026-01-13T...",
  "session_id": "abc123",
  "ip_address": "192.168.1.1"
}
```

---

### 2️⃣ **API - Procesar Mensaje** (Guardar mensaje del usuario)

**Tipo:** HTTP Request
**URL:** `https://doctorfrontera.com/api/n8n-chat.php`
**Method:** POST

**Headers:**
```
Content-Type: application/json
X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77
```

**Body (JSON):**
```json
{
  "action": "guardar_mensaje_usuario",
  "ticket_id": {{ $json.ticket_id }},
  "usuario_id": {{ $json.usuario_id }},
  "usuario_nombre": "{{ $json.usuario_nombre }}",
  "mensaje": "{{ $json.mensaje }}"
}
```

---

### 3️⃣ **Formatear Contexto**

**Tipo:** Code (Function)

**JavaScript Code:**
```javascript
// Obtener datos del usuario
const mensaje = $input.item.json.mensaje;
const ticketId = $input.item.json.ticket_id;
const usuarioNombre = $input.item.json.usuario_nombre;

// Contexto del sistema
const systemPrompt = `Eres un asistente virtual de Doctor Frontera, una plataforma médica en México.

Tu trabajo es ayudar a los usuarios a:
1. Buscar médicos por especialidad
2. Encontrar médicos en su ciudad
3. Dar información sobre horarios
4. Responder preguntas generales

IMPORTANTE:
- Sé amable y profesional
- Responde en español
- Si necesitan agendar cita, diles que deben crear una cuenta
- Si la pregunta es muy compleja, ofrece escalar a un operador humano

Usuario: ${usuarioNombre}
Ticket ID: ${ticketId}`;

return {
  json: {
    system_prompt: systemPrompt,
    user_message: mensaje,
    ticket_id: ticketId,
    usuario_id: $input.item.json.usuario_id,
    usuario_nombre: usuarioNombre
  }
};
```

---

### 4️⃣ **Groq Chat Model** (o OpenAI ChatGPT)

**Si usas Groq:**

**Configuración:**
- Model: `llama-3.1-70b-versatile` (recomendado) o `mixtral-8x7b-32768`
- Max Tokens: `1024`
- Temperature: `0.7`

**System Message:**
```
{{ $json.system_prompt }}
```

**User Message:**
```
{{ $json.user_message }}
```

**Si usas OpenAI:**
- Model: `gpt-3.5-turbo` o `gpt-4`
- Max Tokens: `500`
- Temperature: `0.7`

---

### 5️⃣ **API - Guardar Respuesta IA**

**Tipo:** HTTP Request
**URL:** `https://doctorfrontera.com/api/n8n-chat.php`
**Method:** POST

**Headers:**
```
Content-Type: application/json
X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77
```

**Body (JSON):**
```json
{
  "action": "guardar_respuesta_ia",
  "ticket_id": {{ $('Formatear Contexto').item.json.ticket_id }},
  "mensaje": "{{ $json.message.content }}",
  "agente_nombre": "Asistente Virtual"
}
```

**Nota:** Ajusta `$json.message.content` según la respuesta de tu modelo:
- **Groq:** `$json.message.content`
- **OpenAI:** `$json.choices[0].message.content`

---

### 6️⃣ **¿Requiere Operador Humano?** (Condicional)

**Tipo:** IF

**Condición:**
Detectar si el usuario pide hablar con un humano.

**JavaScript:**
```javascript
const respuestaIA = $json.message.content.toLowerCase();

// Palabras clave que indican que quiere hablar con humano
const keywords = [
  'operador',
  'humano',
  'persona',
  'ayuda urgente',
  'emergencia',
  'no entiendo',
  'no me sirve'
];

const requiereHumano = keywords.some(keyword => 
  respuestaIA.includes(keyword)
);

return requiereHumano;
```

**Ramas:**
- **True:** Escalar a operador
- **False:** Continuar normal

---

### 7️⃣ **API - Escalar a Operador** (Si True)

**Tipo:** HTTP Request
**URL:** `https://doctorfrontera.com/api/n8n-chat.php`
**Method:** POST

**Headers:**
```
Content-Type: application/json
X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77
```

**Body (JSON):**
```json
{
  "action": "escalar_operador",
  "ticket_id": {{ $('Formatear Contexto').item.json.ticket_id }}
}
```

---

### 8️⃣ **API - Actualizar Ticket**

**Tipo:** HTTP Request
**URL:** `https://doctorfrontera.com/api/n8n-chat.php`
**Method:** POST

**Headers:**
```
Content-Type: application/json
X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77
```

**Body (JSON):**
```json
{
  "action": "actualizar_ticket",
  "ticket_id": {{ $('Formatear Contexto').item.json.ticket_id }}
}
```

---

### 9️⃣ **Responder al Webhook**

**Tipo:** Respond to Webhook

**Response Body:**
```json
{
  "success": true,
  "respuesta": "{{ $('Groq Chat Model').item.json.message.content }}",
  "agente_nombre": "Asistente Virtual",
  "timestamp": "{{ new Date().toISOString() }}"
}
```

---

## 🔒 Seguridad: Token de n8n

**Token configurado:** `a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77`

Este token debe estar en:
- ✅ Todos los nodos HTTP Request que llaman a `/api/n8n-chat.php`
- ✅ Header: `X-N8N-Token`

---

## 🧪 Prueba el Workflow

### Desde n8n:

1. Click en "Execute Workflow"
2. Presiona el botón "Waiting for you to call the Test URL"
3. Copia la URL de prueba
4. En terminal, ejecuta:

```bash
curl -X POST "URL_DE_PRUEBA" \
  -H "Content-Type: application/json" \
  -d '{
    "usuario_id": "anon_test_123",
    "usuario_nombre": "Usuario Prueba",
    "ticket_id": 999,
    "mensaje": "Hola, busco un cardiólogo",
    "es_anonimo": true
  }'
```

**Resultado esperado:**
```json
{
  "success": true,
  "respuesta": "¡Hola! Puedo ayudarte a buscar un cardiólogo...",
  "agente_nombre": "Asistente Virtual"
}
```

---

## 📊 Endpoints Disponibles en la API Intermedia

Tu workflow puede usar estos endpoints de `/api/n8n-chat.php`:

### Para Soporte:
1. `guardar_mensaje_usuario` - Guarda mensaje del usuario
2. `guardar_respuesta_ia` - Guarda respuesta de la IA
3. `actualizar_ticket` - Actualiza última actividad
4. `escalar_operador` - Cambia prioridad a alta
5. `get_ticket_info` - Obtiene info del ticket
6. `get_historial` - Obtiene conversación completa
7. `get_faqs` - Obtiene preguntas frecuentes

### Para Médicos (Para que la IA busque):
1. `buscar_medicos` - Busca por especialidad, ciudad, nombre
2. `get_especialidades` - Lista todas las especialidades
3. `get_medico_detalle` - Info completa de un médico
4. `get_horarios_medico` - Horarios de un médico
5. `verificar_disponibilidad` - Disponibilidad para fecha
6. `get_medicos_destacados` - Médicos destacados
7. `get_ciudades` - Ciudades disponibles

---

## 🎯 Próximos Pasos

1. ✅ URL del webhook configurada en PHP
2. ⏳ Configurar nodos en n8n (siguiendo esta guía)
3. ⏳ Activar workflow en n8n
4. ⏳ Probar desde el sitio web

---

**Creado:** 2026-01-13  
**Estado:** Listo para configurar en n8n
