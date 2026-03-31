# 🚀 Pasos Finales para Activar el Chatbot con IA

## ✅ Lo que YA está hecho:

1. ✅ **API Intermedia creada** (`/api/n8n-chat.php`) - 9 endpoints listos
2. ✅ **Webhook receptor creado** (`/api/n8n-webhook.php`) - Recibe mensajes del frontend
3. ✅ **Widget modificado** (`assets/js/soporte-widget.js`) - Usa API en lugar de WebSocket
4. ✅ **Token de seguridad generado** - Para autenticación entre n8n y API
5. ✅ **Respaldos creados** - Archivos originales en `/backups/20260113_214841/`
6. ✅ **Workflow JSON listo** - Para importar en n8n Cloud

---

## 🔧 Lo que NECESITAS hacer (3 pasos):

### **PASO 1: Importar Workflow en n8n Cloud** ⏱️ 5 minutos

1. Ve a tu n8n Cloud: https://app.n8n.cloud
2. Click en **"+"** → **"Import from File"**
3. Sube el archivo: `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/n8n-workflow-chatbot-ia.json`
4. Configurar credencial de **OpenAI**:
   - Click en el nodo "OpenAI ChatGPT"
   - Click en **"Create New Credential"**
   - Pegar tu API Key de OpenAI
   - Guardar
5. Click en **"Active"** (esquina superior derecha)
6. **COPIAR la URL del webhook** (ejemplo: `https://tu-usuario.app.n8n.cloud/webhook/chat-soporte`)

---

### **PASO 2: Actualizar URL de n8n en el Servidor** ⏱️ 2 minutos

```bash
# Conectarte al servidor
ssh ubuntu@doctorfrontera.com

# Editar el archivo
nano /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/api/n8n-webhook.php

# Buscar línea 73 y cambiar:
# DE:
$n8nWebhookUrl = 'https://tu-instancia.n8n.cloud/webhook/chat-soporte';

# A:
$n8nWebhookUrl = 'https://TU-URL-COPIADA-DE-N8N';

# Guardar: Ctrl+O, Enter, Ctrl+X
```

---

### **PASO 3: Probar el Sistema** ⏱️ 3 minutos

#### **3.1. Test desde n8n Cloud:**

En n8n, click en **"Test Workflow"** y enviar:

```json
{
  "usuario_id": 1,
  "usuario_nombre": "Test User",
  "ticket_id": 1,
  "mensaje": "¿Cómo puedo agendar una cita?"
}
```

**Resultado esperado**: Debe ejecutarse todo el workflow y devolver una respuesta de la IA.

#### **3.2. Test desde el Widget:**

1. Ir a https://doctorfrontera.com
2. Click en el botón de soporte (esquina inferior derecha)
3. Crear un ticket de prueba
4. Enviar mensaje: "Hola, ¿cómo funciona la plataforma?"
5. **Esperar respuesta del Asistente Virtual** (5-10 segundos)

---

## 📊 Información Importante

### **Token de Seguridad:**
```
a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77
```

Este token ya está configurado en:
- ✅ `/api/n8n-chat.php` (línea 28)
- ✅ Workflow JSON (en cada nodo HTTP Request)

**NO necesitas modificarlo** a menos que quieras cambiarlo por seguridad.

---

### **Endpoints Creados:**

| Endpoint | Descripción |
|----------|-------------|
| `/api/n8n-chat.php` | API intermedia para n8n (9 acciones) |
| `/api/n8n-webhook.php` | Receptor de mensajes del frontend |

---

### **Archivos de Respaldo:**

Si algo sale mal, puedes restaurar:

```bash
# Restaurar soporte-widget.js original
cp /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/backups/20260113_214841/soporte-widget.js \
   /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/assets/js/soporte-widget.js
```

---

## 🐛 Solución de Problemas

### **Error: "No se pudo enviar el mensaje"**

**Posibles causas:**
1. Workflow no está **activado** en n8n Cloud
2. URL del webhook mal configurada en `n8n-webhook.php`
3. API Key de OpenAI inválida o sin crédito

**Solución:**
```bash
# Ver logs en tiempo real
tail -f /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/logs/n8n-activity.log
```

---

### **Error: "Token de autenticación inválido"**

**Solución:** Verificar que el token en n8n-chat.php coincida con el que está en el workflow JSON.

---

### **Error: n8n responde pero no se guarda en BD**

**Solución:** Verificar logs de ejecución en n8n Cloud:
1. Ir a tu workflow
2. Click en **"Executions"** (panel izquierdo)
3. Ver la última ejecución con errores

---

## 📝 Documentación Completa

Para más detalles, consulta:

- **Guía completa**: `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/N8N_SETUP_GUIDE.md`
- **Workflow JSON**: `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/n8n-workflow-chatbot-ia.json`

---

## 🎯 Checklist Final

- [ ] Importar workflow en n8n Cloud
- [ ] Configurar API Key de OpenAI
- [ ] Activar workflow en n8n
- [ ] Copiar URL del webhook
- [ ] Actualizar URL en `n8n-webhook.php`
- [ ] Probar desde n8n (Test Workflow)
- [ ] Probar desde el widget en el sitio
- [ ] Verificar que se guarden mensajes en la BD

---

## 💰 Costos de OpenAI

**GPT-4:**
- Input: ~$0.03 por 1,000 tokens
- Output: ~$0.06 por 1,000 tokens
- **Ejemplo**: Una conversación de 10 mensajes ≈ $0.10 - $0.20

**GPT-3.5-turbo (más económico):**
- Input: ~$0.001 por 1,000 tokens
- Output: ~$0.002 por 1,000 tokens
- **Ejemplo**: Una conversación de 10 mensajes ≈ $0.01

**Recomendación**: Empezar con GPT-3.5-turbo para pruebas.

---

## 🚀 ¡Listo para Despegar!

Una vez completados los 3 pasos, tu chatbot con IA estará funcionando. Los usuarios podrán:

✅ Chatear con IA 24/7  
✅ Obtener respuestas instantáneas  
✅ Escalar a operador humano cuando sea necesario  
✅ Historial guardado en tu base de datos  

---

**¿Preguntas?** Consulta `N8N_SETUP_GUIDE.md` para detalles técnicos.


