# Configuración de Base de Datos - Doctor Frontera

## ✅ Configuración Completada

La base de datos ha sido configurada correctamente con los siguientes detalles:

### Puertos Configurados (sin conflictos)

- **MySQL**: Puerto `3307` (externo) → `3306` (interno del contenedor)
  - Evita conflicto con MySQL local que usa el puerto 3306
  
- **Nginx**: Puerto `8080` (externo) → `80` (interno del contenedor)
  - Evita conflicto con servicios web que usan el puerto 80
  
- **phpMyAdmin**: Puerto `8082` (externo) → `80` (interno del contenedor)
  - Interfaz web para administrar la base de datos

### Credenciales de Base de Datos

- **Host**: `mysql` (dentro de Docker) o `localhost:3307` (desde fuera)
- **Base de datos**: `vacunam1_doctor_frontera`
- **Usuario**: `vacunam1_drfrontera`
- **Contraseña**: `@Alan935gg2k25`
- **Usuario root**: `root`
- **Contraseña root**: `rootpassword`

### Archivos de Configuración

1. **docker-compose.yml**: Configuración de servicios Docker
2. **config/database.php**: Configuración de conexión PHP
3. **docker/mysql/init/01-init-db.sh**: Script de inicialización automática
4. **import-database.sh**: Script manual para importar la base de datos
5. **check-ports.sh**: Script para verificar disponibilidad de puertos

## 🚀 Inicio Rápido

### 1. Verificar Puertos Disponibles

```bash
./check-ports.sh
```

### 2. Iniciar los Servicios

```bash
# Opción 1: Usando npm
npm run dev

# Opción 2: Usando docker-compose directamente
docker-compose up -d
```

### 3. Importar la Base de Datos

Si es la primera vez que inicias el proyecto:

```bash
# Opción 1: Usando el script
./import-database.sh

# Opción 2: Usando npm
npm run db:import

# Opción 3: Manualmente
gunzip -c "base de datos/vacunam1_vacunam1.sql.gz" | docker exec -i doctor_frontera_mysql mysql -uroot -prootpassword vacunam1_doctor_frontera
```

### 4. Acceder a la Aplicación

- **Aplicación web**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8082
  - Usuario: `root`
  - Contraseña: `rootpassword`

## 📋 Comandos Útiles

### Gestión de Servicios

```bash
# Iniciar servicios
npm start
# o
docker-compose up -d

# Detener servicios
npm stop
# o
docker-compose down

# Ver logs
npm run logs
# o
docker-compose logs -f

# Ver logs de un servicio específico
docker-compose logs -f mysql
docker-compose logs -f php
docker-compose logs -f nginx

# Reiniciar servicios
npm run restart
# o
docker-compose restart
```

### Base de Datos

```bash
# Acceder a la shell de MySQL
npm run db:shell
# o
docker exec -it doctor_frontera_mysql mysql -uroot -prootpassword vacunam1_doctor_frontera

# Importar base de datos
npm run db:import
# o
./import-database.sh

# Verificar estado de MySQL
docker exec doctor_frontera_mysql mysqladmin ping -h localhost -u root -prootpassword
```

### Limpieza

```bash
# Detener y eliminar contenedores y volúmenes
npm run clean
# o
docker-compose down -v

# Reconstruir imágenes
npm run build
# o
docker-compose build --no-cache
```

## 🔧 Solución de Problemas

### Los servicios no inician

```bash
# Verificar logs
docker-compose logs

# Reconstruir y reiniciar
docker-compose down -v
docker-compose up -d --build
```

### Error de conexión a la base de datos

1. Verificar que MySQL esté corriendo:
   ```bash
   docker ps | grep doctor_frontera_mysql
   ```

2. Verificar que MySQL esté listo:
   ```bash
   docker exec doctor_frontera_mysql mysqladmin ping -h localhost -u root -prootpassword
   ```

3. Verificar logs de MySQL:
   ```bash
   docker-compose logs mysql
   ```

### Puerto ocupado

Si algún puerto está ocupado:

1. Verificar qué proceso lo está usando:
   ```bash
   ./check-ports.sh
   ```

2. Modificar el puerto en `docker-compose.yml` si es necesario

3. Reiniciar los servicios:
   ```bash
   docker-compose down
   docker-compose up -d
   ```

### La base de datos no se importa automáticamente

Si la base de datos no se importa al iniciar:

1. Verificar que el archivo SQL existe:
   ```bash
   ls -lh "base de datos/vacunam1_vacunam1.sql.gz"
   ```

2. Importar manualmente:
   ```bash
   ./import-database.sh
   ```

## 📝 Notas Importantes

- Los puertos están configurados para evitar conflictos con servicios locales
- La configuración detecta automáticamente si está corriendo en Docker o localmente
- El archivo SQL se descomprime automáticamente durante la importación
- Los volúmenes de MySQL persisten los datos entre reinicios

## 🔒 Seguridad

⚠️ **IMPORTANTE**: Las contraseñas en este archivo son para desarrollo. 
En producción, usa variables de entorno y contraseñas seguras.

Para usar variables de entorno en producción, crea un archivo `.env`:

```env
MYSQL_ROOT_PASSWORD=tu_password_seguro_aqui
MYSQL_PASSWORD=tu_password_seguro_aqui
DB_PASS=tu_password_seguro_aqui
```

Y referencia las variables en `docker-compose.yml`:

```yaml
environment:
  MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
  MYSQL_PASSWORD: ${MYSQL_PASSWORD}
```


