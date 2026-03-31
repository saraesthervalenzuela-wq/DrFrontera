# 🔧 Debugging: Error "No se pudo conectar con el asistente virtual"

## 📋 Problema Reportado

El usuario ve este mensaje de error al intentar usar el Chat con IA:
> "No se pudo conectar con el asistente virtual. Intenta nuevamente."

---

## ✅ Mejoras Implementadas

### 1. **Logging Detallado en JavaScript** (`assets/js/soporte-widget.js`)

**Agregado:**
```javascript
console.log('🔍 Debug Chat IA:');
console.log('- Usuario ID:', this.usuarioId);
console.log('- API URL:', window.SOPORTE_API_URL);
console.log('📤 Enviando:', requestBody);
console.log('📥 Response status:', response.status);
console.log('📥 Response data:', data);
```

**Beneficio:**
- Ahora la consola del navegador (F12) muestra exactamente qué está pasando
- Se puede ver el ID anónimo generado
- Se puede ver la respuesta del servidor

---

### 2. **Logging Detallado en PHP** (`api/soporte.php`)

**Agregado:**
```php
error_log("[SOPORTE] crear_ticket - Asunto: $asunto, Categoria: $categoria");
error_log("[SOPORTE] Es Chat IA: " . ($esChatIA ? 'SI' : 'NO'));
error_log("[SOPORTE] Usuario ID Input: " . ($usuarioIdInput ?? 'NULL'));
error_log("[SOPORTE] Es Anonimo: " . ($esAnonimo ? 'SI' : 'NO'));
error_log("[SOPORTE] Creando ticket - Usuario: $usuarioId, Nombre: $nombreCompleto");
error_log("[SOPORTE] Ticket creado: $ticketId");
error_log("[SOPORTE] Mensaje insertado correctamente");
```

**Beneficio:**
- Los logs del servidor PHP ahora muestran todo el flujo
- Se puede identificar exactamente dónde falla el proceso
- Fácil de filtrar con `grep SOPORTE`

---

### 3. **Manejo de Errores Mejorado**

**Cambios en `api/soporte.php`:**

**Antes:**
```php
case 'crear_ticket':
    $auth = verificarAuth(); // ❌ Falla si no hay sesión
```

**Ahora:**
```php
case 'crear_ticket':
    try {
        // Detecta si es Chat IA
        if ($esChatIA) {
            // NO requiere autenticación
            if ($esAnonimo) {
                $usuarioId = 0;
                $nombreCompleto = 'Usuario Anónimo';
            } else if (isset($_SESSION['usuario_id'])) {
                // Usuario autenticado
                $usuarioId = $_SESSION['usuario_id'];
            } else {
                // Sin sesión, usar anónimo
                $usuarioId = 0;
                $nombreCompleto = 'Usuario Anónimo';
                $esAnonimo = true;
            }
        }
    } catch (Exception $e) {
        error_log("[SOPORTE ERROR] " . $e->getMessage());
        sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
    }
```

**Beneficio:**
- Manejo robusto de todos los casos (anónimo, autenticado, sin sesión)
- Errores capturados y logeados
- Respuestas de error descriptivas

---

### 4. **Página de Prueba** (`test-chat-ia.html`)

**Creada página de diagnóstico interactiva:**

**Funcionalidades:**
- ✅ Test de generación de ID anónimo
- ✅ Test de creación de ticket
- ✅ Test completo del flujo
- ✅ Log visual en tiempo real
- ✅ Colores para identificar errores/éxitos

**Ubicación:**
```
https://doctorfrontera.com/test-chat-ia.html
```

---

## 🔍 Cómo Diagnosticar el Problema

### **Opción 1: Usar la Página de Prueba** (Más Fácil)

1. Abre: `https://doctorfrontera.com/test-chat-ia.html`
2. Presiona "Test Completo"
3. Ve el log en pantalla
4. Identifica el error exacto

---

### **Opción 2: Usar la Consola del Navegador**

1. Abre `https://doctorfrontera.com`
2. Presiona `F12` (DevTools)
3. Ve a pestaña `Console`
4. Abre el widget de soporte
5. Click en "Chat con IA"
6. **Observa los logs:**

```
🔍 Debug Chat IA:
- Usuario ID: anon_1736823456789_abc123xyz
- API URL: /api/soporte.php
📤 Enviando: {action: "crear_ticket", asunto: "Chat con IA - Consulta", ...}
📥 Response status: 200
📥 Response data: {success: true, ticket_id: 123, ...}
```

7. Copia TODOS los logs y compártelos

---

### **Opción 3: Ver Logs del Servidor**

**En SSH, ejecuta:**

```bash
# Para Apache
tail -f /var/log/apache2/error.log | grep SOPORTE

# Para Nginx + PHP-FPM
tail -f /var/log/php-fpm/error.log | grep SOPORTE

# Para sistemas con journalctl
journalctl -f | grep SOPORTE
```

**Mientras el comando está corriendo:**
1. Abre el Chat con IA en el navegador
2. Verás logs en tiempo real en la terminal
3. Copia los logs

**Ejemplo de logs esperados:**
```
[SOPORTE] crear_ticket - Asunto: Chat con IA - Consulta, Categoria: general
[SOPORTE] Es Chat IA: SI
[SOPORTE] Usuario ID Input: anon_1736823456789_abc123xyz
[SOPORTE] Es Anonimo: SI
[SOPORTE] Usando usuario anónimo
[SOPORTE] Creando ticket - Usuario: 0, Nombre: Usuario Anónimo
[SOPORTE] Ticket creado: 123
[SOPORTE] Mensaje insertado correctamente
```

---

## ❓ Posibles Causas del Error

### 1. **URL de API Incorrecta**

**Verificar en `includes/soporte-widget.php`:**
```php
<script>
    window.SOPORTE_API_URL = '<?php echo SITE_URL; ?>/api/soporte.php';
    window.N8N_WEBHOOK_URL = '<?php echo SITE_URL; ?>/api/n8n-webhook.php';
</script>
```

**Debe generar:**
```javascript
window.SOPORTE_API_URL = 'https://doctorfrontera.com/api/soporte.php';
```

**Verificar en consola del navegador:**
```javascript
console.log(window.SOPORTE_API_URL);
```

---

### 2. **Error de Base de Datos**

**Verificar que las tablas existen:**

```sql
-- Verificar tabla tickets_soporte
SHOW CREATE TABLE tickets_soporte;

-- Verificar tabla chat_mensajes
SHOW CREATE TABLE chat_mensajes;
```

**Si no existen, crearlas:**

```sql
-- Tickets de soporte
CREATE TABLE IF NOT EXISTS tickets_soporte (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT DEFAULT 0,
    asunto VARCHAR(255) NOT NULL,
    categoria VARCHAR(50) DEFAULT 'general',
    estado ENUM('abierto', 'en_proceso', 'cerrado') DEFAULT 'abierto',
    prioridad ENUM('baja', 'normal', 'alta') DEFAULT 'normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_actividad TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Mensajes del chat
CREATE TABLE IF NOT EXISTS chat_mensajes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    usuario_id INT DEFAULT 0,
    remitente_tipo VARCHAR(20) DEFAULT 'usuario',
    remitente_nombre VARCHAR(100),
    mensaje TEXT NOT NULL,
    leido TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets_soporte(id) ON DELETE CASCADE
);
```

---

### 3. **Error de Permisos PHP**

**Verificar permisos de archivos:**
```bash
ls -lh api/soporte.php
# Debe ser: -rw-r--r-- o similar
```

**Verificar que PHP puede ejecutarse:**
```bash
php -l api/soporte.php
# Debe mostrar: No syntax errors detected
```

---

### 4. **Archivo config/database.php**

**Verificar conexión a BD:**

```php
<?php
require_once 'config/database.php';

try {
    $db = new Database();
    echo "✅ Conexión exitosa a BD\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
```

---

### 5. **CORS / Headers**

**Verificar en `api/soporte.php` (líneas 10-13):**
```php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
```

---

## 📤 Información Necesaria para Ayudar

Para resolver el problema, necesito:

### 1. **Logs de la Consola del Navegador**
```
Presiona F12 → Console → Intenta usar Chat IA → Copia TODO el texto
```

### 2. **Logs del Servidor PHP**
```bash
tail -f /var/log/apache2/error.log | grep SOPORTE
# (mientras usas el Chat IA)
```

### 3. **Resultado de test-chat-ia.html**
```
Abre https://doctorfrontera.com/test-chat-ia.html
→ "Test Completo"
→ Captura de pantalla del log
```

### 4. **Respuesta de API Directa**
```bash
curl -X POST https://doctorfrontera.com/api/soporte.php \
  -H "Content-Type: application/json" \
  -d '{
    "action": "crear_ticket",
    "asunto": "Chat con IA - Test",
    "categoria": "general",
    "mensaje": "Test",
    "usuario_id": "anon_test_123"
  }'
```

---

## 🎯 Checklist de Diagnóstico

- [ ] 1. Abrir `test-chat-ia.html` y ejecutar "Test Completo"
- [ ] 2. Anotar el error exacto que aparece
- [ ] 3. Abrir F12 → Console en el sitio real
- [ ] 4. Intentar usar Chat IA
- [ ] 5. Copiar logs de consola
- [ ] 6. Ver logs del servidor (`tail -f error.log`)
- [ ] 7. Verificar que tablas de BD existen
- [ ] 8. Verificar `window.SOPORTE_API_URL` en consola
- [ ] 9. Probar curl directo a la API
- [ ] 10. Compartir TODA la información recopilada

---

## 🚀 Próximos Pasos

1. **Usuario ejecuta diagnóstico** siguiendo esta guía
2. **Usuario comparte los logs** (consola + servidor + test-chat-ia.html)
3. **Se identifica el error exacto** con base en la información
4. **Se implementa la solución específica**

---

**Fecha:** 2026-01-13  
**Versión:** 2.1 (Con debugging)  
**Estado:** En diagnóstico


