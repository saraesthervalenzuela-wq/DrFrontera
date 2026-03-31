<?php
/**
 * Mis Citas - Diseño Premium 2024
 * Panel de gestión de citas para médicos
 */

// Cargar CitaEmailHelper
if (file_exists(__DIR__ . '/../config/CitaEmailHelper.php')) {
    require_once __DIR__ . '/../config/CitaEmailHelper.php';
} elseif (file_exists(dirname(__DIR__) . '/config/CitaEmailHelper.php')) {
    require_once dirname(__DIR__) . '/config/CitaEmailHelper.php';
} elseif (file_exists($_SERVER['DOCUMENT_ROOT'] . '/v1.doctorfrontera.vacunamex.com/config/CitaEmailHelper.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/v1.doctorfrontera.vacunamex.com/config/CitaEmailHelper.php';
}

// Verificar que sea médico
if ($currentUser['rol_id'] != 2) {
    ?>
    <div class="alert-premium warning">
        <i class="fas fa-exclamation-triangle alert-icon"></i>
        <div class="alert-content">
            <div class="alert-title">Acceso Restringido</div>
            <div class="alert-text">Esta sección solo está disponible para usuarios con perfil de médico.</div>
        </div>
    </div>
    <?php
    return;
}

// Obtener ID del médico
$medico = $db->selectOne(
    "SELECT id FROM medicos WHERE usuario_id = ?",
    [$currentUser['id']]
);

if (!$medico) {
    ?>
    <div class="alert-premium info">
        <i class="fas fa-info-circle alert-icon"></i>
        <div class="alert-content">
            <div class="alert-title">Sin Perfil Médico</div>
            <div class="alert-text">No tienes un perfil médico asociado.</div>
        </div>
    </div>
    <?php
    return;
}

$medicoId = $medico['id'];
$mensaje = '';
$tipoMensaje = '';

// Procesar acciones sobre citas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $citaId = (int)($_POST['cita_id'] ?? 0);

    try {
        switch ($_POST['action']) {
            case 'aceptar':
                $db->execute(
                    "UPDATE citas SET estado = 'confirmada', updated_at = NOW() WHERE id = ? AND medico_id = ?",
                    [$citaId, $medicoId]
                );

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
                    "UPDATE citas SET estado = 'rechazada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ? AND medico_id = ?",
                    [$motivo, $citaId, $medicoId]
                );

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
                    "UPDATE citas SET estado = 'completada', notas_consulta = ?, updated_at = NOW() WHERE id = ? AND medico_id = ?",
                    [$notas, $citaId, $medicoId]
                );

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
                    "UPDATE citas SET estado = 'cancelada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ? AND medico_id = ?",
                    [$motivo, $citaId, $medicoId]
                );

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

        header("Location: mi-perfil.php?section=mis-citas&msg=" . urlencode($mensaje) . "&type=" . $tipoMensaje);
        exit;

    } catch (Exception $e) {
        $mensaje = 'Error: ' . $e->getMessage();
        $tipoMensaje = 'danger';
    }
}

// Mostrar mensaje si viene de redirección
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
    $tipoMensaje = $_GET['type'] ?? 'info';
}

// Obtener filtro de estado
$filtroEstado = $_GET['estado'] ?? 'todas';

// Construir query según filtro
$whereClause = "WHERE c.medico_id = ?";
$params = [$medicoId];

if ($filtroEstado !== 'todas') {
    $whereClause .= " AND c.estado = ?";
    $params[] = $filtroEstado;
}

// Obtener citas
$citas = $db->select(
    "SELECT c.*, mu.nombre_consultorio, mu.direccion
     FROM citas c
     LEFT JOIN medicos_ubicaciones mu ON c.ubicacion_id = mu.id
     $whereClause
     ORDER BY c.fecha_cita DESC, c.hora_inicio DESC",
    $params
);

// Contar citas por estado
$estadisticas = [
    'pendientes' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'pendiente'", [$medicoId])['total'],
    'confirmadas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'confirmada'", [$medicoId])['total'],
    'completadas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'completada'", [$medicoId])['total'],
    'rechazadas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'rechazada'", [$medicoId])['total'],
    'canceladas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'cancelada'", [$medicoId])['total']
];

$totalCitas = array_sum($estadisticas);

// Obtener horarios del médico
$horarios = $db->select(
    "SELECT mh.*, mu.nombre_consultorio
     FROM medicos_horarios mh
     LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
     WHERE mh.medico_id = ? AND mh.activo = 1
     ORDER BY mh.dia_semana, mh.hora_inicio",
    [$medicoId]
);

// Obtener ubicaciones del médico
$ubicaciones = $db->select(
    "SELECT * FROM medicos_ubicaciones WHERE medico_id = ? AND activo = 1",
    [$medicoId]
);

// Agrupar horarios por día
$horariosPorDia = [];
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

foreach ($horarios as $horario) {
    $diaIndex = (int)$horario['dia_semana'];
    $dia = $diasSemana[$diaIndex];

    if (!isset($horariosPorDia[$dia])) {
        $horariosPorDia[$dia] = [];
    }
    $horariosPorDia[$dia][] = $horario;
}

// Función para obtener clase de badge según estado
function getEstadoBadge($estado) {
    $badges = [
        'pendiente' => 'warning',
        'confirmada' => 'info',
        'completada' => 'success',
        'cancelada' => 'secondary',
        'rechazada' => 'danger'
    ];
    return $badges[$estado] ?? 'secondary';
}

// Función para obtener icono según estado
function getEstadoIcon($estado) {
    $icons = [
        'pendiente' => 'clock',
        'confirmada' => 'check-circle',
        'completada' => 'check-double',
        'cancelada' => 'times-circle',
        'rechazada' => 'ban'
    ];
    return $icons[$estado] ?? 'question';
}
?>

<style>
/* ========== PREMIUM APPOINTMENTS STYLES ========== */

:root {
    --mc-primary: #0EA5E9;
    --mc-primary-dark: #0284C7;
    --mc-accent: #8B5CF6;
    --mc-success: #10B981;
    --mc-error: #EF4444;
    --mc-warning: #F59E0B;
    --mc-info: #06B6D4;
    --mc-dark: #0F172A;
    --mc-gray: #64748B;
    --mc-light: #F1F5F9;
    --mc-glass: rgba(255, 255, 255, 0.08);
    --mc-glass-border: rgba(255, 255, 255, 0.12);
    --mc-gradient-1: linear-gradient(135deg, #0EA5E9 0%, #8B5CF6 100%);
    --mc-gradient-2: linear-gradient(135deg, #10B981 0%, #0EA5E9 100%);
}

/* Animation */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

@keyframes slideIn {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 1; transform: translateX(0); }
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
    margin-bottom: 30px;
    animation: fadeInUp 0.6s ease-out;
}

@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.stat-card {
    background: var(--mc-glass);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--mc-glass-border);
    border-radius: 20px;
    padding: 24px;
    text-align: center;
    position: relative;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--stat-color, var(--mc-primary));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s ease;
}

.stat-card:hover::before {
    transform: scaleX(1);
}

.stat-card:hover {
    transform: translateY(-8px);
    border-color: var(--stat-color, var(--mc-primary));
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
}

.stat-card.active {
    border-color: var(--stat-color, var(--mc-primary));
    background: rgba(var(--stat-color-rgb, 14, 165, 233), 0.15);
}

.stat-card.active::before {
    transform: scaleX(1);
}

.stat-card.total { --stat-color: var(--mc-primary); --stat-color-rgb: 14, 165, 233; }
.stat-card.pendiente { --stat-color: var(--mc-warning); --stat-color-rgb: 245, 158, 11; }
.stat-card.confirmada { --stat-color: var(--mc-info); --stat-color-rgb: 6, 182, 212; }
.stat-card.completada { --stat-color: var(--mc-success); --stat-color-rgb: 16, 185, 129; }
.stat-card.rechazada { --stat-color: var(--mc-error); --stat-color-rgb: 239, 68, 68; }

.stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(var(--stat-color-rgb, 14, 165, 233), 0.2) 0%, rgba(var(--stat-color-rgb, 14, 165, 233), 0.1) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    transition: all 0.3s ease;
}

.stat-card:hover .stat-icon {
    transform: scale(1.1) rotate(5deg);
    background: var(--stat-color);
}

.stat-icon i {
    font-size: 1.5rem;
    color: var(--stat-color, var(--mc-primary));
    transition: color 0.3s ease;
}

.stat-card:hover .stat-icon i {
    color: white;
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 800;
    color: white;
    line-height: 1;
    margin-bottom: 8px;
}

.stat-label {
    font-size: 0.85rem;
    color: var(--mc-gray);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
}

/* Filter Bar */
.filter-bar {
    background: var(--mc-glass);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--mc-glass-border);
    border-radius: 20px;
    padding: 20px 25px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    animation: fadeInUp 0.6s ease-out 0.1s both;
}

.filter-title {
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
    font-size: 1.1rem;
    font-weight: 600;
}

.filter-title i {
    color: var(--mc-primary);
}

.filter-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 20px;
    border-radius: 12px;
    background: rgba(15, 23, 42, 0.6);
    border: 1px solid var(--mc-glass-border);
    color: var(--mc-gray);
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-btn:hover {
    background: rgba(14, 165, 233, 0.15);
    border-color: var(--mc-primary);
    color: var(--mc-primary);
    transform: translateY(-2px);
}

.filter-btn.active {
    background: var(--mc-gradient-1);
    border-color: transparent;
    color: white;
    box-shadow: 0 4px 15px rgba(14, 165, 233, 0.4);
}

.filter-btn .count {
    background: rgba(255, 255, 255, 0.2);
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.8rem;
}

.btn-new-appointment {
    padding: 12px 24px;
    background: var(--mc-gradient-2);
    border: none;
    border-radius: 14px;
    color: white;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-new-appointment:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
}

/* Appointments List */
.appointments-container {
    background: var(--mc-glass);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--mc-glass-border);
    border-radius: 24px;
    overflow: hidden;
    animation: fadeInUp 0.6s ease-out 0.2s both;
}

.appointments-header {
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.15) 0%, rgba(139, 92, 246, 0.15) 100%);
    padding: 24px 30px;
    border-bottom: 1px solid var(--mc-glass-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.appointments-title {
    display: flex;
    align-items: center;
    gap: 15px;
}

.appointments-title-icon {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    background: var(--mc-gradient-1);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3);
}

.appointments-title-icon i {
    font-size: 1.3rem;
    color: white;
}

.appointments-title h3 {
    font-size: 1.3rem;
    font-weight: 700;
    color: white;
    margin: 0;
}

.appointments-title span {
    font-size: 0.9rem;
    color: var(--mc-gray);
}

.appointments-body {
    padding: 0;
}

/* Appointment Card - Accordion Style */
.appointment-card {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--mc-glass-border);
    border-radius: 16px;
    margin-bottom: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
    animation: slideIn 0.4s ease-out;
}

.appointment-card:hover {
    border-color: rgba(14, 165, 233, 0.3);
    box-shadow: 0 5px 20px rgba(14, 165, 233, 0.1);
}

.appointment-card:last-child {
    margin-bottom: 0;
}

/* Appointment Header (Clickable) */
.appointment-header {
    display: grid;
    grid-template-columns: 80px 1fr auto auto;
    gap: 20px;
    padding: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    align-items: center;
}

.appointment-header:hover {
    background: rgba(14, 165, 233, 0.05);
}

.appointment-card.expanded .appointment-header {
    background: rgba(14, 165, 233, 0.08);
    border-bottom: 1px solid var(--mc-glass-border);
}

@media (max-width: 768px) {
    .appointment-header {
        grid-template-columns: 70px 1fr;
        gap: 15px;
    }

    .appointment-header-status,
    .appointment-toggle {
        grid-column: span 1;
    }
}

.appointment-date {
    text-align: center;
    padding: 12px;
    background: rgba(15, 23, 42, 0.5);
    border-radius: 12px;
    border: 1px solid var(--mc-glass-border);
}

.appointment-day {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--mc-primary);
    line-height: 1;
}

.appointment-month {
    font-size: 0.75rem;
    color: var(--mc-gray);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 4px;
}

.appointment-header-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.appointment-header-name {
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.appointment-header-time {
    font-size: 0.85rem;
    color: var(--mc-gray);
    display: flex;
    align-items: center;
    gap: 6px;
}

.appointment-header-time i {
    color: var(--mc-accent);
}

.appointment-header-status {
    display: flex;
    align-items: center;
}

.appointment-toggle {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--mc-glass-border);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.appointment-toggle i {
    color: var(--mc-gray);
    transition: transform 0.3s ease;
}

.appointment-card.expanded .appointment-toggle {
    background: rgba(14, 165, 233, 0.2);
    border-color: var(--mc-primary);
}

.appointment-card.expanded .appointment-toggle i {
    transform: rotate(180deg);
    color: var(--mc-primary);
}

/* Appointment Body (Collapsible) */
.appointment-body {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), padding 0.3s ease;
    padding: 0 20px;
}

.appointment-card.expanded .appointment-body {
    max-height: 500px;
    padding: 20px;
}

.appointment-body-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

@media (max-width: 600px) {
    .appointment-body-content {
        grid-template-columns: 1fr;
    }
}

.appointment-type {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: rgba(139, 92, 246, 0.15);
    border-radius: 20px;
    font-size: 0.75rem;
    color: var(--mc-accent);
    font-weight: 500;
}

.appointment-detail-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    background: rgba(15, 23, 42, 0.3);
    border-radius: 10px;
    border: 1px solid var(--mc-glass-border);
}

.appointment-detail-item i {
    width: 20px;
    text-align: center;
    color: var(--mc-primary);
}

.appointment-detail-item a {
    color: var(--mc-primary);
    text-decoration: none;
    transition: color 0.3s ease;
}

.appointment-detail-item a:hover {
    color: var(--mc-accent);
}

.appointment-detail-item span {
    color: var(--mc-gray);
    font-size: 0.9rem;
}

.appointment-detail-item.full-width {
    grid-column: span 2;
}

@media (max-width: 600px) {
    .appointment-detail-item.full-width {
        grid-column: span 1;
    }
}

.appointment-actions-expanded {
    grid-column: span 2;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 15px;
    border-top: 1px solid var(--mc-glass-border);
    margin-top: 10px;
    flex-wrap: wrap;
}

@media (max-width: 600px) {
    .appointment-actions-expanded {
        grid-column: span 1;
        justify-content: center;
    }
}

.appointment-actions-expanded .action-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    width: auto;
    height: auto;
}

.appointment-actions-expanded .action-btn span {
    display: inline;
}

.appointment-actions-expanded .action-btn.accept {
    background: linear-gradient(135deg, var(--mc-success) 0%, #059669 100%);
    color: white;
    border: none;
}

.appointment-actions-expanded .action-btn.accept:hover {
    box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
    transform: translateY(-2px);
}

.appointment-actions-expanded .action-btn.reject {
    background: linear-gradient(135deg, var(--mc-error) 0%, #DC2626 100%);
    color: white;
    border: none;
}

.appointment-actions-expanded .action-btn.reject:hover {
    box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4);
    transform: translateY(-2px);
}

.appointment-actions-expanded .action-btn.complete {
    background: linear-gradient(135deg, var(--mc-success) 0%, #059669 100%);
    color: white;
    border: none;
}

.appointment-actions-expanded .action-btn.complete:hover {
    box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
    transform: translateY(-2px);
}

.appointment-actions-expanded .action-btn.cancel {
    background: linear-gradient(135deg, var(--mc-warning) 0%, #D97706 100%);
    color: white;
    border: none;
}

.appointment-actions-expanded .action-btn.cancel:hover {
    box-shadow: 0 5px 20px rgba(245, 158, 11, 0.4);
    transform: translateY(-2px);
}

.appointment-actions-expanded .action-btn.close-card {
    background: rgba(255, 255, 255, 0.1);
    color: var(--mc-gray);
    border: 1px solid var(--mc-glass-border);
}

.appointment-actions-expanded .action-btn.close-card:hover {
    background: rgba(255, 255, 255, 0.15);
    color: white;
}

/* Legacy support - hide old elements */
.appointment-info,
.appointment-actions {
    display: none;
}

.patient-name {
    font-size: 1.2rem;
    font-weight: 700;
    color: white;
    display: flex;
    align-items: center;
    gap: 12px;
}

.appointment-details {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: var(--mc-gray);
}

.detail-item i {
    color: var(--mc-primary);
    width: 16px;
}

.detail-item a {
    color: var(--mc-gray);
    text-decoration: none;
    transition: color 0.3s ease;
}

.detail-item a:hover {
    color: var(--mc-primary);
}

.appointment-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: center;
    gap: 15px;
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: capitalize;
}

.status-badge.pendiente {
    background: rgba(245, 158, 11, 0.15);
    color: var(--mc-warning);
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.status-badge.confirmada {
    background: rgba(6, 182, 212, 0.15);
    color: var(--mc-info);
    border: 1px solid rgba(6, 182, 212, 0.3);
}

.status-badge.completada {
    background: rgba(16, 185, 129, 0.15);
    color: var(--mc-success);
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.status-badge.cancelada, .status-badge.rechazada {
    background: rgba(239, 68, 68, 0.15);
    color: var(--mc-error);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
}

.action-btn {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    border: 1px solid var(--mc-glass-border);
    background: rgba(15, 23, 42, 0.6);
    color: var(--mc-gray);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.action-btn:hover {
    transform: translateY(-3px);
}

.action-btn.view:hover {
    background: rgba(14, 165, 233, 0.2);
    border-color: var(--mc-primary);
    color: var(--mc-primary);
}

.action-btn.accept:hover {
    background: rgba(16, 185, 129, 0.2);
    border-color: var(--mc-success);
    color: var(--mc-success);
}

.action-btn.reject:hover {
    background: rgba(239, 68, 68, 0.2);
    border-color: var(--mc-error);
    color: var(--mc-error);
}

.action-btn.complete:hover {
    background: rgba(16, 185, 129, 0.2);
    border-color: var(--mc-success);
    color: var(--mc-success);
}

.action-btn.cancel:hover {
    background: rgba(245, 158, 11, 0.2);
    border-color: var(--mc-warning);
    color: var(--mc-warning);
}

/* Empty State */
.empty-state {
    padding: 60px 30px;
    text-align: center;
}

.empty-icon {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
}

.empty-icon i {
    font-size: 3rem;
    color: var(--mc-gray);
}

.empty-title {
    font-size: 1.3rem;
    font-weight: 600;
    color: white;
    margin-bottom: 10px;
}

.empty-text {
    color: var(--mc-gray);
    margin-bottom: 25px;
}

/* Alert Premium */
.alert-premium {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    border-radius: 16px;
    margin-bottom: 25px;
    animation: fadeInUp 0.5s ease-out;
}

.alert-premium.success {
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.alert-premium.success .alert-icon {
    color: var(--mc-success);
}

.alert-premium.error, .alert-premium.danger {
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.alert-premium.error .alert-icon, .alert-premium.danger .alert-icon {
    color: var(--mc-error);
}

.alert-premium.warning {
    background: rgba(245, 158, 11, 0.15);
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.alert-premium.warning .alert-icon {
    color: var(--mc-warning);
}

.alert-premium.info {
    background: rgba(14, 165, 233, 0.15);
    border: 1px solid rgba(14, 165, 233, 0.3);
}

.alert-premium.info .alert-icon {
    color: var(--mc-primary);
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
    color: var(--mc-gray);
    font-size: 0.9rem;
}

/* Modal Premium */
.modal-premium .modal-content {
    background: linear-gradient(180deg, #1E293B 0%, #0F172A 100%);
    border: 1px solid var(--mc-glass-border);
    border-radius: 20px;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
    max-height: calc(100vh - 40px);
    overflow: hidden;
}

.modal-premium .modal-header {
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.15) 0%, rgba(139, 92, 246, 0.15) 100%);
    border-bottom: 1px solid var(--mc-glass-border);
    padding: 16px 20px;
    border-radius: 20px 20px 0 0;
}

.modal-premium .modal-header.danger {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(239, 68, 68, 0.1) 100%);
}

.modal-premium .modal-header.success {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(16, 185, 129, 0.1) 100%);
}

.modal-premium .modal-header.warning {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.2) 0%, rgba(245, 158, 11, 0.1) 100%);
}

.modal-premium .modal-title {
    color: white;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 12px;
}

.modal-premium .btn-close {
    filter: invert(1);
    opacity: 0.7;
}

.modal-premium .modal-body {
    padding: 20px;
    color: var(--mc-gray);
}

.modal-premium .modal-footer {
    border-top: 1px solid var(--mc-glass-border);
    padding: 15px 20px;
    gap: 12px;
}

.modal-premium .form-control,
.modal-premium .form-select {
    background: rgba(15, 23, 42, 0.6);
    border: 2px solid var(--mc-glass-border);
    border-radius: 14px;
    color: white;
    padding: 14px 18px;
}

.modal-premium .form-control:focus,
.modal-premium .form-select:focus {
    border-color: var(--mc-primary);
    box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
    background: rgba(15, 23, 42, 0.8);
}

.modal-premium .form-label {
    color: var(--mc-gray);
    font-weight: 600;
    margin-bottom: 10px;
}

.modal-premium .btn-premium {
    padding: 12px 24px;
    border-radius: 14px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.modal-premium .btn-secondary-modal {
    background: var(--mc-glass);
    border: 1px solid var(--mc-glass-border);
    color: white;
}

.modal-premium .btn-secondary-modal:hover {
    background: rgba(255, 255, 255, 0.1);
}

.modal-premium .btn-danger-modal {
    background: linear-gradient(135deg, var(--mc-error) 0%, #DC2626 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
}

.modal-premium .btn-danger-modal:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(239, 68, 68, 0.5);
}

.modal-premium .btn-success-modal {
    background: linear-gradient(135deg, var(--mc-success) 0%, #059669 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
}

.modal-premium .btn-success-modal:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.5);
}

.modal-premium .btn-warning-modal {
    background: linear-gradient(135deg, var(--mc-warning) 0%, #D97706 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
}

.modal-premium .btn-warning-modal:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(245, 158, 11, 0.5);
}

/* Detail Row */
.detail-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 12px;
}

.detail-row.full {
    grid-template-columns: 1fr;
}

.detail-box {
    background: rgba(15, 23, 42, 0.5);
    border: 1px solid var(--mc-glass-border);
    border-radius: 10px;
    padding: 10px 12px;
}

.detail-box-label {
    font-size: 0.75rem;
    color: var(--mc-gray);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 5px;
}

.detail-box-value {
    color: white;
    font-weight: 500;
}

.detail-box-value a {
    color: var(--mc-primary);
    text-decoration: none;
}

.detail-box-value a:hover {
    text-decoration: underline;
}

/* Time Slot Selection */
.time-slots-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 8px;
    margin-top: 10px;
    max-height: 200px;
    overflow-y: auto;
    padding-right: 5px;
}

.time-slot {
    padding: 10px 8px;
    background: rgba(15, 23, 42, 0.6);
    border: 2px solid var(--mc-glass-border);
    border-radius: 10px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.time-slot:hover:not(.unavailable) {
    border-color: var(--mc-primary);
    background: rgba(14, 165, 233, 0.1);
    transform: translateY(-3px);
}

.time-slot.selected {
    background: var(--mc-gradient-1);
    border-color: transparent;
    color: white;
    box-shadow: 0 4px 15px rgba(14, 165, 233, 0.4);
}

.time-slot.unavailable {
    opacity: 0.5;
    cursor: not-allowed;
    background: rgba(239, 68, 68, 0.1);
    border-color: rgba(239, 68, 68, 0.3);
}

.time-slot .time {
    font-size: 0.9rem;
    font-weight: 700;
    color: white;
    margin-bottom: 3px;
}

.time-slot.selected .time {
    color: white;
}

.time-slot .location {
    font-size: 0.75rem;
    color: var(--mc-gray);
}

.time-slot.selected .location {
    color: rgba(255, 255, 255, 0.8);
}

.time-slot .duration {
    font-size: 0.7rem;
    color: var(--mc-primary);
    margin-top: 5px;
}

.time-slot.selected .duration {
    color: rgba(255, 255, 255, 0.9);
}

/* Form Premium in Modal */
.form-group-modal {
    margin-bottom: 15px;
}

.form-floating-premium {
    position: relative;
}

.form-floating-premium input,
.form-floating-premium select,
.form-floating-premium textarea {
    width: 100%;
    padding: 18px 18px 8px;
    background: rgba(15, 23, 42, 0.6);
    border: 2px solid var(--mc-glass-border);
    border-radius: 14px;
    color: white;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-floating-premium input:focus,
.form-floating-premium select:focus,
.form-floating-premium textarea:focus {
    outline: none;
    border-color: var(--mc-primary);
    box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
}

.form-floating-premium label {
    position: absolute;
    top: 50%;
    left: 18px;
    transform: translateY(-50%);
    color: var(--mc-gray);
    font-size: 1rem;
    transition: all 0.3s ease;
    pointer-events: none;
}

.form-floating-premium input:focus + label,
.form-floating-premium input:not(:placeholder-shown) + label,
.form-floating-premium select:focus + label,
.form-floating-premium select:valid + label,
.form-floating-premium textarea:focus + label,
.form-floating-premium textarea:not(:placeholder-shown) + label {
    top: 12px;
    font-size: 0.75rem;
    color: var(--mc-primary);
}

/* Summary Card */
.summary-card {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(14, 165, 233, 0.15) 100%);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-radius: 16px;
    padding: 20px;
    margin-top: 20px;
}

.summary-title {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--mc-success);
    font-weight: 600;
    margin-bottom: 15px;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.summary-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.summary-item-label {
    font-size: 0.75rem;
    color: var(--mc-gray);
    text-transform: uppercase;
}

.summary-item-value {
    color: white;
    font-weight: 500;
}

/* Modal - Bootstrap Compatible Styles */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1055;
    display: none;
    width: 100%;
    height: 100%;
    overflow-x: hidden;
    overflow-y: auto;
    outline: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
}

.modal.show {
    display: block;
}

.modal-dialog {
    position: relative;
    width: auto;
    margin: 1rem auto;
    pointer-events: none;
    max-width: 600px;
    padding: 0 15px;
}

.modal-dialog.modal-lg {
    max-width: 700px;
}

.modal-dialog-centered {
    display: flex;
    align-items: center;
    min-height: calc(100% - 2rem);
}

.modal.show .modal-dialog {
    pointer-events: auto;
}

.modal.fade .modal-dialog {
    transform: translate(0, -50px);
    transition: transform 0.3s ease-out;
}

.modal.show .modal-dialog {
    transform: none;
}

/* Modal content constraints */
.modal .modal-content {
    max-height: calc(100vh - 2rem);
    display: flex;
    flex-direction: column;
}

.modal .modal-body {
    overflow-y: auto;
    max-height: calc(100vh - 200px);
    padding: 20px;
}

.modal .modal-header {
    flex-shrink: 0;
}

.modal .modal-footer {
    flex-shrink: 0;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .modal-dialog {
        max-width: calc(100% - 20px);
        margin: 10px auto;
    }

    .modal-dialog.modal-lg {
        max-width: calc(100% - 20px);
    }

    .modal .modal-body {
        max-height: calc(100vh - 150px);
        padding: 15px;
    }
}

.modal-backdrop {
    display: none !important;
}
</style>

<?php if ($mensaje): ?>
<div class="alert-premium <?php echo $tipoMensaje === 'success' ? 'success' : ($tipoMensaje === 'danger' ? 'error' : ($tipoMensaje === 'warning' ? 'warning' : 'info')); ?>">
    <i class="fas fa-<?php echo $tipoMensaje === 'success' ? 'check-circle' : ($tipoMensaje === 'danger' ? 'exclamation-circle' : 'info-circle'); ?> alert-icon"></i>
    <div class="alert-content">
        <div class="alert-title"><?php echo $tipoMensaje === 'success' ? 'Éxito' : 'Aviso'; ?></div>
        <div class="alert-text"><?php echo htmlspecialchars($mensaje); ?></div>
    </div>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="stats-grid">
    <a href="?section=mis-citas&estado=todas" class="stat-card total <?php echo $filtroEstado === 'todas' ? 'active' : ''; ?>">
        <div class="stat-icon">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div class="stat-value"><?php echo $totalCitas; ?></div>
        <div class="stat-label">Total</div>
    </a>

    <a href="?section=mis-citas&estado=pendiente" class="stat-card pendiente <?php echo $filtroEstado === 'pendiente' ? 'active' : ''; ?>">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-value"><?php echo $estadisticas['pendientes']; ?></div>
        <div class="stat-label">Pendientes</div>
    </a>

    <a href="?section=mis-citas&estado=confirmada" class="stat-card confirmada <?php echo $filtroEstado === 'confirmada' ? 'active' : ''; ?>">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-value"><?php echo $estadisticas['confirmadas']; ?></div>
        <div class="stat-label">Confirmadas</div>
    </a>

    <a href="?section=mis-citas&estado=completada" class="stat-card completada <?php echo $filtroEstado === 'completada' ? 'active' : ''; ?>">
        <div class="stat-icon">
            <i class="fas fa-check-double"></i>
        </div>
        <div class="stat-value"><?php echo $estadisticas['completadas']; ?></div>
        <div class="stat-label">Completadas</div>
    </a>

    <a href="?section=mis-citas&estado=rechazada" class="stat-card rechazada <?php echo $filtroEstado === 'rechazada' ? 'active' : ''; ?>">
        <div class="stat-icon">
            <i class="fas fa-ban"></i>
        </div>
        <div class="stat-value"><?php echo $estadisticas['rechazadas'] + $estadisticas['canceladas']; ?></div>
        <div class="stat-label">Canceladas</div>
    </a>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="filter-title">
        <i class="fas fa-filter"></i>
        <span>Filtrar Citas</span>
    </div>

    <div class="filter-buttons">
        <a href="?section=mis-citas&estado=todas" class="filter-btn <?php echo $filtroEstado === 'todas' ? 'active' : ''; ?>">
            Todas <span class="count"><?php echo $totalCitas; ?></span>
        </a>
        <a href="?section=mis-citas&estado=pendiente" class="filter-btn <?php echo $filtroEstado === 'pendiente' ? 'active' : ''; ?>">
            Pendientes <span class="count"><?php echo $estadisticas['pendientes']; ?></span>
        </a>
        <a href="?section=mis-citas&estado=confirmada" class="filter-btn <?php echo $filtroEstado === 'confirmada' ? 'active' : ''; ?>">
            Confirmadas <span class="count"><?php echo $estadisticas['confirmadas']; ?></span>
        </a>
        <a href="?section=mis-citas&estado=completada" class="filter-btn <?php echo $filtroEstado === 'completada' ? 'active' : ''; ?>">
            Completadas <span class="count"><?php echo $estadisticas['completadas']; ?></span>
        </a>
    </div>

    <button type="button" class="btn-new-appointment" onclick="abrirModalAgendar()">
        <i class="fas fa-plus-circle"></i>
        Nueva Cita
    </button>
</div>

<!-- Appointments List -->
<div class="appointments-container">
    <div class="appointments-header">
        <div class="appointments-title">
            <div class="appointments-title-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div>
                <h3>Mis Citas <?php if ($filtroEstado !== 'todas'): ?>- <?php echo ucfirst($filtroEstado); ?>s<?php endif; ?></h3>
                <span><?php echo count($citas); ?> citas encontradas</span>
            </div>
        </div>
    </div>

    <div class="appointments-body">
        <?php if (empty($citas)): ?>
        <div class="empty-state">
            <div class="empty-icon">
                <i class="fas fa-calendar-times"></i>
            </div>
            <h4 class="empty-title">No hay citas <?php echo $filtroEstado !== 'todas' ? $filtroEstado . 's' : ''; ?></h4>
            <p class="empty-text">Las solicitudes de cita aparecerán aquí</p>
            <button type="button" class="btn-new-appointment" onclick="abrirModalAgendar()">
                <i class="fas fa-plus-circle"></i>
                Agendar Primera Cita
            </button>
        </div>
        <?php else: ?>
            <?php foreach ($citas as $index => $cita):
                $fecha = strtotime($cita['fecha_cita']);
                $dia = date('d', $fecha);
                $mes = date('M', $fecha);
            ?>
            <div class="appointment-card" data-card-id="<?php echo $cita['id']; ?>" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <!-- Header Clickable -->
                <div class="appointment-header" onclick="toggleAppointmentCard(<?php echo $cita['id']; ?>)">
                    <div class="appointment-date">
                        <div class="appointment-day"><?php echo $dia; ?></div>
                        <div class="appointment-month"><?php echo $mes; ?></div>
                    </div>

                    <div class="appointment-header-info">
                        <div class="appointment-header-name">
                            <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                            <?php if (!empty($cita['tipo_consulta'])): ?>
                            <span class="appointment-type">
                                <i class="fas fa-stethoscope"></i>
                                <?php echo htmlspecialchars($cita['tipo_consulta']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <div class="appointment-header-time">
                            <i class="fas fa-clock"></i>
                            <?php echo substr($cita['hora_inicio'], 0, 5); ?> - <?php echo substr($cita['hora_fin'], 0, 5); ?>
                        </div>
                    </div>

                    <div class="appointment-header-status">
                        <span class="status-badge <?php echo $cita['estado']; ?>">
                            <i class="fas fa-<?php echo getEstadoIcon($cita['estado']); ?>"></i>
                            <?php echo ucfirst($cita['estado']); ?>
                        </span>
                    </div>

                    <div class="appointment-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>

                <!-- Body Collapsible -->
                <div class="appointment-body">
                    <div class="appointment-body-content">
                        <!-- Información de contacto -->
                        <?php if (!empty($cita['paciente_telefono'])): ?>
                        <div class="appointment-detail-item">
                            <i class="fas fa-phone"></i>
                            <a href="tel:<?php echo $cita['paciente_telefono']; ?>">
                                <?php echo htmlspecialchars($cita['paciente_telefono']); ?>
                            </a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($cita['paciente_email'])): ?>
                        <div class="appointment-detail-item">
                            <i class="fas fa-envelope"></i>
                            <a href="mailto:<?php echo $cita['paciente_email']; ?>">
                                <?php echo htmlspecialchars($cita['paciente_email']); ?>
                            </a>
                        </div>
                        <?php endif; ?>

                        <!-- Información de la cita -->
                        <?php if ($cita['nombre_consultorio']): ?>
                        <div class="appointment-detail-item">
                            <i class="fas fa-hospital"></i>
                            <span><?php echo htmlspecialchars($cita['nombre_consultorio']); ?></span>
                        </div>
                        <?php endif; ?>

                        <div class="appointment-detail-item">
                            <i class="fas fa-calendar-alt"></i>
                            <span><?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?></span>
                        </div>

                        <?php if (!empty($cita['tipo_consulta'])): ?>
                        <div class="appointment-detail-item">
                            <i class="fas fa-stethoscope"></i>
                            <span><?php echo htmlspecialchars($cita['tipo_consulta']); ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if ($cita['direccion']): ?>
                        <div class="appointment-detail-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($cita['direccion']); ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($cita['motivo_consulta'])): ?>
                        <div class="appointment-detail-item full-width">
                            <i class="fas fa-comment-medical"></i>
                            <span><strong>Motivo:</strong> <?php echo htmlspecialchars($cita['motivo_consulta']); ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($cita['notas_consulta'])): ?>
                        <div class="appointment-detail-item full-width" style="border-color: rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.1);">
                            <i class="fas fa-notes-medical" style="color: var(--mc-success);"></i>
                            <span><strong>Notas:</strong> <?php echo nl2br(htmlspecialchars($cita['notas_consulta'])); ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($cita['motivo_cancelacion'])): ?>
                        <div class="appointment-detail-item full-width" style="border-color: rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.1);">
                            <i class="fas fa-exclamation-triangle" style="color: var(--mc-warning);"></i>
                            <span><strong>Motivo cancelación:</strong> <?php echo nl2br(htmlspecialchars($cita['motivo_cancelacion'])); ?></span>
                        </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div class="appointment-actions-expanded">
                            <?php if ($cita['estado'] === 'pendiente'): ?>
                            <button type="button" class="action-btn accept" onclick="aceptarCita(<?php echo $cita['id']; ?>)" title="Aceptar cita">
                                <i class="fas fa-check"></i>
                                <span>Aceptar</span>
                            </button>
                            <button type="button" class="action-btn reject" data-bs-toggle="modal"
                                    data-bs-target="#rechazarModal<?php echo $cita['id']; ?>" title="Rechazar cita">
                                <i class="fas fa-times"></i>
                                <span>Rechazar</span>
                            </button>
                            <?php endif; ?>

                            <?php if ($cita['estado'] === 'confirmada'): ?>
                            <button type="button" class="action-btn complete" data-bs-toggle="modal"
                                    data-bs-target="#completarModal<?php echo $cita['id']; ?>" title="Marcar como completada">
                                <i class="fas fa-check-double"></i>
                                <span>Completar</span>
                            </button>
                            <button type="button" class="action-btn cancel" data-bs-toggle="modal"
                                    data-bs-target="#cancelarModal<?php echo $cita['id']; ?>" title="Cancelar cita">
                                <i class="fas fa-ban"></i>
                                <span>Cancelar</span>
                            </button>
                            <?php endif; ?>

                            <button type="button" class="action-btn close-card" onclick="toggleAppointmentCard(<?php echo $cita['id']; ?>)" title="Cerrar">
                                <i class="fas fa-chevron-up"></i>
                                <span>Cerrar</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- ==================== MODALES DE ACCIONES (fuera del contenedor) ==================== -->
<?php if (!empty($citas)): ?>
<?php foreach ($citas as $cita): ?>

    <!-- Modal Rechazar -->
    <?php if ($cita['estado'] === 'pendiente'): ?>
    <div class="modal fade modal-premium" id="rechazarModal<?php echo $cita['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="rechazar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    <div class="modal-header danger">
                        <h5 class="modal-title">
                            <i class="fas fa-times-circle"></i>
                            Rechazar Cita
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert-premium warning" style="margin-bottom: 20px;">
                            <i class="fas fa-exclamation-triangle alert-icon"></i>
                            <div class="alert-content">
                                <div class="alert-title">¿Estás seguro?</div>
                                <div class="alert-text">Esta acción rechazará la cita y notificará al paciente.</div>
                            </div>
                        </div>

                        <div class="detail-row">
                            <div class="detail-box">
                                <div class="detail-box-label">Paciente</div>
                                <div class="detail-box-value"><?php echo htmlspecialchars($cita['paciente_nombre']); ?></div>
                            </div>
                            <div class="detail-box">
                                <div class="detail-box-label">Fecha y Hora</div>
                                <div class="detail-box-value"><?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?> - <?php echo substr($cita['hora_inicio'], 0, 5); ?></div>
                            </div>
                        </div>

                        <div class="form-group-modal">
                            <label class="form-label">Motivo del rechazo *</label>
                            <textarea name="motivo_rechazo" class="form-control" rows="3"
                                      placeholder="Explica brevemente el motivo..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-premium btn-secondary-modal" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit" class="btn-premium btn-danger-modal">
                            <i class="fas fa-times"></i>
                            Rechazar Cita
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Completar -->
    <?php if ($cita['estado'] === 'confirmada'): ?>
    <div class="modal fade modal-premium" id="completarModal<?php echo $cita['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="completar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    <div class="modal-header success">
                        <h5 class="modal-title">
                            <i class="fas fa-check-double"></i>
                            Completar Cita
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p style="color: white;">Marca esta cita como completada</p>

                        <div class="form-group-modal">
                            <label class="form-label">Notas de la consulta (opcional)</label>
                            <textarea name="notas_consulta" class="form-control" rows="4"
                                      placeholder="Diagnóstico, tratamiento, observaciones..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-premium btn-secondary-modal" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit" class="btn-premium btn-success-modal">
                            <i class="fas fa-check"></i>
                            Completar Cita
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Cancelar -->
    <div class="modal fade modal-premium" id="cancelarModal<?php echo $cita['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="cancelar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    <div class="modal-header warning">
                        <h5 class="modal-title">
                            <i class="fas fa-ban"></i>
                            Cancelar Cita
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert-premium warning" style="margin-bottom: 20px;">
                            <i class="fas fa-exclamation-triangle alert-icon"></i>
                            <div class="alert-content">
                                <div class="alert-title">¿Estás seguro?</div>
                                <div class="alert-text">Esta acción cancelará la cita confirmada.</div>
                            </div>
                        </div>

                        <div class="detail-row">
                            <div class="detail-box">
                                <div class="detail-box-label">Paciente</div>
                                <div class="detail-box-value"><?php echo htmlspecialchars($cita['paciente_nombre']); ?></div>
                            </div>
                            <div class="detail-box">
                                <div class="detail-box-label">Fecha y Hora</div>
                                <div class="detail-box-value"><?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?> - <?php echo substr($cita['hora_inicio'], 0, 5); ?></div>
                            </div>
                        </div>

                        <div class="form-group-modal">
                            <label class="form-label">Motivo de la cancelación *</label>
                            <textarea name="motivo_cancelacion" class="form-control" rows="3"
                                      placeholder="Explica brevemente el motivo..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-premium btn-secondary-modal" data-bs-dismiss="modal">
                            Cerrar
                        </button>
                        <button type="submit" class="btn-premium btn-warning-modal">
                            <i class="fas fa-ban"></i>
                            Cancelar Cita
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

<?php endforeach; ?>
<?php endif; ?>
<!-- ==================== FIN MODALES DE ACCIONES ==================== -->

<!-- Modal para Agendar Nueva Cita -->
<div class="modal fade modal-premium" id="agendarCitaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-calendar-plus"></i>
                    Agendar Nueva Cita - <span id="selectedDayName"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="detail-row">
                    <div class="form-group-modal">
                        <label class="form-label">Fecha de la cita</label>
                        <input type="date" class="form-control" id="appointmentDate" min="">
                    </div>
                    <div class="form-group-modal">
                        <label class="form-label">Consultorio</label>
                        <select class="form-select" id="appointmentLocation">
                            <option value="">Seleccionar consultorio...</option>
                            <?php foreach ($ubicaciones as $ubicacion): ?>
                            <option value="<?php echo $ubicacion['id']; ?>">
                                <?php echo htmlspecialchars($ubicacion['nombre_consultorio']); ?>
                                <?php if ($ubicacion['es_principal']): ?>(Principal)<?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group-modal">
                    <label class="form-label">
                        <i class="fas fa-clock me-2" style="color: var(--mc-primary);"></i>
                        Seleccionar horario disponible
                    </label>
                    <div id="availableTimeSlots" class="time-slots-grid">
                        <div style="grid-column: 1 / -1; text-align: center; padding: 30px;">
                            <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--mc-primary);"></i>
                            <p style="color: var(--mc-gray); margin-top: 15px;">Cargando horarios...</p>
                        </div>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="form-group-modal">
                        <label class="form-label">Nombre completo *</label>
                        <input type="text" class="form-control" id="patientName" required placeholder="Nombre del paciente">
                    </div>
                    <div class="form-group-modal">
                        <label class="form-label">Correo electrónico *</label>
                        <input type="email" class="form-control" id="patientEmail" required placeholder="email@ejemplo.com">
                    </div>
                </div>

                <div class="detail-row">
                    <div class="form-group-modal">
                        <label class="form-label">Teléfono *</label>
                        <input type="tel" class="form-control" id="patientPhone" required placeholder="+52 123 456 7890">
                    </div>
                    <div class="form-group-modal">
                        <label class="form-label">Tipo de consulta</label>
                        <select class="form-select" id="consultationType">
                            <option value="">Seleccionar...</option>
                            <option value="primera_vez">Primera vez</option>
                            <option value="seguimiento">Seguimiento</option>
                            <option value="urgencia">Urgencia</option>
                            <option value="revision">Revisión</option>
                        </select>
                    </div>
                </div>

                <div class="form-group-modal">
                    <label class="form-label">Motivo de la consulta</label>
                    <textarea class="form-control" id="consultationReason" rows="3"
                              placeholder="Describa brevemente el motivo de su consulta"></textarea>
                </div>

                <div id="appointmentSummary" class="summary-card" style="display: none;">
                    <div class="summary-title">
                        <i class="fas fa-check-circle"></i>
                        Resumen de la cita
                    </div>
                    <div id="summaryContent" class="summary-grid"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-premium btn-secondary-modal" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i>
                    Cancelar
                </button>
                <button type="button" class="btn-premium btn-success-modal" id="submitAppointment" disabled>
                    <i class="fas fa-paper-plane"></i>
                    Enviar Solicitud
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle Appointment Card (Accordion)
function toggleAppointmentCard(cardId) {
    const card = document.querySelector(`.appointment-card[data-card-id="${cardId}"]`);
    if (!card) return;

    // Check if clicking on a button inside (don't toggle)
    const isButtonClick = event && event.target.closest('button, a, .action-btn');
    if (isButtonClick) return;

    const isExpanded = card.classList.contains('expanded');

    // Optional: Close other cards when opening one (accordion behavior)
    // Uncomment the following lines if you want only one card open at a time:
    // document.querySelectorAll('.appointment-card.expanded').forEach(openCard => {
    //     if (openCard !== card) {
    //         openCard.classList.remove('expanded');
    //     }
    // });

    // Toggle current card
    if (isExpanded) {
        card.classList.remove('expanded');
    } else {
        card.classList.add('expanded');
    }
}

// Close card function (for close buttons)
function closeAppointmentCard(cardId) {
    const card = document.querySelector(`.appointment-card[data-card-id="${cardId}"]`);
    if (card) {
        card.classList.remove('expanded');
    }
}

function aceptarCita(citaId) {
    if (confirm('¿Confirmar esta cita?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="aceptar">
            <input type="hidden" name="cita_id" value="${citaId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// ========== SISTEMA DE MODALES PERSONALIZADO ==========
function abrirModalAgendar() {
    const modal = document.getElementById('agendarCitaModal');
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        initializeAppointmentModal();
    }
}

function cerrarModalAgendar() {
    const modal = document.getElementById('agendarCitaModal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

function abrirModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function cerrarModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

// Cerrar modal al hacer clic fuera del contenido
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal') && e.target.classList.contains('show')) {
        e.target.classList.remove('show');
        document.body.style.overflow = '';
    }
});

// Cerrar modal con tecla Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modalesAbiertos = document.querySelectorAll('.modal.show');
        modalesAbiertos.forEach(modal => {
            modal.classList.remove('show');
        });
        document.body.style.overflow = '';
    }
});

// Manejar botones de cerrar
document.addEventListener('DOMContentLoaded', function() {
    // Botones con clase btn-close
    document.querySelectorAll('.modal .btn-close').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    // Botones con data-bs-dismiss="modal"
    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    // Botones que abren modales con data-bs-toggle="modal"
    document.querySelectorAll('[data-bs-toggle="modal"]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-bs-target');
            if (targetId) {
                const modal = document.querySelector(targetId);
                if (modal) {
                    modal.classList.add('show');
                    document.body.style.overflow = 'hidden';
                }
            }
        });
    });
});

// Datos médico desde PHP
const medicoId = <?php echo $medicoId; ?>;
const horariosPorDia = <?php echo json_encode($horariosPorDia); ?>;
const diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

let selectedTimeSlot = null;
let selectedDate = null;
let selectedDay = null;

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert-premium ${type}`;
    toast.style.cssText = 'position: fixed; bottom: 20px; right: 20px; z-index: 9999; max-width: 400px; animation: fadeInUp 0.3s ease;';
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} alert-icon"></i>
        <div class="alert-content">
            <div class="alert-text">${message}</div>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// initializeAppointmentModal se llama desde abrirModalAgendar()

function initializeAppointmentModal() {
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    const dateInput = document.getElementById('appointmentDate');
    dateInput.min = todayStr;
    dateInput.value = todayStr;
    selectedDate = todayStr;

    const dayName = getDayNameFromDate(todayStr);
    updateModalTitle(dayName);
    selectedDay = today.getDay();

    loadAvailableTimeSlots();
    setupAppointmentFormListeners();
}

function updateModalTitle(dayName) {
    const modalTitle = document.getElementById('selectedDayName');
    if (modalTitle) modalTitle.textContent = dayName;
}

function getDayNameFromDate(dateString) {
    const date = new Date(dateString + 'T00:00:00');
    return diasSemana[date.getDay()];
}

function setupAppointmentFormListeners() {
    document.getElementById('appointmentDate').addEventListener('change', handleDateChange);
    document.getElementById('appointmentLocation').addEventListener('change', handleLocationChange);

    ['patientName', 'patientEmail', 'patientPhone'].forEach(fieldId => {
        document.getElementById(fieldId).addEventListener('input', validateForm);
    });

    document.getElementById('submitAppointment').addEventListener('click', submitAppointmentRequest);
}

function handleDateChange() {
    selectedDate = this.value;
    selectedTimeSlot = null;
    updateModalTitle(getDayNameFromDate(selectedDate));
    selectedDay = new Date(selectedDate + 'T00:00:00').getDay();
    loadAvailableTimeSlots();
    validateForm();
}

function handleLocationChange() {
    selectedTimeSlot = null;
    loadAvailableTimeSlots();
    validateForm();
}

async function loadAvailableTimeSlots() {
    const slotsContainer = document.getElementById('availableTimeSlots');
    const locationId = document.getElementById('appointmentLocation').value;

    if (!selectedDate) {
        slotsContainer.innerHTML = '<p style="color: var(--mc-gray); text-align: center; grid-column: 1/-1;">Por favor selecciona una fecha</p>';
        return;
    }

    slotsContainer.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 30px;">
            <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--mc-primary);"></i>
            <p style="color: var(--mc-gray); margin-top: 15px;">Cargando horarios...</p>
        </div>
    `;

    try {
        const params = new URLSearchParams({
            action: 'get_available_slots',
            medico_id: medicoId,
            fecha: selectedDate,
            ubicacion_id: locationId || ''
        });

        const response = await fetch(`../medicos/api/citas_v2.php?${params.toString()}`);
        const data = await response.json();

        if (data.success) {
            const slots = data.data?.slots || data.slots || [];
            if (slots.length === 0) {
                slotsContainer.innerHTML = `
                    <div style="grid-column: 1/-1; text-align: center; padding: 30px;">
                        <i class="fas fa-calendar-times fa-2x" style="color: var(--mc-gray);"></i>
                        <p style="color: var(--mc-gray); margin-top: 15px;">No hay horarios disponibles para ${getDayNameFromDate(selectedDate)}</p>
                    </div>
                `;
                return;
            }
            displayTimeSlots(slots);
        } else {
            throw new Error(data.message || 'Error cargando horarios');
        }
    } catch (error) {
        console.error('Error:', error);
        slotsContainer.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 30px;">
                <i class="fas fa-exclamation-triangle fa-2x" style="color: var(--mc-error);"></i>
                <p style="color: var(--mc-error); margin-top: 15px;">${error.message}</p>
            </div>
        `;
    }
}

function displayTimeSlots(slots) {
    const slotsContainer = document.getElementById('availableTimeSlots');
    const slotsHtml = slots.map(slot => {
        const duration = slot.duration || 30;
        const durationText = duration >= 60 ? `${duration / 60}h` : `${duration}min`;

        return `
            <div class="time-slot ${slot.available ? '' : 'unavailable'}"
                 onclick="${slot.available ? `selectTimeSlot('${slot.start}', '${slot.end}', '${slot.location}', ${duration})` : ''}">
                <div class="time">${slot.start} - ${slot.end}</div>
                <div class="location">${slot.location}</div>
                <div class="duration"><i class="fas fa-clock"></i> ${durationText}</div>
            </div>
        `;
    }).join('');

    slotsContainer.innerHTML = slotsHtml;
}

function selectTimeSlot(startTime, endTime, location, duration) {
    document.querySelectorAll('.time-slot.selected').forEach(s => s.classList.remove('selected'));
    event.target.closest('.time-slot').classList.add('selected');

    selectedTimeSlot = { start: startTime, end: endTime, location, duration };
    updateAppointmentSummary();
    validateForm();
}

function updateAppointmentSummary() {
    if (!selectedTimeSlot || !selectedDate) return;

    const summaryContainer = document.getElementById('appointmentSummary');
    const summaryContent = document.getElementById('summaryContent');

    const dateObj = new Date(selectedDate + 'T00:00:00');
    const formattedDate = dateObj.toLocaleDateString('es-ES', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
    });

    const duration = selectedTimeSlot.duration || 30;
    const durationText = duration >= 60 ? `${duration / 60} hora(s)` : `${duration} minutos`;

    summaryContent.innerHTML = `
        <div class="summary-item">
            <div class="summary-item-label">Fecha</div>
            <div class="summary-item-value">${formattedDate}</div>
        </div>
        <div class="summary-item">
            <div class="summary-item-label">Horario</div>
            <div class="summary-item-value">${selectedTimeSlot.start} - ${selectedTimeSlot.end}</div>
        </div>
        <div class="summary-item">
            <div class="summary-item-label">Duración</div>
            <div class="summary-item-value">${durationText}</div>
        </div>
        <div class="summary-item">
            <div class="summary-item-label">Consultorio</div>
            <div class="summary-item-value">${selectedTimeSlot.location}</div>
        </div>
    `;

    summaryContainer.style.display = 'block';
}

function validateForm() {
    const name = document.getElementById('patientName').value.trim();
    const email = document.getElementById('patientEmail').value.trim();
    const phone = document.getElementById('patientPhone').value.trim();
    const submitBtn = document.getElementById('submitAppointment');

    const isValid = name && email && phone && selectedTimeSlot && selectedDate;
    submitBtn.disabled = !isValid;
}

async function submitAppointmentRequest() {
    const formData = {
        action: 'create_appointment',
        medico_id: medicoId,
        ubicacion_id: document.getElementById('appointmentLocation').value,
        fecha: selectedDate,
        hora_inicio: selectedTimeSlot.start,
        hora_fin: selectedTimeSlot.end,
        paciente_nombre: document.getElementById('patientName').value.trim(),
        paciente_email: document.getElementById('patientEmail').value.trim(),
        paciente_telefono: document.getElementById('patientPhone').value.trim(),
        tipo_consulta: document.getElementById('consultationType').value,
        motivo_consulta: document.getElementById('consultationReason').value.trim()
    };

    const submitBtn = document.getElementById('submitAppointment');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

    try {
        const response = await fetch('../medicos/api/citas_v2.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showToast('¡Cita agendada correctamente!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('agendarCitaModal')).hide();
            setTimeout(() => window.location.reload(), 1500);
        } else {
            throw new Error(data.message || 'Error al agendar');
        }
    } catch (error) {
        showToast(error.message, 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar Solicitud';
    }
}
</script>
