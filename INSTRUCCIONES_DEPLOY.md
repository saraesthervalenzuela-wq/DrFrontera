# Deploy: Integración Ciplastic CRM - Doctor Frontera

## Resumen

Integración de webhook con el CRM de Ciplastic (GoHighLevel) para las citas del **Dr. Hermes Avila Pelayo** (medico_id = 2). Cada vez que un paciente agenda, confirma o cancela una cita de este doctor, se envía automáticamente al CRM para seguimiento del equipo de ventas. Además, los horarios disponibles se consultan en tiempo real al CRM para evitar conflictos.

---

## Archivos a desplegar

### 1. ARCHIVO NUEVO — Copiar a `/config/`

```
config/CiplasticWebhook.php
```

Copiar tal cual a la carpeta `/config/` del servidor. No requiere modificaciones.

### 2. ARCHIVO MODIFICADO — `config/config.php`

Agregar las siguientes líneas al final del archivo, **antes del cierre `?>`**:

```php
// ============================================
// Webhook Ciplastic CRM (GoHighLevel)
// ============================================
define('CIPLASTIC_WEBHOOK_URL', 'https://qepnjoczsqrwdpkgvubi.supabase.co/functions/v1/webhook-cita');
define('CIPLASTIC_WEBHOOK_SECRET', 'ciplastic_drfrontera_2026');
define('CIPLASTIC_MEDICO_ID', 2); // Dr. Hermes Avila Pelayo (medico_id=2, usuario_id=5)

require_once __DIR__ . '/CiplasticWebhook.php';
```

> **IMPORTANTE:** NO reemplazar config.php completo. Solo agregar estas líneas. El archivo incluido en esta carpeta es de referencia para ver dónde van las líneas (al final, antes del `?>`).

### 3. ARCHIVO MODIFICADO — `medicos/api/citas_v2.php`

Se agregaron 3 bloques de código:

#### 3a. Filtro de slots con Ciplastic (sección `get_available_slots`)

Buscar la línea que dice:

```php
respondJSON(true, 'Horarios obtenidos exitosamente', [
```

Agregar **justo ANTES** de esa línea:

```php
// Filtrar slots con disponibilidad de Ciplastic CRM (solo Dr. Hermes)
if (defined('CIPLASTIC_MEDICO_ID') && (int)$medico_id === (int)CIPLASTIC_MEDICO_ID) {
    $slotsCiplastic = CiplasticWebhook::obtenerSlotsDisponibles($fecha);
    if ($slotsCiplastic !== null && isset($slotsCiplastic[$fecha])) {
        $horasPermitidas = $slotsCiplastic[$fecha];
        foreach ($slots as &$slot) {
            if ($slot['available'] && !in_array($slot['start'], $horasPermitidas)) {
                $slot['available'] = false;
            }
        }
        unset($slot);
    }
}
```

#### 3b. Webhook al crear cita (sección `create_appointment`)

Buscar la línea que dice:

```php
CitaEmailHelper::enviarEmailsCitaCreada($citaId);
```

Agregar **debajo** del bloque try/catch que contiene esa línea:

```php
CiplasticWebhook::citaCreada($citaId);
```

#### 3c. Webhook al cancelar cita (sección `cancel_appointment`)

Buscar donde se actualiza el estado a cancelada/rechazada. Agregar **después del UPDATE**:

```php
CiplasticWebhook::citaCancelada($cita_id);
```

> El archivo completo modificado se incluye en esta carpeta como referencia.

---

## Base de datos (AWS)

### Verificar horarios del Dr. Hermes

Ejecutar esta consulta para verificar si el Dr. Hermes ya tiene horarios configurados:

```sql
SELECT * FROM medicos_horarios WHERE medico_id = 2;
```

**Si NO tiene horarios**, ejecutar este SQL (ajustar `ubicacion_id` al valor correcto en producción):

```sql
-- Primero obtener el ubicacion_id correcto:
-- SELECT id FROM medicos_ubicaciones WHERE medico_id = 2 LIMIT 1;
-- Reemplazar 518 por el valor que arroje esa consulta

INSERT INTO medicos_horarios (medico_id, ubicacion_id, dia_semana, hora_inicio, hora_fin, duracion_cita, activo) VALUES
(2, 518, 1, '09:00', '19:00', 30, 1),  -- Lunes
(2, 518, 2, '09:00', '19:00', 30, 1),  -- Martes
(2, 518, 3, '09:00', '19:00', 30, 1),  -- Miercoles
(2, 518, 4, '09:00', '19:00', 30, 1),  -- Jueves
(2, 518, 5, '08:00', '20:00', 30, 1),  -- Viernes
(2, 518, 6, '09:00', '19:00', 30, 1);  -- Sabado
```

**Si YA tiene horarios**, no hacer nada. El sistema usará los horarios existentes y los cruzará con la disponibilidad del CRM.

---

## Requisitos del servidor

- **PHP cURL**: Debe estar habilitada la extensión `php-curl`. Verificar con:
  ```bash
  php -m | grep curl
  ```
  Si no está habilitada, agregar en `php.ini`:
  ```
  extension=curl
  ```

- **Conectividad**: El servidor debe poder hacer requests HTTPS salientes a:
  - `qepnjoczsqrwdpkgvubi.supabase.co` (webhook y slots)

---

## Verificación post-deploy

### 1. Verificar que la clase carga correctamente

```bash
php -r "require_once '/ruta/al/proyecto/config/config.php'; echo class_exists('CiplasticWebhook') ? 'OK' : 'ERROR';"
```

### 2. Probar conectividad con el webhook

```bash
php -r "
require_once '/ruta/al/proyecto/config/config.php';
\$slots = CiplasticWebhook::obtenerSlotsDisponibles(date('Y-m-d'));
echo \$slots !== null ? 'CONEXION OK - ' . count(\$slots) . ' dias con slots' : 'ERROR DE CONEXION';
"
```

### 3. Probar desde el navegador

1. Ir al perfil del Dr. Hermes Avila Pelayo
2. Hacer clic en "Agendar Cita"
3. Seleccionar una fecha
4. Verificar que aparecen horarios disponibles
5. Agendar una cita de prueba
6. Verificar en los logs de PHP que aparezca `[CiplasticWebhook] OK`

### 4. Revisar logs

Buscar en los logs de PHP:
```bash
grep "CiplasticWebhook" /ruta/logs/error.log
```

- `[CiplasticWebhook] OK` = Webhook enviado correctamente
- `[CiplasticWebhook] Error` = Revisar el mensaje de error

---

## Comportamiento de seguridad

- El webhook **solo se activa** para citas del Dr. Hermes (medico_id = 2)
- Las citas de otros doctores **no se ven afectadas**
- Si el webhook falla (timeout, error de red, etc.), **la cita se crea normalmente** — el error solo se registra en logs
- Si la consulta de slots falla, **se muestran los horarios normales** del sistema como fallback
- Todos los requests llevan firma HMAC-SHA256 para seguridad

---

## Archivos incluidos en este paquete

```
deploy-ciplastic/
├── INSTRUCCIONES_DEPLOY.md        ← Este archivo
└── archivos-modificados/
    ├── config/
    │   ├── CiplasticWebhook.php   ← NUEVO - copiar a /config/
    │   └── config.php             ← REFERENCIA - solo agregar las lineas indicadas
    └── medicos/
        └── api/
            └── citas_v2.php       ← REFERENCIA - solo agregar las lineas indicadas
```
