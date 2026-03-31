<?php
/**
 * Agenda Institucional - POST Handler
 * Procesa las acciones sobre citas ANTES de cualquier output HTML
 */

// Cargar CitaEmailHelper
if (file_exists(__DIR__ . '/../config/CitaEmailHelper.php')) {
    require_once __DIR__ . '/../config/CitaEmailHelper.php';
} elseif (file_exists(dirname(__DIR__) . '/config/CitaEmailHelper.php')) {
    require_once dirname(__DIR__) . '/config/CitaEmailHelper.php';
} elseif (file_exists($_SERVER['DOCUMENT_ROOT'] . '/v1.doctorfrontera.vacunamex.com/config/CitaEmailHelper.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/v1.doctorfrontera.vacunamex.com/config/CitaEmailHelper.php';
}

// Verificar que sea principal de alguna institución
$userId = $currentUser['id'];
$medicoDataInst = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$userId]);
$medicoIdInst = $medicoDataInst ? $medicoDataInst['id'] : 0;
$esPrincipalInst = false;

if ($medicoIdInst > 0) {
    $checkMedicoInst = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND profesional_principal = 1 LIMIT 1", [$medicoIdInst]);
    if ($checkMedicoInst) $esPrincipalInst = true;
}
if (!$esPrincipalInst) {
    $checkUsuarioInst = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND profesional_principal = 1 LIMIT 1", [$userId]);
    if ($checkUsuarioInst) $esPrincipalInst = true;
}

if (!$esPrincipalInst) {
    header("Location: mi-perfil.php?section=agenda-institucional&msg=" . urlencode('No tienes permisos') . "&type=danger");
    exit;
}

// Obtener instituciones donde es principal
$institucionesPrincipalesPost = array();
if ($medicoIdInst > 0) {
    $instMedico = $db->select(
        "SELECT DISTINCT i.id FROM instituciones i
         JOIN medicos_instituciones mi ON i.id = mi.institucion_id
         WHERE mi.medico_id = ? AND mi.profesional_principal = 1",
        [$medicoIdInst]
    );
    if ($instMedico) {
        foreach ($instMedico as $inst) {
            $institucionesPrincipalesPost[] = $inst['id'];
        }
    }
}
$instUsuario = $db->select(
    "SELECT DISTINCT i.id FROM instituciones i
     JOIN usuarios_instituciones ui ON i.id = ui.institucion_id
     WHERE ui.usuario_id = ? AND ui.profesional_principal = 1",
    [$userId]
);
if ($instUsuario) {
    foreach ($instUsuario as $inst) {
        $institucionesPrincipalesPost[] = $inst['id'];
    }
}

$institucionesIdsPost = array_unique($institucionesPrincipalesPost);

// Procesar POST
$citaId = (int)($_POST['cita_id'] ?? 0);

// Verificar que la cita pertenece a la institución
$citaData = $db->selectOne("SELECT institucion_id FROM citas WHERE id = ?", [$citaId]);
if (!$citaData || !in_array($citaData['institucion_id'], $institucionesIdsPost)) {
    header("Location: mi-perfil.php?section=agenda-institucional&msg=" . urlencode('No tienes permisos para modificar esta cita') . "&type=danger");
    exit;
}

try {
    $mensaje = '';
    $tipoMensaje = '';

    switch ($_POST['action']) {
        case 'aceptar':
            $db->execute(
                "UPDATE citas SET estado = 'confirmada', updated_at = NOW() WHERE id = ?",
                [$citaId]
            );

            // Enviar email de confirmación al paciente
            try {
                CitaEmailHelper::enviarEmailCitaConfirmada($citaId);
                error_log("✅ Email de confirmación enviado para cita #$citaId");
            } catch (Exception $emailError) {
                error_log("⚠️ Error enviando email (cita confirmada): " . $emailError->getMessage());
            }
                CiplasticWebhook::citaConfirmada($citaId);

            $mensaje = 'Cita aceptada correctamente';
            $tipoMensaje = 'success';
            break;

        case 'rechazar':
            $motivo = sanitize($_POST['motivo_rechazo'] ?? 'No especificado');
            $db->execute(
                "UPDATE citas SET estado = 'rechazada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ?",
                [$motivo, $citaId]
            );

            // Enviar email de rechazo al paciente
            try {
                CitaEmailHelper::enviarEmailCitaRechazada($citaId);
                error_log("✅ Email de rechazo enviado para cita #$citaId");
            } catch (Exception $emailError) {
                error_log("⚠️ Error enviando email (cita rechazada): " . $emailError->getMessage());
            }
                CiplasticWebhook::citaCancelada($citaId);

            $mensaje = 'Cita rechazada correctamente';
            $tipoMensaje = 'info';
            break;

        case 'completar':
            $notas = sanitize($_POST['notas_consulta'] ?? '');
            $db->execute(
                "UPDATE citas SET estado = 'completada', notas_consulta = ?, updated_at = NOW() WHERE id = ?",
                [$notas, $citaId]
            );

            // Enviar email de agradecimiento al paciente
            try {
                CitaEmailHelper::enviarEmailCitaCompletada($citaId);
                error_log("✅ Email de cita completada enviado para cita #$citaId");
            } catch (Exception $emailError) {
                error_log("⚠️ Error enviando email (cita completada): " . $emailError->getMessage());
            }
                CiplasticWebhook::citaCompletada($citaId);

            $mensaje = 'Cita marcada como completada';
            $tipoMensaje = 'success';
            break;

        case 'cancelar':
            $motivo = sanitize($_POST['motivo_cancelacion'] ?? 'Cancelada por el médico');
            $db->execute(
                "UPDATE citas SET estado = 'cancelada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ?",
                [$motivo, $citaId]
            );

            // Enviar email de cancelación al paciente
            try {
                CitaEmailHelper::enviarEmailCitaCancelada($citaId);
                error_log("✅ Email de cancelación enviado para cita #$citaId");
            } catch (Exception $emailError) {
                error_log("⚠️ Error enviando email (cita cancelada): " . $emailError->getMessage());
            }
                CiplasticWebhook::citaCancelada($citaId);

            $mensaje = 'Cita cancelada correctamente';
            $tipoMensaje = 'warning';
            break;
    }

    // Preservar el parámetro de filtro si existe
    $institucionId = $citaData['institucion_id'];
    $filtroActivo = $_POST['filtro_estado'] ?? '';

    // Construir URL de redirección
    $redirectUrl = "mi-perfil.php?section=agenda-institucional&msg=" . urlencode($mensaje) . "&type=" . $tipoMensaje;

    // Agregar filtro para mantener el acordeón abierto
    if (!empty($filtroActivo) && $filtroActivo !== 'todas') {
        $redirectUrl .= "&estado_" . $institucionId . "=" . urlencode($filtroActivo);
    } else {
        $redirectUrl .= "&estado_" . $institucionId . "=todas";
    }

    // Redirigir para evitar reenvío del formulario
    header("Location: " . $redirectUrl);
    exit;

} catch (Exception $e) {
    header("Location: mi-perfil.php?section=agenda-institucional&msg=" . urlencode('Error: ' . $e->getMessage()) . "&type=danger");
    exit;
}
