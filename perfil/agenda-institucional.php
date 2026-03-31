<?php
/**
 * Agenda Institucional - Diseño Premium 2024
 * Panel de gestión de citas institucionales para profesionales principales
 */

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
    ?>
    <style>
        .access-denied-container {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .access-denied-card {
            background: rgba(239, 68, 68, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 24px;
            padding: 3rem;
            text-align: center;
            max-width: 500px;
        }
        .access-denied-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 40px rgba(239, 68, 68, 0.3);
        }
        .access-denied-icon i {
            font-size: 2.5rem;
            color: white;
        }
        .access-denied-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #EF4444;
            margin-bottom: 0.5rem;
        }
        .access-denied-text {
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
        }
    </style>
    <div class="access-denied-container">
        <div class="access-denied-card">
            <div class="access-denied-icon">
                <i class="fas fa-lock"></i>
            </div>
            <h3 class="access-denied-title">Acceso Restringido</h3>
            <p class="access-denied-text">No tienes permisos para acceder a esta sección. Debes ser profesional principal de una institución.</p>
        </div>
    </div>
    <?php
    return;
}

// Array para almacenar TODAS las citas y renderizar modales fuera del accordion
$todasLasCitas = array();

// Obtener instituciones donde es principal
$institucionesPrincipales = array();
if ($medicoIdInst > 0) {
    $instMedico = $db->select(
        "SELECT DISTINCT i.* FROM instituciones i
         JOIN medicos_instituciones mi ON i.id = mi.institucion_id
         WHERE mi.medico_id = ? AND mi.profesional_principal = 1",
        [$medicoIdInst]
    );
    if ($instMedico) $institucionesPrincipales = array_merge($institucionesPrincipales, $instMedico);
}
$instUsuario = $db->select(
    "SELECT DISTINCT i.* FROM instituciones i
     JOIN usuarios_instituciones ui ON i.id = ui.institucion_id
     WHERE ui.usuario_id = ? AND ui.profesional_principal = 1",
    [$userId]
);
if ($instUsuario) $institucionesPrincipales = array_merge($institucionesPrincipales, $instUsuario);

// Eliminar duplicados
$temp = array();
foreach ($institucionesPrincipales as $inst) {
    $temp[$inst['id']] = $inst;
}
$institucionesPrincipales = array_values($temp);

if (empty($institucionesPrincipales)) {
    ?>
    <style>
        .no-institutions-container {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .no-institutions-card {
            background: rgba(245, 158, 11, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(245, 158, 11, 0.3);
            border-radius: 24px;
            padding: 3rem;
            text-align: center;
            max-width: 500px;
        }
        .no-institutions-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 40px rgba(245, 158, 11, 0.3);
        }
        .no-institutions-icon i {
            font-size: 2.5rem;
            color: white;
        }
        .no-institutions-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #F59E0B;
            margin-bottom: 0.5rem;
        }
        .no-institutions-text {
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
        }
    </style>
    <div class="no-institutions-container">
        <div class="no-institutions-card">
            <div class="no-institutions-icon">
                <i class="fas fa-building"></i>
            </div>
            <h3 class="no-institutions-title">Sin Instituciones</h3>
            <p class="no-institutions-text">No administras ninguna institución actualmente.</p>
        </div>
    </div>
    <?php
    return;
}

// Crear array de IDs de instituciones para validación
$institucionesIds = array();
foreach ($institucionesPrincipales as $inst) {
    $institucionesIds[] = $inst['id'];
}

// Mostrar mensaje si viene de redirección
$mensaje = '';
$tipoMensaje = '';
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
    $tipoMensaje = $_GET['type'] ?? 'info';
}

// Función auxiliar para obtener médicos de una institución
function obtenerMedicosDeInstitucion($db, $institucionId) {
    $medicos = $db->select(
        "SELECT DISTINCT medico_id FROM medicos_instituciones WHERE institucion_id = ?",
        [$institucionId]
    );
    $medicosIds = array();
    if ($medicos) {
        foreach ($medicos as $m) {
            $medicosIds[] = $m['medico_id'];
        }
    }
    return $medicosIds;
}

// Función auxiliar para obtener citas de una institución
function obtenerCitasInstitucion($db, $medicosIds, $filtroEstado = 'todas') {
    if (empty($medicosIds)) {
        return array();
    }

    $placeholders = implode(',', array_fill(0, count($medicosIds), '?'));
    $whereClause = "WHERE c.medico_id IN ($placeholders)";
    $params = $medicosIds;

    if ($filtroEstado !== 'todas') {
        $whereClause .= " AND c.estado = ?";
        $params[] = $filtroEstado;
    }

    return $db->select(
        "SELECT c.*, mu.nombre_consultorio, mu.direccion,
                m.usuario_id as medico_usuario_id,
                um.nombre as medico_nombre, um.apellido as medico_apellido,
                e.nombre as especialidad_nombre, e.prefijo as especialidad_prefijo
         FROM citas c
         LEFT JOIN medicos_ubicaciones mu ON c.ubicacion_id = mu.id
         LEFT JOIN medicos m ON c.medico_id = m.id
         LEFT JOIN usuarios um ON m.usuario_id = um.id
         LEFT JOIN especialidades e ON m.especialidad_id = e.id
         $whereClause
         ORDER BY c.fecha_cita DESC, c.hora_inicio DESC",
        $params
    );
}

// Función auxiliar para obtener estadísticas de citas
function obtenerEstadisticasInstitucion($db, $medicosIds) {
    if (empty($medicosIds)) {
        return array(
            'pendientes' => 0,
            'confirmadas' => 0,
            'completadas' => 0,
            'rechazadas' => 0,
            'canceladas' => 0
        );
    }

    $placeholders = implode(',', array_fill(0, count($medicosIds), '?'));

    return array(
        'pendientes' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id IN ($placeholders) AND estado = 'pendiente'", $medicosIds)['total'],
        'confirmadas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id IN ($placeholders) AND estado = 'confirmada'", $medicosIds)['total'],
        'completadas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id IN ($placeholders) AND estado = 'completada'", $medicosIds)['total'],
        'rechazadas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id IN ($placeholders) AND estado = 'rechazada'", $medicosIds)['total'],
        'canceladas' => $db->selectOne("SELECT COUNT(*) as total FROM citas WHERE medico_id IN ($placeholders) AND estado = 'cancelada'", $medicosIds)['total']
    );
}

// Función para obtener clase de badge según estado
function getEstadoBadgeInst($estado) {
    $badges = array(
        'pendiente' => 'warning',
        'confirmada' => 'info',
        'completada' => 'success',
        'cancelada' => 'secondary',
        'rechazada' => 'danger'
    );
    return isset($badges[$estado]) ? $badges[$estado] : 'secondary';
}

// Función para obtener icono según estado
function getEstadoIconInst($estado) {
    $icons = array(
        'pendiente' => 'clock',
        'confirmada' => 'check-circle',
        'completada' => 'check-double',
        'cancelada' => 'times-circle',
        'rechazada' => 'ban'
    );
    return isset($icons[$estado]) ? $icons[$estado] : 'question';
}

// Calcular estadísticas globales de todas las instituciones
$totalGlobalCitas = 0;
$totalGlobalPendientes = 0;
$totalGlobalConfirmadas = 0;
$totalGlobalCompletadas = 0;
$totalGlobalRechazadas = 0;
$totalGlobalCanceladas = 0;

foreach ($institucionesPrincipales as $inst) {
    $mIds = obtenerMedicosDeInstitucion($db, $inst['id']);
    $stats = obtenerEstadisticasInstitucion($db, $mIds);
    $totalGlobalPendientes += $stats['pendientes'];
    $totalGlobalConfirmadas += $stats['confirmadas'];
    $totalGlobalCompletadas += $stats['completadas'];
    $totalGlobalRechazadas += $stats['rechazadas'];
    $totalGlobalCanceladas += $stats['canceladas'];
}
$totalGlobalCitas = $totalGlobalPendientes + $totalGlobalConfirmadas + $totalGlobalCompletadas + $totalGlobalRechazadas + $totalGlobalCanceladas;
?>

<style>
/* ============================================
   AGENDA INSTITUCIONAL - DISEÑO PREMIUM 2024
   ============================================ */

/* Variables CSS */
:root {
    --primary-color: #0EA5E9;
    --primary-dark: #0284C7;
    --primary-light: #38BDF8;
    --accent-color: #8B5CF6;
    --accent-dark: #7C3AED;
    --success-color: #10B981;
    --success-dark: #059669;
    --error-color: #EF4444;
    --error-dark: #DC2626;
    --warning-color: #F59E0B;
    --warning-dark: #D97706;
    --info-color: #06B6D4;
    --glass-bg: rgba(255, 255, 255, 0.05);
    --glass-border: rgba(255, 255, 255, 0.1);
    --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    --text-primary: #FFFFFF;
    --text-secondary: rgba(255, 255, 255, 0.7);
    --text-muted: rgba(255, 255, 255, 0.5);
}

/* Animaciones */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeInScale {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

@keyframes shimmer {
    0% { background-position: -200% center; }
    100% { background-position: 200% center; }
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

@keyframes glow {
    0%, 100% { box-shadow: 0 0 20px rgba(14, 165, 233, 0.3); }
    50% { box-shadow: 0 0 40px rgba(14, 165, 233, 0.5); }
}

/* Contenedor Principal */
.institutional-agenda-container {
    padding: 1rem;
    animation: fadeInUp 0.6s ease-out;
}

/* Header de la Página */
.page-header {
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.2) 0%, rgba(139, 92, 246, 0.2) 100%);
    backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    border-radius: 24px;
    padding: 2rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--accent-color), var(--primary-color));
    background-size: 200% 100%;
    animation: shimmer 3s linear infinite;
}

.page-header-content {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.page-header-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 30px rgba(14, 165, 233, 0.3);
    animation: float 3s ease-in-out infinite;
}

.page-header-icon i {
    font-size: 2rem;
    color: white;
}

.page-header-text h1 {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--text-primary);
    margin: 0 0 0.5rem 0;
    background: linear-gradient(135deg, #fff 0%, rgba(255,255,255,0.8) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.page-header-text p {
    color: var(--text-secondary);
    margin: 0;
    font-size: 1rem;
}

/* Alerta de Mensaje */
.premium-alert {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    padding: 1rem 1.5rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    animation: slideInRight 0.5s ease-out;
}

.premium-alert.alert-success {
    background: rgba(16, 185, 129, 0.15);
    border-color: rgba(16, 185, 129, 0.3);
}

.premium-alert.alert-danger {
    background: rgba(239, 68, 68, 0.15);
    border-color: rgba(239, 68, 68, 0.3);
}

.premium-alert.alert-warning {
    background: rgba(245, 158, 11, 0.15);
    border-color: rgba(245, 158, 11, 0.3);
}

.premium-alert.alert-info {
    background: rgba(6, 182, 212, 0.15);
    border-color: rgba(6, 182, 212, 0.3);
}

.premium-alert-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.premium-alert.alert-success .premium-alert-icon {
    background: linear-gradient(135deg, var(--success-color) 0%, var(--success-dark) 100%);
}

.premium-alert.alert-danger .premium-alert-icon {
    background: linear-gradient(135deg, var(--error-color) 0%, var(--error-dark) 100%);
}

.premium-alert.alert-warning .premium-alert-icon {
    background: linear-gradient(135deg, var(--warning-color) 0%, var(--warning-dark) 100%);
}

.premium-alert.alert-info .premium-alert-icon {
    background: linear-gradient(135deg, var(--info-color) 0%, #0891B2 100%);
}

.premium-alert-icon i {
    color: white;
    font-size: 1.1rem;
}

.premium-alert-content {
    flex: 1;
    color: var(--text-primary);
    font-weight: 500;
}

.premium-alert .btn-close {
    filter: invert(1);
    opacity: 0.7;
}

.premium-alert .btn-close:hover {
    opacity: 1;
}

/* Grid de Estadísticas Globales */
.global-stats-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
}

@media (max-width: 1200px) {
    .global-stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .global-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.global-stat-card {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    padding: 1.5rem;
    text-align: center;
    position: relative;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    animation: fadeInScale 0.5s ease-out;
}

.global-stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--stat-color, var(--primary-color));
    transition: height 0.3s ease;
}

.global-stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    border-color: var(--stat-color, var(--primary-color));
}

.global-stat-card:hover::before {
    height: 6px;
}

.global-stat-card.stat-total { --stat-color: var(--primary-color); }
.global-stat-card.stat-pending { --stat-color: var(--warning-color); }
.global-stat-card.stat-confirmed { --stat-color: var(--info-color); }
.global-stat-card.stat-completed { --stat-color: var(--success-color); }
.global-stat-card.stat-rejected { --stat-color: var(--error-color); }
.global-stat-card.stat-cancelled { --stat-color: #6B7280; }

.global-stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--stat-color) 0%, color-mix(in srgb, var(--stat-color) 70%, black) 100%);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    transition: all 0.3s ease;
}

.global-stat-card:hover .global-stat-icon {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
}

.global-stat-icon i {
    font-size: 1.5rem;
    color: white;
}

.global-stat-value {
    font-size: 2rem;
    font-weight: 800;
    color: var(--stat-color);
    margin-bottom: 0.25rem;
    line-height: 1;
}

.global-stat-label {
    font-size: 0.8rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
}

/* Accordion de Instituciones */
.institutions-accordion {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.institution-card {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.3s ease;
    animation: fadeInUp 0.6s ease-out;
}

.institution-card:hover {
    border-color: rgba(14, 165, 233, 0.3);
    box-shadow: 0 10px 40px rgba(14, 165, 233, 0.1);
}

.institution-header {
    padding: 1.5rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: all 0.3s ease;
    position: relative;
}

.institution-header::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, var(--primary-color) 0%, var(--accent-color) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.institution-header:hover::before,
.institution-header.active::before {
    opacity: 1;
}

.institution-header.active {
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
}

.institution-logo {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    object-fit: cover;
    border: 2px solid var(--glass-border);
    transition: all 0.3s ease;
}

.institution-header:hover .institution-logo {
    transform: scale(1.05);
    border-color: var(--primary-color);
}

.institution-logo-placeholder {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.institution-header:hover .institution-logo-placeholder {
    transform: scale(1.05) rotate(5deg);
}

.institution-logo-placeholder i {
    font-size: 1.5rem;
    color: white;
}

.institution-info {
    flex: 1;
    min-width: 0;
}

.institution-name {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0 0 0.25rem 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.institution-type {
    font-size: 0.85rem;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.institution-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    justify-content: flex-end;
}

.inst-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
}

.inst-badge:hover {
    transform: scale(1.05);
}

.inst-badge.badge-total {
    background: rgba(14, 165, 233, 0.2);
    color: var(--primary-light);
    border: 1px solid rgba(14, 165, 233, 0.3);
}

.inst-badge.badge-pending {
    background: rgba(245, 158, 11, 0.2);
    color: var(--warning-color);
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.inst-badge.badge-confirmed {
    background: rgba(6, 182, 212, 0.2);
    color: var(--info-color);
    border: 1px solid rgba(6, 182, 212, 0.3);
}

.inst-badge.badge-completed {
    background: rgba(16, 185, 129, 0.2);
    color: var(--success-color);
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.inst-badge.badge-rejected {
    background: rgba(239, 68, 68, 0.2);
    color: var(--error-color);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.inst-badge.badge-cancelled {
    background: rgba(107, 114, 128, 0.2);
    color: #9CA3AF;
    border: 1px solid rgba(107, 114, 128, 0.3);
}

.accordion-toggle {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--glass-border);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.institution-header:hover .accordion-toggle {
    background: rgba(14, 165, 233, 0.2);
    border-color: var(--primary-color);
}

.accordion-toggle i {
    color: var(--text-secondary);
    transition: transform 0.3s ease;
}

.institution-header.active .accordion-toggle i {
    transform: rotate(180deg);
    color: var(--primary-color);
}

.institution-body {
    padding: 0 1.5rem;
    max-height: 0;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.institution-body.show {
    padding: 1.5rem;
    max-height: 5000px;
    border-top: 1px solid var(--glass-border);
}

/* Stats Grid dentro de Institución */
.inst-stats-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}

@media (max-width: 1200px) {
    .inst-stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 576px) {
    .inst-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.inst-stat-mini {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid var(--glass-border);
    border-radius: 14px;
    padding: 1rem;
    text-align: center;
    transition: all 0.3s ease;
}

.inst-stat-mini:hover {
    background: rgba(255, 255, 255, 0.05);
    transform: translateY(-3px);
}

.inst-stat-mini i {
    font-size: 1.25rem;
    margin-bottom: 0.5rem;
    display: block;
}

.inst-stat-mini .value {
    font-size: 1.5rem;
    font-weight: 700;
    display: block;
    line-height: 1;
    margin-bottom: 0.25rem;
}

.inst-stat-mini .label {
    font-size: 0.7rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.inst-stat-mini.stat-total i { color: var(--primary-color); }
.inst-stat-mini.stat-total .value { color: var(--primary-color); }

.inst-stat-mini.stat-pending i { color: var(--warning-color); }
.inst-stat-mini.stat-pending .value { color: var(--warning-color); }

.inst-stat-mini.stat-confirmed i { color: var(--info-color); }
.inst-stat-mini.stat-confirmed .value { color: var(--info-color); }

.inst-stat-mini.stat-completed i { color: var(--success-color); }
.inst-stat-mini.stat-completed .value { color: var(--success-color); }

.inst-stat-mini.stat-rejected i { color: var(--error-color); }
.inst-stat-mini.stat-rejected .value { color: var(--error-color); }

.inst-stat-mini.stat-cancelled i { color: #9CA3AF; }
.inst-stat-mini.stat-cancelled .value { color: #9CA3AF; }

/* Filtros */
.filter-section {
    margin-bottom: 1.5rem;
}

.filter-section-title {
    font-size: 0.85rem;
    color: var(--text-secondary);
    font-weight: 600;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.filter-btn {
    padding: 0.6rem 1.2rem;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--glass-border);
    color: var(--text-secondary);
}

.filter-btn:hover {
    background: rgba(255, 255, 255, 0.1);
    color: var(--text-primary);
    transform: translateY(-2px);
}

.filter-btn.active {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
    color: white;
    border-color: transparent;
    box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3);
}

.filter-btn.filter-pending.active {
    background: linear-gradient(135deg, var(--warning-color) 0%, var(--warning-dark) 100%);
}

.filter-btn.filter-confirmed.active {
    background: linear-gradient(135deg, var(--info-color) 0%, #0891B2 100%);
}

.filter-btn.filter-completed.active {
    background: linear-gradient(135deg, var(--success-color) 0%, var(--success-dark) 100%);
}

.filter-btn.filter-rejected.active {
    background: linear-gradient(135deg, var(--error-color) 0%, var(--error-dark) 100%);
}

.filter-btn.filter-cancelled.active {
    background: linear-gradient(135deg, #6B7280 0%, #4B5563 100%);
}

/* Lista de Citas */
.appointments-section-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.appointments-section-title .filter-label {
    font-size: 0.85rem;
    color: var(--text-secondary);
    font-weight: 500;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    background: rgba(255, 255, 255, 0.02);
    border-radius: 16px;
    border: 1px dashed var(--glass-border);
}

.empty-state-icon {
    width: 80px;
    height: 80px;
    background: rgba(107, 114, 128, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
}

.empty-state-icon i {
    font-size: 2.5rem;
    color: var(--text-muted);
}

.empty-state h5 {
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: var(--text-muted);
    margin: 0;
}

/* Tabla de Citas Premium */
.appointments-table-container {
    background: rgba(255, 255, 255, 0.02);
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--glass-border);
}

.appointments-table {
    width: 100%;
    border-collapse: collapse;
}

.appointments-table thead {
    background: rgba(14, 165, 233, 0.1);
}

.appointments-table th {
    padding: 1rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    text-align: left;
    border-bottom: 1px solid var(--glass-border);
}

.appointments-table tbody tr {
    transition: all 0.3s ease;
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
}

.appointments-table tbody tr:hover {
    background: rgba(14, 165, 233, 0.05);
}

.appointments-table td {
    padding: 1rem;
    font-size: 0.9rem;
    color: var(--text-primary);
    vertical-align: middle;
}

.appointment-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.appointment-date i {
    color: var(--primary-color);
}

.appointment-time {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.appointment-time i {
    color: var(--info-color);
}

.patient-info strong {
    display: block;
    color: var(--text-primary);
}

.patient-info small {
    color: var(--text-secondary);
}

.doctor-info strong {
    display: block;
    color: var(--text-primary);
}

.doctor-info small {
    color: var(--text-secondary);
}

.contact-info a {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    color: var(--text-secondary);
    text-decoration: none;
    transition: color 0.3s ease;
    font-size: 0.85rem;
}

.contact-info a:hover {
    color: var(--primary-color);
}

.office-info {
    font-size: 0.85rem;
    color: var(--text-secondary);
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
}

.status-badge.status-pendiente {
    background: rgba(245, 158, 11, 0.2);
    color: var(--warning-color);
}

.status-badge.status-confirmada {
    background: rgba(6, 182, 212, 0.2);
    color: var(--info-color);
}

.status-badge.status-completada {
    background: rgba(16, 185, 129, 0.2);
    color: var(--success-color);
}

.status-badge.status-rechazada {
    background: rgba(239, 68, 68, 0.2);
    color: var(--error-color);
}

.status-badge.status-cancelada {
    background: rgba(107, 114, 128, 0.2);
    color: #9CA3AF;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 0.4rem;
}

.action-btn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.05);
    color: var(--text-secondary);
}

.action-btn:hover {
    transform: translateY(-2px);
}

.action-btn.btn-view {
    border: 1px solid rgba(6, 182, 212, 0.3);
}

.action-btn.btn-view:hover {
    background: rgba(6, 182, 212, 0.2);
    color: var(--info-color);
}

.action-btn.btn-accept {
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.action-btn.btn-accept:hover {
    background: rgba(16, 185, 129, 0.2);
    color: var(--success-color);
}

.action-btn.btn-reject {
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.action-btn.btn-reject:hover {
    background: rgba(239, 68, 68, 0.2);
    color: var(--error-color);
}

.action-btn.btn-complete {
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.action-btn.btn-complete:hover {
    background: rgba(16, 185, 129, 0.2);
    color: var(--success-color);
}

.action-btn.btn-cancel {
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.action-btn.btn-cancel:hover {
    background: rgba(245, 158, 11, 0.2);
    color: var(--warning-color);
}

/* Cards View para Mobile */
.appointments-cards {
    display: none;
}

@media (max-width: 992px) {
    .appointments-table-container {
        display: none;
    }

    .appointments-cards {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
}

.appointment-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    padding: 1.25rem;
    transition: all 0.3s ease;
}

.appointment-card:hover {
    border-color: rgba(14, 165, 233, 0.3);
    transform: translateY(-3px);
}

.appointment-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--glass-border);
}

.appointment-card-date {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.appointment-card-date .date {
    font-size: 1rem;
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.appointment-card-date .time {
    font-size: 0.9rem;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.appointment-card-body {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

@media (max-width: 576px) {
    .appointment-card-body {
        grid-template-columns: 1fr;
    }
}

.appointment-card-field label {
    font-size: 0.7rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: block;
    margin-bottom: 0.25rem;
}

.appointment-card-field .value {
    font-size: 0.9rem;
    color: var(--text-primary);
}

.appointment-card-field .value small {
    display: block;
    color: var(--text-secondary);
    font-size: 0.8rem;
}

.appointment-card-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    padding-top: 1rem;
    border-top: 1px solid var(--glass-border);
}

/* Modales Premium */
.modal-premium .modal-content {
    background: linear-gradient(135deg, rgba(15, 23, 42, 0.98) 0%, rgba(30, 41, 59, 0.98) 100%);
    backdrop-filter: blur(30px);
    border: 1px solid var(--glass-border);
    border-radius: 24px;
    overflow: hidden;
}

.modal-premium .modal-header {
    background: linear-gradient(135deg, rgba(14, 165, 233, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
    border-bottom: 1px solid var(--glass-border);
    padding: 1.5rem;
}

.modal-premium .modal-header.modal-header-danger {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(220, 38, 38, 0.2) 100%);
}

.modal-premium .modal-header.modal-header-success {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.2) 100%);
}

.modal-premium .modal-header.modal-header-warning {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.2) 0%, rgba(217, 119, 6, 0.2) 100%);
}

.modal-premium .modal-title {
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.modal-premium .modal-title i {
    font-size: 1.25rem;
}

.modal-premium .btn-close {
    filter: invert(1);
    opacity: 0.7;
}

.modal-premium .btn-close:hover {
    opacity: 1;
}

.modal-premium .modal-body {
    padding: 1.5rem;
    color: var(--text-primary);
}

.modal-premium .modal-footer {
    border-top: 1px solid var(--glass-border);
    padding: 1.25rem 1.5rem;
    background: rgba(0, 0, 0, 0.2);
}

/* Detail Grid en Modal */
.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
}

@media (max-width: 576px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}

.detail-item {
    background: rgba(255, 255, 255, 0.03);
    border-radius: 12px;
    padding: 1rem;
}

.detail-item.full-width {
    grid-column: span 2;
}

@media (max-width: 576px) {
    .detail-item.full-width {
        grid-column: span 1;
    }
}

.detail-item label {
    font-size: 0.75rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: block;
    margin-bottom: 0.5rem;
}

.detail-item .value {
    font-size: 0.95rem;
    color: var(--text-primary);
}

.detail-item .value a {
    color: var(--primary-light);
    text-decoration: none;
}

.detail-item .value a:hover {
    text-decoration: underline;
}

/* Alert en Modal */
.modal-alert {
    background: rgba(245, 158, 11, 0.15);
    border: 1px solid rgba(245, 158, 11, 0.3);
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.modal-alert i {
    color: var(--warning-color);
    font-size: 1.25rem;
}

.modal-alert-content {
    color: var(--text-primary);
}

.modal-alert-content strong {
    display: block;
}

/* Form en Modal */
.modal-form-group {
    margin-bottom: 1.25rem;
}

.modal-form-group label {
    display: block;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.modal-form-group textarea,
.modal-form-group input {
    width: 100%;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--glass-border);
    border-radius: 12px;
    padding: 0.875rem 1rem;
    color: var(--text-primary);
    font-size: 0.95rem;
    transition: all 0.3s ease;
    resize: vertical;
}

.modal-form-group textarea:focus,
.modal-form-group input:focus {
    outline: none;
    border-color: var(--primary-color);
    background: rgba(14, 165, 233, 0.1);
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
}

.modal-form-group textarea::placeholder,
.modal-form-group input::placeholder {
    color: var(--text-muted);
}

/* Appointment Summary en Modal */
.appointment-summary {
    background: rgba(255, 255, 255, 0.03);
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1.25rem;
}

.appointment-summary-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0;
    color: var(--text-secondary);
}

.appointment-summary-row:not(:last-child) {
    border-bottom: 1px solid var(--glass-border);
}

.appointment-summary-row strong {
    color: var(--text-primary);
    min-width: 80px;
}

/* Botones en Modal */
.modal-btn {
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border: none;
    cursor: pointer;
}

.modal-btn-secondary {
    background: rgba(255, 255, 255, 0.1);
    color: var(--text-secondary);
    border: 1px solid var(--glass-border);
}

.modal-btn-secondary:hover {
    background: rgba(255, 255, 255, 0.15);
    color: var(--text-primary);
}

.modal-btn-danger {
    background: linear-gradient(135deg, var(--error-color) 0%, var(--error-dark) 100%);
    color: white;
}

.modal-btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4);
}

.modal-btn-success {
    background: linear-gradient(135deg, var(--success-color) 0%, var(--success-dark) 100%);
    color: white;
}

.modal-btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
}

.modal-btn-warning {
    background: linear-gradient(135deg, var(--warning-color) 0%, var(--warning-dark) 100%);
    color: white;
}

.modal-btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(245, 158, 11, 0.4);
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .page-header {
        padding: 1.5rem;
    }

    .page-header-content {
        flex-direction: column;
        text-align: center;
    }

    .page-header-text h1 {
        font-size: 1.5rem;
    }

    .institution-header {
        flex-wrap: wrap;
    }

    .institution-badges {
        width: 100%;
        justify-content: flex-start;
        margin-top: 0.75rem;
    }

    .filter-buttons {
        overflow-x: auto;
        padding-bottom: 0.5rem;
        flex-wrap: nowrap;
    }

    .filter-btn {
        white-space: nowrap;
        flex-shrink: 0;
    }
}
</style>

<div class="institutional-agenda-container">
    <!-- Header de la Página -->
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-icon">
                <i class="fas fa-building"></i>
            </div>
            <div class="page-header-text">
                <h1>Agenda Institucional</h1>
                <p>Administra las citas de todas las instituciones donde eres profesional principal</p>
            </div>
        </div>
    </div>

    <?php if ($mensaje): ?>
    <div class="premium-alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
        <div class="premium-alert-icon">
            <i class="fas fa-<?php echo $tipoMensaje === 'success' ? 'check' : ($tipoMensaje === 'danger' ? 'times' : 'info'); ?>"></i>
        </div>
        <div class="premium-alert-content">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
    <?php endif; ?>

    <!-- Estadísticas Globales -->
    <div class="global-stats-grid">
        <div class="global-stat-card stat-total">
            <div class="global-stat-icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="global-stat-value"><?php echo $totalGlobalCitas; ?></div>
            <div class="global-stat-label">Total</div>
        </div>
        <div class="global-stat-card stat-pending">
            <div class="global-stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="global-stat-value"><?php echo $totalGlobalPendientes; ?></div>
            <div class="global-stat-label">Pendientes</div>
        </div>
        <div class="global-stat-card stat-confirmed">
            <div class="global-stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="global-stat-value"><?php echo $totalGlobalConfirmadas; ?></div>
            <div class="global-stat-label">Confirmadas</div>
        </div>
        <div class="global-stat-card stat-completed">
            <div class="global-stat-icon">
                <i class="fas fa-check-double"></i>
            </div>
            <div class="global-stat-value"><?php echo $totalGlobalCompletadas; ?></div>
            <div class="global-stat-label">Completadas</div>
        </div>
        <div class="global-stat-card stat-rejected">
            <div class="global-stat-icon">
                <i class="fas fa-ban"></i>
            </div>
            <div class="global-stat-value"><?php echo $totalGlobalRechazadas; ?></div>
            <div class="global-stat-label">Rechazadas</div>
        </div>
        <div class="global-stat-card stat-cancelled">
            <div class="global-stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="global-stat-value"><?php echo $totalGlobalCanceladas; ?></div>
            <div class="global-stat-label">Canceladas</div>
        </div>
    </div>

    <!-- Accordion de Instituciones -->
    <div class="institutions-accordion">
        <?php foreach ($institucionesPrincipales as $index => $institucion):
            // Obtener médicos de esta institución
            $medicosIds = obtenerMedicosDeInstitucion($db, $institucion['id']);

            // Obtener estadísticas
            $estadisticas = obtenerEstadisticasInstitucion($db, $medicosIds);
            $totalCitas = array_sum($estadisticas);

            // Verificar si hay filtro activo para esta institución
            $filtroEstadoCheck = $_GET['estado_' . $institucion['id']] ?? '';
            $shouldExpand = !empty($filtroEstadoCheck) || ($index === 0 && empty($_GET));

            // Obtener filtro de estado para esta institución
            $filtroEstado = $_GET['estado_' . $institucion['id']] ?? 'todas';

            // Obtener citas
            $citas = obtenerCitasInstitucion($db, $medicosIds, $filtroEstado);
        ?>
        <div class="institution-card" data-institution="<?php echo $institucion['id']; ?>">
            <!-- Header del Accordion -->
            <div class="institution-header <?php echo $shouldExpand ? 'active' : ''; ?>" onclick="toggleInstitution(<?php echo $institucion['id']; ?>)">
                <?php if (!empty($institucion['logo'])): ?>
                <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>"
                     class="institution-logo"
                     alt="Logo de <?php echo htmlspecialchars($institucion['nombre']); ?>">
                <?php else: ?>
                <div class="institution-logo-placeholder">
                    <i class="fas fa-hospital"></i>
                </div>
                <?php endif; ?>

                <div class="institution-info">
                    <h3 class="institution-name"><?php echo htmlspecialchars($institucion['nombre']); ?></h3>
                    <span class="institution-type">
                        <i class="fas fa-building"></i>
                        <?php echo htmlspecialchars($institucion['tipo']); ?>
                    </span>
                </div>

                <div class="institution-badges">
                    <span class="inst-badge badge-total">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo $totalCitas; ?> Total
                    </span>
                    <?php if ($estadisticas['pendientes'] > 0): ?>
                    <span class="inst-badge badge-pending">
                        <i class="fas fa-clock"></i>
                        <?php echo $estadisticas['pendientes']; ?> Pendientes
                    </span>
                    <?php endif; ?>
                    <?php if ($estadisticas['confirmadas'] > 0): ?>
                    <span class="inst-badge badge-confirmed">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $estadisticas['confirmadas']; ?> Confirmadas
                    </span>
                    <?php endif; ?>
                </div>

                <div class="accordion-toggle">
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>

            <!-- Body del Accordion -->
            <div class="institution-body <?php echo $shouldExpand ? 'show' : ''; ?>" id="institution-body-<?php echo $institucion['id']; ?>">

                <!-- Stats Mini Grid -->
                <div class="inst-stats-grid">
                    <div class="inst-stat-mini stat-total">
                        <i class="fas fa-calendar-alt"></i>
                        <span class="value"><?php echo $totalCitas; ?></span>
                        <span class="label">Total</span>
                    </div>
                    <div class="inst-stat-mini stat-pending">
                        <i class="fas fa-clock"></i>
                        <span class="value"><?php echo $estadisticas['pendientes']; ?></span>
                        <span class="label">Pendientes</span>
                    </div>
                    <div class="inst-stat-mini stat-confirmed">
                        <i class="fas fa-check-circle"></i>
                        <span class="value"><?php echo $estadisticas['confirmadas']; ?></span>
                        <span class="label">Confirmadas</span>
                    </div>
                    <div class="inst-stat-mini stat-completed">
                        <i class="fas fa-check-double"></i>
                        <span class="value"><?php echo $estadisticas['completadas']; ?></span>
                        <span class="label">Completadas</span>
                    </div>
                    <div class="inst-stat-mini stat-rejected">
                        <i class="fas fa-ban"></i>
                        <span class="value"><?php echo $estadisticas['rechazadas']; ?></span>
                        <span class="label">Rechazadas</span>
                    </div>
                    <div class="inst-stat-mini stat-cancelled">
                        <i class="fas fa-times-circle"></i>
                        <span class="value"><?php echo $estadisticas['canceladas']; ?></span>
                        <span class="label">Canceladas</span>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="filter-section">
                    <div class="filter-section-title">
                        <i class="fas fa-filter"></i>
                        Filtrar por Estado
                    </div>
                    <div class="filter-buttons">
                        <a href="?section=agenda-institucional&estado_<?php echo $institucion['id']; ?>=todas"
                           class="filter-btn <?php echo $filtroEstado === 'todas' ? 'active' : ''; ?>">
                            <i class="fas fa-list"></i>
                            Todas
                        </a>
                        <a href="?section=agenda-institucional&estado_<?php echo $institucion['id']; ?>=pendiente"
                           class="filter-btn filter-pending <?php echo $filtroEstado === 'pendiente' ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i>
                            Pendientes
                        </a>
                        <a href="?section=agenda-institucional&estado_<?php echo $institucion['id']; ?>=confirmada"
                           class="filter-btn filter-confirmed <?php echo $filtroEstado === 'confirmada' ? 'active' : ''; ?>">
                            <i class="fas fa-check-circle"></i>
                            Confirmadas
                        </a>
                        <a href="?section=agenda-institucional&estado_<?php echo $institucion['id']; ?>=completada"
                           class="filter-btn filter-completed <?php echo $filtroEstado === 'completada' ? 'active' : ''; ?>">
                            <i class="fas fa-check-double"></i>
                            Completadas
                        </a>
                        <a href="?section=agenda-institucional&estado_<?php echo $institucion['id']; ?>=rechazada"
                           class="filter-btn filter-rejected <?php echo $filtroEstado === 'rechazada' ? 'active' : ''; ?>">
                            <i class="fas fa-ban"></i>
                            Rechazadas
                        </a>
                        <a href="?section=agenda-institucional&estado_<?php echo $institucion['id']; ?>=cancelada"
                           class="filter-btn filter-cancelled <?php echo $filtroEstado === 'cancelada' ? 'active' : ''; ?>">
                            <i class="fas fa-times-circle"></i>
                            Canceladas
                        </a>
                    </div>
                </div>

                <!-- Lista de Citas -->
                <div class="appointments-section-title">
                    <i class="fas fa-calendar-check"></i>
                    Citas
                    <?php if ($filtroEstado !== 'todas'): ?>
                    <span class="filter-label">- <?php echo ucfirst($filtroEstado); ?>s</span>
                    <?php endif; ?>
                </div>

                <?php if (empty($citas)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <h5>No hay citas <?php echo $filtroEstado !== 'todas' ? $filtroEstado . 's' : ''; ?></h5>
                    <p>Las solicitudes de cita aparecerán aquí</p>
                </div>
                <?php else: ?>

                <!-- Vista de Tabla (Desktop) -->
                <div class="appointments-table-container">
                    <table class="appointments-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Paciente</th>
                                <th>Médico</th>
                                <th>Contacto</th>
                                <th>Consultorio</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $cita):
                                // Agregar al array global para renderizar modales después
                                $todasLasCitas[] = $cita;
                            ?>
                            <tr>
                                <td>
                                    <div class="appointment-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="appointment-time">
                                        <i class="fas fa-clock"></i>
                                        <?php echo substr($cita['hora_inicio'], 0, 5); ?> - <?php echo substr($cita['hora_fin'], 0, 5); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="patient-info">
                                        <strong><?php echo htmlspecialchars($cita['paciente_nombre']); ?></strong>
                                        <?php if (!empty($cita['tipo_consulta'])): ?>
                                        <small><?php echo htmlspecialchars($cita['tipo_consulta']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="doctor-info">
                                        <?php if (!empty($cita['medico_nombre'])): ?>
                                        <strong><?php echo htmlspecialchars($cita['medico_nombre'] . ' ' . $cita['medico_apellido']); ?></strong>
                                        <?php if (!empty($cita['especialidad_nombre'])): ?>
                                        <small><?php echo htmlspecialchars(($cita['especialidad_prefijo'] ?? '') . ' ' . $cita['especialidad_nombre']); ?></small>
                                        <?php endif; ?>
                                        <?php else: ?>
                                        <small style="color: var(--text-muted);">No especificado</small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <?php if (!empty($cita['paciente_telefono'])): ?>
                                        <a href="tel:<?php echo $cita['paciente_telefono']; ?>">
                                            <i class="fas fa-phone"></i>
                                            <?php echo htmlspecialchars($cita['paciente_telefono']); ?>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (!empty($cita['paciente_email'])): ?>
                                        <a href="mailto:<?php echo $cita['paciente_email']; ?>">
                                            <i class="fas fa-envelope"></i>
                                            <?php echo htmlspecialchars($cita['paciente_email']); ?>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="office-info">
                                        <?php if ($cita['nombre_consultorio']): ?>
                                        <?php echo htmlspecialchars($cita['nombre_consultorio']); ?>
                                        <?php else: ?>
                                        <span style="color: var(--text-muted);">No especificado</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $cita['estado']; ?>">
                                        <i class="fas fa-<?php echo getEstadoIconInst($cita['estado']); ?>"></i>
                                        <?php echo ucfirst($cita['estado']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="action-btn btn-view"
                                                data-bs-toggle="modal"
                                                data-bs-target="#detalleModalInst<?php echo $cita['id']; ?>"
                                                title="Ver detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>

                                        <?php if ($cita['estado'] === 'pendiente'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="aceptar">
                                            <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                            <input type="hidden" name="filtro_estado" value="<?php echo $filtroEstado; ?>">
                                            <input type="hidden" name="from_section" value="agenda-institucional">
                                            <button type="submit" class="action-btn btn-accept"
                                                    onclick="return confirm('¿Confirmar esta cita?')"
                                                    title="Aceptar">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="action-btn btn-reject"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rechazarModalInst<?php echo $cita['id']; ?>"
                                                title="Rechazar">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>

                                        <?php if ($cita['estado'] === 'confirmada'): ?>
                                        <button type="button" class="action-btn btn-complete"
                                                data-bs-toggle="modal"
                                                data-bs-target="#completarModalInst<?php echo $cita['id']; ?>"
                                                title="Completar">
                                            <i class="fas fa-check-double"></i>
                                        </button>
                                        <button type="button" class="action-btn btn-cancel"
                                                data-bs-toggle="modal"
                                                data-bs-target="#cancelarModalInst<?php echo $cita['id']; ?>"
                                                title="Cancelar">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Vista de Cards (Mobile) -->
                <div class="appointments-cards">
                    <?php foreach ($citas as $cita): ?>
                    <div class="appointment-card">
                        <div class="appointment-card-header">
                            <div class="appointment-card-date">
                                <span class="date">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?>
                                </span>
                                <span class="time">
                                    <i class="fas fa-clock"></i>
                                    <?php echo substr($cita['hora_inicio'], 0, 5); ?> - <?php echo substr($cita['hora_fin'], 0, 5); ?>
                                </span>
                            </div>
                            <span class="status-badge status-<?php echo $cita['estado']; ?>">
                                <i class="fas fa-<?php echo getEstadoIconInst($cita['estado']); ?>"></i>
                                <?php echo ucfirst($cita['estado']); ?>
                            </span>
                        </div>
                        <div class="appointment-card-body">
                            <div class="appointment-card-field">
                                <label>Paciente</label>
                                <div class="value">
                                    <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                                    <?php if (!empty($cita['tipo_consulta'])): ?>
                                    <small><?php echo htmlspecialchars($cita['tipo_consulta']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="appointment-card-field">
                                <label>Médico</label>
                                <div class="value">
                                    <?php if (!empty($cita['medico_nombre'])): ?>
                                    <?php echo htmlspecialchars($cita['medico_nombre'] . ' ' . $cita['medico_apellido']); ?>
                                    <?php else: ?>
                                    <span style="color: var(--text-muted);">No especificado</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="appointment-card-field">
                                <label>Contacto</label>
                                <div class="value">
                                    <?php if (!empty($cita['paciente_telefono'])): ?>
                                    <a href="tel:<?php echo $cita['paciente_telefono']; ?>" style="color: var(--primary-light);">
                                        <?php echo htmlspecialchars($cita['paciente_telefono']); ?>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="appointment-card-field">
                                <label>Consultorio</label>
                                <div class="value">
                                    <?php echo $cita['nombre_consultorio'] ? htmlspecialchars($cita['nombre_consultorio']) : '<span style="color: var(--text-muted);">No especificado</span>'; ?>
                                </div>
                            </div>
                        </div>
                        <div class="appointment-card-footer">
                            <button type="button" class="action-btn btn-view"
                                    data-bs-toggle="modal"
                                    data-bs-target="#detalleModalInst<?php echo $cita['id']; ?>">
                                <i class="fas fa-eye"></i>
                            </button>

                            <?php if ($cita['estado'] === 'pendiente'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="aceptar">
                                <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                <input type="hidden" name="filtro_estado" value="<?php echo $filtroEstado; ?>">
                                <input type="hidden" name="from_section" value="agenda-institucional">
                                <button type="submit" class="action-btn btn-accept"
                                        onclick="return confirm('¿Confirmar esta cita?')">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
                            <button type="button" class="action-btn btn-reject"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rechazarModalInst<?php echo $cita['id']; ?>">
                                <i class="fas fa-times"></i>
                            </button>
                            <?php endif; ?>

                            <?php if ($cita['estado'] === 'confirmada'): ?>
                            <button type="button" class="action-btn btn-complete"
                                    data-bs-toggle="modal"
                                    data-bs-target="#completarModalInst<?php echo $cita['id']; ?>">
                                <i class="fas fa-check-double"></i>
                            </button>
                            <button type="button" class="action-btn btn-cancel"
                                    data-bs-toggle="modal"
                                    data-bs-target="#cancelarModalInst<?php echo $cita['id']; ?>">
                                <i class="fas fa-ban"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php endif; ?>

            </div><!-- /institution-body -->
        </div><!-- /institution-card -->
        <?php endforeach; ?>
    </div><!-- /institutions-accordion -->
</div><!-- /institutional-agenda-container -->

<!-- ==================== MODALES FUERA DEL ACCORDION ==================== -->
<?php foreach ($todasLasCitas as $cita): ?>

    <!-- Modal de Detalles -->
    <div class="modal fade modal-premium" id="detalleModalInst<?php echo $cita['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle"></i>
                        Detalles de la Cita
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Fecha</label>
                            <div class="value">
                                <i class="fas fa-calendar me-2" style="color: var(--primary-color);"></i>
                                <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?>
                            </div>
                        </div>
                        <div class="detail-item">
                            <label>Hora</label>
                            <div class="value">
                                <i class="fas fa-clock me-2" style="color: var(--info-color);"></i>
                                <?php echo substr($cita['hora_inicio'], 0, 5); ?> - <?php echo substr($cita['hora_fin'], 0, 5); ?>
                            </div>
                        </div>
                        <div class="detail-item">
                            <label>Estado</label>
                            <div class="value">
                                <span class="status-badge status-<?php echo $cita['estado']; ?>">
                                    <i class="fas fa-<?php echo getEstadoIconInst($cita['estado']); ?>"></i>
                                    <?php echo ucfirst($cita['estado']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <label>Paciente</label>
                            <div class="value"><?php echo htmlspecialchars($cita['paciente_nombre']); ?></div>
                        </div>
                        <div class="detail-item">
                            <label>Teléfono</label>
                            <div class="value">
                                <a href="tel:<?php echo $cita['paciente_telefono']; ?>">
                                    <?php echo htmlspecialchars($cita['paciente_telefono']); ?>
                                </a>
                            </div>
                        </div>
                        <div class="detail-item">
                            <label>Email</label>
                            <div class="value">
                                <a href="mailto:<?php echo $cita['paciente_email']; ?>">
                                    <?php echo htmlspecialchars($cita['paciente_email']); ?>
                                </a>
                            </div>
                        </div>
                        <div class="detail-item">
                            <label>Tipo de Consulta</label>
                            <div class="value"><?php echo htmlspecialchars($cita['tipo_consulta'] ?? 'No especificado'); ?></div>
                        </div>
                        <?php if ($cita['nombre_consultorio']): ?>
                        <div class="detail-item full-width">
                            <label>Consultorio</label>
                            <div class="value">
                                <?php echo htmlspecialchars($cita['nombre_consultorio']); ?>
                                <?php if ($cita['direccion']): ?>
                                <br><small style="color: var(--text-secondary);"><?php echo htmlspecialchars($cita['direccion']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($cita['motivo_consulta'])): ?>
                        <div class="detail-item full-width">
                            <label>Motivo de la Consulta</label>
                            <div class="value"><?php echo nl2br(htmlspecialchars($cita['motivo_consulta'])); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($cita['notas_consulta'])): ?>
                        <div class="detail-item full-width">
                            <label>Notas de la Consulta</label>
                            <div class="value"><?php echo nl2br(htmlspecialchars($cita['notas_consulta'])); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($cita['motivo_cancelacion'])): ?>
                        <div class="detail-item full-width">
                            <label>Motivo de Cancelación/Rechazo</label>
                            <div class="value" style="background: rgba(245, 158, 11, 0.1); padding: 1rem; border-radius: 8px; border-left: 3px solid var(--warning-color);">
                                <?php echo nl2br(htmlspecialchars($cita['motivo_cancelacion'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="detail-item">
                            <label>Creada</label>
                            <div class="value" style="font-size: 0.85rem; color: var(--text-secondary);">
                                <?php echo date('d/m/Y H:i', strtotime($cita['created_at'])); ?>
                            </div>
                        </div>
                        <div class="detail-item">
                            <label>Última Actualización</label>
                            <div class="value" style="font-size: 0.85rem; color: var(--text-secondary);">
                                <?php echo date('d/m/Y H:i', strtotime($cita['updated_at'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="modal-btn modal-btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i>
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Rechazar -->
    <?php if ($cita['estado'] === 'pendiente'): ?>
    <div class="modal fade modal-premium" id="rechazarModalInst<?php echo $cita['id']; ?>" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="rechazar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    <input type="hidden" name="filtro_estado" value="<?php echo isset($filtroEstado) ? $filtroEstado : 'todas'; ?>">
                    <input type="hidden" name="from_section" value="agenda-institucional">
                    <div class="modal-header modal-header-danger">
                        <h5 class="modal-title">
                            <i class="fas fa-times-circle"></i>
                            Rechazar Cita
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="modal-alert">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div class="modal-alert-content">
                                <strong>¿Estás seguro de rechazar esta cita?</strong>
                                Esta acción notificará al paciente.
                            </div>
                        </div>
                        <div class="appointment-summary">
                            <div class="appointment-summary-row">
                                <strong>Paciente:</strong>
                                <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                            </div>
                            <div class="appointment-summary-row">
                                <strong>Fecha:</strong>
                                <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?>
                            </div>
                            <div class="appointment-summary-row">
                                <strong>Hora:</strong>
                                <?php echo substr($cita['hora_inicio'], 0, 5); ?> - <?php echo substr($cita['hora_fin'], 0, 5); ?>
                            </div>
                        </div>
                        <div class="modal-form-group">
                            <label>Motivo del rechazo *</label>
                            <textarea name="motivo_rechazo" rows="3"
                                      placeholder="Explica brevemente el motivo del rechazo..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="modal-btn modal-btn-secondary" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit" class="modal-btn modal-btn-danger">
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
    <div class="modal fade modal-premium" id="completarModalInst<?php echo $cita['id']; ?>" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="completar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    <input type="hidden" name="filtro_estado" value="<?php echo isset($filtroEstado) ? $filtroEstado : 'todas'; ?>">
                    <input type="hidden" name="from_section" value="agenda-institucional">
                    <div class="modal-header modal-header-success">
                        <h5 class="modal-title">
                            <i class="fas fa-check-double"></i>
                            Completar Cita
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
                            Marca esta cita como completada y agrega notas opcionales sobre la consulta.
                        </p>
                        <div class="appointment-summary">
                            <div class="appointment-summary-row">
                                <strong>Paciente:</strong>
                                <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                            </div>
                            <div class="appointment-summary-row">
                                <strong>Fecha:</strong>
                                <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?>
                            </div>
                        </div>
                        <div class="modal-form-group">
                            <label>Notas de la consulta (opcional)</label>
                            <textarea name="notas_consulta" rows="4"
                                      placeholder="Diagnóstico, tratamiento, observaciones..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="modal-btn modal-btn-secondary" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit" class="modal-btn modal-btn-success">
                            <i class="fas fa-check"></i>
                            Completar Cita
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Cancelar -->
    <div class="modal fade modal-premium" id="cancelarModalInst<?php echo $cita['id']; ?>" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="cancelar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    <input type="hidden" name="filtro_estado" value="<?php echo isset($filtroEstado) ? $filtroEstado : 'todas'; ?>">
                    <input type="hidden" name="from_section" value="agenda-institucional">
                    <div class="modal-header modal-header-warning">
                        <h5 class="modal-title">
                            <i class="fas fa-ban"></i>
                            Cancelar Cita
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="modal-alert">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div class="modal-alert-content">
                                <strong>¿Estás seguro de cancelar esta cita?</strong>
                                El paciente será notificado de la cancelación.
                            </div>
                        </div>
                        <div class="appointment-summary">
                            <div class="appointment-summary-row">
                                <strong>Paciente:</strong>
                                <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                            </div>
                            <div class="appointment-summary-row">
                                <strong>Fecha:</strong>
                                <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?>
                            </div>
                            <div class="appointment-summary-row">
                                <strong>Hora:</strong>
                                <?php echo substr($cita['hora_inicio'], 0, 5); ?> - <?php echo substr($cita['hora_fin'], 0, 5); ?>
                            </div>
                        </div>
                        <div class="modal-form-group">
                            <label>Motivo de la cancelación *</label>
                            <textarea name="motivo_cancelacion" rows="3"
                                      placeholder="Explica brevemente el motivo de la cancelación..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="modal-btn modal-btn-secondary" data-bs-dismiss="modal">
                            Cerrar
                        </button>
                        <button type="submit" class="modal-btn modal-btn-warning">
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
<!-- ==================== FIN MODALES ==================== -->

<script>
// ============================================
// AGENDA INSTITUCIONAL - JAVASCRIPT PREMIUM
// ============================================

(function() {
    'use strict';

    let modalAbierto = false;
    let procesandoSubmit = false;

    // Toggle Accordion
    window.toggleInstitution = function(institutionId) {
        const header = document.querySelector(`.institution-card[data-institution="${institutionId}"] .institution-header`);
        const body = document.getElementById(`institution-body-${institutionId}`);

        if (!header || !body) return;

        const isOpen = body.classList.contains('show');

        // Cerrar todos los demás
        document.querySelectorAll('.institution-body.show').forEach(openBody => {
            if (openBody.id !== `institution-body-${institutionId}`) {
                openBody.classList.remove('show');
                const openHeader = openBody.closest('.institution-card').querySelector('.institution-header');
                if (openHeader) openHeader.classList.remove('active');
            }
        });

        // Toggle el actual
        if (isOpen) {
            body.classList.remove('show');
            header.classList.remove('active');
        } else {
            body.classList.add('show');
            header.classList.add('active');
        }
    };

    document.addEventListener('DOMContentLoaded', function() {

        // Animación de entrada escalonada para stats
        const statCards = document.querySelectorAll('.global-stat-card');
        statCards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });

        // Gestión de Modales
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('show.bs.modal', function(e) {
                if (modalAbierto && !procesandoSubmit) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
                modalAbierto = true;
            });

            modal.addEventListener('hide.bs.modal', function(e) {
                if (!procesandoSubmit) {
                    modalAbierto = false;
                }
            });

            modal.addEventListener('shown.bs.modal', function(e) {
                const textarea = modal.querySelector('textarea');
                if (textarea) {
                    setTimeout(() => textarea.focus(), 100);
                }
            });
        });

        // Validación y prevención de submit múltiple
        document.querySelectorAll('form[method="POST"]').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (procesandoSubmit) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }

                const action = form.querySelector('input[name="action"]')?.value;

                // Validar campos requeridos
                if (action === 'rechazar') {
                    const motivo = form.querySelector('textarea[name="motivo_rechazo"]');
                    if (!motivo || motivo.value.trim() === '') {
                        e.preventDefault();
                        showToast('Por favor, ingresa el motivo del rechazo', 'warning');
                        motivo?.focus();
                        return false;
                    }
                }

                if (action === 'cancelar') {
                    const motivo = form.querySelector('textarea[name="motivo_cancelacion"]');
                    if (!motivo || motivo.value.trim() === '') {
                        e.preventDefault();
                        showToast('Por favor, ingresa el motivo de la cancelación', 'warning');
                        motivo?.focus();
                        return false;
                    }
                }

                // Marcar como procesando
                procesandoSubmit = true;

                // Deshabilitar botón y mostrar spinner
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando...';
                }

                // Deshabilitar botones de cerrar modal
                const closeButtons = form.closest('.modal')?.querySelectorAll('[data-bs-dismiss="modal"]');
                closeButtons?.forEach(btn => btn.disabled = true);
            });
        });

        // Hover effects para las cards de institución
        document.querySelectorAll('.institution-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Click en stat cards para filtrar
        document.querySelectorAll('.global-stat-card').forEach(card => {
            card.addEventListener('click', function() {
                // Animación de click
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });

    });

    // Función para mostrar toast
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `premium-toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 9999;
            animation: slideInRight 0.3s ease;
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.animation = 'fadeOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

})();
</script>
