<?php
/**
 * Mi Información - Premium Design
 * Edición de datos personales del usuario con diseño inmersivo
 */

// Asegurarse de que las variables estén disponibles
if (!isset($db)) {
    $db = getDB();
}

if (!isset($currentUser)) {
    $currentUser = getCurrentUser();
}

// PROCESAR FORMULARIO PRIMERO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_info') {

    error_log("=== INICIO PROCESAMIENTO ===");
    error_log("POST: " . print_r($_POST, true));

    $errores = [];

    try {
        // Sanitizar datos
        $nombre = trim(sanitize($_POST['nombre'] ?? ''));
        $apellido = trim(sanitize($_POST['apellido'] ?? ''));
        $email = trim(sanitize($_POST['email'] ?? ''));
        $telefono = trim(sanitize($_POST['telefono'] ?? ''));

        // Validaciones
        if (empty($nombre)) $errores[] = 'El nombre es obligatorio';
        if (empty($apellido)) $errores[] = 'El apellido es obligatorio';
        if (empty($email)) $errores[] = 'El email es obligatorio';

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El formato del email no es válido';
        }

        // Verificar email duplicado
        if (empty($errores)) {
            $emailCheck = $db->selectOne(
                "SELECT id FROM usuarios WHERE email = ? AND id != ?",
                [$email, $currentUser['id']]
            );

            if ($emailCheck) {
                $errores[] = 'El email ya está registrado por otro usuario';
            }
        }

        // Si no hay errores, procesar
        if (empty($errores)) {
            // Manejar foto
            $fotoNueva = $currentUser['foto_perfil'];

            // Eliminar foto si se marcó el checkbox
            if (isset($_POST['eliminar_foto']) && $_POST['eliminar_foto'] == '1') {
                if ($fotoNueva && file_exists(UPLOAD_PATH . $fotoNueva)) {
                    @unlink(UPLOAD_PATH . $fotoNueva);
                }
                $fotoNueva = null;
            }

            // Subir nueva foto
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['foto_perfil'], 'perfiles', ALLOWED_IMAGE_TYPES);

                if ($upload['success']) {
                    // Eliminar foto anterior
                    if ($fotoNueva && file_exists(UPLOAD_PATH . $fotoNueva)) {
                        @unlink(UPLOAD_PATH . $fotoNueva);
                    }
                    $fotoNueva = $upload['path'];
                } else {
                    $errores[] = $upload['message'];
                }
            }

            if (empty($errores)) {
                // Preparar query
                $query = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, telefono = ?, foto_perfil = ?, updated_at = NOW() WHERE id = ?";
                $params = [$nombre, $apellido, $email, $telefono, $fotoNueva, $currentUser['id']];

                // Si hay contraseña nueva
                if (!empty($_POST['password'])) {
                    $password = $_POST['password'];
                    $confirm = $_POST['password_confirm'] ?? '';

                    if (strlen($password) < 6) {
                        $errores[] = 'La contraseña debe tener al menos 6 caracteres';
                    } elseif ($password !== $confirm) {
                        $errores[] = 'Las contraseñas no coinciden';
                    } else {
                        $query = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, telefono = ?, foto_perfil = ?, password = ?, updated_at = NOW() WHERE id = ?";
                        $params = [$nombre, $apellido, $email, $telefono, $fotoNueva, hashPassword($password), $currentUser['id']];
                    }
                }

                // Ejecutar actualización
                if (empty($errores)) {
                    error_log("Ejecutando query: $query");
                    error_log("Params: " . print_r($params, true));

                    $result = $db->execute($query, $params);
                    error_log("Resultado: " . ($result ? 'TRUE' : 'FALSE'));

                    if ($result) {
                        // SI ES PROFESIONAL DE SALUD, sincronizar con medicos_perfiles
                        if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
                            $medicoId = $db->selectOne(
                                "SELECT id FROM medicos WHERE usuario_id = ?",
                                [$currentUser['id']]
                            );

                            if ($medicoId) {
                                $db->execute(
                                    "UPDATE medicos_perfiles
                                     SET celular_publico = ?, foto_perfil = ?
                                     WHERE medico_id = ?",
                                    [$telefono, $fotoNueva, $medicoId['id']]
                                );

                                $db->execute(
                                    "UPDATE medicos
                                     SET foto_perfil = ?
                                     WHERE id = ?",
                                    [$fotoNueva, $medicoId['id']]
                                );
                            }
                        }

                        // Actualizar TODA la sesión
                        $nuevosDatos = $db->selectOne("SELECT * FROM usuarios WHERE id = ?", [$currentUser['id']]);
                        error_log("Nuevos datos: " . print_r($nuevosDatos, true));

                        $_SESSION['user'] = $nuevosDatos;
                        $_SESSION['user_id'] = $nuevosDatos['id'];
                        $_SESSION['user_email'] = $nuevosDatos['email'];
                        $_SESSION['user_nombre'] = $nuevosDatos['nombre'];
                        $_SESSION['user_apellido'] = $nuevosDatos['apellido'];
                        $_SESSION['user_rol'] = $nuevosDatos['rol_id'];
                        $_SESSION['user_foto'] = $nuevosDatos['foto_perfil'];

                        $_SESSION['alert_message'] = 'Información actualizada correctamente';
                        $_SESSION['alert_type'] = 'success';

                        error_log("=== SESIÓN ACTUALIZADA ===");

                        if (ob_get_length()) ob_clean();

                        header('Location: mi-perfil.php?section=mi-informacion&updated=' . time());
                        exit();
                    } else {
                        error_log("ERROR: No se pudo ejecutar la query");
                        $errores[] = 'Error al actualizar en la base de datos';
                    }
                }
            }
        }

    } catch (Exception $e) {
        error_log("EXCEPCIÓN: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $errores[] = 'Error: ' . $e->getMessage();
    }

    if (!empty($errores)) {
        error_log("ERRORES: " . print_r($errores, true));
        $_SESSION['alert_message'] = implode('<br>', $errores);
        $_SESSION['alert_type'] = 'danger';
    }
}

// Recargar datos actuales
$currentUser = getCurrentUser();

error_log("=== DATOS ACTUALES PARA MOSTRAR ===");
error_log("Current User: " . print_r($currentUser, true));

// Mostrar alertas
$alertMessage = $_SESSION['alert_message'] ?? null;
$alertType = $_SESSION['alert_type'] ?? 'info';
unset($_SESSION['alert_message'], $_SESSION['alert_type']);

// Rol info
$roles = [1 => 'Administrador', 2 => 'Médico', 3 => 'Paciente', 4 => 'Veterinario'];
$roleIcons = [1 => 'fa-shield-alt', 2 => 'fa-user-md', 3 => 'fa-user', 4 => 'fa-paw'];
$roleColors = [1 => 'admin', 2 => 'medico', 3 => 'paciente', 4 => 'veterinario'];
?>

<style>
/* ========================================
   Mi Información - Premium Form Styles
======================================== */

/* Layout Grid */
.form-layout {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 28px;
}

@media (max-width: 1200px) {
    .form-layout {
        grid-template-columns: 1fr;
    }
}

/* Premium Alert */
.alert-premium-form {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    border-radius: 16px;
    margin-bottom: 28px;
    animation: slideDown 0.4s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-premium-form.success {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.alert-premium-form.success i {
    color: var(--success);
}

.alert-premium-form.success .alert-content {
    color: #6EE7B7;
}

.alert-premium-form.danger {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.25);
}

.alert-premium-form.danger i {
    color: var(--error);
}

.alert-premium-form.danger .alert-content {
    color: #FCA5A5;
}

.alert-premium-form i.alert-icon {
    font-size: 1.5rem;
}

.alert-content {
    flex: 1;
}

.alert-close {
    background: none;
    border: none;
    color: var(--gray-400);
    cursor: pointer;
    padding: 8px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.alert-close:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
}

/* Form Card Premium */
.form-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    overflow: hidden;
    margin-bottom: 28px;
    transition: all 0.4s ease;
}

.form-card:hover {
    border-color: rgba(255, 255, 255, 0.12);
}

.form-card-header {
    padding: 24px 28px;
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.1) 0%,
        rgba(139, 92, 246, 0.05) 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 14px;
}

.form-card-header.purple {
    background: linear-gradient(135deg,
        rgba(139, 92, 246, 0.1) 0%,
        rgba(14, 165, 233, 0.05) 100%);
}

.form-card-header.green {
    background: linear-gradient(135deg,
        rgba(16, 185, 129, 0.1) 0%,
        rgba(14, 165, 233, 0.05) 100%);
}

.form-card-header.orange {
    background: linear-gradient(135deg,
        rgba(245, 158, 11, 0.1) 0%,
        rgba(14, 165, 233, 0.05) 100%);
}

.form-card-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
    box-shadow: 0 8px 20px rgba(14, 165, 233, 0.25);
}

.form-card-icon.purple {
    background: linear-gradient(135deg, var(--accent), #7C3AED);
    box-shadow: 0 8px 20px rgba(139, 92, 246, 0.25);
}

.form-card-icon.green {
    background: linear-gradient(135deg, var(--success), #059669);
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25);
}

.form-card-icon.orange {
    background: linear-gradient(135deg, var(--warning), #D97706);
    box-shadow: 0 8px 20px rgba(245, 158, 11, 0.25);
}

.form-card-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
    margin: 0;
}

.form-card-subtitle {
    font-size: 0.8rem;
    color: var(--gray-400);
    margin-top: 2px;
}

.form-card-body {
    padding: 28px;
}

/* Form Grid */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 24px;
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}

.form-grid.single {
    grid-template-columns: 1fr;
}

/* Premium Form Group */
.form-group-premium {
    position: relative;
}

.form-group-premium.full-width {
    grid-column: 1 / -1;
}

.form-label-premium {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--gray-300);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 10px;
}

.form-label-premium i {
    color: var(--primary);
    font-size: 0.9rem;
}

.form-label-premium .required {
    color: var(--error);
    font-weight: 700;
}

/* Premium Input */
.form-input-premium {
    width: 100%;
    padding: 16px 20px;
    background: rgba(255, 255, 255, 0.03);
    border: 2px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    color: white;
    font-size: 0.95rem;
    font-family: inherit;
    transition: all 0.3s ease;
}

.form-input-premium::placeholder {
    color: var(--gray-500);
}

.form-input-premium:hover {
    border-color: rgba(255, 255, 255, 0.15);
    background: rgba(255, 255, 255, 0.05);
}

.form-input-premium:focus {
    outline: none;
    border-color: var(--primary);
    background: rgba(14, 165, 233, 0.05);
    box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
}

.form-input-premium.error {
    border-color: var(--error);
    background: rgba(239, 68, 68, 0.05);
}

.form-input-premium.error:focus {
    box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
}

.form-input-premium.success {
    border-color: var(--success);
}

/* Input with Icon */
.input-with-icon {
    position: relative;
}

.input-with-icon .form-input-premium {
    padding-left: 52px;
}

.input-icon {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray-500);
    font-size: 1rem;
    transition: color 0.3s ease;
}

.input-with-icon:focus-within .input-icon {
    color: var(--primary);
}

/* Form Helper */
.form-helper {
    font-size: 0.75rem;
    color: var(--gray-500);
    margin-top: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.form-helper i {
    font-size: 0.7rem;
}

.form-helper.error {
    color: var(--error);
}

/* Photo Upload Section */
.photo-upload-section {
    display: flex;
    align-items: center;
    gap: 28px;
}

@media (max-width: 640px) {
    .photo-upload-section {
        flex-direction: column;
        text-align: center;
    }
}

.photo-preview-wrapper {
    position: relative;
    flex-shrink: 0;
}

.photo-preview {
    width: 140px;
    height: 140px;
    border-radius: 24px;
    object-fit: cover;
    border: 4px solid rgba(255, 255, 255, 0.1);
    background: linear-gradient(135deg, var(--primary), var(--accent));
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.3);
    transition: all 0.4s ease;
}

.photo-preview:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}

.photo-placeholder {
    width: 140px;
    height: 140px;
    border-radius: 24px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: white;
    box-shadow: 0 16px 40px rgba(14, 165, 233, 0.3);
    position: relative;
    overflow: hidden;
}

.photo-placeholder::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%) rotate(45deg); }
    100% { transform: translateX(100%) rotate(45deg); }
}

.photo-upload-info {
    flex: 1;
}

.photo-upload-title {
    font-size: 1rem;
    font-weight: 600;
    color: white;
    margin-bottom: 8px;
}

.photo-upload-desc {
    font-size: 0.875rem;
    color: var(--gray-400);
    margin-bottom: 16px;
    line-height: 1.5;
}

/* Custom File Upload */
.file-upload-wrapper {
    position: relative;
    margin-bottom: 16px;
}

.file-upload-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 24px;
    background: rgba(255, 255, 255, 0.05);
    border: 2px dashed rgba(255, 255, 255, 0.15);
    border-radius: 14px;
    color: var(--gray-300);
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-upload-btn:hover {
    background: rgba(14, 165, 233, 0.1);
    border-color: var(--primary);
    color: white;
}

.file-upload-btn i {
    color: var(--primary);
}

.file-upload-input {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

/* Delete Photo Checkbox */
.delete-photo-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    background: rgba(239, 68, 68, 0.05);
    border: 1px solid rgba(239, 68, 68, 0.2);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.delete-photo-option:hover {
    background: rgba(239, 68, 68, 0.1);
    border-color: rgba(239, 68, 68, 0.3);
}

.delete-photo-option input {
    width: 18px;
    height: 18px;
    accent-color: var(--error);
    cursor: pointer;
}

.delete-photo-option span {
    color: #FCA5A5;
    font-size: 0.875rem;
    font-weight: 500;
}

/* Password Info Alert */
.password-info {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    background: rgba(14, 165, 233, 0.08);
    border: 1px solid rgba(14, 165, 233, 0.2);
    border-radius: 14px;
    margin-bottom: 24px;
}

.password-info i {
    color: var(--primary);
    font-size: 1.2rem;
}

.password-info span {
    color: var(--gray-300);
    font-size: 0.875rem;
}

/* Password Strength Indicator */
.password-strength {
    display: flex;
    gap: 6px;
    margin-top: 10px;
}

.strength-bar {
    flex: 1;
    height: 4px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 2px;
    transition: background 0.3s ease;
}

.strength-bar.active.weak {
    background: var(--error);
}

.strength-bar.active.medium {
    background: var(--warning);
}

.strength-bar.active.strong {
    background: var(--success);
}

/* Sidebar Cards */
.sidebar-form-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

/* Account Info Card */
.account-info-card {
    background: linear-gradient(135deg,
        rgba(139, 92, 246, 0.08) 0%,
        rgba(14, 165, 233, 0.05) 100%);
    border: 1px solid rgba(139, 92, 246, 0.15);
    border-radius: 24px;
    overflow: hidden;
}

.account-info-header {
    padding: 24px;
    text-align: center;
    background: linear-gradient(135deg,
        rgba(14, 165, 233, 0.15) 0%,
        rgba(139, 92, 246, 0.1) 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.account-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid rgba(255, 255, 255, 0.2);
    margin-bottom: 16px;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3);
}

.account-avatar-placeholder {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    margin: 0 auto 16px;
    box-shadow: 0 12px 30px rgba(14, 165, 233, 0.3);
}

.account-name {
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
    margin-bottom: 8px;
}

.account-role {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.account-role.admin {
    background: rgba(239, 68, 68, 0.15);
    color: #FCA5A5;
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.account-role.medico {
    background: rgba(16, 185, 129, 0.15);
    color: #6EE7B7;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.account-role.paciente {
    background: rgba(14, 165, 233, 0.15);
    color: #7DD3FC;
    border: 1px solid rgba(14, 165, 233, 0.3);
}

.account-role.veterinario {
    background: rgba(245, 158, 11, 0.15);
    color: #FCD34D;
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.account-info-body {
    padding: 24px;
}

.account-info-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
}

.account-info-item:last-child {
    border-bottom: none;
}

.account-info-label {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.8rem;
    color: var(--gray-400);
}

.account-info-label i {
    color: var(--primary);
    width: 16px;
}

.account-info-value {
    font-size: 0.875rem;
    color: white;
    font-weight: 500;
}

.account-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
}

.account-status.active {
    background: rgba(16, 185, 129, 0.15);
    color: #6EE7B7;
}

.account-status.inactive {
    background: rgba(239, 68, 68, 0.15);
    color: #FCA5A5;
}

/* Save Actions Card */
.save-actions-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 24px;
}

.save-actions-title {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 0.1em;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.save-actions-title i {
    color: var(--primary);
}

/* Premium Buttons */
.btn-premium {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    padding: 18px 24px;
    border: none;
    border-radius: 14px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
}

.btn-premium:hover::before {
    left: 100%;
}

.btn-premium.primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    box-shadow: 0 8px 25px rgba(14, 165, 233, 0.35);
}

.btn-premium.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(14, 165, 233, 0.45);
}

.btn-premium.primary:active {
    transform: translateY(0);
}

.btn-premium.primary:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none;
}

.btn-premium.secondary {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--gray-300);
}

.btn-premium.secondary:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.2);
    color: white;
}

.btn-actions-stack {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* Tips Card */
.tips-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 24px;
}

.tips-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.9rem;
    font-weight: 700;
    color: white;
    margin-bottom: 16px;
}

.tips-title i {
    color: var(--warning);
}

.tips-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.tips-list li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px 0;
    font-size: 0.85rem;
    color: var(--gray-400);
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.tips-list li:last-child {
    border-bottom: none;
}

.tips-list li i {
    color: var(--success);
    font-size: 0.75rem;
    margin-top: 3px;
}
</style>

<?php if ($alertMessage): ?>
<div class="alert-premium-form <?php echo $alertType === 'success' ? 'success' : 'danger'; ?>" id="alertForm">
    <i class="fas fa-<?php echo $alertType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> alert-icon"></i>
    <div class="alert-content"><?php echo $alertMessage; ?></div>
    <button type="button" class="alert-close" onclick="this.parentElement.remove()">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="formInfo" class="form-layout">
    <input type="hidden" name="action" value="update_info">

    <!-- Main Form Column -->
    <div class="main-form-column">
        <!-- Personal Information Card -->
        <div class="form-card content-card visible">
            <div class="form-card-header">
                <div class="form-card-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <h3 class="form-card-title">Informacion Personal</h3>
                    <p class="form-card-subtitle">Datos basicos de tu cuenta</p>
                </div>
            </div>
            <div class="form-card-body">
                <div class="form-grid">
                    <div class="form-group-premium">
                        <label class="form-label-premium">
                            <i class="fas fa-user"></i>
                            Nombre <span class="required">*</span>
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="nombre" class="form-input-premium"
                                   value="<?php echo htmlspecialchars($currentUser['nombre']); ?>"
                                   placeholder="Tu nombre" required>
                        </div>
                    </div>

                    <div class="form-group-premium">
                        <label class="form-label-premium">
                            <i class="fas fa-user"></i>
                            Apellido <span class="required">*</span>
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="apellido" class="form-input-premium"
                                   value="<?php echo htmlspecialchars($currentUser['apellido']); ?>"
                                   placeholder="Tu apellido" required>
                        </div>
                    </div>

                    <div class="form-group-premium">
                        <label class="form-label-premium">
                            <i class="fas fa-envelope"></i>
                            Correo Electronico <span class="required">*</span>
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" name="email" class="form-input-premium"
                                   value="<?php echo htmlspecialchars($currentUser['email']); ?>"
                                   placeholder="correo@ejemplo.com" required>
                        </div>
                    </div>

                    <div class="form-group-premium">
                        <label class="form-label-premium">
                            <i class="fas fa-phone"></i>
                            Telefono
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-phone input-icon"></i>
                            <input type="tel" name="telefono" class="form-input-premium"
                                   value="<?php echo htmlspecialchars($currentUser['telefono'] ?? ''); ?>"
                                   placeholder="+52 123 456 7890">
                        </div>
                        <p class="form-helper">
                            <i class="fas fa-info-circle"></i>
                            Opcional. Usado para contacto de emergencia
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Photo Card -->
        <div class="form-card content-card visible">
            <div class="form-card-header purple">
                <div class="form-card-icon purple">
                    <i class="fas fa-camera"></i>
                </div>
                <div>
                    <h3 class="form-card-title">Foto de Perfil</h3>
                    <p class="form-card-subtitle">Personaliza tu imagen</p>
                </div>
            </div>
            <div class="form-card-body">
                <div class="photo-upload-section">
                    <div class="photo-preview-wrapper">
                        <?php if (!empty($currentUser['foto_perfil'])): ?>
                            <img src="<?php echo UPLOAD_URL . $currentUser['foto_perfil']; ?>?t=<?php echo time(); ?>"
                                 id="foto-preview" class="photo-preview" alt="Foto de perfil">
                        <?php else: ?>
                            <div id="foto-preview" class="photo-placeholder">
                                <i class="fas <?php echo $roleIcons[$currentUser['rol_id']] ?? 'fa-user'; ?>"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="photo-upload-info">
                        <h4 class="photo-upload-title">Cambia tu foto de perfil</h4>
                        <p class="photo-upload-desc">
                            Sube una imagen clara de tu rostro. Formatos aceptados: JPG, PNG o GIF.
                            Tamano maximo: 2MB.
                        </p>

                        <div class="file-upload-wrapper">
                            <label class="file-upload-btn">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Seleccionar imagen
                                <input type="file" name="foto_perfil" class="file-upload-input"
                                       accept="image/*" id="input-foto">
                            </label>
                        </div>

                        <?php if (!empty($currentUser['foto_perfil'])): ?>
                        <label class="delete-photo-option">
                            <input type="checkbox" name="eliminar_foto" value="1" id="eliminar-foto">
                            <span><i class="fas fa-trash-alt"></i> Eliminar foto actual</span>
                        </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="form-card content-card visible">
            <div class="form-card-header orange">
                <div class="form-card-icon orange">
                    <i class="fas fa-lock"></i>
                </div>
                <div>
                    <h3 class="form-card-title">Cambiar Contrasena</h3>
                    <p class="form-card-subtitle">Actualiza tu contrasena de acceso</p>
                </div>
            </div>
            <div class="form-card-body">
                <div class="password-info">
                    <i class="fas fa-info-circle"></i>
                    <span>Deja estos campos vacios si no deseas cambiar tu contrasena actual.</span>
                </div>

                <div class="form-grid">
                    <div class="form-group-premium">
                        <label class="form-label-premium">
                            <i class="fas fa-key"></i>
                            Nueva Contrasena
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" name="password" class="form-input-premium"
                                   id="password" minlength="6" placeholder="Minimo 6 caracteres">
                        </div>
                        <div class="password-strength" id="passwordStrength">
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                        </div>
                    </div>

                    <div class="form-group-premium">
                        <label class="form-label-premium">
                            <i class="fas fa-key"></i>
                            Confirmar Contrasena
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" name="password_confirm" class="form-input-premium"
                                   id="password_confirm" placeholder="Repite la contrasena">
                        </div>
                        <p class="form-helper" id="passwordMatch"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Column -->
    <div class="sidebar-form-stack">
        <!-- Account Info Card -->
        <div class="account-info-card content-card visible">
            <div class="account-info-header">
                <?php if (!empty($currentUser['foto_perfil'])): ?>
                    <img src="<?php echo UPLOAD_URL . $currentUser['foto_perfil']; ?>?t=<?php echo time(); ?>"
                         class="account-avatar" alt="Avatar">
                <?php else: ?>
                    <div class="account-avatar-placeholder">
                        <i class="fas <?php echo $roleIcons[$currentUser['rol_id']] ?? 'fa-user'; ?>"></i>
                    </div>
                <?php endif; ?>
                <h4 class="account-name"><?php echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); ?></h4>
                <span class="account-role <?php echo $roleColors[$currentUser['rol_id']] ?? 'paciente'; ?>">
                    <i class="fas <?php echo $roleIcons[$currentUser['rol_id']] ?? 'fa-user'; ?>"></i>
                    <?php echo $roles[$currentUser['rol_id']] ?? 'Usuario'; ?>
                </span>
            </div>
            <div class="account-info-body">
                <div class="account-info-item">
                    <span class="account-info-label">
                        <i class="fas fa-shield-alt"></i>
                        Estado
                    </span>
                    <span class="account-status <?php echo ($currentUser['activo'] ?? 1) ? 'active' : 'inactive'; ?>">
                        <i class="fas fa-<?php echo ($currentUser['activo'] ?? 1) ? 'check' : 'times'; ?>"></i>
                        <?php echo ($currentUser['activo'] ?? 1) ? 'Activa' : 'Inactiva'; ?>
                    </span>
                </div>
                <div class="account-info-item">
                    <span class="account-info-label">
                        <i class="fas fa-calendar"></i>
                        Miembro desde
                    </span>
                    <span class="account-info-value">
                        <?php echo date('d/m/Y', strtotime($currentUser['created_at'] ?? 'now')); ?>
                    </span>
                </div>
                <div class="account-info-item">
                    <span class="account-info-label">
                        <i class="fas fa-sync"></i>
                        Actualizado
                    </span>
                    <span class="account-info-value">
                        <?php echo date('d/m/Y', strtotime($currentUser['updated_at'] ?? 'now')); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Save Actions Card -->
        <div class="save-actions-card content-card visible">
            <h4 class="save-actions-title">
                <i class="fas fa-save"></i>
                Guardar Cambios
            </h4>
            <div class="btn-actions-stack">
                <button type="submit" class="btn-premium primary" id="btnGuardar">
                    <i class="fas fa-save"></i>
                    Guardar Cambios
                </button>
                <a href="?section=vista-previa" class="btn-premium secondary">
                    <i class="fas fa-times"></i>
                    Cancelar
                </a>
            </div>
        </div>

        <!-- Tips Card -->
        <div class="tips-card content-card visible">
            <h4 class="tips-title">
                <i class="fas fa-lightbulb"></i>
                Consejos
            </h4>
            <ul class="tips-list">
                <li>
                    <i class="fas fa-check"></i>
                    <span>Usa una foto profesional para generar confianza</span>
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    <span>Manten tu email actualizado para notificaciones</span>
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    <span>Usa una contrasena segura con numeros y simbolos</span>
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    <span>Agrega tu telefono para contacto directo</span>
                </li>
            </ul>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto dismiss alert
    const alertForm = document.getElementById('alertForm');
    if (alertForm) {
        setTimeout(() => {
            if (typeof gsap !== 'undefined') {
                gsap.to(alertForm, {
                    opacity: 0,
                    y: -20,
                    duration: 0.4,
                    onComplete: () => alertForm.remove()
                });
            } else {
                alertForm.remove();
            }
        }, 5000);
    }

    // Photo preview
    document.getElementById('input-foto')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        if (file.size > 2 * 1024 * 1024) {
            if (typeof showToast !== 'undefined') {
                showToast('El archivo es muy grande. Maximo 2MB', 'error');
            } else {
                alert('El archivo es muy grande. Maximo 2MB');
            }
            this.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('foto-preview');
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.id = 'foto-preview';
                img.className = 'photo-preview';
                img.alt = 'Foto de perfil';
                preview.replaceWith(img);
            }

            // Animate
            if (typeof gsap !== 'undefined') {
                gsap.from('#foto-preview', {
                    scale: 0.8,
                    opacity: 0,
                    duration: 0.4,
                    ease: 'back.out(1.7)'
                });
            }
        };
        reader.readAsDataURL(file);
    });

    // Password strength indicator
    const passwordInput = document.getElementById('password');
    const strengthBars = document.querySelectorAll('.strength-bar');

    passwordInput?.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;

        if (password.length >= 6) strength++;
        if (password.length >= 8) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^a-zA-Z0-9]/.test(password)) strength++;

        strengthBars.forEach((bar, index) => {
            bar.classList.remove('active', 'weak', 'medium', 'strong');
            if (index < strength) {
                bar.classList.add('active');
                if (strength <= 1) bar.classList.add('weak');
                else if (strength <= 2) bar.classList.add('medium');
                else bar.classList.add('strong');
            }
        });
    });

    // Password match indicator
    const confirmInput = document.getElementById('password_confirm');
    const matchIndicator = document.getElementById('passwordMatch');

    function checkPasswordMatch() {
        const password = passwordInput?.value;
        const confirm = confirmInput?.value;

        if (!confirm) {
            matchIndicator.innerHTML = '';
            matchIndicator.classList.remove('error');
            return;
        }

        if (password === confirm) {
            matchIndicator.innerHTML = '<i class="fas fa-check"></i> Las contrasenas coinciden';
            matchIndicator.style.color = 'var(--success)';
            matchIndicator.classList.remove('error');
        } else {
            matchIndicator.innerHTML = '<i class="fas fa-times"></i> Las contrasenas no coinciden';
            matchIndicator.style.color = 'var(--error)';
            matchIndicator.classList.add('error');
        }
    }

    confirmInput?.addEventListener('input', checkPasswordMatch);
    passwordInput?.addEventListener('input', checkPasswordMatch);

    // Form validation
    document.getElementById('formInfo').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirm = document.getElementById('password_confirm').value;

        if (password && password !== confirm) {
            e.preventDefault();
            if (typeof showToast !== 'undefined') {
                showToast('Las contrasenas no coinciden', 'error');
            } else {
                alert('Las contrasenas no coinciden');
            }
            return false;
        }

        if (password && password.length < 6) {
            e.preventDefault();
            if (typeof showToast !== 'undefined') {
                showToast('La contrasena debe tener al menos 6 caracteres', 'error');
            } else {
                alert('La contrasena debe tener al menos 6 caracteres');
            }
            return false;
        }

        const btn = document.getElementById('btnGuardar');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    });

    // Card animations
    const cards = document.querySelectorAll('.content-card');
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.classList.add('visible');
        }, 100 + (index * 80));
    });

    // Input focus animations
    document.querySelectorAll('.form-input-premium').forEach(input => {
        input.addEventListener('focus', function() {
            if (typeof gsap !== 'undefined') {
                gsap.to(this, {
                    scale: 1.01,
                    duration: 0.2,
                    ease: 'power2.out'
                });
            }
        });

        input.addEventListener('blur', function() {
            if (typeof gsap !== 'undefined') {
                gsap.to(this, {
                    scale: 1,
                    duration: 0.2,
                    ease: 'power2.out'
                });
            }
        });
    });
});

console.log('Mi Informacion - Premium Form loaded');
</script>
