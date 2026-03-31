<?php
/**
 * Perfil Médico - Diseño Premium 2024
 * Edición completa del perfil profesional del médico
 */

// Verificar que sea médico
// Verificar que sea profesional de salud
if (!in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-2"></i>
        Esta sección solo está disponible para usuarios con perfil profesional de salud.
    </div>
    <?php
    return;
}

// Obtener datos del médico
$medico = $db->selectOne(
    "SELECT m.*, mp.*
     FROM medicos m
     LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
     WHERE m.usuario_id = ?",
    [$currentUser['id']]
);

if (!$medico) {
    ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i>
        <strong>No tienes un perfil médico creado aún.</strong><br>
        Por favor contacta al administrador para que cree tu perfil profesional.
    </div>
    <?php
    return;
}

$medicoId = $medico['medico_id'] ?? $medico['id'];

$mensaje = '';
$tipoMensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_medico') {

    error_log("=== INICIO ACTUALIZACIÓN PERFIL MÉDICO ===");
    error_log("POST recibido: " . print_r($_POST, true));

    try {
        // Datos básicos
        $especialidad_id = (int)$_POST['especialidad_id'];
        $ciudad = sanitize($_POST['ciudad']);
        $ciudad = ($ciudad === '') ? null : $ciudad;
        $estado = sanitize($_POST['estado']);
        $estado = ($estado === '') ? null : $estado;
        $celular_publico = sanitize($_POST['celular_publico']);
        $celular_privado = sanitize($_POST['celular_privado'] ?? '');
        $email_publico = sanitize($_POST['email_publico'] ?? '');
        $biografia = sanitize($_POST['biografia'] ?? '');

        // Redes sociales
        $facebook = sanitize($_POST['facebook'] ?? '');
        $instagram = sanitize($_POST['instagram'] ?? '');
        $tiktok = sanitize($_POST['tiktok'] ?? '');
        $linkedin = sanitize($_POST['linkedin'] ?? '');
        $sitio_web = sanitize($_POST['sitio_web'] ?? '');

        // Educación
        $universidad = sanitize($_POST['universidad']);
        $ano_inicio_universidad = (int)($_POST['ano_inicio_universidad'] ?? 0);
        $ano_fin_universidad = (int)($_POST['ano_fin_universidad'] ?? 0);
        $cedula_general = sanitize($_POST['cedula_general']);
        $universidad_especialidad = sanitize($_POST['universidad_especialidad'] ?? '');
        $ano_inicio_especialidad = (int)($_POST['ano_inicio_especialidad'] ?? 0);
        $ano_fin_especialidad = (int)($_POST['ano_fin_especialidad'] ?? 0);
        $cedula_especialidad = sanitize($_POST['cedula_especialidad'] ?? '');
        $ano_cofepris = (int)($_POST['ano_cofepris'] ?? 0);
        $permiso_cofepris = sanitize($_POST['permiso_cofepris'] ?? '');
        $permiso_publicitario_cofepris = sanitize($_POST['permiso_publicitario_cofepris'] ?? '');
        $ano_permiso_publicitario = (int)($_POST['ano_permiso_publicitario'] ?? 0);
        $anos_experiencia = (int)($_POST['anos_experiencia'] ?? 0);

        // Tipos de consulta
        $consulta_online = isset($_POST['consulta_online']) ? 1 : 0;
        $consulta_presencial = isset($_POST['consulta_presencial']) ? 1 : 0;

        // Procesar especialidades múltiples
        $especialidades_data = [];
        if (isset($_POST['especialidades']) && is_array($_POST['especialidades'])) {
            foreach ($_POST['especialidades'] as $index => $esp_data) {
                $esp_id = (int)($esp_data['id'] ?? 0);
                if ($esp_id > 0) {
                    $especialidades_data[] = [
                        'especialidad_id' => $esp_id,
                        'universidad' => sanitize($esp_data['universidad'] ?? ''),
                        'ano_inicio' => (int)($esp_data['ano_inicio'] ?? 0),
                        'ano_fin' => (int)($esp_data['ano_fin'] ?? 0),
                        'cedula' => sanitize($esp_data['cedula'] ?? ''),
                        'es_principal' => (int)($esp_data['es_principal'] ?? 0)
                    ];
                }
            }
        }

        if (empty($especialidades_data)) {
            $especialidades_data[] = [
                'especialidad_id' => $especialidad_id,
                'universidad' => '',
                'ano_inicio' => 0,
                'ano_fin' => 0,
                'cedula' => '',
                'es_principal' => 1
            ];
        }

        // Procesar certificaciones
        $certificaciones_data = [];
        if (isset($_POST['cert_nombres']) && is_array($_POST['cert_nombres'])) {
            foreach ($_POST['cert_nombres'] as $index => $nombre) {
                $nombre = trim($nombre);
                $institucion = isset($_POST['cert_instituciones'][$index]) ? trim($_POST['cert_instituciones'][$index]) : '';
                $ano = isset($_POST['cert_anos'][$index]) ? (int)$_POST['cert_anos'][$index] : 0;

                if (!empty($nombre) && !empty($institucion) && $ano > 0) {
                    $certificaciones_data[] = [
                        'institucion' => sanitize($institucion),
                        'nombre' => sanitize($nombre),
                        'ano' => $ano
                    ];
                }
            }
        }

        error_log("Certificaciones a guardar: " . print_r($certificaciones_data, true));

        // Idiomas
        $idiomas = $_POST['idiomas'] ?? ['Español'];
        $idiomas = array_filter($idiomas, 'strlen');
        $idiomas_json = json_encode($idiomas);

        // Servicios
        $servicios_data = [];
        if (isset($_POST['servicios'])) {
            foreach ($_POST['servicios'] as $index => $servicio) {
                if (!empty(trim($servicio))) {
                    $servicios_data[] = [
                        'nombre' => sanitize($servicio),
                        'precio' => (float)($_POST['servicios_precios'][$index] ?? 0),
                        'descripcion' => sanitize($_POST['servicios_descripciones'][$index] ?? '')
                    ];
                }
            }
        }
        $servicios_json = json_encode($servicios_data);

        // Procesar consultorios
        $consultorios_data = [];
        if (isset($_POST['consultorios']) && is_array($_POST['consultorios'])) {
            foreach ($_POST['consultorios'] as $index => $consultorio_nombre) {
                $consultorio_nombre = trim($consultorio_nombre);
                if (!empty($consultorio_nombre)) {
                    $consultorios_data[] = [
                        'nombre' => $consultorio_nombre,
                        'tipo' => sanitize($_POST['consultorios_tipos'][$index] ?? 'manual'),
                        'institucion_id' => (int)($_POST['consultorios_instituciones'][$index] ?? 0),
                        'direccion' => sanitize($_POST['consultorios_direcciones'][$index] ?? ''),
                        'telefono' => sanitize($_POST['consultorios_telefonos'][$index] ?? ''),
                        'horario' => sanitize($_POST['consultorios_horarios'][$index] ?? ''),
                        'es_principal' => ($index == 0) ? 1 : 0
                    ];
                }
            }
        }

        // Procesar foto de perfil
        $fotoActual = $medico['foto_perfil'];
        $fotoNueva = $fotoActual;
        $actualizar_foto = false;

        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['foto_perfil'], 'perfiles', ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                $fotoNueva = $upload['path'];
                $actualizar_foto = true;

                if ($fotoActual && file_exists(UPLOAD_PATH . $fotoActual)) {
                    @unlink(UPLOAD_PATH . $fotoActual);
                }
            } else {
                throw new Exception($upload['message']);
            }
        }

        // Procesar galería de imágenes
        $galeria_imagenes = [];

        if (isset($_POST['galeria_existentes']) && is_array($_POST['galeria_existentes'])) {
            $galeria_imagenes = array_filter($_POST['galeria_existentes'], function($img) {
                return !empty(trim($img));
            });
        }

        if (isset($_FILES['galeria_imagenes']) && is_array($_FILES['galeria_imagenes']['tmp_name'])) {
            $uploaded_count = count($galeria_imagenes);
            $file_count = count($_FILES['galeria_imagenes']['tmp_name']);

            for ($i = 0; $i < $file_count && $uploaded_count < 4; $i++) {
                if ($_FILES['galeria_imagenes']['error'][$i] === UPLOAD_ERR_OK &&
                    !empty($_FILES['galeria_imagenes']['tmp_name'][$i])) {

                    $file_info = [
                        'name' => $_FILES['galeria_imagenes']['name'][$i],
                        'type' => $_FILES['galeria_imagenes']['type'][$i],
                        'tmp_name' => $_FILES['galeria_imagenes']['tmp_name'][$i],
                        'error' => $_FILES['galeria_imagenes']['error'][$i],
                        'size' => $_FILES['galeria_imagenes']['size'][$i]
                    ];

                    $upload = uploadFile($file_info, 'galeria', ALLOWED_IMAGE_TYPES);
                    if ($upload['success']) {
                        $galeria_imagenes[] = $upload['path'];
                        $uploaded_count++;
                    }
                }
            }
        }

        $galeria_json = json_encode($galeria_imagenes);

        // Procesar video YouTube
        $video_youtube = sanitize($_POST['video_youtube'] ?? '');

        // Procesar video reel
        $video_reel_nuevo = $medico['video_reel'] ?? null;

        if (isset($_POST['eliminar_video_reel']) && $_POST['eliminar_video_reel']) {
            if ($video_reel_nuevo && file_exists(UPLOAD_PATH . $video_reel_nuevo)) {
                @unlink(UPLOAD_PATH . $video_reel_nuevo);
            }
            $video_reel_nuevo = null;
        } elseif (isset($_FILES['video_reel_file']) && $_FILES['video_reel_file']['error'] === UPLOAD_ERR_OK) {
            $allowed_video_types = ['mp4', 'mov', 'webm'];
            $upload = uploadFile($_FILES['video_reel_file'], 'videos', $allowed_video_types, 50);

            if ($upload['success']) {
                if ($video_reel_nuevo && file_exists(UPLOAD_PATH . $video_reel_nuevo)) {
                    @unlink(UPLOAD_PATH . $video_reel_nuevo);
                }
                $video_reel_nuevo = $upload['path'];
            }
        }

        // Actualizar medicos_perfiles
        $updateQuery = "UPDATE medicos_perfiles SET
            especialidad_id = ?, ciudad = ?, estado = ?, celular_publico = ?,
            celular_privado = ?, email_publico = ?, sitio_web = ?, linkedin = ?,
            facebook = ?, instagram = ?, tiktok = ?,
            biografia = ?, consulta_online = ?, consulta_presencial = ?,
            universidad = ?, ano_inicio_universidad = ?, ano_fin_universidad = ?,
            ano_graduacion = ?, cedula_profesional = ?,
            universidad_especialidad = ?, ano_inicio_especialidad = ?,
            ano_fin_especialidad = ?, cedula_especialidad = ?, ano_cofepris = ?,
            permiso_cofepris = ?, permiso_publicitario_cofepris = ?,
            ano_permiso_publicitario = ?, experiencia_anos = ?,
            idiomas_hablados = ?, servicios_ofrecidos = ?, foto_perfil = ?,
            galeria_imagenes = ?, video_youtube = ?, video_reel = ?,
            fecha_actualizacion = NOW()
            WHERE medico_id = ?";

        $params = [
            $especialidad_id, $ciudad, $estado, $celular_publico, $celular_privado,
            $email_publico, $sitio_web, $linkedin,
            $facebook, $instagram, $tiktok,
            $biografia, $consulta_online, $consulta_presencial,
            $universidad, $ano_inicio_universidad, $ano_fin_universidad,
            $ano_fin_universidad, $cedula_general,
            $universidad_especialidad, $ano_inicio_especialidad,
            $ano_fin_especialidad, $cedula_especialidad, $ano_cofepris,
            $permiso_cofepris, $permiso_publicitario_cofepris,
            $ano_permiso_publicitario, $anos_experiencia,
            $idiomas_json, $servicios_json, $fotoNueva,
            $galeria_json, $video_youtube, $video_reel_nuevo,
            $medicoId
        ];

        if ($db->execute($updateQuery, $params)) {
            $precio_consulta = !empty($servicios_data) ? $servicios_data[0]['precio'] : 0;
            $primer_consultorio_nombre = !empty($consultorios_data) ? $consultorios_data[0]['nombre'] : '';

            $db->execute(
                "UPDATE medicos SET especialidad_id = ?, cedula_profesional = ?,
                 universidad = ?, ano_graduacion = ?, biografia = ?,
                 anos_experiencia = ?, foto_perfil = ?, precio_consulta = ?,
                 consultorio = ?, updated_at = NOW()
                 WHERE id = ?",
                [$especialidad_id, $cedula_general, $universidad, $ano_fin_universidad,
                 $biografia, $anos_experiencia, $fotoNueva, $precio_consulta,
                 $primer_consultorio_nombre, $medicoId]
            );

            $db->execute(
                "UPDATE usuarios SET foto_perfil = ?, telefono = ?, updated_at = NOW() WHERE id = ?",
                [$fotoNueva, $celular_publico, $currentUser['id']]
            );

            // Actualizar especialidades
            $db->execute("DELETE FROM medicos_especialidades WHERE medico_id = ?", [$medicoId]);

            foreach ($especialidades_data as $esp) {
                $db->execute(
                    "INSERT INTO medicos_especialidades (medico_id, especialidad_id, universidad, ano_inicio, ano_fin, cedula, es_principal)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [
                        $medicoId,
                        $esp['especialidad_id'],
                        !empty($esp['universidad']) ? $esp['universidad'] : null,
                        $esp['ano_inicio'] > 0 ? $esp['ano_inicio'] : null,
                        $esp['ano_fin'] > 0 ? $esp['ano_fin'] : null,
                        !empty($esp['cedula']) ? $esp['cedula'] : null,
                        $esp['es_principal']
                    ]
                );
            }

            // Actualizar certificaciones
            $db->execute("DELETE FROM medicos_certificaciones WHERE medico_id = ?", [$medicoId]);

            foreach ($certificaciones_data as $cert) {
                $db->execute(
                    "INSERT INTO medicos_certificaciones (medico_id, institucion, nombre_certificacion, ano_obtencion) VALUES (?, ?, ?, ?)",
                    [$medicoId, $cert['institucion'], $cert['nombre'], $cert['ano']]
                );
            }

            // Actualizar consultorios
            if (!empty($consultorios_data)) {
                $db->execute("DELETE FROM medicos_consultorios WHERE medico_id = ?", [$medicoId]);

                foreach ($consultorios_data as $consultorio) {
                    $db->execute(
                        "INSERT INTO medicos_consultorios (
                            medico_id, nombre_consultorio, institucion_id,
                            direccion, telefono, es_principal, activo
                        ) VALUES (?, ?, ?, ?, ?, ?, 1)",
                        [
                            $medicoId,
                            $consultorio['nombre'],
                            $consultorio['institucion_id'] > 0 ? $consultorio['institucion_id'] : null,
                            $consultorio['direccion'],
                            $consultorio['telefono'],
                            $consultorio['es_principal']
                        ]
                    );
                }
            }

            // Actualizar horarios
            if (isset($_POST['horarios_submitted'])) {
                error_log("=== ACTUALIZANDO HORARIOS ===");

                $db->execute("DELETE FROM medicos_horarios WHERE medico_id = ?", [$medicoId]);

                if (isset($_POST['horarios']) && is_array($_POST['horarios'])) {
                    foreach ($_POST['horarios'] as $dia_semana => $franjas) {
                        if (!is_array($franjas)) continue;

                        foreach ($franjas as $franja) {
                            if (empty($franja['hora_inicio']) || empty($franja['hora_fin'])) continue;

                            $ubicacion_id = !empty($franja['ubicacion_id']) ? (int)$franja['ubicacion_id'] : null;
                            $duracion_cita = isset($franja['duracion_cita']) ? (int)$franja['duracion_cita'] : 30;

                            error_log("Guardando horario: Dia=$dia_semana, Inicio={$franja['hora_inicio']}, Fin={$franja['hora_fin']}, Duracion=$duracion_cita");

                            $db->execute(
                                "INSERT INTO medicos_horarios (medico_id, ubicacion_id, dia_semana, hora_inicio, hora_fin, duracion_cita, activo)
                                 VALUES (?, ?, ?, ?, ?, ?, 1)",
                                [
                                    $medicoId,
                                    $ubicacion_id,
                                    (int)$dia_semana,
                                    $franja['hora_inicio'] . ':00',
                                    $franja['hora_fin'] . ':00',
                                    $duracion_cita
                                ]
                            );
                        }
                    }
                    error_log("Horarios actualizados exitosamente");
                }
            }

            $_SESSION['user_foto'] = $fotoNueva;
            $_SESSION['user']['foto_perfil'] = $fotoNueva;

            $mensaje = 'Perfil médico actualizado correctamente';
            $tipoMensaje = 'success';

            $medico = $db->selectOne(
                "SELECT m.*, mp.*
                 FROM medicos m
                 LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
                 WHERE m.usuario_id = ?",
                [$currentUser['id']]
            );

            header("Location: mi-perfil.php?section=perfil-medico&success=1");
            exit;
        } else {
            throw new Exception('Error al actualizar el perfil médico');
        }

    } catch (Exception $e) {
        error_log("ERROR en actualización: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $mensaje = $e->getMessage();
        $tipoMensaje = 'danger';
    }
}

// Mostrar mensaje de éxito
if (isset($_GET['success'])) {
    $mensaje = 'Perfil médico actualizado correctamente';
    $tipoMensaje = 'success';
}

// Obtener datos complementarios
$especialidades = $db->select("SELECT id, nombre FROM especialidades WHERE activo = 1 ORDER BY nombre");
$instituciones = $db->select("SELECT id, nombre FROM instituciones WHERE activo = 1 ORDER BY nombre");

// Obtener especialidades del médico
$especialidades_medico = $db->select(
    "SELECT me.especialidad_id, me.universidad, me.ano_inicio, me.ano_fin, me.cedula, me.es_principal,
            e.nombre as especialidad_nombre
     FROM medicos_especialidades me
     LEFT JOIN especialidades e ON me.especialidad_id = e.id
     WHERE me.medico_id = ?
     ORDER BY me.es_principal DESC",
    [$medicoId]
);

if (empty($especialidades_medico)) {
    $especialidades_medico = [[
        'especialidad_id' => $medico['especialidad_id'],
        'especialidad_nombre' => '',
        'universidad' => '',
        'ano_inicio' => '',
        'ano_fin' => '',
        'cedula' => '',
        'es_principal' => 1
    ]];
}

// Obtener certificaciones
$certificaciones = $db->select(
    "SELECT * FROM medicos_certificaciones WHERE medico_id = ? ORDER BY ano_obtencion DESC",
    [$medicoId]
);

if (empty($certificaciones)) {
    $certificaciones = [['institucion' => '', 'nombre_certificacion' => '', 'ano_obtencion' => '']];
}

// Obtener consultorios
$consultorios = $db->select(
    "SELECT mu.*, i.nombre as institucion_nombre
     FROM medicos_consultorios mu
     LEFT JOIN instituciones i ON mu.institucion_id = i.id
     WHERE mu.medico_id = ? AND mu.activo = 1
     ORDER BY mu.es_principal DESC, mu.created_at ASC",
    [$medicoId]
);

if (empty($consultorios)) {
    $consultorios = [['nombre_consultorio' => '', 'institucion_id' => 0, 'direccion' => '', 'telefono' => '', 'es_principal' => 1]];
}

// Obtener ubicaciones para horarios
$ubicaciones = $db->select(
    "SELECT id, nombre_consultorio FROM medicos_consultorios WHERE medico_id = ? AND activo = 1",
    [$medicoId]
);

// Obtener horarios existentes
$horarios_existentes = [];
$horarios_db = $db->select(
    "SELECT mh.*, mu.nombre_consultorio
     FROM medicos_horarios mh
     LEFT JOIN medicos_consultorios mu ON mh.ubicacion_id = mu.id
     WHERE mh.medico_id = ?
     ORDER BY mh.dia_semana, mh.hora_inicio",
    [$medicoId]
);

foreach ($horarios_db as $horario) {
    $dia = $horario['dia_semana'];
    if (!isset($horarios_existentes[$dia])) {
        $horarios_existentes[$dia] = [];
    }
    $horarios_existentes[$dia][] = $horario;
}

// Procesar JSON
$idiomas = [];
$servicios = [];
$galeria = [];

if (!empty($medico['idiomas_hablados'])) {
    $idiomas = json_decode($medico['idiomas_hablados'], true) ?: [];
}
if (empty($idiomas)) {
    $idiomas = ['Español'];
}

if (!empty($medico['servicios_ofrecidos'])) {
    $servicios = json_decode($medico['servicios_ofrecidos'], true) ?: [];
}

if (empty($servicios)) {
    $servicios = [['nombre' => '', 'precio' => 0, 'descripcion' => '']];
}

if (!empty($medico['galeria_imagenes'])) {
    $galeria = json_decode($medico['galeria_imagenes'], true) ?: [];
}

$dias_semana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
?>

<style>
/* ========== PREMIUM MEDICAL PROFILE STYLES ========== */

/* Variables */
:root {
    --pm-primary: #0EA5E9;
    --pm-primary-dark: #0284C7;
    --pm-accent: #8B5CF6;
    --pm-accent-dark: #7C3AED;
    --pm-success: #10B981;
    --pm-error: #EF4444;
    --pm-warning: #F59E0B;
    --pm-dark: #0F172A;
    --pm-gray: #64748B;
    --pm-light: #F1F5F9;
    --pm-glass: rgba(255, 255, 255, 0.08);
    --pm-glass-border: rgba(255, 255, 255, 0.12);
    --pm-gradient-1: linear-gradient(135deg, #0EA5E9 0%, #8B5CF6 100%);
    --pm-gradient-2: linear-gradient(135deg, #10B981 0%, #0EA5E9 100%);
    --pm-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

/* Layout */
.medical-profile-layout {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 30px;
    animation: fadeInUp 0.6s ease-out;
}

/* Sidebar al lado derecho, contenido principal al izquierdo */
.medical-profile-layout .profile-sidebar-card {
    order: 2;
}

.medical-profile-layout .profile-main-content {
    order: 1;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 1200px) {
    .medical-profile-layout {
        grid-template-columns: 1fr;
    }

    /* En móvil, el sidebar va primero */
    .medical-profile-layout .profile-sidebar-card {
        order: 1;
    }

    .medical-profile-layout .profile-main-content {
        order: 2;
    }
}

/* Sidebar Profile Card */
.profile-sidebar-card {
    background: var(--pm-glass);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--pm-glass-border);
    border-radius: 24px;
    padding: 30px;
    position: sticky;
    top: 20px;
    height: fit-content;
}

.profile-photo-container {
    position: relative;
    width: 180px;
    height: 180px;
    margin: 0 auto 25px;
}

.profile-photo-wrapper {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: var(--pm-gradient-1);
    padding: 4px;
    position: relative;
    overflow: hidden;
}

.profile-photo-wrapper::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--pm-gradient-1);
    border-radius: 50%;
    animation: rotate 3s linear infinite;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.profile-photo-inner {
    position: relative;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    overflow: hidden;
    background: var(--pm-dark);
    z-index: 1;
}

.profile-photo-inner img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-photo-inner .photo-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #1E293B 0%, #0F172A 100%);
}

.profile-photo-inner .photo-placeholder i {
    font-size: 4rem;
    color: var(--pm-gray);
}

.photo-upload-btn {
    position: absolute;
    bottom: 10px;
    right: 10px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--pm-gradient-1);
    border: 3px solid var(--pm-dark);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(14, 165, 233, 0.4);
}

.photo-upload-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(14, 165, 233, 0.6);
}

.photo-upload-btn i {
    color: white;
    font-size: 1rem;
}

.photo-upload-btn input {
    position: absolute;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.profile-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    text-align: center;
    margin-bottom: 8px;
}

.profile-specialty {
    font-size: 0.95rem;
    color: var(--pm-primary);
    text-align: center;
    margin-bottom: 20px;
    font-weight: 500;
}

.profile-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 25px;
}

.stat-box {
    background: rgba(14, 165, 233, 0.1);
    border: 1px solid rgba(14, 165, 233, 0.2);
    border-radius: 16px;
    padding: 15px;
    text-align: center;
    transition: all 0.3s ease;
}

.stat-box:hover {
    background: rgba(14, 165, 233, 0.15);
    transform: translateY(-3px);
}

.stat-box.accent {
    background: rgba(139, 92, 246, 0.1);
    border-color: rgba(139, 92, 246, 0.2);
}

.stat-box.accent:hover {
    background: rgba(139, 92, 246, 0.15);
}

.stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    background: var(--pm-gradient-1);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.stat-label {
    font-size: 0.75rem;
    color: var(--pm-gray);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 5px;
}

.profile-quick-links {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.quick-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: var(--pm-glass);
    border: 1px solid var(--pm-glass-border);
    border-radius: 12px;
    color: white;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.quick-link:hover {
    background: rgba(14, 165, 233, 0.15);
    border-color: var(--pm-primary);
    transform: translateX(5px);
    color: white;
}

.quick-link i {
    width: 20px;
    color: var(--pm-primary);
}

/* Main Content Area */
.profile-main-content {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

/* Section Cards */
.section-card {
    background: var(--pm-glass);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--pm-glass-border);
    border-radius: 24px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.section-card:hover {
    border-color: rgba(14, 165, 233, 0.3);
    box-shadow: 0 10px 40px rgba(14, 165, 233, 0.1);
}

.section-header {
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.15) 0%, rgba(139, 92, 246, 0.15) 100%);
    padding: 20px 25px;
    border-bottom: 1px solid var(--pm-glass-border);
    display: flex;
    align-items: center;
    gap: 15px;
}

.section-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: var(--pm-gradient-1);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3);
}

.section-icon i {
    font-size: 1.25rem;
    color: white;
}

.section-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: white;
    margin: 0;
}

.section-subtitle {
    font-size: 0.85rem;
    color: var(--pm-gray);
    margin: 0;
}

.section-body {
    padding: 25px;
}

/* Form Elements */
.form-group-premium {
    margin-bottom: 20px;
}

.form-label-premium {
    display: block;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--pm-gray);
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-label-premium .required {
    color: var(--pm-error);
}

.form-input-premium {
    width: 100%;
    padding: 14px 18px;
    background: rgba(15, 23, 42, 0.6);
    border: 2px solid var(--pm-glass-border);
    border-radius: 14px;
    color: white;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-input-premium:focus {
    outline: none;
    border-color: var(--pm-primary);
    background: rgba(15, 23, 42, 0.8);
    box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
}

.form-input-premium::placeholder {
    color: var(--pm-gray);
}

.form-input-premium.with-icon {
    padding-left: 50px;
}

.input-icon-wrapper {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--pm-primary);
    font-size: 1rem;
}

select.form-input-premium {
    cursor: pointer;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748B'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 16px center;
    background-size: 20px;
    padding-right: 50px;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
}

select.form-input-premium option {
    background: #1E293B;
    color: white;
}

textarea.form-input-premium {
    min-height: 120px;
    resize: vertical;
}

/* Grid Layouts */
.form-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.form-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

@media (max-width: 768px) {
    .form-grid-2, .form-grid-3, .form-grid-4 {
        grid-template-columns: 1fr;
    }
}

/* Dynamic Fields */
.dynamic-field-container {
    background: rgba(15, 23, 42, 0.4);
    border: 1px solid var(--pm-glass-border);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 15px;
    position: relative;
    transition: all 0.3s ease;
}

.dynamic-field-container:hover {
    border-color: rgba(14, 165, 233, 0.3);
}

.dynamic-field-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--pm-glass-border);
}

.dynamic-field-title {
    font-size: 1rem;
    font-weight: 600;
    color: white;
    display: flex;
    align-items: center;
    gap: 10px;
}

.dynamic-field-title i {
    color: var(--pm-primary);
}

.btn-remove-field {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: var(--pm-error);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-remove-field:hover {
    background: var(--pm-error);
    color: white;
    transform: scale(1.1);
}

.btn-add-field {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px 24px;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(14, 165, 233, 0.2) 100%);
    border: 2px dashed rgba(16, 185, 129, 0.4);
    border-radius: 14px;
    color: var(--pm-success);
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 15px;
}

.btn-add-field:hover {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.3) 0%, rgba(14, 165, 233, 0.3) 100%);
    border-color: var(--pm-success);
    transform: translateY(-2px);
}

/* Checkbox & Toggle */
.checkbox-premium {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    background: rgba(15, 23, 42, 0.4);
    border: 1px solid var(--pm-glass-border);
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.checkbox-premium:hover {
    background: rgba(15, 23, 42, 0.6);
    border-color: var(--pm-primary);
}

.checkbox-premium input {
    display: none;
}

.checkbox-custom {
    width: 24px;
    height: 24px;
    border-radius: 8px;
    border: 2px solid var(--pm-glass-border);
    background: transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.checkbox-premium input:checked + .checkbox-custom {
    background: var(--pm-gradient-1);
    border-color: var(--pm-primary);
}

.checkbox-custom i {
    color: white;
    font-size: 0.75rem;
    opacity: 0;
    transform: scale(0);
    transition: all 0.3s ease;
}

.checkbox-premium input:checked + .checkbox-custom i {
    opacity: 1;
    transform: scale(1);
}

.checkbox-label {
    color: white;
    font-size: 0.95rem;
}

/* Gallery */
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
}

@media (max-width: 768px) {
    .gallery-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.gallery-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: 16px;
    overflow: hidden;
    border: 2px solid var(--pm-glass-border);
    transition: all 0.3s ease;
}

.gallery-item:hover {
    border-color: var(--pm-primary);
    transform: scale(1.03);
}

.gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.gallery-item .remove-btn {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(239, 68, 68, 0.9);
    border: none;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 0;
    transition: all 0.3s ease;
}

.gallery-item:hover .remove-btn {
    opacity: 1;
}

.gallery-upload {
    aspect-ratio: 1;
    border: 2px dashed var(--pm-glass-border);
    border-radius: 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: rgba(15, 23, 42, 0.3);
}

.gallery-upload:hover {
    border-color: var(--pm-primary);
    background: rgba(14, 165, 233, 0.1);
}

.gallery-upload i {
    font-size: 2rem;
    color: var(--pm-gray);
}

.gallery-upload span {
    font-size: 0.8rem;
    color: var(--pm-gray);
}

/* Schedule Grid */
.schedule-grid {
    display: grid;
    gap: 15px;
}

.schedule-day {
    background: rgba(15, 23, 42, 0.4);
    border: 1px solid var(--pm-glass-border);
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.schedule-day:hover {
    border-color: rgba(14, 165, 233, 0.3);
}

.schedule-day-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px 20px;
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
    border-bottom: 1px solid var(--pm-glass-border);
}

.schedule-day-name {
    font-size: 1rem;
    font-weight: 600;
    color: white;
    display: flex;
    align-items: center;
    gap: 10px;
}

.schedule-day-name i {
    color: var(--pm-primary);
}

.schedule-slots {
    padding: 15px 20px;
}

.time-slot-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto auto;
    gap: 15px;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid var(--pm-glass-border);
}

.time-slot-row:last-child {
    border-bottom: none;
}

@media (max-width: 900px) {
    .time-slot-row {
        grid-template-columns: 1fr 1fr;
    }
}

/* Social Links */
.social-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

@media (max-width: 900px) {
    .social-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .social-grid {
        grid-template-columns: 1fr;
    }
}

.social-input-group {
    position: relative;
}

.social-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.2rem;
    z-index: 1;
}

.social-icon.facebook { color: #1877F2; }
.social-icon.instagram { color: #E4405F; }
.social-icon.tiktok { color: #00F2EA; }
.social-icon.linkedin { color: #0A66C2; }
.social-icon.web { color: var(--pm-success); }
.social-icon.youtube { color: #FF0000; }

/* Buttons */
.btn-premium {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 16px 32px;
    border-radius: 14px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    text-decoration: none;
}

.btn-primary-premium {
    background: var(--pm-gradient-1);
    color: white;
    box-shadow: 0 4px 20px rgba(14, 165, 233, 0.4);
}

.btn-primary-premium:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(14, 165, 233, 0.5);
}

.btn-secondary-premium {
    background: var(--pm-glass);
    border: 2px solid var(--pm-glass-border);
    color: white;
}

.btn-secondary-premium:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: var(--pm-primary);
}

/* Alert Premium */
.alert-premium {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    border-radius: 16px;
    margin-bottom: 25px;
    animation: slideDown 0.5s ease-out;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-premium.success {
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.alert-premium.success .alert-icon {
    color: var(--pm-success);
}

.alert-premium.error {
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.alert-premium.error .alert-icon {
    color: var(--pm-error);
}

.alert-premium.info {
    background: rgba(14, 165, 233, 0.15);
    border: 1px solid rgba(14, 165, 233, 0.3);
}

.alert-premium.info .alert-icon {
    color: var(--pm-primary);
}

.alert-icon {
    font-size: 1.5rem;
    flex-shrink: 0;
}

.alert-content {
    flex: 1;
}

.alert-title {
    font-weight: 600;
    color: white;
    margin-bottom: 5px;
}

.alert-text {
    color: var(--pm-gray);
    font-size: 0.9rem;
}

.alert-text a {
    color: var(--pm-primary);
    text-decoration: none;
}

.alert-text a:hover {
    text-decoration: underline;
}

/* Floating Save Button */
.floating-save-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    z-index: 1000;
    animation: pulseBtn 2s infinite;
}

@keyframes pulseBtn {
    0%, 100% { box-shadow: 0 4px 20px rgba(14, 165, 233, 0.4); }
    50% { box-shadow: 0 4px 30px rgba(14, 165, 233, 0.6); }
}

/* Tags/Chips */
.tag-container {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    padding: 10px;
    background: rgba(15, 23, 42, 0.4);
    border: 1px solid var(--pm-glass-border);
    border-radius: 14px;
    min-height: 60px;
}

.tag-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    background: var(--pm-gradient-1);
    border-radius: 20px;
    font-size: 0.85rem;
    color: white;
    animation: tagIn 0.3s ease-out;
}

@keyframes tagIn {
    from { opacity: 0; transform: scale(0.8); }
    to { opacity: 1; transform: scale(1); }
}

.tag-item .remove-tag {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.tag-item .remove-tag:hover {
    background: rgba(255, 255, 255, 0.4);
}

.tag-item .remove-tag i {
    font-size: 0.6rem;
}

.tag-input {
    flex: 1;
    min-width: 150px;
    background: transparent;
    border: none;
    color: white;
    font-size: 0.9rem;
    padding: 8px;
}

.tag-input:focus {
    outline: none;
}

.tag-input::placeholder {
    color: var(--pm-gray);
}

/* Video Section */
.video-preview-container {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: rgba(15, 23, 42, 0.6);
    border: 1px solid var(--pm-glass-border);
}

.video-preview-container video {
    width: 100%;
    max-height: 300px;
    object-fit: contain;
}

.video-upload-zone {
    padding: 40px;
    text-align: center;
    border: 2px dashed var(--pm-glass-border);
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.video-upload-zone:hover {
    border-color: var(--pm-primary);
    background: rgba(14, 165, 233, 0.1);
}

.video-upload-zone i {
    font-size: 3rem;
    color: var(--pm-gray);
    margin-bottom: 15px;
}

.video-upload-zone p {
    color: var(--pm-gray);
    margin: 0;
}

/* Loading State */
.loading-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.9);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
}

.loading-overlay.active {
    opacity: 1;
    pointer-events: all;
}

.loading-spinner {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    border: 4px solid var(--pm-glass-border);
    border-top-color: var(--pm-primary);
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Tabs Navigation */
.tabs-nav {
    display: flex;
    gap: 5px;
    background: rgba(15, 23, 42, 0.4);
    padding: 8px;
    border-radius: 16px;
    margin-bottom: 25px;
    overflow-x: auto;
}

.tab-btn {
    flex: 1;
    min-width: 120px;
    padding: 12px 20px;
    background: transparent;
    border: none;
    border-radius: 12px;
    color: var(--pm-gray);
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.tab-btn:hover {
    color: white;
    background: var(--pm-glass);
}

.tab-btn.active {
    background: var(--pm-gradient-1);
    color: white;
}

.tab-content {
    display: none;
    animation: fadeIn 0.3s ease-out;
}

.tab-content.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>

<?php if ($mensaje): ?>
<div class="alert-premium <?php echo $tipoMensaje === 'success' ? 'success' : ($tipoMensaje === 'danger' ? 'error' : 'info'); ?>">
    <i class="fas fa-<?php echo $tipoMensaje === 'success' ? 'check-circle' : 'exclamation-circle'; ?> alert-icon"></i>
    <div class="alert-content">
        <div class="alert-title"><?php echo $tipoMensaje === 'success' ? 'Actualización exitosa' : 'Atención'; ?></div>
        <div class="alert-text"><?php echo htmlspecialchars($mensaje); ?></div>
    </div>
</div>
<?php endif; ?>

<div class="alert-premium info">
    <i class="fas fa-info-circle alert-icon"></i>
    <div class="alert-content">
        <div class="alert-title">Información importante</div>
        <div class="alert-text">
            Esta información será visible en tu perfil público.
            <?php if ($medico['slug']): ?>
            <a href="medicos/perfil.php?slug=<?php echo htmlspecialchars($medico['slug']); ?>" target="_blank">
                Ver perfil público <i class="fas fa-external-link-alt ms-1"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" id="formMedico">
    <input type="hidden" name="action" value="update_medico">

    <div class="medical-profile-layout">
        <!-- Sidebar con foto y stats -->
        <aside class="profile-sidebar-card">
            <div class="profile-photo-container">
                <div class="profile-photo-wrapper">
                    <div class="profile-photo-inner">
                        <?php if (!empty($medico['foto_perfil'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_perfil']); ?>" alt="Foto de perfil" id="photoPreview">
                        <?php else: ?>
                            <div class="photo-placeholder" id="photoPlaceholder">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <img src="" alt="Foto de perfil" id="photoPreview" style="display: none;">
                        <?php endif; ?>
                    </div>
                </div>
                <label class="photo-upload-btn">
                    <i class="fas fa-camera"></i>
                    <input type="file" name="foto_perfil" accept="image/*" id="photoInput">
                </label>
            </div>

            <h2 class="profile-name"><?php echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); ?></h2>
            <p class="profile-specialty">
                <?php
                $esp_actual = $db->selectOne("SELECT nombre FROM especialidades WHERE id = ?", [$medico['especialidad_id']]);
                echo $esp_actual ? htmlspecialchars($esp_actual['nombre']) : 'Sin especialidad';
                ?>
            </p>

            <div class="profile-stats">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $medico['experiencia_anos'] ?? 0; ?></div>
                    <div class="stat-label">Años Exp.</div>
                </div>
                <div class="stat-box accent">
                    <div class="stat-value"><?php echo count($certificaciones) > 0 && !empty($certificaciones[0]['nombre_certificacion']) ? count($certificaciones) : 0; ?></div>
                    <div class="stat-label">Certificaciones</div>
                </div>
            </div>

            <div class="profile-quick-links">
                <a href="#section-basico" class="quick-link" onclick="scrollToSection('section-basico')">
                    <i class="fas fa-user"></i>
                    <span>Información Básica</span>
                </a>
                <a href="#section-educacion" class="quick-link" onclick="scrollToSection('section-educacion')">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Formación Académica</span>
                </a>
                <a href="#section-servicios" class="quick-link" onclick="scrollToSection('section-servicios')">
                    <i class="fas fa-briefcase-medical"></i>
                    <span>Servicios</span>
                </a>
                <a href="#section-horarios" class="quick-link" onclick="scrollToSection('section-horarios')">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Horarios</span>
                </a>
                <a href="#section-media" class="quick-link" onclick="scrollToSection('section-media')">
                    <i class="fas fa-images"></i>
                    <span>Galería y Videos</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="profile-main-content">

            <!-- Información Básica -->
            <section class="section-card" id="section-basico">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Información Profesional</h3>
                        <p class="section-subtitle">Datos básicos de tu perfil médico</p>
                    </div>
                </div>
                <div class="section-body">
                    <div class="form-grid-2">
                        <div class="form-group-premium">
                            <label class="form-label-premium">
                                Especialidad Principal <span class="required">*</span>
                            </label>
                            <select name="especialidad_id" class="form-input-premium" required>
                                <option value="">Seleccionar especialidad</option>
                                <?php foreach ($especialidades as $esp): ?>
                                <option value="<?php echo $esp['id']; ?>"
                                    <?php echo $medico['especialidad_id'] == $esp['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($esp['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group-premium">
                            <label class="form-label-premium">
                                Años de Experiencia
                            </label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-clock input-icon"></i>
                                <input type="number" name="anos_experiencia" class="form-input-premium with-icon"
                                       value="<?php echo $medico['experiencia_anos'] ?? ''; ?>" min="0" max="70"
                                       placeholder="Ej: 15">
                            </div>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group-premium">
                            <label class="form-label-premium">
                                Ciudad <span class="required">*</span>
                            </label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <input type="text" name="ciudad" class="form-input-premium with-icon"
                                       value="<?php echo htmlspecialchars($medico['ciudad'] ?? ''); ?>" required
                                       placeholder="Ej: Monterrey">
                            </div>
                        </div>

                        <div class="form-group-premium">
                            <label class="form-label-premium">
                                Estado <span class="required">*</span>
                            </label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-map input-icon"></i>
                                <input type="text" name="estado" class="form-input-premium with-icon"
                                       value="<?php echo htmlspecialchars($medico['estado'] ?? ''); ?>" required
                                       placeholder="Ej: Nuevo León">
                            </div>
                        </div>
                    </div>

                    <div class="form-group-premium">
                        <label class="form-label-premium">Biografía Profesional</label>
                        <textarea name="biografia" class="form-input-premium" rows="5"
                                  placeholder="Describe tu formación, experiencia y enfoque profesional..."><?php echo htmlspecialchars($medico['biografia'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-grid-2" style="margin-top: 20px;">
                        <label class="checkbox-premium">
                            <input type="checkbox" name="consulta_online" value="1"
                                   <?php echo ($medico['consulta_online'] ?? 0) ? 'checked' : ''; ?>>
                            <span class="checkbox-custom"><i class="fas fa-check"></i></span>
                            <span class="checkbox-label">
                                <i class="fas fa-video me-2" style="color: var(--pm-primary);"></i>
                                Consulta Online
                            </span>
                        </label>

                        <label class="checkbox-premium">
                            <input type="checkbox" name="consulta_presencial" value="1"
                                   <?php echo ($medico['consulta_presencial'] ?? 0) ? 'checked' : ''; ?>>
                            <span class="checkbox-custom"><i class="fas fa-check"></i></span>
                            <span class="checkbox-label">
                                <i class="fas fa-hospital me-2" style="color: var(--pm-accent);"></i>
                                Consulta Presencial
                            </span>
                        </label>
                    </div>
                </div>
            </section>

            <!-- Contacto y Redes Sociales -->
            <section class="section-card" id="section-contacto">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-address-card"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Contacto y Redes Sociales</h3>
                        <p class="section-subtitle">Información de contacto y presencia en redes</p>
                    </div>
                </div>
                <div class="section-body">
                    <div class="form-grid-3">
                        <div class="form-group-premium">
                            <label class="form-label-premium">Celular Público</label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" name="celular_publico" class="form-input-premium with-icon"
                                       value="<?php echo htmlspecialchars($medico['celular_publico'] ?? ''); ?>"
                                       placeholder="+52 123 456 7890">
                            </div>
                        </div>

                        <div class="form-group-premium">
                            <label class="form-label-premium">Celular Privado</label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-phone-alt input-icon"></i>
                                <input type="tel" name="celular_privado" class="form-input-premium with-icon"
                                       value="<?php echo htmlspecialchars($medico['celular_privado'] ?? ''); ?>"
                                       placeholder="+52 123 456 7890">
                            </div>
                        </div>

                        <div class="form-group-premium">
                            <label class="form-label-premium">Email Público</label>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" name="email_publico" class="form-input-premium with-icon"
                                       value="<?php echo htmlspecialchars($medico['email_publico'] ?? ''); ?>"
                                       placeholder="doctor@ejemplo.com">
                            </div>
                        </div>
                    </div>

                    <h4 style="color: white; font-size: 1rem; margin: 25px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-share-alt" style="color: var(--pm-primary);"></i>
                        Redes Sociales
                    </h4>

                    <div class="social-grid">
                        <div class="form-group-premium social-input-group">
                            <i class="fab fa-facebook social-icon facebook"></i>
                            <input type="url" name="facebook" class="form-input-premium with-icon"
                                   value="<?php echo htmlspecialchars($medico['facebook'] ?? ''); ?>"
                                   placeholder="URL de Facebook">
                        </div>

                        <div class="form-group-premium social-input-group">
                            <i class="fab fa-instagram social-icon instagram"></i>
                            <input type="url" name="instagram" class="form-input-premium with-icon"
                                   value="<?php echo htmlspecialchars($medico['instagram'] ?? ''); ?>"
                                   placeholder="URL de Instagram">
                        </div>

                        <div class="form-group-premium social-input-group">
                            <i class="fab fa-tiktok social-icon tiktok"></i>
                            <input type="url" name="tiktok" class="form-input-premium with-icon"
                                   value="<?php echo htmlspecialchars($medico['tiktok'] ?? ''); ?>"
                                   placeholder="URL de TikTok">
                        </div>

                        <div class="form-group-premium social-input-group">
                            <i class="fab fa-linkedin social-icon linkedin"></i>
                            <input type="url" name="linkedin" class="form-input-premium with-icon"
                                   value="<?php echo htmlspecialchars($medico['linkedin'] ?? ''); ?>"
                                   placeholder="URL de LinkedIn">
                        </div>

                        <div class="form-group-premium social-input-group">
                            <i class="fas fa-globe social-icon web"></i>
                            <input type="url" name="sitio_web" class="form-input-premium with-icon"
                                   value="<?php echo htmlspecialchars($medico['sitio_web'] ?? ''); ?>"
                                   placeholder="URL de sitio web">
                        </div>
                    </div>
                </div>
            </section>

            <!-- Formación Académica -->
            <section class="section-card" id="section-educacion">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Formación Académica</h3>
                        <p class="section-subtitle">Tu educación médica y certificaciones</p>
                    </div>
                </div>
                <div class="section-body">
                    <!-- Medicina General -->
                    <div class="dynamic-field-container">
                        <div class="dynamic-field-header">
                            <span class="dynamic-field-title">
                                <i class="fas fa-university"></i>
                                Medicina General
                            </span>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group-premium">
                                <label class="form-label-premium">Universidad</label>
                                <input type="text" name="universidad" class="form-input-premium"
                                       value="<?php echo htmlspecialchars($medico['universidad'] ?? ''); ?>"
                                       placeholder="Nombre de la universidad">
                            </div>

                            <div class="form-group-premium">
                                <label class="form-label-premium">Cédula Profesional</label>
                                <input type="text" name="cedula_general" class="form-input-premium"
                                       value="<?php echo htmlspecialchars($medico['cedula_profesional'] ?? ''); ?>"
                                       placeholder="Número de cédula">
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group-premium">
                                <label class="form-label-premium">Año Inicio</label>
                                <input type="number" name="ano_inicio_universidad" class="form-input-premium"
                                       value="<?php echo $medico['ano_inicio_universidad'] ?? ''; ?>"
                                       min="1950" max="2030" placeholder="Ej: 2010">
                            </div>

                            <div class="form-group-premium">
                                <label class="form-label-premium">Año Fin</label>
                                <input type="number" name="ano_fin_universidad" class="form-input-premium"
                                       value="<?php echo $medico['ano_fin_universidad'] ?? ''; ?>"
                                       min="1950" max="2030" placeholder="Ej: 2016">
                            </div>
                        </div>
                    </div>

                    <!-- Especialidades -->
                    <h4 style="color: white; font-size: 1rem; margin: 25px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-stethoscope" style="color: var(--pm-primary);"></i>
                        Especialidades
                    </h4>

                    <div id="especialidadesContainer">
                        <?php foreach ($especialidades_medico as $index => $esp): ?>
                        <div class="dynamic-field-container especialidad-item">
                            <div class="dynamic-field-header">
                                <span class="dynamic-field-title">
                                    <i class="fas fa-stethoscope"></i>
                                    <?php echo $index === 0 ? 'Especialidad Principal' : 'Especialidad ' . ($index + 1); ?>
                                </span>
                                <?php if ($index > 0): ?>
                                <button type="button" class="btn-remove-field" onclick="removeEspecialidad(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>

                            <input type="hidden" name="especialidades[<?php echo $index; ?>][es_principal]"
                                   value="<?php echo $index === 0 ? '1' : '0'; ?>">

                            <div class="form-grid-2">
                                <div class="form-group-premium">
                                    <label class="form-label-premium">Especialidad</label>
                                    <select name="especialidades[<?php echo $index; ?>][id]" class="form-input-premium">
                                        <option value="">Seleccionar</option>
                                        <?php foreach ($especialidades as $e): ?>
                                        <option value="<?php echo $e['id']; ?>"
                                            <?php echo ($esp['especialidad_id'] ?? '') == $e['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($e['nombre']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Universidad</label>
                                    <input type="text" name="especialidades[<?php echo $index; ?>][universidad]"
                                           class="form-input-premium"
                                           value="<?php echo htmlspecialchars($esp['universidad'] ?? ''); ?>"
                                           placeholder="Universidad de especialidad">
                                </div>
                            </div>

                            <div class="form-grid-3">
                                <div class="form-group-premium">
                                    <label class="form-label-premium">Año Inicio</label>
                                    <input type="number" name="especialidades[<?php echo $index; ?>][ano_inicio]"
                                           class="form-input-premium"
                                           value="<?php echo $esp['ano_inicio'] ?? ''; ?>"
                                           min="1950" max="2030">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Año Fin</label>
                                    <input type="number" name="especialidades[<?php echo $index; ?>][ano_fin]"
                                           class="form-input-premium"
                                           value="<?php echo $esp['ano_fin'] ?? ''; ?>"
                                           min="1950" max="2030">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Cédula</label>
                                    <input type="text" name="especialidades[<?php echo $index; ?>][cedula]"
                                           class="form-input-premium"
                                           value="<?php echo htmlspecialchars($esp['cedula'] ?? ''); ?>"
                                           placeholder="Cédula de especialidad">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn-add-field" onclick="addEspecialidad()">
                        <i class="fas fa-plus"></i>
                        Agregar Especialidad
                    </button>

                    <!-- Certificaciones -->
                    <h4 style="color: white; font-size: 1rem; margin: 30px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-certificate" style="color: var(--pm-accent);"></i>
                        Certificaciones
                    </h4>

                    <div id="certificacionesContainer">
                        <?php foreach ($certificaciones as $index => $cert): ?>
                        <div class="dynamic-field-container certificacion-item">
                            <div class="dynamic-field-header">
                                <span class="dynamic-field-title">
                                    <i class="fas fa-award"></i>
                                    Certificación <?php echo $index + 1; ?>
                                </span>
                                <?php if ($index > 0 || count($certificaciones) > 1): ?>
                                <button type="button" class="btn-remove-field" onclick="removeCertificacion(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>

                            <div class="form-grid-3">
                                <div class="form-group-premium">
                                    <label class="form-label-premium">Institución</label>
                                    <input type="text" name="cert_instituciones[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($cert['institucion'] ?? ''); ?>"
                                           placeholder="Institución certificadora">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Nombre Certificación</label>
                                    <input type="text" name="cert_nombres[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($cert['nombre_certificacion'] ?? ''); ?>"
                                           placeholder="Nombre de la certificación">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Año</label>
                                    <input type="number" name="cert_anos[]" class="form-input-premium"
                                           value="<?php echo $cert['ano_obtencion'] ?? ''; ?>"
                                           min="1950" max="2030" placeholder="Año">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn-add-field" onclick="addCertificacion()">
                        <i class="fas fa-plus"></i>
                        Agregar Certificación
                    </button>

                    <!-- COFEPRIS -->
                    <h4 style="color: white; font-size: 1rem; margin: 30px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-shield-alt" style="color: var(--pm-success);"></i>
                        Permisos COFEPRIS
                    </h4>

                    <div class="dynamic-field-container">
                        <div class="form-grid-2">
                            <div class="form-group-premium">
                                <label class="form-label-premium">Permiso COFEPRIS</label>
                                <input type="text" name="permiso_cofepris" class="form-input-premium"
                                       value="<?php echo htmlspecialchars($medico['permiso_cofepris'] ?? ''); ?>"
                                       placeholder="Número de permiso">
                            </div>

                            <div class="form-group-premium">
                                <label class="form-label-premium">Año COFEPRIS</label>
                                <input type="number" name="ano_cofepris" class="form-input-premium"
                                       value="<?php echo $medico['ano_cofepris'] ?? ''; ?>"
                                       min="1990" max="2030" placeholder="Año">
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group-premium">
                                <label class="form-label-premium">Permiso Publicitario COFEPRIS</label>
                                <input type="text" name="permiso_publicitario_cofepris" class="form-input-premium"
                                       value="<?php echo htmlspecialchars($medico['permiso_publicitario_cofepris'] ?? ''); ?>"
                                       placeholder="Número de permiso publicitario">
                            </div>

                            <div class="form-group-premium">
                                <label class="form-label-premium">Año Permiso Publicitario</label>
                                <input type="number" name="ano_permiso_publicitario" class="form-input-premium"
                                       value="<?php echo $medico['ano_permiso_publicitario'] ?? ''; ?>"
                                       min="1990" max="2030" placeholder="Año">
                            </div>
                        </div>
                    </div>

                    <!-- Idiomas -->
                    <h4 style="color: white; font-size: 1rem; margin: 30px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-language" style="color: var(--pm-primary);"></i>
                        Idiomas
                    </h4>

                    <div class="tag-container" id="idiomasContainer">
                        <?php foreach ($idiomas as $idioma): ?>
                        <div class="tag-item">
                            <span><?php echo htmlspecialchars($idioma); ?></span>
                            <input type="hidden" name="idiomas[]" value="<?php echo htmlspecialchars($idioma); ?>">
                            <span class="remove-tag" onclick="removeIdioma(this)"><i class="fas fa-times"></i></span>
                        </div>
                        <?php endforeach; ?>
                        <input type="text" class="tag-input" id="idiomaInput" placeholder="Agregar idioma y presionar Enter">
                    </div>
                </div>
            </section>

            <!-- Servicios -->
            <section class="section-card" id="section-servicios">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-briefcase-medical"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Servicios Ofrecidos</h3>
                        <p class="section-subtitle">Servicios y precios de consulta</p>
                    </div>
                </div>
                <div class="section-body">
                    <div id="serviciosContainer">
                        <?php foreach ($servicios as $index => $servicio): ?>
                        <div class="dynamic-field-container servicio-item">
                            <div class="dynamic-field-header">
                                <span class="dynamic-field-title">
                                    <i class="fas fa-hand-holding-medical"></i>
                                    Servicio <?php echo $index + 1; ?>
                                </span>
                                <?php if ($index > 0 || count($servicios) > 1): ?>
                                <button type="button" class="btn-remove-field" onclick="removeServicio(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>

                            <div class="form-grid-3">
                                <div class="form-group-premium">
                                    <label class="form-label-premium">Nombre del Servicio</label>
                                    <input type="text" name="servicios[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($servicio['nombre'] ?? ''); ?>"
                                           placeholder="Ej: Consulta general">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Precio (MXN)</label>
                                    <div class="input-icon-wrapper">
                                        <i class="fas fa-dollar-sign input-icon"></i>
                                        <input type="number" name="servicios_precios[]" class="form-input-premium with-icon"
                                               value="<?php echo $servicio['precio'] ?? ''; ?>"
                                               min="0" step="50" placeholder="0.00">
                                    </div>
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Descripción</label>
                                    <input type="text" name="servicios_descripciones[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($servicio['descripcion'] ?? ''); ?>"
                                           placeholder="Breve descripción">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn-add-field" onclick="addServicio()">
                        <i class="fas fa-plus"></i>
                        Agregar Servicio
                    </button>
                </div>
            </section>

            <!-- Consultorios -->
            <section class="section-card" id="section-consultorios">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-hospital-user"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Consultorios</h3>
                        <p class="section-subtitle">Ubicaciones donde ofreces consulta</p>
                    </div>
                </div>
                <div class="section-body">
                    <div id="consultoriosContainer">
                        <?php foreach ($consultorios as $index => $consultorio): ?>
                        <div class="dynamic-field-container consultorio-item">
                            <div class="dynamic-field-header">
                                <span class="dynamic-field-title">
                                    <i class="fas fa-clinic-medical"></i>
                                    <?php echo $index === 0 ? 'Consultorio Principal' : 'Consultorio ' . ($index + 1); ?>
                                </span>
                                <?php if ($index > 0): ?>
                                <button type="button" class="btn-remove-field" onclick="removeConsultorio(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>

                            <input type="hidden" name="consultorios_tipos[]" value="manual">

                            <div class="form-grid-2">
                                <div class="form-group-premium">
                                    <label class="form-label-premium">Nombre del Consultorio</label>
                                    <input type="text" name="consultorios[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($consultorio['nombre_consultorio'] ?? ''); ?>"
                                           placeholder="Ej: Consultorio Centro Médico">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Institución (Opcional)</label>
                                    <select name="consultorios_instituciones[]" class="form-input-premium">
                                        <option value="">Sin institución</option>
                                        <?php foreach ($instituciones as $inst): ?>
                                        <option value="<?php echo $inst['id']; ?>"
                                            <?php echo ($consultorio['institucion_id'] ?? '') == $inst['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($inst['nombre']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group-premium">
                                    <label class="form-label-premium">Dirección</label>
                                    <input type="text" name="consultorios_direcciones[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($consultorio['direccion'] ?? ''); ?>"
                                           placeholder="Dirección completa">
                                </div>

                                <div class="form-group-premium">
                                    <label class="form-label-premium">Teléfono</label>
                                    <input type="tel" name="consultorios_telefonos[]" class="form-input-premium"
                                           value="<?php echo htmlspecialchars($consultorio['telefono'] ?? ''); ?>"
                                           placeholder="Teléfono del consultorio">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn-add-field" onclick="addConsultorio()">
                        <i class="fas fa-plus"></i>
                        Agregar Consultorio
                    </button>
                </div>
            </section>

            <!-- Horarios -->
            <section class="section-card" id="section-horarios">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Horarios de Atención</h3>
                        <p class="section-subtitle">Configura tu disponibilidad semanal</p>
                    </div>
                </div>
                <div class="section-body">
                    <input type="hidden" name="horarios_submitted" value="1">

                    <div class="schedule-grid">
                        <?php foreach ($dias_semana as $dia_index => $dia_nombre): ?>
                        <div class="schedule-day">
                            <div class="schedule-day-header">
                                <span class="schedule-day-name">
                                    <i class="fas fa-calendar-day"></i>
                                    <?php echo $dia_nombre; ?>
                                </span>
                                <button type="button" class="btn-add-field" style="margin: 0; padding: 8px 16px;"
                                        onclick="addHorario(<?php echo $dia_index; ?>)">
                                    <i class="fas fa-plus"></i>
                                    Agregar
                                </button>
                            </div>
                            <div class="schedule-slots" id="horarios-dia-<?php echo $dia_index; ?>">
                                <?php if (isset($horarios_existentes[$dia_index])): ?>
                                    <?php foreach ($horarios_existentes[$dia_index] as $h_index => $horario): ?>
                                    <div class="time-slot-row">
                                        <div class="form-group-premium" style="margin: 0;">
                                            <input type="time" name="horarios[<?php echo $dia_index; ?>][<?php echo $h_index; ?>][hora_inicio]"
                                                   class="form-input-premium"
                                                   value="<?php echo substr($horario['hora_inicio'], 0, 5); ?>">
                                        </div>
                                        <div class="form-group-premium" style="margin: 0;">
                                            <input type="time" name="horarios[<?php echo $dia_index; ?>][<?php echo $h_index; ?>][hora_fin]"
                                                   class="form-input-premium"
                                                   value="<?php echo substr($horario['hora_fin'], 0, 5); ?>">
                                        </div>
                                        <div class="form-group-premium" style="margin: 0;">
                                            <select name="horarios[<?php echo $dia_index; ?>][<?php echo $h_index; ?>][duracion_cita]"
                                                    class="form-input-premium">
                                                <option value="15" <?php echo ($horario['duracion_cita'] ?? 30) == 15 ? 'selected' : ''; ?>>15 min</option>
                                                <option value="30" <?php echo ($horario['duracion_cita'] ?? 30) == 30 ? 'selected' : ''; ?>>30 min</option>
                                                <option value="45" <?php echo ($horario['duracion_cita'] ?? 30) == 45 ? 'selected' : ''; ?>>45 min</option>
                                                <option value="60" <?php echo ($horario['duracion_cita'] ?? 30) == 60 ? 'selected' : ''; ?>>1 hora</option>
                                            </select>
                                        </div>
                                        <div class="form-group-premium" style="margin: 0;">
                                            <select name="horarios[<?php echo $dia_index; ?>][<?php echo $h_index; ?>][ubicacion_id]"
                                                    class="form-input-premium ubicacion-select">
                                                <option value="">Sin ubicación</option>
                                                <?php foreach ($ubicaciones as $ub): ?>
                                                <option value="<?php echo $ub['id']; ?>"
                                                    <?php echo ($horario['ubicacion_id'] ?? '') == $ub['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($ub['nombre_consultorio']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <button type="button" class="btn-remove-field" onclick="removeHorario(this)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="color: var(--pm-gray); text-align: center; padding: 20px 0; margin: 0;">
                                        <i class="fas fa-clock me-2"></i>Sin horarios configurados
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Galería y Videos -->
            <section class="section-card" id="section-media">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-images"></i>
                    </div>
                    <div>
                        <h3 class="section-title">Galería y Videos</h3>
                        <p class="section-subtitle">Imágenes y videos de tu consultorio</p>
                    </div>
                </div>
                <div class="section-body">
                    <h4 style="color: white; font-size: 1rem; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-images" style="color: var(--pm-primary);"></i>
                        Galería de Imágenes (máx. 4)
                    </h4>

                    <div class="gallery-grid" id="galeriaGrid">
                        <?php foreach ($galeria as $index => $img): ?>
                        <div class="gallery-item">
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($img); ?>" alt="Galería">
                            <input type="hidden" name="galeria_existentes[]" value="<?php echo htmlspecialchars($img); ?>">
                            <button type="button" class="remove-btn" onclick="removeGaleriaItem(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>

                        <?php if (count($galeria) < 4): ?>
                        <label class="gallery-upload">
                            <i class="fas fa-plus"></i>
                            <span>Agregar imagen</span>
                            <input type="file" name="galeria_imagenes[]" accept="image/*"
                                   style="display: none;" onchange="previewGaleria(this)">
                        </label>
                        <?php endif; ?>
                    </div>

                    <h4 style="color: white; font-size: 1rem; margin: 30px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fab fa-youtube" style="color: #FF0000;"></i>
                        Video de YouTube
                    </h4>

                    <div class="form-group-premium">
                        <div class="social-input-group">
                            <i class="fab fa-youtube social-icon youtube"></i>
                            <input type="url" name="video_youtube" class="form-input-premium with-icon"
                                   value="<?php echo htmlspecialchars($medico['video_youtube'] ?? ''); ?>"
                                   placeholder="URL del video de YouTube">
                        </div>
                    </div>

                    <h4 style="color: white; font-size: 1rem; margin: 30px 0 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-video" style="color: var(--pm-accent);"></i>
                        Video Reel (máx. 50MB)
                    </h4>

                    <?php if (!empty($medico['video_reel'])): ?>
                    <div class="video-preview-container" id="videoReelPreview">
                        <video controls>
                            <source src="<?php echo UPLOAD_URL . htmlspecialchars($medico['video_reel']); ?>" type="video/mp4">
                        </video>
                        <div style="padding: 15px; display: flex; justify-content: flex-end;">
                            <button type="button" class="btn-premium btn-secondary-premium" onclick="deleteVideoReel()" style="padding: 10px 20px;">
                                <i class="fas fa-trash"></i>
                                Eliminar Video
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="eliminar_video_reel" id="eliminarVideoReel" value="0">
                    <?php else: ?>
                    <label class="video-upload-zone" id="videoUploadZone">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Arrastra tu video aquí o haz clic para seleccionar</p>
                        <p style="font-size: 0.8rem;">MP4, MOV, WebM - Máximo 50MB</p>
                        <input type="file" name="video_reel_file" accept="video/*" style="display: none;"
                               onchange="previewVideoReel(this)">
                    </label>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Botón Guardar -->
            <div style="text-align: center; padding: 20px 0;">
                <button type="submit" class="btn-premium btn-primary-premium" style="min-width: 250px;">
                    <i class="fas fa-save"></i>
                    Guardar Cambios
                </button>
            </div>
        </main>
    </div>
</form>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
</div>

<script>
// Variables globales
let especialidadIndex = <?php echo count($especialidades_medico); ?>;
let certificacionIndex = <?php echo count($certificaciones); ?>;
let servicioIndex = <?php echo count($servicios); ?>;
let consultorioIndex = <?php echo count($consultorios); ?>;
let horarioIndices = {};

// Inicializar índices de horarios
<?php foreach ($dias_semana as $dia_index => $dia_nombre): ?>
horarioIndices[<?php echo $dia_index; ?>] = <?php echo isset($horarios_existentes[$dia_index]) ? count($horarios_existentes[$dia_index]) : 0; ?>;
<?php endforeach; ?>

// Scroll suave a secciones
function scrollToSection(sectionId) {
    event.preventDefault();
    const section = document.getElementById(sectionId);
    if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Preview foto de perfil
document.getElementById('photoInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photoPreview');
            const placeholder = document.getElementById('photoPlaceholder');
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (placeholder) placeholder.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
});

// Agregar Especialidad
function addEspecialidad() {
    const container = document.getElementById('especialidadesContainer');
    const html = `
        <div class="dynamic-field-container especialidad-item">
            <div class="dynamic-field-header">
                <span class="dynamic-field-title">
                    <i class="fas fa-stethoscope"></i>
                    Especialidad ${especialidadIndex + 1}
                </span>
                <button type="button" class="btn-remove-field" onclick="removeEspecialidad(this)">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <input type="hidden" name="especialidades[${especialidadIndex}][es_principal]" value="0">

            <div class="form-grid-2">
                <div class="form-group-premium">
                    <label class="form-label-premium">Especialidad</label>
                    <select name="especialidades[${especialidadIndex}][id]" class="form-input-premium">
                        <option value="">Seleccionar</option>
                        <?php foreach ($especialidades as $e): ?>
                        <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Universidad</label>
                    <input type="text" name="especialidades[${especialidadIndex}][universidad]"
                           class="form-input-premium" placeholder="Universidad de especialidad">
                </div>
            </div>

            <div class="form-grid-3">
                <div class="form-group-premium">
                    <label class="form-label-premium">Año Inicio</label>
                    <input type="number" name="especialidades[${especialidadIndex}][ano_inicio]"
                           class="form-input-premium" min="1950" max="2030">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Año Fin</label>
                    <input type="number" name="especialidades[${especialidadIndex}][ano_fin]"
                           class="form-input-premium" min="1950" max="2030">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Cédula</label>
                    <input type="text" name="especialidades[${especialidadIndex}][cedula]"
                           class="form-input-premium" placeholder="Cédula de especialidad">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    especialidadIndex++;
}

function removeEspecialidad(btn) {
    btn.closest('.especialidad-item').remove();
}

// Agregar Certificación
function addCertificacion() {
    const container = document.getElementById('certificacionesContainer');
    const html = `
        <div class="dynamic-field-container certificacion-item">
            <div class="dynamic-field-header">
                <span class="dynamic-field-title">
                    <i class="fas fa-award"></i>
                    Nueva Certificación
                </span>
                <button type="button" class="btn-remove-field" onclick="removeCertificacion(this)">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="form-grid-3">
                <div class="form-group-premium">
                    <label class="form-label-premium">Institución</label>
                    <input type="text" name="cert_instituciones[]" class="form-input-premium"
                           placeholder="Institución certificadora">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Nombre Certificación</label>
                    <input type="text" name="cert_nombres[]" class="form-input-premium"
                           placeholder="Nombre de la certificación">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Año</label>
                    <input type="number" name="cert_anos[]" class="form-input-premium"
                           min="1950" max="2030" placeholder="Año">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    certificacionIndex++;
}

function removeCertificacion(btn) {
    btn.closest('.certificacion-item').remove();
}

// Agregar Servicio
function addServicio() {
    const container = document.getElementById('serviciosContainer');
    const html = `
        <div class="dynamic-field-container servicio-item">
            <div class="dynamic-field-header">
                <span class="dynamic-field-title">
                    <i class="fas fa-hand-holding-medical"></i>
                    Nuevo Servicio
                </span>
                <button type="button" class="btn-remove-field" onclick="removeServicio(this)">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="form-grid-3">
                <div class="form-group-premium">
                    <label class="form-label-premium">Nombre del Servicio</label>
                    <input type="text" name="servicios[]" class="form-input-premium"
                           placeholder="Ej: Consulta general">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Precio (MXN)</label>
                    <div class="input-icon-wrapper">
                        <i class="fas fa-dollar-sign input-icon"></i>
                        <input type="number" name="servicios_precios[]" class="form-input-premium with-icon"
                               min="0" step="50" placeholder="0.00">
                    </div>
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Descripción</label>
                    <input type="text" name="servicios_descripciones[]" class="form-input-premium"
                           placeholder="Breve descripción">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    servicioIndex++;
}

function removeServicio(btn) {
    btn.closest('.servicio-item').remove();
}

// Agregar Consultorio
function addConsultorio() {
    const container = document.getElementById('consultoriosContainer');
    const html = `
        <div class="dynamic-field-container consultorio-item">
            <div class="dynamic-field-header">
                <span class="dynamic-field-title">
                    <i class="fas fa-clinic-medical"></i>
                    Consultorio ${consultorioIndex + 1}
                </span>
                <button type="button" class="btn-remove-field" onclick="removeConsultorio(this)">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <input type="hidden" name="consultorios_tipos[]" value="manual">

            <div class="form-grid-2">
                <div class="form-group-premium">
                    <label class="form-label-premium">Nombre del Consultorio</label>
                    <input type="text" name="consultorios[]" class="form-input-premium"
                           placeholder="Ej: Consultorio Centro Médico">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Institución (Opcional)</label>
                    <select name="consultorios_instituciones[]" class="form-input-premium">
                        <option value="">Sin institución</option>
                        <?php foreach ($instituciones as $inst): ?>
                        <option value="<?php echo $inst['id']; ?>"><?php echo htmlspecialchars($inst['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group-premium">
                    <label class="form-label-premium">Dirección</label>
                    <input type="text" name="consultorios_direcciones[]" class="form-input-premium"
                           placeholder="Dirección completa">
                </div>

                <div class="form-group-premium">
                    <label class="form-label-premium">Teléfono</label>
                    <input type="tel" name="consultorios_telefonos[]" class="form-input-premium"
                           placeholder="Teléfono del consultorio">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    consultorioIndex++;
}

function removeConsultorio(btn) {
    btn.closest('.consultorio-item').remove();
}

// Agregar Horario
function addHorario(dia) {
    const container = document.getElementById(`horarios-dia-${dia}`);
    const noHorarios = container.querySelector('p');
    if (noHorarios) noHorarios.remove();

    const index = horarioIndices[dia];
    const ubicacionesOptions = Array.from(document.querySelectorAll('.ubicacion-select option'))
        .map(opt => `<option value="${opt.value}">${opt.textContent}</option>`)
        .join('');

    const html = `
        <div class="time-slot-row">
            <div class="form-group-premium" style="margin: 0;">
                <input type="time" name="horarios[${dia}][${index}][hora_inicio]" class="form-input-premium" value="09:00">
            </div>
            <div class="form-group-premium" style="margin: 0;">
                <input type="time" name="horarios[${dia}][${index}][hora_fin]" class="form-input-premium" value="13:00">
            </div>
            <div class="form-group-premium" style="margin: 0;">
                <select name="horarios[${dia}][${index}][duracion_cita]" class="form-input-premium">
                    <option value="15">15 min</option>
                    <option value="30" selected>30 min</option>
                    <option value="45">45 min</option>
                    <option value="60">1 hora</option>
                </select>
            </div>
            <div class="form-group-premium" style="margin: 0;">
                <select name="horarios[${dia}][${index}][ubicacion_id]" class="form-input-premium ubicacion-select">
                    ${ubicacionesOptions}
                </select>
            </div>
            <button type="button" class="btn-remove-field" onclick="removeHorario(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    horarioIndices[dia]++;
}

function removeHorario(btn) {
    const container = btn.closest('.schedule-slots');
    btn.closest('.time-slot-row').remove();

    if (container.children.length === 0) {
        container.innerHTML = '<p style="color: var(--pm-gray); text-align: center; padding: 20px 0; margin: 0;"><i class="fas fa-clock me-2"></i>Sin horarios configurados</p>';
    }
}

// Idiomas
document.getElementById('idiomaInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const value = this.value.trim();
        if (value) {
            const container = document.getElementById('idiomasContainer');
            const tag = document.createElement('div');
            tag.className = 'tag-item';
            tag.innerHTML = `
                <span>${value}</span>
                <input type="hidden" name="idiomas[]" value="${value}">
                <span class="remove-tag" onclick="removeIdioma(this)"><i class="fas fa-times"></i></span>
            `;
            container.insertBefore(tag, this);
            this.value = '';
        }
    }
});

function removeIdioma(btn) {
    btn.closest('.tag-item').remove();
}

// Galería
function removeGaleriaItem(btn) {
    btn.closest('.gallery-item').remove();

    // Verificar si podemos agregar más
    const grid = document.getElementById('galeriaGrid');
    const items = grid.querySelectorAll('.gallery-item').length;
    if (items < 4 && !grid.querySelector('.gallery-upload')) {
        const upload = document.createElement('label');
        upload.className = 'gallery-upload';
        upload.innerHTML = `
            <i class="fas fa-plus"></i>
            <span>Agregar imagen</span>
            <input type="file" name="galeria_imagenes[]" accept="image/*" style="display: none;" onchange="previewGaleria(this)">
        `;
        grid.appendChild(upload);
    }
}

function previewGaleria(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const grid = document.getElementById('galeriaGrid');
            const uploadLabel = input.closest('.gallery-upload');

            const item = document.createElement('div');
            item.className = 'gallery-item';
            item.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <button type="button" class="remove-btn" onclick="removeGaleriaItem(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;

            grid.insertBefore(item, uploadLabel);

            const items = grid.querySelectorAll('.gallery-item').length;
            if (items >= 4) {
                uploadLabel.remove();
            } else {
                // Reset input for next upload
                input.value = '';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Video Reel
function deleteVideoReel() {
    if (confirm('¿Estás seguro de eliminar el video?')) {
        document.getElementById('eliminarVideoReel').value = '1';
        document.getElementById('videoReelPreview').innerHTML = `
            <label class="video-upload-zone" style="margin: 0;">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>Arrastra tu video aquí o haz clic para seleccionar</p>
                <p style="font-size: 0.8rem;">MP4, MOV, WebM - Máximo 50MB</p>
                <input type="file" name="video_reel_file" accept="video/*" style="display: none;" onchange="previewVideoReel(this)">
            </label>
        `;
    }
}

function previewVideoReel(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 50 * 1024 * 1024) {
            alert('El archivo es demasiado grande. Máximo 50MB.');
            return;
        }

        const url = URL.createObjectURL(file);
        const container = input.closest('.video-upload-zone') || document.getElementById('videoUploadZone');
        container.outerHTML = `
            <div class="video-preview-container" id="videoReelPreview">
                <video controls>
                    <source src="${url}" type="${file.type}">
                </video>
            </div>
        `;
    }
}

// Form submit loading
document.getElementById('formMedico').addEventListener('submit', function() {
    document.getElementById('loadingOverlay').classList.add('active');
});
</script>
