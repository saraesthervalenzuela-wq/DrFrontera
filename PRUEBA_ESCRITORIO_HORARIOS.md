# PRUEBA DE ESCRITORIO - Sistema de Comparación de Horarios Institución-Médico

## Objetivo
Verificar que el sistema de comparación de horarios entre instituciones y médicos funcione correctamente en todos los escenarios posibles.

---

## ESCENARIO 1: Configuración Inicial - Institución con Horarios

### Datos de Prueba
- **Institución ID**: 1
- **Tipo**: Hospital
- **Nombre**: Hospital General

### Paso 1: Crear Institución con Horarios
**Acción**: Admin crea institución tipo "Hospital" y configura horarios

**Datos de entrada**:
```php
POST /admin/manage-institutions.php?action=create
tipo = "Hospital"
horarios_institucion[1][0][hora_inicio] = "09:00"
horarios_institucion[1][0][hora_fin] = "17:00"  // Lunes
horarios_institucion[2][0][hora_inicio] = "09:00"
horarios_institucion[2][0][hora_fin] = "17:00"  // Martes
```

**Proceso esperado**:
1. ✅ Se crea la institución → `instituciones` table
2. ✅ Se insertan horarios → `instituciones_horarios` table
   - `institucion_id = 1, dia_semana = 1, hora_inicio = 09:00:00, hora_fin = 17:00:00`
   - `institucion_id = 1, dia_semana = 2, hora_inicio = 09:00:00, hora_fin = 17:00:00`

**Resultado esperado**: ✅ Institución creada con horarios guardados

---

## ESCENARIO 2: Configuración de Horarios del Médico

### Datos de Prueba
- **Médico ID**: 10
- **Nombre**: Dr. Juan Pérez

### Paso 2: Configurar Horarios del Médico
**Acción**: Admin configura horarios del médico

**Datos de entrada**:
```php
POST /admin/manage-doctors.php?action=edit&id=10
horarios[1][0][hora_inicio] = "08:00"
horarios[1][0][hora_fin] = "18:00"  // Lunes (más amplio que institución)
horarios[2][0][hora_inicio] = "10:00"
horarios[2][0][hora_fin] = "15:00"  // Martes (parcialmente coincidente)
```

**Proceso esperado**:
1. ✅ Se eliminan horarios anteriores del médico
2. ✅ Se insertan nuevos horarios → `medicos_horarios` table
   - `medico_id = 10, dia_semana = 1, hora_inicio = 08:00:00, hora_fin = 18:00:00`
   - `medico_id = 10, dia_semana = 2, hora_inicio = 10:00:00, hora_fin = 15:00:00`

**Resultado esperado**: ✅ Horarios del médico guardados

---

## ESCENARIO 3: Asociar Médico a Institución

### Paso 3: Asociar Médico a Institución
**Acción**: Admin asocia médico a institución

**Datos de entrada**:
```php
POST /admin/manage-institutions.php?action=asociar_medico&id=1
medico_id = 10
```

**Proceso esperado**:
1. ✅ Se verifica que no existe asociación previa
2. ✅ Se inserta en `medicos_instituciones`
   - `medico_id = 10, institucion_id = 1, activo = 1`

**Resultado esperado**: ✅ Médico asociado a institución

---

## ESCENARIO 4: Solicitar Horarios Disponibles SIN institucion_id

### Paso 4: Usuario solicita horarios (agenda normal, no desde institución)
**Acción**: Usuario selecciona fecha para agendar cita directamente con médico

**Datos de entrada**:
```http
GET /medicos/api/citas_v2.php?action=get_available_slots&medico_id=10&fecha=2025-01-13
```

**Proceso esperado**:
1. ✅ `institucion_id` no se proporciona → `$institucion_id = 0`
2. ✅ Se saltan validaciones de institución (línea 95)
3. ✅ Se obtienen TODOS los horarios del médico para ese día
4. ✅ Se generan slots basados en horarios del médico únicamente
5. ✅ Se excluyen horas ocupadas por citas existentes

**Resultado esperado**: 
```json
{
  "success": true,
  "message": "Horarios obtenidos exitosamente",
  "data": {
    "slots": [
      {"start": "08:00", "end": "08:30", "available": true},
      {"start": "08:30", "end": "09:00", "available": true},
      ...
      {"start": "17:30", "end": "18:00", "available": true}
    ]
  }
}
```

---

## ESCENARIO 5: Solicitar Horarios Disponibles CON institucion_id (Coincidencia Total)

### Paso 5: Usuario solicita horarios desde página de institución - Lunes
**Acción**: Usuario está en página de institución y selecciona médico asociado

**Datos de entrada**:
```http
GET /medicos/api/citas_v2.php?action=get_available_slots&medico_id=10&fecha=2025-01-13&institucion_id=1
```
Nota: 2025-01-13 es un Lunes (dia_semana = 1)

**Proceso esperado**:
1. ✅ `institucion_id = 1` → Entra en validación (línea 95)
2. ✅ Verifica asociación médico-institución (líneas 97-105)
   - Query: `SELECT * FROM medicos_instituciones WHERE medico_id = 10 AND institucion_id = 1 AND activo = 1`
   - Resultado: ✅ Encontrado
3. ✅ Obtiene horarios de institución para Lunes (líneas 108-113)
   - Query: `SELECT * FROM instituciones_horarios WHERE institucion_id = 1 AND dia_semana = 1 AND activo = 1`
   - Resultado: `hora_inicio = 09:00:00, hora_fin = 17:00:00`
4. ✅ Obtiene horarios del médico para Lunes (líneas 80-88)
   - Resultado: `hora_inicio = 08:00:00, hora_fin = 18:00:00`
5. ✅ Compara horarios (líneas 121-144):
   - Médico: 08:00 - 18:00
   - Institución: 09:00 - 17:00
   - Intersección: 09:00 - 17:00 ✅
   - Duración intersección: 8 horas (28800 segundos) > 1800 segundos ✅
6. ✅ Usa horario coincidente: `hora_inicio = 09:00:00, hora_fin = 17:00:00`
7. ✅ Genera slots solo dentro del rango 09:00 - 17:00

**Resultado esperado**:
```json
{
  "success": true,
  "message": "Horarios obtenidos exitosamente",
  "data": {
    "slots": [
      {"start": "09:00", "end": "09:30", "available": true},
      {"start": "09:30", "end": "10:00", "available": true},
      ...
      {"start": "16:30", "end": "17:00", "available": true}
    ]
  }
}
```
**Nota**: NO incluye slots de 08:00-09:00 ni 17:00-18:00

---

## ESCENARIO 6: Solicitar Horarios Disponibles CON institucion_id (Coincidencia Parcial)

### Paso 6: Usuario solicita horarios desde página de institución - Martes
**Acción**: Usuario está en página de institución y selecciona médico asociado para Martes

**Datos de entrada**:
```http
GET /medicos/api/citas_v2.php?action=get_available_slots&medico_id=10&fecha=2025-01-14&institucion_id=1
```
Nota: 2025-01-14 es un Martes (dia_semana = 2)

**Proceso esperado**:
1. ✅ `institucion_id = 1` → Entra en validación
2. ✅ Verifica asociación ✅
3. ✅ Obtiene horarios de institución para Martes
   - Resultado: `hora_inicio = 09:00:00, hora_fin = 17:00:00`
4. ✅ Obtiene horarios del médico para Martes
   - Resultado: `hora_inicio = 10:00:00, hora_fin = 15:00:00`
5. ✅ Compara horarios:
   - Médico: 10:00 - 15:00
   - Institución: 09:00 - 17:00
   - Intersección: 10:00 - 15:00 ✅
   - Duración: 5 horas (18000 segundos) > 1800 segundos ✅
6. ✅ Usa horario coincidente: `hora_inicio = 10:00:00, hora_fin = 15:00:00`
7. ✅ Genera slots solo dentro del rango 10:00 - 15:00

**Resultado esperado**:
```json
{
  "success": true,
  "data": {
    "slots": [
      {"start": "10:00", "end": "10:30", "available": true},
      ...
      {"start": "14:30", "end": "15:00", "available": true}
    ]
  }
}
```

---

## ESCENARIO 7: Solicitar Horarios Disponibles CON institucion_id (Sin Coincidencia)

### Paso 7: Usuario solicita horarios - Sin coincidencia
**Datos de entrada**:
- Institución: Miércoles 09:00 - 12:00
- Médico: Miércoles 14:00 - 18:00
- Fecha: 2025-01-15 (Miércoles)

**Proceso esperado**:
1. ✅ Verifica asociación ✅
2. ✅ Obtiene horarios de institución: 09:00 - 12:00
3. ✅ Obtiene horarios del médico: 14:00 - 18:00
4. ✅ Compara horarios:
   - No hay intersección (12:00 < 14:00)
   - `$horariosCoincidentes = []`
5. ✅ Retorna mensaje de no coincidencia

**Resultado esperado**:
```json
{
  "success": true,
  "message": "No hay horarios coincidentes entre el médico y la institución para este día",
  "data": {
    "slots": []
  }
}
```

---

## ESCENARIO 8: Crear Cita SIN institucion_id

### Paso 8: Usuario crea cita directamente con médico
**Datos de entrada**:
```http
POST /medicos/api/citas_v2.php?action=create_appointment
medico_id = 10
fecha = 2025-01-13
hora_inicio = 10:00
hora_fin = 10:30
paciente_nombre = "María García"
paciente_email = "maria@example.com"
paciente_telefono = "1234567890"
```

**Proceso esperado**:
1. ✅ `institucion_id` no se proporciona → `$institucion_id = 0`
2. ✅ Se saltan validaciones de institución (línea 268)
3. ✅ Valida datos básicos
4. ✅ Verifica que el slot esté disponible
5. ✅ Crea la cita en `citas` table

**Resultado esperado**: ✅ Cita creada exitosamente

---

## ESCENARIO 9: Crear Cita CON institucion_id (Horario Válido)

### Paso 9: Usuario crea cita desde institución - Horario válido
**Datos de entrada**:
```http
POST /medicos/api/citas_v2.php?action=create_appointment
medico_id = 10
institucion_id = 1
fecha = 2025-01-13 (Lunes)
hora_inicio = 10:00
hora_fin = 10:30
paciente_nombre = "María García"
paciente_email = "maria@example.com"
paciente_telefono = "1234567890"
```

**Proceso esperado**:
1. ✅ `institucion_id = 1` → Entra en validación (línea 268)
2. ✅ Verifica asociación médico-institución (líneas 270-278) ✅
3. ✅ Obtiene horarios de institución para Lunes (líneas 285-290)
   - Resultado: `09:00:00 - 17:00:00`
4. ✅ Obtiene horarios del médico para Lunes (líneas 297-302)
   - Resultado: `08:00:00 - 18:00:00`
5. ✅ Verifica que la cita esté dentro de horarios coincidentes (líneas 308-333):
   - Hora cita: 10:00 - 10:30
   - Intersección: 09:00 - 17:00
   - Verificación: `10:00 >= 09:00 && 10:30 <= 17:00` ✅
   - `$horarioValido = true`
6. ✅ Crea la cita en `citas` table

**Resultado esperado**: ✅ Cita creada exitosamente

---

## ESCENARIO 10: Crear Cita CON institucion_id (Horario Inválido)

### Paso 10: Usuario intenta crear cita fuera de horarios coincidentes
**Datos de entrada**:
```http
POST /medicos/api/citas_v2.php?action=create_appointment
medico_id = 10
institucion_id = 1
fecha = 2025-01-13 (Lunes)
hora_inicio = 08:00  // Fuera del horario de institución (09:00-17:00)
hora_fin = 08:30
```

**Proceso esperado**:
1. ✅ Verifica asociación ✅
2. ✅ Obtiene horarios de institución: `09:00:00 - 17:00:00`
3. ✅ Obtiene horarios del médico: `08:00:00 - 18:00:00`
4. ✅ Intersección: `09:00:00 - 17:00:00`
5. ✅ Verifica que la cita esté dentro:
   - Hora cita: 08:00 - 08:30
   - Verificación: `08:00 >= 09:00` → FALSE
   - `$horarioValido = false`
6. ✅ Retorna error

**Resultado esperado**:
```json
{
  "success": false,
  "message": "La hora seleccionada no coincide con los horarios disponibles de la institución y el médico"
}
```

---

## ESCENARIO 11: Médico NO Asociado a Institución

### Paso 11: Usuario intenta agendar con médico no asociado
**Datos de entrada**:
```http
GET /medicos/api/citas_v2.php?action=get_available_slots&medico_id=20&fecha=2025-01-13&institucion_id=1
```
Nota: Médico 20 NO está asociado a institución 1

**Proceso esperado**:
1. ✅ `institucion_id = 1` → Entra en validación
2. ✅ Verifica asociación (líneas 97-105)
   - Query: `SELECT * FROM medicos_instituciones WHERE medico_id = 20 AND institucion_id = 1 AND activo = 1`
   - Resultado: NULL
3. ✅ Retorna error

**Resultado esperado**:
```json
{
  "success": false,
  "message": "El médico no está asociado a esta institución"
}
```

---

## ESCENARIO 12: Institución Sin Horarios Configurados

### Paso 12: Institución no tiene horarios para el día solicitado
**Datos de entrada**:
- Institución 1 tiene horarios solo Lunes-Viernes
- Usuario solicita horarios para Sábado

**Proceso esperado**:
1. ✅ Verifica asociación ✅
2. ✅ Obtiene horarios de institución para Sábado (líneas 108-113)
   - Query: `SELECT * FROM instituciones_horarios WHERE institucion_id = 1 AND dia_semana = 6 AND activo = 1`
   - Resultado: `[]` (vacío)
3. ✅ Retorna mensaje informativo

**Resultado esperado**:
```json
{
  "success": true,
  "message": "La institución no tiene horarios configurados para este día",
  "data": {
    "slots": []
  }
}
```

---

## CASOS EDGE A VERIFICAR

### Edge Case 1: Intersección Exacta
- Médico: 09:00 - 17:00
- Institución: 09:00 - 17:00
- **Esperado**: ✅ Coincidencia perfecta, todos los slots disponibles

### Edge Case 2: Intersección Mínima (30 minutos)
- Médico: 09:00 - 09:30
- Institución: 09:00 - 17:00
- **Esperado**: ✅ Coincidencia válida (exactamente 30 minutos = 1800 segundos)

### Edge Case 3: Intersección Menor a 30 minutos
- Médico: 09:00 - 09:20
- Institución: 09:00 - 17:00
- **Esperado**: ❌ No se considera válida (menos de 1800 segundos)

### Edge Case 4: Múltiples Franjas Horarias
- Médico: 09:00-12:00 y 14:00-17:00
- Institución: 10:00-11:00 y 15:00-16:00
- **Esperado**: ✅ Dos intersecciones válidas

### Edge Case 5: Horarios que se Tocan (sin solaparse)
- Médico: 09:00 - 12:00
- Institución: 12:00 - 17:00
- **Esperado**: ❌ No hay intersección (12:00 no se cuenta como común)

---

## VERIFICACIÓN DE CÓDIGO

### Puntos Críticos a Revisar:

1. **Lógica de Intersección** (líneas 131-143):
   ```php
   if ($inicioMedico < $finInst && $finMedico > $inicioInst) {
       $inicioComun = max($inicioMedico, $inicioInst);
       $finComun = min($finMedico, $finInst);
   ```
   ✅ Correcto: Verifica solapamiento antes de calcular intersección

2. **Validación de Duración Mínima** (línea 137):
   ```php
   if (($finComun - $inicioComun) >= 1800) {
   ```
   ✅ Correcto: Requiere al menos 30 minutos

3. **Validación en Create Appointment** (líneas 327-328):
   ```php
   if ($horaInicioTimestamp >= $inicioComun && $horaFinTimestamp <= $finComun) {
   ```
   ✅ Correcto: Verifica que la cita completa esté dentro del horario común

4. **Manejo de Horarios Múltiples**:
   ✅ Correcto: Itera sobre todas las combinaciones médico-institución

---

## CONCLUSIÓN

El sistema debe:
- ✅ Permitir agendar citas normalmente sin `institucion_id`
- ✅ Comparar horarios cuando se proporciona `institucion_id`
- ✅ Mostrar solo slots coincidentes cuando se agenda desde institución
- ✅ Validar que las citas creadas estén dentro de horarios coincidentes
- ✅ Manejar correctamente casos sin coincidencia
- ✅ Validar asociación médico-institución

**Estado**: ✅ Sistema completo y funcional según diseño

---

## NOTA IMPORTANTE: Pasar institucion_id desde la Página de Institución

### Punto Pendiente
Actualmente, cuando un usuario hace clic en un médico desde la página de institución (`instituciones/institucion.php`), se redirige al perfil del médico sin pasar el `institucion_id`. 

**Ubicación actual** (línea 877):
```php
<a href="/medicos/perfil.php?id=<?php echo $medico['id']; ?>">
```

### Solución Recomendada
Modificar el enlace para incluir `institucion_id`:
```php
<a href="/medicos/perfil.php?id=<?php echo $medico['id']; ?>&institucion_id=<?php echo $institucion['id']; ?>">
```

Y luego en `medicos/perfil.php`, detectar este parámetro y pasarlo a la API:
```javascript
const urlParams = new URLSearchParams(window.location.search);
const institucionId = urlParams.get('institucion_id');

const params = new URLSearchParams({
    action: 'get_available_slots',
    medico_id: medicoId,
    fecha: date,
    ubicacion_id: locationId || '',
    institucion_id: institucionId || ''  // Agregar esto
});
```

Y al crear la cita:
```javascript
const formData = {
    action: 'create_appointment',
    medico_id: medicoId,
    institucion_id: institucionId || '',  // Agregar esto
    fecha: selectedDate,
    hora_inicio: selectedTimeSlot.start,
    // ... resto de campos
};
```

**Estado**: ⚠️ Pendiente de implementar para completar el flujo desde la página de institución

