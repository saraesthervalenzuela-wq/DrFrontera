<?php
/**
 * Generador de Recetas Médicas - Premium Content
 * Emitir recetas en PDF (Integración Vite/Node)
 */

// Este archivo es incluido desde mi-perfil.php
// $db, $currentUser, $medicoData ya están definidas

$nombreDoctor = '';
$especialidad = '';
$cedula = '';
$telefono = '';

// Asegurar que obtenemos el ID real de la tabla medicos, no de medicos_perfiles
$medico_id_receta = $currentUser['id'];
if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && isset($medicoData['id'])) {
    $medico_id_receta = $medicoData['id'];
}

$configReceta = false;
try {
    $configReceta = $db->selectOne("SELECT * FROM medicos_recetas_config WHERE medico_id = ?", [$medico_id_receta]);
} catch(Exception $e) {}
$configReceta = $configReceta ?: ['logo_base64'=>'', 'firma_base64'=>'', 'rx_base64'=>''];

if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['receta_id'])) {
    $receta_id = (int)$_POST['receta_id'];
    $receta = $db->selectOne("SELECT * FROM medicos_recetas WHERE id = ? AND medico_id = ?", [$receta_id, $medico_id_receta]);
    if ($receta) {
        $db->execute("DELETE FROM medicos_recetas WHERE id = ?", [$receta_id]);
        if (!empty($receta['pdf_path']) && file_exists(__DIR__ . '/../' . $receta['pdf_path'])) {
            unlink(__DIR__ . '/../' . $receta['pdf_path']);
        }
        $msg_delete = "Receta eliminada correctamente.";
        $type_delete = "success";
    }
}

$historialRecetas = [];
try {
    $historialRecetas = $db->select("SELECT * FROM medicos_recetas WHERE medico_id = ? ORDER BY created_at DESC", [$medico_id_receta]);
} catch(Exception $e) {
    $historialRecetas = [];
}


if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO]) && $medicoData) {
    if (!isset($medicoData['especialidad_nombre'])) {
        $espData = $db->selectOne("SELECT nombre, prefijo FROM especialidades WHERE id = ?", [$medicoData['especialidad_id']]);
        $prefijo = $espData['prefijo'] ?? 'Dr.';
        $especialidad = $espData['nombre'] ?? 'Médico General';
        $nombreDoctor = $prefijo . ' ' . $currentUser['nombre'] . ' ' . $currentUser['apellido'];
    } else {
        $nombreDoctor = ($medicoData['especialidad_prefijo'] ?? 'Dr.') . ' ' . $currentUser['nombre'] . ' ' . $currentUser['apellido'];
        $especialidad = $medicoData['especialidad_nombre'] ?? 'Médico General';
    }
    $cedula = $medicoData['cedula_profesional'] ?? '';
    
    // Obtener teléfono (celular primero)
    $telefono = $currentUser['celular'] ?? '';
    if (empty($telefono)) {
        // Intentar obtener de perfiles si es medico
        $perfilData = $db->selectOne("SELECT celular_publico FROM medicos_perfiles WHERE medico_id = ?", [$medicoData['id']]);
        $telefono = $perfilData['celular_publico'] ?? '';
    }
    if (empty($telefono)) {
        $telefono = $currentUser['telefono'] ?? '';
    }
    if (empty($telefono)) {
        $telefono = $medicoData['telefono_consultorio'] ?? '';
    }
    if (empty($telefono)) {
        $telData = $db->selectOne("SELECT telefono FROM medicos_ubicaciones WHERE medico_id = ? ORDER BY id ASC LIMIT 1", [$medicoData['id']]);
        $telefono = $telData['telefono'] ?? '';
    }
} elseif ($currentUser['rol_id'] == 4) {
    $nombreDoctor = 'MVZ. ' . $currentUser['nombre'] . ' ' . $currentUser['apellido'];
    $especialidad = 'Veterinario';
    $telefono = $currentUser['telefono'] ?? '';
} else {
    $nombreDoctor = $currentUser['nombre'] . ' ' . $currentUser['apellido'];
    $especialidad = 'Profesional de Salud';
    $telefono = $currentUser['telefono'] ?? '';
}
?>

<link rel="stylesheet" crossorigin href="assets/css/receta-app.css">
<style>
/* ============================================================ */
/* SCOPED STYLE OVERRIDES FOR RECETA APP IN DASHBOARD */
/* ============================================================ */

/* Prevenir que el CSS global de la receta (body, *) afecte al dashboard */
body {
    height: auto !important;
    background-color: transparent !important;
    overflow-x: hidden !important;
}

/* Restaurar box-sizing para el dashboard si fue alterado */
*, *::before, *::after {
    box-sizing: border-box;
}

/* Contenedor principal de la aplicación de receta */
#app {
    display: flex;
    flex-direction: row;
    min-height: 800px;
    height: calc(100vh - 180px) !important;
    width: 100%;
    background: #ffffff;
    color: #333;
    border-radius: 16px;
    overflow: hidden;
    position: relative;
    z-index: 20;
    box-shadow: 0 20px 50px rgba(0,0,0,0.5);
    border: 1px solid rgba(255,255,255,0.1);
}

/* Reajustar la barra lateral del formulario */
.form-sidebar {
    width: 480px !important;
    flex-shrink: 0;
    background: #fff !important;
    border-right: 1px solid #e2e8f0 !important;
    overflow-y: auto !important;
}

/* Área de previsualización */
.preview-area {
    flex: 1;
    background-color: #cbd5e1 !important; /* Gris profesional */
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 30px !important;
    overflow: auto !important;
}

/* Escalar la receta para que quepa mejor */
.preview-scale-wrapper {
    transform-origin: top center;
    transition: transform 0.2s ease;
}

/* Estilos específicos para las tarjetas de historial */
.table-premium th {
    background: rgba(255,255,255,0.05);
    padding: 12px;
}

/* Solución para el glitch de recarga e imágenes */
.logo-title img, .header-right img {
    max-width: 100%;
    height: auto;
}

/* Ajustes de A4 y distribución */
.preview-container {
    background: #fff;
    width: 800px; /* Ancho fijo para preview en pantalla */
    margin: 0 auto;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.prescription-container {
    display: flex;
    flex-direction: column;
    width: 100%;
    min-height: 1056px; /* Altura exacta para que cubra la primera hoja (Letter, 96dpi) */
    position: relative;
}
.prescription-body {
    flex: 1; /* Para que absorba el espacio vacío y empuje el pie de página hacia abajo */
    display: flex;
    flex-direction: column;
}

@media (max-width: 1200px) {
    #app {
        flex-direction: column;
        height: auto !important;
        min-height: auto !important;
    }
    .form-sidebar {
        width: 100% !important;
        height: auto !important;
        border-right: none !important;
        border-bottom: 1px solid #e2e8f0;
    }
    .preview-area {
        padding: 15px !important;
    }
    .form-sidebar .row {
        flex-wrap: wrap;
    }
    .form-sidebar .input-group {
        min-width: 100%;
    }
}
</style>

<div class="row mb-5">
    <div class="col-12">
        <div id="app">
            <!-- Sidebar Form -->
            <aside class="form-sidebar" style="background:#fff; color:#0f172a; padding-bottom: 30px;">
                <h2 style="color:#0f172a; margin-top:0;">Datos de la Receta</h2>
                <form id="recipeForm">
                    <div class="zoom-controls">
                        <label for="zoomSlider" style="color:#333;">Zoom Preview:</label>
                        <input type="range" id="zoomSlider" min="0.3" max="1.5" step="0.05" value="0.9">
                        <span class="zoom-value" id="zoomValue" style="color:#333;">90%</span>
                    </div>

                    <section class="form-section active">
                        <div class="form-section-header" onclick="this.parentElement.classList.toggle('active')" style="background:#f1f5f9; color:#0f172a;">
                            <h3 style="color:#0f172a; margin:0;">Datos del Médico</h3>
                            <span class="toggle-icon">▼</span>
                        </div>
                        <div class="form-section-content">
                            <div class="input-group">
                                <label style="color:#333;">Nombre del Doctor</label>
                                <input type="text" id="doctorName" value="<?php echo htmlspecialchars($nombreDoctor); ?>" required readonly style="background:#e2e8f0; cursor:not-allowed;">
                            </div>
                            <div class="input-group">
                                <label style="color:#333;">Especialidad Médica</label>
                                <input type="text" id="specialty" value="<?php echo htmlspecialchars($especialidad); ?>" required readonly style="background:#e2e8f0; cursor:not-allowed;">
                            </div>
                            <div class="row">
                                <div class="input-group">
                                    <label style="color:#333;">Cédula Prof.</label>
                                    <input type="text" id="cedula" value="<?php echo htmlspecialchars($cedula); ?>" required readonly style="background:#e2e8f0; cursor:not-allowed;">
                                </div>
                                <div class="input-group">
                                    <label style="color:#333;">Teléfono</label>
                                    <input type="text" id="phone" value="<?php echo htmlspecialchars($telefono); ?>" required>
                                </div>
                            </div>
                            <hr style="border:0; border-top:1px solid #cbd5e1; margin: 15px 0;">
                            <div class="row">
                                <div class="input-group">
                                    <label style="color:#333;">Logo / Icono (Arriba Izq.)</label>
                                    <div style="display:flex; gap: 10px;">
                                        <label class="custom-file-upload" style="flex:1; background:#f8fafc; color:#333; border: 1px dashed #cbd5e1;">
                                            Cambiar logo
                                            <input type="file" id="doctorLogoUpload" accept="image/*">
                                        </label>
                                        <button type="button" id="removeLogoBtn" class="btn btn-secondary" style="flex:1; margin-bottom:0; background:#fee2e2; color:#ef4444; border: 1px solid #fca5a5;">
                                            <i class="fas fa-trash"></i> Quitar Logo
                                        </button>
                                    </div>
                                    <input type="hidden" id="removeLogoFlag" value="0">
                                </div>
                                <div class="input-group">
                                    <label style="color:#333;">Firma del Doctor</label>
                                    <label class="custom-file-upload" style="background:#f8fafc; color:#333; border: 1px dashed #cbd5e1;">
                                        Subir firma
                                        <input type="file" id="doctorSignatureUpload" accept="image/*">
                                    </label>
                                </div>
                            </div>
                            <div class="row">
                                <div class="input-group">
                                    <label style="color:#333;">Logo de Receta (Cambiar ℞)</label>
                                    <label class="custom-file-upload" style="background:#f8fafc; color:#333; border: 1px dashed #cbd5e1;">
                                        Subir logo RX
                                        <input type="file" id="rxLogoUpload" accept="image/*">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="form-section-header" onclick="this.parentElement.classList.toggle('active')" style="background:#f1f5f9; color:#0f172a;">
                            <h3 style="color:#0f172a; margin:0;">Datos del Paciente</h3>
                            <span class="toggle-icon">▼</span>
                        </div>
                        <div class="form-section-content">
                            <div class="input-group">
                                <label style="color:#333;">Nombre del Paciente</label>
                                <input type="text" id="patientName" value="" placeholder="Ej. Juan Pérez" required>
                            </div>
                            <div class="row">
                                <div class="input-group">
                                    <label style="color:#333;">Edad</label>
                                    <input type="text" id="age" value="" placeholder="Ej. 45 años" required>
                                </div>
                                <div class="input-group">
                                    <label style="color:#333;">Sexo</label>
                                    <select id="sex" style="padding:10px; border:1px solid #cbd5e1; border-radius:6px;">
                                        <option value="Masculino">Masculino</option>
                                        <option value="Femenino">Femenino</option>
                                        <option value="Otro">Otro</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="input-group">
                                    <label style="color:#333;">Altura</label>
                                    <input type="text" id="height" value="" placeholder="Ej. 1.75 m">
                                </div>
                                <div class="input-group">
                                    <label style="color:#333;">Alergias</label>
                                    <input type="text" id="allergies" value="" placeholder="Ej. Ninguna">
                                </div>
                            </div>
                            <div class="row">
                                <div class="input-group">
                                    <label style="color:#333;">Fecha</label>
                                    <input type="text" id="date" value="<?php echo date('d/m/Y'); ?>" required>
                                </div>
                                <div class="input-group">
                                    <label style="color:#333;">Folio</label>
                                    <input type="text" id="folio" value="DF-<?php echo strtoupper(substr(uniqid(), -6)); ?>" required>
                                </div>
                                <input type="hidden" id="patientId" value="">
                            </div>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="form-section-header" onclick="this.parentElement.classList.toggle('active')" style="background:#f1f5f9; color:#0f172a;">
                            <h3 style="color:#0f172a; margin:0;">Medicamentos</h3>
                            <span class="toggle-icon">▼</span>
                        </div>
                        <div class="form-section-content">
                            <div id="medicationsContainer">
                                <!-- Dynamic meds -->
                            </div>
                            <button type="button" class="btn btn-secondary" id="addMedicationBtn" style="background:#e2e8f0; color:#333;">+ Agregar Medicamento</button>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="form-section-header" onclick="this.parentElement.classList.toggle('active')" style="background:#f1f5f9; color:#0f172a;">
                            <h3 style="color:#0f172a; margin:0;">Indicaciones Adicionales</h3>
                            <span class="toggle-icon">▼</span>
                        </div>
                        <div class="form-section-content">
                            <div id="indicationsContainer">
                                <!-- Dynamic indications -->
                            </div>
                            <button type="button" class="btn btn-secondary" id="addIndicationBtn" style="background:#e2e8f0; color:#333;">+ Agregar Indicación</button>
                        </div>
                    </section>

                    <button type="button" class="btn btn-primary generate-btn" id="generatePdfBtn" style="background:#0ea5e9; margin-top: 20px;">Guardar Receta</button>
                </form>
            </aside>

            <!-- Preview Area -->
            <main class="preview-area" style="background:#f8fafc; border-left: 1px solid #e2e8f0;">
                <div class="preview-scale-wrapper" id="previewScaleWrapper" style="transform: scale(0.9);">
                    <div class="preview-container">
                        <div class="prescription-container" id="prescriptionPreview">
                            <!-- The PDF template starts here -->
                            <div class="prescription-header-bg">
                                <div class="header-left">
                                        <div id="previewUploadedLogo"
                                             style="display: <?php echo (!empty($configReceta['logo_base64'])) ? 'flex' : 'none'; ?>; width: 40px; height: 40px; border-radius: 4px; overflow: hidden; margin-right: 12px; background: transparent; align-items: center; justify-content: center;">
                                            <img id="previewLogoImg" src="<?php echo !empty($configReceta['logo_base64']) ? htmlspecialchars($configReceta['logo_base64']) : 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'; ?>" style="width: 100%; height: 100%; object-fit: contain;">
                                        </div>
                                        <div id="previewDefaultLogo" style="display: <?php echo (!empty($configReceta['logo_base64'])) ? 'none' : 'block'; ?>; margin-right: 12px;"></div>
                                    <span class="preview-p-docname"><?php echo htmlspecialchars($nombreDoctor); ?></span>
                                </div>
                                <div class="header-right">
                                    <div class="logo-title">
                                        <img src="estetoscopio.png" alt="Doctor Frontera Logo" onerror="this.onerror=null;this.src='logo.png';"
                                             style="width: 50px; height: 50px; object-fit: contain;">
                                        <div>
                                            <div style="font-weight: 700; font-size: 16px; line-height: 1;">DOCTOR</div>
                                            <div style="font-weight: 700; font-size: 16px; line-height: 1;">FRONTERA</div>
                                        </div>
                                    </div>
                                    <div style="font-size: 8px; margin-top: 4px;">Plataforma digital de gestión clínica</div>
                                </div>
                            </div>

                            <div class="prescription-body" style="background:#fff;">
                                <div class="doc-info-center text-center">
                                    <h1 class="preview-p-docname-blue" style="color:#1e3a8a; font-size:24px; font-weight:700;"><?php echo htmlspecialchars($nombreDoctor); ?></h1>
                                    <h2 class="preview-o-specialty" style="color:#64748b; font-size:16px;"><?php echo htmlspecialchars($especialidad); ?></h2>
                                    <div class="doc-details" style="font-size:12px; color:#475569;">
                                        Cédula Profesional: <span class="preview-o-cedula"><?php echo htmlspecialchars($cedula); ?></span><br>
                                        Tel: <span class="preview-o-phone"><?php echo htmlspecialchars($telefono); ?></span>
                                    </div>
                                </div>

                                <div class="patient-info-box" style="border:1px solid #e2e8f0; border-radius:8px; padding:15px; margin:20px 0; background:#f8fafc;">
                                    <div class="patient-row border-bottom" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #e2e8f0; font-size:12px;">
                                        <div class="col"><strong style="color:#1e293b;">Paciente:</strong> <span class="text-blue preview-p-name" style="color:#2563eb;"></span></div>
                                        <div class="divider" style="color:#cbd5e1;">|</div>
                                        <div class="col"><strong style="color:#1e293b;">Edad:</strong> <span class="preview-p-age"></span></div>
                                        <div class="divider" style="color:#cbd5e1;">|</div>
                                        <div class="col"><strong style="color:#1e293b;">Sexo:</strong> <span class="preview-p-sex"></span></div>
                                        <div class="divider" style="color:#cbd5e1;">|</div>
                                        <div class="col"><strong style="color:#1e293b;">Altura:</strong> <span class="preview-p-height"></span></div>
                                        <div class="divider" style="color:#cbd5e1;">|</div>
                                        <div class="col"><strong style="color:#1e293b;">Fecha:</strong> <span class="preview-p-date"><?php echo date('d/m/Y'); ?></span></div>
                                    </div>
                                    <div class="patient-row" style="display:flex; justify-content:flex-start; gap:20px; font-size:12px;">
                                        <div class="col"><strong style="color:#1e293b;">Alergias:</strong> <span class="preview-p-allergies"></span></div>
                                        <div class="divider" style="color:#cbd5e1;">|</div>
                                        <div class="col"><strong style="color:#1e293b;">Folio:</strong> <span class="preview-p-folio">DF-<?php echo strtoupper(substr(uniqid(), -6)); ?></span></div>
                                        <div class="col" style="display:none;"><span class="preview-p-id"></span></div>
                                    </div>
                                </div>

                                <div class="generated-note" style="font-size:10px; color:#94a3b8; text-align:center; margin-bottom:20px;">
                                    Receta generada digitalmente y almacenada en historial clínico Doctor Frontera.
                                </div>

                                <div class="medications-area" style="display:flex; gap:20px;">
                                    <div class="rx-logo" id="previewRxLogoArea" style="font-size:48px; color:#1e3a8a; font-weight:bold;">
                                        <span id="previewDefaultRx" style="display: <?php echo !empty($configReceta['rx_base64']) ? 'none' : 'inline'; ?>;">℞</span>
                                        <img id="previewUploadedRx" src="<?php echo htmlspecialchars($configReceta['rx_base64']); ?>" style="display: <?php echo !empty($configReceta['rx_base64']) ? 'inline-block' : 'none'; ?>; width: 60px; height: 60px; object-fit: contain;">
                                    </div>
                                    <div class="medications-list" id="previewMedications" style="flex:1;">
                                        <!-- Meds load here -->
                                    </div>
                                </div>

                                <div class="indications-box" style="margin-top:30px; background:#f8fafc; padding:15px; border-radius:8px;">
                                    <strong style="color:#1e293b; font-size:14px;">Indicaciones adicionales:</strong>
                                    <ul id="previewIndications" style="margin-top:10px; margin-bottom:0; padding-left:20px; color:#334155; font-size:13px;">
                                        <!-- Indications load here -->
                                    </ul>
                                </div>

                                <div class="prescription-footer" style="display:flex; justify-content:space-between; align-items:flex-end; border-top:2px solid #1e3a8a; padding-top:20px; margin-top:auto;">
                                    <div class="signature-section" style="text-align:center;">
                                        <div class="signature-img-placeholder" id="previewSignatureArea" style="height:80px; display:flex; align-items:flex-end; justify-content:center;">
                                            <span id="previewDefaultSignature" style="display: <?php echo !empty($configReceta['firma_base64']) ? 'none' : 'block'; ?>;"></span>
                                            <img id="previewUploadedSignature" src="<?php echo htmlspecialchars($configReceta['firma_base64']); ?>" style="display: <?php echo !empty($configReceta['firma_base64']) ? 'block' : 'none'; ?>; max-width: 180px; max-height: 80px; object-fit: contain;">
                                        </div>
                                        <div class="signature-line" style="border-top:1px solid #cbd5e1; width:200px; padding-top:5px; margin-top:5px;"></div>
                                    </div>
                                    <div class="qr-section" style="text-align:center;">
                                        <div style="width:80px; height:80px; background:#f1f5f9; border:1px dashed #cbd5e1; display:flex; align-items:center; justify-content:center; margin:0 auto; padding: 5px;">
                                            <span style="font-size:10px; color:#64748b; text-align:center;">QR de<br>Validación<br>al Guardar</span>
                                        </div>
                                        <div style="font-size:8px; color:#64748b; margin-top:5px; max-width:80px; margin-left:auto; margin-right:auto; line-height: 1;">
                                            El código de seguridad se genera automáticamente al presionar guardar.
                                        </div>
                                    </div>

                                    <div class="verification-section" style="text-align:right;">
                                        <div class="verif-title" style="display:flex; align-items:center; justify-content:flex-end; gap:10px; font-size:12px; color:#1e3a8a;">
                                            <img src="cruzdrfrontera.png" alt="Doctor Frontera Logo" onerror="this.onerror=null;this.src='logo.png';" style="width: 40px; height: 40px; object-fit: contain;">
                                            <strong>Verificación Digital<br>Doctor Frontera</strong>
                                        </div>
                                        <div class="verif-desc" style="font-size:9px; color:#94a3b8; margin-top:5px; text-align:right;">
                                            Documento generado electrónicamente a través de Doctor Frontera.<br>
                                            Puede verificarse mediante el código QR.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>

<!-- Historial de Recetas -->
<div class="row">
    <div class="col-12">
        <h3 class="mb-4 mt-4" style="color:white;"><i class="fas fa-history"></i> Historial de Recetas Generadas</h3>
        <?php if (isset($msg_delete)): ?>
            <div class="alert-premium <?php echo $type_delete; ?>" style="margin-bottom:20px;">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $msg_delete; ?></span>
            </div>
        <?php endif; ?>
        <div class="content-card visible" style="border: 1px solid rgba(255, 255, 255, 0.08); background: rgba(255, 255, 255, 0.03); width: 100%;">
            <div class="card-body-premium" style="width: 100%;">
                <?php if (empty($historialRecetas)): ?>
                    <div style="text-align:center; padding: 40px;">
                        <i class="fas fa-folder-open" style="font-size:3rem; color:var(--gray-500); margin-bottom:10px;"></i>
                        <p style="color:var(--gray-400);">Aún no tienes recetas creadas o almacenadas en tu historial.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive" style="width: 100%; overflow-x: auto;">
                        <table class="data-table" style="width: 100%; min-width: 800px; border-collapse: collapse; color:var(--gray-300);">
                            <thead>
                                <tr>
                                    <th style="width: 20%; padding: 16px; border-bottom: 1px solid var(--gray-700); text-align: left; font-weight:600; color: var(--gray-100);">Folio</th>
                                    <th style="width: 40%; padding: 16px; border-bottom: 1px solid var(--gray-700); text-align: left; font-weight:600; color: var(--gray-100);">Paciente</th>
                                    <th style="width: 25%; padding: 16px; border-bottom: 1px solid var(--gray-700); text-align: left; font-weight:600; color: var(--gray-100);">Fecha</th>
                                    <th style="width: 15%; padding: 16px; border-bottom: 1px solid var(--gray-700); text-align: left; font-weight:600; color: var(--gray-100);">Acciones</th>
                                </tr>

                            </thead>
                            <tbody>
                                <?php foreach ($historialRecetas as $receta): ?>
                                <tr style="transition: background 0.2s; cursor: default;" onmouseover="this.style.background='rgba(255,255,255,0.02)';" onmouseout="this.style.background='transparent';">
                                    <td style="padding: 16px; border-bottom: 1px solid var(--gray-700);"><span class="badge" style="background:rgba(14,165,233,0.15); color:#7DD3FC; padding:5px 10px; border-radius:6px;"><?php echo htmlspecialchars($receta['folio']); ?></span></td>
                                    <td style="padding: 16px; border-bottom: 1px solid var(--gray-700); color:white; font-weight:500;"><?php echo htmlspecialchars($receta['paciente_nombre']); ?></td>
                                    <td style="padding: 16px; border-bottom: 1px solid var(--gray-700);"><?php echo date('d/m/Y', strtotime($receta['fecha'])); ?></td>
                                    <td style="padding: 16px; border-bottom: 1px solid var(--gray-700);">
                                        <?php if (!empty($receta['pdf_path'])): ?>
                                            <a href="<?php echo htmlspecialchars($receta['pdf_path']); ?>" download class="tooltip" data-tooltip="Descargar PDF" style="display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; background:#0ea5e9; color:white; border-radius:6px; text-decoration:none;">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="ver-receta.php?folio=<?php echo urlencode($receta['folio']); ?>" target="_blank" class="tooltip" data-tooltip="Ver en Web" style="display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; background:#8b5cf6; color:white; border-radius:6px; text-decoration:none; margin-left:8px;">
                                            <i class="fas fa-qrcode"></i>
                                        </a>
                                        <form method="POST" style="display:inline; margin-left:8px;" onsubmit="return confirm('¿Seguro que desea eliminar esta receta del historial? Esta acción es irreversible y el código QR de este archivo dejará de funcionar en la web.');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="receta_id" value="<?php echo $receta['id']; ?>">
                                            <button type="submit" class="tooltip" data-tooltip="Eliminar" style="display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; background:#ef4444; color:white; border:none; border-radius:6px; cursor:pointer;">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script type="module" crossorigin src="assets/js/receta-app.js?v=<?php echo time(); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Escuchar botón de remover logo
    const removeLogoBtn = document.getElementById('removeLogoBtn');
    const removeLogoFlag = document.getElementById('removeLogoFlag');
    const previewUploadedLogo = document.getElementById('previewUploadedLogo');
    const previewDefaultLogo = document.getElementById('previewDefaultLogo');
    
    if (removeLogoBtn) {
        removeLogoBtn.addEventListener('click', () => {
            // Activar la bandera para que PHP sepa que debe borrar el logo
            removeLogoFlag.value = '1';
            
            // Si había archivo subido en este momento, lo quitamos
            const fileInput = document.getElementById('doctorLogoUpload');
            if (fileInput) fileInput.value = '';
            
            // Ocultar la imagen visualmente
            if (previewUploadedLogo) {
                const img = previewUploadedLogo.querySelector('img');
                if (img) img.src = '';
                previewUploadedLogo.style.display = 'none';
            }
            if (previewDefaultLogo) {
                previewDefaultLogo.style.display = 'flex';
            }
        });
    }

    // Interceptamos fetch para agregar el parámetro de remover logo ya que el JS principal no es editable
    const originalFetch = window.fetch;
    window.fetch = async function() {
        if (arguments[0] === 'perfil/ajax_guardar_receta.php' && arguments[1] && arguments[1].body instanceof FormData) {
            const flagVal = document.getElementById('removeLogoFlag') ? document.getElementById('removeLogoFlag').value : '0';
            arguments[1].body.append('removeLogoFlag', flagVal);
        }
        return originalFetch.apply(this, arguments);
    };
});

window.addEventListener('recetaGuardada', function() {
    window.location.href = 'mi-perfil.php?section=generar-receta';
});
</script>

<style>
.tooltip {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}
.tooltip:hover {
    transform: translateY(-2px);
    opacity: 0.9;
}
.tooltip:hover::after {
    content: attr(data-tooltip);
    position: absolute;
    bottom: 110%; left: 50%;
    transform: translateX(-50%);
    background: rgba(0,0,0,0.8);
    color: #fff;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
    white-space: nowrap;
    z-index: 99;
}
</style>

