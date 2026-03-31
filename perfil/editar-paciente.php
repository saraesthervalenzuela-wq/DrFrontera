<?php
/**
 * Editar Paciente - Doctor Frontera
 * Formulario para edición de pacientes existentes
 */

// Este archivo es incluido desde mi-perfil.php
// Todos los profesionales tienen acceso
if (!in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    echo '<div class="alert-premium error"><i class="fas fa-exclamation-triangle"></i><span>Acceso denegado.</span></div>';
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

if (!$paciente) {
    echo '<div class="alert-premium error"><i class="fas fa-exclamation-triangle"></i><span>Paciente no encontrado.</span></div>';
    return;
}

// Datos del animal si es veterinario
$animalData = null;
if ($currentUser['rol_id'] == ROLE_VETERINARIO) {
    $animalData = $db->selectOne("SELECT * FROM pacientes_veterinaria WHERE paciente_id = ?", [$pacienteId]);
}
?>

<style>
/* Estilos del Formulario de Edición (Reutilizados del de registro) */
.form-section { margin-bottom: 32px; }
.form-section-title {
    font-size: 1.1rem; color: var(--primary-light); font-weight: 700;
    margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex; align-items: center; gap: 12px;
}
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
.form-group { display: flex; flex-direction: column; gap: 8px; }
.form-label { font-size: 0.85rem; font-weight: 600; color: var(--gray-300); }
.form-control, .form-select, .form-textarea {
    background: rgba(10, 15, 30, 0.5); border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 12px; padding: 14px 18px; color: white; font-family: inherit;
    font-size: 0.95rem; transition: all 0.3s ease;
}
.form-control:focus, .form-select:focus, .form-textarea:focus {
    outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
    background: rgba(10, 15, 30, 0.8);
}
.form-textarea { resize: vertical; min-height: 100px; }
.checkbox-group {
    display: flex; align-items: center; gap: 12px; padding: 12px;
    background: rgba(255, 255, 255, 0.03); border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05);
}
.checkbox-custom {
    width: 20px; height: 20px; border-radius: 6px; border: 2px solid var(--gray-500);
    appearance: none; cursor: pointer; position: relative; transition: all 0.2s ease;
    background: rgba(0, 0, 0, 0.2);
}
.checkbox-custom:checked { background: var(--primary); border-color: var(--primary); }
.checkbox-custom:checked::after { content: '✓'; position: absolute; color: white; font-size: 14px; left: 4px; top: -1px; }
.checkbox-label { cursor: pointer; color: var(--gray-300); font-size: 0.9rem; user-select: none; }
.form-actions {
    display: flex; justify-content: flex-end; gap: 16px; padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}
.btn-save {
    background: linear-gradient(135deg, var(--primary), #0ea5e9);
    color: white; padding: 14px 32px; border-radius: 12px; font-weight: 700;
    font-size: 1rem; border: none; cursor: pointer; display: inline-flex;
    align-items: center; gap: 8px; box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
    transition: all 0.3s ease;
}
.btn-save:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(14, 165, 233, 0.4); }
.btn-cancel {
    background: transparent; color: var(--gray-400); padding: 14px 24px;
    border-radius: 12px; font-weight: 600; border: 1px solid var(--gray-600);
    cursor: pointer; text-decoration: none; transition: all 0.3s ease;
}
.btn-cancel:hover { background: rgba(255, 255, 255, 0.05); color: white; }
</style>

<div class="content-card visible" style="max-width: 900px; margin: 0 auto;">
    <div class="card-header-premium" style="background: linear-gradient(135deg, rgba(14,165,233,0.15) 0%, rgba(20,184,166,0.1) 100%);">
        <h2><i class="fas fa-user-edit" style="color: #0ea5e9;"></i> <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Editar Registro' : 'Editar Paciente'; ?> - <?php echo htmlspecialchars($paciente['nombre']); ?></h2>
        <a href="?section=pacientes" class="btn-cancel" style="padding: 8px 16px;"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>
    
    <div class="card-body-premium">
        <form id="editarPacienteForm" action="perfil/ajax_actualizar_paciente.php" method="POST">
            <input type="hidden" name="paciente_id" value="<?php echo $pacienteId; ?>">
            
            <!-- Sección: Datos Personales -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-user"></i> <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Datos del Propietario' : 'Datos Generales'; ?></h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre(s) *</label>
                        <input type="text" name="nombre" class="form-control" required value="<?php echo htmlspecialchars($paciente['nombre']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellidos *</label>
                        <input type="text" name="apellidos" class="form-control" required value="<?php echo htmlspecialchars($paciente['apellidos']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha de Nacimiento *</label>
                        <input type="date" name="fecha_nacimiento" id="fechaNacimiento" class="form-control" required value="<?php echo $paciente['fecha_nacimiento']; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Edad (Automática)</label>
                        <input type="number" name="edad" id="edad" class="form-control" readonly value="<?php echo $paciente['edad']; ?>" style="background: rgba(0,0,0,0.3); color: var(--gray-400);">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sexo *</label>
                        <select name="sexo" class="form-select" required>
                            <option value="Masculino" <?php echo $paciente['sexo'] == 'Masculino' ? 'selected' : ''; ?>>Masculino</option>
                            <option value="Femenino" <?php echo $paciente['sexo'] == 'Femenino' ? 'selected' : ''; ?>>Femenino</option>
                            <option value="Otro" <?php echo $paciente['sexo'] == 'Otro' ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>
                    <?php if ($currentUser['rol_id'] != ROLE_VETERINARIO): ?>
                    <div class="form-group">
                        <label class="form-label">CURP</label>
                        <input type="text" name="curp" class="form-control" maxlength="18" style="text-transform: uppercase;" value="<?php echo htmlspecialchars($paciente['curp'] ?? ''); ?>">
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($currentUser['rol_id'] == ROLE_VETERINARIO): ?>
            <!-- Sección: Datos del Animal (Solo Veterinarios) -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-paw"></i> Datos del Animal</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre del Animal *</label>
                        <input type="text" name="vet_animal_nombre" class="form-control" placeholder="Ej. Toby" required value="<?php echo htmlspecialchars($animalData['nombre_animal'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Especie *</label>
                        <input type="text" name="vet_especie" class="form-control" placeholder="Ej. Canino, Felino" required value="<?php echo htmlspecialchars($animalData['especie'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Raza</label>
                        <input type="text" name="vet_raza" class="form-control" placeholder="Ej. Pastor Alemán" value="<?php echo htmlspecialchars($animalData['raza'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Sección: Contacto -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-address-book"></i> Información de Contacto</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Teléfono *</label>
                        <input type="tel" name="telefono" class="form-control" required value="<?php echo htmlspecialchars($paciente['telefono']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" value="<?php echo htmlspecialchars($paciente['correo'] ?? ''); ?>">
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" value="<?php echo htmlspecialchars($paciente['direccion'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Sección: Emergencia -->
            <div class="form-section">
                <h3 class="form-section-title" style="color: #ef4444;"><i class="fas fa-ambulance"></i> Contacto de Emergencia</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre Completo</label>
                        <input type="text" name="emergencia_contacto" class="form-control" value="<?php echo htmlspecialchars($paciente['emergencia_contacto'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="emergencia_telefono" class="form-control" value="<?php echo htmlspecialchars($paciente['emergencia_telefono'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parentesco</label>
                        <input type="text" name="emergencia_parentesco" class="form-control" value="<?php echo htmlspecialchars($paciente['emergencia_parentesco'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Sección: Antecedentes (Simplificada) -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-history"></i> Antecedentes</h3>
                <div class="form-grid" style="margin-bottom: 24px;">
                    <label class="checkbox-group">
                        <input type="checkbox" name="ant_diabetes" value="1" class="checkbox-custom" <?php echo ($paciente['antecedentes_diabetes'] ?? 0) ? 'checked' : ''; ?>>
                        <span class="checkbox-label">Diabetes</span>
                    </label>
                    <label class="checkbox-group">
                        <input type="checkbox" name="ant_hipertension" value="1" class="checkbox-custom" <?php echo ($paciente['antecedentes_hipertension'] ?? 0) ? 'checked' : ''; ?>>
                        <span class="checkbox-label">Hipertensión</span>
                    </label>
                </div>
                <div class="form-group" style="grid-column: 1 / -1; margin-top: 10px;">
                    <label class="form-label">Alergias</label>
                    <textarea name="alergias" class="form-textarea"><?php echo htmlspecialchars($paciente['alergias'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- CSRF y Submit -->
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-actions">
                <a href="?section=pacientes" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-save" id="btnSubmitForm">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fechaNacimientoInput = document.getElementById('fechaNacimiento');
    const edadInput = document.getElementById('edad');

    fechaNacimientoInput.addEventListener('change', function() {
        if(this.value) {
            const birthDate = new Date(this.value);
            const today = new Date();
            let age = today.getFullYear() - birthDate.getFullYear();
            const m = today.getMonth() - birthDate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) { age--; }
            edadInput.value = age >= 0 ? age : 0;
        }
    });

    const form = document.getElementById('editarPacienteForm');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitForm');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualizando...';
        btn.disabled = true;

        const formData = new FormData(this);

        fetch('perfil/ajax_actualizar_paciente.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = '?section=pacientes&msg=Paciente+actualizado+exitosamente&type=success';
            } else {
                alert('Error: ' + (data.message || 'No se pudo actualizar.'));
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error conectando al servidor.');
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    });
});
</script>
