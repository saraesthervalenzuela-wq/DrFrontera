<?php
/**
 * Página de registro de usuarios - Doctor Frontera
 * Rediseño 3D Inmersivo con Three.js/Vanta.js NET
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Si ya está logueado, redirigir
if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$formData = [
    'nombre' => '',
    'apellido' => '',
    'email' => '',
    'telefono' => '',
    'tipo_usuario' => 'usuario'
];

// Procesar formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['nombre'] = sanitize($_POST['nombre'] ?? '');
    $formData['apellido'] = sanitize($_POST['apellido'] ?? '');
    $formData['email'] = sanitize($_POST['email'] ?? '');
    $formData['telefono'] = sanitize($_POST['telefono'] ?? '');
    $formData['tipo_usuario'] = $_POST['tipo_usuario'] ?? 'usuario';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $acepta_terminos = isset($_POST['acepta_terminos']);

    // Validaciones
    if (empty($formData['nombre'])) {
        $errors[] = 'El nombre es obligatorio';
    }

    if (empty($formData['apellido'])) {
        $errors[] = 'El apellido es obligatorio';
    }

    if (empty($formData['email'])) {
        $errors[] = 'El email es obligatorio';
    } elseif (!isValidEmail($formData['email'])) {
        $errors[] = 'Por favor, ingrese un email válido';
    }

    if (empty($password)) {
        $errors[] = 'La contraseña es obligatoria';
    } elseif (strlen($password) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Las contraseñas no coinciden';
    }

    if (!$acepta_terminos) {
        $errors[] = 'Debe aceptar los términos y condiciones';
    }

    // Si no hay errores, crear usuario
    if (empty($errors)) {
        $rol_id = ($formData['tipo_usuario'] === 'medico') ? ROLE_MEDICO : ROLE_USUARIO;

        $result = createUser(
            $formData['email'],
            $password,
            $formData['nombre'],
            $formData['apellido'],
            $rol_id,
            $formData['telefono']
        );

        if ($result['success']) {
            if ($formData['tipo_usuario'] === 'medico') {
                createMedicoProfile($result['user_id'], []);
            }

            setFlashMessage('success', 'Registro exitoso. Puede iniciar sesión ahora.');
            redirect('login.php');
        } else {
            $errors[] = $result['message'];
        }
    }
}

$pageTitle = 'Registro';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>

    <!-- Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <!-- Three.js & Vanta.js NET -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanta@latest/dist/vanta.net.min.js"></script>

    <!-- GSAP -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>

    <style>
        /* ========================================
           CSS Variables - Design System
        ======================================== */
        :root {
            /* Colores - Paciente (Azul) */
            --patient-primary: #0EA5E9;
            --patient-dark: #0369A1;
            --patient-light: #38BDF8;
            --patient-bg: rgba(14, 165, 233, 0.1);

            /* Colores - Médico (Verde/Esmeralda) */
            --doctor-primary: #10B981;
            --doctor-dark: #059669;
            --doctor-light: #34D399;
            --doctor-bg: rgba(16, 185, 129, 0.1);

            /* Colores de estado */
            --success: #10B981;
            --error: #EF4444;
            --warning: #F59E0B;

            /* Neutros */
            --white: #FFFFFF;
            --gray-50: #F8FAFC;
            --gray-100: #F1F5F9;
            --gray-200: #E2E8F0;
            --gray-300: #CBD5E1;
            --gray-400: #94A3B8;
            --gray-500: #64748B;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1E293B;
            --gray-900: #0F172A;

            /* Tipografía */
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;

            /* Espaciado */
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;

            /* Transiciones */
            --transition-fast: 150ms ease;
            --transition-base: 250ms ease;
            --transition-slow: 400ms cubic-bezier(0.4, 0, 0.2, 1);

            /* Modo actual */
            --current-primary: var(--patient-primary);
            --current-dark: var(--patient-dark);
            --current-light: var(--patient-light);
        }

        /* ========================================
           Reset & Base
        ======================================== */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: 16px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-family);
            background: linear-gradient(135deg, #0a192f 0%, #112240 50%, #0a192f 100%);
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--white);
        }

        /* ========================================
           3D Background - NET Effect
        ======================================== */
        #vanta-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(ellipse at center, transparent 0%, rgba(0, 0, 0, 0.5) 100%);
            z-index: 1;
            pointer-events: none;
        }

        /* ========================================
           Main Layout
        ======================================== */
        .register-wrapper {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 40px 20px;
        }

        /* ========================================
           Register Card - Glassmorphism
        ======================================== */
        .register-card {
            width: 100%;
            max-width: 520px;
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: var(--radius-xl);
            box-shadow:
                0 25px 50px -12px rgba(0, 0, 0, 0.6),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset;
            overflow: hidden;
            transform: translateY(40px);
            opacity: 0;
        }

        .register-card.loaded {
            opacity: 1;
            transform: translateY(0);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ========================================
           Card Header
        ======================================== */
        .card-header {
            padding: 36px 40px 28px;
            text-align: center;
            position: relative;
            background: linear-gradient(135deg,
                rgba(14, 165, 233, 0.15) 0%,
                rgba(139, 92, 246, 0.1) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: background 0.5s ease;
        }

        .card-header.doctor-mode {
            background: linear-gradient(135deg,
                rgba(16, 185, 129, 0.15) 0%,
                rgba(34, 211, 238, 0.1) 100%);
        }

        .logo-container {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--current-primary) 0%, var(--patient-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 40px rgba(14, 165, 233, 0.4);
            position: relative;
            overflow: hidden;
            transition: all 0.5s ease;
        }

        .card-header.doctor-mode .logo-container {
            background: linear-gradient(135deg, var(--doctor-primary) 0%, var(--doctor-dark) 100%);
            box-shadow: 0 10px 40px rgba(16, 185, 129, 0.4);
        }

        .logo-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }

        .logo-container i {
            font-size: 1.75rem;
            color: var(--white);
            position: relative;
            z-index: 1;
        }

        .card-header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 6px;
            letter-spacing: -0.02em;
        }

        .card-header p {
            font-size: 0.875rem;
            color: var(--gray-400);
            font-weight: 400;
        }

        /* ========================================
           Progress Steps
        ======================================== */
        .progress-steps {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
        }

        .progress-step {
            width: 40px;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .progress-step.active {
            background: var(--current-primary);
            box-shadow: 0 0 10px var(--current-primary);
        }

        .progress-step.completed {
            background: var(--success);
        }

        /* ========================================
           Card Body
        ======================================== */
        .card-body {
            padding: 32px 40px;
        }

        /* ========================================
           Alert Messages
        ======================================== */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            font-size: 0.875rem;
            animation: slideDown 0.4s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #FCA5A5;
        }

        .alert-error i {
            color: var(--error);
            margin-top: 2px;
        }

        .alert-error ul {
            margin: 0;
            padding-left: 16px;
        }

        .alert-error li {
            margin-bottom: 4px;
        }

        .alert-error li:last-child {
            margin-bottom: 0;
        }

        /* ========================================
           User Type Selector
        ======================================== */
        .type-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 28px;
        }

        .type-card {
            position: relative;
            padding: 24px 16px;
            background: rgba(255, 255, 255, 0.03);
            border: 2px solid rgba(255, 255, 255, 0.08);
            border-radius: var(--radius-lg);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .type-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.05), transparent);
            transition: left 0.5s ease;
        }

        .type-card:hover::before {
            left: 100%;
        }

        .type-card:hover {
            border-color: rgba(255, 255, 255, 0.15);
            background: rgba(255, 255, 255, 0.05);
            transform: translateY(-4px);
        }

        .type-card.active {
            border-color: var(--patient-primary);
            background: var(--patient-bg);
            box-shadow: 0 0 30px rgba(14, 165, 233, 0.2);
        }

        .type-card.active.doctor {
            border-color: var(--doctor-primary);
            background: var(--doctor-bg);
            box-shadow: 0 0 30px rgba(16, 185, 129, 0.2);
        }

        .type-card input {
            display: none;
        }

        .type-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 14px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .type-card.active .type-icon {
            background: var(--patient-primary);
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.4);
        }

        .type-card.active.doctor .type-icon {
            background: var(--doctor-primary);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
        }

        .type-icon i {
            font-size: 1.5rem;
            color: var(--gray-400);
            transition: all 0.3s ease;
        }

        .type-card.active .type-icon i {
            color: var(--white);
        }

        .type-card h3 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-300);
            margin-bottom: 6px;
            transition: color 0.3s ease;
        }

        .type-card.active h3 {
            color: var(--white);
        }

        .type-card span {
            font-size: 0.75rem;
            color: var(--gray-500);
            display: block;
        }

        .type-card.active span {
            color: var(--gray-400);
        }

        /* Check indicator */
        .type-check {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 24px;
            height: 24px;
            background: var(--patient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transform: scale(0);
            transition: all 0.3s ease;
        }

        .type-card.active.doctor .type-check {
            background: var(--doctor-primary);
        }

        .type-card.active .type-check {
            opacity: 1;
            transform: scale(1);
        }

        .type-check i {
            font-size: 0.75rem;
            color: var(--white);
        }

        /* ========================================
           Form Styles
        ======================================== */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--gray-300);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .form-label .required {
            color: var(--error);
            margin-left: 2px;
        }

        .form-label .optional {
            color: var(--gray-500);
            font-weight: 400;
            text-transform: none;
            font-size: 0.75rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-500);
            font-size: 0.9375rem;
            transition: color var(--transition-base);
            pointer-events: none;
            z-index: 2;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            background: rgba(255, 255, 255, 0.04);
            border: 2px solid rgba(255, 255, 255, 0.08);
            border-radius: var(--radius-md);
            color: var(--white);
            font-size: 0.9375rem;
            font-family: inherit;
            transition: all var(--transition-base);
            outline: none;
        }

        .form-input::placeholder {
            color: var(--gray-500);
        }

        .form-input:hover {
            border-color: rgba(255, 255, 255, 0.15);
            background: rgba(255, 255, 255, 0.06);
        }

        .form-input:focus {
            border-color: var(--current-primary);
            background: rgba(14, 165, 233, 0.06);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.12);
        }

        body.doctor-mode .form-input:focus {
            border-color: var(--doctor-primary);
            background: rgba(16, 185, 129, 0.06);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.12);
        }

        .input-wrapper:focus-within .input-icon {
            color: var(--current-primary);
        }

        body.doctor-mode .input-wrapper:focus-within .input-icon {
            color: var(--doctor-primary);
        }

        /* Validation states */
        .form-input.is-valid {
            border-color: var(--success);
        }

        .form-input.is-invalid {
            border-color: var(--error);
            animation: shake 0.4s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-4px); }
            40%, 80% { transform: translateX(4px); }
        }

        /* Password toggle */
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray-500);
            cursor: pointer;
            padding: 8px;
            border-radius: var(--radius-sm);
            transition: all var(--transition-fast);
            z-index: 2;
        }

        .password-toggle:hover {
            color: var(--current-primary);
            background: rgba(255, 255, 255, 0.05);
        }

        .input-with-toggle {
            padding-right: 48px;
        }

        /* ========================================
           Password Strength Meter
        ======================================== */
        .password-strength {
            margin-top: 10px;
        }

        .strength-bars {
            display: flex;
            gap: 4px;
            margin-bottom: 6px;
        }

        .strength-bar {
            flex: 1;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .strength-bar.active.weak { background: var(--error); }
        .strength-bar.active.medium { background: var(--warning); }
        .strength-bar.active.strong { background: var(--success); }

        .strength-text {
            font-size: 0.75rem;
            color: var(--gray-500);
        }

        .strength-text.weak { color: #FCA5A5; }
        .strength-text.medium { color: #FCD34D; }
        .strength-text.strong { color: #6EE7B7; }

        /* ========================================
           Terms Checkbox
        ======================================== */
        .terms-wrapper {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 24px;
        }

        .checkbox-custom {
            width: 22px;
            height: 22px;
            min-width: 22px;
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-fast);
            background: rgba(255, 255, 255, 0.03);
            margin-top: 2px;
        }

        .checkbox-custom i {
            font-size: 0.7rem;
            color: var(--white);
            opacity: 0;
            transform: scale(0);
            transition: all var(--transition-fast);
        }

        .terms-wrapper input {
            display: none;
        }

        .terms-wrapper input:checked + .checkbox-custom {
            background: var(--current-primary);
            border-color: var(--current-primary);
        }

        body.doctor-mode .terms-wrapper input:checked + .checkbox-custom {
            background: var(--doctor-primary);
            border-color: var(--doctor-primary);
        }

        .terms-wrapper input:checked + .checkbox-custom i {
            opacity: 1;
            transform: scale(1);
        }

        .terms-wrapper:hover .checkbox-custom {
            border-color: var(--current-primary);
        }

        .terms-text {
            font-size: 0.8125rem;
            color: var(--gray-400);
            line-height: 1.5;
        }

        .terms-text a {
            color: var(--current-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color var(--transition-fast);
        }

        body.doctor-mode .terms-text a {
            color: var(--doctor-primary);
        }

        .terms-text a:hover {
            text-decoration: underline;
        }

        /* ========================================
           Submit Button
        ======================================== */
        .btn-submit {
            width: 100%;
            padding: 16px 24px;
            background: linear-gradient(135deg, var(--patient-primary) 0%, var(--patient-dark) 100%);
            border: none;
            border-radius: var(--radius-md);
            color: var(--white);
            font-size: 1rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: all var(--transition-base);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit.doctor-mode {
            background: linear-gradient(135deg, var(--doctor-primary) 0%, var(--doctor-dark) 100%);
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 40px rgba(14, 165, 233, 0.4);
        }

        .btn-submit.doctor-mode:hover {
            box-shadow: 0 10px 40px rgba(16, 185, 129, 0.4);
        }

        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none !important;
        }

        .btn-submit .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: var(--white);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* ========================================
           Card Footer
        ======================================== */
        .card-footer {
            padding: 24px 40px;
            background: rgba(0, 0, 0, 0.2);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            text-align: center;
        }

        .card-footer p {
            font-size: 0.9rem;
            color: var(--gray-400);
            margin-bottom: 12px;
        }

        .card-footer p:last-child {
            margin-bottom: 0;
        }

        .card-footer a {
            color: var(--patient-light);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition-fast);
        }

        body.doctor-mode .card-footer a {
            color: var(--doctor-light);
        }

        .card-footer a:hover {
            color: var(--white);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500 !important;
        }

        .back-link i {
            transition: transform var(--transition-fast);
        }

        .back-link:hover i {
            transform: translateX(-4px);
        }

        /* ========================================
           Floating Elements
        ======================================== */
        .floating-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 5;
            overflow: hidden;
        }

        .floating-element {
            position: absolute;
            opacity: 0.06;
            animation: float 25s infinite ease-in-out;
        }

        .floating-element:nth-child(1) { top: 8%; left: 8%; animation-delay: 0s; }
        .floating-element:nth-child(2) { top: 15%; right: 12%; animation-delay: -6s; }
        .floating-element:nth-child(3) { bottom: 25%; left: 15%; animation-delay: -12s; }
        .floating-element:nth-child(4) { bottom: 10%; right: 8%; animation-delay: -18s; }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            25% { transform: translateY(-25px) rotate(5deg); }
            50% { transform: translateY(-15px) rotate(-5deg); }
            75% { transform: translateY(-35px) rotate(3deg); }
        }

        .floating-element svg {
            width: 80px;
            height: 80px;
            fill: currentColor;
            color: var(--patient-light);
        }

        body.doctor-mode .floating-element svg {
            color: var(--doctor-light);
        }

        /* ========================================
           Cursor Glow
        ======================================== */
        .cursor-glow {
            position: fixed;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 2;
            transform: translate(-50%, -50%);
            transition: background 0.5s ease;
        }

        body.doctor-mode .cursor-glow {
            background: radial-gradient(circle, rgba(16, 185, 129, 0.12) 0%, transparent 70%);
        }

        /* ========================================
           Validation Feedback
        ======================================== */
        .validation-feedback {
            font-size: 0.75rem;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .validation-feedback.error {
            color: #FCA5A5;
        }

        .validation-feedback.success {
            color: #6EE7B7;
        }

        /* ========================================
           Responsive Design
        ======================================== */
        @media (max-width: 640px) {
            .register-wrapper {
                padding: 20px 16px;
                align-items: flex-start;
            }

            .register-card {
                max-width: 100%;
                border-radius: var(--radius-lg);
            }

            .card-header {
                padding: 28px 24px 22px;
            }

            .card-header h1 {
                font-size: 1.375rem;
            }

            .logo-container {
                width: 64px;
                height: 64px;
            }

            .card-body {
                padding: 24px;
            }

            .card-footer {
                padding: 20px 24px;
            }

            .type-selector {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .type-card {
                padding: 20px 16px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .cursor-glow,
            .floating-elements {
                display: none;
            }
        }

        @media (max-width: 380px) {
            .card-header {
                padding: 24px 20px 18px;
            }

            .card-body {
                padding: 20px;
            }

            .card-footer {
                padding: 16px 20px;
            }

            .form-input {
                padding: 12px 14px 12px 42px;
                font-size: 0.875rem;
            }

            .btn-submit {
                padding: 14px 20px;
                font-size: 0.9375rem;
            }
        }

        /* ========================================
           Prefers Reduced Motion
        ======================================== */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }

            .cursor-glow,
            .floating-elements {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- 3D Background - NET Effect -->
    <div id="vanta-bg"></div>

    <!-- Overlay -->
    <div class="bg-overlay"></div>

    <!-- Cursor Glow -->
    <div class="cursor-glow" id="cursorGlow"></div>

    <!-- Floating Medical Elements -->
    <div class="floating-elements">
        <div class="floating-element">
            <svg viewBox="0 0 24 24"><path d="M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3M13 17H11V13H7V11H11V7H13V11H17V13H13V17Z"/></svg>
        </div>
        <div class="floating-element">
            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12S6.48 22 12 22 22 17.52 22 12 17.52 2 12 2M12 20C7.58 20 4 16.42 4 12S7.58 4 12 4 20 7.58 20 12 16.42 20 12 20M12.5 7H11V13L16.25 16.15.75-1.23-4.5-2.67V7H12.5Z"/></svg>
        </div>
        <div class="floating-element">
            <svg viewBox="0 0 24 24"><path d="M12 21.35L10.55 20.03C5.4 15.36 2 12.27 2 8.5C2 5.41 4.42 3 7.5 3C9.24 3 10.91 3.81 12 5.08C13.09 3.81 14.76 3 16.5 3C19.58 3 22 5.41 22 8.5C22 12.27 18.6 15.36 13.45 20.03L12 21.35Z"/></svg>
        </div>
        <div class="floating-element">
            <svg viewBox="0 0 24 24"><path d="M20 6H16V4C16 2.9 15.1 2 14 2H10C8.9 2 8 2.9 8 4V6H4C2.9 6 2 6.9 2 8V20C2 21.1 2.9 22 4 22H20C21.1 22 22 21.1 22 20V8C22 6.9 21.1 6 20 6M10 4H14V6H10V4M16 15H13V18H11V15H8V13H11V10H13V13H16V15Z"/></svg>
        </div>
    </div>

    <!-- Main Content -->
    <div class="register-wrapper">
        <div class="register-card" id="registerCard">
            <!-- Header -->
            <div class="card-header" id="cardHeader">
                <div class="logo-container" id="logoContainer">
                    <i class="fas fa-user-plus" id="headerIcon"></i>
                </div>
                <h1 id="headerTitle">Crear Cuenta</h1>
                <p id="headerSubtitle">Únete a Doctor Frontera</p>

                <!-- Progress Steps -->
                <div class="progress-steps">
                    <div class="progress-step active" data-step="1"></div>
                    <div class="progress-step" data-step="2"></div>
                    <div class="progress-step" data-step="3"></div>
                </div>
            </div>

            <!-- Body -->
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="registerForm" novalidate>
                    <!-- User Type Selector -->
                    <div class="type-selector">
                        <div class="type-card <?php echo $formData['tipo_usuario'] === 'usuario' ? 'active' : ''; ?>" data-type="usuario">
                            <input type="radio" name="tipo_usuario" value="usuario" <?php echo $formData['tipo_usuario'] === 'usuario' ? 'checked' : ''; ?>>
                            <div class="type-check"><i class="fas fa-check"></i></div>
                            <div class="type-icon"><i class="fas fa-user"></i></div>
                            <h3>Paciente</h3>
                            <span>Buscar médicos y citas</span>
                        </div>
                        <div class="type-card <?php echo $formData['tipo_usuario'] === 'medico' ? 'active doctor' : ''; ?>" data-type="medico">
                            <input type="radio" name="tipo_usuario" value="medico" <?php echo $formData['tipo_usuario'] === 'medico' ? 'checked' : ''; ?>>
                            <div class="type-check"><i class="fas fa-check"></i></div>
                            <div class="type-icon"><i class="fas fa-user-md"></i></div>
                            <h3>Médico</h3>
                            <span>Gestionar consultas</span>
                        </div>
                    </div>

                    <!-- Name Fields -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre" class="form-label">
                                Nombre <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon"></i>
                                <input
                                    type="text"
                                    class="form-input"
                                    id="nombre"
                                    name="nombre"
                                    value="<?php echo htmlspecialchars($formData['nombre']); ?>"
                                    placeholder="Tu nombre"
                                    required
                                    autocomplete="given-name"
                                >
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="apellido" class="form-label">
                                Apellido <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon"></i>
                                <input
                                    type="text"
                                    class="form-input"
                                    id="apellido"
                                    name="apellido"
                                    value="<?php echo htmlspecialchars($formData['apellido']); ?>"
                                    placeholder="Tu apellido"
                                    required
                                    autocomplete="family-name"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Email Field -->
                    <div class="form-group">
                        <label for="email" class="form-label">
                            Email <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input
                                type="email"
                                class="form-input"
                                id="email"
                                name="email"
                                value="<?php echo htmlspecialchars($formData['email']); ?>"
                                placeholder="correo@ejemplo.com"
                                required
                                autocomplete="email"
                            >
                        </div>
                        <div id="emailFeedback" class="validation-feedback" style="display: none;"></div>
                    </div>

                    <!-- Phone Field -->
                    <div class="form-group">
                        <label for="telefono" class="form-label">
                            Teléfono <span class="optional">(opcional)</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone input-icon"></i>
                            <input
                                type="tel"
                                class="form-input"
                                id="telefono"
                                name="telefono"
                                value="<?php echo htmlspecialchars($formData['telefono']); ?>"
                                placeholder="(123) 456-7890"
                                autocomplete="tel"
                            >
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            Contraseña <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input
                                type="password"
                                class="form-input input-with-toggle"
                                id="password"
                                name="password"
                                placeholder="Mínimo 6 caracteres"
                                required
                                minlength="6"
                                autocomplete="new-password"
                            >
                            <button class="password-toggle" type="button" data-target="password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength" id="passwordStrength" style="display: none;">
                            <div class="strength-bars">
                                <div class="strength-bar" data-level="1"></div>
                                <div class="strength-bar" data-level="2"></div>
                                <div class="strength-bar" data-level="3"></div>
                                <div class="strength-bar" data-level="4"></div>
                            </div>
                            <span class="strength-text" id="strengthText"></span>
                        </div>
                    </div>

                    <!-- Confirm Password Field -->
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">
                            Confirmar Contraseña <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input
                                type="password"
                                class="form-input input-with-toggle"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Repite tu contraseña"
                                required
                                autocomplete="new-password"
                            >
                            <button class="password-toggle" type="button" data-target="confirm_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="confirmFeedback" class="validation-feedback" style="display: none;"></div>
                    </div>

                    <!-- Terms Checkbox -->
                    <label class="terms-wrapper">
                        <input type="checkbox" id="acepta_terminos" name="acepta_terminos" required>
                        <span class="checkbox-custom"><i class="fas fa-check"></i></span>
                        <span class="terms-text">
                            Acepto los <a href="#" id="termsLink">términos y condiciones</a>
                            y la <a href="#" id="privacyLink">política de privacidad</a>
                            <span class="required">*</span>
                        </span>
                    </label>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="fas fa-user-plus"></i>
                        <span id="btnText">Crear Cuenta de Paciente</span>
                    </button>
                </form>
            </div>

            <!-- Footer -->
            <div class="card-footer">
                <p>
                    ¿Ya tienes cuenta?
                    <a href="login.php">Inicia sesión aquí</a>
                </p>
                <p>
                    <a href="../index.php" class="back-link">
                        <i class="fas fa-arrow-left"></i>
                        Volver al inicio
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // ========================================
        // Initialize Vanta.js NET Background
        // ========================================
        let vantaEffect = null;
        let currentColor = 0x0EA5E9; // Patient blue

        function initVanta() {
            if (typeof VANTA !== 'undefined') {
                vantaEffect = VANTA.NET({
                    el: "#vanta-bg",
                    mouseControls: true,
                    touchControls: true,
                    gyroControls: false,
                    minHeight: 200.00,
                    minWidth: 200.00,
                    scale: 1.00,
                    scaleMobile: 1.00,
                    color: currentColor,
                    backgroundColor: 0x0a192f,
                    points: 12.00,
                    maxDistance: 22.00,
                    spacing: 18.00,
                    showDots: true
                });
            }
        }

        function updateVantaColor(isDoctor) {
            currentColor = isDoctor ? 0x10B981 : 0x0EA5E9;
            if (vantaEffect) {
                vantaEffect.setOptions({ color: currentColor });
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            initVanta();

            setTimeout(() => {
                document.getElementById('registerCard').classList.add('loaded');
            }, 100);

            // Focus first empty field
            const nombre = document.getElementById('nombre');
            if (!nombre.value) {
                nombre.focus();
            }

            // Check initial type
            const currentType = document.querySelector('input[name="tipo_usuario"]:checked');
            if (currentType && currentType.value === 'medico') {
                setDoctorMode(true);
            }
        });

        // ========================================
        // Cursor Glow Effect
        // ========================================
        const cursorGlow = document.getElementById('cursorGlow');
        let cursorX = 0, cursorY = 0;
        let glowX = 0, glowY = 0;

        document.addEventListener('mousemove', (e) => {
            cursorX = e.clientX;
            cursorY = e.clientY;
        });

        function animateCursor() {
            glowX += (cursorX - glowX) * 0.08;
            glowY += (cursorY - glowY) * 0.08;
            cursorGlow.style.left = glowX + 'px';
            cursorGlow.style.top = glowY + 'px';
            requestAnimationFrame(animateCursor);
        }
        animateCursor();

        // ========================================
        // User Type Selection
        // ========================================
        const typeCards = document.querySelectorAll('.type-card');
        const cardHeader = document.getElementById('cardHeader');
        const headerIcon = document.getElementById('headerIcon');
        const headerTitle = document.getElementById('headerTitle');
        const headerSubtitle = document.getElementById('headerSubtitle');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');

        function setDoctorMode(isDoctor) {
            document.body.classList.toggle('doctor-mode', isDoctor);
            cardHeader.classList.toggle('doctor-mode', isDoctor);
            submitBtn.classList.toggle('doctor-mode', isDoctor);

            if (isDoctor) {
                headerIcon.className = 'fas fa-user-md';
                headerTitle.textContent = 'Registro Médico';
                headerSubtitle.textContent = 'Únete a la comunidad médica profesional';
                btnText.textContent = 'Crear Cuenta de Médico';
            } else {
                headerIcon.className = 'fas fa-user-plus';
                headerTitle.textContent = 'Crear Cuenta';
                headerSubtitle.textContent = 'Únete a Doctor Frontera';
                btnText.textContent = 'Crear Cuenta de Paciente';
            }

            updateVantaColor(isDoctor);

            // Animate header
            gsap.from(cardHeader, {
                opacity: 0.8,
                y: -10,
                duration: 0.3,
                ease: 'power2.out'
            });
        }

        typeCards.forEach(card => {
            card.addEventListener('click', function() {
                const type = this.dataset.type;
                const isDoctor = type === 'medico';

                // Update cards
                typeCards.forEach(c => {
                    c.classList.remove('active', 'doctor');
                    c.querySelector('input').checked = false;
                });

                this.classList.add('active');
                if (isDoctor) this.classList.add('doctor');
                this.querySelector('input').checked = true;

                setDoctorMode(isDoctor);

                // Animate check
                gsap.from(this.querySelector('.type-check'), {
                    scale: 0,
                    rotation: -180,
                    duration: 0.4,
                    ease: 'back.out(2)'
                });
            });
        });

        // ========================================
        // Password Toggle
        // ========================================
        document.querySelectorAll('.password-toggle').forEach(btn => {
            btn.addEventListener('click', function() {
                const targetId = this.dataset.target;
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');
                const isPassword = input.type === 'password';

                input.type = isPassword ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);

                gsap.from(icon, {
                    scale: 0.5,
                    rotation: 180,
                    duration: 0.3,
                    ease: 'back.out(1.7)'
                });
            });
        });

        // ========================================
        // Password Strength
        // ========================================
        const passwordInput = document.getElementById('password');
        const strengthContainer = document.getElementById('passwordStrength');
        const strengthBars = document.querySelectorAll('.strength-bar');
        const strengthText = document.getElementById('strengthText');

        passwordInput.addEventListener('input', function() {
            const password = this.value;

            if (password.length === 0) {
                strengthContainer.style.display = 'none';
                return;
            }

            strengthContainer.style.display = 'block';

            let strength = 0;
            let feedback = [];

            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;

            // Update bars
            strengthBars.forEach((bar, index) => {
                bar.classList.remove('active', 'weak', 'medium', 'strong');

                if (index < strength) {
                    bar.classList.add('active');
                    if (strength <= 2) bar.classList.add('weak');
                    else if (strength <= 3) bar.classList.add('medium');
                    else bar.classList.add('strong');
                }
            });

            // Update text
            strengthText.classList.remove('weak', 'medium', 'strong');
            if (strength <= 2) {
                strengthText.textContent = 'Débil - Agrega mayúsculas, números o símbolos';
                strengthText.classList.add('weak');
            } else if (strength <= 3) {
                strengthText.textContent = 'Media - Casi perfecta';
                strengthText.classList.add('medium');
            } else {
                strengthText.textContent = 'Fuerte - Excelente contraseña';
                strengthText.classList.add('strong');
            }

            updateProgress();
        });

        // ========================================
        // Confirm Password Validation
        // ========================================
        const confirmInput = document.getElementById('confirm_password');
        const confirmFeedback = document.getElementById('confirmFeedback');

        confirmInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const confirm = this.value;

            if (confirm.length === 0) {
                confirmFeedback.style.display = 'none';
                this.classList.remove('is-valid', 'is-invalid');
                return;
            }

            if (password === confirm) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                confirmFeedback.innerHTML = '<i class="fas fa-check-circle"></i> Las contraseñas coinciden';
                confirmFeedback.className = 'validation-feedback success';
                confirmFeedback.style.display = 'flex';
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
                confirmFeedback.innerHTML = '<i class="fas fa-times-circle"></i> Las contraseñas no coinciden';
                confirmFeedback.className = 'validation-feedback error';
                confirmFeedback.style.display = 'flex';
            }

            updateProgress();
        });

        // ========================================
        // Email Validation
        // ========================================
        const emailInput = document.getElementById('email');
        const emailFeedback = document.getElementById('emailFeedback');

        function validateEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        emailInput.addEventListener('blur', function() {
            const email = this.value.trim();

            if (email.length === 0) {
                emailFeedback.style.display = 'none';
                this.classList.remove('is-valid', 'is-invalid');
                return;
            }

            if (validateEmail(email)) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                emailFeedback.style.display = 'none';
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
                emailFeedback.innerHTML = '<i class="fas fa-times-circle"></i> Email inválido';
                emailFeedback.className = 'validation-feedback error';
                emailFeedback.style.display = 'flex';
            }

            updateProgress();
        });

        // ========================================
        // Phone Formatting
        // ========================================
        const phoneInput = document.getElementById('telefono');

        phoneInput.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');

            if (value.length >= 10) {
                value = value.substring(0, 10);
                value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
            } else if (value.length >= 6) {
                value = value.replace(/(\d{3})(\d{3})/, '($1) $2-');
            } else if (value.length >= 3) {
                value = value.replace(/(\d{3})/, '($1) ');
            }

            this.value = value;
        });

        // ========================================
        // Progress Steps
        // ========================================
        function updateProgress() {
            const steps = document.querySelectorAll('.progress-step');
            const nombre = document.getElementById('nombre').value;
            const apellido = document.getElementById('apellido').value;
            const email = document.getElementById('email').value;
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            const terms = document.getElementById('acepta_terminos').checked;

            // Step 1: Basic info
            if (nombre && apellido) {
                steps[0].classList.add('completed');
            } else {
                steps[0].classList.remove('completed');
            }

            // Step 2: Contact & password
            if (email && validateEmail(email) && password.length >= 6) {
                steps[1].classList.add('active');
                if (password === confirm) {
                    steps[1].classList.add('completed');
                } else {
                    steps[1].classList.remove('completed');
                }
            } else {
                steps[1].classList.remove('active', 'completed');
            }

            // Step 3: Terms
            if (terms) {
                steps[2].classList.add('active', 'completed');
            } else {
                steps[2].classList.remove('active', 'completed');
            }
        }

        // Listen to all inputs for progress
        document.querySelectorAll('#registerForm input').forEach(input => {
            input.addEventListener('input', updateProgress);
            input.addEventListener('change', updateProgress);
        });

        // ========================================
        // Form Submission
        // ========================================
        const registerForm = document.getElementById('registerForm');

        registerForm.addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            const terms = document.getElementById('acepta_terminos').checked;
            let hasErrors = false;

            // Validate passwords match
            if (password !== confirm) {
                confirmInput.classList.add('is-invalid');
                hasErrors = true;
            }

            // Validate password length
            if (password.length < 6) {
                passwordInput.classList.add('is-invalid');
                hasErrors = true;
            }

            // Validate terms
            if (!terms) {
                hasErrors = true;
            }

            // Validate email
            if (!validateEmail(emailInput.value)) {
                emailInput.classList.add('is-invalid');
                hasErrors = true;
            }

            if (hasErrors) {
                e.preventDefault();

                gsap.to('#registerCard', {
                    x: [-10, 10, -10, 10, 0],
                    duration: 0.4,
                    ease: 'power2.out'
                });

                return false;
            }

            // Show loading
            submitBtn.disabled = true;
            btnText.innerHTML = '<span class="spinner"></span> Creando cuenta...';

            gsap.to(submitBtn, {
                scale: 0.98,
                duration: 0.1
            });
        });

        // ========================================
        // Input Focus Animations
        // ========================================
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                gsap.to(this.parentElement, {
                    scale: 1.02,
                    duration: 0.2,
                    ease: 'power2.out'
                });
            });

            input.addEventListener('blur', function() {
                gsap.to(this.parentElement, {
                    scale: 1,
                    duration: 0.2,
                    ease: 'power2.out'
                });
            });
        });

        // ========================================
        // Checkbox Animation
        // ========================================
        const termsCheckbox = document.getElementById('acepta_terminos');

        termsCheckbox.addEventListener('change', function() {
            if (this.checked) {
                gsap.from(this.nextElementSibling.querySelector('i'), {
                    scale: 0,
                    rotation: -180,
                    duration: 0.3,
                    ease: 'back.out(2)'
                });
            }
            updateProgress();
        });

        // ========================================
        // Button Ripple Effect
        // ========================================
        submitBtn.addEventListener('click', function(e) {
            if (submitBtn.disabled) return;

            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            const ripple = document.createElement('span');
            ripple.style.cssText = `
                position: absolute;
                width: 10px;
                height: 10px;
                background: rgba(255, 255, 255, 0.4);
                border-radius: 50%;
                left: ${x}px;
                top: ${y}px;
                transform: translate(-50%, -50%) scale(0);
                pointer-events: none;
            `;

            this.appendChild(ripple);

            gsap.to(ripple, {
                scale: 40,
                opacity: 0,
                duration: 0.6,
                ease: 'power2.out',
                onComplete: () => ripple.remove()
            });
        });

        // ========================================
        // Parallax Card Effect
        // ========================================
        const registerCard = document.getElementById('registerCard');

        document.addEventListener('mousemove', (e) => {
            if (window.innerWidth < 768) return;

            const rect = registerCard.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            const deltaX = (e.clientX - centerX) / 60;
            const deltaY = (e.clientY - centerY) / 60;

            gsap.to(registerCard, {
                rotateY: deltaX,
                rotateX: -deltaY,
                duration: 0.5,
                ease: 'power2.out',
                transformPerspective: 1000
            });
        });

        document.addEventListener('mouseleave', () => {
            gsap.to(registerCard, {
                rotateY: 0,
                rotateX: 0,
                duration: 0.5,
                ease: 'power2.out'
            });
        });

        // ========================================
        // Console
        // ========================================
        console.log('%c Doctor Frontera ', 'background: linear-gradient(135deg, #0EA5E9, #10B981); color: white; padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: bold;');
        console.log('%c Registro de usuarios inicializado ', 'color: #10B981; font-size: 12px;');
    </script>
</body>
</html>
