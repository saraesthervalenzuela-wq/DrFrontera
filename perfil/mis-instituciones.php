<?php
/**
 * Mis Instituciones - Premium Design
 * Gestión de instituciones para profesionales principales
 */

// Esta sección está disponible para todos los usuarios
$userId = $currentUser['id'];
$message = '';
$messageType = '';

// Procesar acciones de invitaciones
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $action = $_POST['action'];

        // Acciones de invitaciones
        if ($action === 'enviar_invitacion') {
            $institucionId = (int)$_POST['institucion_id'];
            $usuarioInvitadoInput = $_POST['usuario_invitado_id'] ?? '';
            $mensaje = sanitize($_POST['mensaje'] ?? '');

            // Verificar que el usuario actual es principal de esta institución
            $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
            $medicoId = $medicoData ? $medicoData['id'] : 0;

            $esPrincipal = false;
            if ($medicoId > 0) {
                $check = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ? AND profesional_principal = 1", [$medicoId, $institucionId]);
                if ($check) $esPrincipal = true;
            }
            if (!$esPrincipal) {
                $check = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ? AND profesional_principal = 1", [$userId, $institucionId]);
                if ($check) $esPrincipal = true;
            }

            if (!$esPrincipal) {
                throw new Exception('No tienes permisos para enviar invitaciones desde esta institución');
            }

            // Determinar si es usuario normal o médico/veterinario
            $esUsuarioNormal = strpos($usuarioInvitadoInput, 'u') === 0;
            $usuarioInvitadoId = $esUsuarioNormal ? (int)str_replace('u', '', $usuarioInvitadoInput) : 0;

            if (!$esUsuarioNormal) {
                $medicoInvitadoId = (int)$usuarioInvitadoInput;
                $medicoInvitado = $db->selectOne("SELECT usuario_id FROM medicos WHERE id = ?", [$medicoInvitadoId]);
                if ($medicoInvitado) {
                    $usuarioInvitadoId = $medicoInvitado['usuario_id'];
                }
            }

            if (!$usuarioInvitadoId) {
                throw new Exception('Usuario no encontrado');
            }

            // Verificar que no esté ya vinculado
            $yaVinculado = false;
            if ($medicoData) {
                $vinculo = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = (SELECT id FROM medicos WHERE usuario_id = ?) AND institucion_id = ?", [$usuarioInvitadoId, $institucionId]);
                if ($vinculo) $yaVinculado = true;
            }
            if (!$yaVinculado) {
                $vinculo = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ?", [$usuarioInvitadoId, $institucionId]);
                if ($vinculo) $yaVinculado = true;
            }

            if ($yaVinculado) {
                throw new Exception('Este usuario ya está vinculado a la institución');
            }

            // Verificar que no tenga una invitación pendiente
            $invitacionPendiente = $db->selectOne(
                "SELECT id FROM invitaciones_instituciones WHERE usuario_invitado_id = ? AND institucion_id = ? AND estado = 'pendiente'",
                [$usuarioInvitadoId, $institucionId]
            );

            if ($invitacionPendiente) {
                throw new Exception('Ya existe una invitación pendiente para este usuario');
            }

            // Crear invitación
            $db->execute(
                "INSERT INTO invitaciones_instituciones (institucion_id, usuario_invitado_id, usuario_invitador_id, mensaje) VALUES (?, ?, ?, ?)",
                [$institucionId, $usuarioInvitadoId, $userId, $mensaje]
            );

            $message = 'Invitación enviada exitosamente';
            $messageType = 'success';

        } elseif ($action === 'aceptar_invitacion') {
            $invitacionId = (int)$_POST['invitacion_id'];

            $invitacion = $db->selectOne(
                "SELECT * FROM invitaciones_instituciones WHERE id = ? AND usuario_invitado_id = ? AND estado = 'pendiente'",
                [$invitacionId, $userId]
            );

            if (!$invitacion) {
                throw new Exception('Invitación no encontrada');
            }

            $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
            $medicoId = $medicoData ? $medicoData['id'] : 0;

            if ($medicoId > 0) {
                $db->execute(
                    "INSERT INTO medicos_instituciones (medico_id, institucion_id, profesional_principal) VALUES (?, ?, 0)",
                    [$medicoId, $invitacion['institucion_id']]
                );
            } else {
                $db->execute(
                    "INSERT INTO usuarios_instituciones (usuario_id, institucion_id, profesional_principal) VALUES (?, ?, 0)",
                    [$userId, $invitacion['institucion_id']]
                );
            }

            $db->execute(
                "UPDATE invitaciones_instituciones SET estado = 'aceptada', fecha_respuesta = NOW() WHERE id = ?",
                [$invitacionId]
            );

            $message = 'Te has unido a la institución exitosamente';
            $messageType = 'success';

        } elseif ($action === 'rechazar_invitacion') {
            $invitacionId = (int)$_POST['invitacion_id'];

            $invitacion = $db->selectOne(
                "SELECT * FROM invitaciones_instituciones WHERE id = ? AND usuario_invitado_id = ? AND estado = 'pendiente'",
                [$invitacionId, $userId]
            );

            if (!$invitacion) {
                throw new Exception('Invitación no encontrada');
            }

            $db->execute(
                "UPDATE invitaciones_instituciones SET estado = 'rechazada', fecha_respuesta = NOW() WHERE id = ?",
                [$invitacionId]
            );

            $message = 'Invitación rechazada';
            $messageType = 'success';

        } elseif ($action === 'toggle_principal') {
            $institucionId = (int)$_POST['institucion_id'];
            $medicoId = (int)($_POST['medico_id'] ?? 0);
            $usuarioId = (int)($_POST['usuario_id'] ?? 0);

            $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
            $currentMedicoId = $medicoData ? $medicoData['id'] : 0;

            $esPrincipal = false;
            if ($currentMedicoId > 0) {
                $check = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ? AND profesional_principal = 1", [$currentMedicoId, $institucionId]);
                if ($check) $esPrincipal = true;
            }
            if (!$esPrincipal) {
                $check = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ? AND profesional_principal = 1", [$userId, $institucionId]);
                if ($check) $esPrincipal = true;
            }

            if (!$esPrincipal) {
                throw new Exception('No tienes permisos para gestionar usuarios de esta institución');
            }

            $newValue = 0;
            if ($medicoId > 0) {
                $current = $db->selectOne("SELECT profesional_principal FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?", [$medicoId, $institucionId]);
                if ($current) {
                    $newValue = $current['profesional_principal'] ? 0 : 1;
                    $db->execute("UPDATE medicos_instituciones SET profesional_principal = ? WHERE medico_id = ? AND institucion_id = ?", [$newValue, $medicoId, $institucionId]);
                }
            } elseif ($usuarioId > 0 && $medicoId == 0) {
                $current = $db->selectOne("SELECT profesional_principal FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ?", [$usuarioId, $institucionId]);
                if ($current) {
                    $newValue = $current['profesional_principal'] ? 0 : 1;
                    $db->execute("UPDATE usuarios_instituciones SET profesional_principal = ? WHERE usuario_id = ? AND institucion_id = ?", [$newValue, $usuarioId, $institucionId]);
                }
            }

            $message = $newValue ? 'Usuario marcado como principal' : 'Usuario desmarcado como principal';
            $messageType = 'success';

        } elseif ($action === 'desvincular_profesional') {
            $institucionId = (int)$_POST['institucion_id'];
            $medicoId = (int)($_POST['medico_id'] ?? 0);
            $usuarioId = (int)($_POST['usuario_id'] ?? 0);

            $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
            $currentMedicoId = $medicoData ? $medicoData['id'] : 0;

            $esPrincipal = false;
            if ($currentMedicoId > 0) {
                $check = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ? AND profesional_principal = 1", [$currentMedicoId, $institucionId]);
                if ($check) $esPrincipal = true;
            }
            if (!$esPrincipal) {
                $check = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ? AND profesional_principal = 1", [$userId, $institucionId]);
                if ($check) $esPrincipal = true;
            }

            if (!$esPrincipal) {
                throw new Exception('No tienes permisos para gestionar usuarios de esta institución');
            }

            if ($medicoId > 0) {
                $db->execute("DELETE FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ?", [$medicoId, $institucionId]);
            } elseif ($usuarioId > 0 && $medicoId == 0) {
                $db->execute("DELETE FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ?", [$usuarioId, $institucionId]);
            }

            $message = 'Usuario desvinculado exitosamente';
            $messageType = 'success';
        }

        $institucionId = (int)($_POST['institucion_id'] ?? 0);

        $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
        $medicoId = $medicoData ? $medicoData['id'] : 0;

        $esPrincipal = false;

        if ($medicoId > 0) {
            $esPrincipalMedico = $db->selectOne(
                "SELECT id FROM medicos_instituciones WHERE medico_id = ? AND institucion_id = ? AND profesional_principal = 1",
                [$medicoId, $institucionId]
            );
            if ($esPrincipalMedico) {
                $esPrincipal = true;
            }
        }

        if (!$esPrincipal) {
            $esPrincipalUsuario = $db->selectOne(
                "SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND institucion_id = ? AND profesional_principal = 1",
                [$userId, $institucionId]
            );
            if ($esPrincipalUsuario) {
                $esPrincipal = true;
            }
        }

        if (!$esPrincipal && $action === 'actualizar_institucion') {
            throw new Exception('No tienes permisos para editar esta institución');
        }

        if ($action === 'actualizar_institucion' && $esPrincipal) {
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
                'rango_precios' => sanitize($_POST['rango_precios'] ?? '')
            ];

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['logo'], 'instituciones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['logo'] = $upload['path'];
                } else {
                    throw new Exception($upload['message']);
                }
            }

            if (isset($_FILES['foto_principal']) && $_FILES['foto_principal']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['foto_principal'], 'instituciones', ALLOWED_IMAGE_TYPES);
                if ($upload['success']) {
                    $data['foto_principal'] = $upload['path'];
                }
            }

            $galeriaActual = [];
            $institucionActual = $db->selectOne("SELECT galeria_fotos FROM instituciones WHERE id = ?", [$institucionId]);
            if (!empty($institucionActual['galeria_fotos'])) {
                try {
                    $galeriaActual = json_decode($institucionActual['galeria_fotos'], true) ?: [];
                } catch (Exception $e) {
                    error_log("Error procesando galería: " . $e->getMessage());
                }
            }

            for ($i = 1; $i <= 3; $i++) {
                $fieldName = "galeria_foto_$i";
                if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
                    $upload = uploadFile($_FILES[$fieldName], 'instituciones/galeria', ALLOWED_IMAGE_TYPES);
                    if ($upload['success']) {
                        $galeriaActual[$i - 1] = $upload['path'];
                    }
                }
            }

            if (!empty($galeriaActual)) {
                $data['galeria_fotos'] = json_encode(array_values($galeriaActual));
            }

            $updateQuery = "UPDATE instituciones SET
                           nombre = ?, tipo = ?, descripcion = ?, direccion = ?,
                           ciudad = ?, estado = ?, telefono = ?, email = ?, sitio_web = ?,
                           horarios = ?, whatsapp = ?, facebook = ?, instagram = ?, twitter = ?, rango_precios = ?";
            $params = [
                $data['nombre'], $data['tipo'], $data['descripcion'], $data['direccion'],
                $data['ciudad'], $data['estado'], $data['telefono'], $data['email'], $data['sitio_web'],
                $data['horarios'], $data['whatsapp'], $data['facebook'],
                $data['instagram'], $data['twitter'], $data['rango_precios']
            ];

            if (isset($data['logo'])) {
                $updateQuery .= ", logo = ?";
                $params[] = $data['logo'];
            }

            if (isset($data['foto_principal'])) {
                $updateQuery .= ", foto_principal = ?";
                $params[] = $data['foto_principal'];
            }

            if (isset($data['galeria_fotos'])) {
                $updateQuery .= ", galeria_fotos = ?";
                $params[] = $data['galeria_fotos'];
            }

            $updateQuery .= " WHERE id = ?";
            $params[] = $institucionId;

            if ($db->execute($updateQuery, $params)) {
                $message = 'Institución actualizada exitosamente';
                $messageType = 'success';
            } else {
                throw new Exception('Error al actualizar la institución');
            }
        }

    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener el medico_id si el usuario es médico o veterinario
$medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
$medicoId = $medicoData ? $medicoData['id'] : 0;

// Obtener instituciones donde el usuario es principal
$institucionesPrincipales = $db->select(
    "SELECT i.*, 1 as profesional_principal
     FROM instituciones i
     JOIN medicos_instituciones mi ON i.id = mi.institucion_id
     WHERE mi.medico_id = ? AND mi.profesional_principal = 1

     UNION

     SELECT i.*, 1 as profesional_principal
     FROM instituciones i
     JOIN usuarios_instituciones ui ON i.id = ui.institucion_id
     WHERE ui.usuario_id = ? AND ui.profesional_principal = 1

     ORDER BY nombre ASC",
    [$medicoId, $userId]
);

// Obtener todas las instituciones vinculadas (no principales)
$institucionesVinculadas = $db->select(
    "SELECT i.*, 0 as profesional_principal
     FROM instituciones i
     JOIN medicos_instituciones mi ON i.id = mi.institucion_id
     WHERE mi.medico_id = ? AND mi.profesional_principal = 0

     UNION

     SELECT i.*, 0 as profesional_principal
     FROM instituciones i
     JOIN usuarios_instituciones ui ON i.id = ui.institucion_id
     WHERE ui.usuario_id = ? AND ui.profesional_principal = 0

     ORDER BY nombre ASC",
    [$medicoId, $userId]
);

// Obtener invitaciones pendientes para el usuario actual
$invitacionesPendientes = $db->select(
    "SELECT inv.*, i.nombre as institucion_nombre, i.logo as institucion_logo, i.tipo as institucion_tipo,
            u_invitador.nombre as invitador_nombre, u_invitador.apellido as invitador_apellido
     FROM invitaciones_instituciones inv
     JOIN instituciones i ON inv.institucion_id = i.id
     JOIN usuarios u_invitador ON inv.usuario_invitador_id = u_invitador.id
     WHERE inv.usuario_invitado_id = ? AND inv.estado = 'pendiente'
     ORDER BY inv.fecha_invitacion DESC",
    [$userId]
);
?>

<style>
/* ========================================
   Mis Instituciones - Premium Styles
======================================== */

/* Alert Premium */
.alert-inst {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    border-radius: 16px;
    margin-bottom: 28px;
    animation: slideDown 0.4s ease;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-inst.success {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.25);
    color: #6EE7B7;
}

.alert-inst.error {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.25);
    color: #FCA5A5;
}

.alert-inst i.alert-icon { font-size: 1.5rem; }
.alert-inst.success i.alert-icon { color: var(--success); }
.alert-inst.error i.alert-icon { color: var(--error); }

/* Institution Card */
.inst-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    overflow: hidden;
    margin-bottom: 28px;
}

.inst-card-header {
    padding: 24px 28px;
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.1) 0%, rgba(139, 92, 246, 0.05) 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.inst-card-header.warning {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, rgba(14, 165, 233, 0.05) 100%);
}

.inst-card-header.star {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(139, 92, 246, 0.08) 100%);
}

.inst-card-title {
    display: flex;
    align-items: center;
    gap: 14px;
}

.inst-card-title h3 {
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
    margin: 0;
}

.inst-card-title i {
    color: var(--primary);
    font-size: 1.2rem;
}

.inst-card-title i.text-warning { color: var(--warning); }

.inst-badge {
    padding: 6px 14px;
    background: var(--primary);
    color: white;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
}

.inst-card-body {
    padding: 28px;
}

/* Info Banner */
.info-banner-inst {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    background: rgba(14, 165, 233, 0.08);
    border: 1px solid rgba(14, 165, 233, 0.15);
    border-radius: 14px;
    margin-bottom: 24px;
    color: var(--gray-300);
    font-size: 0.875rem;
}

.info-banner-inst i { color: var(--primary); }

/* Invitation Card */
.invitation-card {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    margin-bottom: 16px;
    transition: all 0.3s ease;
}

.invitation-card:hover {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.12);
}

.invitation-logo {
    width: 70px;
    height: 70px;
    border-radius: 14px;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.1);
    flex-shrink: 0;
}

.invitation-logo-placeholder {
    width: 70px;
    height: 70px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.invitation-info { flex: 1; }

.invitation-name {
    font-size: 1rem;
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}

.invitation-type {
    font-size: 0.8rem;
    color: var(--gray-400);
    margin-bottom: 8px;
}

.invitation-from {
    font-size: 0.85rem;
    color: var(--gray-300);
    margin-bottom: 4px;
}

.invitation-message {
    font-size: 0.8rem;
    color: var(--gray-400);
    font-style: italic;
    margin-bottom: 8px;
}

.invitation-date {
    font-size: 0.75rem;
    color: var(--gray-500);
}

.invitation-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.btn-inv {
    padding: 12px 20px;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 600;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s ease;
    min-width: 130px;
}

.btn-inv.accept {
    background: linear-gradient(135deg, var(--success), #059669);
    color: white;
    box-shadow: 0 6px 15px rgba(16, 185, 129, 0.3);
}

.btn-inv.accept:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
}

.btn-inv.reject {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #FCA5A5;
}

.btn-inv.reject:hover {
    background: rgba(239, 68, 68, 0.2);
}

/* Accordion Premium */
.accordion-premium {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.accordion-item-premium {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    overflow: hidden;
}

.accordion-header-premium {
    padding: 20px 24px;
    background: rgba(255, 255, 255, 0.02);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: all 0.3s ease;
}

.accordion-header-premium:hover {
    background: rgba(255, 255, 255, 0.05);
}

.accordion-header-info {
    display: flex;
    align-items: center;
    gap: 16px;
}

.accordion-logo {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.1);
}

.accordion-logo-placeholder {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.accordion-title {
    font-size: 1rem;
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}

.accordion-subtitle {
    font-size: 0.8rem;
    color: var(--gray-400);
}

.accordion-toggle {
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--gray-400);
    transition: all 0.3s ease;
}

.accordion-item-premium.open .accordion-toggle {
    transform: rotate(180deg);
    background: var(--primary);
    color: white;
}

.accordion-body-premium {
    display: none;
    padding: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.accordion-item-premium.open .accordion-body-premium {
    display: block;
}

/* Form Section Title */
.form-section-title {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.9rem;
    font-weight: 700;
    color: white;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.form-section-title i { color: var(--primary); }

/* Form Grid */
.form-grid-inst {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

@media (max-width: 768px) {
    .form-grid-inst { grid-template-columns: 1fr; }
}

.form-grid-inst.cols-3 {
    grid-template-columns: repeat(3, 1fr);
}

@media (max-width: 900px) {
    .form-grid-inst.cols-3 { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 640px) {
    .form-grid-inst.cols-3 { grid-template-columns: 1fr; }
}

.form-group-inst { margin-bottom: 0; }

.form-group-inst.full-width { grid-column: 1 / -1; }

.form-label-inst {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 8px;
}

.form-input-inst {
    width: 100%;
    padding: 14px 16px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    color: white;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.form-input-inst:focus {
    outline: none;
    border-color: var(--primary);
    background: rgba(14, 165, 233, 0.05);
}

.form-input-inst::placeholder { color: var(--gray-500); }

textarea.form-input-inst { resize: vertical; min-height: 100px; }

/* Image Upload Grid */
.image-upload-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-top: 20px;
}

@media (max-width: 768px) {
    .image-upload-grid { grid-template-columns: 1fr; }
}

.image-upload-item {
    text-align: center;
}

.image-upload-preview {
    width: 100%;
    height: 140px;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 12px;
}

.image-upload-placeholder {
    width: 100%;
    height: 140px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.03);
    border: 2px dashed rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--gray-500);
    margin-bottom: 12px;
}

.image-upload-placeholder i { font-size: 2rem; margin-bottom: 8px; }
.image-upload-placeholder span { font-size: 0.75rem; }

/* Action Buttons */
.action-buttons-row {
    display: flex;
    gap: 12px;
    margin-top: 24px;
    padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.btn-inst {
    padding: 14px 24px;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 600;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-inst.primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    box-shadow: 0 6px 15px rgba(14, 165, 233, 0.3);
}

.btn-inst.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(14, 165, 233, 0.4);
}

.btn-inst.secondary {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--gray-300);
}

.btn-inst.secondary:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
}

/* Invite Section */
.invite-section {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    margin-top: 28px;
    overflow: hidden;
}

.invite-section-header {
    padding: 18px 24px;
    background: rgba(139, 92, 246, 0.1);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.95rem;
    font-weight: 600;
    color: white;
}

.invite-section-header i { color: var(--accent); }

.invite-section-body { padding: 24px; }

/* Filter Row */
.filter-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 12px;
    margin-bottom: 20px;
}

@media (max-width: 768px) {
    .filter-row { grid-template-columns: 1fr; }
}

.user-select-premium {
    height: 160px;
    overflow-y: auto;
}

.user-select-premium::-webkit-scrollbar { width: 6px; }
.user-select-premium::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); border-radius: 3px; }
.user-select-premium::-webkit-scrollbar-thumb { background: var(--gray-600); border-radius: 3px; }

.invite-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

@media (max-width: 768px) {
    .invite-form-grid { grid-template-columns: 1fr; }
}

.user-count {
    font-size: 0.75rem;
    color: var(--gray-500);
    margin-top: 8px;
}

/* Users Table */
.users-section {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    margin-top: 28px;
    overflow: hidden;
}

.users-section-header {
    padding: 18px 24px;
    background: rgba(14, 165, 233, 0.1);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.95rem;
    font-weight: 600;
    color: white;
}

.users-section-header i { color: var(--primary); }

.users-table-container { padding: 0; }

.users-table {
    width: 100%;
    border-collapse: collapse;
}

.users-table th {
    padding: 14px 20px;
    text-align: left;
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    background: rgba(255, 255, 255, 0.02);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.users-table td {
    padding: 16px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    color: var(--gray-300);
    font-size: 0.875rem;
}

.users-table tr:last-child td { border-bottom: none; }

.users-table tr:hover td { background: rgba(255, 255, 255, 0.02); }

.user-info-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar-small {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.1);
}

.user-avatar-placeholder-small {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 0.9rem;
}

.user-name-email strong { color: white; display: block; margin-bottom: 2px; }
.user-name-email span { font-size: 0.75rem; color: var(--gray-500); }

.badge-role {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}

.badge-role.medico { background: rgba(14, 165, 233, 0.15); color: #7DD3FC; }
.badge-role.veterinario { background: rgba(16, 185, 129, 0.15); color: #6EE7B7; }
.badge-role.usuario { background: rgba(139, 92, 246, 0.15); color: #A78BFA; }

.btn-table {
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
}

.btn-table.principal {
    background: var(--warning);
    color: #1a1a2e;
}

.btn-table.not-principal {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--gray-400);
}

.btn-table.not-principal:hover {
    background: rgba(245, 158, 11, 0.15);
    border-color: var(--warning);
    color: var(--warning);
}

.btn-table.danger {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.2);
    color: #FCA5A5;
}

.btn-table.danger:hover {
    background: rgba(239, 68, 68, 0.2);
}

/* Linked Institutions Grid */
.linked-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

@media (max-width: 900px) {
    .linked-grid { grid-template-columns: 1fr; }
}

.linked-card {
    display: flex;
    gap: 16px;
    padding: 20px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    transition: all 0.3s ease;
}

.linked-card:hover {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.12);
}

.linked-logo {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    object-fit: cover;
    flex-shrink: 0;
}

.linked-logo-placeholder {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.3rem;
    flex-shrink: 0;
}

.linked-info { flex: 1; }

.linked-name {
    font-size: 0.95rem;
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}

.linked-type {
    font-size: 0.8rem;
    color: var(--gray-400);
    margin-bottom: 8px;
}

.linked-address {
    font-size: 0.8rem;
    color: var(--gray-500);
    margin-bottom: 12px;
}

.linked-address i { margin-right: 6px; color: var(--primary); }

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state-icon {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.1), rgba(139, 92, 246, 0.1));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
}

.empty-state-icon i {
    font-size: 2.5rem;
    color: var(--gray-500);
}

.empty-state h4 {
    font-size: 1.2rem;
    font-weight: 700;
    color: white;
    margin-bottom: 8px;
}

.empty-state p {
    color: var(--gray-400);
    font-size: 0.9rem;
}

/* Alert Info */
.alert-info-premium {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    background: rgba(14, 165, 233, 0.08);
    border: 1px solid rgba(14, 165, 233, 0.15);
    border-radius: 12px;
    color: var(--gray-300);
    font-size: 0.875rem;
}

.alert-info-premium i { color: var(--primary); }
</style>

<?php if ($message): ?>
<div class="alert-inst <?php echo $messageType === 'error' ? 'error' : 'success'; ?>" id="alertInst">
    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> alert-icon"></i>
    <span><?php echo htmlspecialchars($message); ?></span>
</div>
<?php endif; ?>

<!-- Invitaciones Pendientes -->
<?php if (!empty($invitacionesPendientes)): ?>
<div class="inst-card content-card visible">
    <div class="inst-card-header warning">
        <div class="inst-card-title">
            <i class="fas fa-envelope text-warning"></i>
            <h3>Invitaciones Pendientes</h3>
        </div>
        <span class="inst-badge"><?php echo count($invitacionesPendientes); ?></span>
    </div>
    <div class="inst-card-body">
        <div class="info-banner-inst">
            <i class="fas fa-info-circle"></i>
            <span>Has recibido invitaciones para unirte a las siguientes instituciones.</span>
        </div>

        <?php foreach ($invitacionesPendientes as $invitacion): ?>
        <div class="invitation-card">
            <?php if (!empty($invitacion['institucion_logo'])): ?>
            <img src="<?php echo UPLOAD_URL . htmlspecialchars($invitacion['institucion_logo']); ?>"
                 class="invitation-logo" alt="<?php echo htmlspecialchars($invitacion['institucion_nombre']); ?>">
            <?php else: ?>
            <div class="invitation-logo-placeholder">
                <i class="fas fa-hospital"></i>
            </div>
            <?php endif; ?>

            <div class="invitation-info">
                <h4 class="invitation-name"><?php echo htmlspecialchars($invitacion['institucion_nombre']); ?></h4>
                <p class="invitation-type"><i class="fas fa-building"></i> <?php echo htmlspecialchars($invitacion['institucion_tipo']); ?></p>
                <p class="invitation-from">
                    <strong>Invitado por:</strong> <?php echo htmlspecialchars($invitacion['invitador_nombre'] . ' ' . $invitacion['invitador_apellido']); ?>
                </p>
                <?php if (!empty($invitacion['mensaje'])): ?>
                <p class="invitation-message">"<?php echo htmlspecialchars($invitacion['mensaje']); ?>"</p>
                <?php endif; ?>
                <p class="invitation-date"><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($invitacion['fecha_invitacion'])); ?></p>
            </div>

            <div class="invitation-actions">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="aceptar_invitacion">
                    <input type="hidden" name="invitacion_id" value="<?php echo $invitacion['id']; ?>">
                    <button type="submit" class="btn-inv accept">
                        <i class="fas fa-check"></i> Aceptar
                    </button>
                </form>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="rechazar_invitacion">
                    <input type="hidden" name="invitacion_id" value="<?php echo $invitacion['id']; ?>">
                    <button type="submit" class="btn-inv reject">
                        <i class="fas fa-times"></i> Rechazar
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Instituciones que Administro -->
<?php if (!empty($institucionesPrincipales)): ?>
<div class="inst-card content-card visible">
    <div class="inst-card-header star">
        <div class="inst-card-title">
            <i class="fas fa-star text-warning"></i>
            <h3>Instituciones que Administro</h3>
        </div>
    </div>
    <div class="inst-card-body">
        <div class="info-banner-inst">
            <i class="fas fa-info-circle"></i>
            <span>Como profesional principal, puedes editar la informacion de estas instituciones.</span>
        </div>

        <div class="accordion-premium">
            <?php foreach ($institucionesPrincipales as $index => $institucion): ?>
            <div class="accordion-item-premium" data-accordion="<?php echo $institucion['id']; ?>">
                <div class="accordion-header-premium" onclick="toggleAccordion(<?php echo $institucion['id']; ?>)">
                    <div class="accordion-header-info">
                        <?php if (!empty($institucion['logo'])): ?>
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>" class="accordion-logo" alt="Logo">
                        <?php else: ?>
                        <div class="accordion-logo-placeholder"><i class="fas fa-hospital"></i></div>
                        <?php endif; ?>
                        <div>
                            <div class="accordion-title"><?php echo htmlspecialchars($institucion['nombre']); ?></div>
                            <div class="accordion-subtitle"><?php echo htmlspecialchars($institucion['tipo']); ?></div>
                        </div>
                    </div>
                    <div class="accordion-toggle"><i class="fas fa-chevron-down"></i></div>
                </div>

                <div class="accordion-body-premium">
                    <!-- Formulario de edicion -->
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="actualizar_institucion">
                        <input type="hidden" name="institucion_id" value="<?php echo $institucion['id']; ?>">

                        <div class="form-section-title">
                            <i class="fas fa-building"></i> Informacion Basica
                        </div>

                        <div class="form-grid-inst">
                            <div class="form-group-inst">
                                <label class="form-label-inst">Nombre *</label>
                                <input type="text" class="form-input-inst" name="nombre" value="<?php echo htmlspecialchars($institucion['nombre']); ?>" required>
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Tipo *</label>
                                <input type="text" class="form-input-inst" name="tipo" value="<?php echo htmlspecialchars($institucion['tipo']); ?>" required>
                            </div>
                            <div class="form-group-inst full-width">
                                <label class="form-label-inst">Descripcion</label>
                                <textarea class="form-input-inst" name="descripcion" rows="3"><?php echo htmlspecialchars($institucion['descripcion']); ?></textarea>
                            </div>
                        </div>

                        <div class="form-section-title" style="margin-top: 28px;">
                            <i class="fas fa-map-marker-alt"></i> Ubicacion y Contacto
                        </div>

                        <div class="form-grid-inst">
                            <div class="form-group-inst full-width">
                                <label class="form-label-inst">Direccion</label>
                                <input type="text" class="form-input-inst" name="direccion" value="<?php echo htmlspecialchars($institucion['direccion']); ?>">
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Ciudad</label>
                                <input type="text" class="form-input-inst" name="ciudad" value="<?php echo htmlspecialchars($institucion['ciudad']); ?>">
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Estado</label>
                                <input type="text" class="form-input-inst" name="estado" value="<?php echo htmlspecialchars($institucion['estado']); ?>">
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Telefono</label>
                                <input type="tel" class="form-input-inst" name="telefono" value="<?php echo htmlspecialchars($institucion['telefono']); ?>">
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Email</label>
                                <input type="email" class="form-input-inst" name="email" value="<?php echo htmlspecialchars($institucion['email']); ?>">
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Sitio Web</label>
                                <input type="url" class="form-input-inst" name="sitio_web" value="<?php echo htmlspecialchars($institucion['sitio_web']); ?>">
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">WhatsApp</label>
                                <input type="tel" class="form-input-inst" name="whatsapp" value="<?php echo htmlspecialchars($institucion['whatsapp']); ?>">
                            </div>
                            <div class="form-group-inst full-width">
                                <label class="form-label-inst">Horarios</label>
                                <textarea class="form-input-inst" name="horarios" rows="2"><?php echo htmlspecialchars($institucion['horarios']); ?></textarea>
                            </div>
                            <div class="form-group-inst">
                                <label class="form-label-inst">Rango de Precios</label>
                                <input type="text" class="form-input-inst" name="rango_precios" value="<?php echo htmlspecialchars($institucion['rango_precios'] ?? ''); ?>" placeholder="Ej: $500 - $1,500">
                            </div>
                        </div>

                        <div class="form-section-title" style="margin-top: 28px;">
                            <i class="fas fa-images"></i> Imagenes
                        </div>

                        <div class="image-upload-grid">
                            <div class="image-upload-item">
                                <label class="form-label-inst">Logo</label>
                                <?php if (!empty($institucion['logo'])): ?>
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>" class="image-upload-preview" id="preview_logo_<?php echo $institucion['id']; ?>" alt="Logo">
                                <?php else: ?>
                                <div class="image-upload-placeholder" id="preview_logo_<?php echo $institucion['id']; ?>">
                                    <i class="fas fa-image"></i>
                                    <span>Sin logo</span>
                                </div>
                                <?php endif; ?>
                                <input type="file" class="form-input-inst" name="logo" accept="image/*" onchange="previewImage(this, 'preview_logo_<?php echo $institucion['id']; ?>')">
                            </div>

                            <div class="image-upload-item">
                                <label class="form-label-inst">Foto Principal</label>
                                <?php if (!empty($institucion['foto_principal'])): ?>
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['foto_principal']); ?>" class="image-upload-preview" id="preview_foto_principal_<?php echo $institucion['id']; ?>" alt="Foto">
                                <?php else: ?>
                                <div class="image-upload-placeholder" id="preview_foto_principal_<?php echo $institucion['id']; ?>">
                                    <i class="fas fa-image"></i>
                                    <span>Sin foto</span>
                                </div>
                                <?php endif; ?>
                                <input type="file" class="form-input-inst" name="foto_principal" accept="image/*" onchange="previewImage(this, 'preview_foto_principal_<?php echo $institucion['id']; ?>')">
                            </div>

                            <?php
                            $galeria_fotos = [];
                            if (!empty($institucion['galeria_fotos'])) {
                                try { $galeria_fotos = json_decode($institucion['galeria_fotos'], true) ?: []; } catch (Exception $e) {}
                            }
                            ?>

                            <div class="image-upload-item">
                                <label class="form-label-inst">Galeria 1</label>
                                <?php if (!empty($galeria_fotos[0])): ?>
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($galeria_fotos[0]); ?>" class="image-upload-preview" id="preview_galeria_1_<?php echo $institucion['id']; ?>" alt="Galeria">
                                <?php else: ?>
                                <div class="image-upload-placeholder" id="preview_galeria_1_<?php echo $institucion['id']; ?>">
                                    <i class="fas fa-image"></i>
                                    <span>Sin foto</span>
                                </div>
                                <?php endif; ?>
                                <input type="file" class="form-input-inst" name="galeria_foto_1" accept="image/*" onchange="previewImage(this, 'preview_galeria_1_<?php echo $institucion['id']; ?>')">
                            </div>
                        </div>

                        <div class="action-buttons-row">
                            <button type="submit" class="btn-inst primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                            <a href="../instituciones/institucion.php?id=<?php echo $institucion['id']; ?>" target="_blank" class="btn-inst secondary">
                                <i class="fas fa-eye"></i> Ver Perfil Publico
                            </a>
                        </div>
                    </form>

                    <!-- Sistema de Invitaciones -->
                    <div class="invite-section">
                        <div class="invite-section-header">
                            <i class="fas fa-user-plus"></i>
                            Invitar Usuarios a esta Institucion
                        </div>
                        <div class="invite-section-body">
                            <div class="filter-row">
                                <input type="text" class="form-input-inst" id="searchUser_<?php echo $institucion['id']; ?>" placeholder="Buscar por nombre o email...">
                                <select class="form-input-inst" id="filterRoleInv_<?php echo $institucion['id']; ?>">
                                    <option value="">Todos los roles</option>
                                    <option value="2">Medicos</option>
                                    <option value="4">Veterinarios</option>
                                    <option value="3">Usuarios</option>
                                </select>
                                <select class="form-input-inst" id="filterSpecialtyInv_<?php echo $institucion['id']; ?>">
                                    <option value="">Todas las especialidades</option>
                                    <?php
                                    $especialidades = $db->select("SELECT id, nombre FROM especialidades WHERE activo = 1 ORDER BY nombre");
                                    foreach ($especialidades as $esp):
                                    ?>
                                    <option value="<?php echo $esp['id']; ?>"><?php echo htmlspecialchars($esp['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <form method="POST" id="invitacionForm_<?php echo $institucion['id']; ?>">
                                <input type="hidden" name="action" value="enviar_invitacion">
                                <input type="hidden" name="institucion_id" value="<?php echo $institucion['id']; ?>">

                                <div class="invite-form-grid">
                                    <div>
                                        <label class="form-label-inst">Seleccionar Usuario</label>
                                        <select class="form-input-inst user-select-premium" name="usuario_invitado_id" id="userSelect_<?php echo $institucion['id']; ?>" required size="6">
                                            <option value="">Seleccionar usuario...</option>
                                            <?php
                                            $usuariosDisponibles = $db->select(
                                                "SELECT m.id as medico_id, 0 as usuario_id_directo, u.id as usuario_id, u.nombre, u.apellido, u.email, u.rol_id,
                                                        e.id as especialidad_id, e.nombre as especialidad_nombre,
                                                        CASE WHEN u.rol_id = 4 THEN 'Veterinario' WHEN u.rol_id = 2 THEN 'Medico' END as tipo
                                                 FROM medicos m
                                                 JOIN usuarios u ON m.usuario_id = u.id
                                                 LEFT JOIN especialidades e ON m.especialidad_id = e.id
                                                 WHERE u.rol_id IN (2, 4)
                                                 AND m.id NOT IN (SELECT medico_id FROM medicos_instituciones WHERE institucion_id = ?)
                                                 AND u.id NOT IN (SELECT usuario_invitado_id FROM invitaciones_instituciones WHERE institucion_id = ? AND estado = 'pendiente')
                                                 AND u.activo = 1
                                                 UNION
                                                 SELECT 0 as medico_id, u.id as usuario_id_directo, u.id as usuario_id, u.nombre, u.apellido, u.email, u.rol_id,
                                                        NULL as especialidad_id, NULL as especialidad_nombre, 'Usuario' as tipo
                                                 FROM usuarios u
                                                 WHERE u.rol_id = 3
                                                 AND u.id NOT IN (SELECT usuario_id FROM usuarios_instituciones WHERE institucion_id = ?)
                                                 AND u.id NOT IN (SELECT usuario_invitado_id FROM invitaciones_instituciones WHERE institucion_id = ? AND estado = 'pendiente')
                                                 AND u.activo = 1
                                                 ORDER BY nombre, apellido",
                                                [$institucion['id'], $institucion['id'], $institucion['id'], $institucion['id']]
                                            );
                                            foreach ($usuariosDisponibles as $user):
                                                $valueId = !empty($user['medico_id']) ? $user['medico_id'] : 'u' . $user['usuario_id_directo'];
                                                $prefijo = ($user['rol_id'] == 3) ? '' : 'Dr. ';
                                            ?>
                                            <option value="<?php echo $valueId; ?>"
                                                    data-nombre="<?php echo htmlspecialchars(strtolower($user['nombre'] . ' ' . $user['apellido'])); ?>"
                                                    data-email="<?php echo htmlspecialchars(strtolower($user['email'])); ?>"
                                                    data-rol="<?php echo $user['rol_id']; ?>"
                                                    data-especialidad="<?php echo $user['especialidad_id'] ?? ''; ?>">
                                                <?php echo $prefijo . htmlspecialchars($user['nombre'] . ' ' . $user['apellido']); ?> (<?php echo $user['tipo']; ?>)
                                                <?php if (!empty($user['especialidad_nombre'])): ?> - <?php echo htmlspecialchars($user['especialidad_nombre']); ?><?php endif; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="user-count"><span id="userCount_<?php echo $institucion['id']; ?>"><?php echo count($usuariosDisponibles); ?></span> usuarios disponibles</p>
                                    </div>
                                    <div>
                                        <label class="form-label-inst">Mensaje (Opcional)</label>
                                        <textarea class="form-input-inst" name="mensaje" rows="4" placeholder="Escribe un mensaje de invitacion..."></textarea>
                                        <button type="submit" class="btn-inst primary" style="width: 100%; margin-top: 16px;">
                                            <i class="fas fa-paper-plane"></i> Enviar Invitacion
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Usuarios Vinculados -->
                    <div class="users-section">
                        <div class="users-section-header">
                            <i class="fas fa-users"></i>
                            Usuarios Vinculados a esta Institucion
                        </div>
                        <div class="users-table-container">
                            <?php $usuariosVinculados = getTodosUsuariosVinculados($institucion['id'], 100); ?>
                            <?php if (!empty($usuariosVinculados)): ?>
                            <table class="users-table">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Tipo</th>
                                        <th>Especialidad</th>
                                        <th style="text-align: center;">Principal</th>
                                        <th style="text-align: center;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usuariosVinculados as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info-cell">
                                                <?php if (!empty($user['foto_perfil'])): ?>
                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($user['foto_perfil']); ?>" class="user-avatar-small" alt="Avatar">
                                                <?php else: ?>
                                                <div class="user-avatar-placeholder-small"><i class="fas fa-user"></i></div>
                                                <?php endif; ?>
                                                <div class="user-name-email">
                                                    <strong>
                                                        <?php
                                                        $prefijo = '';
                                                        if ($user['tipo_profesional'] === 'Médico' || $user['tipo_profesional'] === 'Veterinario') {
                                                            $prefijo = !empty($user['especialidad_prefijo']) ? $user['especialidad_prefijo'] : 'Dr.';
                                                            echo htmlspecialchars($prefijo . ' ');
                                                        }
                                                        echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']);
                                                        ?>
                                                    </strong>
                                                    <span><?php echo htmlspecialchars($user['email']); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $badgeClass = 'medico';
                                            if ($user['tipo_profesional'] === 'Veterinario') $badgeClass = 'veterinario';
                                            elseif ($user['tipo_profesional'] === 'Usuario') $badgeClass = 'usuario';
                                            ?>
                                            <span class="badge-role <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($user['tipo_profesional']); ?></span>
                                        </td>
                                        <td><?php echo !empty($user['especialidad_nombre']) ? htmlspecialchars($user['especialidad_nombre']) : '<span style="color: var(--gray-500);">Sin especialidad</span>'; ?></td>
                                        <td style="text-align: center;">
                                            <button type="button" class="btn-table <?php echo !empty($user['profesional_principal']) ? 'principal' : 'not-principal'; ?>"
                                                    onclick="togglePrincipalUser(<?php echo !empty($user['medico_id']) ? $user['medico_id'] : 0; ?>, <?php echo $user['usuario_id']; ?>, <?php echo $institucion['id']; ?>, '<?php echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']); ?>', <?php echo !empty($user['profesional_principal']) ? 'true' : 'false'; ?>)">
                                                <i class="fas fa-star"></i>
                                                <?php echo !empty($user['profesional_principal']) ? 'Principal' : 'Marcar'; ?>
                                            </button>
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button" class="btn-table danger"
                                                    onclick="desvincularUsuario(<?php echo !empty($user['medico_id']) ? $user['medico_id'] : 0; ?>, <?php echo $user['usuario_id']; ?>, <?php echo $institucion['id']; ?>, '<?php echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']); ?>')">
                                                <i class="fas fa-unlink"></i> Desvincular
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php else: ?>
                            <div style="padding: 24px;">
                                <div class="alert-info-premium">
                                    <i class="fas fa-info-circle"></i>
                                    <span>No hay usuarios vinculados. Utiliza el sistema de invitaciones para agregar usuarios.</span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Instituciones Vinculadas -->
<?php if (!empty($institucionesVinculadas)): ?>
<div class="inst-card content-card visible">
    <div class="inst-card-header">
        <div class="inst-card-title">
            <i class="fas fa-link"></i>
            <h3>Instituciones Vinculadas</h3>
        </div>
    </div>
    <div class="inst-card-body">
        <div class="info-banner-inst">
            <i class="fas fa-info-circle"></i>
            <span>Estas vinculado a estas instituciones, pero no puedes editarlas.</span>
        </div>

        <div class="linked-grid">
            <?php foreach ($institucionesVinculadas as $institucion): ?>
            <div class="linked-card">
                <?php if (!empty($institucion['logo'])): ?>
                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>" class="linked-logo" alt="Logo">
                <?php else: ?>
                <div class="linked-logo-placeholder"><i class="fas fa-hospital"></i></div>
                <?php endif; ?>
                <div class="linked-info">
                    <h4 class="linked-name"><?php echo htmlspecialchars($institucion['nombre']); ?></h4>
                    <p class="linked-type"><?php echo htmlspecialchars($institucion['tipo']); ?></p>
                    <?php if (!empty($institucion['direccion'])): ?>
                    <p class="linked-address"><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($institucion['direccion']); ?></p>
                    <?php endif; ?>
                    <a href="../instituciones/institucion.php?id=<?php echo $institucion['id']; ?>" target="_blank" class="btn-inst secondary" style="padding: 10px 16px; font-size: 0.8rem;">
                        <i class="fas fa-eye"></i> Ver Perfil
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Sin instituciones -->
<?php if (empty($institucionesPrincipales) && empty($institucionesVinculadas) && empty($invitacionesPendientes)): ?>
<div class="inst-card content-card visible">
    <div class="inst-card-body">
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-hospital"></i>
            </div>
            <h4>No estas vinculado a ninguna institucion</h4>
            <p>Contacta al administrador para que te vincule a una institucion medica o veterinaria.</p>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                preview.innerHTML = `<img src="${e.target.result}" class="image-upload-preview" style="width:100%;height:140px;object-fit:cover;border-radius:12px;" alt="Vista previa">`;
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function toggleAccordion(id) {
    const item = document.querySelector(`[data-accordion="${id}"]`);
    if (item) {
        item.classList.toggle('open');
    }
}

// Sistema de filtrado
document.querySelectorAll('[id^="searchUser_"]').forEach(searchInput => {
    const institucionId = searchInput.id.replace('searchUser_', '');
    const filterRole = document.getElementById(`filterRoleInv_${institucionId}`);
    const filterSpecialty = document.getElementById(`filterSpecialtyInv_${institucionId}`);
    const userSelect = document.getElementById(`userSelect_${institucionId}`);
    const countSpan = document.getElementById(`userCount_${institucionId}`);

    if (!filterRole || !filterSpecialty || !userSelect) return;

    let allOptions = [];
    userSelect.querySelectorAll('option').forEach(option => {
        if (option.value) {
            allOptions.push({
                value: option.value,
                text: option.textContent,
                nombre: option.getAttribute('data-nombre') || '',
                email: option.getAttribute('data-email') || '',
                rol: option.getAttribute('data-rol') || '',
                especialidad: option.getAttribute('data-especialidad') || ''
            });
        }
    });

    function filterUsers() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const selectedRole = filterRole.value;
        const selectedSpecialty = filterSpecialty.value;

        userSelect.innerHTML = '<option value="">Seleccionar usuario...</option>';
        let visibleCount = 0;

        allOptions.forEach(optionData => {
            let matchSearch = !searchTerm || optionData.nombre.includes(searchTerm) || optionData.email.includes(searchTerm);
            let matchRole = !selectedRole || optionData.rol == selectedRole;
            let matchSpecialty = !selectedSpecialty || optionData.especialidad == selectedSpecialty;

            if (matchSearch && matchRole && matchSpecialty) {
                const option = document.createElement('option');
                option.value = optionData.value;
                option.textContent = optionData.text;
                option.setAttribute('data-nombre', optionData.nombre);
                option.setAttribute('data-email', optionData.email);
                option.setAttribute('data-rol', optionData.rol);
                option.setAttribute('data-especialidad', optionData.especialidad);
                userSelect.appendChild(option);
                visibleCount++;
            }
        });

        if (countSpan) countSpan.textContent = visibleCount;
        if (visibleCount === 1) userSelect.selectedIndex = 1;
    }

    searchInput.addEventListener('input', filterUsers);
    filterRole.addEventListener('change', filterUsers);
    filterSpecialty.addEventListener('change', filterUsers);
});

function togglePrincipalUser(medicoId, usuarioId, institucionId, nombreUsuario, esPrincipal) {
    const mensaje = esPrincipal
        ? `Desmarcar a ${nombreUsuario} como profesional principal?`
        : `Marcar a ${nombreUsuario} como profesional principal?`;

    if (confirm(mensaje)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="toggle_principal">
            <input type="hidden" name="institucion_id" value="${institucionId}">
            ${medicoId > 0 ? `<input type="hidden" name="medico_id" value="${medicoId}">` : ''}
            ${usuarioId > 0 ? `<input type="hidden" name="usuario_id" value="${usuarioId}">` : ''}
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function desvincularUsuario(medicoId, usuarioId, institucionId, nombreUsuario) {
    if (confirm(`Desvincular a ${nombreUsuario} de esta institucion?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="desvincular_profesional">
            <input type="hidden" name="institucion_id" value="${institucionId}">
            ${medicoId > 0 ? `<input type="hidden" name="medico_id" value="${medicoId}">` : ''}
            ${usuarioId > 0 ? `<input type="hidden" name="usuario_id" value="${usuarioId}">` : ''}
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Alert auto dismiss
setTimeout(() => {
    const alert = document.getElementById('alertInst');
    if (alert && typeof gsap !== 'undefined') {
        gsap.to(alert, { opacity: 0, y: -20, duration: 0.4, onComplete: () => alert.remove() });
    } else if (alert) {
        alert.remove();
    }
}, 5000);

// Card animations
document.querySelectorAll('.content-card').forEach((card, i) => {
    setTimeout(() => card.classList.add('visible'), 100 + i * 80);
});
</script>
