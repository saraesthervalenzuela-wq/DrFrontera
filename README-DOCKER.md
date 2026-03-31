# Doctor Frontera - Guía de Docker

Este proyecto está configurado para ejecutarse con Docker y Docker Compose.

## Requisitos Previos

- Docker Desktop instalado y ejecutándose
- Docker Compose (incluido en Docker Desktop)

## Inicio Rápido

1. **Iniciar el proyecto:**
   ```bash
   npm run dev
   ```
   
   O manualmente:
   ```bash
   docker-compose up -d
   ```

2. **Acceder a la aplicación:**
   - Aplicación web: http://localhost:8080
   - phpMyAdmin: http://localhost:8082

## Comandos Disponibles

- `npm run dev` - Inicia todos los servicios en modo detached
- `npm start` - Inicia los servicios
- `npm stop` - Detiene los servicios
- `npm run restart` - Reinicia los servicios
- `npm run logs` - Muestra los logs en tiempo real
- `npm run build` - Reconstruye las imágenes Docker
- `npm run clean` - Detiene y elimina todos los contenedores y volúmenes
- `npm run db:import` - Importa la base de datos desde el archivo SQL
- `npm run db:shell` - Abre una shell de MySQL

## Importar Base de Datos

Si necesitas importar la base de datos:

1. Descomprime el archivo SQL si está comprimido:
   ```bash
   gunzip "base de datos/vacunam1_vacunam1.sql.gz"
   ```

2. Importa la base de datos:
   ```bash
   npm run db:import
   ```

   O manualmente:
   ```bash
   docker exec -i doctor_frontera_mysql mysql -uroot -prootpassword vacunam1_doctor_frontera < "base de datos/vacunam1_vacunam1.sql"
   ```

## Estructura de Servicios

- **nginx**: Servidor web (puerto 8080)
- **php**: Servidor PHP-FPM 8.2
- **mysql**: Base de datos MySQL 8.0 (puerto 3306)
- **phpmyadmin**: Interfaz web para MySQL (puerto 8081)

## Configuración

La configuración de la base de datos se detecta automáticamente:
- En Docker: usa `mysql` como host
- En desarrollo local: usa `localhost`

## Solución de Problemas

### Los servicios no inician
```bash
docker-compose down
docker-compose up -d --build
```

### Ver logs de un servicio específico
```bash
docker-compose logs -f php
docker-compose logs -f mysql
docker-compose logs -f nginx
```

### Reiniciar un servicio específico
```bash
docker-compose restart php
docker-compose restart mysql
```

### Limpiar todo y empezar de nuevo
```bash
npm run clean
npm run build
npm run dev
```

