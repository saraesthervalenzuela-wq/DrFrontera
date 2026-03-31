# Estructura de Base de Datos Esperada - Doctor Frontera

## 📋 Tablas Principales Requeridas

Basado en el análisis del código, la aplicación espera las siguientes tablas:

### 👥 **Tabla: `usuarios`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nombre` (VARCHAR)
- `apellido` (VARCHAR)
- `email` (VARCHAR, UNIQUE)
- `password` (VARCHAR)
- `rol_id` (INT) - Referencia a tabla `roles`
- `activo` (TINYINT(1)) - 1 = activo, 0 = inactivo
- `telefono` (VARCHAR, opcional)
- `token_verificacion` (VARCHAR, opcional)
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 👨‍⚕️ **Tabla: `medicos`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `usuario_id` (INT) - Foreign key a `usuarios.id`
- `cedula_profesional` (VARCHAR)
- `especialidad_id` (INT) - Referencia a `especialidades.id`
- `universidad` (VARCHAR)
- `verificado` (TINYINT(1)) - 1 = verificado, 0 = no verificado
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 📋 **Tabla: `medicos_perfiles`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Foreign key a `medicos.id`
- `especialidad_id` (INT) - Referencia a `especialidades.id`
- `descripcion` (TEXT)
- `mostrar_en_inicio` (TINYINT(1)) - 1 = mostrar, 0 = no mostrar
- `verificado` (TINYINT(1))
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 🏥 **Tabla: `instituciones`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nombre` (VARCHAR)
- `tipo` (VARCHAR) - Tipo de institución
- `descripcion` (TEXT)
- `direccion` (TEXT)
- `ciudad` (VARCHAR)
- `estado` (VARCHAR)
- `codigo_postal` (VARCHAR)
- `activo` (TINYINT(1)) - 1 = activo, 0 = inactivo
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 📰 **Tabla: `noticias`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `titulo` (VARCHAR)
- `subtitulo` (VARCHAR, opcional)
- `slug` (VARCHAR, UNIQUE)
- `contenido` (TEXT)
- `resumen` (TEXT, opcional)
- `imagen_destacada` (VARCHAR)
- `categoria_id` (INT) - Referencia a `categorias_noticias.id`
- `autor_id` (INT) - Referencia a `usuarios.id`
- `estado` (VARCHAR) - 'publicado', 'borrador', etc.
- `visitas` (INT, DEFAULT 0)
- `activo` (TINYINT(1))
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 📂 **Tabla: `categorias_noticias`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nombre` (VARCHAR)
- `slug` (VARCHAR, UNIQUE)
- `descripcion` (TEXT)
- `color` (VARCHAR) - Color para categoría
- `activo` (TINYINT(1))
- `created_at` (TIMESTAMP)

### 🎓 **Tabla: `especialidades`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nombre` (VARCHAR)
- `slug` (VARCHAR, UNIQUE)
- `descripcion` (TEXT)
- `prefijo` (VARCHAR) - Prefijo de la especialidad (ej: "Dr.", "Dra.")
- `logo` (VARCHAR) - Ruta al logo
- `activo` (TINYINT(1))
- `created_at` (TIMESTAMP)

### 💬 **Tabla: `comentarios`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `noticia_id` (INT) - Referencia a `noticias.id`
- `usuario_id` (INT) - Referencia a `usuarios.id`
- `comentario_padre_id` (INT, NULL) - Para comentarios anidados
- `nombre` (VARCHAR) - Nombre del comentarista
- `email` (VARCHAR) - Email del comentarista
- `contenido` (TEXT)
- `estado` (VARCHAR) - Estado del comentario
- `likes` (INT, DEFAULT 0)
- `ip_address` (VARCHAR)
- `user_agent` (VARCHAR)
- `created_at` (TIMESTAMP)

### 👍 **Tabla: `comentarios_likes`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `comentario_id` (INT) - Referencia a `comentarios.id`
- `ip_address` (VARCHAR)
- `created_at` (TIMESTAMP)

### 🚨 **Tabla: `comentarios_reportes`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `comentario_id` (INT) - Referencia a `comentarios.id`
- `ip_address` (VARCHAR)
- `motivo` (VARCHAR)
- `descripcion` (TEXT)
- `created_at` (TIMESTAMP)

### ⚙️ **Tabla: `configuracion`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `clave` (VARCHAR, UNIQUE) - Clave de configuración
- `valor` (TEXT) - Valor de la configuración
- `tipo` (VARCHAR) - 'texto', 'boolean', 'json'
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 📧 **Tabla: `newsletter_suscriptores`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `email` (VARCHAR, UNIQUE)
- `nombre` (VARCHAR)
- `token` (VARCHAR) - Token de verificación
- `estado` (VARCHAR) - 'pendiente', 'activo', 'desuscrito'
- `ip_address` (VARCHAR)
- `user_agent` (VARCHAR)
- `fecha_suscripcion` (TIMESTAMP)
- `fecha_confirmacion` (TIMESTAMP, NULL)
- `fecha_desuscripcion` (TIMESTAMP, NULL)
- `fecha_actualizacion` (TIMESTAMP)

### 📧 **Tabla: `newsletter_categorias`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `suscriptor_id` (INT) - Referencia a `newsletter_suscriptores.id`
- `categoria_id` (INT) - Referencia a `categorias_noticias.id`

### 📅 **Tabla: `citas`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Referencia a `medicos.id`
- `paciente_id` (INT) - Referencia a `usuarios.id` (opcional)
- `paciente_nombre` (VARCHAR)
- `fecha_hora` (DATETIME)
- `motivo` (TEXT)
- `estado` (VARCHAR) - 'pendiente', 'confirmada', 'cancelada', etc.
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

### 📅 **Tabla: `medicos_horarios`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Referencia a `medicos.id`
- `ubicacion_id` (INT) - Referencia a `medicos_ubicaciones.id`
- `dia_semana` (INT) - 0-6 (Domingo-Sábado)
- `hora_inicio` (TIME)
- `hora_fin` (TIME)
- `activo` (TINYINT(1))

### 📍 **Tabla: `medicos_ubicaciones`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Referencia a `medicos.id`
- `nombre` (VARCHAR) - Nombre del consultorio
- `direccion` (TEXT)
- `ciudad` (VARCHAR)
- `activo` (TINYINT(1))

### 🎫 **Tabla: `cupones`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `titulo` (VARCHAR)
- `descripcion` (TEXT)
- `descuento` (DECIMAL)
- `fecha_inicio` (DATE)
- `fecha_fin` (DATE)
- `activo` (TINYINT(1))
- `created_at` (TIMESTAMP)

### 🎫 **Tabla: `cupon_codigos`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `cupon_id` (INT) - Referencia a `cupones.id`
- `codigo` (VARCHAR, UNIQUE)
- `usado` (TINYINT(1))
- `fecha_uso` (TIMESTAMP, NULL)

### 🎫 **Tabla: `cupon_instituciones`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `cupon_id` (INT) - Referencia a `cupones.id`
- `institucion_id` (INT) - Referencia a `instituciones.id`

### 👤 **Tabla: `roles`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nombre` (VARCHAR) - 'admin', 'medico', 'usuario'
- `descripcion` (TEXT)

### 📝 **Tabla: `posts`** (Red Social)
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Referencia a `medicos.id`
- `contenido` (TEXT)
- `imagen` (VARCHAR)
- `tipo` (VARCHAR) - 'texto', 'imagen', etc.
- `activo` (TINYINT(1))
- `created_at` (TIMESTAMP)

### 👍 **Tabla: `likes_posts`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `post_id` (INT) - Referencia a `posts.id`
- `usuario_id` (INT) - Referencia a `usuarios.id`
- `created_at` (TIMESTAMP)

### 💬 **Tabla: `comentarios_posts`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `post_id` (INT) - Referencia a `posts.id`
- `usuario_id` (INT) - Referencia a `usuarios.id`
- `contenido` (TEXT)
- `activo` (TINYINT(1))
- `created_at` (TIMESTAMP)

### 📊 **Tabla: `medicos_estadisticas`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Referencia a `medicos.id`
- `visitas_perfil` (INT, DEFAULT 0)
- `citas_totales` (INT, DEFAULT 0)
- `updated_at` (TIMESTAMP)

### 🏆 **Tabla: `medicos_certificaciones`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `medico_id` (INT) - Referencia a `medicos.id`
- `nombre` (VARCHAR)
- `institucion` (VARCHAR)
- `fecha_obtencion` (DATE)
- `archivo` (VARCHAR)

### 📧 **Tabla: `newsletter_envios`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `asunto` (VARCHAR)
- `contenido` (TEXT)
- `tipo_envio` (VARCHAR)
- `total_destinatarios` (INT)
- `enviados_exitosos` (INT)
- `errores` (INT)
- `estado` (VARCHAR)
- `fecha_envio` (TIMESTAMP)
- `fecha_completado` (TIMESTAMP, NULL)
- `usuario_id` (INT)

### 📧 **Tabla: `newsletter_envios_individuales`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `envio_id` (INT) - Referencia a `newsletter_envios.id`
- `suscriptor_id` (INT) - Referencia a `newsletter_suscriptores.id`
- `estado` (VARCHAR)
- `fecha_envio` (TIMESTAMP)

### 📝 **Tabla: `activity_log`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `usuario_id` (INT)
- `accion` (VARCHAR)
- `descripcion` (TEXT)
- `created_at` (TIMESTAMP)

### 📞 **Tabla: `contact_interactions`**
**Columnas esperadas:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nombre` (VARCHAR)
- `email` (VARCHAR)
- `mensaje` (TEXT)
- `created_at` (TIMESTAMP)

## 🔍 Comparación con Base de Datos Actual

### ✅ Tablas que existen en la BD actual:
- `users` (pero el código espera `usuarios`)
- `configuracion` ✅
- `directories` (similar a `instituciones` pero estructura diferente)
- `patients` (similar a pacientes pero no a médicos)
- `roles` ✅ (probablemente)
- `files` (para archivos)

### ❌ Tablas que faltan o tienen estructura diferente:
- `medicos` - Creada pero puede faltar columnas
- `medicos_perfiles` - Creada pero puede faltar columnas
- `instituciones` - Creada pero puede faltar columnas
- `noticias` - Creada pero puede faltar columnas
- `categorias_noticias` - No existe
- `especialidades` - Creada pero falta columna `prefijo`
- `comentarios` - No existe
- `comentarios_likes` - No existe
- `comentarios_reportes` - No existe
- `newsletter_suscriptores` - No existe
- `newsletter_categorias` - No existe
- `citas` - No existe
- `medicos_horarios` - No existe
- `medicos_ubicaciones` - No existe
- `cupones` - No existe
- `cupon_codigos` - No existe
- `cupon_instituciones` - No existe
- `posts` - No existe
- `likes_posts` - No existe
- `comentarios_posts` - No existe
- Y otras...

## 📝 Conclusión

La base de datos importada (`vacunam1_vacunam1.sql.gz`) parece ser de un sistema diferente (posiblemente un sistema de vacunación o clínica veterinaria, basado en tablas como `animals`, `vaccines`, `vaccine_schedules`, `clinical_records`, etc.).

**El código de Doctor Frontera espera una estructura completamente diferente** orientada a:
- Sistema de citas médicas
- Directorio de médicos e instituciones
- Revista médica con noticias y comentarios
- Sistema de cupones
- Newsletter
- Red social para médicos

**Recomendación:** Necesitas importar o crear la base de datos correcta para Doctor Frontera, no la que está actualmente importada.


