<?php
/**
 * Registrar Paciente - Doctor Frontera
 * Formulario para alta de nuevos pacientes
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
?>

<style>
/* Estilos del Formulario de Registro Premium */
.form-section {
    margin-bottom: 32px;
}
.form-section-title {
    font-size: 1.1rem;
    color: var(--primary-light);
    font-weight: 700;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    gap: 12px;
}
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.form-label {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--gray-300);
}
.form-control, .form-select, .form-textarea {
    background: rgba(10, 15, 30, 0.5);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 12px;
    padding: 14px 18px;
    color: white;
    font-family: inherit;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}
.form-control:focus, .form-select:focus, .form-textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
    background: rgba(10, 15, 30, 0.8);
}
.form-textarea {
    resize: vertical;
    min-height: 100px;
}
/* Checkboxes styled */
.checkbox-group {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: rgba(255, 255, 255, 0.03);
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}
.checkbox-custom {
    width: 20px;
    height: 20px;
    border-radius: 6px;
    border: 2px solid var(--gray-500);
    appearance: none;
    cursor: pointer;
    position: relative;
    transition: all 0.2s ease;
    background: rgba(0, 0, 0, 0.2);
}
.checkbox-custom:checked {
    background: var(--primary);
    border-color: var(--primary);
}
.checkbox-custom:checked::after {
    content: '✓';
    position: absolute;
    color: white;
    font-size: 14px;
    left: 4px;
    top: -1px;
}
.checkbox-label {
    cursor: pointer;
    color: var(--gray-300);
    font-size: 0.9rem;
    user-select: none;
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 16px;
    padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}
.btn-save {
    background: linear-gradient(135deg, var(--success), #059669);
    color: white;
    padding: 14px 32px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
    transition: all 0.3s ease;
}
.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(16, 185, 129, 0.4);
}
.btn-cancel {
    background: transparent;
    color: var(--gray-400);
    padding: 14px 24px;
    border-radius: 12px;
    font-weight: 600;
    border: 1px solid var(--gray-600);
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
}
.btn-cancel:hover {
    background: rgba(255, 255, 255, 0.05);
    color: white;
}
</style>

<div class="content-card visible" style="max-width: 900px; margin: 0 auto;">
    <div class="card-header-premium" style="background: linear-gradient(135deg, rgba(6,182,212,0.15) 0%, rgba(8,145,178,0.1) 100%);">
        <h2><i class="fas fa-user-plus" style="color: #06b6d4;"></i> Nuevo Paciente</h2>
        <a href="?section=pacientes" class="btn-cancel" style="padding: 8px 16px;"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>
    
    <div class="card-body-premium">
        <form id="registroPacienteForm" action="perfil/ajax_guardar_paciente.php" method="POST">
            <!-- Sección: Datos Personales / Propietario -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-user"></i> <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Datos del Propietario' : 'Datos Generales'; ?></h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre(s) *</label>
                        <input type="text" name="nombre" class="form-control" required placeholder="Ej. Juan Andrés">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellidos *</label>
                        <input type="text" name="apellidos" class="form-control" required placeholder="Ej. Pérez García">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha de Nacimiento *</label>
                        <input type="date" name="fecha_nacimiento" id="fechaNacimiento" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Edad (Automática)</label>
                        <input type="number" name="edad" id="edad" class="form-control" readonly style="background: rgba(0,0,0,0.3); color: var(--gray-400);">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sexo *</label>
                        <select name="sexo" class="form-select" required>
                            <option value="">Seleccione...</option>
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <?php if ($currentUser['rol_id'] != ROLE_VETERINARIO): ?>
                    <div class="form-group">
                        <label class="form-label">CURP (Opcional)</label>
                        <input type="text" name="curp" class="form-control" placeholder="18 caracteres" maxlength="18" style="text-transform: uppercase;">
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
                        <input type="text" name="vet_animal_nombre" class="form-control" placeholder="Ej. Toby" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Especie *</label>
                        <input type="text" name="vet_especie" class="form-control" placeholder="Ej. Canino, Felino" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Raza</label>
                        <input type="text" name="vet_raza" class="form-control" placeholder="Ej. Pastor Alemán">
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
                        <input type="tel" name="telefono" class="form-control" required placeholder="10 dígitos">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" placeholder="ejemplo@correo.com">
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" placeholder="Calle, Número, Colonia">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ciudad / Estado</label>
                        <input type="text" name="ciudad_estado" class="form-control" placeholder="Ej. Tijuana, B.C.">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Código Postal</label>
                        <input type="text" name="codigo_postal" class="form-control" placeholder="Ej. 22000">
                    </div>
                </div>
            </div>

            <!-- Sección: Emergencia -->
            <div class="form-section">
                <h3 class="form-section-title" style="color: #ef4444;"><i class="fas fa-ambulance"></i> Contacto de Emergencia</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre Completo</label>
                        <input type="text" name="emergencia_contacto" class="form-control" placeholder="Nombre del contacto">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="emergencia_telefono" class="form-control" placeholder="Teléfono de emergencia">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parentesco</label>
                        <input type="text" name="emergencia_parentesco" class="form-control" placeholder="Ej. Madre, Esposo(a)">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-history"></i> <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Historial Médico del Animal' : 'Historial Clínico - Antecedentes'; ?></h3>
                
                <h4 style="margin-bottom: 12px; font-size: 0.95rem; color: var(--gray-300);"><?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Antecedentes Previos' : 'Antecedentes Familiares'; ?></h4>
                <div class="form-grid" style="margin-bottom: 24px;">
                    <label class="checkbox-group">
                        <input type="checkbox" name="ant_diabetes" value="1" class="checkbox-custom">
                        <span class="checkbox-label">Diabetes</span>
                    </label>
                    <label class="checkbox-group">
                        <input type="checkbox" name="ant_hipertension" value="1" class="checkbox-custom">
                        <span class="checkbox-label">Hipertensión</span>
                    </label>
                    <label class="checkbox-group">
                        <input type="checkbox" name="ant_cancer" value="1" class="checkbox-custom">
                        <span class="checkbox-label">Cáncer</span>
                    </label>
                    <label class="checkbox-group">
                        <input type="checkbox" name="ant_corazon" value="1" class="checkbox-custom">
                        <span class="checkbox-label">Enfermedades Cardíacas</span>
                    </label>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Enfermedades Crónicas</label>
                        <textarea name="enfermedades_cronicas" class="form-textarea" placeholder="Especifique si padece alguna..."></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Alergias</label>
                        <textarea name="alergias" class="form-textarea" placeholder="Medicamentos, alimentos, etc..."></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Medicamentos Actuales</label>
                        <textarea name="medicamentos_actuales" class="form-textarea" placeholder="Medicamentos que toma regularmente..."></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cirugías Previas</label>
                        <textarea name="cirugias_previas" class="form-textarea" placeholder="Indique tipos y fechas aproximadas..."></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Hospitalizaciones Previas</label>
                        <textarea name="hospitalizaciones_previas" class="form-textarea" placeholder="Motivo de hospitalizaciones anteriores..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Sección: Datos Físicos -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-weight"></i> <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Signos Vitales y Peso' : 'Datos Físicos (Opcional Inicial)'; ?></h3>
                <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div class="form-group">
                        <label class="form-label">Peso</label>
                        <input type="text" name="peso" class="form-control" placeholder="Ej. <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? '12 kg' : '75 kg'; ?>">
                    </div>
                    <?php if ($currentUser['rol_id'] != ROLE_VETERINARIO): ?>
                    <div class="form-group">
                        <label class="form-label">Estatura</label>
                        <input type="text" name="estatura" class="form-control" placeholder="Ej. 1.75 m">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Presión Arterial</label>
                        <input type="text" name="presion_arterial" class="form-control" placeholder="Ej. 120/80">
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="form-label">Frecuencia Cardíaca</label>
                        <input type="text" name="frecuencia_cardiaca" class="form-control" placeholder="Ej. 80 lpm">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Temperatura</label>
                        <input type="text" name="temperatura" class="form-control" placeholder="Ej. 36.5 °C">
                    </div>
                    <?php if ($currentUser['rol_id'] != ROLE_VETERINARIO): ?>
                    <div class="form-group">
                        <label class="form-label">Tipo de Sangre</label>
                        <select name="tipo_sangre" class="form-select">
                            <option value="">Desconocido</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sección: Consulta Actual -->
            <div class="form-section">
                <h3 class="form-section-title"><i class="fas fa-notes-medical"></i> <?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Detalle de la Visita' : 'Motivo de Consulta y Notas'; ?></h3>
                <div class="form-grid">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label"><?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? '¿Por qué traen al animal?' : '¿Cuál es el motivo de la consulta?'; ?> *</label>
                        <textarea name="motivo_consulta" class="form-textarea" required placeholder="<?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Ej. Vacunación anual, cojera en pata trasera...' : 'Ej. Dolor de cabeza persistente desde hace 3 días...'; ?>"></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Notas del Doctor (Privadas)</label>
                        <textarea name="notas_doctor" class="form-textarea" placeholder="Observaciones adicionales..."></textarea>
                    </div>
                </div>
            </div>

            <!-- CSRF y Submit -->
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-actions">
                <a href="?section=pacientes" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-save" id="btnSubmitForm">
                    <i class="fas fa-save"></i> Guardar Paciente y Crear Expediente
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fechaNacimientoInput = document.getElementById('fechaNacimiento');
    const edadInput = document.getElementById('edad');

    // Calcular edad dinámicamente
    fechaNacimientoInput.addEventListener('change', function() {
        if(this.value) {
            const birthDate = new Date(this.value);
            const today = new Date();
            let age = today.getFullYear() - birthDate.getFullYear();
            const m = today.getMonth() - birthDate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            edadInput.value = age >= 0 ? age : 0;
        } else {
            edadInput.value = '';
        }
    });

    // Envío del formulario con validación básica
    const form = document.getElementById('registroPacienteForm');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const btn = document.getElementById('btnSubmitForm');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
        btn.disabled = true;

        const formData = new FormData(this);

        fetch('perfil/ajax_guardar_paciente.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Redirigir al expediente recién creado
                window.location.href = '?section=perfil-paciente&id=' + data.paciente_id + '&msg=Paciente+registrado+exitosamente&type=success';
            } else {
                alert('Error: ' + (data.message || 'No se pudo guardar la información.'));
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
