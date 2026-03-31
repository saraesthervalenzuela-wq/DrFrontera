<?php
/**
 * Vista Previa del Perfil - Premium Design
 * Muestra cómo se ve el perfil público del usuario con diseño inmersivo
 */

// Este archivo es incluido desde mi-perfil.php, las variables ya están disponibles
// $db, $currentUser, $medicoData ya están definidas

// Si es médico, obtener su perfil completo
$perfilMedico = null;
if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    $perfilMedico = $db->selectOne(
        "SELECT mp.*, m.id as medico_id, e.nombre as especialidad_nombre
         FROM medicos m
         LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
         LEFT JOIN especialidades e ON mp.especialidad_id = e.id
         WHERE m.usuario_id = ?",
        [$currentUser['id']]
    );
}

// Estadísticas del médico
$stats = null;
if ($perfilMedico) {
    $stats = [
        'visitas' => $perfilMedico['visitas_perfil'] ?? 0,
        'citas_pendientes' => $db->selectOne(
            "SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'pendiente'",
            [$perfilMedico['medico_id']]
        )['total'] ?? 0,
        'citas_completadas' => $db->selectOne(
            "SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'completada'",
            [$perfilMedico['medico_id']]
        )['total'] ?? 0,
        'citas_mes' => $db->selectOne(
            "SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND MONTH(fecha_cita) = MONTH(CURRENT_DATE()) AND YEAR(fecha_cita) = YEAR(CURRENT_DATE())",
            [$perfilMedico['medico_id']]
        )['total'] ?? 0,
        'pacientes_totales' => $db->selectOne(
            "SELECT COUNT(*) as total FROM pacientes WHERE medico_id = ?",
            [$perfilMedico['medico_id']]
        )['total'] ?? 0
    ];
}
?>

<style>
/* ========================================
   Vista Previa - Premium Content Styles
======================================== */

/* Layout Grid Premium */
.preview-layout {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 28px;
}

@media (max-width: 1200px) {
    .preview-layout {
        grid-template-columns: 1fr;
    }
}

/* Hero Profile Card */
.hero-profile-card {
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.08) 0%,
        rgba(139, 92, 246, 0.05) 50%,
        rgba(16, 185, 129, 0.03) 100%);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 24px;
    overflow: hidden;
    position: relative;
}

.hero-profile-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 180px;
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.2) 0%,
        rgba(139, 92, 246, 0.15) 100%);
    z-index: 0;
}

.hero-profile-card::after {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(14, 165, 233, 0.1) 0%, transparent 70%);
    z-index: 0;
}

.hero-content {
    position: relative;
    z-index: 1;
    padding: 32px;
}

/* Profile Header Section */
.profile-header-section {
    display: flex;
    align-items: flex-end;
    gap: 28px;
    margin-bottom: 32px;
    padding-top: 80px;
}

@media (max-width: 768px) {
    .profile-header-section {
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding-top: 40px;
    }
}

/* Avatar Premium */
.avatar-premium-wrapper {
    position: relative;
    flex-shrink: 0;
}

.avatar-premium {
    width: 140px;
    height: 140px;
    border-radius: 28px;
    border: 4px solid rgba(255, 255, 255, 0.1);
    object-fit: cover;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    box-shadow:
        0 20px 40px rgba(0, 0, 0, 0.3),
        0 0 0 1px rgba(255, 255, 255, 0.1);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.avatar-premium:hover {
    transform: translateY(-5px) scale(1.02);
    box-shadow:
        0 30px 60px rgba(0, 0, 0, 0.4),
        0 0 40px rgba(14, 165, 233, 0.2);
}

.avatar-placeholder-premium {
    width: 140px;
    height: 140px;
    border-radius: 28px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3.5rem;
    color: white;
    box-shadow: 0 20px 40px rgba(14, 165, 233, 0.3);
    position: relative;
    overflow: hidden;
}

.avatar-placeholder-premium::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255,255,255,0.15), transparent);
    animation: avatarShimmer 3s infinite;
}

@keyframes avatarShimmer {
    0% { transform: translateX(-100%) rotate(45deg); }
    100% { transform: translateX(100%) rotate(45deg); }
}

.verification-badge {
    position: absolute;
    bottom: -8px;
    right: -8px;
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, var(--success), #059669);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
    border: 4px solid #0a0f1a;
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
    animation: verifiedPulse 2s infinite;
}

@keyframes verifiedPulse {
    0%, 100% { box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4); }
    50% { box-shadow: 0 8px 30px rgba(16, 185, 129, 0.6); }
}

/* Profile Info */
.profile-info-section {
    flex: 1;
}

.profile-name {
    font-size: 2rem;
    font-weight: 800;
    color: white;
    margin-bottom: 8px;
    letter-spacing: -0.02em;
    line-height: 1.2;
}

.profile-specialty {
    font-size: 1.1rem;
    color: var(--primary-light);
    font-weight: 600;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

@media (max-width: 768px) {
    .profile-specialty {
        justify-content: center;
    }
}

.profile-specialty i {
    color: var(--accent);
}

/* Contact Pills */
.contact-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}

@media (max-width: 768px) {
    .contact-pills {
        justify-content: center;
    }
}

.contact-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 50px;
    color: var(--gray-300);
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.contact-pill:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: var(--primary);
    color: white;
    transform: translateY(-2px);
}

.contact-pill i {
    color: var(--primary);
    font-size: 0.9rem;
}

/* Status Badges Row */
.status-badges-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

@media (max-width: 768px) {
    .status-badges-row {
        justify-content: center;
    }
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.status-badge.role-admin {
    background: rgba(239, 68, 68, 0.15);
    color: #FCA5A5;
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.status-badge.role-medico {
    background: rgba(16, 185, 129, 0.15);
    color: #6EE7B7;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.status-badge.role-paciente {
    background: rgba(14, 165, 233, 0.15);
    color: #7DD3FC;
    border: 1px solid rgba(14, 165, 233, 0.3);
}

.status-badge.role-veterinario {
    background: rgba(245, 158, 11, 0.15);
    color: #FCD34D;
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.status-badge.verified {
    background: rgba(16, 185, 129, 0.15);
    color: #6EE7B7;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.status-badge.active {
    background: rgba(14, 165, 233, 0.15);
    color: #7DD3FC;
    border: 1px solid rgba(14, 165, 233, 0.3);
}

/* Info Banner */
.info-banner {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px 24px;
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.1) 0%,
        rgba(139, 92, 246, 0.05) 100%);
    border: 1px solid rgba(14, 165, 233, 0.2);
    border-radius: 16px;
    margin-bottom: 28px;
}

.info-banner i {
    font-size: 1.5rem;
    color: var(--primary);
}

.info-banner-content {
    flex: 1;
}

.info-banner-content strong {
    color: white;
    display: block;
    margin-bottom: 4px;
}

.info-banner-content span {
    color: var(--gray-400);
    font-size: 0.875rem;
}

.info-banner-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    text-decoration: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.3s ease;
    box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
}

.info-banner-link:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(14, 165, 233, 0.4);
}

/* Stats Grid */
.stats-grid-inline {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

@media (max-width: 900px) {
    .stats-grid-inline {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .stats-grid-inline {
        grid-template-columns: 1fr;
    }
}

.stat-item-inline {
    text-align: center;
    padding: 20px 16px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 16px;
    transition: all 0.3s ease;
}

.stat-item-inline:hover {
    background: rgba(255, 255, 255, 0.06);
    border-color: var(--primary);
    transform: translateY(-4px);
}

.stat-value {
    font-size: 2rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 4px;
}

.stat-label {
    font-size: 0.75rem;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-weight: 600;
}

/* Medical Profile Section */
.medical-profile-section {
    margin-top: 28px;
}

.section-divider {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}

.section-divider-line {
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
}

.section-divider-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 0.1em;
}

.section-divider-title i {
    color: var(--accent);
}

/* Medical Info Grid */
.medical-info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

@media (max-width: 768px) {
    .medical-info-grid {
        grid-template-columns: 1fr;
    }
}

.medical-info-item {
    padding: 20px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 16px;
    transition: all 0.3s ease;
}

.medical-info-item:hover {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.1);
}

.medical-info-label {
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--gray-500);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.medical-info-label i {
    color: var(--primary);
}

.medical-info-value {
    font-size: 1rem;
    color: white;
    font-weight: 500;
}

.medical-info-value.highlight {
    color: var(--primary-light);
    font-weight: 600;
}

/* Biography Box */
.biography-box {
    grid-column: 1 / -1;
    padding: 24px;
    background: linear-gradient(135deg,
        rgba(139, 92, 246, 0.08) 0%,
        rgba(14, 165, 233, 0.05) 100%);
    border: 1px solid rgba(139, 92, 246, 0.2);
    border-radius: 20px;
}

.biography-box .medical-info-value {
    line-height: 1.7;
    color: var(--gray-300);
}

/* Verification Alert */
.verification-alert {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    border-radius: 16px;
    margin-top: 24px;
}

.verification-alert.success {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.verification-alert.warning {
    background: rgba(245, 158, 11, 0.1);
    border: 1px solid rgba(245, 158, 11, 0.25);
}

.verification-alert i {
    font-size: 1.5rem;
}

.verification-alert.success i {
    color: var(--success);
}

.verification-alert.warning i {
    color: var(--warning);
}

.verification-alert-content strong {
    display: block;
    margin-bottom: 4px;
}

.verification-alert.success .verification-alert-content strong {
    color: #6EE7B7;
}

.verification-alert.warning .verification-alert-content strong {
    color: #FCD34D;
}

.verification-alert-content span {
    font-size: 0.875rem;
    color: var(--gray-400);
}

/* Sidebar Cards */
.sidebar-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

/* Quick Actions Card */
.quick-actions-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    overflow: hidden;
}

.card-header-mini {
    padding: 20px 24px;
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.1) 0%,
        rgba(139, 92, 246, 0.05) 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 12px;
}

.card-header-mini h3 {
    font-size: 1rem;
    font-weight: 700;
    color: white;
}

.card-header-mini i {
    color: var(--primary);
}

.card-body-mini {
    padding: 20px;
}

/* Action Buttons Grid */
.action-buttons-grid {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.action-btn {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    color: var(--gray-300);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.action-btn::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 4px;
    background: var(--primary);
    transform: scaleY(0);
    transition: transform 0.3s ease;
}

.action-btn:hover {
    background: rgba(255, 255, 255, 0.06);
    border-color: var(--primary);
    color: white;
    transform: translateX(4px);
}

.action-btn:hover::before {
    transform: scaleY(1);
}

.action-btn i {
    width: 20px;
    color: var(--primary);
    transition: transform 0.3s ease;
}

.action-btn:hover i {
    transform: scale(1.2);
}

.action-btn.primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    border-color: transparent;
    color: white;
    box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
}

.action-btn.primary:hover {
    transform: translateY(-2px) translateX(0);
    box-shadow: 0 12px 30px rgba(14, 165, 233, 0.4);
}

.action-btn.primary::before {
    display: none;
}

.action-btn.success {
    background: linear-gradient(135deg, var(--success), #059669);
    border-color: transparent;
    color: white;
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
}

.action-btn.success:hover {
    transform: translateY(-2px) translateX(0);
    box-shadow: 0 12px 30px rgba(16, 185, 129, 0.4);
}

.action-btn.success::before {
    display: none;
}

.action-btn.outline-danger {
    border-color: rgba(239, 68, 68, 0.3);
    color: #FCA5A5;
}

.action-btn.outline-danger:hover {
    background: rgba(239, 68, 68, 0.1);
    border-color: var(--error);
}

.action-btn.outline-danger i {
    color: var(--error);
}

.action-divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
    margin: 8px 0;
}

/* Stats Card Premium */
.stats-card-premium {
    background: linear-gradient(135deg,
        rgba(139, 92, 246, 0.1) 0%,
        rgba(14, 165, 233, 0.05) 100%);
    border: 1px solid rgba(139, 92, 246, 0.2);
    border-radius: 24px;
    overflow: hidden;
}

.stat-highlight {
    padding: 32px 24px;
    text-align: center;
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.15) 0%,
        rgba(139, 92, 246, 0.1) 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.stat-highlight-value {
    font-size: 3rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 4px;
}

.stat-highlight-label {
    font-size: 0.875rem;
    color: var(--gray-400);
}

.stats-mini-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
}

.stat-mini-item {
    padding: 20px;
    text-align: center;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
}

.stat-mini-item:nth-child(2n) {
    border-right: none;
}

.stat-mini-item:nth-last-child(-n+2) {
    border-bottom: none;
}

.stat-mini-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}

.stat-mini-value.warning {
    color: var(--warning);
}

.stat-mini-value.success {
    color: var(--success);
}

.stat-mini-label {
    font-size: 0.7rem;
    color: var(--gray-500);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

/* Help Card */
.help-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 24px;
    text-align: center;
}

.help-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 1.5rem;
    color: white;
    box-shadow: 0 12px 30px rgba(14, 165, 233, 0.3);
}

.help-card h3 {
    font-size: 1rem;
    font-weight: 700;
    color: white;
    margin-bottom: 8px;
}

.help-card p {
    font-size: 0.875rem;
    color: var(--gray-400);
    margin-bottom: 20px;
    line-height: 1.6;
}

.help-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    color: var(--primary-light);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.help-link:hover {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
}

/* Account Info Grid */
.account-info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-top: 24px;
    padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

@media (max-width: 768px) {
    .account-info-grid {
        grid-template-columns: 1fr;
    }
}

.account-info-item {
    padding: 16px;
    background: rgba(255, 255, 255, 0.03);
    border-radius: 12px;
}

.account-info-item label {
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--gray-500);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    display: block;
    margin-bottom: 6px;
}

.account-info-item p {
    color: var(--gray-300);
    font-size: 0.9rem;
    margin: 0;
}
</style>

<!-- Info Banner -->
<div class="info-banner content-card visible">
    <i class="fas fa-info-circle"></i>
    <div class="info-banner-content">
        <strong>Vista Previa de tu Perfil</strong>
        <span>Asi es como otros usuarios ven tu informacion publica</span>
    </div>
    <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && $perfilMedico && $perfilMedico['slug']): ?>
    <a href="medicos/perfil.php?slug=<?php echo htmlspecialchars($perfilMedico['slug']); ?>"
       target="_blank" class="info-banner-link">
        <i class="fas fa-external-link-alt"></i>
        Ver Perfil Publico
    </a>
    <?php endif; ?>
</div>

<div class="preview-layout">
    <!-- Main Content Column -->
    <div class="main-column">
        <!-- Hero Profile Card -->
        <div class="hero-profile-card content-card visible">
            <div class="hero-content">
                <div class="profile-header-section">
                    <!-- Avatar -->
                    <div class="avatar-premium-wrapper">
                        <?php if (!empty($currentUser['foto_perfil'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($currentUser['foto_perfil']); ?>"
                                 class="avatar-premium" alt="Avatar">
                        <?php else: ?>
                            <div class="avatar-placeholder-premium">
                                <i class="fas <?php echo $rolIcons[$rolId] ?? 'fa-user'; ?>"></i>
                            </div>
                        <?php endif; ?>

                        <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && $perfilMedico && $perfilMedico['verificado']): ?>
                        <div class="verification-badge" title="Perfil Verificado">
                            <i class="fas fa-check"></i>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Profile Info -->
                    <div class="profile-info-section">
                        <h1 class="profile-name">
                            <?php echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); ?>
                        </h1>

                        <?php if ($perfilMedico && $perfilMedico['especialidad_nombre']): ?>
                        <div class="profile-specialty">
                            <i class="fas fa-stethoscope"></i>
                            <?php echo htmlspecialchars($perfilMedico['especialidad_nombre']); ?>
                        </div>
                        <?php endif; ?>

                        <div class="contact-pills">
                            <span class="contact-pill">
                                <i class="fas fa-envelope"></i>
                                <?php echo htmlspecialchars($currentUser['email']); ?>
                            </span>
                            <?php if (!empty($currentUser['telefono'])): ?>
                            <span class="contact-pill">
                                <i class="fas fa-phone"></i>
                                <?php echo htmlspecialchars($currentUser['telefono']); ?>
                            </span>
                            <?php endif; ?>
                            <?php if ($perfilMedico && ($perfilMedico['ciudad'] || $perfilMedico['estado'])): ?>
                            <span class="contact-pill">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars(trim($perfilMedico['ciudad'] . ', ' . $perfilMedico['estado'], ', ')); ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <div class="status-badges-row">
                            <?php
                            $roleClasses = [1 => 'role-admin', 2 => 'role-medico', 3 => 'role-paciente', 4 => 'role-veterinario'];
                            ?>
                            <span class="status-badge <?php echo $roleClasses[$rolId] ?? 'role-paciente'; ?>">
                                <i class="fas <?php echo $rolIcons[$rolId] ?? 'fa-user'; ?>"></i>
                                <?php echo $rolNames[$rolId] ?? 'Usuario'; ?>
                            </span>

                            <?php if ($currentUser['activo']): ?>
                            <span class="status-badge active">
                                <i class="fas fa-check-circle"></i>
                                Activo
                            </span>
                            <?php endif; ?>

                            <?php if ($currentUser['email_verificado']): ?>
                            <span class="status-badge verified">
                                <i class="fas fa-envelope-circle-check"></i>
                                Email Verificado
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && $perfilMedico && $stats): ?>
                <!-- Inline Stats for Doctors -->
                <div class="stats-grid-inline">
                    <div class="stat-item-inline">
                        <div class="stat-value"><?php echo number_format($stats['visitas']); ?></div>
                        <div class="stat-label">Visitas al Perfil</div>
                    </div>
                    <div class="stat-item-inline">
                        <div class="stat-value"><?php echo $stats['citas_pendientes']; ?></div>
                        <div class="stat-label">Citas Pendientes</div>
                    </div>
                    <div class="stat-item-inline">
                        <div class="stat-value"><?php echo $stats['citas_completadas']; ?></div>
                        <div class="stat-label">Citas Completadas</div>
                    </div>
                    <div class="stat-item-inline">
                        <div class="stat-value"><?php echo $stats['citas_mes']; ?></div>
                        <div class="stat-label">Citas Este Mes</div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && $perfilMedico): ?>
                <!-- Medical Profile Section -->
                <div class="medical-profile-section">
                    <div class="section-divider">
                        <span class="section-divider-line"></span>
                        <span class="section-divider-title">
                            <i class="fas fa-user-md"></i>
                            Informacion Profesional
                        </span>
                        <span class="section-divider-line"></span>
                    </div>

                    <div class="medical-info-grid">
                        <?php if ($perfilMedico['cedula_profesional']): ?>
                        <div class="medical-info-item">
                            <div class="medical-info-label">
                                <i class="fas fa-id-card"></i>
                                Cedula Profesional
                            </div>
                            <div class="medical-info-value highlight">
                                <?php echo htmlspecialchars($perfilMedico['cedula_profesional']); ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($perfilMedico['experiencia_anos']): ?>
                        <div class="medical-info-item">
                            <div class="medical-info-label">
                                <i class="fas fa-briefcase"></i>
                                Experiencia
                            </div>
                            <div class="medical-info-value">
                                <?php echo $perfilMedico['experiencia_anos']; ?> anos de experiencia
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($perfilMedico['biografia']): ?>
                        <div class="medical-info-item biography-box">
                            <div class="medical-info-label">
                                <i class="fas fa-quote-left"></i>
                                Biografia
                            </div>
                            <div class="medical-info-value">
                                <?php echo nl2br(htmlspecialchars($perfilMedico['biografia'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Verification Status -->
                    <?php if ($perfilMedico['verificado']): ?>
                    <div class="verification-alert success">
                        <i class="fas fa-shield-check"></i>
                        <div class="verification-alert-content">
                            <strong>Perfil Verificado</strong>
                            <span>Tu perfil ha sido verificado por Doctor Frontera. Los pacientes pueden confiar en tu informacion.</span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="verification-alert warning">
                        <i class="fas fa-clock"></i>
                        <div class="verification-alert-content">
                            <strong>Verificacion Pendiente</strong>
                            <span>Tu perfil esta en proceso de verificacion. Completa toda tu informacion para acelerar el proceso.</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Account Info -->
                <div class="account-info-grid">
                    <div class="account-info-item">
                        <label>Fecha de Registro</label>
                        <p><?php echo date('d/m/Y', strtotime($currentUser['created_at'])); ?></p>
                    </div>
                    <div class="account-info-item">
                        <label>Ultima Actualizacion</label>
                        <p><?php echo date('d/m/Y H:i', strtotime($currentUser['updated_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Column -->
    <div class="sidebar-stack">
        <!-- Quick Actions Card -->
        <div class="quick-actions-card content-card visible">
            <div class="card-header-mini">
                <i class="fas fa-bolt"></i>
                <h3>Acciones Rapidas</h3>
            </div>
            <div class="card-body-mini">
                <div class="action-buttons-grid">
                    <a href="?section=mi-informacion" class="action-btn primary">
                        <i class="fas fa-edit"></i>
                        Editar Informacion
                    </a>

                    <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])): ?>
                    <a href="?section=registro-paciente" class="action-btn primary" style="background: linear-gradient(135deg, #06b6d4, #0891b2);">
                        <i class="fas fa-user-plus"></i>
                        <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Registrar Nuevo Paciente/Dueño' : 'Registrar Nuevo Paciente'; ?>
                    </a>

                    <a href="?section=perfil-medico" class="action-btn success">
                        <i class="fas fa-user-md"></i>
                        <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Editar Perfil Veterinario' : ($currentUser['rol_id'] == ROLE_MEDICO ? 'Editar Perfil Médico' : 'Editar Perfil Profesional'); ?>
                    </a>

                    <a href="?section=mis-citas" class="action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        Ver Mis Citas
                    </a>

                    <?php if ($perfilMedico && $perfilMedico['slug']): ?>
                    <a href="medicos/perfil.php?slug=<?php echo htmlspecialchars($perfilMedico['slug']); ?>"
                       target="_blank" class="action-btn">
                        <i class="fas fa-external-link-alt"></i>
                        Ver Perfil Publico
                    </a>
                    <?php endif; ?>
                    <?php endif; ?>

                    <a href="?section=mis-instituciones" class="action-btn">
                        <i class="fas fa-hospital"></i>
                        Mis Instituciones
                    </a>

                    <div class="action-divider"></div>

                    <a href="auth/logout.php" class="action-btn outline-danger">
                        <i class="fas fa-sign-out-alt"></i>
                        Cerrar Sesion
                    </a>
                </div>
            </div>
        </div>

        <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && $perfilMedico && $stats): ?>
        <!-- Statistics Card -->
        <div class="stats-card-premium content-card visible">
            <div class="card-header-mini">
                <i class="fas fa-chart-line"></i>
                <h3>Estadisticas</h3>
            </div>
            <div class="stat-highlight">
                <div class="stat-highlight-value"><?php echo number_format($stats['visitas']); ?></div>
                <div class="stat-highlight-label">Visitas Totales al Perfil</div>
            </div>
            <div class="stats-mini-grid">
                <div class="stat-mini-item">
                    <div class="stat-mini-value warning"><?php echo $stats['citas_pendientes']; ?></div>
                    <div class="stat-mini-label">Pendientes</div>
                </div>
                <div class="stat-mini-item">
                    <div class="stat-mini-value success"><?php echo $stats['citas_completadas']; ?></div>
                    <div class="stat-mini-label">Completadas</div>
                </div>
                <div class="stat-mini-item">
                    <div class="stat-mini-value"><?php echo $stats['citas_mes']; ?></div>
                    <div class="stat-mini-label">Este Mes</div>
                </div>
                <div class="stat-mini-item">
                    <div class="stat-mini-value"><?php echo $perfilMedico['experiencia_anos'] ?? 0; ?></div>
                    <div class="stat-mini-label">Anos Exp.</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Help Card -->
        <div class="help-card content-card visible">
            <div class="help-icon">
                <i class="fas fa-question"></i>
            </div>
            <h3>Necesitas Ayuda?</h3>
            <p>Si tienes preguntas sobre tu perfil o necesitas asistencia, nuestro equipo esta listo para ayudarte.</p>
            <a href="mailto:soporte@doctorfrontera.com" class="help-link">
                <i class="fas fa-envelope"></i>
                Contactar Soporte
            </a>
        </div>
    </div>
</div>

<script>
// Initialize card animations with stagger
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.content-card');
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.classList.add('visible');
        }, 100 + (index * 80));
    });

    // Add hover effects to stat items
    document.querySelectorAll('.stat-item-inline').forEach(item => {
        item.addEventListener('mouseenter', function() {
            if (typeof gsap !== 'undefined') {
                gsap.to(this.querySelector('.stat-value'), {
                    scale: 1.1,
                    duration: 0.3,
                    ease: 'back.out(1.7)'
                });
            }
        });

        item.addEventListener('mouseleave', function() {
            if (typeof gsap !== 'undefined') {
                gsap.to(this.querySelector('.stat-value'), {
                    scale: 1,
                    duration: 0.3,
                    ease: 'power2.out'
                });
            }
        });
    });
});
</script>
