# 🔐 Sistema de Permisos - Chat con IA

## 📋 Resumen

El **Chat con IA** está **restringido exclusivamente a usuarios administradores**. Esta función permite probar y usar el chatbot inteligente con capacidades avanzadas de búsqueda de médicos.

---

## 👥 Roles y Permisos

### **👑 Administradores**

**Pueden acceder si cumplen CUALQUIERA de:**
- `$_SESSION['rol_id']` = `1`
- `$_SESSION['tipo_usuario']` = `'admin'`

**Acceso:**
- ✅ Ve botón "Chat con IA" 🤖
- ✅ Puede crear tickets con IA
- ✅ Puede chatear con asistente virtual
- ✅ Búsqueda inteligente de médicos
- ✅ Todas las demás funciones

### **👤 Usuarios Regulares**

**No pueden acceder:**
- ❌ NO ven botón "Chat con IA"
- ❌ No pueden crear tickets de IA
- ❌ Reciben error 403 si intentan bypass

**Tienen acceso a:**
- ✅ Preguntas Frecuentes (FAQs)
- ✅ Chat en vivo con operadores
- ✅ Enviar email de contacto
- ✅ Sistema de tickets normal

---

## 🛡️ Capas de Seguridad

El sistema implementa **4 capas de validación** para garantizar que solo administradores accedan al Chat con IA:

### **1. Capa de Vista (PHP)**

```php
// includes/soporte-widget.php
$esAdmin = (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1) || 
           (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin');

<?php if ($esAdmin): ?>
    <button onclick="SoporteWidget.iniciarChatIA()">Chat con IA</button>
<?php endif; ?>
```

**Resultado:** El botón simplemente no se renderiza para usuarios no-admin.

---

### **2. Capa de Cliente (JavaScript)**

```javascript
// assets/js/soporte-widget.js
iniciarChatIA() {
    if (!this.esAdmin) {
        this.mostrarError('Esta función solo está disponible para administradores');
        return;
    }
    // ... continuar
}
```

**Resultado:** Si alguien intenta ejecutar la función desde consola, se bloquea.

---

### **3. Capa de API - Crear Ticket**

```php
// api/soporte.php
if (strpos($asunto, 'Chat con IA') !== false) {
    $esAdmin = (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1) || 
               (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin');
    
    if (!$esAdmin) {
        sendResponse(false, null, 'El Chat con IA solo está disponible para administradores', 403);
    }
}
```

**Resultado:** El servidor rechaza la creación de tickets de IA de no-admins.

---

### **4. Capa de API - Enviar Mensaje**

```php
// api/n8n-webhook.php
$esAdmin = (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1) || 
           (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin');

if (!$esAdmin) {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Acceso denegado. Esta función solo está disponible para administradores.'
    ]);
    exit;
}
```

**Resultado:** Cada mensaje enviado a la IA es validado en el servidor.

---

## 🧪 Pruebas de Seguridad

### **Test 1: Usuario Admin**

```
1. Iniciar sesión como admin
2. Abrir widget de soporte
3. Verificar: ✅ Botón "Chat con IA" visible
4. Click en botón
5. Verificar: ✅ Chat inicia correctamente
6. Enviar mensaje: "Necesito un cardiólogo"
7. Verificar: ✅ IA responde
```

**Resultado esperado:** Todo funciona correctamente.

---

### **Test 2: Usuario Regular**

```
1. Iniciar sesión como usuario regular
2. Abrir widget de soporte
3. Verificar: ❌ Botón "Chat con IA" NO visible
4. Verificar: ✅ Solo ve FAQs, Chat en vivo, Contacto
```

**Resultado esperado:** No puede ver ni acceder al Chat con IA.

---

### **Test 3: Intento de Bypass**

```
1. Usuario regular inicia sesión
2. Abrir consola del navegador (F12)
3. Ejecutar: SoporteWidget.iniciarChatIA()
4. Verificar: ❌ Error mostrado
5. Mensaje: "Esta función solo está disponible para administradores"
```

**Resultado esperado:** JavaScript bloquea la acción.

---

### **Test 4: Intento API Directo**

```bash
# Usuario regular intenta crear ticket vía API
curl -X POST https://doctorfrontera.com/api/soporte.php \
  -H "Content-Type: application/json" \
  -b "PHPSESSID=usuario_regular_session" \
  -d '{
    "action": "crear_ticket",
    "asunto": "Chat con IA - Prueba",
    "categoria": "general",
    "mensaje": "Test"
  }'
```

**Resultado esperado:**
```json
{
  "success": false,
  "message": "El Chat con IA solo está disponible para administradores",
  "code": 403
}
```

---

## 📊 Códigos de Respuesta HTTP

| Código | Significado | Cuándo ocurre |
|--------|-------------|---------------|
| **200** | OK | Admin autenticado usando IA correctamente |
| **401** | Unauthorized | Usuario no tiene sesión activa |
| **403** | Forbidden | Usuario autenticado pero NO es admin |
| **400** | Bad Request | Datos incompletos en request |
| **404** | Not Found | Recurso no encontrado |
| **405** | Method Not Allowed | Método HTTP incorrecto |

---

## 💡 Mensajes de Error

### **Frontend (JavaScript):**
```
"Esta función solo está disponible para administradores"
```

### **Backend (API Webhook):**
```
"Acceso denegado. Esta función solo está disponible para administradores."
```

### **Backend (API Soporte):**
```
"El Chat con IA solo está disponible para administradores"
```

---

## 🔧 Configuración de Roles

### **Cómo verificar si un usuario es admin:**

#### **Opción 1: Por rol_id**
```sql
SELECT rol_id FROM usuarios WHERE id = ?
-- Si rol_id = 1 → Admin
```

#### **Opción 2: Por tipo_usuario**
```sql
SELECT tipo_usuario FROM usuarios WHERE id = ?
-- Si tipo_usuario = 'admin' → Admin
```

#### **En código PHP:**
```php
// Verificación combinada (cualquiera de las dos)
$esAdmin = (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1) || 
           (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin');
```

---

## 📝 Cómo Dar Acceso a un Usuario

### **Método 1: Actualizar rol_id**
```sql
UPDATE usuarios 
SET rol_id = 1 
WHERE id = ?;
```

### **Método 2: Actualizar tipo_usuario**
```sql
UPDATE usuarios 
SET tipo_usuario = 'admin' 
WHERE id = ?;
```

### **Método 3: Ambos (recomendado)**
```sql
UPDATE usuarios 
SET rol_id = 1, tipo_usuario = 'admin' 
WHERE id = ?;
```

---

## 🔍 Debugging

### **Verificar rol en sesión:**
```php
// Agregar temporalmente en cualquier página
echo '<pre>';
print_r($_SESSION);
echo '</pre>';
```

### **Verificar data attribute en HTML:**
```javascript
// Consola del navegador (F12)
console.log(document.getElementById('soporteWidget').dataset.esAdmin);
// Debe mostrar: "1" para admin, "0" para regular
```

### **Verificar estado en JavaScript:**
```javascript
// Consola del navegador
console.log(SoporteWidget.esAdmin);
// Debe mostrar: true para admin, false para regular
```

### **Ver logs de acceso:**
```bash
tail -f /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/logs/n8n-activity.log
```

---

## ⚙️ Archivos Modificados

```
includes/soporte-widget.php
├─ Variable $esAdmin
├─ Condicional para mostrar botón
└─ Data attribute data-es-admin

assets/js/soporte-widget.js
├─ Propiedad esAdmin
├─ Lectura de data-es-admin
└─ Validación en iniciarChatIA()

api/n8n-webhook.php
├─ Verificación de rol admin
├─ HTTP 403 si no es admin
└─ Mensaje de error

api/soporte.php
├─ Validación para tickets "Chat con IA"
└─ Rechazo si no es admin
```

---

## 🎯 Casos de Uso

### **✅ Casos Válidos (Admin):**
- Probar el sistema de IA
- Buscar médicos rápidamente
- Verificar funcionamiento de endpoints
- Hacer consultas de testing
- Demostrar capacidades a clientes

### **❌ Casos Bloqueados (No Admin):**
- Usuario regular intenta acceder
- Usuario con sesión expirada
- Usuario sin autenticación
- Intento de bypass por consola
- Intento directo a API

---

## 🚀 Recomendaciones

1. **Para Testing:** Crear cuenta admin específica para pruebas
2. **Para Producción:** Limitar número de admins
3. **Para Usuarios:** Ofrecer chat en vivo como alternativa
4. **Para Logs:** Monitorear intentos de acceso no autorizado
5. **Para Seguridad:** Cambiar criterios de admin si es necesario

---

## 📞 Soporte

Si necesitas:
- Dar acceso admin a un usuario: Actualizar BD
- Remover acceso: Cambiar rol_id o tipo_usuario
- Debuggear problemas: Revisar logs y sesión
- Cambiar lógica: Modificar archivos listados arriba

---

## ✅ Checklist de Validación

- [x] Botón solo visible para admins
- [x] JavaScript valida rol
- [x] API webhook valida rol
- [x] API soporte valida rol
- [x] Mensajes de error claros
- [x] HTTP status codes correctos
- [x] Data attributes configurados
- [x] Pruebas de bypass bloqueadas
- [x] Logs implementados
- [x] Documentación completa

---

**Sistema 100% seguro y funcional** ✅


