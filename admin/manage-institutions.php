<?php
/**
 * Gestión de Instituciones - Doctor Frontera
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

// Prevenir caché del navegador para siempre mostrar datos frescos
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$db = getDB();
// Priorizar acción de POST sobre GET (para acciones como vincular/desvincular)
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$institucionId = $_POST['id'] ?? $_GET['id'] ?? null;
$message = '';
$messageType = 'info';

// Manejar AJAX para agregar tipo
if (isset($_POST['ajax_add_tipo']) && $_POST['ajax_add_tipo'] === '1') {
    header('Content-Type: application/json');
    
    $nuevoTipo = trim($_POST['nuevo_tipo'] ?? '');
    
    if (empty($nuevoTipo)) {
        echo json_encode(['success' => false, 'message' => 'El tipo no puede estar vacío']);
        exit;
    }
    
    // Obtener tipos actuales
    try {
        $result = $db->select("SHOW COLUMNS FROM instituciones LIKE 'tipo'");
        preg_match('/enum\((.*)\)/i', $result[0]['Type'], $matches);
        $tiposActuales = array_map(function($v) {
            return trim($v, "'\"");
        }, str_getcsv($matches[1], ',', "'"));
        
        // Verificar si ya existe
        if (in_array($nuevoTipo, $tiposActuales)) {
            echo json_encode(['success' => false, 'message' => 'Este tipo ya existe']);
            exit;
        }
        
        // Agregar el nuevo tipo
        $tiposActuales[] = $nuevoTipo;
        $enumList = "'" . implode("','", array_map(function($t) use ($db) {
            return str_replace("'", "''", $t);
        }, $tiposActuales)) . "'";
        
        $alterQuery = "ALTER TABLE instituciones MODIFY COLUMN tipo ENUM($enumList) NOT NULL DEFAULT 'Clínica'";
        $db->execute($alterQuery);
        
        echo json_encode(['success' => true, 'tipo' => $nuevoTipo, 'message' => 'Tipo agregado exitosamente']);
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'create' || $action === 'edit') {
            // Datos del formulario
            $data = [
                'nombre' => sanitize($_POST['nombre']),
                'tipo' => $_POST['tipo'],
                'descripcion' => sanitize($_POST['descripcion'] ?? ''),
                'direccion' => sanitize($_POST['direccion'] ?? ''),
                'ciudad' => sanitize($_POST['ciudad'] ?? ''),
                'estado' => sanitize($_POST['estado'] ?? ''),
                'telefono' => sanitize($_POST['telefono'] ?? ''),
                'email' => sanitize($_POST['email'] ?? ''),
                'sitio_web' => sanitize($_POST['sitio_web'] ?? ''),
                'horarios' => sanitize($_POST['horarios'] ?? ''),
                'whatsapp' => sanitize($_POST['whatsapp'] ?? ''),
                'facebook' => sanitize($_POST['facebook'] ?? ''),
                'instagram' => sanitize($_POST['instagram'] ?? ''),
                'twitter' => sanitize($_POST['twitter'] ?? ''),
                'rango_precios' => sanitize($_POST['rango_precios'] ?? ''),
                'video_youtube' => sanitize($_POST['video_youtube'] ?? '')
            ];
            
            // Subir logo si se proporciona
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['logo'], 'instituciones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['logo'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }
            
            // Subir foto principal si se proporciona
            if (isset($_FILES['foto_principal']) && $_FILES['foto_principal']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['foto_principal'], 'instituciones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['foto_principal'] = $upload['path'];
                }
            }

            // Subir fondo personalizado si se proporciona
            if (isset($_FILES['fondo_personalizado']) && $_FILES['fondo_personalizado']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['fondo_personalizado'], 'instituciones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['fondo_personalizado'] = $upload['path'];
                }
            }

            // Subir banner personalizado si se proporciona
            if (isset($_FILES['banner_personalizado']) && $_FILES['banner_personalizado']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['banner_personalizado'], 'instituciones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['banner_personalizado'] = $upload['path'];
                }
            }

            // Procesar video reel
            if ($action === 'edit' && $institucionId) {
                // Para edición, manejar video reel
                $video_actual = $db->selectOne("SELECT video_reel FROM instituciones WHERE id = ?", [$institucionId]);

                // Verificar si se marcó para eliminar el video
                if (isset($_POST['eliminar_video_reel']) && $_POST['eliminar_video_reel'] == '1') {
                    // Eliminar archivo físico si existe
                    if ($video_actual && !empty($video_actual['video_reel'])) {
                        $ruta_completa = UPLOAD_PATH . $video_actual['video_reel'];
                        if (file_exists($ruta_completa)) {
                            unlink($ruta_completa);
                        }
                    }
                    // IMPORTANTE: Forzar actualización a NULL
                    $data['video_reel'] = null;
                }
                // Verificar si se subió un nuevo video
                elseif (isset($_FILES['video_reel_file']) && $_FILES['video_reel_file']['error'] === UPLOAD_ERR_OK) {
                    $allowed_video_types = ['mp4', 'mov', 'webm'];
                    $upload = uploadFile($_FILES['video_reel_file'], 'videos', $allowed_video_types, 50);

                    if ($upload['success']) {
                        // Eliminar video anterior si existe
                        if ($video_actual && !empty($video_actual['video_reel'])) {
                            $ruta_completa = UPLOAD_PATH . $video_actual['video_reel'];
                            if (file_exists($ruta_completa)) {
                                unlink($ruta_completa);
                            }
                        }
                        $data['video_reel'] = $upload['path'];
                    }
                }
            } else {
                // Para creación, solo verificar si se subió video
                if (isset($_FILES['video_reel_file']) && $_FILES['video_reel_file']['error'] === UPLOAD_ERR_OK) {
                    $allowed_video_types = ['mp4', 'mov', 'webm'];
                    $upload = uploadFile($_FILES['video_reel_file'], 'videos', $allowed_video_types, 50);
                    if ($upload['success']) {
                        $data['video_reel'] = $upload['path'];
                    }
                }
            }

            // Subir galería de fotos (máximo 3)
            if (isset($_FILES['galeria_fotos']) && is_array($_FILES['galeria_fotos']['name'])) {
                $galeriaFotos = [];
                for ($i = 0; $i < min(3, count($_FILES['galeria_fotos']['name'])); $i++) {
                    if ($_FILES['galeria_fotos']['error'][$i] === UPLOAD_ERR_OK) {
                        $file = [
                            'name' => $_FILES['galeria_fotos']['name'][$i],
                            'type' => $_FILES['galeria_fotos']['type'][$i],
                            'tmp_name' => $_FILES['galeria_fotos']['tmp_name'][$i],
                            'error' => $_FILES['galeria_fotos']['error'][$i],
                            'size' => $_FILES['galeria_fotos']['size'][$i]
                        ];
                        $upload = uploadFile($file, 'instituciones/galeria', ALLOWED_IMAGE_TYPES);
                        if ($upload['success']) {
                            $galeriaFotos[] = $upload['path'];
                        }
                    }
                }
                if (!empty($galeriaFotos)) {
                    $data['galeria_fotos'] = json_encode($galeriaFotos);
                }
            }
            
            if ($action === 'create') {
                $result = createInstitucion($data);
                if ($result['success']) {
                    $message = 'Institución creada exitosamente';
                    $messageType = 'success';
                    $action = 'list';
                } else {
                    throw new Exception($result['message']);
                }
            } else { // edit
                $updateQuery = "UPDATE instituciones SET
                               nombre = ?, tipo = ?, descripcion = ?, direccion = ?,
                               ciudad = ?, estado = ?, telefono = ?, email = ?, sitio_web = ?,
                               horarios = ?, whatsapp = ?, facebook = ?, instagram = ?, twitter = ?, rango_precios = ?, video_youtube = ?";
                $params = [
                    $data['nombre'], $data['tipo'], $data['descripcion'], $data['direccion'],
                    $data['ciudad'], $data['estado'], $data['telefono'], $data['email'], $data['sitio_web'],
                    $data['horarios'], $data['whatsapp'], $data['facebook'],
                    $data['instagram'], $data['twitter'], $data['rango_precios'], $data['video_youtube']
                ];
                
                if (isset($data['logo'])) {
                    $updateQuery .= ", logo = ?";
                    $params[] = $data['logo'];
                }
                
                if (isset($data['foto_principal'])) {
                    $updateQuery .= ", foto_principal = ?";
                    $params[] = $data['foto_principal'];
                }

                if (isset($data['fondo_personalizado'])) {
                    $updateQuery .= ", fondo_personalizado = ?";
                    $params[] = $data['fondo_personalizado'];
                }

                if (isset($data['banner_personalizado'])) {
                    $updateQuery .= ", banner_personalizado = ?";
                    $params[] = $data['banner_personalizado'];
                }

                if (isset($data['galeria_fotos'])) {
                    $updateQuery .= ", galeria_fotos = ?";
                    $params[] = $data['galeria_fotos'];
                }

                // IMPORTANTE: Usar array_key_exists para permitir valores NULL
                if (array_key_exists('video_reel', $data)) {
                    $updateQuery .= ", video_reel = ?";
                    $params[] = $data['video_reel'];
                }

                $updateQuery .= " WHERE id = ?";
                $params[] = $institucionId;

                if ($db->execute($updateQuery, $params)) {
                    // Usar flash message y redirect para evitar problemas de caché
                    setFlashMessage('success', 'Institución actualizada exitosamente');
                    // Agregar timestamp para evitar caché del navegador
                    header("Location: manage-institutions.php?action=edit&id=" . $institucionId . "&t=" . time());
                    exit;
                } else {
                    throw new Exception('Error al actualizar la institución');
                }
            }
            
        } elseif ($action === 'delete' && $institucionId) {
            if ($db->execute("DELETE FROM instituciones WHERE id = ?", [$institucionId])) {
                $message = 'Institución eliminada exitosamente';
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception('Error al eliminar la institución');
            }
            
        } elseif ($action === 'toggle_carousel' && $institucionId) {
            $current = $db->selectOne("SELECT mostrar_en_inicio FROM instituciones WHERE id = ?", [$institucionId]);
            $newValue = $current['mostrar_en_inicio'] ? 0 : 1;
            
            if ($db->execute("UPDATE instituciones SET mostrar_en_inicio = ? WHERE id = ?", [$newValue, $institucionId])) {
                $message = $newValue ? 'Institución agregada al carrusel' : 'Institución removida del carrusel';
                $messageType = 'success';
            } else {
                throw new Exception('Error al actualizar carrusel');
            }
            
        } elseif ($action === 'toggle_status' && $institucionId) {
            $current = $db->selectOne("SELECT activo FROM instituciones WHERE id = ?", [$institucionId]);
            $newValue = $current['activo'] ? 0 : 1;

            if ($db->execute("UPDATE instituciones SET activo = ? WHERE id = ?", [$newValue, $institucionId])) {
                $message = $newValue ? 'Institución activada' : 'Institución desactivada';
                $messageType = 'success';
            } else {
                throw new Exception('Error al cambiar estado');
            }

        } elseif ($action === 'vincular_profesional' && $institucionId) {
            $inputValue = $_POST['medico_id'] ?? '';
            $esPrincipal = isset($_POST['profesional_principal']) ? 1 : 0;

            // Determinar si es un usuario normal (empieza con 'u') o un médico/veterinario (número)
            $esUsuarioNormal = strpos($inputValue, 'u') === 0;

            if ($esUsuarioNormal) {
                // Es un usuario normal
                $usuarioId = (int)str_replace('u', '', $inputValue);

                // Verificar que el usuario existe
                $usuario = $db->selectOne(
                    "SELECT id, nombre, apellido, rol_id FROM usuarios WHERE id = ? AND rol_id = 3",
                    [$usuarioId]
                );

                if (!$usuario) {
                    throw new Exception('Usuario no encontrado');
                }

                // Verificar que la institución existe
                $institucionCheck = $db->selectOne("SELECT id, tipo FROM instituciones WHERE id = ?", [$institucionId]);
                if (!$institucionCheck) {
                    throw new Exception('Institución no encontrada');
                }

                // Verificar si ya está vinculado
                $yaVinculado = $db->selectOne(
                    "SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ?",
                    [$usuarioId, $institucionId]
                );

                if ($yaVinculado) {
                    throw new Exception('El usuario ya está vinculado a esta institución');
                }

                // Vincular usuario normal
                if ($db->execute("INSERT INTO usuarios_instituciones (usuario_id, institucion_id, profesional_principal) VALUES (?, ?, ?)", [$usuarioId, $institucionId, $esPrincipal])) {
                    $mensajePrincipal = $esPrincipal ? ' como profesional principal' : '';
                    setFlashMessage('success', "{$usuario['nombre']} {$usuario['apellido']} vinculado exitosamente{$mensajePrincipal}");
                    header("Location: manage-institutions.php?action=edit&id=" . $institucionId);
                    exit;
                } else {
                    throw new Exception('Error al vincular usuario');
                }

            } else {
                // Es un médico/veterinario
                $medicoId = (int)$inputValue;

                // Verificar que el profesional existe
                $profesional = $db->selectOne(
                    "SELECT m.id, u.nombre, u.apellido, u.rol_id FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.id = ?",
                    [$medicoId]
                );

                if (!$profesional) {
                    throw new Exception('Profesional no encontrado');
                }

                // Verificar que la institución existe
                $institucionCheck = $db->selectOne("SELECT id, tipo FROM instituciones WHERE id = ?", [$institucionId]);
                if (!$institucionCheck) {
                    throw new Exception('Institución no encontrada');
                }

                // Verificar si ya está vinculado
                $yaVinculado = $db->selectOne(
                    "SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?",
                    [$medicoId, $institucionId]
                );

                if ($yaVinculado) {
                    throw new Exception('El profesional ya está vinculado a esta institución');
                }

                // Vincular médico/veterinario
                if ($db->execute("INSERT INTO medicos_instituciones (medico_id, institucion_id, profesional_principal) VALUES (?, ?, ?)", [$medicoId, $institucionId, $esPrincipal])) {
                    $mensajePrincipal = $esPrincipal ? ' como profesional principal' : '';
                    setFlashMessage('success', "Dr. {$profesional['nombre']} {$profesional['apellido']} vinculado exitosamente{$mensajePrincipal}");
                    header("Location: manage-institutions.php?action=edit&id=" . $institucionId);
                    exit;
                } else {
                    throw new Exception('Error al vincular profesional');
                }
            }

        } elseif ($action === 'toggle_principal' && $institucionId) {
            $medicoId = (int)($_POST['medico_id'] ?? 0);
            $usuarioId = (int)($_POST['usuario_id'] ?? 0);

            $current = null;
            $updated = false;
            $profesional = null;
            $newValue = 0;

            // Si es médico/veterinario (medico_id > 0)
            if ($medicoId > 0) {
                $current = $db->selectOne(
                    "SELECT profesional_principal FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?",
                    [$medicoId, $institucionId]
                );

                if ($current) {
                    $newValue = $current['profesional_principal'] ? 0 : 1;
                    $updated = $db->execute("UPDATE medicos_instituciones SET profesional_principal = ? WHERE medico_id = ? AND institucion_id = ?", [$newValue, $medicoId, $institucionId]);

                    // También actualizar en usuarios_instituciones si existe
                    $medico = $db->selectOne("SELECT usuario_id FROM medicos WHERE id = ?", [$medicoId]);
                    if ($medico) {
                        $db->execute("UPDATE usuarios_instituciones SET profesional_principal = ? WHERE usuario_id = ? AND institucion_id = ?", [$newValue, $medico['usuario_id'], $institucionId]);
                    }

                    $profesional = $db->selectOne(
                        "SELECT u.nombre, u.apellido FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.id = ?",
                        [$medicoId]
                    );
                }
            }
            // Si es usuario normal (solo usuario_id > 0 y medico_id = 0)
            elseif ($usuarioId > 0 && $medicoId == 0) {
                $current = $db->selectOne(
                    "SELECT profesional_principal FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ?",
                    [$usuarioId, $institucionId]
                );

                if ($current) {
                    $newValue = $current['profesional_principal'] ? 0 : 1;
                    $updated = $db->execute("UPDATE usuarios_instituciones SET profesional_principal = ? WHERE usuario_id = ? AND institucion_id = ?", [$newValue, $usuarioId, $institucionId]);

                    $profesional = $db->selectOne("SELECT nombre, apellido FROM usuarios WHERE id = ?", [$usuarioId]);
                }
            }

            if (!$current) {
                throw new Exception('Vinculación no encontrada (medico_id: ' . $medicoId . ', usuario_id: ' . $usuarioId . ', institucion_id: ' . $institucionId . ')');
            }

            if ($updated) {
                $mensaje = $newValue ? "marcado como profesional principal" : "desmarcado como profesional principal";
                $successMessage = $profesional ? "{$profesional['nombre']} {$profesional['apellido']} {$mensaje}" : "Estado actualizado exitosamente";
                setFlashMessage('success', $successMessage);
                header("Location: manage-institutions.php?action=edit&id=" . $institucionId);
                exit;
            } else {
                throw new Exception('Error al actualizar el estado de profesional principal');
            }

        } elseif ($action === 'desvincular_profesional' && $institucionId) {
            $medicoId = (int)($_POST['medico_id'] ?? 0);
            $usuarioId = (int)($_POST['usuario_id'] ?? 0);

            $deleted = false;
            $profesional = null;

            // Si es médico/veterinario (tiene medico_id)
            if ($medicoId > 0) {
                $deleted = $db->execute("DELETE FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?", [$medicoId, $institucionId]);
                $profesional = $db->selectOne(
                    "SELECT u.nombre, u.apellido FROM medicos m JOIN usuarios u ON m.usuario_id = u.id WHERE m.id = ?",
                    [$medicoId]
                );
            }

            // Si es usuario normal (tiene usuario_id)
            if ($usuarioId > 0) {
                $deleted = $db->execute("DELETE FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ?", [$usuarioId, $institucionId]);
                $profesional = $db->selectOne(
                    "SELECT nombre, apellido FROM usuarios WHERE id = ?",
                    [$usuarioId]
                );
            }

            if ($deleted) {
                $successMessage = $profesional ? "{$profesional['nombre']} {$profesional['apellido']} desvinculado exitosamente" : 'Usuario desvinculado exitosamente';
                setFlashMessage('success', $successMessage);
                header("Location: manage-institutions.php?action=edit&id=" . $institucionId);
                exit;
            } else {
                throw new Exception('No se pudo desvincular el usuario. Verifica que esté vinculado a esta institución.');
            }
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener datos según la acción
if ($action === 'list') {
    $page = $_GET['page'] ?? 1;
    $perPage = 12;
    $offset = ($page - 1) * $perPage;
    
    $filtroTipo = $_GET['tipo'] ?? '';
    $filtroCiudad = $_GET['ciudad'] ?? '';
    $filtroActivo = $_GET['activo'] ?? '';
    $busqueda = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if ($filtroTipo) {
        $whereConditions[] = "tipo = ?";
        $params[] = $filtroTipo;
    }
    
    if ($filtroCiudad) {
        $whereConditions[] = "ciudad LIKE ?";
        $params[] = "%$filtroCiudad%";
    }
    
    if ($filtroActivo !== '') {
        $whereConditions[] = "activo = ?";
        $params[] = (int)$filtroActivo;
    }
    
    if ($busqueda) {
        $whereConditions[] = "(nombre LIKE ? OR descripcion LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $instituciones = $db->select(
        "SELECT * FROM instituciones 
         $whereClause
         ORDER BY created_at DESC 
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );
    
} elseif ($action === 'edit' && $institucionId) {
    $institucion = $db->selectOne("SELECT * FROM instituciones WHERE id = ?", [$institucionId]);

    if (!$institucion) {
        $message = 'Institución no encontrada';
        $messageType = 'error';
        $action = 'list';
    } else {
        // Obtener TODOS los usuarios vinculados (médicos, veterinarios y usuarios normales)
        try {
            $profesionalesAsociados = getTodosUsuariosVinculados($institucionId, 100);
        } catch (Exception $e) {
            error_log("Error al obtener profesionales asociados: " . $e->getMessage());
            $profesionalesAsociados = [];
            $message = 'Advertencia: No se pudieron cargar los profesionales asociados';
            $messageType = 'warning';
        }
    }
}

/// Obtener tipos de institución disponibles 
$enumQuery = "SHOW COLUMNS FROM instituciones LIKE 'tipo'";
$enumResult = $db->select($enumQuery);
$enumType = $enumResult[0]['Type'];

// Extraer valores del ENUM
preg_match('/^enum\((.+)\)$/', $enumType, $matches);
$enumValues = array();
if ($matches[1]) {
    $enumString = $matches[1];
    $enumValues = array_map(function($value) {
        return trim($value, "'\"");
    }, str_getcsv($enumString, ',', "'"));
}

$tipos = $enumValues;

if (empty($tipos)) {
    $tiposResult = $db->select("SELECT DISTINCT tipo FROM instituciones ORDER BY tipo ASC");
    $tipos = array_column($tiposResult, 'tipo');
}

// Obtener ciudades para filtro
$ciudades = $db->select("SELECT DISTINCT ciudad FROM instituciones WHERE ciudad IS NOT NULL AND ciudad != '' ORDER BY ciudad");

$pageTitle = $action === 'create' ? 'Crear Institución' : 
            ($action === 'edit' ? 'Editar Institución' : 'Gestión de Instituciones');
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

        /* Institution Cards */
        .institution-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .institution-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .institution-header {
            background: linear-gradient(135deg, var(--admin-info) 0%, #5dade2 100%);
            color: white;
            padding: 20px;
            position: relative;
        }

        .institution-logo {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: contain;
            background: white;
            padding: 10px;
            margin-bottom: 15px;
        }

        .institution-info {
            padding: 20px;
        }

        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--admin-success);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-badge.inactive {
            background: var(--admin-danger);
        }

        .type-badge {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 4px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 500;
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

        /* Content Cards - Diseño Moderno */
        .content-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(52, 152, 219, 0.1);
            position: relative;
        }

        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #3498db 0%, #2c3e50 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(52, 152, 219, 0.15);
        }

        .content-card:hover::before {
            opacity: 1;
        }

        .content-header {
            background: linear-gradient(135deg, #3498db 0%, #2c5282 100%);
            color: white;
            padding: 20px 25px;
            margin: 0;
            position: relative;
            overflow: hidden;
        }

        .content-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transition: transform 0.6s ease;
        }

        .content-card:hover .content-header::after {
            transform: scale(1.5);
        }

        .content-header i {
            margin-right: 10px;
            font-size: 1.1em;
            animation: iconFloat 3s ease-in-out infinite;
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .content-body {
            padding: 30px;
            background: linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%);
        }

        /* Form Controls Mejorados */
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.15);
            transform: translateY(-2px);
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
        }

        .form-label i {
            margin-right: 8px;
            color: #3498db;
        }

        /* Image Upload Areas */
        .image-upload-area {
            border: 3px dashed #dee2e6;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .image-upload-area::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(52, 152, 219, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .image-upload-area:hover {
            border-color: #3498db;
            background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
            transform: scale(1.02);
        }

        .image-upload-area:hover::before {
            left: 100%;
        }

        .image-preview-container {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .image-preview-container:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .image-preview-container img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Filters */
        .filters-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        /* Stats */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
            margin-bottom: 25px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .stat-card.primary { border-left-color: var(--admin-primary); }
        .stat-card.success { border-left-color: var(--admin-success); }
        .stat-card.warning { border-left-color: var(--admin-warning); }
        .stat-card.info { border-left-color: var(--admin-info); }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            float: right;
            margin-top: -10px;
        }

        /* Upload Placeholder */
        .upload-placeholder {
            padding: 40px 20px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .image-upload-area:hover .upload-placeholder i {
            transform: translateY(-10px);
            color: #3498db !important;
        }

        .image-upload-wrapper {
            position: relative;
        }

        .image-upload-wrapper .form-label {
            font-size: 0.95rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: #2c3e50;
            display: flex;
            align-items: center;
        }

        .image-upload-wrapper .form-label i {
            color: #3498db;
            font-size: 1.1em;
        }

        /* Logo preview */
        .logo-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            border: 2px dashed #dee2e6;
            padding: 10px;
            margin-top: 10px;
        }

        /* Botones mejorados */
        .btn {
            border-radius: 12px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2c5282 100%);
            border: none;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            border: none;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(39, 174, 96, 0.4);
        }

        /* Alert mejorado */
        .alert {
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
            animation: slideInDown 0.5s ease;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
                    <i class="fas fa-plus me-1"></i>Nueva Institución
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
            <?php
            // Mostrar mensajes flash de la sesión
            $flashMessages = getFlashMessages();
            foreach ($flashMessages as $flash):
            ?>
            <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : $flash['type']; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endforeach; ?>

            <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <!-- Statistics -->
                <?php
                $totalInstituciones = $db->selectOne("SELECT COUNT(*) as total FROM instituciones")['total'];
                $institucionesActivas = $db->selectOne("SELECT COUNT(*) as total FROM instituciones WHERE activo = 1")['total'];
                $institucionesCarruselCount = $db->selectOne("SELECT COUNT(*) as total FROM instituciones WHERE mostrar_en_inicio = 1")['total'];
                $tiposCount = $db->select("SELECT tipo, COUNT(*) as total FROM instituciones GROUP BY tipo");
                ?>
                
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card primary" >
                            <div class="stat-number text-primary"><?php echo $totalInstituciones; ?></div>
                            <div class="stat-label">Total Instituciones</div>
                            <i class="fas fa-hospital stat-icon text-primary"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card success"  data-aos-delay="100">
                            <div class="stat-number text-success"><?php echo $institucionesActivas; ?></div>
                            <div class="stat-label">Activas</div>
                            <i class="fas fa-check-circle stat-icon text-success"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card info"  data-aos-delay="200">
                            <div class="stat-number text-info"><?php echo $institucionesCarruselCount; ?></div>
                            <div class="stat-label">En Carrusel</div>
                            <i class="fas fa-images stat-icon text-info"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card warning"  data-aos-delay="300">
                            <div class="stat-number text-warning"><?php echo count($tiposCount); ?></div>
                            <div class="stat-label">Tipos Diferentes</div>
                            <i class="fas fa-layer-group stat-icon text-warning"></i>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="filters-container" >
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="action" value="list">
                        
                        <div class="col-md-3">
                            <label class="form-label">Buscar</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                                   placeholder="Nombre o descripción...">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Tipo</label>
                            <select class="form-select" name="tipo">
                                <option value="">Todos</option>
                                <?php foreach ($tipos as $tipo): ?>
                                <option value="<?php echo htmlspecialchars($tipo); ?>" 
                                        <?php echo ($_GET['tipo'] ?? '') === $tipo ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($tipo); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Ciudad</label>
                            <select class="form-select" name="ciudad">
                                <option value="">Todas</option>
                                <?php foreach ($ciudades as $ciudad): ?>
                                <option value="<?php echo htmlspecialchars($ciudad['ciudad']); ?>" 
                                        <?php echo ($_GET['ciudad'] ?? '') === $ciudad['ciudad'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($ciudad['ciudad']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="activo">
                                <option value="">Todos</option>
                                <option value="1" <?php echo ($_GET['activo'] ?? '') === '1' ? 'selected' : ''; ?>>Activas</option>
                                <option value="0" <?php echo ($_GET['activo'] ?? '') === '0' ? 'selected' : ''; ?>>Inactivas</option>
                            </select>
                        </div>
                        
                        <div class="col-md-1">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="?action=list" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Limpiar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Lista de Instituciones -->
                <div class="row">
                    <?php if (!empty($instituciones)): ?>
                        <?php foreach ($instituciones as $index => $inst): ?>
                        <div class="col-lg-4 col-md-6"  data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="institution-card">
                                <div class="institution-header">
                                    <?php if ($inst['activo']): ?>
                                        <div class="status-badge">
                                            <i class="fas fa-check-circle me-1"></i>Activa
                                        </div>
                                    <?php else: ?>
                                        <div class="status-badge inactive">
                                            <i class="fas fa-times-circle me-1"></i>Inactiva
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="text-center">
                                        <?php if (!empty($inst['logo'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($inst['logo']); ?>" 
                                                 class="institution-logo" alt="<?php echo htmlspecialchars($inst['nombre']); ?>">
                                        <?php else: ?>
                                            <div class="institution-logo bg-light d-flex align-items-center justify-content-center mx-auto">
                                                <i class="fas fa-hospital fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <h5 class="mb-2"><?php echo htmlspecialchars($inst['nombre']); ?></h5>
                                        <span class="type-badge"><?php echo htmlspecialchars($inst['tipo']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="institution-info">
                                    <?php if ($inst['descripcion']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">Descripción:</small>
                                        <p class="mb-0"><?php echo htmlspecialchars(substr($inst['descripcion'], 0, 100)) . (strlen($inst['descripcion']) > 100 ? '...' : ''); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($inst['ciudad']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i>Ubicación:
                                        </small>
                                        <p class="mb-0"><?php echo htmlspecialchars($inst['ciudad'] . ', ' . $inst['estado']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($inst['telefono']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-phone me-1"></i>Teléfono:
                                        </small>
                                        <p class="mb-0"><?php echo htmlspecialchars($inst['telefono']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($inst['mostrar_en_inicio']): ?>
                                    <div class="alert alert-info py-2 mb-3">
                                        <i class="fas fa-star me-2"></i>
                                        <small>Aparece en carrusel principal</small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Acciones -->
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="?action=edit&id=<?php echo $inst['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-edit me-1"></i>Editar
                                        </a>
                                        
                                        <button onclick="toggleStatus(<?php echo $inst['id']; ?>, <?php echo $inst['activo'] ? 'false' : 'true'; ?>)" 
                                                class="btn btn-<?php echo $inst['activo'] ? 'warning' : 'success'; ?> btn-sm">
                                            <i class="fas fa-<?php echo $inst['activo'] ? 'pause' : 'play'; ?> me-1"></i>
                                            <?php echo $inst['activo'] ? 'Desactivar' : 'Activar'; ?>
                                        </button>
                                        
                                        <button onclick="toggleCarousel(<?php echo $inst['id']; ?>, <?php echo $inst['mostrar_en_inicio'] ? 'false' : 'true'; ?>)" 
                                                class="btn btn-<?php echo $inst['mostrar_en_inicio'] ? 'secondary' : 'info'; ?> btn-sm">
                                            <i class="fas fa-<?php echo $inst['mostrar_en_inicio'] ? 'eye-slash' : 'star'; ?> me-1"></i>
                                            <?php echo $inst['mostrar_en_inicio'] ? 'Quitar' : 'Destacar'; ?>
                                        </button>
                                        
                                        <button onclick="deleteInstitution(<?php echo $inst['id']; ?>)" 
                                                class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-trash me-1"></i>Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-hospital fa-5x text-muted mb-4"></i>
                                <h4 class="text-muted">No se encontraron instituciones</h4>
                                <p class="text-muted">Ajusta los filtros para ver más resultados</p>
                                <a href="?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Crear primera institución
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulario de Crear/Editar Institución -->
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?php echo $action; ?>">
                    <?php if ($action === 'edit' && $institucionId): ?>
                    <input type="hidden" name="id" value="<?php echo $institucionId; ?>">
                    <?php endif; ?>
                    <div class="row">
                        <!-- Información Básica -->
                        <div class="col-lg-8">
                            <div class="content-card">
                                <h5 class="content-header">
                                    <i class="fas fa-info-circle me-2"></i>Información Básica
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-md-8 mb-3">
                                            <label for="nombre" class="form-label">
                                                <i class="fas fa-hospital me-2"></i>Nombre de la Institución *
                                            </label>
                                            <input type="text" class="form-control" id="nombre" name="nombre"
                                                   value="<?php echo htmlspecialchars($institucion['nombre'] ?? ''); ?>"
                                                   required maxlength="150">
                                        </div>

                                        <div class="col-md-4 mb-3">
                                                <label for="tipo" class="form-label d-flex justify-content-between align-items-center">
                                                <span><i class="fas fa-tag me-2"></i>Tipo *</span>
                                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addTipoModal" style="font-size: 0.75rem;">
                                                    <i class="fas fa-plus"></i> Agregar
                                                </button>
                                            </label>
                                            <select class="form-select" id="tipo" name="tipo" required>
                                                <option value="">Seleccionar tipo</option>
                                                <?php foreach ($tipos as $tipo): ?>
                                                <option value="<?php echo $tipo; ?>" 
                                                        <?php echo ($institucion['tipo'] ?? '') === $tipo ? 'selected' : ''; ?>>
                                                    <?php echo $tipo; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="col-12 mb-3">
                                            <label for="descripcion" class="form-label">
                                                <i class="fas fa-align-left me-2"></i>Descripción
                                            </label>
                                            <textarea class="form-control" id="descripcion" name="descripcion" 
                                                      rows="4"><?php echo htmlspecialchars($institucion['descripcion'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Ubicación -->
                            <div class="content-card"  data-aos-delay="100">
                                <h5 class="content-header">
                                    <i class="fas fa-map-marker-alt me-2"></i>Ubicación
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            <label for="direccion" class="form-label">Dirección</label>
                                            <textarea class="form-control" id="direccion" name="direccion" 
                                                      rows="2"><?php echo htmlspecialchars($institucion['direccion'] ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="ciudad" class="form-label">Ciudad</label>
                                            <input type="text" class="form-control" id="ciudad" name="ciudad" 
                                                   value="<?php echo htmlspecialchars($institucion['ciudad'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="estado" class="form-label">Estado</label>
                                            <input type="text" class="form-control" id="estado" name="estado" 
                                                   value="<?php echo htmlspecialchars($institucion['estado'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Contacto -->
                            <div class="content-card"  data-aos-delay="200">
                                <h5 class="content-header">
                                    <i class="fas fa-phone me-2"></i>Información de Contacto
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="telefono" class="form-label">Teléfono</label>
                                            <input type="tel" class="form-control" id="telefono" name="telefono" 
                                                   value="<?php echo htmlspecialchars($institucion['telefono'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($institucion['email'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-12 mb-3">
                                            <label for="sitio_web" class="form-label">Sitio Web</label>
                                            <input type="url" class="form-control" id="sitio_web" name="sitio_web" 
                                                   value="<?php echo htmlspecialchars($institucion['sitio_web'] ?? ''); ?>" 
                                                   placeholder="https://ejemplo.com">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Horarios y Precios -->
                            <div class="content-card"  data-aos-delay="300">
                                <h5 class="content-header">
                                    <i class="fas fa-clock me-2"></i>Horarios y Precios
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-md-8 mb-3">
                                            <label for="horarios" class="form-label">Horarios de Atención</label>
                                            <textarea class="form-control" id="horarios" name="horarios" rows="3" placeholder="Lunes a Viernes: 9:00 AM - 6:00 PM"><?php echo htmlspecialchars($institucion['horarios'] ?? ''); ?></textarea>
                                            <small class="text-muted">Ejemplo: Lun-Vie: 9:00-18:00, Sáb: 9:00-14:00</small>
                                        </div>
            
                                        <div class="col-md-4 mb-3">
                                            <label for="rango_precios" class="form-label">Rango de Precios</label>
                                            <select class="form-select" id="rango_precios" name="rango_precios">
                                                <option value="">No especificado</option>
                                                <option value="$" <?php echo ($institucion['rango_precios'] ?? '') === '$' ? 'selected' : ''; ?>>$ - Económico</option>
                                                <option value="$$" <?php echo ($institucion['rango_precios'] ?? '') === '$$' ? 'selected' : ''; ?>>$$ - Moderado</option>
                                                <option value="$$$" <?php echo ($institucion['rango_precios'] ?? '') === '$$$' ? 'selected' : ''; ?>>$$$ - Alto</option>
                                                <option value="$$$$" <?php echo ($institucion['rango_precios'] ?? '') === '$$$$' ? 'selected' : ''; ?>>$$$$ - Premium</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Redes Sociales -->
                            <div class="content-card"  data-aos-delay="400">
                                <h5 class="content-header">
                                    <i class="fas fa-share-alt me-2"></i>Redes Sociales y WhatsApp
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="whatsapp" class="form-label">
                                                <i class="fab fa-whatsapp text-success me-1"></i>WhatsApp
                                            </label>
                                            <input type="tel" class="form-control" id="whatsapp" name="whatsapp" 
                                                   value="<?php echo htmlspecialchars($institucion['whatsapp'] ?? ''); ?>"
                                                   placeholder="+52 664 123 4567">
                                        </div>
            
                                        <div class="col-md-6 mb-3">
                                            <label for="facebook" class="form-label">
                                                <i class="fab fa-facebook text-primary me-1"></i>Facebook
                                            </label>
                                            <input type="url" class="form-control" id="facebook" name="facebook" 
                                                   value="<?php echo htmlspecialchars($institucion['facebook'] ?? ''); ?>"
                                                   placeholder="https://facebook.com/...">
                                        </div>
            
                                        <div class="col-md-6 mb-3">
                                            <label for="instagram" class="form-label">
                                                <i class="fab fa-instagram text-danger me-1"></i>Instagram
                                            </label>
                                            <input type="url" class="form-control" id="instagram" name="instagram" 
                                                   value="<?php echo htmlspecialchars($institucion['instagram'] ?? ''); ?>"
                                                   placeholder="https://instagram.com/...">
                                        </div>
            
                                        <div class="col-md-6 mb-3">
                                            <label for="twitter" class="form-label">
                                                <i class="fab fa-twitter text-info me-1"></i>Twitter/X
                                            </label>
                                            <input type="url" class="form-control" id="twitter" name="twitter" 
                                                   value="<?php echo htmlspecialchars($institucion['twitter'] ?? ''); ?>"
                                                   placeholder="https://twitter.com/...">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Imágenes y Multimedia - Diseño Mejorado -->
                            <div class="content-card" data-aos-delay="350">
                                <h5 class="content-header">
                                    <i class="fas fa-images me-2"></i>Galería de Imágenes
                                </h5>
                                <div class="content-body">
                                    <!-- Grid de 2x2 para las imágenes -->
                                    <div class="row g-4">
                                        <!-- Logo -->
                                        <div class="col-md-6">
                                            <div class="image-upload-wrapper">
                                                <label class="form-label">
                                                    <i class="fas fa-circle-notch me-2"></i>Logo de la Institución
                                                </label>
                                                <input type="file" class="form-control d-none" id="input-logo" name="logo"
                                                       accept="image/*" onchange="previewLogo(this)">
                                                <div class="image-upload-area" onclick="document.getElementById('input-logo').click()">
                                                    <div id="logo-preview">
                                                        <?php if (!empty($institucion['logo'])): ?>
                                                            <div class="image-preview-container">
                                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>"
                                                                     class="img-fluid rounded" alt="Logo">
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="upload-placeholder">
                                                                <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                                                                <p class="text-muted mb-1"><strong>Click para subir logo</strong></p>
                                                                <small class="text-muted">200x200px • PNG, JPG, SVG</small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Foto Principal -->
                                        <div class="col-md-6">
                                            <div class="image-upload-wrapper">
                                                <label class="form-label">
                                                    <i class="fas fa-image me-2"></i>Foto Principal
                                                </label>
                                                <input type="file" class="form-control d-none" id="input-foto-principal" name="foto_principal"
                                                       accept="image/*" onchange="previewFotoPrincipal(this)">
                                                <div class="image-upload-area" onclick="document.getElementById('input-foto-principal').click()">
                                                    <div id="foto-principal-preview">
                                                        <?php if (!empty($institucion['foto_principal'])): ?>
                                                            <div class="image-preview-container">
                                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['foto_principal']); ?>"
                                                                     class="img-fluid rounded" alt="Foto principal">
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="upload-placeholder">
                                                                <i class="fas fa-building fa-3x text-success mb-3"></i>
                                                                <p class="text-muted mb-1"><strong>Click para subir foto</strong></p>
                                                                <small class="text-muted">1200x600px • PNG, JPG</small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Fondo Header -->
                                        <div class="col-md-6">
                                            <div class="image-upload-wrapper">
                                                <label class="form-label">
                                                    <i class="fas fa-panorama me-2"></i>Fondo Header Perfil
                                                </label>
                                                <input type="file" class="form-control d-none" id="input-fondo" name="fondo_personalizado"
                                                       accept="image/*" onchange="previewFondoPersonalizado(this)">
                                                <div class="image-upload-area" onclick="document.getElementById('input-fondo').click()">
                                                    <div id="fondo-personalizado-preview">
                                                        <?php if (!empty($institucion['fondo_personalizado'])): ?>
                                                            <div class="image-preview-container">
                                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['fondo_personalizado']); ?>"
                                                                     class="img-fluid rounded" alt="Fondo">
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="upload-placeholder">
                                                                <i class="fas fa-mountain fa-3x text-info mb-3"></i>
                                                                <p class="text-muted mb-1"><strong>Click para subir fondo</strong></p>
                                                                <small class="text-muted">1920x400px • PNG, JPG</small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Banner Directorio -->
                                        <div class="col-md-6">
                                            <div class="image-upload-wrapper">
                                                <label class="form-label">
                                                    <i class="fas fa-rectangle-ad me-2"></i>Banner Directorio
                                                </label>
                                                <input type="file" class="form-control d-none" id="input-banner" name="banner_personalizado"
                                                       accept="image/*" onchange="previewBannerPersonalizado(this)">
                                                <div class="image-upload-area" onclick="document.getElementById('input-banner').click()">
                                                    <div id="banner-personalizado-preview">
                                                        <?php if (!empty($institucion['banner_personalizado'])): ?>
                                                            <div class="image-preview-container">
                                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['banner_personalizado']); ?>"
                                                                     class="img-fluid rounded" alt="Banner">
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="upload-placeholder">
                                                                <i class="fas fa-panorama fa-3x text-warning mb-3"></i>
                                                                <p class="text-muted mb-1"><strong>Click para subir banner</strong></p>
                                                                <small class="text-muted">800x250px • PNG, JPG</small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Info adicional -->
                                    <div class="alert alert-info mt-4 mb-0" style="border-left: 4px solid #3498db;">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Tip:</strong> Las imágenes personalizadas mejorarán la presentación de tu institución en el sitio.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <div class="col-lg-4">
                            <!-- Galería Multimedia -->
                            <div class="content-card" data-aos-delay="400">
                                <h5 class="content-header">
                                    <i class="fas fa-photo-video me-2"></i>Galería Multimedia
                                </h5>
                                <div class="content-body">
                                    <!-- Videos Section -->
                                    <div class="mb-4">
                                        <h6 class="fw-bold mb-3">
                                            <i class="fas fa-video me-2 text-primary"></i>Videos Promocionales
                                        </h6>

                                        <div class="mb-3">
                                            <label class="form-label">
                                                <i class="fab fa-youtube text-danger me-2"></i>Video de YouTube
                                            </label>
                                            <input type="url" name="video_youtube" class="form-control"
                                                value="<?php echo htmlspecialchars($institucion['video_youtube'] ?? ''); ?>"
                                                placeholder="https://www.youtube.com/watch?v=...">
                                            <small class="text-muted">Pega la URL completa del video de YouTube</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">
                                                <i class="fas fa-film me-2"></i>Video Reel (Archivo MP4/MOV)
                                            </label>
                                            <input type="file" name="video_reel_file" class="form-control" accept="video/mp4,video/quicktime,video/webm">
                                            <small class="text-muted">Sube un video MP4, MOV o WEBM. Tamaño máximo: 50MB</small>

                                            <?php if ($action === 'edit' && !empty($institucion['video_reel'])): ?>
                                            <div class="mt-2">
                                                <small class="text-success">
                                                    <i class="fas fa-check-circle me-1"></i>Video actual:
                                                    <a href="<?php echo UPLOAD_URL . $institucion['video_reel']; ?>" target="_blank">Ver video</a>
                                                </small>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="eliminar_video_reel" id="eliminar_video_reel" value="1">
                                                    <label class="form-check-label text-danger" for="eliminar_video_reel">
                                                        Eliminar video actual
                                                    </label>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Photos Section -->
                                    <div class="border-top pt-3">
                                        <h6 class="fw-bold mb-3">
                                            <i class="fas fa-images me-2 text-primary"></i>Galería de Fotos (Máx. 3)
                                        </h6>

                                        <input type="file" class="form-control mb-3" name="galeria_fotos[]"
                                               accept="image/*" multiple max="3" onchange="previewGaleria(this)">

                                        <div id="galeria-preview" class="row">
                                            <?php
                                            if (!empty($institucion['galeria_fotos'])) {
                                                $galeria = json_decode($institucion['galeria_fotos'], true);
                                                foreach ($galeria as $foto):
                                            ?>
                                                <div class="col-4 mb-2">
                                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($foto); ?>"
                                                         class="img-fluid rounded" alt="Galería">
                                                </div>
                                            <?php
                                                endforeach;
                                            }
                                            ?>
                                        </div>

                                        <small class="form-text text-muted">
                                            Máximo 3 fotos del lugar
                                        </small>
                                    </div>

                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Consejos para videos:</strong>
                                        <ul class="mb-0 mt-2">
                                            <li><strong>YouTube:</strong> Videos largos, tours virtuales, presentaciones institucionales</li>
                                            <li><strong>Reel:</strong> Videos cortos (15-60 seg), verticales, dinámicos. Descarga tu Reel de Instagram y súbelo aquí</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Configuración -->
                            <div class="content-card"  data-aos-delay="400">
                                <h5 class="content-header">
                                    <i class="fas fa-cog me-2"></i>Configuración
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <strong>Estado:</strong>
                                        <br>
                                        <span class="badge bg-<?php echo ($institucion['activo'] ?? 1) ? 'success' : 'danger'; ?>">
                                            <?php echo ($institucion['activo'] ?? 1) ? 'Activa' : 'Inactiva'; ?>
                                        </span>
                                        <br>
                                        <small class="text-muted">Las instituciones inactivas no aparecen en el sitio público</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Carrusel Principal:</strong>
                                        <br>
                                        <span class="badge bg-<?php echo ($institucion['mostrar_en_inicio'] ?? 0) ? 'info' : 'secondary'; ?>">
                                            <?php echo ($institucion['mostrar_en_inicio'] ?? 0) ? 'Destacada' : 'No destacada'; ?>
                                        </span>
                                        <br>
                                        <small class="text-muted">Las instituciones destacadas aparecen en la página principal</small>
                                    </div>
                                    
                                    <?php if ($action === 'edit'): ?>
                                    <div class="mb-3">
                                        <strong>Fecha de Registro:</strong>
                                        <br><small><?php echo formatDate($institucion['created_at'], 'd/m/Y H:i'); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="text-center mt-4"  data-aos-delay="500">
                        <button type="submit" class="btn btn-admin btn-lg me-3">
                            <i class="fas fa-save me-2"></i>
                            <?php echo $action === 'create' ? 'Crear Institución' : 'Actualizar Institución'; ?>
                        </button>
                        <a href="?action=list" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-arrow-left me-2"></i>Volver a la Lista
                        </a>
                    </div>
                </form>

                <!-- Gestión de Profesionales (solo en edición) -->
                <?php if ($action === 'edit' && isset($profesionalesAsociados)): ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="content-card"  data-aos-delay="600">
                            <h5 class="content-header">
                                <i class="fas fa-user-md me-2"></i>Profesionales Asociados
                            </h5>
                            <div class="content-body">
                                <!-- Vincular nuevo profesional -->
                                <div class="row mb-4">
                                    <div class="col-md-12">
                                        <label class="form-label">
                                            <i class="fas fa-link me-2"></i>Vincular Profesional
                                        </label>

                                        <!-- Filtros de búsqueda -->
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-5">
                                                <input type="text" class="form-control" id="searchProfessional"
                                                       placeholder="Buscar por nombre, apellido o email...">
                                            </div>
                                            <div class="col-md-3">
                                                <select class="form-select" id="filterRole">
                                                    <option value="">Todos los roles</option>
                                                    <option value="2">Médicos</option>
                                                    <option value="4">Veterinarios</option>
                                                    <option value="3">Usuarios</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <select class="form-select" id="filterSpecialty">
                                                    <option value="">Todas las especialidades</option>
                                                    <?php
                                                    $especialidades = $db->select("SELECT id, nombre FROM especialidades WHERE activo = 1 ORDER BY nombre");
                                                    foreach ($especialidades as $esp):
                                                    ?>
                                                    <option value="<?php echo $esp['id']; ?>"><?php echo htmlspecialchars($esp['nombre']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>

                                        <form method="POST" id="vincularForm">
                                            <input type="hidden" name="action" value="vincular_profesional">
                                            <div class="row g-2">
                                                <div class="col-md-8">
                                                    <select class="form-select" name="medico_id" id="medico_id" required size="8" style="height: 200px;">
                                                        <option value="">Seleccionar médico/veterinario...</option>
                                                        <?php
                                                        // Obtener todos los usuarios que NO están vinculados a esta institución
                                                        // IDs de médicos/veterinarios vinculados
                                                        $medicosVinculados = array_filter(array_column($profesionalesAsociados, 'medico_id'));
                                                        $medicosVinculadosStr = !empty($medicosVinculados) ? implode(',', $medicosVinculados) : '0';

                                                        // IDs de usuarios normales vinculados
                                                        $usuariosVinculados = [];
                                                        foreach ($profesionalesAsociados as $prof) {
                                                            if (empty($prof['medico_id']) && !empty($prof['usuario_id'])) {
                                                                $usuariosVinculados[] = $prof['usuario_id'];
                                                            }
                                                        }
                                                        $usuariosVinculadosStr = !empty($usuariosVinculados) ? implode(',', $usuariosVinculados) : '0';

                                                        // Query combinado: médicos/veterinarios + usuarios normales
                                                        $profesionalesDisponibles = $db->select(
                                                            "SELECT m.id as medico_id, 0 as usuario_id_directo, u.id as usuario_id, u.nombre, u.apellido, u.email, u.rol_id,
                                                                    e.id as especialidad_id, e.nombre as especialidad_nombre,
                                                                    CASE
                                                                        WHEN u.rol_id = 4 THEN 'Veterinario'
                                                                        WHEN u.rol_id = 2 THEN 'Médico'
                                                                    END as tipo
                                                             FROM medicos m
                                                             JOIN usuarios u ON m.usuario_id = u.id
                                                             LEFT JOIN especialidades e ON m.especialidad_id = e.id
                                                             WHERE u.rol_id IN (2, 4)
                                                             AND m.id NOT IN ($medicosVinculadosStr)
                                                             AND u.activo = 1

                                                             UNION

                                                             SELECT 0 as medico_id, u.id as usuario_id_directo, u.id as usuario_id, u.nombre, u.apellido, u.email, u.rol_id,
                                                                    NULL as especialidad_id, NULL as especialidad_nombre,
                                                                    'Usuario' as tipo
                                                             FROM usuarios u
                                                             WHERE u.rol_id = 3
                                                             AND u.id NOT IN ($usuariosVinculadosStr)
                                                             AND u.activo = 1

                                                             ORDER BY nombre, apellido"
                                                        );

                                                        foreach ($profesionalesDisponibles as $prof):
                                                            // Para usuarios normales, usar usuario_id_directo; para médicos/veterinarios, usar medico_id
                                                            $valueId = !empty($prof['medico_id']) ? $prof['medico_id'] : 'u' . $prof['usuario_id_directo'];
                                                            $prefijo = ($prof['rol_id'] == 3) ? '' : 'Dr. ';
                                                        ?>
                                                        <option value="<?php echo $valueId; ?>"
                                                                data-nombre="<?php echo htmlspecialchars(strtolower($prof['nombre'] . ' ' . $prof['apellido'])); ?>"
                                                                data-email="<?php echo htmlspecialchars(strtolower($prof['email'])); ?>"
                                                                data-rol="<?php echo $prof['rol_id']; ?>"
                                                                data-especialidad="<?php echo $prof['especialidad_id'] ?? ''; ?>"
                                                                data-tipo="<?php echo $prof['tipo']; ?>"
                                                                data-usuario-id="<?php echo $prof['usuario_id_directo']; ?>">
                                                            <?php echo $prefijo . htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']); ?>
                                                            (<?php echo $prof['tipo']; ?>)
                                                            <?php if (!empty($prof['especialidad_nombre'])): ?>
                                                                - <?php echo htmlspecialchars($prof['especialidad_nombre']); ?>
                                                            <?php endif; ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-muted">
                                                        <span id="professionalCount"><?php echo count($profesionalesDisponibles); ?></span> profesionales disponibles
                                                    </small>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" name="profesional_principal" id="profesional_principal" value="1">
                                                        <label class="form-check-label" for="profesional_principal">
                                                            <i class="fas fa-star text-warning me-1"></i>Marcar como Principal
                                                        </label>
                                                    </div>
                                                    <button type="submit" class="btn btn-success w-100 mb-2">
                                                        <i class="fas fa-plus me-1"></i>Vincular Profesional
                                                    </button>
                                                    <small class="text-muted d-block">
                                                        <i class="fas fa-info-circle me-1"></i>Los profesionales principales pueden editar la institución
                                                    </small>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Lista de profesionales vinculados -->
                                <?php if (!empty($profesionalesAsociados)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Profesional</th>
                                                <th>Tipo</th>
                                                <th>Especialidad</th>
                                                <th>Estado</th>
                                                <th>Principal</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($profesionalesAsociados as $prof): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if (!empty($prof['foto_perfil'])): ?>
                                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($prof['foto_perfil']); ?>"
                                                             class="rounded-circle me-2"
                                                             style="width: 40px; height: 40px; object-fit: cover;"
                                                             alt="Avatar">
                                                        <?php else: ?>
                                                        <div class="bg-secondary rounded-circle me-2 d-flex align-items-center justify-content-center"
                                                             style="width: 40px; height: 40px;">
                                                            <i class="fas fa-user text-white"></i>
                                                        </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <strong>
                                                                <?php
                                                                // Mostrar prefijo solo para médicos/veterinarios
                                                                $prefijo = '';
                                                                if ($prof['tipo_profesional'] === 'Médico' || $prof['tipo_profesional'] === 'Veterinario') {
                                                                    $prefijo = !empty($prof['especialidad_prefijo']) ? $prof['especialidad_prefijo'] : 'Dr.';
                                                                    echo htmlspecialchars($prefijo . ' ');
                                                                }
                                                                echo htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']);
                                                                ?>
                                                            </strong>
                                                            <br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($prof['email']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php
                                                    // Determinar el color del badge según el tipo
                                                    $badgeClass = 'bg-primary';
                                                    if ($prof['tipo_profesional'] === 'Veterinario') {
                                                        $badgeClass = 'bg-success';
                                                    } elseif ($prof['tipo_profesional'] === 'Usuario') {
                                                        $badgeClass = 'bg-info';
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $badgeClass; ?>">
                                                        <?php echo htmlspecialchars($prof['tipo_profesional']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($prof['especialidad_nombre'])): ?>
                                                        <?php echo htmlspecialchars($prof['especialidad_nombre']); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Sin especialidad</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (isset($prof['verificado']) && $prof['verificado']): ?>
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-check-circle me-1"></i>Verificado
                                                        </span>
                                                    <?php elseif (isset($prof['verificado'])): ?>
                                                        <span class="badge bg-warning">
                                                            <i class="fas fa-clock me-1"></i>Pendiente
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button"
                                                            class="btn btn-sm <?php echo !empty($prof['profesional_principal']) ? 'btn-warning' : 'btn-outline-secondary'; ?>"
                                                            onclick="togglePrincipal(<?php echo !empty($prof['medico_id']) ? $prof['medico_id'] : 0; ?>, <?php echo $prof['usuario_id']; ?>, '<?php echo htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']); ?>', <?php echo !empty($prof['profesional_principal']) ? 'true' : 'false'; ?>)"
                                                            title="<?php echo !empty($prof['profesional_principal']) ? 'Desmarcar como principal' : 'Marcar como principal'; ?>">
                                                        <i class="fas fa-star"></i>
                                                    </button>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                                            onclick="desvincularProfesional(<?php echo !empty($prof['medico_id']) ? $prof['medico_id'] : 0; ?>, <?php echo $prof['usuario_id']; ?>, '<?php echo htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']); ?>')">
                                                        <i class="fas fa-unlink me-1"></i>Desvincular
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No hay profesionales vinculados a esta institución. Utiliza el formulario arriba para vincular médicos o veterinarios.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Sidebar Toggle
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const main = document.getElementById('main');
            
            sidebar.classList.toggle('collapsed');
            main.classList.toggle('expanded');
        });

        // Institution management functions
        function toggleStatus(institutionId, activate) {
            const action = activate === 'true' ? 'activar' : 'desactivar';
            
            if (confirm(`¿Estás seguro de ${action} esta institución?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=toggle_status&id=${institutionId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function toggleCarousel(institutionId, show) {
            const action = show === 'true' ? 'agregar al' : 'quitar del';
            
            if (confirm(`¿Estás seguro de ${action} carrusel esta institución?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=toggle_carousel&id=${institutionId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteInstitution(institutionId) {
            if (confirm('¿Estás seguro de eliminar esta institución? Esta acción no se puede deshacer.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=delete&id=${institutionId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        <?php if ($action === 'create' || $action === 'edit'): ?>
        // Preview logo function
        function previewLogo(input) {
            const preview = document.getElementById('logo-preview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="logo-preview" alt="Vista previa">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Preview foto principal
        function previewFotoPrincipal(input) {
            const preview = document.getElementById('foto-principal-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="image-preview-container" style="animation: fadeIn 0.5s ease;">
                            <img src="${e.target.result}" class="img-fluid rounded" alt="Vista previa">
                        </div>
                    `;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Preview fondo personalizado
        function previewFondoPersonalizado(input) {
            const preview = document.getElementById('fondo-personalizado-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="image-preview-container" style="animation: fadeIn 0.5s ease;">
                            <img src="${e.target.result}" class="img-fluid rounded" alt="Vista previa fondo">
                        </div>
                    `;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Preview banner personalizado
        function previewBannerPersonalizado(input) {
            const preview = document.getElementById('banner-personalizado-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="image-preview-container" style="animation: fadeIn 0.5s ease;">
                            <img src="${e.target.result}" class="img-fluid rounded" alt="Vista previa banner">
                        </div>
                    `;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Preview logo
        function previewLogo(input) {
            const preview = document.getElementById('logo-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="image-preview-container" style="animation: fadeIn 0.5s ease;">
                            <img src="${e.target.result}" class="img-fluid rounded" alt="Vista previa logo">
                        </div>
                    `;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        // Preview galería
        function previewGaleria(input) {
            const preview = document.getElementById('galeria-preview');
            preview.innerHTML = '';
    
            if (input.files) {
                for (let i = 0; i < Math.min(3, input.files.length); i++) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.innerHTML += `
                            <div class="col-4 mb-2">
                                <img src="${e.target.result}" class="img-fluid rounded" alt="Foto ${i+1}">
                            </div>
                        `;
                    }
                    reader.readAsDataURL(input.files[i]);
                }
            }
        }
        

        // URL validation for website field
        document.getElementById('sitio_web').addEventListener('blur', function() {
            const url = this.value.trim();
            if (url && !url.match(/^https?:\/\/.+/)) {
                this.value = url.startsWith('www.') ? 'https://' + url : 'https://' + url;
            }
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const tipo = document.getElementById('tipo').value;
            
            if (!nombre) {
                e.preventDefault();
                showToast('El nombre de la institución es obligatorio', 'error');
                return false;
            }
            
            if (!tipo) {
                e.preventDefault();
                showToast('Por favor, selecciona un tipo de institución', 'error');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
            submitBtn.disabled = true;
            
            // Re-enable after a delay (form will submit normally)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
        <?php endif; ?>

        // Toast notification function
        function showToast(message, type = 'info') {
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '9999';
                document.body.appendChild(toastContainer);
            }

            const toastId = 'toast-' + Date.now();
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: 5000
            });
            toast.show();
            
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Mobile responsive
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }

        // Función para desvincular profesional (médicos, veterinarios y usuarios)
        function desvincularProfesional(medicoId, usuarioId, nombreProfesional) {
            if (confirm(`¿Estás seguro de desvincular a ${nombreProfesional} de esta institución?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'desvincular_profesional';
                form.appendChild(actionInput);

                // Si es médico/veterinario (tiene medico_id)
                if (medicoId > 0) {
                    const medicoInput = document.createElement('input');
                    medicoInput.type = 'hidden';
                    medicoInput.name = 'medico_id';
                    medicoInput.value = medicoId;
                    form.appendChild(medicoInput);
                }

                // Si es usuario normal (solo tiene usuario_id)
                if (usuarioId > 0) {
                    const usuarioInput = document.createElement('input');
                    usuarioInput.type = 'hidden';
                    usuarioInput.name = 'usuario_id';
                    usuarioInput.value = usuarioId;
                    form.appendChild(usuarioInput);
                }

                document.body.appendChild(form);
                form.submit();
            }
        }

        function togglePrincipal(medicoId, usuarioId, nombreProfesional, esPrincipal) {
            const accion = esPrincipal ? 'desmarcar' : 'marcar';
            const mensaje = esPrincipal
                ? `¿Desmarcar a ${nombreProfesional} como profesional principal?\n\nYa no podrá editar esta institución desde su perfil.`
                : `¿Marcar a ${nombreProfesional} como profesional principal?\n\nPodrá editar esta institución desde su perfil.`;

            if (confirm(mensaje)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'toggle_principal';
                form.appendChild(actionInput);

                // Si es médico/veterinario (tiene medico_id)
                if (medicoId > 0) {
                    const medicoInput = document.createElement('input');
                    medicoInput.type = 'hidden';
                    medicoInput.name = 'medico_id';
                    medicoInput.value = medicoId;
                    form.appendChild(medicoInput);
                }

                // Si es usuario normal (solo tiene usuario_id)
                if (usuarioId > 0) {
                    const usuarioInput = document.createElement('input');
                    usuarioInput.type = 'hidden';
                    usuarioInput.name = 'usuario_id';
                    usuarioInput.value = usuarioId;
                    form.appendChild(usuarioInput);
                }

                document.body.appendChild(form);
                form.submit();
            }
        }

        // Show welcome message
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                showToast('Gestor de instituciones cargado', 'success');
            }, 1000);
        });
        
        // Agregar Nuevo Tipo - Mejorado
        document.addEventListener('DOMContentLoaded', function() {
            const btnGuardar = document.getElementById('btnGuardarTipo');
    
            if (btnGuardar) {
                btnGuardar.addEventListener('click', function() {
                    const nuevoTipo = document.getElementById('nuevo_tipo').value.trim();
                    const alertDiv = document.getElementById('tipoAlert');
            
                    console.log('Intentando agregar tipo:', nuevoTipo); // Debug
            
                    if (!nuevoTipo) {
                        alertDiv.className = 'alert alert-warning';
                        alertDiv.textContent = 'Por favor ingresa un nombre para el tipo';
                        alertDiv.style.display = 'block';
                        return;
                    }
            
                    // Deshabilitar botón
                    btnGuardar.disabled = true;
                    btnGuardar.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
            
                    // Crear FormData
                    const formData = new FormData();
                    formData.append('nuevo_tipo', nuevoTipo);
                    formData.append('ajax_add_tipo', '1');
            
                    // Enviar petición
                    fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        console.log('Response status:', response.status); // Debug
                        return response.json();
                    })
                    .then(data => {
                        console.log('Datos recibidos:', data); // Debug
                
                        if (data.success) {
                            // Agregar al select
                            const selectTipo = document.getElementById('tipo');
                            const newOption = document.createElement('option');
                            newOption.value = data.tipo;
                            newOption.textContent = data.tipo;
                            newOption.selected = true;
                            selectTipo.appendChild(newOption);
                            
                            // Mostrar éxito
                            alertDiv.className = 'alert alert-success';
                            alertDiv.textContent = data.message;
                            alertDiv.style.display = 'block';
                            
                            // Cerrar modal después de 1 segundo
                            setTimeout(() => {
                                const modal = bootstrap.Modal.getInstance(document.getElementById('addTipoModal'));
                                modal.hide();
                                document.getElementById('nuevo_tipo').value = '';
                                alertDiv.style.display = 'none';
                                
                                showToast('Tipo agregado exitosamente', 'success');
                            }, 1000);
                        } else {
                            alertDiv.className = 'alert alert-danger';
                            alertDiv.textContent = data.message;
                            alertDiv.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error); // Debug
                        alertDiv.className = 'alert alert-danger';
                        alertDiv.textContent = 'Error al agregar el tipo: ' + error.message;
                        alertDiv.style.display = 'block';
                    })
                    .finally(() => {
                        btnGuardar.disabled = false;
                        btnGuardar.innerHTML = '<i class="fas fa-save me-2"></i>Guardar Tipo';
                    });
                });
            }
        });

        // Sistema de búsqueda y filtrado de profesionales
        const searchInput = document.getElementById('searchProfessional');
        const filterRole = document.getElementById('filterRole');
        const filterSpecialty = document.getElementById('filterSpecialty');
        const medicoSelect = document.getElementById('medico_id');
        const countSpan = document.getElementById('professionalCount');

        // Guardar todas las opciones originales
        let allOptions = [];

        if (searchInput && filterRole && filterSpecialty && medicoSelect) {
            // Guardar todas las opciones al cargar
            const options = medicoSelect.querySelectorAll('option');
            options.forEach(option => {
                if (option.value) { // No guardar el placeholder
                    allOptions.push({
                        value: option.value,
                        text: option.textContent,
                        nombre: option.getAttribute('data-nombre') || '',
                        email: option.getAttribute('data-email') || '',
                        rol: option.getAttribute('data-rol') || '',
                        especialidad: option.getAttribute('data-especialidad') || '',
                        tipo: option.getAttribute('data-tipo') || '',
                        usuarioId: option.getAttribute('data-usuario-id') || ''
                    });
                }
            });

            function filterProfessionals() {
                const searchTerm = searchInput.value.toLowerCase().trim();
                const selectedRole = filterRole.value;
                const selectedSpecialty = filterSpecialty.value;

                // Limpiar el select (mantener solo el placeholder)
                medicoSelect.innerHTML = '<option value="">Seleccionar médico/veterinario...</option>';

                let visibleCount = 0;

                // Filtrar y agregar opciones que coincidan
                allOptions.forEach(optionData => {
                    let matchSearch = true;
                    let matchRole = true;
                    let matchSpecialty = true;

                    // Filtro de búsqueda por texto
                    if (searchTerm) {
                        matchSearch = optionData.nombre.includes(searchTerm) || optionData.email.includes(searchTerm);
                    }

                    // Filtro por rol
                    if (selectedRole) {
                        matchRole = optionData.rol === selectedRole;
                    }

                    // Filtro por especialidad
                    if (selectedSpecialty) {
                        matchSpecialty = optionData.especialidad === selectedSpecialty;
                    }

                    // Agregar opción si coincide con todos los filtros
                    if (matchSearch && matchRole && matchSpecialty) {
                        const option = document.createElement('option');
                        option.value = optionData.value;
                        option.textContent = optionData.text;
                        option.setAttribute('data-nombre', optionData.nombre);
                        option.setAttribute('data-email', optionData.email);
                        option.setAttribute('data-rol', optionData.rol);
                        option.setAttribute('data-especialidad', optionData.especialidad);
                        option.setAttribute('data-tipo', optionData.tipo);
                        option.setAttribute('data-usuario-id', optionData.usuarioId);

                        medicoSelect.appendChild(option);
                        visibleCount++;
                    }
                });

                // Actualizar contador
                if (countSpan) {
                    countSpan.textContent = visibleCount;
                }

                // Si solo hay una opción visible, seleccionarla automáticamente
                if (visibleCount === 1) {
                    medicoSelect.selectedIndex = 1; // Seleccionar la primera opción (después del placeholder)
                }
            }

            // Event listeners para búsqueda en tiempo real
            searchInput.addEventListener('input', filterProfessionals);
            filterRole.addEventListener('change', filterProfessionals);
            filterSpecialty.addEventListener('change', filterProfessionals);
        }
    </script>
    
    <!-- Modal para Agregar Nuevo Tipo -->
    <div class="modal fade" id="addTipoModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Agregar Nuevo Tipo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nuevo_tipo" class="form-label">Nombre del Tipo *</label>
                        <input type="text" class="form-control" id="nuevo_tipo" required placeholder="Ej: Spa, Rehabilitación">
                    </div>
                    <div id="tipoAlert" class="alert" style="display: none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnGuardarTipo">Guardar Tipo</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>