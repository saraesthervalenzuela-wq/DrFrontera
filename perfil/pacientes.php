<?php
/**
 * Mis Pacientes - Doctor Frontera
 * Vista para gestionar la lista de pacientes
 */

// Este archivo es incluido desde mi-perfil.php, las variables ya están disponibles
// $db, $currentUser, $medicoData ya están definidas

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

// Obtener lista de pacientes. Si es veterinario, incluir datos del animal
$rol_id = $currentUser['rol_id'];
if ($rol_id == ROLE_VETERINARIO) {
    $pacientes = $db->select("
        SELECT p.*, h.documentos, h.motivo_consulta, h.peso, h.estatura, v.nombre_animal, v.especie, v.raza
        FROM pacientes p 
        LEFT JOIN historial_clinico h ON p.id = h.paciente_id 
        LEFT JOIN pacientes_veterinaria v ON p.id = v.paciente_id
        WHERE p.medico_id = ? 
        ORDER BY p.created_at DESC
    ", [$medicoId]);
} else {
    $pacientes = $db->select("
        SELECT p.*, h.documentos, h.motivo_consulta, h.peso, h.estatura
        FROM pacientes p 
        LEFT JOIN historial_clinico h ON p.id = h.paciente_id 
        WHERE p.medico_id = ? 
        ORDER BY p.created_at DESC
    ", [$medicoId]);
}

?>
<style>
.pacientes-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}
.btn-primary-gradient {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    padding: 12px 24px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}
.btn-primary-gradient:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(14, 165, 233, 0.4);
    color: white;
}
.pacientes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}
.paciente-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 24px;
    transition: all 0.3s ease;
}
.paciente-card:hover {
    background: rgba(255, 255, 255, 0.05);
    border-color: var(--primary);
    transform: translateY(-4px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
}
.paciente-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 16px;
}
.paciente-avatar {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--accent), var(--primary));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: bold;
}
.paciente-info h3 {
    font-size: 1.1rem;
    color: white;
    margin-bottom: 4px;
    font-weight: 600;
}
.paciente-uid {
    font-size: 0.75rem;
    color: var(--primary-light);
    font-weight: 700;
    padding: 2px 8px;
    background: rgba(14, 165, 233, 0.1);
    border-radius: 12px;
    display: inline-block;
}
.paciente-details {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.paciente-detail-item {
    font-size: 0.85rem;
    color: var(--gray-300);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.paciente-detail-item i {
    color: var(--gray-500);
    width: 16px;
    text-align: center;
}
.paciente-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
}
.btn-action {
    flex: 1;
    text-align: center;
    padding: 10px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
}
.btn-action.view {
    background: rgba(14, 165, 233, 0.1);
    color: var(--primary-light);
    border: 1px solid rgba(14, 165, 233, 0.2);
}
.btn-action.view:hover {
    background: var(--primary);
    color: white;
}
.empty-state {
    text-align: center;
    padding: 60px 20px;
}
.empty-state i {
    font-size: 4rem;
    color: var(--gray-600);
    margin-bottom: 20px;
}
.empty-state h3 {
    font-size: 1.5rem;
    color: white;
    margin-bottom: 10px;
}
.empty-state p {
    color: var(--gray-400);
    max-width: 400px;
    margin: 0 auto 24px;
}
</style>

<div class="content-card visible">
    <div class="card-header-premium pacientes-header">
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <h2><i class="fas fa-users-medical"></i> Mis Pacientes</h2>
            <span style="font-size: 0.8rem; color: var(--gray-400); font-weight: 600;">
                <i class="fas fa-chart-line"></i> Total: <?php echo count($pacientes); ?> pacientes
            </span>
        </div>
        
        <div style="display: flex; gap: 12px; align-items: center;">
            <div class="search-container" style="position: relative;">
                <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--gray-400); font-size: 0.9rem;"></i>
                <input type="text" id="pacienteSearch" placeholder="Buscar paciente..." style="background: rgba(10, 15, 30, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; padding: 10px 14px 10px 38px; color: white; width: 250px; font-size: 0.9rem; transition: all 0.3s ease;">
            </div>
            <a href="?section=registro-paciente" class="btn-primary-gradient">
                <i class="fas fa-plus"></i> <?php echo ($rol_id == ROLE_VETERINARIO) ? 'Registrar Paciente Animal' : 'Registrar Paciente'; ?>
            </a>
        </div>
    </div>
    
    <div class="card-body-premium">
        <?php if (!empty($pacientes)): ?>
            <div class="pacientes-grid">
                <?php foreach ($pacientes as $paciente): ?>
                    <div class="paciente-card">
                        <div class="paciente-header">
                            <div class="paciente-avatar">
                                <?php echo strtoupper(substr($paciente['nombre'], 0, 1) . substr($paciente['apellidos'], 0, 1)); ?>
                            </div>
                            <div class="paciente-info">
                                <h3><?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']); ?></h3>
                                <?php if (isset($paciente['nombre_animal'])): ?>
                                    <div style="color: #f97316; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><i class="fas fa-paw"></i> <?php echo htmlspecialchars($paciente['nombre_animal']); ?></div>
                                <?php endif; ?>
                                <span class="paciente-uid"><i class="fas fa-id-card"></i> <?php echo htmlspecialchars($paciente['uid']); ?></span>
                            </div>
                        </div>
                        
                        <div class="paciente-details">
                            <div class="paciente-detail-item">
                                <i class="fas fa-birthday-cake"></i>
                                <?php echo $paciente['edad'] ? $paciente['edad'] . ' años' : 'Edad no especificada'; ?>
                            </div>
                            
                            <?php if ($rol_id == ROLE_VETERINARIO): ?>
                                <div class="paciente-detail-item">
                                    <i class="fas fa-paw"></i>
                                    <?php echo htmlspecialchars($paciente['especie'] . ($paciente['raza'] ? ' (' . $paciente['raza'] . ')' : '')); ?>
                                </div>
                            <?php elseif ($rol_id == ROLE_NUTRIOLOGO): ?>
                                <div class="paciente-detail-item">
                                    <i class="fas fa-weight"></i>
                                    <?php echo $paciente['peso'] ? $paciente['peso'] . ' kg' : 'S/P'; ?> / <?php echo $paciente['estatura'] ? $paciente['estatura'] . ' cm' : 'S/E'; ?>
                                </div>
                            <?php else: ?>
                                <div class="paciente-detail-item">
                                    <i class="fas fa-phone"></i>
                                    <?php echo !empty($paciente['telefono']) ? htmlspecialchars($paciente['telefono']) : 'No especificado'; ?>
                                </div>
                            <?php endif; ?>

                            <div class="paciente-detail-item">
                                <i class="fas fa-calendar-alt"></i>
                                Reg: <?php echo date('d/m/Y', strtotime($paciente['created_at'])); ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($paciente['motivo_consulta'])): ?>
                        <div class="paciente-preview" style="margin-top: 12px; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 8px; border-left: 3px solid var(--primary);">
                            <p style="font-size: 0.8rem; color: var(--gray-400); margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <i class="fas fa-notes-medical" style="font-size: 0.7rem; color: var(--primary);"></i> 
                                <?php echo htmlspecialchars($paciente['motivo_consulta']); ?>
                            </p>
                        </div>
                        <?php endif; ?>

                        <div class="paciente-actions">
                            <a href="?section=perfil-paciente&id=<?php echo $paciente['id']; ?>" class="btn-action view">
                                <i class="fas fa-folder-open"></i> Ver Expediente
                            </a>
                            <a href="?section=editar-paciente&id=<?php echo $paciente['id']; ?>" class="btn-action edit" style="background: rgba(255, 255, 255, 0.05); color: var(--gray-300); border: 1px solid rgba(255, 255, 255, 0.1);">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button onclick="eliminarPaciente(<?php echo $paciente['id']; ?>, '<?php echo addslashes($paciente['nombre'] . ' ' . $paciente['apellidos']); ?>')" class="btn-action delete" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); max-width: 44px;">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-notes-medical"></i>
                <h3>No tienes pacientes registrados</h3>
                <p>Comienza a registrar a tus pacientes para mantener un control detallado de su historial clínico, recetas y consultas.</p>
                <a href="?section=registro-paciente" class="btn-primary-gradient" style="box-shadow: 0 10px 25px rgba(14,165,233,0.3);">
                    <i class="fas fa-plus"></i> <?php echo ($rol_id == ROLE_VETERINARIO) ? 'Registrar mi primer paciente animal' : 'Registrar mi primer paciente'; ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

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
function eliminarPaciente(id, nombre) {
    const confirmInput = prompt(`¿Estás seguro de eliminar a "${nombre}"? Esta acción borrará TODO su historial, consultas y estudios.\n\nPara confirmar, escribe: CONFIRMAR`);
    
    if (confirmInput === 'CONFIRMAR') {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('confirmacion', 'CONFIRMAR');
        formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');

        fetch('perfil/ajax_eliminar_paciente.php', {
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
    } else if (confirmInput !== null) {
        alert('Confirmación incorrecta. El paciente NO fue eliminado.');
    }
}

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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('pacienteSearch');
    const cards = document.querySelectorAll('.paciente-card');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            let count = 0;
            
            cards.forEach(card => {
                const name = card.querySelector('h3').textContent.toLowerCase();
                const uid = card.querySelector('.paciente-uid').textContent.toLowerCase();
                const animal = card.querySelector('.paciente-info div') ? card.querySelector('.paciente-info div').textContent.toLowerCase() : '';
                
                if (name.includes(query) || uid.includes(query) || animal.includes(query)) {
                    card.style.display = 'block';
                    count++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Actualizar contador visual si fuera necesario (opcional)
        });
        
        // Efecto focus
        searchInput.addEventListener('focus', function() {
            this.style.width = '300px';
            this.style.borderColor = 'var(--primary)';
            this.style.boxShadow = '0 0 0 4px rgba(14, 165, 233, 0.1)';
        });
        
        searchInput.addEventListener('blur', function() {
            this.style.width = '250px';
            this.style.borderColor = 'rgba(255, 255, 255, 0.1)';
            this.style.boxShadow = 'none';
        });
    }
});
</script>
