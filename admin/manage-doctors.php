<?php
/**
 * Gestión de Médicos - Doctor Frontera (Versión Modificada - Parte 1)
 * Formulario mejorado con nuevos campos
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

ini_set('upload_max_filesize', '60M');      
ini_set('post_max_size', '70M');         
ini_set('max_file_uploads', '10');         
ini_set('memory_limit', '256M');           
ini_set('max_execution_time', '300'); 

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$medicoId = $_GET['id'] ?? $_POST['id'] ?? null;
$message = '';
$messageType = 'info';
$medico = null;
$medicos = [];
$consultorios = [];
$ubicaciones = [];

// Manejar mensajes de redirección
if (isset($_GET['message'])) {
    $message = $_GET['message'];
    $messageType = $_GET['type'] ?? 'info';
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? $action;
    try {
        
        // DEBUG ESPECÍFICO
$debug_file = dirname(__FILE__) . '/galeria_debug.txt';
file_put_contents($debug_file, "=== DEBUG " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);

// Verificar constantes y función
file_put_contents($debug_file, "uploadFile existe: " . (function_exists('uploadFile') ? 'SÍ' : 'NO') . "\n", FILE_APPEND);
file_put_contents($debug_file, "UPLOAD_PATH: " . UPLOAD_PATH . "\n", FILE_APPEND);
file_put_contents($debug_file, "ALLOWED_IMAGE_TYPES: " . print_r(ALLOWED_IMAGE_TYPES, true) . "\n", FILE_APPEND);

// Verificar archivos recibidos
if (isset($_FILES['galeria_imagenes'])) {
    file_put_contents($debug_file, "Archivos galería recibidos: " . print_r($_FILES['galeria_imagenes'], true) . "\n", FILE_APPEND);
}

// Verificar directorio galería
$galeria_dir = UPLOAD_PATH . 'galeria/';
file_put_contents($debug_file, "Directorio galería: $galeria_dir\n", FILE_APPEND);
file_put_contents($debug_file, "Directorio existe: " . (file_exists($galeria_dir) ? 'SÍ' : 'NO') . "\n", FILE_APPEND);
file_put_contents($debug_file, "Directorio escribible: " . (is_writable($galeria_dir) ? 'SÍ' : 'NO') . "\n", FILE_APPEND);
        if ($action === 'create') {
            // Validar y sanitizar datos para crear
            $usuario_id = (int)$_POST['usuario_id'];
            $especialidad_id = (int)$_POST['especialidad_id'];
            $ciudad = sanitize($_POST['ciudad']);
            $ciudad = ($ciudad === '') ? null : $ciudad;
            $estado = sanitize($_POST['estado']);
            $estado = ($estado === '') ? null : $estado;
            $celular_publico = sanitize($_POST['celular_publico']);
            $celular_privado = sanitize($_POST['celular_privado'] ?? '');
            $email_publico = sanitize($_POST['email_publico'] ?? '');
            $sitio_web = sanitize($_POST['sitio_web'] ?? '');
            $linkedin = sanitize($_POST['linkedin'] ?? '');
            $biografia = sanitize($_POST['biografia'] ?? '');
            $facebook = sanitize($_POST['facebook'] ?? '');
            $instagram = sanitize($_POST['instagram'] ?? '');
            $tiktok = sanitize($_POST['tiktok'] ?? '');

            // Educación
            $universidad = sanitize($_POST['universidad']);
            $ano_inicio_universidad = (int)$_POST['ano_inicio_universidad'];
            $ano_fin_universidad = (int)$_POST['ano_fin_universidad'];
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
    
            // Configuración
            $verificado = isset($_POST['verificado']) ? 1 : 0;
            $mostrar_en_inicio = isset($_POST['mostrar_en_inicio']) ? 1 : 0;
    
            // Verificar que el usuario existe Y no tenga perfil médico
            $usuario = $db->selectOne("SELECT nombre, apellido FROM usuarios WHERE id = ?", [$usuario_id]);
            if (!$usuario) {
                throw new Exception('Usuario no encontrado');
            }
    
            $existingProfile = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$usuario_id]);
            if ($existingProfile) {
                throw new Exception('Este usuario ya tiene un perfil médico creado');
            }

            // Procesar arrays
            $idiomas = $_POST['idiomas'] ?? ['Español'];
            $idiomas = array_filter($idiomas, 'strlen');
    
            // Servicios con precios y descripciones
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
    
            // Consultorios
            $consultorios_data = [];
            if (isset($_POST['consultorios'])) {
                foreach ($_POST['consultorios'] as $index => $consultorio) {
                    if (!empty(trim($consultorio))) {
                        $consultorios_data[] = [
                            'nombre' => sanitize($consultorio),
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
            
            // Actualizar especialidades
            $db->execute("DELETE FROM medicos_especialidades WHERE medico_id = ?", [$medicoId]);

            foreach ($especialidades_data as $esp) {
                $db->execute(
                    "INSERT INTO medicos_especialidades (medico_id, especialidad_id, universidad, ano_inicio, ano_fin, cedula, es_principal) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [
                        $medicoId, 
                        $esp['especialidad_id'],
                        $esp['universidad'],
                        $esp['ano_inicio'] > 0 ? $esp['ano_inicio'] : null,
                        $esp['ano_fin'] > 0 ? $esp['ano_fin'] : null,
                        $esp['cedula'],
                        $esp['es_principal']
                    ]
                );
            }

            // Actualizar especialidad_id principal en medicos y medicos_perfiles
            $especialidad_principal = array_filter($especialidades_data, fn($e) => $e['es_principal'] == 1);
            if (!empty($especialidad_principal)) {
                $esp_principal_id = reset($especialidad_principal)['especialidad_id'];
                $especialidad_id = $esp_principal_id; // Actualizar la variable para el UPDATE de medicos
            }

            // Asegurarse de que hay al menos una especialidad principal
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

                    // IMPORTANTE: Solo agregar si TODOS los campos tienen valor
                    if (!empty($nombre) && !empty($institucion) && $ano > 0) {
                        $certificaciones_data[] = [
                            'institucion' => sanitize($institucion),
                            'nombre' => sanitize($nombre),
                            'ano' => $ano
                        ];
                    }
                }
            }

            // DEBUG: Ver qué certificaciones se van a guardar
            error_log("Certificaciones a guardar: " . print_r($certificaciones_data, true));
        
            // Subir foto de perfil
            $foto_perfil = null;
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['foto_perfil'], 'perfiles', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $foto_perfil = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }
    
            // Procesar galería
            $galeria_imagenes = [];
            if (isset($_FILES['galeria_imagenes']) && is_array($_FILES['galeria_imagenes']['tmp_name'])) {
                $uploaded_count = 0;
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
    
            // Procesar video de YouTube
            $video_youtube = sanitize($_POST['video_youtube'] ?? '');

            // Procesar video reel - AHORA COMO ARCHIVO SUBIDO
            $video_reel = null;
            if (isset($_FILES['video_reel_file']) && $_FILES['video_reel_file']['error'] === UPLOAD_ERR_OK) {
                $allowed_video_types = ['mp4', 'mov', 'webm'];
                $upload = uploadFile($_FILES['video_reel_file'], 'videos', $allowed_video_types, 50);
                if ($upload['success']) {
                    $video_reel = $upload['path'];
                } else {
                    error_log("Error subiendo video reel: " . $upload['message']);
                }
            }
            $galeria_json = json_encode($galeria_imagenes);
        
            // Generar slug único
            $slug = generateMedicoSlug($usuario['nombre'], $usuario['apellido'], $db);

            // INICIAR TRANSACCIÓN
            try {
                $db->beginTransaction();
        
                // 1. Insertar en tabla medicos
                $insertMedicoQuery = "INSERT INTO medicos (
                    usuario_id, especialidad_id, cedula_profesional, universidad, 
                    ano_graduacion, biografia, anos_experiencia, consultorio, 
                    telefono_consultorio, precio_consulta, horario, verificado, 
                    mostrar_en_inicio, foto_perfil, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        
                $primer_consultorio = !empty($consultorios_data) ? $consultorios_data[0] : null;
                $primer_servicio = !empty($servicios_data) ? $servicios_data[0] : null;
                
                $medicoParams = [
                    $usuario_id, $especialidad_id, $cedula_general, $universidad,
                    $ano_fin_universidad, $biografia, $anos_experiencia, 
                    $primer_consultorio['nombre'] ?? '',
                    $primer_consultorio['telefono'] ?? '',
                    $primer_servicio['precio'] ?? 0,
                    $primer_consultorio['horario'] ?? '', $verificado,
                    $mostrar_en_inicio, $foto_perfil
                ];
            
                $nuevoMedicoId = $db->execute($insertMedicoQuery, $medicoParams);
        
                // 2. Insertar perfil completo en medicos_perfiles
                $insertPerfilQuery = "INSERT INTO medicos_perfiles (
                    medico_id, slug, cedula_profesional, especialidad_id, biografia, 
                    experiencia_anos, universidad, ano_graduacion, ciudad, estado,
                    celular_publico, celular_privado, email_publico, sitio_web, linkedin,
                    facebook, instagram, tiktok, idiomas_hablados, servicios_ofrecidos, consulta_online, 
                    consulta_presencial, verificado, mostrar_en_inicio, foto_perfil, 
                    perfil_activo, perfil_verificado, fecha_creacion, fecha_actualizacion, activo,
                    universidad_especialidad, ano_inicio_universidad, ano_fin_universidad,
                    ano_inicio_especialidad, ano_fin_especialidad, cedula_especialidad,
                    ano_cofepris, permiso_cofepris, permiso_publicitario_cofepris, ano_permiso_publicitario,  /* AGREGAR AQUÍ */
                    galeria_imagenes, video_youtube, video_reel
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW(), NOW(), 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $perfilParams = [
                    $nuevoMedicoId, $slug, $cedula_general, $especialidad_id, $biografia,
                    $anos_experiencia, $universidad, $ano_fin_universidad, $ciudad, $estado,
                    $celular_publico, $celular_privado, $email_publico, $sitio_web, $linkedin,
                    $facebook, $instagram, $tiktok,
                    json_encode($idiomas), json_encode($servicios_data), $consulta_online,
                    $consulta_presencial, $verificado, $mostrar_en_inicio, $foto_perfil, $verificado,
                    $universidad_especialidad, $ano_inicio_universidad, $ano_fin_universidad,
                    $ano_inicio_especialidad, $ano_fin_especialidad, $cedula_especialidad,
                    $ano_cofepris, $permiso_cofepris, 
                    $permiso_publicitario_cofepris, $ano_permiso_publicitario,  /* AGREGAR AQUÍ */
                    $galeria_json, $video_youtube, $video_reel
                ];
        
                $db->execute($insertPerfilQuery, $perfilParams);
        
                // 3. Insertar consultorios
                foreach ($consultorios_data as $consultorio) {
                    $insertUbicacionQuery = "INSERT INTO medicos_consultorios (
                        medico_id, nombre_consultorio, institucion_id,
                        direccion, telefono, es_principal, activo
                    ) VALUES (?, ?, ?, ?, ?, ?, 1)";
                    
                    $db->execute($insertUbicacionQuery, [
                        $nuevoMedicoId,
                        $consultorio['nombre'],
                        $consultorio['institucion_id'] > 0 ? $consultorio['institucion_id'] : null,
                        $consultorio['direccion'],
                        $consultorio['telefono'],
                        $consultorio['es_principal']
                    ]);
                }
                
                // 4. Insertar especialidades con sus datos
                foreach ($especialidades_data as $esp) {
                    $db->execute(
                        "INSERT INTO medicos_especialidades (medico_id, especialidad_id, universidad, ano_inicio, ano_fin, cedula, es_principal) 
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [
                            $nuevoMedicoId, 
                            $esp['especialidad_id'],
                            $esp['universidad'],
                            $esp['ano_inicio'] > 0 ? $esp['ano_inicio'] : null,
                            $esp['ano_fin'] > 0 ? $esp['ano_fin'] : null,
                            $esp['cedula'],
                            $esp['es_principal']
                        ]
                    );
                }

                // 5. Insertar certificaciones
                foreach ($certificaciones_data as $cert) {
                    $db->execute(
                        "INSERT INTO medicos_certificaciones (medico_id, institucion, nombre_certificacion, ano_obtencion) VALUES (?, ?, ?, ?)",
                        [$nuevoMedicoId, $cert['institucion'], $cert['nombre'], $cert['ano']]
                    );
                }
                
                // 6. Guardar horarios (AGREGAR AQUÍ)
                if (isset($_POST['horarios_submitted'])) {
                    if (isset($_POST['horarios']) && is_array($_POST['horarios'])) {
                        foreach ($_POST['horarios'] as $dia_semana => $franjas) {
                            if (!is_array($franjas)) continue;

                            foreach ($franjas as $franja) {
                                if (empty($franja['hora_inicio']) || empty($franja['hora_fin'])) continue;
    
                                $ubicacion_id = !empty($franja['ubicacion_id']) ? (int)$franja['ubicacion_id'] : null;
                                $duracion_cita = !empty($franja['duracion_cita']) ? (int)$franja['duracion_cita'] : 30;
    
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
                    }
                }

                $db->commit();
                
                // Sincronizar teléfono y foto en tabla usuarios
                $db->execute(
                    "UPDATE usuarios SET telefono = ?, foto_perfil = ? WHERE id = ?",
                    [$celular_publico, $foto_perfil, $usuario_id]
                );
        
                $message = 'Médico y perfil creados exitosamente';
                $messageType = 'success';
                $action = 'list';
        
            } catch (Exception $e) {
            // Verificar si hay una transacción activa antes de hacer rollback
            try {
                $db->rollback();
            } catch (Exception $rollbackError) {
                // Si falla el rollback, solo registrar el error
                error_log("Error en rollback: " . $rollbackError->getMessage());
            }
    
            // Log detallado del error
            error_log("Error creando médico: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
    
            $message = 'Error al crear el médico: ' . $e->getMessage();
            $messageType = 'error';
        }
    
        } elseif ($action === 'edit' && $medicoId) {
            // DEBUG: Crear archivo de log
            $debug_video_file = dirname(__FILE__) . '/video_debug.txt';
            file_put_contents($debug_video_file, "=== DEBUG VIDEO " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);
    
            // Debug de FILES
            file_put_contents($debug_video_file, "FILES recibidos:\n" . print_r($_FILES, true) . "\n", FILE_APPEND);
    
            // Debug de POST relacionado con video
            file_put_contents($debug_video_file, "POST eliminar_video_reel: " . (isset($_POST['eliminar_video_reel']) ? 'YES' : 'NO') . "\n", FILE_APPEND);
       try {
           // DEBUG ESPECÍFICO PARA GALERÍA
            $galeria_debug_file = dirname(__FILE__) . '/galeria_debug.txt';
            file_put_contents($galeria_debug_file, "=== NUEVO DEBUG GALERÍA ===\n" . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

            // Debug de $_FILES
            file_put_contents($galeria_debug_file, "FILES recibidos:\n" . print_r($_FILES, true) . "\n", FILE_APPEND);

            // Debug de $_POST galería
            file_put_contents($galeria_debug_file, "POST galeria_existentes:\n" . print_r($_POST['galeria_existentes'] ?? 'NO SET', true) . "\n", FILE_APPEND);

            // Verificar si la carpeta galería existe
            $galeria_path = UPLOAD_PATH . 'galeria/';
            file_put_contents($galeria_debug_file, "Carpeta galería: $galeria_path\n", FILE_APPEND);
            file_put_contents($galeria_debug_file, "Carpeta existe: " . (file_exists($galeria_path) ? 'SÍ' : 'NO') . "\n", FILE_APPEND);
            file_put_contents($galeria_debug_file, "Carpeta escribible: " . (is_writable($galeria_path) ? 'SÍ' : 'NO') . "\n", FILE_APPEND);

            // Debug de constantes
            file_put_contents($galeria_debug_file, "UPLOAD_PATH: " . (defined('UPLOAD_PATH') ? UPLOAD_PATH : 'NO DEFINIDO') . "\n", FILE_APPEND);
            file_put_contents($galeria_debug_file, "ALLOWED_IMAGE_TYPES: " . (defined('ALLOWED_IMAGE_TYPES') ? print_r(ALLOWED_IMAGE_TYPES, true) : 'NO DEFINIDO') . "\n", FILE_APPEND);

            // Crear archivo de debug más detallado
            $debug_file = dirname(__FILE__) . '/consultorio_debug.txt';
        
            // Validar datos básicos
            if (empty($_POST['especialidad_id']) || empty($_POST['ciudad']) || empty($_POST['estado'])) {
                throw new Exception('Datos requeridos faltantes');
            }
        
            file_put_contents($debug_file, "PASO 1: Validación básica OK\n", FILE_APPEND);
        
            // Procesar todos los campos básicos
            $especialidad_id = (int)$_POST['especialidad_id'];
            // Procesar especialidades adicionales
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
            $ciudad = trim($_POST['ciudad']);
            $ciudad = ($ciudad === '') ? null : $ciudad;
            $estado = trim($_POST['estado']);
            $estado = ($estado === '') ? null : $estado;
            $celular_publico = trim($_POST['celular_publico'] ?? '');
            $celular_privado = trim($_POST['celular_privado'] ?? '');
            $email_publico = trim($_POST['email_publico'] ?? '');
            $sitio_web = trim($_POST['sitio_web'] ?? '');
            $linkedin = trim($_POST['linkedin'] ?? '');
            $biografia = trim($_POST['biografia'] ?? '');
            $facebook = trim($_POST['facebook'] ?? '');
            $instagram = trim($_POST['instagram'] ?? '');
            $tiktok = trim($_POST['tiktok'] ?? '');
            $verificado = isset($_POST['verificado']) ? 1 : 0;
            $mostrar_en_inicio = isset($_POST['mostrar_en_inicio']) ? 1 : 0;
            $consulta_online = isset($_POST['consulta_online']) ? 1 : 0;
            $consulta_presencial = isset($_POST['consulta_presencial']) ? 1 : 0;
        
            $universidad = trim($_POST['universidad'] ?? '');
            $ano_inicio_universidad = (int)($_POST['ano_inicio_universidad'] ?? 0);
            $ano_fin_universidad = (int)($_POST['ano_fin_universidad'] ?? 0);
            $cedula_profesional = trim($_POST['cedula_general'] ?? '');
            $universidad_especialidad = trim($_POST['universidad_especialidad'] ?? '');
            $ano_inicio_especialidad = (int)($_POST['ano_inicio_especialidad'] ?? 0);
            $ano_fin_especialidad = (int)($_POST['ano_fin_especialidad'] ?? 0);
            $cedula_especialidad = trim($_POST['cedula_especialidad'] ?? '');
            $ano_cofepris = (int)($_POST['ano_cofepris'] ?? 0);
            $permiso_cofepris = trim($_POST['permiso_cofepris'] ?? '');
            $experiencia_anos = (int)($_POST['anos_experiencia'] ?? 0);
            
            $permiso_publicitario_cofepris = trim($_POST['permiso_publicitario_cofepris'] ?? '');
            $ano_permiso_publicitario = (int)($_POST['ano_permiso_publicitario'] ?? 0);
            
            // Verificar si se subió una nueva foto
            $foto_perfil_nueva = null;
            $actualizar_foto = false;

            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['foto_perfil'], 'perfiles', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $foto_perfil_nueva = $upload['path'];
                    $actualizar_foto = true;
        
                    // Obtener la foto actual de medicos_perfiles para eliminarla después
                    $foto_actual = $db->selectOne("SELECT foto_perfil FROM medicos_perfiles WHERE medico_id = ?", [$medicoId]);
                    
                    // Si no hay foto en medicos_perfiles, verificar en medicos
                    if (empty($foto_actual['foto_perfil'])) {
                        $foto_medico = $db->selectOne("SELECT foto_perfil FROM medicos WHERE id = ?", [$medicoId]);
                        if (!empty($foto_medico['foto_perfil'])) {
                            $foto_actual = $foto_medico;
                        }
                    }
                } else {
                    throw new Exception($upload['message']);
                }
            }
        
            file_put_contents($debug_file, "PASO 2: Variables básicas procesadas\n", FILE_APPEND);
            
            // Procesar especialidades adicionales
            $especialidades_adicionales = [];
            if (isset($_POST['especialidades_adicionales']) && is_array($_POST['especialidades_adicionales'])) {
                foreach ($_POST['especialidades_adicionales'] as $esp_id) {
                    $esp_id = (int)$esp_id;
                    if ($esp_id > 0 && $esp_id != $especialidad_id) {
                        $especialidades_adicionales[] = $esp_id;
                    }
                }
            }

            // Procesar certificaciones
            $certificaciones_data = [];
            if (isset($_POST['cert_nombres']) && is_array($_POST['cert_nombres'])) {
                foreach ($_POST['cert_nombres'] as $index => $nombre) {
                    $nombre = trim($nombre);
                    $institucion = trim($_POST['cert_instituciones'][$index] ?? '');
                    $ano = (int)($_POST['cert_anos'][$index] ?? 0);
        
                    if (!empty($nombre) && !empty($institucion) && $ano > 0) {
                        $certificaciones_data[] = [
                            'institucion' => sanitize($institucion),
                            'nombre' => sanitize($nombre),
                            'ano' => $ano
                        ];
                    }
                }
            }
        
            // Idiomas
            $idiomas = [];
            if (isset($_POST['idiomas']) && is_array($_POST['idiomas'])) {
                foreach ($_POST['idiomas'] as $idioma) {
                    $idioma = trim($idioma);
                    if (!empty($idioma)) {
                        $idiomas[] = $idioma;
                    }
                }
            }
            if (empty($idiomas)) {
                $idiomas = ['Español'];
            }
            $idiomas_json = json_encode($idiomas);
        
            file_put_contents($debug_file, "PASO 3: Idiomas procesados\n", FILE_APPEND);
        
            // Servicios
            $servicios_data = [];
            if (isset($_POST['servicios']) && is_array($_POST['servicios'])) {
                foreach ($_POST['servicios'] as $index => $servicio) {
                    $servicio = trim($servicio);
                    if (!empty($servicio)) {
                        $servicios_data[] = [
                            'nombre' => $servicio,
                            'precio' => (float)($_POST['servicios_precios'][$index] ?? 0),
                            'descripcion' => trim($_POST['servicios_descripciones'][$index] ?? '')
                        ];
                    }
                }
            }
            $servicios_json = json_encode($servicios_data);
        
            file_put_contents($debug_file, "PASO 4: Servicios procesados\n", FILE_APPEND);
            
            // Procesar video de YouTube
            $video_youtube = trim($_POST['video_youtube'] ?? '');

            // Procesar video reel con DEBUG
            $video_reel_actualizado = false;
            $video_reel_nuevo = null;

            file_put_contents($debug_video_file, "\n--- INICIO PROCESAMIENTO VIDEO REEL ---\n", FILE_APPEND);

            // Obtener video actual
            $video_actual = $db->selectOne("SELECT video_reel FROM medicos_perfiles WHERE medico_id = ?", [$medicoId]);
            $video_reel_nuevo = $video_actual['video_reel'] ?? null;

            file_put_contents($debug_video_file, "Video actual en BD: " . ($video_reel_nuevo ?: 'NULL') . "\n", FILE_APPEND);

            // Verificar si se eliminó el video
            if (isset($_POST['eliminar_video_reel']) && $_POST['eliminar_video_reel']) {
                file_put_contents($debug_video_file, "ACCIÓN: Eliminar video marcado\n", FILE_APPEND);
    
                if ($video_actual && $video_actual['video_reel']) {
                    $ruta_completa = UPLOAD_PATH . $video_actual['video_reel'];
                    file_put_contents($debug_video_file, "Intentando eliminar: $ruta_completa\n", FILE_APPEND);
        
                    if (file_exists($ruta_completa)) {
                        unlink($ruta_completa);
                        file_put_contents($debug_video_file, "Archivo eliminado\n", FILE_APPEND);
                    }
                }
                $video_reel_nuevo = null;
                $video_reel_actualizado = true;
    
                file_put_contents($debug_video_file, "Video establecido a NULL\n", FILE_APPEND);
            }
            // Verificar si se subió un nuevo video
            elseif (isset($_FILES['video_reel_file']) && $_FILES['video_reel_file']['error'] === UPLOAD_ERR_OK) {
                file_put_contents($debug_video_file, "ACCIÓN: Nuevo video detectado\n", FILE_APPEND);
                file_put_contents($debug_video_file, "Nombre archivo: " . $_FILES['video_reel_file']['name'] . "\n", FILE_APPEND);
                file_put_contents($debug_video_file, "Tamaño: " . $_FILES['video_reel_file']['size'] . " bytes\n", FILE_APPEND);
                file_put_contents($debug_video_file, "Tipo: " . $_FILES['video_reel_file']['type'] . "\n", FILE_APPEND);
    
                $allowed_video_types = ['mp4', 'mov', 'webm'];
                $upload = uploadFile($_FILES['video_reel_file'], 'videos', $allowed_video_types, 50);
    
                file_put_contents($debug_video_file, "Resultado upload: " . ($upload['success'] ? 'SUCCESS' : 'FAILED') . "\n", FILE_APPEND);
                file_put_contents($debug_video_file, "Mensaje upload: " . ($upload['message'] ?? 'N/A') . "\n", FILE_APPEND);
    
                if ($upload['success']) {
                    file_put_contents($debug_video_file, "Nueva ruta video: " . $upload['path'] . "\n", FILE_APPEND);
        
                    // Eliminar video anterior si existe
                    if ($video_actual && $video_actual['video_reel']) {
                        $ruta_completa = UPLOAD_PATH . $video_actual['video_reel'];
                        if (file_exists($ruta_completa)) {
                            unlink($ruta_completa);
                            file_put_contents($debug_video_file, "Video anterior eliminado\n", FILE_APPEND);
                        }
                    }
                    $video_reel_nuevo = $upload['path'];
                    $video_reel_actualizado = true;
                } else {
                    file_put_contents($debug_video_file, "ERROR EN UPLOAD: " . ($upload['message'] ?? 'desconocido') . "\n", FILE_APPEND);
                }
            } else {
                file_put_contents($debug_video_file, "ACCIÓN: Mantener video actual (sin cambios)\n", FILE_APPEND);
    
                // Debug del error de FILES si existe
                if (isset($_FILES['video_reel_file'])) {
                    file_put_contents($debug_video_file, "Error FILES: " . $_FILES['video_reel_file']['error'] . "\n", FILE_APPEND);
                }
            }

            file_put_contents($debug_video_file, "Video final a guardar: " . ($video_reel_nuevo ?: 'NULL') . "\n", FILE_APPEND);
            file_put_contents($debug_video_file, "video_reel_actualizado: " . ($video_reel_actualizado ? 'TRUE' : 'FALSE') . "\n", FILE_APPEND);
            file_put_contents($debug_video_file, "--- FIN PROCESAMIENTO VIDEO REEL ---\n\n", FILE_APPEND);
            
            // Procesar galería de imágenes
            $galeria_imagenes = [];

            // Mantener imágenes existentes que no se eliminaron
            if (isset($_POST['galeria_existentes']) && is_array($_POST['galeria_existentes'])) {
                $galeria_imagenes = array_filter($_POST['galeria_existentes'], function($img) {
                    return !empty(trim($img));
                });
            }

            file_put_contents($debug_file, "GALERIA: Imágenes existentes mantenidas: " . count($galeria_imagenes) . "\n", FILE_APPEND);

            // Agregar nuevas imágenes
            if (isset($_FILES['galeria_imagenes']) && is_array($_FILES['galeria_imagenes']['tmp_name'])) {
                $uploaded_count = count($galeria_imagenes);
                $file_count = count($_FILES['galeria_imagenes']['tmp_name']);
        
                file_put_contents($debug_file, "GALERIA: Intentando subir $file_count nuevas imágenes\n", FILE_APPEND);
    
                for ($i = 0; $i < $file_count && $uploaded_count < 4; $i++) {
                    if ($_FILES['galeria_imagenes']['error'][$i] === UPLOAD_ERR_OK && 
                        !empty($_FILES['galeria_imagenes']['tmp_name'][$i])) {
            
                        file_put_contents($debug_file, "GALERIA: Procesando imagen $i: " . $_FILES['galeria_imagenes']['name'][$i] . "\n", FILE_APPEND);
            
                        // Crear un array que simule la estructura de un archivo único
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
                            file_put_contents($debug_file, "GALERIA: Imagen subida exitosamente: " . $upload['path'] . "\n", FILE_APPEND);
                        } else {
                            file_put_contents($debug_file, "GALERIA: Error subiendo imagen: " . $upload['message'] . "\n", FILE_APPEND);
                        }
                    } else {
                        file_put_contents($debug_file, "GALERIA: Imagen $i saltada - Error: " . $_FILES['galeria_imagenes']['error'][$i] . "\n", FILE_APPEND);
                    }
                }
            }

            $galeria_json = json_encode($galeria_imagenes);
            file_put_contents($debug_file, "GALERIA: JSON final: $galeria_json\n", FILE_APPEND);
        
            // PROCESAR CONSULTORIOS - VERSIÓN SIMPLE
            $consultorios_data = [];
            $consultorios_count = 0;
        
            if (isset($_POST['consultorios']) && is_array($_POST['consultorios'])) {
                file_put_contents($debug_file, "PASO 5: Entrando a procesar consultorios\n", FILE_APPEND);
            
                foreach ($_POST['consultorios'] as $index => $consultorio_nombre) {
                    $consultorio_nombre = trim($consultorio_nombre);
                    if (!empty($consultorio_nombre)) {
                        $consultorio_temp = [
                            'nombre' => $consultorio_nombre,
                            'direccion' => isset($_POST['consultorios_direcciones'][$index]) ? trim($_POST['consultorios_direcciones'][$index]) : '',
                            'telefono' => isset($_POST['consultorios_telefonos'][$index]) ? trim($_POST['consultorios_telefonos'][$index]) : '',
                            'es_principal' => ($index == 0) ? 1 : 0
                        ];
                    
                        $consultorios_data[] = $consultorio_temp;
                        $consultorios_count++;
                    
                        file_put_contents($debug_file, "Consultorio $index procesado: {$consultorio_nombre}\n", FILE_APPEND);
                    }
                }
            }
        
            file_put_contents($debug_file, "PASO 6: Consultorios procesados. Total: $consultorios_count\n", FILE_APPEND);
            
            // Actualizar especialidades
            $db->execute("DELETE FROM medicos_especialidades WHERE medico_id = ?", [$medicoId]);

            // Insertar principal
            $db->execute(
                "INSERT INTO medicos_especialidades (medico_id, especialidad_id, es_principal) VALUES (?, ?, 1)",
                [$medicoId, $especialidad_id]
            );

            // Insertar adicionales
            foreach ($especialidades_adicionales as $esp_id) {
                $db->execute(
                    "INSERT INTO medicos_especialidades (medico_id, especialidad_id, es_principal) VALUES (?, ?, 0)",
                    [$medicoId, $esp_id]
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
        
            // Verificar si el médico ya tiene registro en medicos_perfiles
            $perfilExiste = $db->selectOne("SELECT id FROM medicos_perfiles WHERE medico_id = ?", [$medicoId]);

            // Si NO tiene perfil, crear uno nuevo (INSERT)
            if (!$perfilExiste) {
                // Obtener datos del usuario para generar slug
                $datosUsuario = $db->selectOne(
                    "SELECT u.nombre, u.apellido FROM usuarios u JOIN medicos m ON u.id = m.usuario_id WHERE m.id = ?",
                    [$medicoId]
                );

                // Generar slug único
                $slug = generateSlug($datosUsuario['nombre'] . ' ' . $datosUsuario['apellido']);

                $insertQuery = "INSERT INTO medicos_perfiles (
                    medico_id, especialidad_id, ciudad, estado, celular_publico, celular_privado,
                    email_publico, sitio_web, linkedin, facebook, instagram, tiktok,
                    biografia, verificado, mostrar_en_inicio, consulta_online, consulta_presencial,
                    universidad, ano_inicio_universidad, ano_fin_universidad, ano_graduacion,
                    cedula_profesional, universidad_especialidad, ano_inicio_especialidad,
                    ano_fin_especialidad, cedula_especialidad, ano_cofepris, permiso_cofepris,
                    experiencia_anos, permiso_publicitario_cofepris, ano_permiso_publicitario,
                    idiomas_hablados, servicios_ofrecidos, foto_perfil, galeria_imagenes,
                    video_youtube, video_reel, slug, fecha_creacion, fecha_actualizacion
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

                $params = [
                    $medicoId, $especialidad_id, $ciudad, $estado, $celular_publico, $celular_privado,
                    $email_publico, $sitio_web, $linkedin, $facebook, $instagram, $tiktok,
                    $biografia, $verificado, $mostrar_en_inicio, $consulta_online, $consulta_presencial,
                    $universidad, $ano_inicio_universidad, $ano_fin_universidad, $ano_fin_universidad,
                    $cedula_profesional, $universidad_especialidad, $ano_inicio_especialidad,
                    $ano_fin_especialidad, $cedula_especialidad, $ano_cofepris, $permiso_cofepris,
                    $experiencia_anos, $permiso_publicitario_cofepris, $ano_permiso_publicitario,
                    $idiomas_json, $servicios_json, $foto_perfil_nueva, $galeria_json,
                    $video_youtube, $video_reel_nuevo, $slug
                ];

                $db->execute($insertQuery, $params);
            }
            // Si ya tiene perfil, actualizarlo (UPDATE)
            elseif ($actualizar_foto) {
                $updateQuery = "UPDATE medicos_perfiles SET 
                    especialidad_id = ?, ciudad = ?, estado = ?, celular_publico = ?,
                    celular_privado = ?, email_publico = ?, sitio_web = ?, linkedin = ?,
                    facebook = ?, instagram = ?, tiktok = ?,
                    biografia = ?, verificado = ?, mostrar_en_inicio = ?, consulta_online = ?,
                    consulta_presencial = ?, universidad = ?, ano_inicio_universidad = ?,
                    ano_fin_universidad = ?, ano_graduacion = ?, cedula_profesional = ?,
                    universidad_especialidad = ?, ano_inicio_especialidad = ?,
                    ano_fin_especialidad = ?, cedula_especialidad = ?, ano_cofepris = ?,
                    permiso_cofepris = ?, experiencia_anos = ?, permiso_publicitario_cofepris = ?,
                    ano_permiso_publicitario = ?,idiomas_hablados = ?,
                    servicios_ofrecidos = ?, foto_perfil = ?, galeria_imagenes = ?, 
                    video_youtube = ?, video_reel = ?,
                    fecha_actualizacion = NOW() 
                    WHERE medico_id = ?";

                $params = [
                    $especialidad_id, $ciudad, $estado, $celular_publico, $celular_privado,
                    $email_publico, $sitio_web, $linkedin,
                    $facebook, $instagram, $tiktok,
                    $biografia, $verificado,
                    $mostrar_en_inicio, $consulta_online, $consulta_presencial,
                    $universidad, $ano_inicio_universidad, $ano_fin_universidad, $ano_fin_universidad,
                    $cedula_profesional, $universidad_especialidad, $ano_inicio_especialidad,
                    $ano_fin_especialidad, $cedula_especialidad, $ano_cofepris,
                    $permiso_cofepris, $experiencia_anos, 
                    $permiso_publicitario_cofepris, $ano_permiso_publicitario,
                    $idiomas_json, $servicios_json,
                    $foto_perfil_nueva, $galeria_json, $video_youtube, $video_reel_nuevo, $medicoId
                ];
            } else {
                // VERSIÓN SIN FOTO
                $updateQuery = "UPDATE medicos_perfiles SET 
                    especialidad_id = ?, ciudad = ?, estado = ?, celular_publico = ?,
                    celular_privado = ?, email_publico = ?, sitio_web = ?, linkedin = ?,
                    facebook = ?, instagram = ?, tiktok = ?,
                    biografia = ?, verificado = ?, mostrar_en_inicio = ?, consulta_online = ?,
                    consulta_presencial = ?, universidad = ?, ano_inicio_universidad = ?,
                    ano_fin_universidad = ?, ano_graduacion = ?, cedula_profesional = ?,
                    universidad_especialidad = ?, ano_inicio_especialidad = ?,
                    ano_fin_especialidad = ?, cedula_especialidad = ?, ano_cofepris = ?,
                    permiso_cofepris = ?, experiencia_anos = ?, permiso_publicitario_cofepris = ?,
                    ano_permiso_publicitario = ?,idiomas_hablados = ?,
                    servicios_ofrecidos = ?, galeria_imagenes = ?, 
                    video_youtube = ?, video_reel = ?,
                    fecha_actualizacion = NOW() 
                    WHERE medico_id = ?";
    
                $params = [
                    $especialidad_id, $ciudad, $estado, $celular_publico, $celular_privado,
                    $email_publico, $sitio_web, $linkedin,
                    $facebook, $instagram, $tiktok,
                    $biografia, $verificado,
                    $mostrar_en_inicio, $consulta_online, $consulta_presencial,
                    $universidad, $ano_inicio_universidad, $ano_fin_universidad, $ano_fin_universidad,
                    $cedula_profesional, $universidad_especialidad, $ano_inicio_especialidad,
                    $ano_fin_especialidad, $cedula_especialidad, $ano_cofepris,
                    $permiso_cofepris, $experiencia_anos, 
                    $permiso_publicitario_cofepris, $ano_permiso_publicitario,
                    $idiomas_json, $servicios_json,
                    $galeria_json, $video_youtube, $video_reel_nuevo, $medicoId
                ];
            }
            
            // Obtener usuario_id del médico
            $medico_usuario = $db->selectOne(
                "SELECT usuario_id FROM medicos WHERE id = ?",
                [$medicoId]
            );

            if ($medico_usuario) {
                // Sincronizar teléfono público con tabla usuarios
                $db->execute(
                    "UPDATE usuarios SET telefono = ? WHERE id = ?",
                    [$celular_publico, $medico_usuario['usuario_id']]
                );
    
                // Sincronizar foto de perfil si se actualizó
                if ($actualizar_foto) {
                    $db->execute(
                        "UPDATE usuarios SET foto_perfil = ? WHERE id = ?",
                        [$foto_perfil_nueva, $medico_usuario['usuario_id']]
                    );
                }
            }
        
            file_put_contents($debug_video_file, "=== EJECUTANDO UPDATE ===\n", FILE_APPEND);
            file_put_contents($debug_video_file, "Query incluye video_reel: " . (strpos($updateQuery, 'video_reel') !== false ? 'SI' : 'NO') . "\n", FILE_APPEND);
            file_put_contents($debug_video_file, "Valor en params para video_reel: " . print_r(array_slice($params, -2, 1), true) . "\n", FILE_APPEND);

            $db->execute($updateQuery, $params);

            file_put_contents($debug_video_file, "UPDATE ejecutado exitosamente\n", FILE_APPEND);
        
            // Update medicos
            $precio_consulta = !empty($servicios_data) ? $servicios_data[0]['precio'] : 0;
            $primer_consultorio_nombre = !empty($consultorios_data) ? $consultorios_data[0]['nombre'] : '';
        
            // *** TAMBIÉN ACTUALIZAR LA TABLA MEDICOS CON LA FOTO ***
        if ($actualizar_foto) {
            $updateMedicoQuery = "UPDATE medicos SET 
                especialidad_id = ?, cedula_profesional = ?, universidad = ?, 
                ano_graduacion = ?, biografia = ?, anos_experiencia = ?, 
                verificado = ?, mostrar_en_inicio = ?, precio_consulta = ?,
                consultorio = ?, foto_perfil = ?, updated_at = NOW()
                WHERE id = ?";
            
            $medicoParams = [
                $especialidad_id, $cedula_profesional, $universidad, $ano_fin_universidad,
                $biografia, $experiencia_anos, $verificado, $mostrar_en_inicio, 
                $precio_consulta, $primer_consultorio_nombre, $foto_perfil_nueva, $medicoId
            ];
        } else {
            $updateMedicoQuery = "UPDATE medicos SET 
                especialidad_id = ?, cedula_profesional = ?, universidad = ?, 
                ano_graduacion = ?, biografia = ?, anos_experiencia = ?, 
                verificado = ?, mostrar_en_inicio = ?, precio_consulta = ?,
                consultorio = ?, updated_at = NOW()
                WHERE id = ?";
            
            $medicoParams = [
                $especialidad_id, $cedula_profesional, $universidad, $ano_fin_universidad,
                $biografia, $experiencia_anos, $verificado, $mostrar_en_inicio, 
                $precio_consulta, $primer_consultorio_nombre, $medicoId
            ];
        }
        
            $db->execute($updateMedicoQuery, $medicoParams);
            file_put_contents($debug_file, "PASO 8: Update medicos OK\n", FILE_APPEND);
            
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

            file_put_contents($debug_file, "PASO 8.5: Especialidades actualizadas\n", FILE_APPEND);
            
            // *** ELIMINAR LA FOTO ANTERIOR SI SE SUBIÓ UNA NUEVA ***
            if ($actualizar_foto && isset($foto_actual) && $foto_actual['foto_perfil'] && file_exists(UPLOAD_PATH . $foto_actual['foto_perfil'])) {
                unlink(UPLOAD_PATH . $foto_actual['foto_perfil']);
                file_put_contents($debug_file, "FOTO: Foto anterior eliminada: " . $foto_actual['foto_perfil'] . "\n", FILE_APPEND);
            }
        
            // AHORA PROBAR INSERCIÓN DE CONSULTORIOS (SIN TRANSACCIÓN)
            if (!empty($consultorios_data)) {
                file_put_contents($debug_file, "PASO 9: Iniciando inserción de consultorios\n", FILE_APPEND);
            
                // Eliminar existentes
                $db->execute("DELETE FROM medicos_consultorios WHERE medico_id = ?", [$medicoId]);
                file_put_contents($debug_file, "PASO 10: Consultorios existentes eliminados\n", FILE_APPEND);
            
                // Insertar uno por uno
                foreach ($consultorios_data as $i => $consultorio) {
                    file_put_contents($debug_file, "Insertando consultorio $i: {$consultorio['nombre']}\n", FILE_APPEND);
    
                    $insertQuery = "INSERT INTO medicos_consultorios (
                        medico_id, nombre_consultorio, institucion_id,
                        direccion, telefono, es_principal, activo
                    ) VALUES (?, ?, ?, ?, ?, ?, 1)";
    
                    $insertParams = [
                        $medicoId,
                        $consultorio['nombre'],
                        isset($consultorio['institucion_id']) && $consultorio['institucion_id'] > 0 ? $consultorio['institucion_id'] : null,
                        $consultorio['direccion'],
                        $consultorio['telefono'],
                        $consultorio['es_principal']
                    ];
    
                    $db->execute($insertQuery, $insertParams);
                    file_put_contents($debug_file, "Consultorio $i insertado OK\n", FILE_APPEND);
                }
            }
            
            // Actualizar horarios
            if (isset($_POST['horarios_submitted'])) {
                file_put_contents($debug_file, "PASO 11: Actualizando horarios\n", FILE_APPEND);
    
                // Eliminar horarios existentes
                $db->execute("DELETE FROM medicos_horarios WHERE medico_id = ?", [$medicoId]);
    
                // Insertar nuevos horarios
                if (isset($_POST['horarios']) && is_array($_POST['horarios'])) {
                    foreach ($_POST['horarios'] as $dia_semana => $franjas) {
                        if (!is_array($franjas)) continue;
            
                        foreach ($franjas as $franja) {
                            if (empty($franja['hora_inicio']) || empty($franja['hora_fin'])) continue;
                
                            $ubicacion_id = !empty($franja['ubicacion_id']) ? (int)$franja['ubicacion_id'] : null;
                
                            $db->execute(
                                "INSERT INTO medicos_horarios (medico_id, ubicacion_id, dia_semana, hora_inicio, hora_fin, activo) 
                                 VALUES (?, ?, ?, ?, ?, 1)",
                                [
                                    $medicoId,
                                    $ubicacion_id,
                                    (int)$dia_semana,
                                    $franja['hora_inicio'] . ':00',
                                    $franja['hora_fin'] . ':00'
                                ]
                            );
                        }
                    }
                    file_put_contents($debug_file, "PASO 12: Horarios actualizados\n", FILE_APPEND);
                }
            }
        
            file_put_contents($debug_file, "PASO FINAL: TODO EXITOSO\n", FILE_APPEND);
        
            $message = "Médico actualizado exitosamente con $consultorios_count consultorio(s)";
            $messageType = 'success';   
        
        } catch (Exception $e) {
            $debug_file = dirname(__FILE__) . '/consultorio_debug.txt';
            file_put_contents($debug_file, "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
            file_put_contents($debug_file, "ERROR TRACE: " . $e->getTraceAsString() . "\n", FILE_APPEND);
            $message = 'Error al actualizar: ' . $e->getMessage();
            $messageType = 'error';
        }
            
        } elseif ($action === 'delete' && $medicoId) {
        // Verificar que el médico existe
        $medicoExistente = $db->selectOne("SELECT foto_perfil FROM medicos WHERE id = ?", [$medicoId]);
        if (!$medicoExistente) {
            throw new Exception('Médico no encontrado');
        }

        // Iniciar transacción
        $db->beginTransaction();

        // Eliminar registros relacionados
        $db->execute("DELETE FROM medicos_consultorios WHERE medico_id = ?", [$medicoId]);
        $db->execute("DELETE FROM medicos_perfiles WHERE medico_id = ?", [$medicoId]);
    
        // Eliminar foto si existe
        if ($medicoExistente['foto_perfil'] && file_exists(UPLOAD_PATH . $medicoExistente['foto_perfil'])) {
            unlink(UPLOAD_PATH . $medicoExistente['foto_perfil']);
        }
    
        // Eliminar médico
        $db->execute("DELETE FROM medicos WHERE id = ?", [$medicoId]);

        $db->commit();
    
        $message = 'Médico eliminado exitosamente';
        $messageType = 'success';
        $action = 'list';
            
        }
        
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener datos según la acción
if ($action === 'list') {
    $page = $_GET['page'] ?? 1;
    $perPage = 12;
    $offset = ($page - 1) * $perPage;
    
    $filtroEspecialidad = $_GET['especialidad'] ?? '';
    $filtroVerificado = $_GET['verificado'] ?? '';
    $filtroDestacado = $_GET['destacado'] ?? '';
    $busqueda = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if ($filtroEspecialidad) {
        $whereConditions[] = "mp.especialidad_id = ?";
        $params[] = $filtroEspecialidad;
    }

    if ($filtroVerificado !== '') {
        $whereConditions[] = "mp.verificado = ?";
        $params[] = (int)$filtroVerificado;
    }

    if ($filtroDestacado !== '') {
        $whereConditions[] = "mp.mostrar_en_inicio = ?";
        $params[] = (int)$filtroDestacado;
    }

    if ($busqueda) {
        $whereConditions[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR mp.cedula_profesional LIKE ? OR mp.ciudad LIKE ? OR mp.estado LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // CONSULTA PRINCIPAL desde medicos_perfiles (versión original)
    $medicos = $db->select(
        "SELECT mp.*, u.nombre, u.apellido, u.email, u.activo as usuario_activo,
                e.nombre as especialidad_nombre, mp.medico_id as id
         FROM medicos_perfiles mp
         JOIN medicos m ON mp.medico_id = m.id
         JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN especialidades e ON mp.especialidad_id = e.id
         $whereClause
         ORDER BY mp.fecha_creacion DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );

    // Agregar campo perfil_incompleto a cada médico
    foreach ($medicos as &$medico) {
        $medico['perfil_incompleto'] = (empty($medico['cedula_profesional']) || empty($medico['especialidad_id'])) ? 1 : 0;
    }
    unset($medico);

    // Si estamos en la primera página y no hay filtros, agregar médicos sin perfil completo
    if ($page == 1 && empty($filtroEspecialidad) && $filtroVerificado === '' && $filtroDestacado === '' && empty($busqueda)) {
        $medicosIncompletos = $db->select(
            "SELECT
                m.id,
                m.usuario_id,
                m.cedula_profesional,
                m.especialidad_id,
                NULL as universidad,
                NULL as anos_experiencia,
                NULL as biografia,
                NULL as ciudad,
                NULL as estado,
                NULL as costo_consulta,
                30 as duracion_consulta,
                NULL as foto_perfil,
                0 as verificado,
                0 as mostrar_en_inicio,
                NOW() as fecha_creacion,
                NULL as slug,
                NULL as video_reel,
                NULL as whatsapp,
                NULL as facebook,
                NULL as instagram,
                NULL as telefono_publico,
                u.nombre,
                u.apellido,
                u.email,
                u.activo as usuario_activo,
                e.nombre as especialidad_nombre,
                1 as perfil_incompleto
             FROM medicos m
             JOIN usuarios u ON m.usuario_id = u.id
             LEFT JOIN especialidades e ON m.especialidad_id = e.id
             WHERE m.id NOT IN (SELECT medico_id FROM medicos_perfiles)
             ORDER BY m.id DESC
             LIMIT 20"
        );

        // Combinar: primero incompletos, luego completos
        $medicos = array_merge($medicosIncompletos, $medicos);

        // Limitar al tamaño de página
        $medicos = array_slice($medicos, 0, $perPage);
    }

    // Contar total para paginación
    $totalMedicos = $db->selectOne(
        "SELECT COUNT(*) as total FROM medicos_perfiles mp
         JOIN medicos m ON mp.medico_id = m.id
         JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN especialidades e ON mp.especialidad_id = e.id
         $whereClause",
        $params
    )['total'];

    // Agregar médicos sin perfil al conteo
    $medicossinPerfil = $db->selectOne(
        "SELECT COUNT(*) as total FROM medicos m
         WHERE m.id NOT IN (SELECT medico_id FROM medicos_perfiles)"
    )['total'];

    $totalMedicos += $medicossinPerfil;
    
    $totalPages = ceil($totalMedicos / $perPage);
    
} elseif (($action === 'edit' || $action === 'view') && $medicoId) {
    try {
    // CONSULTA INDIVIDUAL - Primero intentar desde medicos_perfiles
    $medico = $db->selectOne(
        "SELECT mp.*, u.nombre, u.apellido, u.email, u.rol_id,
                e.nombre as especialidad_nombre, mp.medico_id as id
         FROM medicos_perfiles mp
         JOIN medicos m ON mp.medico_id = m.id
         JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN especialidades e ON mp.especialidad_id = e.id
         WHERE mp.medico_id = ?",
        [$medicoId]
    );

    // Si no existe en medicos_perfiles, buscar en medicos (perfil incompleto)
    if (!$medico) {
        $medico = $db->selectOne(
            "SELECT
                m.id,
                m.usuario_id,
                m.cedula_profesional,
                m.especialidad_id,
                NULL as universidad,
                NULL as anos_experiencia,
                NULL as biografia,
                NULL as ciudad,
                NULL as estado,
                NULL as costo_consulta,
                30 as duracion_consulta,
                NULL as foto_perfil,
                0 as verificado,
                0 as mostrar_en_inicio,
                NOW() as fecha_creacion,
                NULL as slug,
                NULL as video_reel,
                NULL as whatsapp,
                NULL as facebook,
                NULL as instagram,
                NULL as telefono_publico,
                u.nombre,
                u.apellido,
                u.email,
                u.rol_id,
                e.nombre as especialidad_nombre
             FROM medicos m
             JOIN usuarios u ON m.usuario_id = u.id
             LEFT JOIN especialidades e ON m.especialidad_id = e.id
             WHERE m.id = ?",
            [$medicoId]
        );
    }

    if (!$medico) {
        $message = 'Médico no encontrado';
        $messageType = 'error';
        $action = 'list';
    } else {
        // Obtener consultorios del médico
            try {
        $consultorios = $db->select(
            "SELECT mu.*, i.nombre as institucion_nombre 
                     FROM medicos_consultorios mu
             LEFT JOIN instituciones i ON mu.institucion_id = i.id
             WHERE mu.medico_id = ? AND mu.activo = 1
                     ORDER BY mu.es_principal DESC, mu.created_at ASC",
            [$medicoId]
        );
                $medico['consultorios'] = $consultorios ?: [];
            } catch (Exception $e) {
                error_log("Error obteniendo consultorios: " . $e->getMessage());
                $medico['consultorios'] = [];
            }
        
        // Obtener ubicaciones para selector de horarios
            try {
        $ubicaciones = $db->select(
                    "SELECT id, nombre_consultorio FROM medicos_consultorios WHERE medico_id = ? AND activo = 1",
            [$medicoId]
        );
            } catch (Exception $e) {
                error_log("Error obteniendo ubicaciones: " . $e->getMessage());
                $ubicaciones = [];
    }
}
    } catch (Exception $e) {
        error_log("Error obteniendo médico: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $message = 'Error al cargar el médico: ' . $e->getMessage();
        $messageType = 'error';
        $action = 'list';
        $medico = null;
    }
}

// Obtener especialidades para filtro/formulario
$especialidades = $db->select("SELECT id, nombre FROM especialidades WHERE activo = 1 ORDER BY nombre");

// Obtener instituciones para formulario
$instituciones = $db->select("SELECT id, nombre FROM instituciones WHERE activo = 1 ORDER BY nombre");

// API endpoint para búsqueda de usuarios (AJAX)
if (isset($_GET['search_users']) && !empty($_GET['q'])) {
    $searchTerm = '%' . sanitize($_GET['q']) . '%';

    // Buscar usuarios con rol médico que NO tengan un perfil médico completo
    // o que directamente no tengan perfil
    $usuarios = $db->select(
        "SELECT DISTINCT u.id, u.nombre, u.apellido, u.email,
                CASE
                    WHEN m.id IS NULL THEN 'sin_perfil'
                    WHEN m.cedula_profesional IS NULL OR m.especialidad_id IS NULL THEN 'incompleto'
                    ELSE 'completo'
                END as estado_perfil
         FROM usuarios u
         LEFT JOIN medicos m ON u.id = m.usuario_id
         WHERE u.rol_id = 2
         AND (u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)
         AND (m.id IS NULL OR m.cedula_profesional IS NULL OR m.especialidad_id IS NULL)
         ORDER BY u.nombre, u.apellido
         LIMIT 10",
        [$searchTerm, $searchTerm, $searchTerm]
    );

    header('Content-Type: application/json');
    echo json_encode($usuarios);
    exit;
}

$pageTitle = $action === 'create' ? 'Crear Médico' : 
            ($action === 'edit' ? 'Editar Médico' : 
            ($action === 'view' ? 'Ver Médico' : 'Gestión de Médicos'));

// Función auxiliar para generar slug
function generateMedicoSlug($nombre, $apellido, $db) {
    $slug = strtolower(trim($nombre . '-' . $apellido));
    $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
    $slug = preg_replace('/[^a-z0-9-]/', '', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    $counter = 0;
    $originalSlug = $slug;
    
    while ($db->selectOne("SELECT id FROM medicos_perfiles WHERE slug = ?", [$slug])) {
        $counter++;
        $slug = $originalSlug . '-' . $counter;
    }
    
    return $slug;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --admin-primary: #2c3e50;
            --admin-secondary: #3498db;
            --admin-success: #27ae60;
            --admin-warning: #f39c12;
            --admin-danger: #e74c3c;
            --admin-info: #17a2b8;
            --sidebar-width: 280px;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar Styles */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        .admin-sidebar.collapsed {
            margin-left: calc(-1 * var(--sidebar-width) + 60px);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-header h4 {
            margin: 0;
            font-weight: 300;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.1);
            border-left-color: var(--admin-secondary);
        }

        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }

        .admin-main {
            margin-left: var(--sidebar-width);
            padding: 0;
            transition: all 0.3s ease;
        }

        .admin-main.expanded {
            margin-left: 60px;
        }

        .admin-topbar {
            background: white;
            padding: 15px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            font-size: 18px;
            color: var(--admin-primary);
            cursor: pointer;
        }

        /* Form Styles */
        .form-label {
            font-weight: 600;
            color: var(--admin-primary);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--admin-secondary);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .btn-admin {
            background: linear-gradient(135deg, var(--admin-secondary) 0%, #5dade2 100%);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
            color: white;
        }

        /* Content Cards */
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            padding: 20px 25px;
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 12px 12px 0 0;
        }

        .content-body {
            padding: 25px;
        }

        /* Photo preview */
        .photo-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: 50%;
            border: 2px dashed #dee2e6;
            padding: 10px;
            margin-top: 10px;
        }

        /* Dynamic fields mejorados */
        .dynamic-field {
            display: flex;
            align-items: flex-start;
            margin-bottom: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 1px solid #dee2e6;
        }

        .dynamic-field input, .dynamic-field textarea, .dynamic-field select {
            margin-right: 10px;
            margin-bottom: 5px;
        }

        .dynamic-field .field-group {
            flex: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .dynamic-field .field-group .form-group {
            flex: 1;
            min-width: 200px;
        }

        .btn-remove {
            background: var(--admin-danger);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            align-self: flex-start;
            margin-left: 10px;
        }

        .btn-add {
            background: var(--admin-success);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            margin-top: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        /* Consultorio selector */
        .consultorio-selector {
            display: none;
            margin-top: 10px;
        }

        .consultorio-selector.active {
            display: block;
        }

        /* Avatar pequeño para tabla */
        .doctor-avatar-small {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid #e9ecef;
            flex-shrink: 0;
        }

        .avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 1.2rem;
        }

        /* Tabla de médicos */
        .doctor-row {
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }

        .doctor-row:hover {
            background-color: #f8f9fa;
            border-left-color: var(--admin-primary);
            transform: translateX(2px);
        }

        /* Estilo para perfiles incompletos */
        .doctor-row.perfil-incompleto {
            background-color: #fff8f0;
            border-left-color: #ff9800;
        }

        .doctor-row.perfil-incompleto:hover {
            background-color: #ffedd5;
            border-left-color: #f57c00;
        }

        /* Stats cards mejoradas */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(to bottom, rgba(255,255,255,0.2), rgba(255,255,255,0.05));
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }

        .stat-card.primary { 
            border-left-color: var(--admin-primary);
            background: linear-gradient(135deg, #fff 0%, #f8f9ff 100%);
        }
        .stat-card.success { 
            border-left-color: var(--admin-success);
            background: linear-gradient(135deg, #fff 0%, #f8fff8 100%);
        }
        .stat-card.warning { 
            border-left-color: var(--admin-warning);
            background: linear-gradient(135deg, #fff 0%, #fffcf8 100%);
        }
        .stat-card.info { 
            border-left-color: var(--admin-info);
            background: linear-gradient(135deg, #fff 0%, #f8fcff 100%);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
            line-height: 1;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-icon {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 2rem;
            opacity: 0.1;
        }

        /* Estilos para campos de educación */
        .education-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }

        .education-title {
            color: var(--admin-primary);
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dee2e6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            
            .admin-main {
                margin-left: 0;
            }

            .stat-icon {
                display: none;
            }

            .dynamic-field .field-group .form-group {
                min-width: 100%;
            }
        }
        
        /* Fix para modal de eliminación */
        .modal-backdrop {
            z-index: 9998 !important;
            background-color: rgba(0, 0, 0, 0.5) !important;
        }

        .modal {
            z-index: 9999 !important;
        }
        
        /* Estilos mejorados para el buscador de usuarios */
        .user-search-container {
            margin-bottom: 0.5rem;
        }

        .user-search-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            max-height: 320px;
            overflow-y: auto;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1050;
            margin-top: 0.25rem;
            display: none;
            animation: slideDown 0.2s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .user-search-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-search-item:last-child {
            border-bottom: none;
        }

        .user-search-item:hover {
            background-color: #f8f9ff;
            border-left: 3px solid #0d6efd;
            padding-left: calc(1rem - 3px);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .user-details {
            flex: 1;
            min-width: 0;
        }

        .user-name {
            font-weight: 600;
            color: #212529;
            margin-bottom: 0.125rem;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.15rem 0.5rem;
            font-size: 0.7rem;
            font-weight: 500;
            background-color: #d1ecf1;
            color: #0c5460;
            border-radius: 1rem;
        }

        .user-email {
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-email i {
            font-size: 0.75rem;
        }

        .search-empty-state {
            padding: 2rem 1rem;
            text-align: center;
            color: #6c757d;
        }

        .search-empty-state i {
            font-size: 2.5rem;
            margin-bottom: 0.75rem;
            opacity: 0.3;
        }

        .search-empty-state p {
            margin: 0;
            font-size: 0.9rem;
        }

        .search-loading-indicator {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            display: none;
            z-index: 10;
        }

        .input-group-text {
            border-color: #dee2e6;
        }

        #usuario-search:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        #usuario-search:focus + .input-group-text {
            border-color: #86b7fe;
        }

        /* Scrollbar personalizado para el dropdown */
        .user-search-dropdown::-webkit-scrollbar {
            width: 6px;
        }

        .user-search-dropdown::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 0 0.375rem 0.375rem 0;
        }

        .user-search-dropdown::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        .user-search-dropdown::-webkit-scrollbar-thumb:hover {
            background: #a1a1a1;
        }

        /* Indicador de campo requerido */
        .required {
            color: var(--admin-danger);
        }
        
        /* Estilos para galería de imágenes */
        .galeria-item {
            transition: all 0.3s ease;
        }

        .galeria-item:hover {
            transform: scale(1.05);
        }

        #galeriaInput:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        #galeriaPreview:empty::before {
            content: "Arrastra imágenes aquí o usa el botón para seleccionar";
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-style: italic;
            width: 100%;
            height: 100%;
            min-height: 80px;
        }
    </style>
</head>
<body>
    
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-main" id="main">
        <!-- Top Bar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center">
                <button class="toggle-sidebar me-3" id="toggleSidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
            </div>
            
            <div class="d-flex align-items-center">
                <?php if ($action === 'list'): ?>
                <a href="?action=create" class="btn btn-success btn-sm me-2">
                    <i class="fas fa-plus me-1"></i>Nuevo Médico
                </a>
                <?php endif; ?>
                <span class="me-3">
                    <i class="fas fa-user-circle me-2"></i>
                    <?php 
                    $currentUser = getCurrentUser();
                    echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); 
                    ?>
                </span>
            </div>
        </div>

        <!-- Content -->
        <div class="container-fluid p-4">
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : ($messageType === 'error' ? 'danger' : 'info'); ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
            <!-- Dashboard de Médicos -->
            <div class="row mb-4" >
                <div class="col-md-3 mb-3">
                    <div class="stat-card primary">
                        <div class="stat-number"><?php echo $totalMedicos; ?></div>
                        <div class="stat-label">Médicos Totales</div>
                        <i class="fas fa-user-md stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <?php
                    $verifiedCount = $db->selectOne("SELECT COUNT(*) as total FROM medicos_perfiles WHERE verificado = 1")['total'];
                    ?>
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $verifiedCount; ?></div>
                        <div class="stat-label">Médicos Verificados</div>
                        <i class="fas fa-check-circle stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <?php
                    $featuredCount = $db->selectOne("SELECT COUNT(*) as total FROM medicos_perfiles WHERE mostrar_en_inicio = 1")['total'];
                    ?>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo $featuredCount; ?></div>
                        <div class="stat-label">Médicos Destacados</div>
                        <i class="fas fa-star stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <?php
                    $todayCount = $db->selectOne("SELECT COUNT(*) as total FROM medicos_perfiles WHERE DATE(fecha_creacion) = CURDATE()")['total'];
                    ?>
                    <div class="stat-card info">
                        <div class="stat-number"><?php echo $todayCount; ?></div>
                        <div class="stat-label">Nuevos Hoy</div>
                        <i class="fas fa-calendar-day stat-icon"></i>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="content-card mb-4"  data-aos-delay="100">
                <div class="content-header">
                    <i class="fas fa-filter me-2"></i>Filtros de Búsqueda
                </div>
                <div class="content-body">
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="action" value="list">
                        <div class="col-md-3">
                            <label class="form-label">Especialidad</label>
                            <select name="especialidad" class="form-select">
                                <option value="">Todas las especialidades</option>
                                <?php foreach ($especialidades as $esp): ?>
                                <option value="<?php echo $esp['id']; ?>" <?php echo $filtroEspecialidad == $esp['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($esp['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Verificado</label>
                            <select name="verificado" class="form-select">
                                <option value="">Todos</option>
                                <option value="1" <?php echo $filtroVerificado === '1' ? 'selected' : ''; ?>>Sí</option>
                                <option value="0" <?php echo $filtroVerificado === '0' ? 'selected' : ''; ?>>No</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Destacado</label>
                            <select name="destacado" class="form-select">
                                <option value="">Todos</option>
                                <option value="1" <?php echo $filtroDestacado === '1' ? 'selected' : ''; ?>>Sí</option>
                                <option value="0" <?php echo $filtroDestacado === '0' ? 'selected' : ''; ?>>No</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Buscar</label>
                            <input type="text" name="search" class="form-control" placeholder="Nombre, apellido, cédula, ciudad" value="<?php echo htmlspecialchars($busqueda); ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>Filtrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Lista de Médicos -->
            <div class="content-card"  data-aos-delay="200">
                <div class="content-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-list me-2"></i>Lista de Médicos</span>
                    <span class="badge bg-light text-dark"><?php echo $totalMedicos; ?> registros</span>
                </div>
                <div class="content-body">
                    <?php if (count($medicos) > 0): ?>
                    <!-- Indicador de perfiles incompletos -->
                    <div class="alert alert-warning d-flex align-items-center mb-3" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        <div>
                            <strong>Nota:</strong> Los médicos con fondo naranja tienen perfil incompleto y requieren completar su cédula profesional o especialidad.
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Foto</th>
                                    <th>Nombre</th>
                                    <th>Especialidad</th>
                                    <th>Ubicación</th>
                                    <th>Cédula</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medicos as $medico): ?>
                                <tr class="doctor-row <?php echo $medico['perfil_incompleto'] ? 'perfil-incompleto' : ''; ?>">
                                    <td>
                                        <div class="doctor-avatar-small">
                                            <?php if ($medico['foto_perfil']): ?>
                                            <img src="<?php echo UPLOAD_URL . $medico['foto_perfil']; ?>" alt="Foto" class="avatar-img">
                                            <?php else: ?>
                                            <div class="avatar-placeholder">
                                                <i class="fas fa-user-md"></i>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($medico['email']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($medico['especialidad_nombre'] ?? 'Sin especialidad'); ?></td>
                                    <td>
                                        <?php if (!empty($medico['ciudad']) || !empty($medico['estado'])): ?>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars(trim($medico['ciudad'] . ', ' . $medico['estado'], ', ')); ?>
                                        </small>
                                        <?php else: ?>
                                        <small class="text-muted">No especificado</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($medico['cedula_profesional'])): ?>
                                            <?php echo htmlspecialchars($medico['cedula_profesional']); ?>
                                        <?php else: ?>
                                            <span class="text-muted"><i>No especificada</i></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($medico['perfil_incompleto']): ?>
                                        <span class="badge bg-danger mb-1 d-block">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Perfil Incompleto
                                        </span>
                                        <?php endif; ?>

                                        <?php if ($medico['verificado']): ?>
                                        <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Verificado</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary"><i class="fas fa-clock me-1"></i>Pendiente</span>
                                        <?php endif; ?>

                                        <?php if ($medico['mostrar_en_inicio']): ?>
                                        <span class="badge bg-warning mt-1 d-block"><i class="fas fa-star me-1"></i>Destacado</span>
                                        <?php endif; ?>

                                        <?php if (!empty($medico['cedula_verificada'])): ?>
                                        <span class="badge bg-info mt-1 d-block" title="Cédula verificada con SEP">
                                            <i class="fas fa-shield-alt me-1"></i>Cédula Verificada
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="?action=view&id=<?php echo $medico['id']; ?>" class="btn btn-info" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $medico['id']; ?>" class="btn btn-primary" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-danger" onclick="showDeleteModal(<?php echo $medico['id']; ?>, '<?php echo addslashes($medico['nombre'] . ' ' . $medico['apellido']); ?>')" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?action=list&page=<?php echo $page-1; ?><?php echo $filtroEspecialidad ? '&especialidad='.$filtroEspecialidad : ''; ?><?php echo $filtroVerificado !== '' ? '&verificado='.$filtroVerificado : ''; ?><?php echo $filtroDestacado !== '' ? '&destacado='.$filtroDestacado : ''; ?><?php echo $busqueda ? '&search='.urlencode($busqueda) : ''; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?action=list&page=<?php echo $i; ?><?php echo $filtroEspecialidad ? '&especialidad='.$filtroEspecialidad : ''; ?><?php echo $filtroVerificado !== '' ? '&verificado='.$filtroVerificado : ''; ?><?php echo $filtroDestacado !== '' ? '&destacado='.$filtroDestacado : ''; ?><?php echo $busqueda ? '&search='.urlencode($busqueda) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?action=list&page=<?php echo $page+1; ?><?php echo $filtroEspecialidad ? '&especialidad='.$filtroEspecialidad : ''; ?><?php echo $filtroVerificado !== '' ? '&verificado='.$filtroVerificado : ''; ?><?php echo $filtroDestacado !== '' ? '&destacado='.$filtroDestacado : ''; ?><?php echo $busqueda ? '&search='.urlencode($busqueda) : ''; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-md fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No se encontraron médicos</h4>
                        <p class="text-muted">Intenta ajustar los filtros o crea un nuevo médico.</p>
                        <a href="?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Crear Nuevo Médico
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php elseif ($action === 'create' || ($action === 'edit' && isset($medico))): ?>
            
            <!-- Formulario de Crear/Editar Médico -->
            <form method="POST" enctype="multipart/form-data" id="medicoForm" >
                <?php if ($action === 'edit' && isset($medico)): ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?php echo $medicoId; ?>">
                <?php endif; ?>
                <!-- Información Básica -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-user-md me-2"></i>Información Básica
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <?php if ($action === 'create'): ?>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-user-circle me-1 text-primary"></i>
                                    Seleccionar Usuario
                                    <span class="required">*</span>
                                </label>
                                <div class="position-relative user-search-container">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="fas fa-search text-muted"></i>
                                        </span>
                                        <input type="text"
                                            id="usuario-search"
                                            class="form-control border-start-0 ps-0"
                                            placeholder="Buscar usuario sin perfil médico..."
                                            autocomplete="off"
                                            required>
                                        <input type="hidden" name="usuario_id" id="usuario_id" required>
                                    </div>

                                    <div id="usuario-dropdown" class="user-search-dropdown">
                                    </div>

                                    <div id="loading-indicator" class="search-loading-indicator">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                                            <span class="visually-hidden">Buscando...</span>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Busca por nombre, apellido o correo electrónico (mínimo 2 caracteres)
                                </small>
                            </div>
                            <?php else: ?>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Usuario</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido'] . ' (' . $medico['email'] . ')'); ?>" readonly>
                                <small class="text-muted">El usuario no puede ser cambiado después de crear el perfil</small>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Especialidad Principal <span class="required">*</span></label>
                                <select name="especialidad_id" class="form-select" required>
                                    <option value="">Seleccionar especialidad</option>
                                    <?php foreach ($especialidades as $especialidad): ?>
                                    <option value="<?php echo $especialidad['id']; ?>" 
                                        <?php echo (($action === 'edit' && $medico['especialidad_id'] == $especialidad['id']) || (isset($_POST['especialidad_id']) && $_POST['especialidad_id'] == $especialidad['id'])) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($especialidad['nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Ciudad <span class="required">*</span></label>
                                <input type="text" name="ciudad" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['ciudad'] ?? '') : (isset($_POST['ciudad']) ? htmlspecialchars($_POST['ciudad']) : ''); ?>" 
                                    required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado <span class="required">*</span></label>
                                <input type="text" name="estado" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['estado'] ?? '') : (isset($_POST['estado']) ? htmlspecialchars($_POST['estado']) : ''); ?>" 
                                    required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Especialidades -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-stethoscope me-2"></i>Especialidades
                    </div>
                <div class="content-body">
                    <div id="especialidadesContainer">
                        <?php
                        $especialidades_medico = [];
                        if ($action === 'edit' && $medicoId) {
                            $especialidades_medico = $db->select(
                                "SELECT me.especialidad_id, me.universidad, me.ano_inicio, me.ano_fin, me.cedula, me.es_principal,
                                        e.nombre as especialidad_nombre 
                                 FROM medicos_especialidades me
                                 LEFT JOIN especialidades e ON me.especialidad_id = e.id
                                 WHERE me.medico_id = ?
                                 ORDER BY me.es_principal DESC",
                                [$medicoId]
                            );
                        }

                        if (empty($especialidades_medico)) {
                            $especialidades_medico = [[
                                'especialidad_id' => $action === 'edit' ? $medico['especialidad_id'] : '',
                                'especialidad_nombre' => '',
                                'universidad' => '',
                                'ano_inicio' => '',
                                'ano_fin' => '',
                                'cedula' => '',
                                'es_principal' => 1
                            ]];
                        }

                        foreach ($especialidades_medico as $index => $esp): 
                            $es_primera = ($index === 0);
                        ?>
                        <div class="education-section mb-4">
                            <h6 class="education-title">
                                <i class="fas fa-stethoscope me-2"></i>
                                <?php echo $es_primera ? 'Especialidad Principal' : 'Especialidad Adicional ' . $index; ?>
                            </h6>
    
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Especialidad <?php echo $es_primera ? '<span class="required">*</span>' : ''; ?></label>
                                    <select name="especialidades[<?php echo $index; ?>][id]" class="form-control" <?php echo $es_primera ? 'required' : ''; ?>>
                                        <option value="">Seleccionar especialidad</option>
                                        <?php foreach ($especialidades as $especialidad): ?>
                                        <option value="<?php echo $especialidad['id']; ?>" 
                                            <?php echo ($esp['especialidad_id'] == $especialidad['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($especialidad['nombre']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" name="especialidades[<?php echo $index; ?>][es_principal]" value="<?php echo $es_primera ? 1 : 0; ?>">
                                </div>
        
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Universidad</label>
                                    <input type="text" name="especialidades[<?php echo $index; ?>][universidad]" class="form-control" 
                                        value="<?php echo htmlspecialchars($esp['universidad'] ?? ''); ?>" 
                                        placeholder="Universidad donde estudió la especialidad">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Año de Inicio</label>
                                    <input type="number" name="especialidades[<?php echo $index; ?>][ano_inicio]" class="form-control" 
                                        min="1950" max="<?php echo date('Y'); ?>" 
                                        value="<?php echo htmlspecialchars($esp['ano_inicio'] ?? ''); ?>">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Año de Finalización</label>
                                    <input type="number" name="especialidades[<?php echo $index; ?>][ano_fin]" class="form-control" 
                                        min="1950" max="<?php echo date('Y'); ?>" 
                                        value="<?php echo htmlspecialchars($esp['ano_fin'] ?? ''); ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Cédula de Especialidad</label>
                                    <input type="text" name="especialidades[<?php echo $index; ?>][cedula]" class="form-control" 
                                        value="<?php echo htmlspecialchars($esp['cedula'] ?? ''); ?>" 
                                        placeholder="Número de cédula">
                                </div>
                            </div>
                        
                            <?php if (!$es_primera): ?>
                            <button type="button" class="btn btn-sm btn-danger" onclick="removeEspecialidadSection(this)">
                                <i class="fas fa-trash me-1"></i>Eliminar Especialidad
                            </button>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
        
                        <button type="button" class="btn-add" onclick="addEspecialidadCompleta()">
                            <i class="fas fa-plus me-1"></i>Agregar Otra Especialidad
                        </button>
                    </div>
                </div>
                
                <!-- Foto de Perfil -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-image me-2"></i>Foto de Perfil
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Seleccionar foto</label>
                                <input type="file" name="foto_perfil" class="form-control" accept="image/*">
                                <small class="text-muted">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 2MB</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vista previa</label>
                                <div>
                                    <?php if ($action === 'edit' && $medico['foto_perfil']): ?>
                                    <img src="<?php echo UPLOAD_URL . $medico['foto_perfil']; ?>" alt="Foto actual" class="photo-preview" id="photoPreview">
                                    <?php else: ?>
                                    <div class="photo-preview d-flex align-items-center justify-content-center text-muted" id="photoPreview">
                                        <i class="fas fa-user-md fa-3x"></i>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Galería de Imágenes -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-images me-2"></i>Galería de Imágenes (Máximo 3)
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Seleccionar imágenes</label>
                                <input type="file" name="galeria_imagenes[]" class="form-control" accept="image/*" multiple id="galeriaInput">
                                <small class="text-muted">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 2MB por imagen. Máximo 3 imágenes.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Imágenes actuales (<span id="imageCount">0</span>/3)</label>
                                <div id="galeriaPreview" class="d-flex flex-wrap gap-2" style="min-height: 100px; border: 2px dashed #dee2e6; padding: 10px; border-radius: 8px;">
                                    <?php if ($action === 'edit' && !empty($medico['galeria_imagenes'])): ?>
                                        <?php
                                        $galeria = json_decode($medico['galeria_imagenes'], true) ?: [];
                                        foreach ($galeria as $index => $imagen):
                                        ?>
                                        <div class="position-relative galeria-item" data-index="<?php echo $index; ?>" data-existing="true">
                                            <img src="<?php echo UPLOAD_URL . $imagen; ?>" alt="Imagen <?php echo $index + 1; ?>" class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0" onclick="removeGaleriaImage(this)" style="transform: translate(50%, -50%); border-radius: 50%; width: 25px; height: 25px; padding: 0; line-height: 1;">
                                                <i class="fas fa-times" style="font-size: 10px;"></i>
                                            </button>
                                            <input type="hidden" name="galeria_existentes[]" value="<?php echo htmlspecialchars($imagen); ?>">
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">Haz clic en la X roja para eliminar una imagen</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Videos - Galería Frontera -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-video me-2"></i>Galería Frontera - Videos
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fab fa-youtube text-danger me-2"></i>Video de YouTube
                                </label>
                                <input type="url" name="video_youtube" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['video_youtube'] ?? '') : ''; ?>" 
                                    placeholder="https://www.youtube.com/watch?v=...">
                                <small class="text-muted">Pega la URL completa del video de YouTube</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-film me-2"></i>Video Reel (Archivo MP4/MOV)
                                </label>
                                <input type="file" name="video_reel_file" class="form-control" accept="video/mp4,video/quicktime,video/webm">
                                <small class="text-muted">Sube un video MP4, MOV o WEBM. Tamaño máximo: 50MB</small>
                
                                <?php if ($action === 'edit' && !empty($medico['video_reel'])): ?>
                                <div class="mt-2">
                                    <small class="text-success">
                                        <i class="fas fa-check-circle me-1"></i>Video actual: 
                                        <a href="<?php echo UPLOAD_URL . $medico['video_reel']; ?>" target="_blank">Ver video</a>
                                    </small>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="eliminar_video_reel" id="eliminar_video_reel">
                                        <label class="form-check-label text-danger" for="eliminar_video_reel">
                                            Eliminar video actual
                                        </label>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Consejos para videos:</strong>
                            <ul class="mb-0 mt-2">
                                <li><strong>YouTube:</strong> Videos largos, presentaciones profesionales, testimonios</li>
                                <li><strong>Reel:</strong> Videos cortos (15-60 seg), verticales, dinámicos. Descarga tu Reel de Instagram y súbelo aquí</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Biografía -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-file-alt me-2"></i>Biografía
                    </div>
                    <div class="content-body">
                        <div class="mb-3">
                            <label class="form-label">Biografía Profesional</label>
                            <textarea name="biografia" class="form-control" rows="5" placeholder="Describe tu formación, experiencia y enfoque profesional..."><?php echo $action === 'edit' ? htmlspecialchars($medico['biografia']) : (isset($_POST['biografia']) ? htmlspecialchars($_POST['biografia']) : ''); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Información de Contacto Público -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-address-card me-2"></i>Información de Contacto Público
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Celular Público <span class="required">*</span></label>
                                <input type="tel" name="celular_publico" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['celular_publico'] ?? '') : (isset($_POST['celular_publico']) ? htmlspecialchars($_POST['celular_publico']) : ''); ?>" required>
                                <small class="text-muted">Este número será visible en tu perfil público</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Celular Privado</label>
                                <input type="tel" name="celular_privado" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['celular_privado'] ?? '') : (isset($_POST['celular_privado']) ? htmlspecialchars($_POST['celular_privado']) : ''); ?>">
                                <small class="text-muted">Para uso interno, no se mostrará públicamente</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Público</label>
                                <input type="email" name="email_publico" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['email_publico'] ?? '') : (isset($_POST['email_publico']) ? htmlspecialchars($_POST['email_publico']) : ''); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sitio Web</label>
                                <input type="url" name="sitio_web" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['sitio_web'] ?? '') : (isset($_POST['sitio_web']) ? htmlspecialchars($_POST['sitio_web']) : ''); ?>" placeholder="https://misitio.com">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">LinkedIn</label>
                                <input type="url" name="linkedin" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['linkedin'] ?? '') : (isset($_POST['linkedin']) ? htmlspecialchars($_POST['linkedin']) : ''); ?>" placeholder="https://linkedin.com/in/tu-perfil">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Facebook</label>
                                <input type="url" name="facebook" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['facebook'] ?? '') : (isset($_POST['facebook']) ? htmlspecialchars($_POST['facebook']) : ''); ?>" 
                                    placeholder="https://facebook.com/tu-perfil">
                                <small class="text-muted">URL completa de tu página de Facebook</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Instagram</label>
                                <input type="url" name="instagram" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['instagram'] ?? '') : (isset($_POST['instagram']) ? htmlspecialchars($_POST['instagram']) : ''); ?>" 
                                    placeholder="https://instagram.com/tu-usuario">
                                <small class="text-muted">URL completa de tu perfil de Instagram</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">TikTok</label>
                                <input type="url" name="tiktok" class="form-control" 
                                    value="<?php echo $action === 'edit' ? htmlspecialchars($medico['tiktok'] ?? '') : (isset($_POST['tiktok']) ? htmlspecialchars($_POST['tiktok']) : ''); ?>" 
                                    placeholder="https://tiktok.com/@tu-usuario">
                                <small class="text-muted">URL completa de tu perfil de TikTok</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información del Consultorio -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-hospital me-2"></i>Información del Consultorio
                    </div>
                    <div class="content-body">
                        <div id="consultoriosContainer">
                            <?php
                            $consultorios_existentes = [];
                            if ($action === 'edit' && isset($medico['consultorios'])) {
                                $consultorios_existentes = $medico['consultorios'];
                            }
                            
                            if (empty($consultorios_existentes)) {
                                $consultorios_existentes = [['nombre' => '', 'institucion_id' => 0, 'direccion' => '', 'telefono' => '', 'es_principal' => 1]];
                            }
                            
                            foreach ($consultorios_existentes as $index => $consultorio): 
                            ?>
                            <div class="dynamic-field mb-3">
                                <div class="field-group">
                                    <div class="form-group">
                                        <label class="form-label">Nombre del Consultorio <?php echo $index === 0 ? '<span class="required">*</span>' : ''; ?></label>
                                        <input type="text" name="consultorios[]" class="form-control" 
                                            value="<?php echo htmlspecialchars($consultorio['nombre_consultorio'] ?? $consultorio['nombre'] ?? ''); ?>" 
                                            placeholder="Nombre del consultorio" <?php echo $index === 0 ? 'required' : ''; ?>>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Tipo</label>
                                        <select name="consultorios_tipos[]" class="form-control consultorio-tipo-select" data-index="<?php echo $index; ?>">
                                            <option value="manual" <?php echo (!isset($consultorio['tipo_consultorio']) || $consultorio['tipo_consultorio'] === 'manual') ? 'selected' : ''; ?>>Manual</option>
                                            <option value="institucion" <?php echo (isset($consultorio['tipo_consultorio']) && $consultorio['tipo_consultorio'] === 'institucion') ? 'selected' : ''; ?>>Institución Existente</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group consultorio-selector <?php echo (isset($consultorio['tipo_consultorio']) && $consultorio['tipo_consultorio'] === 'institucion') ? 'active' : ''; ?>" id="institucionSelector<?php echo $index; ?>">
                                        <label class="form-label">Seleccionar Institución</label>
                                        <select name="consultorios_instituciones[]" class="form-control">
                                            <option value="0">Seleccionar institución</option>
                                            <?php foreach ($instituciones as $inst): ?>
                                            <option value="<?php echo $inst['id']; ?>" <?php echo (isset($consultorio['institucion_id']) && $consultorio['institucion_id'] == $inst['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($inst['nombre']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Dirección <?php echo $index === 0 ? '<span class="required">*</span>' : ''; ?></label>
                                        <input type="text" name="consultorios_direcciones[]" class="form-control" 
                                            value="<?php echo htmlspecialchars($consultorio['direccion'] ?? ''); ?>" 
                                            placeholder="Dirección completa del consultorio" <?php echo $index === 0 ? 'required' : ''; ?>>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Teléfono del Consultorio</label>
                                        <input type="tel" name="consultorios_telefonos[]" class="form-control" 
                                            value="<?php echo htmlspecialchars($consultorio['telefono'] ?? ''); ?>" 
                                            placeholder="Teléfono del consultorio">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Horario de Atención</label>
                                        <textarea name="consultorios_horarios[]" class="form-control" rows="2" 
                                            placeholder="Ej: Lunes a Viernes 9:00 - 18:00, Sábados 9:00 - 14:00"><?php echo htmlspecialchars($consultorio['horario'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                
                                <?php if ($index > 0): ?>
                                <button type="button" class="btn-remove" onclick="removeField(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button type="button" class="btn-add" onclick="addConsultorio()">
                            <i class="fas fa-plus me-1"></i>Agregar Otro Consultorio
                        </button>
                        <small class="text-muted d-block mt-2">Puedes agregar múltiples consultorios. El primero será marcado como principal.</small>
                    </div>
                </div>
                
                <!-- Horarios de Atención -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-clock me-2"></i>Horarios de Atención
                    </div>
                    <div class="content-body">
                        <?php
                        // Obtener horarios existentes si es edición
                        $horarios_existentes = [];
                        if ($action === 'edit' && $medicoId) {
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
                        }
            
                        $dias_semana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                        ?>
        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Instrucciones:</strong> Define los horarios de atención para cada día. Puedes agregar múltiples franjas horarias por día.
                        </div>
            
                        <?php foreach ($dias_semana as $dia_num => $dia_nombre): ?>
                        <div class="card mb-3 border-start border-4 border-primary">
                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="fas fa-calendar-day me-2"></i><?php echo $dia_nombre; ?>
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-success" onclick="addHorarioFranja(<?php echo $dia_num; ?>, '<?php echo $dia_nombre; ?>')">
                                        <i class="fas fa-plus me-1"></i>Agregar Franja
                                    </button>
                                </div>
                            </div>
                            <div class="card-body" id="horarios-dia-<?php echo $dia_num; ?>">
                                <?php
                                if (isset($horarios_existentes[$dia_num]) && !empty($horarios_existentes[$dia_num])):
                                    foreach ($horarios_existentes[$dia_num] as $index => $horario):
                                ?>
                                <div class="horario-franja mb-3 p-3 border rounded bg-light">
                                    <div class="row align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label">Hora Inicio</label>
                                            <input type="time" 
                                                   name="horarios[<?php echo $dia_num; ?>][<?php echo $index; ?>][hora_inicio]" 
                                                   class="form-control" 
                                                   value="<?php echo substr($horario['hora_inicio'], 0, 5); ?>" 
                                                   required>
                                        </div>
                        
                                        <div class="col-md-3">
                                            <label class="form-label">Hora Fin</label>
                                            <input type="time" 
                                                   name="horarios[<?php echo $dia_num; ?>][<?php echo $index; ?>][hora_fin]" 
                                                   class="form-control" 
                                                   value="<?php echo substr($horario['hora_fin'], 0, 5); ?>" 
                                                   required>
                                        </div>
                                
                                        <div class="col-md-4">
                                            <label class="form-label">Consultorio</label>
                                            <select name="horarios[<?php echo $dia_num; ?>][<?php echo $index; ?>][ubicacion_id]" class="form-control">
                                                <option value="">Todos los consultorios</option>
                                                <?php foreach ($ubicaciones ?? [] as $ubicacion): ?>
                                                <option value="<?php echo $ubicacion['id']; ?>" 
                                                    <?php echo ($horario['ubicacion_id'] == $ubicacion['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($ubicacion['nombre_consultorio']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeHorarioFranja(this)">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php 
                                    endforeach;
                                else: 
                                ?>
                                <p class="text-muted text-center mb-0">
                                    <i class="fas fa-calendar-times me-2"></i>No hay horarios configurados para este día
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
        
                        <!-- Inputs hidden para mantener estructura de días sin horarios -->
                        <input type="hidden" name="horarios_submitted" value="1">
                    </div>
                </div>
                
                <!-- Educación -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-graduation-cap me-2"></i>Educación
                    </div>
                    <div class="content-body">
                        <!-- Universidad (Licenciatura) -->
                        <div class="education-section">
                            <h6 class="education-title"><i class="fas fa-university me-2"></i>Universidad (Licenciatura)</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nombre de la Universidad <span class="required">*</span></label>
                                    <input type="text" name="universidad" class="form-control" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['universidad']) : (isset($_POST['universidad']) ? htmlspecialchars($_POST['universidad']) : ''); ?>" 
                                        required placeholder="Universidad donde estudió medicina general">
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Año de Inicio <span class="required">*</span></label>
                                    <input type="number" name="ano_inicio_universidad" class="form-control" min="1950" max="<?php echo date('Y'); ?>" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['ano_inicio_universidad'] ?? '') : (isset($_POST['ano_inicio_universidad']) ? htmlspecialchars($_POST['ano_inicio_universidad']) : ''); ?>" 
                                        required>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Año de Finalización <span class="required">*</span></label>
                                    <input type="number" name="ano_fin_universidad" class="form-control" min="1950" max="<?php echo date('Y'); ?>" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['ano_fin_universidad'] ?? $medico['ano_graduacion'] ?? '') : (isset($_POST['ano_fin_universidad']) ? htmlspecialchars($_POST['ano_fin_universidad']) : ''); ?>" 
                                        required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        Cédula Profesional General <span class="required">*</span>
                                        <?php if ($action === 'edit' && !empty($medico['cedula_verificada'])): ?>
                                            <span class="badge bg-success ms-2">
                                                <i class="fas fa-check-circle"></i> Verificada
                                            </span>
                                        <?php endif; ?>
                                    </label>
                                    <div class="input-group">
                                        <input type="text"
                                            name="cedula_general"
                                            id="cedula_general"
                                            class="form-control"
                                            value="<?php echo $action === 'edit' ? htmlspecialchars($medico['cedula_profesional']) : (isset($_POST['cedula_general']) ? htmlspecialchars($_POST['cedula_general']) : ''); ?>"
                                            required
                                            placeholder="Número de cédula profesional">
                                        <button type="button"
                                            class="btn btn-primary"
                                            id="verificar_cedula_btn"
                                            onclick="verificarCedulaProfesional()">
                                            <i class="fas fa-shield-alt"></i> Verificar
                                        </button>
                                    </div>
                                    <small class="text-muted">Verifica contra el Registro Nacional de Profesionistas de la SEP</small>
                                    <div id="cedula_resultado" class="mt-2"></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Certificaciones -->
                        <div class="content-card mb-4">
                            <div class="content-header">
                                <i class="fas fa-award me-2"></i>Certificaciones
                            </div>
                            <div class="content-body">
                                <div id="certificacionesContainer">
                                    <?php
                                    $certificaciones = [];
                                    if ($action === 'edit' && $medicoId) {
                                        $certificaciones = $db->select(
                                            "SELECT * FROM medicos_certificaciones WHERE medico_id = ? ORDER BY ano_obtencion DESC",
                                            [$medicoId]
                                        );
                                    }
            
                                    if (empty($certificaciones)) {
                                        $certificaciones = [['institucion' => '', 'nombre_certificacion' => '', 'ano_obtencion' => '']];
                                    }
            
                                    foreach ($certificaciones as $index => $cert): 
                                    ?>
                                    <div class="dynamic-field mb-3">
                                        <div class="field-group">
                                            <div class="form-group">
                                                <label class="form-label">Institución</label>
                                                <input type="text" name="cert_instituciones[]" class="form-control" 
                                                    value="<?php echo htmlspecialchars($cert['institucion'] ?? ''); ?>" 
                                                    placeholder="Institución que otorgó la certificación">
                                                </div>
                    
                                            <div class="form-group" style="flex: 2;">
                                                <label class="form-label">Nombre de la Certificación</label>
                                                <input type="text" name="cert_nombres[]" class="form-control" 
                                                    value="<?php echo htmlspecialchars($cert['nombre_certificacion'] ?? ''); ?>" 
                                                    placeholder="Ej: Certificación en Cirugía Laparoscópica">
                                            </div>
                    
                                            <div class="form-group">
                                                <label class="form-label">Año</label>
                                                <input type="number" name="cert_anos[]" class="form-control" 
                                                    min="1950" max="<?php echo date('Y'); ?>" 
                                                    value="<?php echo htmlspecialchars($cert['ano_obtencion'] ?? ''); ?>" 
                                                    placeholder="<?php echo date('Y'); ?>">
                                            </div>
                                        </div>
                    
                                        <?php if ($index > 0 || !empty($cert['nombre_certificacion'])): ?>
                                        <button type="button" class="btn-remove" onclick="removeField(this)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
        
                                <button type="button" class="btn-add" onclick="addCertificacion()">
                                    <i class="fas fa-plus me-1"></i>Agregar Certificación
                                </button>
                            </div>
                        </div>
                        
                        <!-- COFEPRIS -->
                        <div class="education-section">
                            <h6 class="education-title"><i class="fas fa-certificate me-2"></i>Permiso COFEPRIS</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Número de Permiso COFEPRIS</label>
                                    <input type="text" name="permiso_cofepris" class="form-control" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['permiso_cofepris'] ?? '') : (isset($_POST['permiso_cofepris']) ? htmlspecialchars($_POST['permiso_cofepris']) : ''); ?>" 
                                        placeholder="Número del permiso COFEPRIS">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Año de Obtención</label>
                                    <input type="number" name="ano_cofepris" class="form-control" min="1950" max="<?php echo date('Y'); ?>" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['ano_cofepris'] ?? '') : (isset($_POST['ano_cofepris']) ? htmlspecialchars($_POST['ano_cofepris']) : ''); ?>" 
                                        placeholder="Año en que fue otorgado">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Permiso Publicitario COFEPRIS -->
                        <div class="education-section">
                            <h6 class="education-title"><i class="fas fa-ad me-2"></i>Permiso Publicitario COFEPRIS</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Número de Permiso Publicitario</label>
                                    <input type="text" name="permiso_publicitario_cofepris" class="form-control" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['permiso_publicitario_cofepris'] ?? '') : (isset($_POST['permiso_publicitario_cofepris']) ? htmlspecialchars($_POST['permiso_publicitario_cofepris']) : ''); ?>" 
                                        placeholder="Ej: 233300201A0790">
                                    <small class="text-muted">Número de permiso publicitario COFEPRIS</small>
                                </div>
        
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Año del Permiso Publicitario</label>
                                    <input type="number" name="ano_permiso_publicitario" class="form-control" 
                                        min="1900" max="<?php echo date('Y'); ?>" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['ano_permiso_publicitario'] ?? '') : (isset($_POST['ano_permiso_publicitario']) ? htmlspecialchars($_POST['ano_permiso_publicitario']) : ''); ?>" 
                                        placeholder="Ej: 2024">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Años de Experiencia -->
                        <div class="education-section">
                            <h6 class="education-title"><i class="fas fa-clock me-2"></i>Experiencia Profesional</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Años de Experiencia</label>
                                    <input type="number" name="anos_experiencia" class="form-control" min="0" 
                                        value="<?php echo $action === 'edit' ? htmlspecialchars($medico['experiencia_anos'] ?? '') : (isset($_POST['anos_experiencia']) ? htmlspecialchars($_POST['anos_experiencia']) : ''); ?>">
                                    <small class="text-muted">Se calculará automáticamente basado en el año de graduación si se deja en blanco</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Idiomas Hablados -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-language me-2"></i>Idiomas Hablados
                    </div>
                    <div class="content-body">
                        <div id="idiomasContainer">
                            <?php
                            $idiomas = [];
                            if ($action === 'edit' && !empty($medico['idiomas_hablados'])) {
                                $idiomas = json_decode($medico['idiomas_hablados'], true);
                            } elseif (isset($_POST['idiomas'])) {
                                $idiomas = $_POST['idiomas'];
                            }
                            
                            if (empty($idiomas)) {
                                $idiomas = ['Español'];
                            }
                            
                            foreach ($idiomas as $index => $idioma): 
                            ?>
                            <div class="dynamic-field mb-2">
                                <div class="field-group">
                                    <div class="form-group">
                                        <input type="text" name="idiomas[]" class="form-control" value="<?php echo htmlspecialchars($idioma); ?>" placeholder="Idioma">
                                    </div>
                                </div>
                                <?php if ($index > 0): ?>
                                <button type="button" class="btn-remove" onclick="removeField(this)"><i class="fas fa-times"></i></button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn-add" onclick="addField('idiomasContainer', 'idiomas')">
                            <i class="fas fa-plus me-1"></i>Agregar Idioma
                        </button>
                    </div>
                </div>
                
                <!-- Servicios Ofrecidos -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-hand-holding-heart me-2"></i>Servicios Ofrecidos
                    </div>
                    <div class="content-body">
                        <div id="serviciosContainer">
                            <?php
                            $servicios = [];
                            if ($action === 'edit' && !empty($medico['servicios_ofrecidos'])) {
                                $servicios = json_decode($medico['servicios_ofrecidos'], true);
                            } elseif (isset($_POST['servicios'])) {
                                $servicios_data = [];
                                foreach ($_POST['servicios'] as $index => $servicio) {
                                    $servicios_data[] = [
                                        'nombre' => $servicio,
                                        'precio' => $_POST['servicios_precios'][$index] ?? 0,
                                        'descripcion' => $_POST['servicios_descripciones'][$index] ?? ''
                                    ];
                                }
                                $servicios = $servicios_data;
                            }
                            
                            if (empty($servicios)) {
                                $servicios = [['nombre' => 'Consulta General', 'precio' => 0, 'descripcion' => '']];
                            }
                            
                            foreach ($servicios as $index => $servicio): 
                            ?>
                            <div class="dynamic-field mb-3">
                                <div class="field-group">
                                    <div class="form-group">
                                        <label class="form-label">Nombre del Servicio</label>
                                        <input type="text" name="servicios[]" class="form-control" 
                                            value="<?php echo htmlspecialchars($servicio['nombre'] ?? $servicio ?? ''); ?>" 
                                            placeholder="Ej: Consulta General, Cirugía, etc.">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Precio ($)</label>
                                        <input type="number" name="servicios_precios[]" class="form-control" step="0.01" min="0" 
                                            value="<?php echo htmlspecialchars($servicio['precio'] ?? 0); ?>" 
                                            placeholder="0.00">
                                    </div>
                                    
                                    <div class="form-group" style="flex: 2;">
                                        <label class="form-label">Descripción del Servicio</label>
                                        <textarea name="servicios_descripciones[]" class="form-control" rows="2" 
                                            placeholder="Describe brevemente en qué consiste este servicio..."><?php echo htmlspecialchars($servicio['descripcion'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                
                                <?php if ($index > 0): ?>
                                <button type="button" class="btn-remove" onclick="removeField(this)"><i class="fas fa-times"></i></button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn-add" onclick="addServicio()">
                            <i class="fas fa-plus me-1"></i>Agregar Servicio
                        </button>
                    </div>
                </div>
                
                <!-- Tipos de Consulta -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-laptop-medical me-2"></i>Tipos de Consulta
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="consulta_presencial" id="consulta_presencial" value="1" 
                                        <?php echo (($action === 'edit' && $medico['consulta_presencial']) || (isset($_POST['consulta_presencial']) && $_POST['consulta_presencial'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="consulta_presencial">
                                        <i class="fas fa-map-marker-alt me-2"></i>Consulta Presencial
                                    </label>
                                </div>
                                <small class="text-muted">Ofreces consultas en consultorio físico</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="consulta_online" id="consulta_online" value="1" 
                                        <?php echo (($action === 'edit' && $medico['consulta_online']) || (isset($_POST['consulta_online']) && $_POST['consulta_online'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="consulta_online">
                                        <i class="fas fa-video me-2"></i>Consulta Online
                                    </label>
                                </div>
                                <small class="text-muted">Ofreces consultas por videollamada</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Configuración -->
                <div class="content-card mb-4">
                    <div class="content-header">
                        <i class="fas fa-cog me-2"></i>Configuración
                    </div>
                    <div class="content-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="verificado" id="verificado" value="1" 
                                        <?php echo (($action === 'edit' && $medico['verificado']) || (isset($_POST['verificado']) && $_POST['verificado'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="verificado">
                                        <i class="fas fa-check-circle me-2"></i>Médico Verificado
                                    </label>
                                </div>
                                <small class="text-muted">Los médicos verificados muestran un sello de autenticidad</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="mostrar_en_inicio" id="mostrar_en_inicio" value="1" 
                                        <?php echo (($action === 'edit' && $medico['mostrar_en_inicio']) || (isset($_POST['mostrar_en_inicio']) && $_POST['mostrar_en_inicio'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="mostrar_en_inicio">
                                        <i class="fas fa-star me-2"></i>Mostrar en Inicio
                                    </label>
                                </div>
                                <small class="text-muted">Aparecerá en el carrusel de médicos destacados</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Botones de Acción -->
                <div class="d-flex justify-content-between">
                    <a href="manage-doctors.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver al Listado
                    </a>
                    <button type="submit" class="btn btn-admin">
                        <i class="fas fa-save me-1"></i>
                        <?php echo $action === 'create' ? 'Crear Médico' : 'Guardar Cambios'; ?>
                    </button>
                </div>
            </form>

            <?php elseif ($action === 'view'): ?>
            
            <!-- Vista de Detalles del Médico -->
            <div class="content-card mb-4" >
                <div class="content-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-user-md me-2"></i>Detalles del Médico</span>
                    <div>
                        <a href="?action=edit&id=<?php echo $medicoId; ?>" class="btn btn-primary btn-sm me-2">
                            <i class="fas fa-edit me-1"></i>Editar
                        </a>
                        <a href="manage-doctors.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Volver
                        </a>
                    </div>
                </div>
                <div class="content-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            <?php if ($medico['foto_perfil']): ?>
                            <img src="<?php echo UPLOAD_URL . $medico['foto_perfil']; ?>" alt="Foto" class="img-fluid rounded-circle mb-3" style="max-width: 200px;">
                            <?php else: ?>
                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 200px; height: 200px;">
                                <i class="fas fa-user-md fa-4x text-muted"></i>
                            </div>
                            <?php endif; ?>
                            
                            <h3><?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?></h3>
                            <p class="text-muted"><?php echo htmlspecialchars($medico['email']); ?></p>
                            
                            <div class="d-flex justify-content-center mb-3">
                                <?php if ($medico['verificado']): ?>
                                <span class="badge bg-success me-2"><i class="fas fa-check-circle me-1"></i>Verificado</span>
                                <?php endif; ?>
                                <?php if ($medico['mostrar_en_inicio']): ?>
                                <span class="badge bg-warning"><i class="fas fa-star me-1"></i>Destacado</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <?php if ($medico['consulta_online']): ?>
                                <span class="badge bg-info mb-1"><i class="fas fa-video me-1"></i>Consulta Online</span>
                                <?php endif; ?>
                                <?php if ($medico['consulta_presencial']): ?>
                                <span class="badge bg-primary"><i class="fas fa-map-marker-alt me-1"></i>Consulta Presencial</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-md-8">
                            <!-- Información Básica -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                                        <i class="fas fa-info-circle me-2"></i>Información Básica
                                    </h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Especialidad</label>
                                    <p><?php echo htmlspecialchars($medico['especialidad_nombre'] ?? 'Sin especificar'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Ubicación</label>
                                    <p><?php echo htmlspecialchars(trim($medico['ciudad'] . ', ' . $medico['estado'], ', ')) ?: 'No especificado'; ?></p>
                                </div>
                            </div>

                            <!-- Contacto -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                                        <i class="fas fa-address-card me-2"></i>Información de Contacto
                                    </h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Celular Público</label>
                                    <p><?php echo !empty($medico['celular_publico']) ? htmlspecialchars($medico['celular_publico']) : 'No especificado'; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Celular Privado</label>
                                    <p><?php echo !empty($medico['celular_privado']) ? htmlspecialchars($medico['celular_privado']) : 'No especificado'; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Email Público</label>
                                    <p><?php echo !empty($medico['email_publico']) ? htmlspecialchars($medico['email_publico']) : 'No especificado'; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Sitio Web</label>
                                    <p><?php echo !empty($medico['sitio_web']) ? '<a href="' . htmlspecialchars($medico['sitio_web']) . '" target="_blank">' . htmlspecialchars($medico['sitio_web']) . '</a>' : 'No especificado'; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">LinkedIn</label>
                                    <p><?php echo !empty($medico['linkedin']) ? '<a href="' . htmlspecialchars($medico['linkedin']) . '" target="_blank">' . htmlspecialchars($medico['linkedin']) . '</a>' : 'No especificado'; ?></p>
                                </div>
                                <?php if (!empty($medico['facebook']) || !empty($medico['instagram']) || !empty($medico['tiktok'])): ?>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-bold">Redes Sociales</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php if (!empty($medico['facebook'])): ?>
                                        <a href="<?php echo htmlspecialchars($medico['facebook']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                            <i class="fab fa-facebook me-1"></i>Facebook
                                        </a>
                                        <?php endif; ?>
                                        <?php if (!empty($medico['instagram'])): ?>
                                        <a href="<?php echo htmlspecialchars($medico['instagram']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                            <i class="fab fa-instagram me-1"></i>Instagram
                                        </a>
                                        <?php endif; ?>
                                        <?php if (!empty($medico['tiktok'])): ?>
                                        <a href="<?php echo htmlspecialchars($medico['tiktok']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                            <i class="fab fa-tiktok me-1"></i>TikTok
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Educación -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                                        <i class="fas fa-graduation-cap me-2"></i>Educación
                                    </h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Universidad (Medicina General)</label>
                                    <p><?php echo htmlspecialchars($medico['universidad']); ?></p>
                                    <small class="text-muted">
                                        <?php echo $medico['ano_inicio_universidad'] ? htmlspecialchars($medico['ano_inicio_universidad']) : ''; ?>
                                        <?php echo ($medico['ano_inicio_universidad'] && $medico['ano_fin_universidad']) ? ' - ' : ''; ?>
                                        <?php echo $medico['ano_fin_universidad'] ? htmlspecialchars($medico['ano_fin_universidad']) : htmlspecialchars($medico['ano_graduacion']); ?>
                                    </small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Cédula Profesional General</label>
                                    <p><?php echo htmlspecialchars($medico['cedula_profesional']); ?></p>
                                </div>
                                <?php if (!empty($medico['universidad_especialidad'])): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Universidad (Especialidad)</label>
                                    <p><?php echo htmlspecialchars($medico['universidad_especialidad']); ?></p>
                                    <small class="text-muted">
                                        <?php echo $medico['ano_inicio_especialidad'] ? htmlspecialchars($medico['ano_inicio_especialidad']) : ''; ?>
                                        <?php echo ($medico['ano_inicio_especialidad'] && $medico['ano_fin_especialidad']) ? ' - ' : ''; ?>
                                        <?php echo $medico['ano_fin_especialidad'] ? htmlspecialchars($medico['ano_fin_especialidad']) : ''; ?>
                                    </small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Cédula de Especialidad</label>
                                    <p><?php echo !empty($medico['cedula_especialidad']) ? htmlspecialchars($medico['cedula_especialidad']) : 'No especificado'; ?></p>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($medico['permiso_cofepris'])): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Permiso COFEPRIS</label>
                                    <p><?php echo htmlspecialchars($medico['permiso_cofepris']); ?></p>
                                    <?php if ($medico['ano_cofepris']): ?>
                                    <small class="text-muted">Año de obtención: <?php echo htmlspecialchars($medico['ano_cofepris']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Años de Experiencia</label>
                                    <p><?php echo htmlspecialchars($medico['experiencia_anos'] ?? 'No especificado'); ?></p>
                                </div>
                            </div>

                            <!-- Consultorios -->
                            <?php if (!empty($medico['consultorios'])): ?>
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                                        <i class="fas fa-hospital me-2"></i>Consultorios
                                    </h5>
                                </div>
                                <?php foreach ($medico['consultorios'] as $consultorio): ?>
                                <div class="col-md-12 mb-3">
                                    <div class="card border-start border-4 <?php echo $consultorio['es_principal'] ? 'border-primary' : 'border-secondary'; ?>">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <?php echo htmlspecialchars($consultorio['nombre_consultorio']); ?>
                                                <?php if ($consultorio['es_principal']): ?>
                                                <span class="badge bg-primary ms-2">Principal</span>
                                                <?php endif; ?>
                                                <?php if ($consultorio['institucion_nombre']): ?>
                                                <span class="badge bg-info ms-2">Institución</span>
                                                <?php endif; ?>
                                            </h6>
                                            <?php if ($consultorio['direccion']): ?>
                                            <p class="mb-1"><i class="fas fa-map-marker-alt me-2 text-muted"></i><?php echo htmlspecialchars($consultorio['direccion']); ?></p>
                                            <?php endif; ?>
                                            <?php if ($consultorio['telefono']): ?>
                                            <p class="mb-1"><i class="fas fa-phone me-2 text-muted"></i><?php echo htmlspecialchars($consultorio['telefono']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($consultorio['horario'])): ?>
                                            <p class="mb-0"><i class="fas fa-clock me-2 text-muted"></i><?php echo nl2br(htmlspecialchars($consultorio['horario'])); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                            <!-- Biografía -->
                            <?php if (!empty($medico['biografia'])): ?>
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                                        <i class="fas fa-file-alt me-2"></i>Biografía
                                    </h5>
                                    <p><?php echo nl2br(htmlspecialchars($medico['biografia'])); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Idiomas y Servicios -->
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Idiomas</label>
                                    <?php
                                    $idiomas = !empty($medico['idiomas_hablados']) ? json_decode($medico['idiomas_hablados'], true) : [];
                                    if (!empty($idiomas)): 
                                    ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($idiomas as $idioma): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($idioma); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php else: ?>
                                    <p>No especificado</p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Servicios Ofrecidos</label>
                                    <?php
                                    $servicios = !empty($medico['servicios_ofrecidos']) ? json_decode($medico['servicios_ofrecidos'], true) : [];
                                    if (!empty($servicios)): 
                                    ?>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($servicios as $servicio): ?>
                                        <div class="border rounded p-2">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <strong><?php echo htmlspecialchars($servicio['nombre'] ?? $servicio); ?></strong>
                                                <?php if (isset($servicio['precio']) && $servicio['precio'] > 0): ?>
                                                <span class="badge bg-success">$<?php echo number_format($servicio['precio'], 2); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($servicio['descripcion'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($servicio['descripcion']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php else: ?>
                                    <p>No especificado</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Fechas -->
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Fecha de Creación</label>
                                    <p><?php echo date('d/m/Y H:i', strtotime($medico['fecha_creacion'])); ?></p>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Última Actualización</label>
                                    <p><?php echo date('d/m/Y H:i', strtotime($medico['fecha_actualizacion'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Variables globales
        let consultorioCounter = <?php echo $action === 'edit' && !empty($medico['consultorios']) ? count($medico['consultorios']) : 1; ?>;
        let selectedFiles = []; // Archivos seleccionados para la galería
        
        // Inicializar todo cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            initUserSearch();
            initFormValidation();
            initPhotoPreview();
            initGaleriaPreview();
            initExperienceCalculation();
            initConsultorioToggles();
            
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true
            });
            
            // Toggle sidebar
            document.getElementById('toggleSidebar').addEventListener('click', function() {
                document.getElementById('sidebar').classList.toggle('collapsed');
                document.getElementById('main').classList.toggle('expanded');
            });
            
            // Atajo de teclado Ctrl+S para guardar
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    const form = document.getElementById('medicoForm');
                    if (form) {
                        form.dispatchEvent(new Event('submit'));
                    }
                }
            });
        });
        
        // Función mejorada para el buscador de usuarios
        function initUserSearch() {
            const searchInput = document.getElementById('usuario-search');
            const hiddenInput = document.getElementById('usuario_id');
            const dropdown = document.getElementById('usuario-dropdown');
            const loadingIndicator = document.getElementById('loading-indicator');

            if (!searchInput) return;

            let users = [];
            let searchTimeout = null;
            let currentAbortController = null;

            // Función auxiliar para obtener iniciales
            function getInitials(nombre, apellido) {
                const n = nombre ? nombre.charAt(0).toUpperCase() : '';
                const a = apellido ? apellido.charAt(0).toUpperCase() : '';
                return n + a;
            }

            // Función auxiliar para escapar HTML
            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            // Búsqueda con debouncing
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();

                // Limpiar el valor oculto cuando el usuario escribe
                hiddenInput.value = '';

                // Cancelar búsqueda previa
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }

                // Cancelar request anterior si existe
                if (currentAbortController) {
                    currentAbortController.abort();
                }

                // Si es muy corto, ocultar dropdown
                if (query.length < 2) {
                    dropdown.style.display = 'none';
                    loadingIndicator.style.display = 'none';
                    return;
                }

                // Mostrar indicador de carga
                loadingIndicator.style.display = 'block';

                // Debouncing: esperar 300ms antes de buscar
                searchTimeout = setTimeout(() => {
                    buscarUsuarios(query);
                }, 300);
            });

            // Función para buscar usuarios
            function buscarUsuarios(query) {
                currentAbortController = new AbortController();

                fetch(`?search_users=1&q=${encodeURIComponent(query)}`, {
                    signal: currentAbortController.signal
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error en la búsqueda');
                        }
                        return response.json();
                    })
                    .then(data => {
                        users = data;
                        loadingIndicator.style.display = 'none';
                        mostrarResultados();
                    })
                    .catch(error => {
                        if (error.name !== 'AbortError') {
                            console.error('Error:', error);
                            loadingIndicator.style.display = 'none';
                            mostrarError();
                        }
                    });
            }

            // Mostrar resultados mejorados
            function mostrarResultados() {
                if (users.length === 0) {
                    dropdown.innerHTML = `
                        <div class="search-empty-state">
                            <i class="fas fa-user-slash"></i>
                            <p><strong>No se encontraron usuarios</strong></p>
                            <p style="font-size: 0.8rem; margin-top: 0.25rem;">
                                Intenta con otro término de búsqueda
                            </p>
                        </div>
                    `;
                } else {
                    dropdown.innerHTML = users.map(user => {
                        const nombre = escapeHtml(user.nombre || '');
                        const apellido = escapeHtml(user.apellido || '');
                        const email = escapeHtml(user.email || '');
                        const initials = getInitials(user.nombre, user.apellido);

                        // Determinar badge según el estado del perfil
                        let badgeHtml = '';
                        if (user.estado_perfil === 'sin_perfil') {
                            badgeHtml = `
                                <span class="user-badge" style="background-color: #d1ecf1; color: #0c5460;">
                                    <i class="fas fa-user-plus me-1"></i>Sin perfil
                                </span>
                            `;
                        } else if (user.estado_perfil === 'incompleto') {
                            badgeHtml = `
                                <span class="user-badge" style="background-color: #fff3cd; color: #856404;">
                                    <i class="fas fa-exclamation-circle me-1"></i>Perfil incompleto
                                </span>
                            `;
                        }

                        return `
                            <div class="user-search-item" onclick="seleccionarUsuario(${user.id}, '${nombre.replace(/'/g, "\\'")}', '${apellido.replace(/'/g, "\\'")}', '${email.replace(/'/g, "\\'")}')">
                                <div class="user-avatar">${initials}</div>
                                <div class="user-details">
                                    <div class="user-name">
                                        ${nombre} ${apellido}
                                        ${badgeHtml}
                                    </div>
                                    <div class="user-email">
                                        <i class="fas fa-envelope"></i>
                                        ${email}
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                }
                dropdown.style.display = 'block';
            }

            // Mostrar error
            function mostrarError() {
                dropdown.innerHTML = `
                    <div class="search-empty-state">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                        <p><strong>Error al buscar usuarios</strong></p>
                        <p style="font-size: 0.8rem; margin-top: 0.25rem;">
                            Por favor, intenta de nuevo
                        </p>
                    </div>
                `;
                dropdown.style.display = 'block';
            }

            // Ocultar dropdown al hacer click fuera
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.user-search-container')) {
                    dropdown.style.display = 'none';
                }
            });

            // Limpiar al hacer focus si ya hay un usuario seleccionado
            searchInput.addEventListener('focus', function() {
                if (hiddenInput.value && this.value) {
                    // Mostrar dropdown si hay resultados previos
                    if (dropdown.innerHTML && users.length > 0) {
                        dropdown.style.display = 'block';
                    }
                }
            });
        }

        // Función global para seleccionar usuario
        function seleccionarUsuario(id, nombre, apellido, email) {
            const searchInput = document.getElementById('usuario-search');
            const hiddenInput = document.getElementById('usuario_id');
            const dropdown = document.getElementById('usuario-dropdown');

            searchInput.value = `${nombre} ${apellido} (${email})`;
            hiddenInput.value = id;
            dropdown.style.display = 'none';

            // Agregar feedback visual
            searchInput.classList.add('is-valid');
            setTimeout(() => {
                searchInput.classList.remove('is-valid');
            }, 1500);
        }
        
        // Inicializar validación del formulario
        function initFormValidation() {
            let formChanged = false;
            const form = document.getElementById('medicoForm');
            if (!form) return;
            
            // Validación del usuario seleccionado
            form.addEventListener('submit', function(e) {
                const usuarioId = document.getElementById('usuario_id');
                if (usuarioId && !usuarioId.value && window.location.search.includes('action=create')) {
                    e.preventDefault();
                    alert('Por favor selecciona un usuario válido');
                    document.getElementById('usuario-search').focus();
                    return false;
                }
            });

            const inputs = form.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                input.addEventListener('change', () => formChanged = true);
                input.addEventListener('input', () => formChanged = true);
            });

            window.addEventListener('beforeunload', function(e) {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            form.addEventListener('submit', function() {
                formChanged = false;
            });
        }
        
        // Preview de foto de perfil
        function initPhotoPreview() {
            const photoInput = document.querySelector('input[name="foto_perfil"]');
            if (!photoInput) return;
            
            photoInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.getElementById('photoPreview');
                        if (preview.classList.contains('photo-preview')) {
                            preview.innerHTML = '';
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = 'Preview';
                            img.classList.add('photo-preview');
                            preview.appendChild(img);
                        } else {
                            preview.src = e.target.result;
                        }
                    }
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Auto calcular años de experiencia
        function initExperienceCalculation() {
            const anoGraduacionInput = document.querySelector('input[name="ano_fin_universidad"]');
            const anosExperienciaInput = document.querySelector('input[name="anos_experiencia"]');
            
            if (!anoGraduacionInput || !anosExperienciaInput) return;
            
            anoGraduacionInput.addEventListener('change', calcularExperiencia);
            anosExperienciaInput.addEventListener('input', function() {
                // Si el usuario ingresa un valor manualmente, no calcular automáticamente
                if (this.value !== '') {
                    anoGraduacionInput.removeEventListener('change', calcularExperiencia);
                } else {
                    anoGraduacionInput.addEventListener('change', calcularExperiencia);
                }
            });
            
            function calcularExperiencia() {
                if (anoGraduacionInput.value && !anosExperienciaInput.value) {
                    const anoActual = new Date().getFullYear();
                    const anosExp = anoActual - parseInt(anoGraduacionInput.value);
                    if (anosExp >= 0) {
                        anosExperienciaInput.value = anosExp;
                    }
                }
            }
        }

        // Función para verificar cédula profesional
        function verificarCedulaProfesional() {
            const cedulaInput = document.getElementById('cedula_general');
            const btnVerificar = document.getElementById('verificar_cedula_btn');
            const resultadoDiv = document.getElementById('cedula_resultado');

            const cedula = cedulaInput.value.trim();

            if (!cedula) {
                mostrarResultadoVerificacion('warning', 'Por favor ingresa un número de cédula');
                return;
            }

            // Obtener nombre del médico para verificación
            const nombre = document.querySelector('input[name="nombre"]')?.value || '';
            const apellido = document.querySelector('input[name="apellido"]')?.value || '';

            // Mostrar estado de carga
            btnVerificar.disabled = true;
            btnVerificar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
            resultadoDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-circle-notch fa-spin me-2"></i>Consultando el Registro Nacional de Profesionistas...</div>';

            // Hacer petición AJAX
            fetch('verificar_cedula.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `cedula=${encodeURIComponent(cedula)}&nombre=${encodeURIComponent(nombre)}&apellido=${encodeURIComponent(apellido)}`
            })
            .then(response => response.json())
            .then(data => {
                btnVerificar.disabled = false;
                btnVerificar.innerHTML = '<i class="fas fa-shield-alt"></i> Verificar';

                if (data.success && data.verificado) {
                    // Cédula verificada exitosamente
                    let html = `
                        <div class="alert alert-success">
                            <h6 class="alert-heading">
                                <i class="fas fa-check-circle me-2"></i>
                                Cédula Profesional Verificada
                            </h6>
                            <hr>
                            <p class="mb-2"><strong>Nombre:</strong> ${data.datos.nombre}</p>
                            <p class="mb-2"><strong>Título:</strong> ${data.datos.titulo}</p>
                            <p class="mb-2"><strong>Institución:</strong> ${data.datos.institucion}</p>
                            ${data.datos.fecha_expedicion ? `<p class="mb-2"><strong>Fecha de expedición:</strong> ${data.datos.fecha_expedicion}</p>` : ''}
                            <small class="text-muted d-block mt-2">Fuente: ${data.fuente}</small>
                    `;

                    // Mostrar advertencia si el nombre no coincide
                    if (data.advertencia) {
                        html += `
                            <div class="alert alert-warning mt-2 mb-0">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                ${data.advertencia}
                                <br><small>Coincidencia: ${data.coincidencia}</small>
                            </div>
                        `;
                    } else if (data.coincidencia) {
                        html += `<small class="text-success d-block mt-2"><i class="fas fa-check me-1"></i>Nombre coincide (${data.coincidencia})</small>`;
                    }

                    html += `</div>`;
                    resultadoDiv.innerHTML = html;

                    // Marcar el campo como verificado visualmente
                    cedulaInput.classList.remove('is-invalid');
                    cedulaInput.classList.add('is-valid');

                } else if (data.success && data.verificado === 'pendiente' && data.servicio_disponible === false) {
                    // Servicio de SEP no disponible - Ofrecer verificación manual
                    resultadoDiv.innerHTML = `
                        <div class="alert alert-warning">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Servicio de la SEP No Disponible
                            </h6>
                            <p class="mb-2">${data.message}</p>
                            <hr>
                            <p class="mb-2"><strong>Verificación Manual:</strong></p>
                            <ol class="mb-2">
                                <li>Abre el portal de cédulas profesionales de la SEP</li>
                                <li>Busca la cédula: <strong>${cedula}</strong></li>
                                <li>Verifica que el nombre coincida con: <strong>${nombre} ${apellido}</strong></li>
                                <li>Marca manualmente como verificado si coincide</li>
                            </ol>
                            <a href="https://www.cedulaprofesional.sep.gob.mx/cedula/presidencia/indexAvanzada.action"
                               target="_blank"
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-external-link-alt me-1"></i>
                                Ir al Portal de la SEP
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-success ms-2"
                                    onclick="marcarComoVerificadoManual()">
                                <i class="fas fa-check me-1"></i>
                                Marcar como Verificado Manualmente
                            </button>
                        </div>
                    `;
                    cedulaInput.classList.remove('is-valid', 'is-invalid');

                } else if (data.success && !data.verificado) {
                    // Cédula no encontrada
                    resultadoDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <h6 class="alert-heading">
                                <i class="fas fa-times-circle me-2"></i>
                                Cédula No Encontrada
                            </h6>
                            <p class="mb-0">${data.message}</p>
                            <small class="text-muted d-block mt-2">Verifica que el número de cédula sea correcto</small>
                        </div>
                    `;
                    cedulaInput.classList.remove('is-valid');
                    cedulaInput.classList.add('is-invalid');

                } else {
                    // Error en la verificación
                    resultadoDiv.innerHTML = `
                        <div class="alert alert-warning">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No se pudo verificar
                            </h6>
                            <p class="mb-0">${data.message}</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                btnVerificar.disabled = false;
                btnVerificar.innerHTML = '<i class="fas fa-shield-alt"></i> Verificar';
                resultadoDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Error de conexión. Por favor intenta de nuevo.
                    </div>
                `;
            });
        }

        function mostrarResultadoVerificacion(tipo, mensaje) {
            const resultadoDiv = document.getElementById('cedula_resultado');
            const alertClass = tipo === 'success' ? 'alert-success' : tipo === 'warning' ? 'alert-warning' : 'alert-danger';
            resultadoDiv.innerHTML = `<div class="alert ${alertClass}">${mensaje}</div>`;
        }

        // Función para marcar cédula como verificada manualmente
        function marcarComoVerificadoManual() {
            const cedulaInput = document.getElementById('cedula_general');
            const resultadoDiv = document.getElementById('cedula_resultado');

            if (!cedulaInput.value.trim()) {
                alert('Por favor ingresa una cédula primero');
                return;
            }

            if (!confirm('¿Confirmaste que la cédula es válida en el portal de la SEP?\n\nAl marcar como verificada, estás certificando que verificaste manualmente la información.')) {
                return;
            }

            // Marcar visualmente como verificado
            cedulaInput.classList.remove('is-invalid');
            cedulaInput.classList.add('is-valid');

            resultadoDiv.innerHTML = `
                <div class="alert alert-info">
                    <h6 class="alert-heading">
                        <i class="fas fa-check-circle me-2"></i>
                        Marcado como Verificado Manualmente
                    </h6>
                    <p class="mb-0">La cédula ha sido marcada como verificada. Se guardará al enviar el formulario.</p>
                    <small class="text-muted d-block mt-2">Verificación manual - Pendiente de guardar</small>
                </div>
            `;

            // Agregar campo hidden para indicar verificación manual
            let hiddenField = document.getElementById('cedula_verificada_manual');
            if (!hiddenField) {
                hiddenField = document.createElement('input');
                hiddenField.type = 'hidden';
                hiddenField.id = 'cedula_verificada_manual';
                hiddenField.name = 'cedula_verificada_manual';
                hiddenField.value = '1';
                cedulaInput.parentNode.appendChild(hiddenField);
            }
        }

        // Inicializar toggles de consultorios
        function initConsultorioToggles() {
            document.addEventListener('change', function(e) {
                if (e.target.matches('.consultorio-tipo-select')) {
                    const index = e.target.dataset.index;
                    const selector = document.getElementById('institucionSelector' + index);
                    
                    if (e.target.value === 'institucion') {
                        selector.classList.add('active');
                    } else {
                        selector.classList.remove('active');
                    }
                }
            });
        }
        
        // Funciones para campos dinámicos
        function addField(containerId, fieldName) {
            const container = document.getElementById(containerId);
            const fieldCount = container.querySelectorAll('.dynamic-field').length;
            
            const fieldDiv = document.createElement('div');
            fieldDiv.className = 'dynamic-field mb-2';
            fieldDiv.innerHTML = `
                <div class="field-group">
                    <div class="form-group">
                        <input type="text" name="${fieldName}[]" class="form-control" placeholder="${fieldName === 'idiomas' ? 'Idioma' : 'Servicio'}">
                    </div>
                </div>
                <button type="button" class="btn-remove" onclick="removeField(this)"><i class="fas fa-times"></i></button>
            `;
            
            container.appendChild(fieldDiv);
        }
        
        function addServicio() {
            const container = document.getElementById('serviciosContainer');
            const fieldCount = container.querySelectorAll('.dynamic-field').length;
            
            const fieldDiv = document.createElement('div');
            fieldDiv.className = 'dynamic-field mb-3';
            fieldDiv.innerHTML = `
                <div class="field-group">
                    <div class="form-group">
                        <label class="form-label">Nombre del Servicio</label>
                        <input type="text" name="servicios[]" class="form-control" placeholder="Ej: Consulta General, Cirugía, etc.">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Precio ($)</label>
                        <input type="number" name="servicios_precios[]" class="form-control" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="form-group" style="flex: 2;">
                        <label class="form-label">Descripción del Servicio</label>
                        <textarea name="servicios_descripciones[]" class="form-control" rows="2" placeholder="Describe brevemente en qué consiste este servicio..."></textarea>
                    </div>
                </div>
                <button type="button" class="btn-remove" onclick="removeField(this)"><i class="fas fa-times"></i></button>
            `;
            
            container.appendChild(fieldDiv);
        }

        function addCertificacion() {
            const container = document.getElementById('certificacionesContainer');
            const currentYear = new Date().getFullYear();

            const fieldDiv = document.createElement('div');
            fieldDiv.className = 'dynamic-field mb-3';
            fieldDiv.innerHTML = `
                <div class="field-group">
                    <div class="form-group">
                        <label class="form-label">Institución</label>
                        <input type="text" name="cert_instituciones[]" class="form-control" placeholder="Institución que otorgó la certificación">
                    </div>

                    <div class="form-group" style="flex: 2;">
                        <label class="form-label">Nombre de la Certificación</label>
                        <input type="text" name="cert_nombres[]" class="form-control" placeholder="Ej: Certificación en Cirugía Laparoscópica">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Año</label>
                        <input type="number" name="cert_anos[]" class="form-control" min="1950" max="${currentYear}" placeholder="${currentYear}">
                    </div>
                </div>
                <button type="button" class="btn-remove" onclick="removeField(this)"><i class="fas fa-times"></i></button>
            `;

            container.appendChild(fieldDiv);
        }

        function addConsultorio() {
            const container = document.getElementById('consultoriosContainer');
            consultorioCounter++;
            
            const fieldDiv = document.createElement('div');
            fieldDiv.className = 'dynamic-field mb-3';
            fieldDiv.innerHTML = `
                <div class="field-group">
                    <div class="form-group">
                        <label class="form-label">Nombre del Consultorio</label>
                        <input type="text" name="consultorios[]" class="form-control" placeholder="Nombre del consultorio">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Tipo</label>
                        <select name="consultorios_tipos[]" class="form-control consultorio-tipo-select" data-index="${consultorioCounter}">
                            <option value="manual">Manual</option>
                            <option value="institucion">Institución Existente</option>
                        </select>
                    </div>
                    
                    <div class="form-group consultorio-selector" id="institucionSelector${consultorioCounter}">
                        <label class="form-label">Seleccionar Institución</label>
                        <select name="consultorios_instituciones[]" class="form-control">
                            <option value="0">Seleccionar institución</option>
                            <?php foreach ($instituciones as $inst): ?>
                            <option value="<?php echo $inst['id']; ?>"><?php echo htmlspecialchars($inst['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="consultorios_direcciones[]" class="form-control" placeholder="Dirección completa del consultorio">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Teléfono del Consultorio</label>
                        <input type="tel" name="consultorios_telefonos[]" class="form-control" placeholder="Teléfono del consultorio">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Horario de Atención</label>
                        <textarea name="consultorios_horarios[]" class="form-control" rows="2" placeholder="Ej: Lunes a Viernes 9:00 - 18:00"></textarea>
                    </div>
                </div>
                <button type="button" class="btn-remove" onclick="removeField(this)"><i class="fas fa-times"></i></button>
            `;
            
            container.appendChild(fieldDiv);
        }
        
        function removeField(button) {
            const fieldDiv = button.closest('.dynamic-field');
            fieldDiv.remove();
        }
        
        // Función para mostrar modal de eliminación
        function showDeleteModal(medicoId, nombreMedico) {
            const modalHtml = `
                <div class="modal fade" id="deleteModalActive" tabindex="-1" style="z-index: 9999 !important;">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content" style="z-index: 10000 !important;">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">Confirmar Eliminación</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body text-center">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <p>¿Estás seguro de que deseas eliminar al médico <strong>${nombreMedico}</strong>?</p>
                                <p class="text-muted">Esta acción no se puede deshacer.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="id" value="${medicoId}">
                                    <button type="submit" name="action" value="delete" class="btn btn-danger">
                                        <i class="fas fa-trash me-1"></i>Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Remover modal anterior si existe
            const existingModal = document.getElementById('deleteModalActive');
            if (existingModal) {
                existingModal.remove();
            }

            // Agregar nuevo modal al DOM
            document.body.insertAdjacentHTML('beforeend', modalHtml);

            // Mostrar modal
            const modal = new bootstrap.Modal(document.getElementById('deleteModalActive'));
            modal.show();

            // Limpiar modal del DOM cuando se cierre
            document.getElementById('deleteModalActive').addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        }
        
        // Función para eliminar imagen de galería
        function removeGaleriaImage(button) {
            const item = button.closest('.galeria-item');
            if (item) {
                // Si es una imagen nueva, removerla de la lista de archivos
                if (item.hasAttribute('data-new')) {
                    const fileIndex = parseInt(item.getAttribute('data-file-index'));
                    if (!isNaN(fileIndex) && typeof selectedFiles !== 'undefined' && selectedFiles.length > fileIndex) {
                        selectedFiles.splice(fileIndex, 1);
                        console.log('Removiendo archivo con índice:', fileIndex);
                        // Actualizar índices de los elementos restantes
                        document.querySelectorAll('.galeria-item[data-new]').forEach((el, idx) => {
                            const currentIndex = parseInt(el.getAttribute('data-file-index'));
                            if (currentIndex > fileIndex) {
                                el.setAttribute('data-file-index', (currentIndex - 1).toString());
                            }
                        });
                    }
                }
        
                item.remove();
                updateImageCount();
        
                // Re-habilitar el input si ahora hay menos de 4 imágenes
                const currentCount = document.querySelectorAll('.galeria-item').length;
                const input = document.getElementById('galeriaInput');
                if (currentCount < 4) {
                    input.disabled = false;
                }
            }
        }

        // Actualizar contador de imágenes
        function updateImageCount() {
            const items = document.querySelectorAll('.galeria-item');
            const count = items.length;
    
            console.log(`updateImageCount llamado. Total elementos: ${count}`);
    
            // Debug detallado de cada elemento
            items.forEach((item, i) => {
                const isExisting = item.hasAttribute('data-existing');
                const isNew = item.hasAttribute('data-new');
                console.log(`  Elemento ${i}: existing=${isExisting}, new=${isNew}`);
            });
    
            const counter = document.getElementById('imageCount');
            if (counter) {
                counter.textContent = count;
                console.log(`Contador visual actualizado a: ${count}`);
            }
    
            const input = document.getElementById('galeriaInput');
            if (input) {
                const shouldDisable = count >= 4;
                input.disabled = shouldDisable;
                input.style.opacity = shouldDisable ? '0.5' : '1';
        
                console.log(`Input ${shouldDisable ? 'DESHABILITADO' : 'HABILITADO'}. Count: ${count}/4`);
            }
        }

        function initGaleriaPreview() {
        const galeriaInput = document.getElementById('galeriaInput');
        if (!galeriaInput) return;
    
        updateImageCount();
    
        galeriaInput.addEventListener('change', function(e) {
            console.log('=== INICIANDO PROCESAMIENTO ===');
            const files = Array.from(e.target.files);
            const preview = document.getElementById('galeriaPreview');
        
            console.log('Archivos seleccionados:', files.length);
            files.forEach((file, i) => {
                console.log(`Archivo ${i}: ${file.name} (${file.size} bytes)`);
            });
        
            // Contar imágenes ANTES de agregar nuevas
            const existingItems = preview.querySelectorAll('.galeria-item');
            console.log('Imágenes existentes:', existingItems.length);
        
            // Separar existentes vs nuevas
            const existingCount = Array.from(existingItems).filter(item => 
                item.hasAttribute('data-existing')
            ).length;
            const newCount = Array.from(existingItems).filter(item => 
                item.hasAttribute('data-new')
            ).length;
        
            console.log(`Existentes: ${existingCount}, Nuevas previas: ${newCount}, Total actual: ${existingItems.length}`);
        
            // Verificar espacio disponible
            const spaceAvailable = 4 - existingItems.length;
            console.log(`Espacio disponible: ${spaceAvailable}`);
        
            if (files.length > spaceAvailable) {
                alert(`Solo puedes agregar ${spaceAvailable} imagen(es) más. Has seleccionado ${files.length}.`);
                e.target.value = '';    
                return;
            }
        
            // Agregar archivos a la lista de seleccionados
            const startIndex = selectedFiles.length;
            selectedFiles = selectedFiles.concat(files);
        
            // Procesar cada archivo
            files.forEach((file, index) => {
                console.log(`--- Procesando archivo ${index + 1}/${files.length}: ${file.name} ---`);
                
                // Calcular el índice del archivo antes del callback asíncrono
                const fileIndex = startIndex + index;
                
                const reader = new FileReader();
                reader.onload = function(readerEvent) {
                    console.log(`FileReader completado para: ${file.name}`);
                    
                    const div = document.createElement('div');
                    div.className = 'position-relative galeria-item';
                    div.setAttribute('data-new', 'true');
                    div.setAttribute('data-file-index', fileIndex.toString());
                    div.innerHTML = `
                        <img src="${readerEvent.target.result}" alt="Nueva imagen" class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0" onclick="removeGaleriaImage(this)" style="transform: translate(50%, -50%); border-radius: 50%; width: 25px; height: 25px; padding: 0; line-height: 1;">
                        <i class="fas fa-times" style="font-size: 10px;"></i>
                    </button>
                    <div class="position-absolute bottom-0 start-0 bg-success text-white px-1" style="font-size: 10px; border-radius: 0 4px 0 0;">
                        NUEVA
                    </div>
                `;
                
                preview.appendChild(div);
                
                const newTotal = document.querySelectorAll('.galeria-item').length;
                console.log(`Imagen agregada. Total ahora: ${newTotal}`);
                
                updateImageCount();
            };
            
            reader.onerror = function() {
                console.error(`Error leyendo archivo: ${file.name}`);
            };
            
            reader.readAsDataURL(file);
        });
        
        // Limpiar el input después de procesar
        e.target.value = '';
    });
            
            // Interceptar el envío del formulario para agregar los archivos
            const form = document.getElementById('medicoForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                // Verificar si hay archivos seleccionados
                if (typeof selectedFiles !== 'undefined' && selectedFiles.length > 0) {
                    console.log('Enviando formulario con archivos:', selectedFiles.length);
                    
                    // Crear un nuevo input file con los archivos seleccionados
                        const dt = new DataTransfer();
                        selectedFiles.forEach(file => dt.items.add(file));
                        galeriaInput.files = dt.files;
                        
                        console.log('Archivos asignados al input:', galeriaInput.files.length);
                } else {
                    console.log('No hay archivos nuevos para enviar');
                    }
                });
            }
        }
    </script>
    <script>
    // Debug para consultorios
    document.addEventListener('DOMContentLoaded', function() {
        // Agregar evento para debug del formulario
        const form = document.getElementById('medicoForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                console.log('=== DEBUG CONSULTORIOS ===');
            
                // Verificar todos los campos de consultorios
                const consultorios = document.querySelectorAll('input[name="consultorios[]"]');
                const tipos = document.querySelectorAll('select[name="consultorios_tipos[]"]');
                const direcciones = document.querySelectorAll('input[name="consultorios_direcciones[]"]');
                const telefonos = document.querySelectorAll('input[name="consultorios_telefonos[]"]');
            
                console.log('Consultorios encontrados:', consultorios.length);
                console.log('Tipos encontrados:', tipos.length);
                console.log('Direcciones encontradas:', direcciones.length);
                console.log('Teléfonos encontrados:', telefonos.length);
            
                consultorios.forEach((input, index) => {
                    console.log(`Consultorio ${index}:`, input.value);
                });
            
                direcciones.forEach((input, index) => {
                    console.log(`Dirección ${index}:`, input.value);
                });
            
                // Verificar FormData
                const formData = new FormData(form);
                const consultoriosData = formData.getAll('consultorios[]');
                const direccionesData = formData.getAll('consultorios_direcciones[]');
            
                console.log('FormData consultorios:', consultoriosData);
                console.log('FormData direcciones:', direccionesData);
            
                // NO PREVENIR el envío, solo hacer debug
            });
        }
    });
    
    let especialidadCounter = <?php echo ($action === 'edit' && !empty($especialidades_medico)) ? count($especialidades_medico) : 1; ?>;

    function addEspecialidadCompleta() {
        const container = document.getElementById('especialidadesContainer');
    
        const sectionDiv = document.createElement('div');
        sectionDiv.className = 'education-section mb-4';
        sectionDiv.innerHTML = `
            <h6 class="education-title">
                <i class="fas fa-stethoscope me-2"></i>
                Especialidad Adicional ${especialidadCounter}
            </h6>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Especialidad</label>
                    <select name="especialidades[${especialidadCounter}][id]" class="form-control">
                        <option value="">Seleccionar especialidad</option>
                        <?php foreach ($especialidades as $especialidad): ?>
                        <option value="<?php echo $especialidad['id']; ?>">
                            <?php echo htmlspecialchars($especialidad['nombre']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="especialidades[${especialidadCounter}][es_principal]" value="0">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Universidad</label>
                    <input type="text" name="especialidades[${especialidadCounter}][universidad]" class="form-control" 
                        placeholder="Universidad donde estudió la especialidad">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Año de Inicio</label>
                    <input type="number" name="especialidades[${especialidadCounter}][ano_inicio]" class="form-control" 
                        min="1950" max="<?php echo date('Y'); ?>">
                </div>
            
                <div class="col-md-3 mb-3">
                    <label class="form-label">Año de Finalización</label>
                    <input type="number" name="especialidades[${especialidadCounter}][ano_fin]" class="form-control" 
                        min="1950" max="<?php echo date('Y'); ?>">
                </div>
            
                <div class="col-md-6 mb-3">
                    <label class="form-label">Cédula de Especialidad</label>
                    <input type="text" name="especialidades[${especialidadCounter}][cedula]" class="form-control" 
                        placeholder="Número de cédula">
                </div>
            </div>
        
            <button type="button" class="btn btn-sm btn-danger" onclick="removeEspecialidadSection(this)">
                <i class="fas fa-trash me-1"></i>Eliminar Especialidad
            </button>
        `;
    
        container.appendChild(sectionDiv);
        especialidadCounter++;
    }

    function removeEspecialidadSection(button) {
        const section = button.closest('.education-section');
        if (section) {
            section.remove();
        }
    }
    
    // Funciones para gestión de horarios con duración personalizada
    function addHorarioFranja(diaNum, diaNombre) {
        const container = document.getElementById(`horarios-dia-${diaNum}`);
    
        // Remover mensaje de "no hay horarios" si existe
        const noHorariosMsg = container.querySelector('.text-muted');
        if (noHorariosMsg) {
            noHorariosMsg.remove();
        }
    
        // Contar franjas existentes para este día
        const existingFranjas = container.querySelectorAll('.horario-franja').length;
    
        const franjaDiv = document.createElement('div');
        franjaDiv.className = 'horario-franja mb-3 p-3 border rounded bg-light';
        franjaDiv.innerHTML = `
            <div class="row align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Hora Inicio</label>
                    <input type="time" 
                           name="horarios[${diaNum}][${existingFranjas}][hora_inicio]" 
                           class="form-control" 
                           required>
                </div>
        
                <div class="col-md-3">
                    <label class="form-label">Hora Fin</label>
                    <input type="time" 
                           name="horarios[${diaNum}][${existingFranjas}][hora_fin]" 
                           class="form-control" 
                           required>
                </div>
            
                <div class="col-md-2">
                    <label class="form-label">
                        <i class="fas fa-clock me-1"></i>Duración cita
                    </label>
                    <select name="horarios[${diaNum}][${existingFranjas}][duracion_cita]" 
                            class="form-control">
                        <option value="15">15 min</option>
                        <option value="20">20 min</option>
                        <option value="30" selected>30 min</option>
                        <option value="45">45 min</option>
                        <option value="60">1 hora</option>
                        <option value="90">1.5 horas</option>
                        <option value="120">2 horas</option>
                    </select>
                    <small class="text-muted">Duración de cada cita</small>
                </div>
            
                <div class="col-md-3">
                    <label class="form-label">Consultorio</label>
                    <select name="horarios[${diaNum}][${existingFranjas}][ubicacion_id]" class="form-control ubicacion-select">
                        <option value="">Todos los consultorios</option>
                        ${getConsultoriosOptions()}
                    </select>
                </div>
            
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeHorarioFranja(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            
            <div class="row mt-2">
                <div class="col-12">
                    <div class="alert alert-info alert-sm mb-0 py-2">
                        <i class="fas fa-info-circle me-1"></i>
                        <small>
                            <strong>Ejemplo:</strong> Si estableces 30 minutos, se generarán citas cada 30 min (9:00, 9:30, 10:00, etc.)
                        </small>
                    </div>
                </div>
            </div>
        `;
        
            container.appendChild(franjaDiv);
    }

    function removeHorarioFranja(button) {
        const franja = button.closest('.horario-franja');
        const container = franja.parentElement;
        
        franja.remove();
        
        // Si no quedan franjas, mostrar mensaje
        if (container.querySelectorAll('.horario-franja').length === 0) {
            container.innerHTML = `
                <p class="text-muted text-center mb-0">
                    <i class="fas fa-calendar-times me-2"></i>No hay horarios configurados para este día
                </p>
            `;      
        }
    }

    function getConsultoriosOptions() {
        // Esta función se llenará dinámicamente con los consultorios
        // Por ahora retorna vacío, se actualizará cuando se agreguen consultorios
        return '';
    }
     </script>
</body>
</html>