<?php
/**
 * Funciones específicas del negocio para Doctor Frontera
 * Contiene funciones relacionadas con usuarios, médicos, noticias, etc.
 */

// Incluir configuraciones
require_once __DIR__ . '/config.php';

/**
 * FUNCIONES DE USUARIOS
 */

/**
 * Crear un nuevo usuario
 */
function createUser($email, $password, $nombre, $apellido, $rol_id = ROLE_USUARIO, $telefono = null) {
    $db = getDB();
    
    // Verificar si el email ya existe
    $existingUser = $db->selectOne(
        "SELECT id FROM usuarios WHERE email = ?", 
        [$email]
    );
    
    if ($existingUser) {
        return ['success' => false, 'message' => 'El email ya está registrado'];
    }
    
    // Hashear contraseña
    $hashedPassword = hashPassword($password);
    $verificationToken = generateToken(16);
    
    // Insertar usuario
    $userId = $db->execute(
        "INSERT INTO usuarios (email, password, rol_id, nombre, apellido, telefono, token_verificacion) 
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$email, $hashedPassword, $rol_id, $nombre, $apellido, $telefono, $verificationToken]
    );
    
    if ($userId) {
        return [
            'success' => true, 
            'user_id' => $userId, 
            'verification_token' => $verificationToken,
            'message' => 'Usuario creado exitosamente'
        ];
    }
    
    return ['success' => false, 'message' => 'Error al crear usuario'];
}

/**
 * Autenticar usuario
 */
function authenticateUser($email, $password) {
    $db = getDB();
    
    $user = $db->selectOne(
        "SELECT u.*, r.nombre as rol_nombre 
         FROM usuarios u 
         JOIN roles r ON u.rol_id = r.id 
         WHERE u.email = ? AND u.activo = 1",
        [$email]
    );
    
    if ($user && verifyPassword($password, $user['password'])) {
        // Iniciar sesión
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $_SESSION['user_apellido'] = $user['apellido'];
        $_SESSION['user_rol'] = $user['rol_id'];
        $_SESSION['user_rol_nombre'] = $user['rol_nombre'];
        $_SESSION['user_foto'] = $user['foto_perfil'];
        $_SESSION['last_activity'] = time();
        
        return ['success' => true, 'user' => $user];
    }
    
    return ['success' => false, 'message' => 'Credenciales inválidas'];
}

/**
 * Cerrar sesión
 */
function logout() {
    session_unset();
    session_destroy();
    return true;
}

/**
 * Obtener perfil de usuario completo
 */
function getUserProfile($userId) {
    $db = getDB();
    
    $user = $db->selectOne(
        "SELECT u.*, r.nombre as rol_nombre 
         FROM usuarios u 
         JOIN roles r ON u.rol_id = r.id 
         WHERE u.id = ?",
        [$userId]
    );
    
    // Si es médico, obtener datos adicionales
    if ($user && $user['rol_id'] == ROLE_MEDICO) {
        $medicoData = $db->selectOne(
            "SELECT m.*, e.nombre as especialidad_nombre 
             FROM medicos m 
             LEFT JOIN especialidades e ON m.especialidad_id = e.id 
             WHERE m.usuario_id = ?",
            [$userId]
        );
        
        if ($medicoData) {
            $user['medico'] = $medicoData;
        }
    }
    
    return $user;
}

/**
 * FUNCIONES DE MÉDICOS
 */

/**
 * Crear perfil de médico
 */
function createMedicoProfile($usuarioId, $data) {
    $db = getDB();
    
    $medicoId = $db->execute(
        "INSERT INTO medicos (usuario_id, cedula_profesional, especialidad_id, universidad, 
         anos_experiencia, biografia, direccion, ciudad, estado, codigo_postal, 
         costo_consulta, duracion_consulta) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $usuarioId,
            $data['cedula_profesional'] ?? null,
            $data['especialidad_id'] ?? null,
            $data['universidad'] ?? null,
            $data['anos_experiencia'] ?? 0,
            $data['biografia'] ?? null,
            $data['direccion'] ?? null,
            $data['ciudad'] ?? null,
            $data['estado'] ?? null,
            $data['codigo_postal'] ?? null,
            $data['costo_consulta'] ?? null,
            $data['duracion_consulta'] ?? 30
        ]
    );
    
    return $medicoId ? ['success' => true, 'medico_id' => $medicoId] : 
                      ['success' => false, 'message' => 'Error al crear perfil médico'];
}

/**
 * Obtener médicos para carrusel de inicio
 */
function getMedicosParaInicio($limit = 24) {
    $db = getDB();
    
    $medicos = $db->select(
        "SELECT mp.*, m.id as medico_id, m.usuario_id,
                u.nombre, u.apellido, u.email,
                e.nombre as especialidad_nombre,
                e.prefijo as especialidad_prefijo,  /* ← AGREGAR ESTA LÍNEA */
                e.logo as especialidad_logo
         FROM medicos_perfiles mp
         JOIN medicos m ON mp.medico_id = m.id
         JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN especialidades e ON mp.especialidad_id = e.id
         WHERE mp.mostrar_en_inicio = 1 
         AND mp.verificado = 1 
         AND u.activo = 1
         ORDER BY RAND()
         LIMIT ?",
        [$limit]
    );
    
    return $medicos ?: [];
}

/**
 * Obtener todos los médicos verificados
 */
function getMedicosVerificados($page = 1, $perPage = 12, $especialidadId = null, $ciudad = null) {
    $db = getDB();
    $offset = ($page - 1) * $perPage;
    
    $whereConditions = ["u.activo = 1", "m.verificado = 1"];
    $params = [];
    
    if ($especialidadId) {
        $whereConditions[] = "m.especialidad_id = ?";
        $params[] = $especialidadId;
    }
    
    if ($ciudad) {
        $whereConditions[] = "m.ciudad LIKE ?";
        $params[] = "%$ciudad%";
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    $params[] = $perPage;
    $params[] = $offset;
    
    return $db->select(
        "SELECT u.nombre, u.apellido, u.foto_perfil, 
                m.*, e.nombre as especialidad 
         FROM usuarios u 
         JOIN medicos m ON u.id = m.usuario_id 
         LEFT JOIN especialidades e ON m.especialidad_id = e.id 
         WHERE $whereClause 
         ORDER BY u.nombre ASC 
         LIMIT ? OFFSET ?",
        $params
    );
}

/**
 * Obtener instituciones para carrusel de inicio
 */
function getInstitucionesParaInicio($limit = 6) {
    $db = getDB();
    
    try {
        return $db->select(
            "SELECT * FROM instituciones 
             WHERE activo = 1 
             AND mostrar_en_inicio = 1
             ORDER BY orden_carrusel ASC, nombre ASC
             LIMIT ?",
            [$limit]
        );
    } catch (Exception $e) {
        error_log("Error obteniendo instituciones para inicio: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener médicos y veterinarios asociados a una institución
 */
function getProfesionalesPorInstitucion($institucionId, $limit = 20) {
    $db = getDB();

    try {
        // Incluir slug de medicos_perfiles para los enlaces
        $profesionales = $db->select(
            "SELECT m.id as medico_id, m.usuario_id,
                    u.nombre, u.apellido, u.email, u.rol_id, u.foto_perfil,
                    e.nombre as especialidad_nombre,
                    e.prefijo as especialidad_prefijo,
                    e.logo as especialidad_logo,
                    mp.slug,
                    mi.profesional_principal,
                    COALESCE(mp.verificado, 1) as verificado,
                    COALESCE(mp.perfil_activo, 1) as perfil_activo,
                    CASE
                        WHEN u.rol_id = 4 THEN 'Veterinario'
                        ELSE 'Médico'
                    END as tipo_profesional
             FROM medicos_instituciones mi
             JOIN medicos m ON mi.medico_id = m.id
             JOIN usuarios u ON m.usuario_id = u.id
             LEFT JOIN especialidades e ON m.especialidad_id = e.id
             LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
             WHERE mi.institucion_id = ?
             AND u.activo = 1
             ORDER BY mi.profesional_principal DESC, u.nombre ASC
             LIMIT ?",
            [$institucionId, $limit]
        );

        return $profesionales ?: [];
    } catch (Exception $e) {
        error_log("Error obteniendo profesionales por institución: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener TODOS los usuarios vinculados a una institución (incluyendo no-médicos)
 * Combina datos de medicos_instituciones y usuarios_instituciones
 */
function getTodosUsuariosVinculados($institucionId, $limit = 100) {
    $db = getDB();
    try {
        // Obtener usuarios vinculados desde usuarios_instituciones
        $usuariosVinculados = $db->select(
            "SELECT u.id as usuario_id, u.nombre, u.apellido, u.email, u.rol_id, u.foto_perfil,
                    r.nombre as rol_nombre,
                    ui.profesional_principal,
                    NULL as medico_id,
                    NULL as especialidad_nombre,
                    NULL as especialidad_prefijo,
                    NULL as especialidad_logo,
                    NULL as verificado,
                    'Usuario' as tipo_profesional
             FROM usuarios_instituciones ui
             JOIN usuarios u ON ui.usuario_id = u.id
             JOIN roles r ON u.rol_id = r.id
             WHERE ui.institucion_id = ?
             AND u.activo = 1
             AND u.rol_id NOT IN (2, 4)
             ORDER BY ui.profesional_principal DESC, u.nombre ASC
             LIMIT ?",
            [$institucionId, $limit]
        );

        // Obtener médicos/veterinarios desde medicos_instituciones (función existente)
        $profesionales = getProfesionalesPorInstitucion($institucionId, $limit);

        // Combinar ambos arrays
        $todosVinculados = array_merge($profesionales, $usuariosVinculados);

        // Ordenar por profesional_principal y luego por nombre
        usort($todosVinculados, function($a, $b) {
            if ($a['profesional_principal'] != $b['profesional_principal']) {
                return $b['profesional_principal'] - $a['profesional_principal'];
            }
            return strcmp($a['nombre'], $b['nombre']);
        });

        return $todosVinculados;

    } catch (Exception $e) {
        error_log("Error obteniendo usuarios vinculados: " . $e->getMessage());
        return [];
    }
}

/**
 * Crear nueva institución
 */
function createInstitucion($data) {
    $db = getDB();

    $institucionId = $db->execute(
        "INSERT INTO instituciones (nombre, tipo, descripcion, direccion, ciudad, estado,
         telefono, email, sitio_web, logo, horarios, whatsapp, facebook, instagram, twitter,
         rango_precios, video_youtube, video_reel, foto_principal, fondo_personalizado,
         banner_personalizado, galeria_fotos)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $data['nombre'],
            $data['tipo'],
            $data['descripcion'] ?? null,
            $data['direccion'] ?? null,
            $data['ciudad'] ?? null,
            $data['estado'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['sitio_web'] ?? null,
            $data['logo'] ?? null,
            $data['horarios'] ?? null,
            $data['whatsapp'] ?? null,
            $data['facebook'] ?? null,
            $data['instagram'] ?? null,
            $data['twitter'] ?? null,
            $data['rango_precios'] ?? null,
            $data['video_youtube'] ?? null,
            $data['video_reel'] ?? null,
            $data['foto_principal'] ?? null,
            $data['fondo_personalizado'] ?? null,
            $data['banner_personalizado'] ?? null,
            $data['galeria_fotos'] ?? null
        ]
    );

    return $institucionId ? ['success' => true, 'institucion_id' => $institucionId] :
                           ['success' => false, 'message' => 'Error al crear institución'];
}

/**
 * FUNCIONES DE NOTICIAS
 */

/**
 * Obtener noticias para la página de inicio
 */
function getNoticiasInicio($limit = 6) {
    $db = getDB();
    
    try {
        return $db->select(
            "SELECT n.*, u.nombre as autor_nombre, u.apellido as autor_apellido,
                    c.nombre as categoria, c.color as categoria_color
             FROM noticias n
             JOIN usuarios u ON n.autor_id = u.id
             LEFT JOIN categorias_noticias c ON n.categoria_id = c.id
             WHERE n.estado = 'publicado'
             AND n.fecha_publicacion <= NOW()
             ORDER BY n.destacado DESC, n.fecha_publicacion DESC
             LIMIT ?",
            [$limit]
        );
    } catch (Exception $e) {
        error_log("Error obteniendo noticias para inicio: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener noticia por slug
 */
function getNoticiaBySlug($slug) {
    $db = getDB();
    
    $noticia = $db->selectOne(
        "SELECT n.*, c.nombre as categoria, c.color as categoria_color,
                u.nombre as autor_nombre, u.apellido as autor_apellido 
         FROM noticias n 
         LEFT JOIN categorias_noticias c ON n.categoria_id = c.id 
         LEFT JOIN usuarios u ON n.autor_id = u.id 
         WHERE n.slug = ? AND n.estado = 'publicado'",
        [$slug]
    );
    
    // Incrementar visitas
    if ($noticia) {
        $db->execute("UPDATE noticias SET visitas = visitas + 1 WHERE id = ?", [$noticia['id']]);
    }
    
    return $noticia;
}

/**
 * Crear nueva noticia
 */
function createNoticia($data, $autorId) {
    $db = getDB();
    
    // Generar slug único
    $baseSlug = createSlug($data['titulo']);
    $slug = $baseSlug;
    $counter = 1;
    
    while ($db->selectOne("SELECT id FROM noticias WHERE slug = ?", [$slug])) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
    
    $noticiaId = $db->execute(
        "INSERT INTO noticias (titulo, subtitulo, contenido, resumen, imagen_destacada, 
         categoria_id, autor_id, slug, estado, destacado, meta_title, meta_description, 
         fecha_publicacion) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $data['titulo'],
            $data['subtitulo'] ?? null,
            $data['contenido'],
            $data['resumen'] ?? null,
            $data['imagen_destacada'] ?? null,
            $data['categoria_id'] ?? null,
            $autorId,
            $slug,
            $data['estado'] ?? 'borrador',
            isset($data['destacado']) ? 1 : 0,
            $data['meta_title'] ?? $data['titulo'],
            $data['meta_description'] ?? $data['resumen'],
            $data['fecha_publicacion'] ?? date('Y-m-d H:i:s')
        ]
    );
    
    return $noticiaId ? ['success' => true, 'noticia_id' => $noticiaId, 'slug' => $slug] : 
                       ['success' => false, 'message' => 'Error al crear noticia'];
}

/**
 * FUNCIONES DE CONFIGURACIÓN DEL SITIO
 */

/**
 * Obtener valor de configuración
 */
function getConfigValue($key, $default = null) {
    $db = getDB();
    
    $config = $db->selectOne("SELECT valor, tipo FROM configuracion WHERE clave = ?", [$key]);
    
    if ($config) {
        switch ($config['tipo']) {
            case 'boolean':
                return (bool)$config['valor'];
            case 'json':
                return json_decode($config['valor'], true);
            default:
                return $config['valor'];
        }
    }
    
    return $default;
}

/**
 * Actualizar valor de configuración
 */
function updateConfigValue($key, $value, $tipo = 'texto') {
    $db = getDB();
    
    if ($tipo === 'boolean') {
        $value = $value ? '1' : '0';
    } elseif ($tipo === 'json') {
        $value = json_encode($value);
    }
    
    $result = $db->execute(
        "UPDATE configuracion_sitio SET valor = ?, tipo = ? WHERE clave = ?",
        [$value, $tipo, $key]
    );
    
    // Si no existe, crearlo
    if (!$result) {
        $result = $db->execute(
            "INSERT INTO configuracion_sitio (clave, valor, tipo) VALUES (?, ?, ?)",
            [$key, $value, $tipo]
        );
    }
    
    return $result;
}

/**
 * FUNCIONES DE POSTS (RED SOCIAL)
 */

/**
 * Crear nuevo post
 */
function createPost($medicoId, $contenido, $imagen = null, $tipo = 'texto') {
    $db = getDB();
    
    $postId = $db->execute(
        "INSERT INTO posts (medico_id, contenido, imagen, tipo) VALUES (?, ?, ?, ?)",
        [$medicoId, $contenido, $imagen, $tipo]
    );
    
    return $postId ? ['success' => true, 'post_id' => $postId] : 
                    ['success' => false, 'message' => 'Error al crear post'];
}

/**
 * Obtener posts del timeline
 */
function getTimelinePosts($page = 1, $perPage = 10, $medicoId = null) {
    $db = getDB();
    $offset = ($page - 1) * $perPage;
    
    $whereClause = "p.activo = 1";
    $params = [];
    
    if ($medicoId) {
        $whereClause .= " AND p.medico_id = ?";
        $params[] = $medicoId;
    }
    
    $params[] = $perPage;
    $params[] = $offset;
    
    return $db->select(
        "SELECT p.*, u.nombre, u.apellido, u.foto_perfil,
                e.nombre as especialidad,
                (SELECT COUNT(*) FROM likes_posts WHERE post_id = p.id) as likes_count,
                (SELECT COUNT(*) FROM comentarios_posts WHERE post_id = p.id AND activo = 1) as comentarios_count 
         FROM posts p 
         JOIN medicos m ON p.medico_id = m.id 
         JOIN usuarios u ON m.usuario_id = u.id 
         LEFT JOIN especialidades e ON m.especialidad_id = e.id 
         WHERE $whereClause 
         ORDER BY p.created_at DESC 
         LIMIT ? OFFSET ?",
        $params
    );
}

/**
 * FUNCIONES DE ESPECIALIDADES
 */

/**
 * Obtener todas las especialidades activas
 */
function getEspecialidades() {
    $db = getDB();
    
    try {
        return $db->select(
            "SELECT * FROM especialidades 
             WHERE activo = 1 
             ORDER BY nombre ASC"
        );
    } catch (Exception $e) {
        error_log("Error obteniendo especialidades: " . $e->getMessage());
        return [];
    }
}

/**
 * FUNCIONES DE CITAS
 */


/**
 * Crear solicitud de cita
 */
function createCitaSolicitud($medicoId, $pacienteId, $fechaHora, $motivo) {
    $db = getDB();
    
    // Verificar disponibilidad
    $conflicto = $db->selectOne(
        "SELECT id FROM citas 
         WHERE medico_id = ? AND fecha_hora = ? AND estado != 'cancelada'",
        [$medicoId, $fechaHora]
    );
    
    if ($conflicto) {
        return ['success' => false, 'message' => 'El horario no está disponible'];
    }
    
    $citaId = $db->execute(
        "INSERT INTO citas (medico_id, paciente_id, fecha_hora, motivo, estado) 
         VALUES (?, ?, ?, ?, 'pendiente')",
        [$medicoId, $pacienteId, $fechaHora, $motivo]
    );
    
    return $citaId ? ['success' => true, 'cita_id' => $citaId] : 
                    ['success' => false, 'message' => 'Error al crear cita'];
}

/**
 * Enviar email (función básica)
 */
function sendEmail($to, $subject, $message, $from = null) {
    $from = $from ?: SITE_EMAIL;
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . SITE_NAME . ' <' . $from . '>',
        'Reply-To: ' . $from,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // En producción, usar PHPMailer o similar
    // Por ahora, usar mail() básico
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

function checkAdminAuth() {
    session_start();
    
    // Verificar si el usuario está logueado
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
    
    // Verificar si el usuario es administrador (rol_id = 1)
    if ($_SESSION['rol_id'] != 1) {
        header('Location: ../index.php?error=Acceso no autorizado');
        exit;
    }
}

// Otras funciones auxiliares que necesitemos
function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

function truncateText($text, $length) {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}

function getStatusBadge($status) {
    switch ($status) {
        case 'confirmada': return 'success';
        case 'cancelada': return 'danger';
        case 'completada': return 'info';
        default: return 'warning';
    }
}




?>