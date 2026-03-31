<?php
/**
 * Gestión de Usuarios - Doctor Frontera
 * Panel de administración para CRUD completo de usuarios
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$userId = $_GET['id'] ?? null;
$message = '';
$messageType = 'info';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'create') {
            // Crear nuevo usuario
            $nombre = sanitize($_POST['nombre']);
            $apellido = sanitize($_POST['apellido']);
            $email = sanitize($_POST['email']);
            $password = $_POST['password'];
            $rol_id = (int)$_POST['rol_id'];
            $telefono = sanitize($_POST['telefono'] ?? '');
            
            if (strlen($password) < 6) {
                throw new Exception('La contraseña debe tener al menos 6 caracteres');
            }
            
            // Verificar que el email no exista
            $existingUser = $db->selectOne("SELECT id FROM usuarios WHERE email = ?", [$email]);
            if ($existingUser) {
                throw new Exception('Ya existe un usuario con este email');
            }

            // Validar instituciones según el rol
            $instituciones = $_POST['instituciones'] ?? [];

            // Veterinarios DEBEN tener al menos una institución de tipo Veterinaria
            if ($rol_id == 4) {
                if (empty($instituciones)) {
                    throw new Exception('Los veterinarios deben estar asociados a al menos una institución veterinaria');
                }

                // Verificar que las instituciones seleccionadas sean de tipo Veterinaria
                $institucionesValidas = $db->select(
                    "SELECT id FROM instituciones WHERE id IN (" . implode(',', array_map('intval', $instituciones)) . ") AND tipo = 'Veterinaria'"
                );

                if (empty($institucionesValidas)) {
                    throw new Exception('Debe seleccionar al menos una institución de tipo Veterinaria');
                }
            }

            // Dentistas DEBEN tener al menos una institución de tipo Clínica Dental o Consultorio dental
            if ($rol_id == 5) {
                if (empty($instituciones)) {
                    throw new Exception('Los dentistas deben estar asociados a al menos una institución dental');
                }

                $institucionesValidas = $db->select(
                    "SELECT id FROM instituciones WHERE id IN (" . implode(',', array_map('intval', $instituciones)) . ") AND tipo IN ('Clínica Dental', 'Consultorio dental')"
                );

                if (empty($institucionesValidas)) {
                    throw new Exception('Debe seleccionar al menos una institución de tipo Clínica Dental o Consultorio dental');
                }
            }

            // Psicólogos DEBEN tener al menos una institución
            if ($rol_id == 6) {
                if (empty($instituciones)) {
                    throw new Exception('Los psicólogos deben estar asociados a al menos una institución');
                }
            }

            // Nutriólogos DEBEN tener al menos una institución
            if ($rol_id == 7) {
                if (empty($instituciones)) {
                    throw new Exception('Los nutriólogos deben estar asociados a al menos una institución');
                }
            }

            $result = createUser($email, $password, $nombre, $apellido, $rol_id, $telefono);
            
            if ($rol_id == 2 && isset($nuevoMedicoId)) {
                $db->execute(
                    "UPDATE medicos_perfiles SET celular_publico = ? WHERE medico_id = ?",
                    [$telefono, $nuevoMedicoId]
                );
            }
            
            if ($result['success']) {
                // Si es médico (rol_id = 2), crear perfil médico básico
                if ($rol_id == 2) {
                    try {
                        $db->beginTransaction();
        
                        // 1. Crear entrada en tabla medicos
                        $insertMedicoQuery = "INSERT INTO medicos (
                            usuario_id, ano_graduacion, anos_experiencia, verificado, 
                            mostrar_en_inicio, created_at, updated_at
                        ) VALUES (?, 2020, 0, 0, 0, NOW(), NOW())";
        
                        $nuevoMedicoId = $db->execute($insertMedicoQuery, [$result['user_id']]);
        
                        // 2. Generar slug único
                        $slug = generateMedicoSlug($nombre, $apellido, $db);
        
                        // 3. Crear perfil completo en medicos_perfiles
                        $insertPerfilQuery = "INSERT INTO medicos_perfiles (
                            medico_id, slug, ciudad, estado, perfil_activo, perfil_verificado, 
                            fecha_creacion, fecha_actualizacion, activo
                        ) VALUES (?, ?, NULL, NULL, 1, 0, NOW(), NOW(), 1)";
        
                        $db->execute($insertPerfilQuery, [$nuevoMedicoId, $slug]);
        
                        $db->commit();
        
                    } catch (Exception $e) {
                        $db->rollback();
                        // Log error but don't fail user creation
                        error_log("Error creating doctor profile for user {$result['user_id']}: " . $e->getMessage());
                    }

                    // Asignar instituciones al médico
                    if (!empty($instituciones) && isset($nuevoMedicoId)) {
                        foreach ($instituciones as $institucionId) {
                            try {
                                $db->execute(
                                    "INSERT INTO medicos_instituciones (medico_id, institucion_id) VALUES (?, ?)",
                                    [$nuevoMedicoId, (int)$institucionId]
                                );
                            } catch (Exception $e) {
                                error_log("Error asignando institución $institucionId al médico $nuevoMedicoId: " . $e->getMessage());
                            }
                        }
                    }
                }

                // Si es veterinario (rol_id = 4), crear perfil de veterinario
                if ($rol_id == 4) {
                    try {
                        $db->beginTransaction();

                        // 1. Crear entrada en tabla medicos (reutilizamos la misma tabla)
                        $insertMedicoQuery = "INSERT INTO medicos (
                            usuario_id, ano_graduacion, anos_experiencia, verificado,
                            mostrar_en_inicio, created_at, updated_at
                        ) VALUES (?, 2020, 0, 0, 0, NOW(), NOW())";

                        $nuevoVeterinarioId = $db->execute($insertMedicoQuery, [$result['user_id']]);

                        // 2. Generar slug único
                        $slug = generateMedicoSlug($nombre, $apellido, $db);

                        // 3. Crear perfil completo en medicos_perfiles
                        $insertPerfilQuery = "INSERT INTO medicos_perfiles (
                            medico_id, slug, ciudad, estado, perfil_activo, perfil_verificado,
                            fecha_creacion, fecha_actualizacion, activo
                        ) VALUES (?, ?, NULL, NULL, 1, 0, NOW(), NOW(), 1)";

                        $db->execute($insertPerfilQuery, [$nuevoVeterinarioId, $slug]);

                        // 4. Asignar instituciones veterinarias
                        if (!empty($instituciones)) {
                            foreach ($instituciones as $institucionId) {
                                $db->execute(
                                    "INSERT INTO medicos_instituciones (medico_id, institucion_id) VALUES (?, ?)",
                                    [$nuevoVeterinarioId, (int)$institucionId]
                                );
                            }
                        }

                        $db->commit();

                    } catch (Exception $e) {
                        $db->rollback();
                        error_log("Error creating veterinarian profile for user {$result['user_id']}: " . $e->getMessage());
                        throw new Exception('Error al crear perfil de veterinario: ' . $e->getMessage());
                    }
                }

                // Si es dentista (rol_id = 5), crear perfil de dentista
                if ($rol_id == 5) {
                    try {
                        $db->beginTransaction();

                        // 1. Crear entrada en tabla medicos (reutilizamos la misma tabla para profesionales de la salud)
                        $insertMedicoQuery = "INSERT INTO medicos (
                            usuario_id, ano_graduacion, anos_experiencia, verificado,
                            mostrar_en_inicio, created_at, updated_at
                        ) VALUES (?, 2020, 0, 0, 0, NOW(), NOW())";

                        $nuevoDentistaId = $db->execute($insertMedicoQuery, [$result['user_id']]);

                        // 2. Generar slug único
                        $slug = generateMedicoSlug($nombre, $apellido, $db);

                        // 3. Crear perfil completo en medicos_perfiles
                        $insertPerfilQuery = "INSERT INTO medicos_perfiles (
                            medico_id, slug, ciudad, estado, perfil_activo, perfil_verificado,
                            fecha_creacion, fecha_actualizacion, activo
                        ) VALUES (?, ?, NULL, NULL, 1, 0, NOW(), NOW(), 1)";

                        $db->execute($insertPerfilQuery, [$nuevoDentistaId, $slug]);

                        // 4. Asignar instituciones dentales
                        if (!empty($instituciones)) {
                            foreach ($instituciones as $institucionId) {
                                $db->execute(
                                    "INSERT INTO medicos_instituciones (medico_id, institucion_id) VALUES (?, ?)",
                                    [$nuevoDentistaId, (int)$institucionId]
                                );
                            }
                        }

                        $db->commit();

                    } catch (Exception $e) {
                        $db->rollback();
                        error_log("Error creating dentist profile for user {$result['user_id']}: " . $e->getMessage());
                        throw new Exception('Error al crear perfil de dentista: ' . $e->getMessage());
                    }
                }

                // Si es psicólogo (rol_id = 6), crear perfil de psicólogo
                if ($rol_id == 6) {
                    try {
                        $db->beginTransaction();

                        // 1. Crear entrada en tabla medicos (reutilizamos la misma tabla para profesionales de la salud)
                        $insertMedicoQuery = "INSERT INTO medicos (
                            usuario_id, ano_graduacion, anos_experiencia, verificado,
                            mostrar_en_inicio, created_at, updated_at
                        ) VALUES (?, 2020, 0, 0, 0, NOW(), NOW())";

                        $nuevoPsicologoId = $db->execute($insertMedicoQuery, [$result['user_id']]);

                        // 2. Generar slug único
                        $slug = generateMedicoSlug($nombre, $apellido, $db);

                        // 3. Crear perfil completo en medicos_perfiles
                        $insertPerfilQuery = "INSERT INTO medicos_perfiles (
                            medico_id, slug, ciudad, estado, perfil_activo, perfil_verificado,
                            fecha_creacion, fecha_actualizacion, activo
                        ) VALUES (?, ?, NULL, NULL, 1, 0, NOW(), NOW(), 1)";

                        $db->execute($insertPerfilQuery, [$nuevoPsicologoId, $slug]);

                        // 4. Asignar instituciones
                        if (!empty($instituciones)) {
                            foreach ($instituciones as $institucionId) {
                                $db->execute(
                                    "INSERT INTO medicos_instituciones (medico_id, institucion_id) VALUES (?, ?)",
                                    [$nuevoPsicologoId, (int)$institucionId]
                                );
                            }
                        }

                        $db->commit();

                    } catch (Exception $e) {
                        $db->rollback();
                        error_log("Error creating psychologist profile for user {$result['user_id']}: " . $e->getMessage());
                        throw new Exception('Error al crear perfil de psicólogo: ' . $e->getMessage());
                    }
                }

                // Si es nutriólogo (rol_id = 7), crear perfil de nutriólogo
                if ($rol_id == 7) {
                    try {
                        $db->beginTransaction();

                        // 1. Crear entrada en tabla medicos (reutilizamos la misma tabla para profesionales de la salud)
                        $insertMedicoQuery = "INSERT INTO medicos (
                            usuario_id, ano_graduacion, anos_experiencia, verificado,
                            mostrar_en_inicio, created_at, updated_at
                        ) VALUES (?, 2020, 0, 0, 0, NOW(), NOW())";

                        $nuevoNutriologoId = $db->execute($insertMedicoQuery, [$result['user_id']]);

                        // 2. Generar slug único
                        $slug = generateMedicoSlug($nombre, $apellido, $db);

                        // 3. Crear perfil completo en medicos_perfiles
                        $insertPerfilQuery = "INSERT INTO medicos_perfiles (
                            medico_id, slug, ciudad, estado, perfil_activo, perfil_verificado,
                            fecha_creacion, fecha_actualizacion, activo
                        ) VALUES (?, ?, NULL, NULL, 1, 0, NOW(), NOW(), 1)";

                        $db->execute($insertPerfilQuery, [$nuevoNutriologoId, $slug]);

                        // 4. Asignar instituciones
                        if (!empty($instituciones)) {
                            foreach ($instituciones as $institucionId) {
                                $db->execute(
                                    "INSERT INTO medicos_instituciones (medico_id, institucion_id) VALUES (?, ?)",
                                    [$nuevoNutriologoId, (int)$institucionId]
                                );
                            }
                        }

                        $db->commit();

                    } catch (Exception $e) {
                        $db->rollback();
                        error_log("Error creating nutriologist profile for user {$result['user_id']}: " . $e->getMessage());
                        throw new Exception('Error al crear perfil de nutriólogo: ' . $e->getMessage());
                    }
                }

                // Guardar instituciones en usuarios_instituciones (PARA TODOS LOS ROLES)
                if (!empty($instituciones)) {
                    foreach ($instituciones as $institucionId) {
                        try {
                            $db->execute(
                                "INSERT INTO usuarios_instituciones (usuario_id, institucion_id, profesional_principal, activo) VALUES (?, ?, 0, 1)
                                 ON DUPLICATE KEY UPDATE activo = 1",
                                [$result['user_id'], (int)$institucionId]
                            );
                        } catch (Exception $e) {
                            error_log("Error asignando institución $institucionId al usuario {$result['user_id']}: " . $e->getMessage());
                        }
                    }
                }

                $message = 'Usuario creado exitosamente';
                if ($rol_id == 2) {
                    $message .= '. Se ha creado un perfil médico básico que puede completar desde la gestión de médicos.';
                } elseif ($rol_id == 4) {
                    $message .= '. Se ha creado un perfil de veterinario vinculado a las instituciones seleccionadas.';
                } elseif ($rol_id == 6) {
                    $message .= '. Se ha creado un perfil de psicólogo vinculado a las instituciones seleccionadas.';
                } elseif ($rol_id == 7) {
                    $message .= '. Se ha creado un perfil de nutriólogo vinculado a las instituciones seleccionadas.';
                } elseif (!empty($instituciones)) {
                    $message .= '. Se han vinculado las instituciones seleccionadas.';
                }
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception($result['message']);
            }
            
        } elseif ($action === 'edit' && $userId) {
            // Actualizar usuario
            $nombre = sanitize($_POST['nombre']);
            $apellido = sanitize($_POST['apellido']);
            $email = sanitize($_POST['email']);
            $rol_id = (int)$_POST['rol_id'];
            $telefono = sanitize($_POST['telefono'] ?? '');
            $activo = isset($_POST['activo']) ? 1 : 0;
            $instituciones = $_POST['instituciones'] ?? [];

            // Validar instituciones según el rol
            if ($rol_id == 4) {
                if (empty($instituciones)) {
                    throw new Exception('Los veterinarios deben estar asociados a al menos una institución veterinaria');
                }

                $institucionesValidas = $db->select(
                    "SELECT id FROM instituciones WHERE id IN (" . implode(',', array_map('intval', $instituciones)) . ") AND tipo = 'Veterinaria'"
                );

                if (empty($institucionesValidas)) {
                    throw new Exception('Debe seleccionar al menos una institución de tipo Veterinaria');
                }
            }

            if ($rol_id == 5) {
                if (empty($instituciones)) {
                    throw new Exception('Los dentistas deben estar asociados a al menos una institución dental');
                }

                $institucionesValidas = $db->select(
                    "SELECT id FROM instituciones WHERE id IN (" . implode(',', array_map('intval', $instituciones)) . ") AND tipo IN ('Clínica Dental', 'Consultorio dental')"
                );

                if (empty($institucionesValidas)) {
                    throw new Exception('Debe seleccionar al menos una institución de tipo Clínica Dental o Consultorio dental');
                }
            }

            if ($rol_id == 6) {
                if (empty($instituciones)) {
                    throw new Exception('Los psicólogos deben estar asociados a al menos una institución');
                }
            }

            if ($rol_id == 7) {
                if (empty($instituciones)) {
                    throw new Exception('Los nutriólogos deben estar asociados a al menos una institución');
                }
            }

            // Verificar que el email no exista en otro usuario
            $existingUser = $db->selectOne("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$email, $userId]);
            if ($existingUser) {
                throw new Exception('Ya existe otro usuario con este email');
            }

            $updateQuery = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, rol_id = ?, telefono = ?, activo = ?, updated_at = NOW() WHERE id = ?";
            $params = [$nombre, $apellido, $email, $rol_id, $telefono, $activo, $userId];

            // Si se proporciona nueva contraseña
            if (!empty($_POST['password'])) {
                if (strlen($_POST['password']) < 6) {
                    throw new Exception('La contraseña debe tener al menos 6 caracteres');
                }
                $updateQuery = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, rol_id = ?, telefono = ?, activo = ?, password = ?, updated_at = NOW() WHERE id = ?";
                $params = [$nombre, $apellido, $email, $rol_id, $telefono, $activo, hashPassword($_POST['password']), $userId];
            }

            if ($db->execute($updateQuery, $params)) {
                // Actualizar instituciones en usuarios_instituciones (PARA TODOS LOS ROLES)
                // Eliminar instituciones actuales
                $db->execute("DELETE FROM usuarios_instituciones WHERE usuario_id = ?", [$userId]);

                // Agregar nuevas instituciones
                if (!empty($instituciones)) {
                    foreach ($instituciones as $institucionId) {
                        try {
                            $db->execute(
                                "INSERT INTO usuarios_instituciones (usuario_id, institucion_id, profesional_principal, activo) VALUES (?, ?, 0, 1)",
                                [$userId, (int)$institucionId]
                            );
                        } catch (Exception $e) {
                            error_log("Error asignando institución $institucionId al usuario $userId: " . $e->getMessage());
                        }
                    }
                }

                // Actualizar TAMBIÉN en medicos_instituciones si es médico, veterinario, dentista, psicólogo o nutriólogo (para mantener compatibilidad)
                if ($rol_id == 2 || $rol_id == 4 || $rol_id == 5 || $rol_id == 6 || $rol_id == 7) {
                    $medicoRow = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
                    if ($medicoRow) {
                        // Eliminar instituciones actuales
                        $db->execute("DELETE FROM medicos_instituciones WHERE medico_id = ?", [$medicoRow['id']]);

                        // Agregar nuevas instituciones
                        if (!empty($instituciones)) {
                            foreach ($instituciones as $institucionId) {
                                try {
                                    $db->execute(
                                        "INSERT INTO medicos_instituciones (medico_id, institucion_id) VALUES (?, ?)",
                                        [$medicoRow['id'], (int)$institucionId]
                                    );
                                } catch (Exception $e) {
                                    error_log("Error asignando institución $institucionId: " . $e->getMessage());
                                }
                            }
                        }
                    }
                }

                $message = 'Usuario actualizado exitosamente';
                $messageType = 'success';
            } else {
                throw new Exception('Error al actualizar usuario');
            }
            
            if ($rol_id == 2 || $rol_id == 4 || $rol_id == 5 || $rol_id == 6 || $rol_id == 7) {
                $medicoId = $db->selectOne(
                    "SELECT id FROM medicos WHERE usuario_id = ?",
                    [$userId]
                );
    
                if ($medicoId) {
                    // Sincronizar teléfono y foto
                    $db->execute(
                        "UPDATE medicos_perfiles SET celular_publico = ?, foto_perfil = ? WHERE medico_id = ?",
                        [$telefono, null, $medicoId['id']] // null porque no manejamos foto aquí
                    );
        
                    $db->execute(
                        "UPDATE medicos SET foto_perfil = ? WHERE id = ?",
                        [null, $medicoId['id']]
                    );
                }
            }
            
        } elseif ($action === 'delete' && $userId) {
            // Verificar que no se elimine a sí mismo
            $currentUser = getCurrentUser();
            if ($userId == $currentUser['id']) {
                throw new Exception('No puedes eliminar tu propia cuenta');
            }
            
            // Verificar si es el único administrador
            $adminCount = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 1 AND activo = 1")['total'];
            $userToDelete = $db->selectOne("SELECT rol_id FROM usuarios WHERE id = ?", [$userId]);
            
            if ($adminCount <= 1 && $userToDelete['rol_id'] == 1) {
                throw new Exception('No puedes eliminar el único administrador del sistema');
            }
            
            if ($db->execute("DELETE FROM usuarios WHERE id = ?", [$userId])) {
                $message = 'Usuario eliminado exitosamente';
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception('Error al eliminar usuario');
            }
            
        } elseif ($action === 'toggle_status' && $userId) {
            // Cambiar estado activo/inactivo
            $currentUser = getCurrentUser();
            if ($userId == $currentUser['id']) {
                throw new Exception('No puedes desactivar tu propia cuenta');
            }
            
            $current = $db->selectOne("SELECT activo, rol_id FROM usuarios WHERE id = ?", [$userId]);
            $newValue = $current['activo'] ? 0 : 1;
            
            // Verificar si es el único administrador activo
            if ($current['rol_id'] == 1 && $newValue == 0) {
                $activeAdminCount = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 1 AND activo = 1")['total'];
                if ($activeAdminCount <= 1) {
                    throw new Exception('No puedes desactivar el único administrador activo del sistema');
                }
            }
            
            if ($db->execute("UPDATE usuarios SET activo = ?, updated_at = NOW() WHERE id = ?", [$newValue, $userId])) {
                $message = $newValue ? 'Usuario activado exitosamente' : 'Usuario desactivado exitosamente';
                $messageType = 'success';
            } else {
                throw new Exception('Error al cambiar estado del usuario');
            }
            
        } elseif ($action === 'reset_password' && $userId) {
            // Resetear contraseña
            $newPassword = generateRandomPassword();
            $hashedPassword = hashPassword($newPassword);
            
            if ($db->execute("UPDATE usuarios SET password = ?, updated_at = NOW() WHERE id = ?", [$hashedPassword, $userId])) {
                $user = $db->selectOne("SELECT nombre, apellido, email FROM usuarios WHERE id = ?", [$userId]);
                $message = "Contraseña reseteada exitosamente. Nueva contraseña: <strong>$newPassword</strong>";
                $messageType = 'warning';
            } else {
                throw new Exception('Error al resetear contraseña');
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
    $perPage = 15;
    $offset = ($page - 1) * $perPage;
    
    $filtroRol = $_GET['rol'] ?? '';
    $filtroActivo = $_GET['activo'] ?? '';
    $busqueda = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if ($filtroRol) {
        $whereConditions[] = "u.rol_id = ?";
        $params[] = $filtroRol;
    }
    
    if ($filtroActivo !== '') {
        $whereConditions[] = "u.activo = ?";
        $params[] = (int)$filtroActivo;
    }
    
    if ($busqueda) {
        $whereConditions[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $usuarios = $db->select(
        "SELECT u.*, r.nombre as rol_nombre 
         FROM usuarios u 
         JOIN roles r ON u.rol_id = r.id 
         $whereClause
         ORDER BY u.created_at DESC 
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );
    
    // Contar total para paginación
    $totalUsuarios = $db->selectOne(
        "SELECT COUNT(*) as total FROM usuarios u $whereClause",
        $params
    )['total'];
    
    $totalPages = ceil($totalUsuarios / $perPage);
    
} elseif ($action === 'edit' && $userId) {
    $usuario = $db->selectOne(
        "SELECT u.*, r.nombre as rol_nombre
         FROM usuarios u
         JOIN roles r ON u.rol_id = r.id
         WHERE u.id = ?",
        [$userId]
    );

    if (!$usuario) {
        $message = 'Usuario no encontrado';
        $messageType = 'error';
        $action = 'list';
    }
}

// Obtener roles para formularios
$roles = $db->select("SELECT * FROM roles ORDER BY id");

// Obtener instituciones activas
$instituciones = $db->select("SELECT * FROM instituciones WHERE activo = 1 ORDER BY nombre");

// Obtener instituciones vinculadas del usuario si está editando
$institucionesUsuario = [];
if ($action === 'edit' && $userId) {
    // Primero intentar obtener de usuarios_instituciones (nueva tabla universal)
    $institucionesUsuario = $db->select(
        "SELECT institucion_id FROM usuarios_instituciones WHERE usuario_id = ?",
        [$userId]
    );
    $institucionesUsuario = array_column($institucionesUsuario, 'institucion_id');

    // Si está vacío y es médico/veterinario, intentar de medicos_instituciones (tabla antigua)
    if (empty($institucionesUsuario)) {
        $medicoRow = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
        if ($medicoRow) {
            $institucionesUsuario = $db->select(
                "SELECT institucion_id FROM medicos_instituciones WHERE medico_id = ?",
                [$medicoRow['id']]
            );
            $institucionesUsuario = array_column($institucionesUsuario, 'institucion_id');
        }
    }
}

$pageTitle = $action === 'create' ? 'Crear Usuario' :
            ($action === 'edit' ? 'Editar Usuario' : 'Gestión de Usuarios');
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

        /* Table Styles */
        .users-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .table thead th {
            border: none;
            background: var(--admin-primary);
            color: white;
            font-weight: 600;
            padding: 15px;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-color: #f1f3f4;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .role-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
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
        }

        .content-body {
            padding: 25px;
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

        /* Password Strength */
        .password-strength {
            font-size: 12px;
            margin-top: 5px;
        }

        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }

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

        /* Loading animations */
        .btn-loading {
            position: relative;
            pointer-events: none;
        }

        .btn-loading::after {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin-left: -8px;
            margin-top: -8px;
            border-radius: 50%;
            border: 2px solid transparent;
            border-top-color: #ffffff;
            animation: button-loading-spinner 1s ease infinite;
        }

        @keyframes button-loading-spinner {
            from {
                transform: rotate(0turn);
            }
            to {
                transform: rotate(1turn);
            }
        }
    </style>
</head>
<body>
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
                    <i class="fas fa-plus me-1"></i>Nuevo Usuario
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
            <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <!-- Statistics -->
                <?php
                $totalUsuarios = $db->selectOne("SELECT COUNT(*) as total FROM usuarios")['total'];
                $usuariosActivos = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1")['total'];
                $administradores = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 1")['total'];
                $medicos = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 2")['total'];
                $veterinarios = $db->selectOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = 4")['total'];
                ?>
                
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card primary" >
                            <div class="stat-number text-primary"><?php echo $totalUsuarios; ?></div>
                            <div class="stat-label">Total Usuarios</div>
                            <i class="fas fa-users stat-icon text-primary"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card success"  data-aos-delay="100">
                            <div class="stat-number text-success"><?php echo $usuariosActivos; ?></div>
                            <div class="stat-label">Activos</div>
                            <i class="fas fa-user-check stat-icon text-success"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card info"  data-aos-delay="200">
                            <div class="stat-number text-info"><?php echo $medicos; ?></div>
                            <div class="stat-label">Médicos</div>
                            <i class="fas fa-user-md stat-icon text-info"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card" style="border-left-color: #8b4513;"  data-aos-delay="250">
                            <div class="stat-number" style="color: #8b4513;"><?php echo $veterinarios; ?></div>
                            <div class="stat-label">Veterinarios</div>
                            <i class="fas fa-paw stat-icon" style="color: #8b4513;"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card warning"  data-aos-delay="300">
                            <div class="stat-number text-warning"><?php echo $administradores; ?></div>
                            <div class="stat-label">Administradores</div>
                            <i class="fas fa-user-shield stat-icon text-warning"></i>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="filters-container" >
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="action" value="list">
                        
                        <div class="col-md-4">
                            <label class="form-label">Buscar</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                                   placeholder="Nombre, apellido o email...">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Rol</label>
                            <select class="form-select" name="rol">
                                <option value="">Todos</option>
                                <?php foreach ($roles as $rol): ?>
                                <option value="<?php echo $rol['id']; ?>" 
                                        <?php echo ($_GET['rol'] ?? '') == $rol['id'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($rol['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="activo">
                                <option value="">Todos</option>
                                <option value="1" <?php echo ($_GET['activo'] ?? '') === '1' ? 'selected' : ''; ?>>Activos</option>
                                <option value="0" <?php echo ($_GET['activo'] ?? '') === '0' ? 'selected' : ''; ?>>Inactivos</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filtrar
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

                <!-- Tabla de Usuarios -->
                <div class="users-table"  data-aos-delay="100">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($usuarios)): ?>
                                    <?php foreach ($usuarios as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if (!empty($user['foto_perfil'])): ?>
                                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($user['foto_perfil']); ?>" 
                                                         class="user-avatar me-3" alt="Avatar">
                                                <?php else: ?>
                                                    <div class="user-avatar bg-secondary d-flex align-items-center justify-content-center me-3">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']); ?></strong>
                                                    <?php if ($user['telefono']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($user['telefono']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($user['email']); ?>
                                            <?php if ($user['email_verificado']): ?>
                                                <i class="fas fa-check-circle text-success ms-1" title="Email verificado"></i>
                                            <?php else: ?>
                                                <i class="fas fa-clock text-warning ms-1" title="Email no verificado"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="role-badge 
                                                <?php echo $user['rol_nombre'] === 'admin' ? 'bg-danger text-white' : 
                                                          ($user['rol_nombre'] === 'medico' ? 'bg-success text-white' : 'bg-primary text-white'); ?>">
                                                <?php echo ucfirst($user['rol_nombre']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $user['activo'] ? 'bg-success text-white' : 'bg-danger text-white'; ?>">
                                                <?php echo $user['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo formatDate($user['created_at'], 'd/m/Y'); ?><br>
                                                <?php echo formatDate($user['created_at'], 'H:i'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="?action=edit&id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                
                                                <?php if ($user['id'] != $currentUser['id']): ?>
                                                <button class="btn btn-outline-<?php echo $user['activo'] ? 'warning' : 'success'; ?> btn-sm" 
                                                        onclick="toggleUserStatus(<?php echo $user['id']; ?>)" 
                                                        title="<?php echo $user['activo'] ? 'Desactivar' : 'Activar'; ?>">
                                                    <i class="fas fa-<?php echo $user['activo'] ? 'pause' : 'play'; ?>"></i>
                                                </button>
                                                
                                                <button class="btn btn-outline-info btn-sm" 
                                                        onclick="resetPassword(<?php echo $user['id']; ?>)" 
                                                        title="Resetear Contraseña">
                                                    <i class="fas fa-key"></i>
                                                </button>
                                                
                                                <button class="btn btn-outline-danger btn-sm" 
                                                        onclick="deleteUser(<?php echo $user['id']; ?>)" 
                                                        title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-users fa-3x mb-3"></i>
                                                <p>No hay usuarios que mostrar</p>
                                                <?php if (!empty($_GET['search']) || !empty($_GET['rol']) || !empty($_GET['activo'])): ?>
                                                <a href="?action=list" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-times me-1"></i>Limpiar filtros
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Paginación -->
                <?php if ($totalPages > 1): ?>
                <nav class="mt-4"  data-aos-delay="200">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?action=list&page=<?php echo $page-1; ?>&<?php echo http_build_query(array_filter($_GET)); ?>">
                                <i class="fas fa-chevron-left"></i> Anterior
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?action=list&page=<?php echo $i; ?>&<?php echo http_build_query(array_filter($_GET)); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?action=list&page=<?php echo $page+1; ?>&<?php echo http_build_query(array_filter($_GET)); ?>">
                                Siguiente <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            Mostrando <?php echo (($page-1) * $perPage) + 1; ?> - 
                            <?php echo min($page * $perPage, $totalUsuarios); ?> de 
                            <?php echo $totalUsuarios; ?> usuarios
                        </small>
                    </div>
                </nav>
                <?php endif; ?>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulario de Crear/Editar Usuario -->
                <form method="POST" id="userForm">
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Información Personal -->
                            <div class="content-card" >
                                <h5 class="content-header">
                                    <i class="fas fa-user me-2"></i>Información Personal
                                </h5>
                                <div class="content-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="nombre" class="form-label">
                                                <i class="fas fa-user me-2"></i>Nombre *
                                            </label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                                   value="<?php echo htmlspecialchars($usuario['nombre'] ?? ''); ?>" 
                                                   required maxlength="100" autocomplete="given-name">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="apellido" class="form-label">
                                                <i class="fas fa-user me-2"></i>Apellido *
                                            </label>
                                            <input type="text" class="form-control" id="apellido" name="apellido" 
                                                   value="<?php echo htmlspecialchars($usuario['apellido'] ?? ''); ?>" 
                                                   required maxlength="100" autocomplete="family-name">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">
                                                <i class="fas fa-envelope me-2"></i>Email *
                                            </label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($usuario['email'] ?? ''); ?>" 
                                                   required maxlength="150" autocomplete="email">
                                            <div class="form-text">Este será el nombre de usuario para iniciar sesión</div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="telefono" class="form-label">
                                                <i class="fas fa-phone me-2"></i>Teléfono
                                            </label>
                                            <input type="tel" class="form-control" id="telefono" name="telefono" 
                                                   value="<?php echo htmlspecialchars($usuario['telefono'] ?? ''); ?>" 
                                                   maxlength="20" autocomplete="tel">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="rol_id" class="form-label">
                                                <i class="fas fa-user-tag me-2"></i>Rol *
                                            </label>
                                            <select class="form-select" id="rol_id" name="rol_id" required>
                                                <option value="">Seleccionar rol</option>
                                                <?php foreach ($roles as $rol): ?>
                                                <option value="<?php echo $rol['id']; ?>" 
                                                        <?php echo ($usuario['rol_id'] ?? '') == $rol['id'] ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($rol['nombre']); ?>
                                                    <?php if ($rol['descripcion']): ?>
                                                        - <?php echo htmlspecialchars($rol['descripcion']); ?>
                                                    <?php endif; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="password" class="form-label">
                                                <i class="fas fa-lock me-2"></i>Contraseña 
                                                <?php echo $action === 'edit' ? '(dejar vacío para no cambiar)' : '*'; ?>
                                            </label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password" name="password" 
                                                       <?php echo $action === 'create' ? 'required' : ''; ?> 
                                                       minlength="6" autocomplete="new-password">
                                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            <div class="password-strength" id="passwordStrength"></div>
                                            <?php if ($action === 'create'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-info mt-2" id="generatePassword">
                                                <i class="fas fa-random me-1"></i>Generar Contraseña
                                            </button>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Instituciones (médicos y veterinarios) -->
                                        <div class="col-12 mb-3" id="instituciones-container" style="display: none;">
                                            <label class="form-label">
                                                <i class="fas fa-hospital me-2"></i>Instituciones
                                                <span id="instituciones-required" style="display: none;">*</span>
                                            </label>
                                            <p class="text-muted small mb-2" id="instituciones-help">
                                                Selecciona las instituciones a las que pertenece
                                            </p>
                                            <div class="row" id="instituciones-list">
                                                <?php foreach ($instituciones as $institucion): ?>
                                                <div class="col-md-6 mb-2 institucion-item" data-tipo="<?php echo strtolower($institucion['tipo']); ?>">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                               name="instituciones[]"
                                                               value="<?php echo $institucion['id']; ?>"
                                                               id="inst_<?php echo $institucion['id']; ?>"
                                                               <?php echo (in_array($institucion['id'], $institucionesUsuario)) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="inst_<?php echo $institucion['id']; ?>">
                                                            <?php echo htmlspecialchars($institucion['nombre']); ?>
                                                            <small class="text-muted">(<?php echo htmlspecialchars($institucion['tipo']); ?>)</small>
                                                        </label>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <?php if ($action === 'edit'): ?>
                                        <div class="col-12">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="activo" name="activo" 
                                                       <?php echo ($usuario['activo'] ?? 1) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="activo">
                                                    <i class="fas fa-check-circle text-success me-1"></i>
                                                    Usuario activo
                                                </label>
                                                <small class="form-text text-muted d-block">
                                                    Los usuarios inactivos no pueden iniciar sesión
                                                </small>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <!-- Información del Usuario -->
                            <?php if ($action === 'edit'): ?>
                            <div class="content-card"  data-aos-delay="100">
                                <h5 class="content-header">
                                    <i class="fas fa-info-circle me-2"></i>Información del Usuario
                                </h5>
                                <div class="content-body">
                                    <div class="text-center mb-3">
                                        <?php if (!empty($usuario['foto_perfil'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($usuario['foto_perfil']); ?>" 
                                                 class="user-avatar mb-2" style="width: 100px; height: 100px;" alt="Avatar">
                                        <?php else: ?>
                                            <div class="bg-secondary d-flex align-items-center justify-content-center mx-auto mb-2" 
                                                 style="width: 100px; height: 100px; border-radius: 50%;">
                                                <i class="fas fa-user fa-3x text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                        <h6><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></h6>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Rol Actual:</strong>
                                        <br>
                                        <span class="role-badge 
                                            <?php echo $usuario['rol_nombre'] === 'admin' ? 'bg-danger text-white' : 
                                                      ($usuario['rol_nombre'] === 'medico' ? 'bg-success text-white' : 'bg-primary text-white'); ?>">
                                            <?php echo ucfirst($usuario['rol_nombre']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Estado:</strong>
                                        <br>
                                        <span class="status-badge <?php echo $usuario['activo'] ? 'bg-success text-white' : 'bg-danger text-white'; ?>">
                                            <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Email Verificado:</strong>
                                        <br>
                                        <?php if ($usuario['email_verificado']): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>Verificado
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">
                                                <i class="fas fa-clock me-1"></i>Pendiente
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Fecha de Registro:</strong>
                                        <br><small><?php echo formatDate($usuario['created_at'], 'd/m/Y H:i'); ?></small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Última Actualización:</strong>
                                        <br><small><?php echo formatDate($usuario['updated_at'], 'd/m/Y H:i'); ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Roles y Permisos -->
                            <div class="content-card"  data-aos-delay="<?php echo $action === 'edit' ? '200' : '100'; ?>">
                                <h5 class="content-header">
                                    <i class="fas fa-shield-alt me-2"></i>Roles y Permisos
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3">
                                        <h6><i class="fas fa-user-shield text-danger me-2"></i>Administrador</h6>
                                        <small class="text-muted">Acceso completo al panel de administración</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6><i class="fas fa-user-md text-success me-2"></i>Médico</h6>
                                        <small class="text-muted">Acceso a Social Medic y gestión de citas</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6><i class="fas fa-paw text-warning me-2" style="color: #8b4513;"></i>Veterinario</h6>
                                        <small class="text-muted">Acceso a gestión de pacientes veterinarios</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6><i class="fas fa-user text-primary me-2"></i>Usuario</h6>
                                        <small class="text-muted">Acceso básico como paciente</small>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Importante:</strong> Cambiar el rol puede afectar los permisos del usuario.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Botones de Acción -->
                    <div class="text-center mt-4"  data-aos-delay="300">
                        <button type="submit" class="btn btn-admin btn-lg me-3" id="submitBtn">
                            <i class="fas fa-save me-2"></i>
                            <?php echo $action === 'create' ? 'Crear Usuario' : 'Actualizar Usuario'; ?>
                        </button>
                        <a href="?action=list" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-arrow-left me-2"></i>Volver a la Lista
                        </a>
                    </div>
                </form>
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

        // User management functions
        function toggleUserStatus(userId) {
            if (confirm('¿Estás seguro de cambiar el estado de este usuario?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=toggle_status&id=${userId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteUser(userId) {
            if (confirm('¿Estás seguro de eliminar este usuario? Esta acción no se puede deshacer.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=delete&id=${userId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function resetPassword(userId) {
            if (confirm('¿Estás seguro de resetear la contraseña de este usuario? Se generará una nueva contraseña automáticamente.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=reset_password&id=${userId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        <?php if ($action === 'create' || $action === 'edit'): ?>
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Generate random password
        <?php if ($action === 'create'): ?>
        document.getElementById('generatePassword').addEventListener('click', function() {
            const password = generateRandomPassword();
            document.getElementById('password').value = password;
            
            // Trigger password strength check
            document.getElementById('password').dispatchEvent(new Event('input'));
            
            showToast(`Contraseña generada: ${password}`, 'info');
        });

        function generateRandomPassword() {
            const length = 10;
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
            let password = "";
            for (let i = 0; i < length; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            return password;
        }
        <?php endif; ?>

        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.textContent = '';
                return;
            }
            
            let strength = 0;
            let feedback = [];
            
            if (password.length >= 8) strength++;
            else feedback.push('al menos 8 caracteres');
            
            if (/[a-z]/.test(password)) strength++;
            else feedback.push('minúsculas');
            
            if (/[A-Z]/.test(password)) strength++;
            else feedback.push('mayúsculas');
            
            if (/[0-9]/.test(password)) strength++;
            else feedback.push('números');
            
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            else feedback.push('símbolos');
            
            if (strength < 2) {
                strengthDiv.className = 'password-strength strength-weak';
                strengthDiv.textContent = 'Débil - Falta: ' + feedback.slice(0, 3).join(', ');
            } else if (strength < 4) {
                strengthDiv.className = 'password-strength strength-medium';
                strengthDiv.textContent = 'Media - Mejora: ' + feedback.slice(0, 2).join(', ');
            } else {
                strengthDiv.className = 'password-strength strength-strong';
                strengthDiv.textContent = 'Fuerte ✓';
            }
        });

        // Role change - Mostrar instituciones para TODOS los roles
        document.getElementById('rol_id').addEventListener('change', function() {
            const rolId = parseInt(this.value);
            const institucionesContainer = document.getElementById('instituciones-container');
            const institucionesRequired = document.getElementById('instituciones-required');
            const institucionesHelp = document.getElementById('instituciones-help');
            const institucionItems = document.querySelectorAll('.institucion-item');

            // CAMBIO: Mostrar instituciones para TODOS los roles
            institucionesContainer.style.display = 'block';

            if (rolId === 4) {
                // Veterinarios: Obligatorio, solo mostrar instituciones de tipo Veterinaria
                institucionesRequired.style.display = 'inline';
                institucionesHelp.textContent = 'Selecciona al menos una institución veterinaria (Obligatorio)';

                // Mostrar solo instituciones de tipo Veterinaria
                institucionItems.forEach(item => {
                    const tipo = item.dataset.tipo ? item.dataset.tipo.toLowerCase() : '';
                    if (tipo === 'veterinaria') {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                        item.querySelector('input').checked = false;
                    }
                });

            } else if (rolId === 5) {
                // Dentistas: Obligatorio, solo mostrar instituciones dentales
                institucionesRequired.style.display = 'inline';
                institucionesHelp.textContent = 'Selecciona al menos una institución dental (Obligatorio)';

                // Mostrar solo instituciones dentales
                institucionItems.forEach(item => {
                    const tipo = item.dataset.tipo ? item.dataset.tipo.toLowerCase() : '';
                    if (tipo === 'clínica dental' || tipo === 'consultorio dental') {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                        item.querySelector('input').checked = false;
                    }
                });

            }
 else {
                // Todos los demás roles: Opcional, cualquier institución
                institucionesRequired.style.display = 'none';

                if (rolId === 2) {
                    institucionesHelp.textContent = 'Selecciona las instituciones a las que pertenece (Opcional)';
                } else {
                    institucionesHelp.textContent = 'Selecciona las instituciones que este usuario puede administrar (Opcional)';
                }

                // Mostrar todas las instituciones
                institucionItems.forEach(item => {
                    item.style.display = 'block';
                });
            }

            const roleName = this.options[this.selectedIndex].text;
            showToast(`Rol seleccionado: ${roleName}`, 'info');
        });

        // Trigger al cargar la página si hay un rol seleccionado
        if (document.getElementById('rol_id').value) {
            document.getElementById('rol_id').dispatchEvent(new Event('change'));
        }

        // Form validation
        document.getElementById('userForm').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const apellido = document.getElementById('apellido').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const rol_id = document.getElementById('rol_id').value;
            
            if (!nombre || !apellido || !email || !rol_id) {
                e.preventDefault();
                showToast('Por favor, completa todos los campos obligatorios', 'error');
                return false;
            }

            // Validar instituciones para veterinarios (rol_id = 4)
            if (parseInt(rol_id) === 4) {
                const institucionesChecked = document.querySelectorAll('input[name="instituciones[]"]:checked');
                if (institucionesChecked.length === 0) {
                    e.preventDefault();
                    showToast('Los veterinarios deben estar asociados a al menos una institución veterinaria', 'error');
                    return false;
                }
            }

            // Validar instituciones para dentistas (rol_id = 5)
            if (parseInt(rol_id) === 5) {
                const institucionesChecked = document.querySelectorAll('input[name="instituciones[]"]:checked');
                if (institucionesChecked.length === 0) {
                    e.preventDefault();
                    showToast('Los dentistas deben estar asociados a al menos una institución dental', 'error');
                    return false;
                }
            }
            
            <?php if ($action === 'create'): ?>
            if (!password || password.length < 6) {
                e.preventDefault();
                showToast('La contraseña debe tener al menos 6 caracteres', 'error');
                return false;
            }
            <?php else: ?>
            if (password && password.length < 6) {
                e.preventDefault();
                showToast('La contraseña debe tener al menos 6 caracteres', 'error');
                return false;
            }
            <?php endif; ?>
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showToast('Por favor, ingresa un email válido', 'error');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
            submitBtn.classList.add('btn-loading');
            submitBtn.disabled = true;
            
            // Re-enable after a delay (form will submit normally)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.classList.remove('btn-loading');
                submitBtn.disabled = false;
            }, 5000);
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

        // Auto-dismiss alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-warning)');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const closeBtn = alert.querySelector('.btn-close');
                    if (closeBtn) {
                        closeBtn.click();
                    }
                }, 8000);
            });
        });

        // Mobile responsive
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }

        // Search functionality
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    this.form.submit();
                }
            });
        }

        // Auto-submit filters after short delay
        document.querySelectorAll('select[name="rol"], select[name="activo"]').forEach(select => {
            select.addEventListener('change', function() {
                // Small delay to allow user to change multiple filters
                setTimeout(() => {
                    this.form.submit();
                }, 500);
            });
        });

        // Confirm navigation away from unsaved form
        <?php if ($action === 'create' || $action === 'edit'): ?>
        let formChanged = false;
        document.getElementById('userForm').addEventListener('change', function() {
            formChanged = true;
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        document.getElementById('userForm').addEventListener('submit', function() {
            formChanged = false;
        });
        <?php endif; ?>

        // Show success message on load
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($action === 'list'): ?>
            setTimeout(() => {
                showToast('Gestor de usuarios cargado exitosamente', 'success');
            }, 1000);
            <?php endif; ?>
        });
    </script>
</body>
</html>

<?php
// Función auxiliar para generar slug de médico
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