<?php
/**
 * Perfil Paciente (Historial Clínico) - Doctor Frontera
 * Vista detallada del expediente del paciente
 */

// Este archivo es incluido desde mi-perfil.php
// Todos los profesionales tienen acceso
if (!in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    echo '<div class="alert-premium error"><i class="fas fa-exclamation-triangle"></i><span>Acceso denegado. No tienes permisos para ver esta sección.</span></div>';
    return;
}

$medicoId = $medicoData['id'] ?? null;
if (!$medicoId) {
    echo '<div class="alert-premium warning"><i class="fas fa-exclamation-triangle"></i><span>Perfil médico no completado.</span></div>';
    return;
}

$pacienteId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$pacienteId) {
    echo '<div class="alert-premium error"><i class="fas fa-exclamation-triangle"></i><span>ID de paciente inválido.</span></div>';
    return;
}

// Obtener información del paciente y su historial
$paciente = $db->selectOne("
    SELECT p.*, h.* 
    FROM pacientes p 
    LEFT JOIN historial_clinico h ON p.id = h.paciente_id 
    WHERE p.id = ? AND p.medico_id = ?
", [$pacienteId, $medicoId]);

// Datos del animal si es veterinario
$animalData = null;
if ($currentUser['rol_id'] == ROLE_VETERINARIO) {
    $animalData = $db->selectOne("SELECT * FROM pacientes_veterinaria WHERE paciente_id = ?", [$pacienteId]);
}

if (!$paciente) {
    echo '<div class="alert-premium error"><i class="fas fa-exclamation-triangle"></i><span>Paciente no encontrado.</span></div>';
    return;
}

// Inicializar variables predeterminadas por si es nulo
$paciente['enfermedades_cronicas'] = $paciente['enfermedades_cronicas'] ?? 'Ninguna especificada';
$paciente['alergias'] = $paciente['alergias'] ?? 'Ninguna especificada';
$paciente['medicamentos_actuales'] = $paciente['medicamentos_actuales'] ?? 'Ninguno';
$paciente['cirugias_previas'] = $paciente['cirugias_previas'] ?? 'Ninguna';
$paciente['hospitalizaciones_previas'] = $paciente['hospitalizaciones_previas'] ?? 'Ninguna';

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'informacion';
?>

<style>
/* Layout del Expediente Médico Premium */
.expediente-layout {
    display: flex;
    flex-wrap: wrap;
    gap: 24px;
}
.expediente-sidebar {
    flex: 0 0 280px;
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.expediente-main {
    flex: 1;
    min-width: 0; 
}
@media(max-width: 900px) {
    .expediente-sidebar {
        flex: 1 1 100%;
    }
}

/* Tarjeta del Perfil de Paciente */
.paciente-hero {
    background: linear-gradient(135deg, rgba(20,184,166,0.15), rgba(45,212,191,0.05));
    border: 1px solid rgba(20,184,166,0.2);
    border-radius: 20px;
    padding: 24px;
    text-align: center;
}
.paciente-hero-avatar {
    width: 80px;
    height: 80px;
    border-radius: 20px;
    background: linear-gradient(135deg, #14b8a6, #0d9488);
    color: white;
    font-size: 2rem;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    box-shadow: 0 10px 25px rgba(20,184,166,0.3);
}
.paciente-hero-name {
    font-size: 1.25rem;
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}
.paciente-hero-uid {
    font-size: 0.8rem;
    color: var(--gray-400);
    margin-bottom: 16px;
    font-weight: 600;
}
.paciente-hero-stats {
    display: flex;
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-top: 16px;
}
.paciente-hero-stat {
    flex: 1;
}
.paciente-hero-stat-val {
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
}
.paciente-hero-stat-lbl {
    font-size: 0.7rem;
    color: var(--gray-400);
    text-transform: uppercase;
}

/* Menú Sidebar */
.expediente-menu {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 12px;
}
.expediente-menu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: var(--gray-300);
    text-decoration: none;
    border-radius: 10px;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.2s ease;
}
.expediente-menu-item:hover {
    background: rgba(255, 255, 255, 0.05);
    color: white;
}
.expediente-menu-item.active {
    background: linear-gradient(135deg, rgba(20,184,166,0.2), rgba(20,184,166,0.05));
    border: 1px solid rgba(20,184,166,0.3);
    color: white;
}
.expediente-menu-item i {
    width: 20px;
    text-align: center;
    color: var(--gray-500);
}
.expediente-menu-item.active i {
    color: #2dd4bf;
}

/* Área de contenido */
.tab-content {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 32px;
}
.tab-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: white;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    padding-bottom: 16px;
}
.info-section {
    margin-bottom: 32px;
}
.info-section h4 {
    font-size: 1rem;
    color: #2dd4bf;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
}
.info-item {
    background: rgba(0,0,0,0.2);
    padding: 16px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.05);
}
.info-lbl {
    font-size: 0.75rem;
    color: var(--gray-500);
    text-transform: uppercase;
    font-weight: 600;
    margin-bottom: 6px;
}
.info-val {
    font-size: 0.95rem;
    color: white;
    font-weight: 500;
}
.btn-volver {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--gray-400);
    text-decoration: none;
    font-size: 0.9rem;
    margin-bottom: 16px;
    transition: color 0.2s ease;
}
.btn-volver:hover {
    color: white;
}
</style>

<div class="expediente-container visible">
    <a href="?section=pacientes" class="btn-volver"><i class="fas fa-arrow-left"></i> Volver a Mis Pacientes</a>
    
    <div class="expediente-layout">
        <aside class="expediente-sidebar">
            <div class="paciente-hero">
                <div class="paciente-hero-avatar">
                    <?php echo strtoupper(substr($paciente['nombre'], 0, 1) . substr($paciente['apellidos'], 0, 1)); ?>
                </div>
                <h3 class="paciente-hero-name"><?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?></h3>
        
        <?php if ($currentUser['rol_id'] == ROLE_VETERINARIO && $animalData): ?>
            <div style="background: rgba(249, 115, 22, 0.1); border: 1px solid rgba(249, 115, 22, 0.2); border-radius: 12px; padding: 10px; margin: 10px 0; color: #f97316;">
                <h4 style="font-size: 0.95rem; margin-bottom: 2px;"><i class="fas fa-paw"></i> <?php echo htmlspecialchars($animalData['nombre_animal']); ?></h4>
                <p style="font-size: 0.8rem; opacity: 0.8;"><?php echo htmlspecialchars($animalData['especie'] . ' - ' . $animalData['raza']); ?></p>
            </div>
        <?php endif; ?>
                <div class="paciente-hero-uid"><i class="fas fa-id-card"></i> <?php echo htmlspecialchars($paciente['uid']); ?></div>
                
                <div class="paciente-hero-stats">
                    <div class="paciente-hero-stat">
                        <div class="paciente-hero-stat-val"><?php echo $paciente['edad'] ? $paciente['edad'] : '-'; ?></div>
                        <div class="paciente-hero-stat-lbl">Años</div>
                    </div>
                    <div class="paciente-hero-stat" style="border-left: 1px solid rgba(255,255,255,0.1); border-right: 1px solid rgba(255,255,255,0.1);">
                        <div class="paciente-hero-stat-val"><?php echo $paciente['sexo'] ? substr($paciente['sexo'], 0, 1) : '-'; ?></div>
                        <div class="paciente-hero-stat-lbl">Sexo</div>
                    </div>
                    <div class="paciente-hero-stat">
                        <?php if ($currentUser['rol_id'] == ROLE_VETERINARIO): ?>
                            <div class="paciente-hero-stat-val" title="<?php echo htmlspecialchars($animalData['raza'] ?? '-'); ?>">
                                <?php echo $animalData['raza'] ? (strlen($animalData['raza']) > 6 ? substr($animalData['raza'], 0, 5) . '.' : $animalData['raza']) : '-'; ?>
                            </div>
                            <div class="paciente-hero-stat-lbl">Raza</div>
                        <?php elseif ($currentUser['rol_id'] == ROLE_NUTRIOLOGO): ?>
                            <div class="paciente-hero-stat-val"><?php echo $paciente['peso'] ? round($paciente['peso']) : '-'; ?></div>
                            <div class="paciente-hero-stat-lbl">Peso</div>
                        <?php else: ?>
                            <div class="paciente-hero-stat-val"><?php echo $paciente['tipo_sangre'] ?: '-'; ?></div>
                            <div class="paciente-hero-stat-lbl">Sangre</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <nav class="expediente-menu">
                <a href="?section=perfil-paciente&id=<?php echo $pacienteId; ?>&tab=informacion" class="expediente-menu-item <?php echo $tab == 'informacion' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i> Información General
                </a>
                <a href="?section=perfil-paciente&id=<?php echo $pacienteId; ?>&tab=historial" class="expediente-menu-item <?php echo $tab == 'historial' ? 'active' : ''; ?>">
                    <i class="fas fa-heartbeat"></i> Historial Clínico
                </a>
                <a href="?section=perfil-paciente&id=<?php echo $pacienteId; ?>&tab=consultas" class="expediente-menu-item <?php echo $tab == 'consultas' ? 'active' : ''; ?>">
                    <i class="fas fa-stethoscope"></i> Consultas
                </a>
                <a href="?section=perfil-paciente&id=<?php echo $pacienteId; ?>&tab=recetas" class="expediente-menu-item <?php echo $tab == 'recetas' ? 'active' : ''; ?>">
                    <i class="fas fa-file-prescription"></i> Recetas Médicas
                </a>
                <a href="?section=perfil-paciente&id=<?php echo $pacienteId; ?>&tab=documentos" class="expediente-menu-item <?php echo $tab == 'documentos' ? 'active' : ''; ?>">
                    <i class="fas fa-folder-open"></i> Estudios / Docs
                </a>
            </nav>
        </aside>

        <main class="expediente-main">
            <div class="tab-content">
                <?php if ($tab == 'informacion'): ?>
                    <h2 class="tab-title"><i class="fas fa-user-circle"></i> Información General</h2>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-address-card"></i> Datos Personales</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-lbl">Nombre Completo</div>
                                <div class="info-val"><?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Fecha de Nacimiento</div>
                                <div class="info-val"><?php echo $paciente['fecha_nacimiento'] ? date('d/m/Y', strtotime($paciente['fecha_nacimiento'])) : 'No especificada'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">CURP</div>
                                <div class="info-val"><?php echo !empty($paciente['curp']) ? htmlspecialchars($paciente['curp']) : 'No especificado'; ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="info-section">
                        <h4><i class="fas fa-phone-alt"></i> Contacto y Dirección</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-lbl">Teléfono</div>
                                <div class="info-val"><?php echo htmlspecialchars($paciente['telefono']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Correo Electrónico</div>
                                <div class="info-val"><?php echo !empty($paciente['correo']) ? htmlspecialchars($paciente['correo']) : 'No especificado'; ?></div>
                            </div>
                            <div class="info-item" style="grid-column: 1 / -1;">
                                <div class="info-lbl">Dirección Completa</div>
                                <div class="info-val">
                                    <?php 
                                    $dir = array_filter([$paciente['direccion'], $paciente['ciudad_estado'], $paciente['codigo_postal']]);
                                    echo !empty($dir) ? htmlspecialchars(implode(', ', $dir)) : 'No especificada'; 
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="info-section">
                        <h4><i class="fas fa-ambulance"></i> En caso de emergencia</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-lbl">Contacto</div>
                                <div class="info-val"><?php echo !empty($paciente['emergencia_contacto']) ? htmlspecialchars($paciente['emergencia_contacto']) : 'No especificado'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Teléfono</div>
                                <div class="info-val"><?php echo !empty($paciente['emergencia_telefono']) ? htmlspecialchars($paciente['emergencia_telefono']) : 'No especificado'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Parentesco</div>
                                <div class="info-val"><?php echo !empty($paciente['emergencia_parentesco']) ? htmlspecialchars($paciente['emergencia_parentesco']) : 'No especificado'; ?></div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($tab == 'historial'): ?>
                    <h2 class="tab-title"><i class="fas fa-notes-medical"></i> Historial Clínico Integral</h2>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-dna"></i> Antecedentes Heredofamiliares</h4>
                        <div class="info-grid" style="grid-template-columns: repeat(4, 1fr);">
                            <div class="info-item">
                                <div class="info-lbl">Diabetes</div>
                                <div class="info-val" style="color: <?php echo $paciente['antecedentes_diabetes'] ? '#f87171' : '#6ee7b7'; ?>">
                                    <i class="fas <?php echo $paciente['antecedentes_diabetes'] ? 'fa-check' : 'fa-times'; ?>"></i> <?php echo $paciente['antecedentes_diabetes'] ? 'Sí' : 'No'; ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Hipertensión</div>
                                <div class="info-val" style="color: <?php echo $paciente['antecedentes_hipertension'] ? '#f87171' : '#6ee7b7'; ?>">
                                    <i class="fas <?php echo $paciente['antecedentes_hipertension'] ? 'fa-check' : 'fa-times'; ?>"></i> <?php echo $paciente['antecedentes_hipertension'] ? 'Sí' : 'No'; ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Cáncer</div>
                                <div class="info-val" style="color: <?php echo $paciente['antecedentes_cancer'] ? '#f87171' : '#6ee7b7'; ?>">
                                    <i class="fas <?php echo $paciente['antecedentes_cancer'] ? 'fa-check' : 'fa-times'; ?>"></i> <?php echo $paciente['antecedentes_cancer'] ? 'Sí' : 'No'; ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Enf. Cardíacas</div>
                                <div class="info-val" style="color: <?php echo $paciente['antecedentes_corazon'] ? '#f87171' : '#6ee7b7'; ?>">
                                    <i class="fas <?php echo $paciente['antecedentes_corazon'] ? 'fa-check' : 'fa-times'; ?>"></i> <?php echo $paciente['antecedentes_corazon'] ? 'Sí' : 'No'; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="info-section">
                        <h4><i class="fas fa-file-medical-alt"></i> Antecedentes Personales Patológicos</h4>
                        <div class="info-grid" style="grid-template-columns: 1fr;">
                            <div class="info-item">
                                <div class="info-lbl">Enfermedades Crónicas</div>
                                <div class="info-val"><?php echo nl2br(htmlspecialchars($paciente['enfermedades_cronicas'])); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Alergias</div>
                                <div class="info-val" style="color: <?php echo strtolower($paciente['alergias']) != 'ninguna especificada' ? '#fcd34d' : 'white'; ?>"><?php echo nl2br(htmlspecialchars($paciente['alergias'])); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Medicamentos Actuales</div>
                                <div class="info-val"><?php echo nl2br(htmlspecialchars($paciente['medicamentos_actuales'])); ?></div>
                            </div>
                            <div class="info-item" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; background: transparent; padding: 0; border: none;">
                                <div class="info-item" style="border: 1px solid rgba(255,255,255,0.05);">
                                    <div class="info-lbl">Cirugías Previas</div>
                                    <div class="info-val"><?php echo nl2br(htmlspecialchars($paciente['cirugias_previas'])); ?></div>
                                </div>
                                <div class="info-item" style="border: 1px solid rgba(255,255,255,0.05);">
                                    <div class="info-lbl">Hospitalizaciones Previas</div>
                                    <div class="info-val"><?php echo nl2br(htmlspecialchars($paciente['hospitalizaciones_previas'])); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="info-section">
                        <h4><i class="fas fa-weight"></i> Datos Físicos Recientes</h4>
                        <div class="info-grid" style="grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));">
                            <div class="info-item">
                                <div class="info-lbl">Peso</div>
                                <div class="info-val"><?php echo !empty($paciente['peso']) ? htmlspecialchars($paciente['peso']) : '-'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Estatura</div>
                                <div class="info-val"><?php echo !empty($paciente['estatura']) ? htmlspecialchars($paciente['estatura']) : '-'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">P. Arterial</div>
                                <div class="info-val"><?php echo !empty($paciente['presion_arterial']) ? htmlspecialchars($paciente['presion_arterial']) : '-'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">F. Cardíaca</div>
                                <div class="info-val"><?php echo !empty($paciente['frecuencia_cardiaca']) ? htmlspecialchars($paciente['frecuencia_cardiaca']) : '-'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-lbl">Temp.</div>
                                <div class="info-val"><?php echo !empty($paciente['temperatura']) ? htmlspecialchars($paciente['temperatura']) : '-'; ?></div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($tab == 'consultas'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <h2 class="tab-title" style="margin-bottom: 0;"><i class="fas fa-stethoscope"></i> Historial de Consultas</h2>
                        <button class="btn-premium btn-add-nuevo" onclick="toggleForm('formNuevaConsulta')" style="background: var(--primary); border: none; color: white; padding: 10px 20px; border-radius: 12px; cursor: pointer; font-weight: 600;">
                            <i class="fas fa-plus-circle"></i> Nueva Consulta
                        </button>
                    </div>

                    <!-- Formulario Nueva Consulta (Oculto por defecto) -->
                    <div id="formNuevaConsulta" style="display: none; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; padding: 24px; margin-bottom: 32px;">
                        <h3 style="color: white; font-size: 1.1rem; margin-bottom: 20px;"><i class="fas fa-plus"></i> Registrar Consulta</h3>
                        <form id="consultaForm">
                            <input type="hidden" name="paciente_id" value="<?php echo $pacienteId; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="info-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 20px;">
                                <div class="form-group">
                                    <label class="form-label">Fecha *</label>
                                    <input type="date" name="fecha" class="form-control" required value="<?php echo date('Y-m-d'); ?>" style="width: 100%;">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Peso / Estatura</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input type="text" name="peso" class="form-control" placeholder="Peso" value="<?php echo htmlspecialchars($paciente['peso'] ?? ''); ?>">
                                        <input type="text" name="estatura" class="form-control" placeholder="Estatura" value="<?php echo htmlspecialchars($paciente['estatura'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label class="form-label">Motivo de Consulta *</label>
                                <textarea name="motivo_consulta" class="form-textarea" required placeholder="Describe brevemente el motivo..." style="width:100%; min-height: 80px;"></textarea>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div class="form-group">
                                    <label class="form-label">Diagnóstico</label>
                                    <textarea name="diagnostico" class="form-textarea" placeholder="Diagnóstico médico..." style="width:100%;"></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Tratamiento / Plan</label>
                                    <textarea name="tratamiento" class="form-textarea" placeholder="Medicamentos, indicaciones..." style="width:100%;"></textarea>
                                </div>
                            </div>

                            <!-- CAMPOS ESPECIALIZADOS SEGÚN ROL -->
                            <?php if ($rol_id == ROLE_DENTISTA): ?>
                            <div class="odontologia-extras" style="background: rgba(6, 182, 212, 0.05); border: 1px solid rgba(6, 182, 212, 0.1); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                                <h4 style="color: #06b6d4; font-size: 0.9rem; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;"><i class="fas fa-tooth"></i> Complementos de Odontología</h4>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">1. Odontograma (Caries, restauraciones, ausencias, prótesis)</label>
                                        <textarea name="odon_odontograma" class="form-textarea" placeholder="Registro gráfico detallado..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">2. Índices de salud bucal (Placa, Gingival, Sangrado)</label>
                                        <textarea name="odon_indice_placa" class="form-textarea" placeholder="Detalle de índices..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">3. Evaluación periodontal (Sondaje, movilidad, recesión)</label>
                                        <textarea name="odon_profundidad" class="form-textarea" placeholder="Profundidad de bolsa, movilidad dental..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">4. Oclusión (Mordida, maloclusiones, bruxismo)</label>
                                        <textarea name="odon_tipo_mordida" class="form-textarea" placeholder="Tipo de oclusión y problemas de mordida..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">5. Radiografías (Panorámica, Periapicales, Bite-wing)</label>
                                        <textarea name="odon_rad_panoramica" class="form-textarea" placeholder="Hallazgos en estudios radiográficos..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">6. Hábitos orales</label>
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--gray-400);">
                                                <input type="checkbox" name="odon_hab_bruxismo"> Bruxismo
                                            </label>
                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--gray-400);">
                                                <input type="checkbox" name="odon_hab_onicofagia"> Onicofagia
                                            </label>
                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--gray-400);">
                                                <input type="checkbox" name="odon_hab_respiracion"> Resp. Bucal
                                            </label>
                                        </div>
                                    </div>
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">7. Plan de tratamiento odontológico</label>
                                        <textarea name="odon_plan" class="form-textarea" placeholder="Listado de procedimientos y fases..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php elseif ($rol_id == ROLE_PSICOLOGO): ?>
                            <div class="psicologia-extras" style="background: rgba(139, 92, 246, 0.05); border: 1px solid rgba(139, 92, 246, 0.1); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                                <h4 style="color: #a78bfa; font-size: 0.9rem; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;"><i class="fas fa-brain"></i> Complementos de Psicología</h4>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">1. Motivo de consulta detallado</label>
                                        <textarea name="psico_motivo_detallado" class="form-textarea" placeholder="Relato detallado del paciente..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">2. Historia del problema (Inicio, frecuencia, intensidad, detonantes)</label>
                                        <textarea name="psico_problema_detonantes" class="form-textarea" placeholder="Detalle de la evolución del problema..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">3. Historia personal (Desarrollo, familia, educación, trabajo)</label>
                                        <textarea name="psico_personal_desarrollo" class="form-textarea" placeholder="Antecedentes importantes de vida..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">4. Evaluación emocional y cognitiva (Ánimo, pensamientos, conductas)</label>
                                        <textarea name="psico_emocional_animo" class="form-textarea" placeholder="Estado de ánimo, pensamientos recurrentes..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">5. Evaluación de riesgo (Ideación, autolesiones)</label>
                                        <textarea name="psico_riesgo_suicida" class="form-textarea" placeholder="Valoración de riesgos potenciales..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">6. Pruebas aplicadas (Test, Inventarios, Escalas)</label>
                                        <textarea name="psico_pruebas_inventarios" class="form-textarea" placeholder="Detalle de tests aplicados y puntajes..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">7. Plan terapéutico y objetivos</label>
                                        <textarea name="psico_terapia_tipo" class="form-textarea" placeholder="Tipo de intervención y metas..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">8. Diagnóstico psicológico</label>
                                        <textarea name="psico_diagnostico" class="form-textarea" placeholder="Impresión diagnóstica (CIE-10/DSM-5)..." style="width:100%; min-height: 60px;"></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php elseif ($rol_id == ROLE_NUTRIOLOGO): ?>
                            <div class="nutricion-extras" style="background: rgba(34, 197, 94, 0.05); border: 1px solid rgba(34, 197, 94, 0.1); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                                <h4 style="color: #4ade80; font-size: 0.9rem; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;"><i class="fas fa-apple-alt"></i> Complementos de Nutrición</h4>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                    <div class="form-group">
                                        <label class="form-label">1. Antropometría (Peso, IMC, cintura, % grasa)</label>
                                        <textarea name="nutri_imc" class="form-textarea" placeholder="IMC, circunferencias, pliegues..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">2. Evaluación dietética (24h, frecuencia, hábitos)</label>
                                        <textarea name="nutri_diet_habitos" class="form-textarea" placeholder="Recordatorio 24h, consumo de agua, alcohol..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">3. Historia alimentaria y Actividad física</label>
                                        <textarea name="nutri_act_tipo" class="form-textarea" placeholder="Horarios, preferencias, entrenamiento..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">4. Evaluación bioquímica (Glucosa, Lípidos, etc.)</label>
                                        <textarea name="nutri_bio_otros" class="form-textarea" placeholder="Resultados de laboratorios recientes..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">5. Diagnóstico nutricional</label>
                                        <textarea name="nutri_diagnostico" class="form-textarea" placeholder="Juicio profesional sobre el estado nutricio..." style="width:100%; min-height: 60px;"></textarea>
                                    </div>
                                    <div class="form-group" style="grid-column: 1 / -1;">
                                        <label class="form-label">6. Plan de alimentación personalizado</label>
                                        <textarea name="nutri_plan" class="form-textarea" placeholder="Distribución de macros, porciones, suplementos..." style="width:100%; min-height: 100px;"></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php elseif ($rol_id == ROLE_VETERINARIO): ?>
                            <div class="veterinaria-extras" style="background: rgba(234, 88, 12, 0.05); border: 1px solid rgba(234, 88, 12, 0.1); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                                <h4 style="color: #f97316; font-size: 0.9rem; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;"><i class="fas fa-paw"></i> Complementos de Veterinaria</h4>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                    <div class="form-group">
                                        <label class="form-label">1. Vacunación y Desparasitaciones</label>
                                        <textarea name="vet_vacunacion" class="form-textarea" placeholder="Esquema actual, marcas, fechas..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">2. Alimentación y Entorno</label>
                                        <textarea name="vet_ambiente_tipo" class="form-textarea" placeholder="Tipo de dieta, ambiente, convivencia..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">3. Comportamiento y Actividad</label>
                                        <textarea name="vet_comportamiento_cambios" class="form-textarea" placeholder="Cambios conductuales, nivel de actividad..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">4. Examen físico Veterinario (Temp, FC, FR, Mucosas)</label>
                                        <textarea name="vet_examen_temp" class="form-textarea" placeholder="Hallazgos del examen físico integral..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">5. Estudios diagnósticos (Rayos X, US, Lab)</label>
                                        <textarea name="vet_estudios_laboratorio" class="form-textarea" placeholder="Resultados de laboratorios, imágenes..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">6. Plan de tratamiento y manejo</label>
                                        <textarea name="vet_plan" class="form-textarea" placeholder="Indicaciones terapéuticas, dosis, seguimiento..." style="width:100%; min-height: 80px;"></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group" style="margin-bottom: 20px;">
                                <label class="form-label">Notas Privadas / Observaciones</label>
                                <textarea name="notas" class="form-textarea" placeholder="Cualquier nota adicional..." style="width:100%;"></textarea>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 12px;">
                                <button type="button" class="btn-cancel" onclick="toggleForm('formNuevaConsulta')" style="border: none; background: transparent; color: var(--gray-400); cursor: pointer;">Cancelar</button>
                                <button type="submit" class="btn-premium" style="background: var(--primary); color: white; border: none; padding: 10px 24px; border-radius: 12px; font-weight: 700; cursor: pointer;">Guardar Consulta</button>
                            </div>
                        </form>
                    </div>

                    <!-- Lista de Consultas -->
                    <?php 
                    $rol_id = $currentUser['rol_id'];
                    $consultas = $db->select("SELECT * FROM paciente_consultas WHERE paciente_id = ? AND medico_id = ? ORDER BY fecha DESC, created_at DESC", [$pacienteId, $medicoId]);
                    
                    // Enriquecer con datos especializados
                    foreach ($consultas as &$con) {
                        if ($rol_id == ROLE_DENTISTA) {
                            $con['extra'] = $db->selectOne("SELECT * FROM paciente_consultas_odontologia WHERE consulta_id = ?", [$con['id']]);
                        } else if ($rol_id == ROLE_PSICOLOGO) {
                            $con['extra'] = $db->selectOne("SELECT * FROM paciente_consultas_psicologia WHERE consulta_id = ?", [$con['id']]);
                        } else if ($rol_id == ROLE_NUTRIOLOGO) {
                            $con['extra'] = $db->selectOne("SELECT * FROM paciente_consultas_nutricion WHERE consulta_id = ?", [$con['id']]);
                        } else if ($rol_id == ROLE_VETERINARIO) {
                            $con['extra'] = $db->selectOne("SELECT * FROM paciente_consultas_veterinaria WHERE consulta_id = ?", [$con['id']]);
                        }
                    }

                    if (empty($consultas)): ?>
                        <div style="text-align: center; padding: 40px; background: rgba(255, 255, 255, 0.02); border-radius: 20px; border: 1px dashed rgba(255,255,255,0.1);">
                            <i class="fas fa-stethoscope fa-3x" style="color: var(--gray-700); margin-bottom: 16px;"></i>
                            <p style="color: var(--gray-500);">No hay consultas previas registradas para este paciente.</p>
                        </div>
                    <?php else: ?>
                        <div class="consultas-timeline">
                            <?php foreach ($consultas as $con): ?>
                                <div class="consulta-card" style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; padding: 24px; margin-bottom: 20px; position: relative; border-left: 4px solid var(--primary);">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                                        <div>
                                            <span style="display: block; font-size: 0.8rem; color: var(--primary); font-weight: 700; text-transform: uppercase;"><?php echo date('d M, Y', strtotime($con['fecha'])); ?></span>
                                            <h4 style="color: white; font-size: 1.1rem; margin-top: 4px;"><?php echo htmlspecialchars($con['motivo']); ?></h4>
                                        </div>
                                        <button onclick="eliminarRecord(<?php echo $con['id']; ?>, 'consulta')" style="background: transparent; border: none; color: #ef4444; cursor: pointer; opacity: 0.5;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0.5">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                                        <?php if ($con['diagnostico']): ?>
                                        <div>
                                            <strong style="display: block; font-size: 0.75rem; color: var(--gray-500); margin-bottom: 4px;">DIAGNÓSTICO</strong>
                                            <p style="color: white; font-size: 0.9rem;"><?php echo nl2br(htmlspecialchars($con['diagnostico'])); ?></p>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($con['tratamiento']): ?>
                                        <div>
                                            <strong style="display: block; font-size: 0.75rem; color: var(--gray-500); margin-bottom: 4px;">TRATAMIENTO</strong>
                                            <p style="color: white; font-size: 0.9rem;"><?php echo nl2br(htmlspecialchars($con['tratamiento'])); ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (isset($con['extra']) && !empty($con['extra'])): ?>
                                    <div class="consulta-extra-details" style="margin-top: 16px; padding: 16px; background: rgba(255,255,255,0.03); border-radius: 12px; border: 1px solid rgba(255,255,255,0.05);">
                                        <h5 style="color: var(--primary); font-size: 0.8rem; margin-bottom: 12px; text-transform: uppercase; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">Detalles del Especialista</h5>
                                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; font-size: 0.85rem;">
                                            <?php if ($rol_id == ROLE_DENTISTA): ?>
                                                <?php if(!empty($con['extra']['odontograma'])): ?> <div><strong style="color: #06b6d4;">1. Odontograma:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['odontograma'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['indice_placa'])): ?> <div><strong style="color: #06b6d4;">2. Índices salud:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['indice_placa'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['profundidad_sondaje'])): ?> <div><strong style="color: #06b6d4;">3. Periodontal:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['profundidad_sondaje'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['tipo_mordida'])): ?> <div><strong style="color: #06b6d4;">4. Oclusión:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['tipo_mordida'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['radiografias_panoramica'])): ?> <div><strong style="color: #06b6d4;">5. Radiografías:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['radiografias_panoramica'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['plan_tratamiento'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #06b6d4;">7. Plan Dental:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['plan_tratamiento'])); ?></p></div> <?php endif; ?>
                                            
                                            <?php elseif ($rol_id == ROLE_PSICOLOGO): ?>
                                                <?php if(!empty($con['extra']['motivo_detallado'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #a78bfa;">1. Motivo det.:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['motivo_detallado'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['historia_problema_detonantes'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #a78bfa;">2. Hist. Problema:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['historia_problema_detonantes'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['historia_personal_desarrollo'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #a78bfa;">3. Hist. Personal:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['historia_personal_desarrollo'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['evaluacion_estado_animo'])): ?> <div><strong style="color: #a78bfa;">4. Eval. Emocional:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['evaluacion_estado_animo'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['riesgo_suicida'])): ?> <div><strong style="color: #a78bfa;">5. Eval. Riesgo:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['riesgo_suicida'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['pruebas_inventarios'])): ?> <div><strong style="color: #a78bfa;">6. Pruebas:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['pruebas_inventarios'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['terapia_tipo'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #a78bfa;">7. Plan Terapéutico:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['terapia_tipo'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['diagnostico_psicologico'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #a78bfa;">8. Diagnóstico Psico.:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['diagnostico_psicologico'])); ?></p></div> <?php endif; ?>

                                            <?php elseif ($rol_id == ROLE_NUTRIOLOGO): ?>
                                                <?php if(!empty($con['extra']['antropometria_imc'])): ?> <div><strong style="color: #4ade80;">1. Antropometría:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['antropometria_imc'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['evaluacion_dietetica_habitos'])): ?> <div><strong style="color: #4ade80;">2. Dieta y Hábitos:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['evaluacion_dietetica_habitos'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['actividad_fisica_tipo'])): ?> <div><strong style="color: #4ade80;">3. Actividad Física:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['actividad_fisica_tipo'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['bioquimica_otros'])): ?> <div><strong style="color: #4ade80;">4. Bioquímicos:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['bioquimica_otros'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['diagnostico_nutricional'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #4ade80;">5. Diag. Nutricional:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['diagnostico_nutricional'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['plan_alimentacion'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #4ade80;">6. Plan Alimentación:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['plan_alimentacion'])); ?></p></div> <?php endif; ?>

                                            <?php elseif ($rol_id == ROLE_VETERINARIO): ?>
                                                <?php if(!empty($con['extra']['vacunacion'])): ?> <div><strong style="color: #f97316;">1. Vacunas/Desp.:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['vacunacion'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['ambiente_tipo'])): ?> <div><strong style="color: #f97316;">2. Alim./Entorno:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['ambiente_tipo'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['comportamiento_cambios'])): ?> <div><strong style="color: #f97316;">3. Conducta/Act.:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['comportamiento_cambios'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['examen_fisico_temp'])): ?> <div><strong style="color: #f97316;">4. Examen Físico:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['examen_fisico_temp'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['estudios_laboratorio'])): ?> <div><strong style="color: #f97316;">5. Estudios:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['estudios_laboratorio'])); ?></p></div> <?php endif; ?>
                                                <?php if(!empty($con['extra']['plan_tratamiento'])): ?> <div style="grid-column: 1/-1;"><strong style="color: #f97316;">6. Plan Veterinaria:</strong> <p style="margin: 4px 0 0; color: var(--gray-300);"><?php echo nl2br(htmlspecialchars($con['extra']['plan_tratamiento'])); ?></p></div> <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($con['peso'] || $con['temperatura'] || $con['presion_arterial']): ?>
                                    <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.05); display: flex; gap: 20px; flex-wrap: wrap;">
                                        <?php if ($con['peso']): ?> <span style="font-size: 0.8rem; color: var(--gray-400);"><i class="fas fa-weight"></i> <?php echo $con['peso']; ?></span> <?php endif; ?>
                                        <?php if ($con['temperatura']): ?> <span style="font-size: 0.8rem; color: var(--gray-400);"><i class="fas fa-thermometer-half"></i> <?php echo $con['temperatura']; ?></span> <?php endif; ?>
                                        <?php if ($con['presion_arterial']): ?> <span style="font-size: 0.8rem; color: var(--gray-400);"><i class="fas fa-heartbeat"></i> <?php echo $con['presion_arterial']; ?></span> <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php elseif ($tab == 'recetas'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <h2 class="tab-title" style="margin-bottom: 0;"><i class="fas fa-file-prescription"></i> Expediente de Recetas</h2>
                        <a href="?section=generar-receta&paciente_id=<?php echo $pacienteId; ?>" style="background: linear-gradient(135deg, #0ea5e9, #2563eb); color: white; padding: 10px 24px; border-radius: 12px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; box-shadow: 0 4px 15px rgba(14,165,233,0.3);">
                            <i class="fas fa-plus"></i> Generar Nueva Receta
                        </a>
                    </div>
                    
                    <?php 
                    $recetas = $db->select("SELECT * FROM medicos_recetas WHERE medico_id = ? AND paciente_nombre LIKE ? ORDER BY created_at DESC", [$medicoId, '%' . $paciente['nombre'] . '%']);
                    if (empty($recetas)): ?>
                        <div style="text-align: center; padding: 40px; background: rgba(255, 255, 255, 0.02); border-radius: 20px;">
                            <i class="fas fa-prescription fa-3x" style="color: var(--gray-700); margin-bottom: 16px;"></i>
                            <p style="color: var(--gray-500);">No se han generado recetas vinculadas a este paciente todavía.</p>
                        </div>
                    <?php else: ?>
                        <div class="recetas-list">
                            <?php foreach ($recetas as $r): ?>
                                <div class="receta-item" style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; margin-bottom: 12px;">
                                    <div style="display: flex; align-items: center; gap: 16px;">
                                        <div style="width: 44px; height: 44px; background: rgba(14,165,233,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #0ea5e9;">
                                            <i class="fas fa-file-pdf fa-lg"></i>
                                        </div>
                                        <div>
                                            <h5 style="color: white; margin: 0; font-size: 0.95rem;">Folio: <?php echo htmlspecialchars($r['folio']); ?></h5>
                                            <span style="font-size: 0.8rem; color: var(--gray-500);"><?php echo date('d/m/Y', strtotime($r['fecha'])); ?></span>
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="<?php echo htmlspecialchars($r['pdf_path']); ?>" download class="btn-action" style="padding: 8px 12px; font-size: 0.8rem; text-decoration:none; background: rgba(255,255,255,0.05); color: white; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1);"><i class="fas fa-download"></i> Descargar</a>
                                        <a href="ver-receta.php?folio=<?php echo urlencode($r['folio']); ?>" target="_blank" class="btn-action" style="padding: 8px 12px; font-size: 0.8rem; text-decoration:none; background: rgba(139, 92, 246, 0.2); color: #a78bfa; border-radius: 8px; border: 1px solid rgba(139, 92, 246, 0.3);"><i class="fas fa-qrcode"></i></a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php elseif ($tab == 'documentos'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <h2 class="tab-title" style="margin-bottom: 0;"><i class="fas fa-folder-open"></i> Estudios y Documentos</h2>
                        <button class="btn-premium" onclick="toggleForm('formNuevoDoc')" style="background: #14b8a6; border: none; color: white; padding: 10px 20px; border-radius: 12px; cursor: pointer; font-weight: 600;">
                            <i class="fas fa-upload"></i> Subir Documento
                        </button>
                    </div>

                    <!-- Formulario Nuevo Doc -->
                    <div id="formNuevoDoc" style="display: none; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; padding: 24px; margin-bottom: 32px;">
                        <form id="docForm" enctype="multipart/form-data">
                            <input type="hidden" name="paciente_id" value="<?php echo $pacienteId; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="form-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 20px;">
                                <div class="form-group">
                                    <label class="form-label">Nombre del Estudio / Archivo *</label>
                                    <input type="text" name="nombre_estudio" class="form-control" placeholder="Ej. Laboratorios Sangre, Radiografía Torax..." required style="width: 100%;">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Fecha del Estudio</label>
                                    <input type="date" name="fecha" class="form-control" value="<?php echo date('Y-m-d'); ?>" style="width: 100%;">
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label class="form-label">Archivo (PDF, Imagen, Word) *</label>
                                <input type="file" name="archivo" class="form-control" required style="width: 100%; border: 1px dashed rgba(255,255,255,0.2); padding: 30px; background: rgba(0,0,0,0.1); text-align: center;">
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label class="form-label">Notas Adicionales</label>
                                <textarea name="notas" class="form-textarea" placeholder="Breve observación sobre este documento..."></textarea>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 12px;">
                                <button type="button" class="btn-cancel" onclick="toggleForm('formNuevoDoc')" style="border: none; background: transparent; color: var(--gray-400); cursor: pointer;">Cancelar</button>
                                <button type="submit" class="btn-premium" style="background: #14b8a6; color: white; border: none; padding: 10px 24px; border-radius: 12px; font-weight: 700; cursor: pointer;">Finalizar Subida</button>
                            </div>
                        </form>
                    </div>

                    <?php 
                    $estudios = $db->select("SELECT * FROM paciente_estudios WHERE paciente_id = ? AND medico_id = ? ORDER BY fecha DESC, created_at DESC", [$pacienteId, $medicoId]);
                    if (empty($estudios)): ?>
                        <div style="text-align: center; padding: 40px; background: rgba(255, 255, 255, 0.02); border-radius: 20px; border: 1px dashed rgba(255,255,255,0.1);">
                            <i class="fas fa-file-medical fa-3x" style="color: var(--gray-700); margin-bottom: 16px;"></i>
                            <p style="color: var(--gray-500);">Aún no se han cargado estudios o documentos a este expediente.</p>
                        </div>
                    <?php else: ?>
                        <div class="docs-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
                            <?php foreach ($estudios as $e): 
                                $ext = strtolower(pathinfo($e['archivo_path'], PATHINFO_EXTENSION));
                                $icon = 'fa-file-alt';
                                if ($ext == 'pdf') $icon = 'fa-file-pdf';
                                elseif (in_array($ext, ['jpg', 'jpeg', 'png'])) $icon = 'fa-file-image';
                                ?>
                                <div class="doc-card" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 16px; transition: transform 0.2s; position: relative;">
                                    <div style="display: flex; gap: 16px; align-items: flex-start; margin-bottom: 12px;">
                                        <div style="width: 48px; height: 48px; min-width: 48px; background: rgba(20,184,166,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #14b8a6;">
                                            <i class="fas <?php echo $icon; ?> fa-lg"></i>
                                        </div>
                                        <div style="overflow: hidden;">
                                            <h5 style="color: white; margin: 0; font-size: 0.95rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;"><?php echo htmlspecialchars($e['nombre_estudio']); ?></h5>
                                            <span style="font-size: 0.75rem; color: var(--gray-500);"><?php echo date('d/m/Y', strtotime($e['fecha'])); ?></span>
                                        </div>
                                    </div>
                                    <?php if ($e['notas']): ?>
                                        <p style="font-size: 0.8rem; color: var(--gray-400); margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 1.6rem;"><?php echo htmlspecialchars($e['notas']); ?></p>
                                    <?php endif; ?>
                                    <div style="display: flex; gap: 10px;">
                                        <a href="<?php echo htmlspecialchars($e['archivo_path']); ?>" target="_blank" class="btn-view" style="flex: 1; text-align: center; padding: 8px; background: rgba(255,255,255,0.05); color: white; border-radius: 8px; text-decoration: none; font-size: 0.8rem; border: 1px solid rgba(255,255,255,0.1);"><i class="fas fa-eye"></i> Ver</a>
                                        <button onclick="eliminarRecord(<?php echo $e['id']; ?>, 'estudio')" style="width: 36px; height: 36px; border-radius: 8px; border: none; background: rgba(239, 68, 68, 0.1); color: #ef4444; cursor: pointer;"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
function toggleForm(id) {
    const form = document.getElementById(id);
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
    if (form.style.display === 'block') {
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function eliminarRecord(id, type) {
    if (!confirm('¿Estás seguro de que deseas eliminar este registro? Esta acción no se puede deshacer.')) return;
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('type', type);
    formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');

    fetch('perfil/ajax_eliminar_record.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error conectando al servidor.');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Formulario de Consulta
    const consultaForm = document.getElementById('consultaForm');
    if (consultaForm) {
        consultaForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';

            fetch('perfil/ajax_guardar_consulta.php', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = 'Guardar Consulta';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud.');
                btn.disabled = false;
            });
        });
    }

    // Formulario de Estudios
    const docForm = document.getElementById('docForm');
    if (docForm) {
        docForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subiendo...';

            fetch('perfil/ajax_guardar_estudio.php', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = 'Finalizar Subida';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al subir el archivo.');
                btn.disabled = false;
            });
        });
    }
});
</script>

<style>
/* Ocultar animaciones pesadas de fondo en esta sección */
#vanta-bg {
    display: none !important;
}
.floating-elements {
    display: none !important;
}
.bg-overlay {
    background: #0f172a !important; /* Fondo solido de respaldo */
}
</style>

<script>
// Detener la animación de la instancia Vanta (GLOBE) para que no consuma recursos y no se mueva
document.addEventListener('DOMContentLoaded', function() {
    // Le damos un pequeño timeout para asegurarnos de que mi-perfil.php ya la inicializó
    setTimeout(function() {
        if (typeof vantaEffect !== 'undefined' && vantaEffect) {
            vantaEffect.destroy();
            vantaEffect = null;
        }
    }, 100);
});
</script>
