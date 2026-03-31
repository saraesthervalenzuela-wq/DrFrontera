# 🔧 SOLUCIÓN: No veo el botón "Chat con IA"

## ⚠️ DIAGNÓSTICO RÁPIDO

**Problema reportado:**
> "estoy entrando como admin y no veo la seccion de chat con ia"

## 🎯 SOLUCIÓN MÁS PROBABLE

El **99%** de las veces este problema se debe a que:

### La sesión PHP tiene datos ANTIGUOS

Cuando actualizas la base de datos para hacer a un usuario `admin`, la sesión PHP **NO se actualiza automáticamente**. La sesión guarda los valores cuando el usuario **inicia sesión**, no cuando cambias la base de datos.

## ✅ SOLUCIÓN PASO A PASO

### PASO 1: Abrir Herramienta de Diagnóstico

Abre en tu navegador:
```
https://doctorfrontera.com/debug-chat-ia.php
```

Esta herramienta te dirá **EXACTAMENTE**:
- ✅ Si tu sesión PHP tiene `rol_id = 1`
- ✅ Si tu sesión PHP tiene `tipo_usuario = 'admin'`
- ✅ Si la variable `$esAdmin` es `true` o `false`
- ✅ Si el botón se está renderizando en el HTML

### PASO 2: Si dice "NO ERES ADMINISTRADOR"

Ejecuta en MySQL:
```sql
UPDATE usuarios 
SET rol_id = 1, tipo_usuario = 'admin' 
WHERE id = TU_ID_DE_USUARIO;
```

**LUEGO (OBLIGATORIO):**
1. Cierra sesión en el sitio
2. Vuelve a iniciar sesión
3. Ahora tu sesión PHP tendrá los valores actualizados

### PASO 3: Si dice "ERES ADMINISTRADOR"

El problema es **caché del navegador**.

**Solución:**
1. Cierra **TODAS** las pestañas de `doctorfrontera.com`
2. Cierra sesión
3. Limpia caché del navegador:
   - **Chrome/Edge:** `Ctrl+Shift+Delete` → "Todo el tiempo" → Marcar "Caché" → Limpiar
   - **Firefox:** `Ctrl+Shift+Delete` → "Todo" → Marcar "Caché" → Limpiar
4. **Cierra el navegador completamente**
5. Abre el navegador de nuevo
6. Inicia sesión
7. Refresca con `Ctrl+Shift+R`

## 🔍 VERIFICACIÓN EN CONSOLA DEL NAVEGADOR

Presiona `F12` en cualquier página de `doctorfrontera.com` y ejecuta:

```javascript
console.log('Widget existe:', !!document.getElementById('soporteWidget'));
console.log('Data es-admin:', document.getElementById('soporteWidget')?.dataset.esAdmin);
console.log('Botón IA existe:', !!document.querySelector('.soporte-action-ia'));
console.log('SoporteWidget.esAdmin:', SoporteWidget?.esAdmin);
```

### Resultados Esperados (Si eres admin):
```
Widget existe: true
Data es-admin: "1"
Botón IA existe: true
SoporteWidget.esAdmin: true
```

### Si el resultado es diferente:

| Resultado | Problema | Solución |
|-----------|----------|----------|
| `Widget existe: false` | Widget no cargado | Refresca la página |
| `Data es-admin: "0"` | Sesión no tiene permisos | Cierra sesión y vuelve a entrar |
| `Botón IA existe: false` | Botón no se renderizó | PHP no lo generó porque `$esAdmin = false` |
| `SoporteWidget.esAdmin: false` | JS no lee el permiso | El HTML tiene `data-es-admin="0"` |

## 🛠️ VERIFICACIÓN DE BASE DE DATOS

```sql
-- Ver tu usuario actual
SELECT id, nombre, apellido, email, rol_id, tipo_usuario 
FROM usuarios 
WHERE email = 'TU_EMAIL_AQUI';
```

**Debe mostrar:**
- `rol_id: 1`
- `tipo_usuario: admin`

**Si no es así, ejecuta:**
```sql
UPDATE usuarios 
SET rol_id = 1, tipo_usuario = 'admin' 
WHERE email = 'TU_EMAIL_AQUI';
```

**Y luego CIERRA SESIÓN y vuelve a entrar.**

## 📋 CHECKLIST COMPLETO

Sigue este checklist en orden:

- [ ] 1. **Verificar BD**: Ejecutar `SELECT` para ver `rol_id` y `tipo_usuario`
- [ ] 2. **Actualizar BD** (si necesario): Ejecutar `UPDATE` con rol admin
- [ ] 3. **Cerrar sesión**: Click en "Cerrar sesión" en el sitio
- [ ] 4. **Cerrar todas las pestañas** del sitio
- [ ] 5. **Limpiar caché**: `Ctrl+Shift+Delete`
- [ ] 6. **Cerrar navegador**: Completamente
- [ ] 7. **Abrir navegador** de nuevo
- [ ] 8. **Iniciar sesión** de nuevo
- [ ] 9. **Verificar con debug-chat-ia.php**: Debe decir "ERES ADMINISTRADOR"
- [ ] 10. **Abrir widget de soporte**: Click en el botón flotante
- [ ] 11. **✅ Ver botón "Chat con IA"**: Con icono 🤖

## 🚨 SI AÚN NO FUNCIONA

Después de seguir TODOS los pasos anteriores, si aún no ves el botón:

### Opción A: Verificar archivo soporte-widget.php

```bash
grep -n "esAdmin" /home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/includes/soporte-widget.php
```

Debe mostrar líneas con:
```php
$esAdmin = (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1) || 
           (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin');
```

Y:
```php
data-es-admin="<?php echo $esAdmin ? '1' : '0'; ?>"
```

Y:
```php
<?php if ($esAdmin): ?>
<button id="chatIaBtn" class="soporte-action-btn soporte-action-ia">
```

### Opción B: Verificar que el widget se está incluyendo

Busca en la página donde no ves el botón:

1. Presiona `Ctrl+U` (Ver código fuente)
2. Busca `soporteWidget` (Ctrl+F)
3. Debe aparecer `<div id="soporteWidget"`
4. Busca `data-es-admin`
5. Si eres admin, debe decir `data-es-admin="1"`
6. Busca `chatIaBtn`
7. Si eres admin, debe aparecer `<button id="chatIaBtn"`

Si **NO aparece** `chatIaBtn` en el HTML:
→ El problema es que `$esAdmin` era `false` cuando se generó el HTML
→ **Solución:** Cierra sesión, vuelve a entrar

## 💡 EXPLICACIÓN TÉCNICA

### ¿Por qué necesito cerrar sesión?

Cuando inicias sesión, el código de autenticación carga datos de la BD y los guarda en `$_SESSION`:

```php
$_SESSION['usuario_id'] = 123;
$_SESSION['rol_id'] = 3;          // Valor ORIGINAL de la BD
$_SESSION['tipo_usuario'] = 'usuario';  // Valor ORIGINAL de la BD
```

Si **después** actualizas la BD:

```sql
UPDATE usuarios SET rol_id = 1 WHERE id = 123;
```

La sesión PHP **NO se entera** del cambio. Sigue teniendo `rol_id = 3`.

**Solución:** Cerrar sesión (destruye `$_SESSION`) y volver a iniciar sesión (recarga valores de BD).

### ¿Por qué el botón no se ve?

El botón se genera **solo si** `$esAdmin = true`:

```php
<?php if ($esAdmin): ?>
    <button id="chatIaBtn">Chat con IA</button>
<?php endif; ?>
```

Si tu sesión tiene `rol_id = 3`, entonces `$esAdmin = false`, y el botón **no se genera**.

El HTML enviado al navegador **no incluye** el botón.

Por eso JavaScript no lo puede encontrar: **no existe en el DOM**.

## 📁 ARCHIVOS DE AYUDA

Creados para ti:

1. **`debug-chat-ia.php`** - Herramienta web de diagnóstico
2. **`test-session-admin.php`** - Verificación de sesión básica
3. **`HACER_ADMIN.sql`** - Scripts SQL
4. **`PERMISOS_CHAT_IA.md`** - Documentación de permisos
5. **`SOLUCION_CHAT_IA.md`** - Este archivo

## 🎯 RESUMEN RÁPIDO

**El problema más común:**
> Actualizaste la BD pero no cerraste sesión

**La solución más rápida:**
1. Cierra sesión
2. Vuelve a iniciar sesión
3. ✅ Listo

---

## 📞 ÚLTIMA OPCIÓN

Si **NADA** de lo anterior funciona, envía los resultados de:

1. `debug-chat-ia.php` (captura de pantalla)
2. Consola del navegador (los 4 `console.log`)
3. Este comando SQL:
   ```sql
   SELECT id, rol_id, tipo_usuario FROM usuarios WHERE id = TU_ID;
   ```

Con esa información se puede identificar el problema exacto.

---

**Creado:** 2026-01-13
**Para:** Proyecto Doctor Frontera
**Feature:** Chat con IA (solo administradores)


