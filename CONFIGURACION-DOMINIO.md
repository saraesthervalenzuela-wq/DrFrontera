# Configuración de Dominio - Doctor Frontera

## ✅ Configuración Completada

Se ha configurado el proyecto para asegurar que **doctorfrontera.com** sea siempre el dominio principal y que cualquier acceso con otro dominio (incluyendo www.doctorfrontera.com) sea redirigido automáticamente a **doctorfrontera.com**.

## 🔧 Cambios Realizados

### 1. Archivo `.htaccess`

Se agregaron reglas de redirección que:
- Redirigen `www.doctorfrontera.com` → `doctorfrontera.com`
- Redirigen cualquier otro dominio → `doctorfrontera.com`
- Permiten localhost y dominios locales para desarrollo

**Ubicación**: `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/.htaccess`

### 2. Archivo `config/config.php`

Se agregó verificación en PHP que:
- Detecta si el dominio actual no es `doctorfrontera.com`
- Redirige automáticamente al dominio correcto
- Excluye localhost y dominios locales para desarrollo

**Ubicación**: `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/config/config.php`

### 3. Configuración de Nginx

Se actualizó la configuración de Nginx para:
- Crear un servidor separado para `www.doctorfrontera.com` que redirige a `doctorfrontera.com`
- Aceptar `doctorfrontera.com` y `localhost` en el servidor principal
- Redirigir cualquier otro dominio a `doctorfrontera.com`

**Ubicación**: `/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/docker/nginx/default.conf`

## 🎯 Comportamiento

### En Producción (doctorfrontera.com)

- ✅ `doctorfrontera.com` → Funciona normalmente
- ✅ `www.doctorfrontera.com` → Redirige a `doctorfrontera.com`
- ✅ Cualquier otro dominio → Redirige a `doctorfrontera.com`

### En Desarrollo Local

- ✅ `localhost` → Funciona normalmente (sin redirección)
- ✅ `127.0.0.1` → Funciona normalmente (sin redirección)
- ✅ `localhost:8080` → Funciona normalmente (sin redirección)
- ✅ `*.local` → Funciona normalmente (sin redirección)

## 🔒 Seguridad

Esta configuración asegura que:
1. **SEO**: Todas las URLs apuntan al mismo dominio (evita contenido duplicado)
2. **Seguridad**: Previene ataques de dominio confuso
3. **Consistencia**: Los usuarios siempre acceden al dominio correcto

## 📝 Notas Importantes

### HTTPS

Las redirecciones actualmente usan el mismo protocolo (`$scheme`). Si tienes SSL/HTTPS configurado:

1. **En .htaccess**: Descomenta las líneas de HTTPS:
   ```apache
   RewriteCond %{HTTPS} off
   RewriteCond %{HTTP_HOST} ^doctorfrontera\.com$ [NC]
   RewriteRule ^(.*)$ https://doctorfrontera.com/$1 [R=301,L]
   ```

2. **En nginx**: Agrega un bloque `server` para HTTPS en `docker/nginx/default.conf`:
   ```nginx
   server {
       listen 443 ssl;
       server_name doctorfrontera.com;
       # ... configuración SSL ...
   }
   ```

### Verificación

Para verificar que funciona correctamente:

1. **Desde el navegador**:
   - Accede a `www.doctorfrontera.com` → Debe redirigir a `doctorfrontera.com`
   - Accede a cualquier otro dominio → Debe redirigir a `doctorfrontera.com`

2. **Desde la línea de comandos**:
   ```bash
   curl -I http://www.doctorfrontera.com
   # Debe mostrar: Location: http://doctorfrontera.com/
   ```

## 🚀 Próximos Pasos

1. Si tienes SSL/HTTPS, configura las redirecciones HTTPS
2. Verifica que los certificados SSL estén configurados correctamente
3. Prueba las redirecciones en producción

## ⚠️ Advertencias

- Las redirecciones están configuradas para HTTP. Si usas HTTPS, asegúrate de configurar SSL correctamente.
- En desarrollo local, las redirecciones están deshabilitadas para facilitar el trabajo.
- Si cambias el dominio, actualiza `SITE_URL` en `config/config.php` y las reglas de redirección.


