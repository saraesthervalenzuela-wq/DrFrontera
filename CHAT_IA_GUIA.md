# 🤖 Guía de Uso - Chat con IA

## ✨ Nueva Funcionalidad: Botón "Chat con IA"

Se agregó un botón especial en el widget de soporte para acceso directo al chatbot con inteligencia artificial, sin necesidad de llenar formularios.

---

## 🎯 Ubicación

El botón **"Chat con IA"** aparece como **primera opción** en el menú principal del widget de soporte, con:

```
🤖 Chat con IA
   Asistente virtual inteligente
```

**Características visuales:**
- 🤖 Icono de robot (diferente al chat normal)
- 💜 Borde violeta destacado
- ✨ Animación de brillo (shimmer effect)
- 🎯 Efecto de pulso en el icono
- 📱 Hover con escala y sombra

---

## 🔄 Flujo de Usuario

### **Paso 1: Abrir Widget**
- Click en botón flotante de soporte (esquina inferior derecha)
- Panel se desliza desde la derecha

### **Paso 2: Seleccionar "Chat con IA"**
- Primera opción visible
- Click en el botón con icono 🤖

### **Paso 3: Conexión Automática**
Sistema muestra:
```
🤖
⏳ Conectando con Asistente Virtual...
```

En background:
- Crea ticket automático (asunto: "Chat con IA - Prueba")
- Categoria: "general"
- Sin formulario requerido

### **Paso 4: Chat Iniciado**
IA saluda con mensaje de bienvenida:

```
¡Hola! 👋 Soy tu asistente virtual de Doctor Frontera.

Puedo ayudarte con:

🩺 Buscar médicos por especialidad
📍 Encontrar médicos en tu ciudad
⭐ Recomendarte los mejores profesionales
📅 Información sobre horarios y disponibilidad
💬 Responder tus preguntas generales

¿En qué puedo ayudarte hoy?
```

### **Paso 5: Conversación**
- Usuario escribe mensaje
- Presiona Enter o click en "Enviar"
- IA procesa con n8n + OpenAI
- Respuesta aparece en 5-10 segundos

---

## 💬 Mensajes de Prueba Recomendados

### **Búsqueda de Médicos:**
```
1. "Necesito un cardiólogo"
2. "¿Hay pediatras en Tijuana?"
3. "Busco un dermatólogo verificado"
4. "¿Tienen oftalmólogos en Mexicali?"
5. "Muéstrame los mejores médicos"
```

### **Información General:**
```
6. "¿Qué especialidades tienen?"
7. "¿Cómo agendo una cita?"
8. "¿Tienen médicos que atiendan online?"
9. "¿En qué ciudades tienen médicos?"
10. "¿Cómo funciona la plataforma?"
```

### **Consultas Específicas:**
```
11. "Necesito un cardiólogo en Tijuana con consulta online"
12. "¿Hay pediatras verificados disponibles?"
13. "Busco especialista en dermatología con buenas reseñas"
14. "¿Qué horarios tiene el Dr. Juan?"
```

---

## 🎨 Respuestas Esperadas de la IA

### **Ejemplo 1: Búsqueda Simple**

**Usuario:** "Necesito un cardiólogo"

**IA responde:**
```
¡Encontré cardiólogos excelentes para ti! 🩺

Dr. Juan Pérez - Cardiología
📍 Tijuana | ✅ Verificado
⭐ 4.8 (12 reseñas)
💰 $800 MXN
💻 Consulta online disponible
🔗 Agendar: https://doctorfrontera.com/medicos/perfil.php?slug=dr-juan-perez

Dr. María González - Cardiología
📍 Mexicali | ✅ Verificado
⭐ 4.9 (25 reseñas)
💰 $900 MXN
🏥 Consulta presencial
🔗 Agendar: https://doctorfrontera.com/medicos/perfil.php?slug=dra-maria-gonzalez

¿Te gustaría saber más sobre alguno o buscar en otra ciudad?
```

### **Ejemplo 2: Listar Especialidades**

**Usuario:** "¿Qué especialidades tienen?"

**IA responde:**
```
Tenemos médicos especializados en:

🩺 Cardiología (5 médicos)
👶 Pediatría (8 médicos)
🧴 Dermatología (3 médicos)
👁️ Oftalmología (4 médicos)
🦴 Traumatología (6 médicos)
🧠 Neurología (2 médicos)

¿Te interesa alguna especialidad en particular?
```

### **Ejemplo 3: Búsqueda con Filtros**

**Usuario:** "¿Hay pediatras verificados en Mexicali?"

**IA responde:**
```
Sí, encontré 3 pediatras verificados en Mexicali:

1. Dra. Ana López - Pediatría
   ✅ Verificado | ⭐ 4.9 | 💰 $600
   🔗 Agendar cita

2. Dr. Carlos Ruiz - Pediatría
   ✅ Verificado | ⭐ 4.7 | 💰 $550
   🔗 Agendar cita

3. Dra. Sofía Martínez - Pediatría
   ✅ Verificado | ⭐ 4.8 | 💰 $650
   🔗 Agendar cita

Todos atienden consultas presenciales y online.
```

---

## 🆚 Diferencias con "Chat en Vivo"

| Característica | Chat con IA 🤖 | Chat en Vivo 👤 |
|----------------|-----------------|------------------|
| **Disponibilidad** | 24/7 | Horario de oficina |
| **Respuesta** | 5-10 segundos | Depende del operador |
| **Formulario** | ❌ No requerido | ✅ Requerido |
| **Buscar médicos** | ✅ Automático | ⏱️ Manual |
| **Links directos** | ✅ Sí | ⏱️ A veces |
| **Atención personalizada** | ⚡ Rápida | 👤 Humana |
| **Casos complejos** | Escala a humano | ✅ Directo |

---

## 🔧 Casos de Uso Ideales

### **✅ Usar Chat con IA para:**
- Buscar médicos por especialidad
- Consultar especialidades disponibles
- Ver médicos destacados
- Información sobre horarios
- Preguntas frecuentes
- Información general de la plataforma
- Búsquedas rápidas por ciudad

### **👤 Usar Chat en Vivo para:**
- Problemas técnicos específicos
- Quejas o reclamos
- Solicitudes de soporte personalizado
- Cambios en facturación
- Casos que requieren intervención humana
- Seguimiento de casos previos

---

## 🚀 Tecnología Detrás

```
Usuario escribe mensaje
    ↓
JavaScript (soporte-widget.js)
    ↓
POST → /api/n8n-webhook.php
    ↓
cURL → n8n Cloud
    ↓
n8n detecta intención (JS)
    ↓
¿Busca médicos? → POST → /api/n8n-chat.php
    ↓
MySQL consulta médicos
    ↓
n8n formatea contexto
    ↓
OpenAI ChatGPT genera respuesta
    ↓
n8n guarda en BD
    ↓
Respuesta JSON → PHP → JavaScript
    ↓
Usuario ve respuesta en chat
```

---

## 📊 Datos que la IA Consulta

Para cada médico:
- ✅ Nombre completo y título profesional
- ✅ Especialidad médica
- ✅ Ciudad y ubicación
- ✅ Estado de verificación
- ✅ Calificación promedio y reseñas
- ✅ Precio de consulta
- ✅ Disponibilidad online/presencial
- ✅ Años de experiencia
- ✅ Link directo al perfil
- ✅ Horarios de atención

---

## 🐛 Solución de Problemas

### **Problema: "Debes iniciar sesión"**
**Solución:** El chat con IA requiere estar logueado. Inicia sesión primero.

### **Problema: No responde**
**Solución:** 
1. Verificar que n8n esté activado
2. Verificar URL en `/api/n8n-webhook.php` (línea 73)
3. Ver logs: `tail -f logs/n8n-activity.log`

### **Problema: Respuesta lenta**
**Solución:** 
- OpenAI puede tardar 5-10 segundos (normal)
- Si tarda más, revisar conexión a n8n Cloud

### **Problema: Error al crear ticket**
**Solución:**
1. Verificar sesión activa
2. Ver console del navegador (F12)
3. Verificar endpoint `/api/soporte.php`

---

## 📱 Compatibilidad

✅ **Navegadores:**
- Chrome/Edge (v90+)
- Firefox (v88+)
- Safari (v14+)
- Opera (v76+)

✅ **Dispositivos:**
- Desktop (Windows, Mac, Linux)
- Tablet (iPad, Android)
- Móvil (iOS, Android)

✅ **Resoluciones:**
- 1920x1080 (Full HD)
- 1366x768 (HD)
- 360x640 (Mobile)

---

## 🎯 Métricas de Éxito

El chat con IA debe:
- ⚡ Responder en < 10 segundos
- 🎯 Encontrar médicos relevantes en > 80% de búsquedas
- ✅ Proporcionar links funcionales
- 💬 Mantener contexto de conversación
- 📊 Escalar a humano cuando sea necesario

---

## 📚 Documentación Relacionada

- **Configuración completa:** `N8N_SETUP_GUIDE.md`
- **Endpoints de médicos:** `N8N_MEDICOS_CONFIG.md`
- **Workflow JSON:** `n8n-workflow-chatbot-ia.json`
- **Pasos finales:** `PASOS_FINALES.md`

---

## 🎉 ¡Listo para Usar!

1. Abre https://doctorfrontera.com
2. Click en botón flotante de soporte
3. Click en "Chat con IA" 🤖
4. ¡Empieza a chatear!

**¡Tu asistente virtual está listo para ayudar! 🚀**


