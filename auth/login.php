<?php
/**
 * Página de inicio de sesión - Doctor Frontera
 * Rediseño 3D Inmersivo con Three.js/Vanta.js
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Si ya está logueado, redirigir al dashboard apropiado
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } elseif (isMedico()) {
        redirect('social-medic/index.php');
    } else {
        redirect('index.php');
    }
}

$error = '';
$email = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    // Validar datos
    if (empty($email) || empty($password)) {
        $error = 'Por favor, complete todos los campos';
    } elseif (!isValidEmail($email)) {
        $error = 'Por favor, ingrese un email válido';
    } else {
        // Intentar autenticar
        $result = authenticateUser($email, $password);

        if ($result['success']) {
            // Si marcó "Recordarme", crear token
            if ($remember) {
                $rememberToken = generateToken(32);
                setcookie('remember_token', $rememberToken, time() + REMEMBER_TOKEN_LIFETIME, '/', '', false, true);
            }

            setFlashMessage('success', 'Bienvenido, ' . $result['user']['nombre']);

            // Redirigir según el rol
            switch ($result['user']['rol_id']) {
                case ROLE_ADMIN:
                    redirect('admin/dashboard.php');
                    break;
                case ROLE_MEDICO:
                    redirect('index.php');
                    break;
                default:
                    redirect('index.php');
                    break;
            }
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Iniciar Sesión';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>

    <!-- Preconnect para performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Google Fonts - Inter (moderna y legible) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <!-- Three.js & Vanta.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanta@latest/dist/vanta.waves.min.js"></script>

    <!-- GSAP para animaciones premium -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>

    <style>
        /* ========================================
           CSS Variables - Design System
        ======================================== */
        :root {
            /* Colores principales */
            --primary: #0EA5E9;
            --primary-dark: #0369A1;
            --primary-light: #38BDF8;
            --accent: #8B5CF6;
            --accent-light: #A78BFA;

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

            /* Glass effect */
            --glass-bg: rgba(255, 255, 255, 0.08);
            --glass-border: rgba(255, 255, 255, 0.18);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);

            /* Tipografía */
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;

            /* Espaciado */
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 20px;
            --radius-xl: 28px;

            /* Transiciones */
            --transition-fast: 150ms ease;
            --transition-base: 250ms ease;
            --transition-slow: 400ms cubic-bezier(0.4, 0, 0.2, 1);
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
        }

        body {
            font-family: var(--font-family);
            background: linear-gradient(135deg, #0c1929 0%, #1a365d 50%, #0c1929 100%);
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--white);
        }

        /* ========================================
           3D Background Container
        ======================================== */
        #vanta-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        /* Overlay gradient para mejor contraste */
        .bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(ellipse at center, transparent 0%, rgba(0, 0, 0, 0.4) 100%);
            z-index: 1;
            pointer-events: none;
        }

        /* ========================================
           Main Layout
        ======================================== */
        .login-wrapper {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* ========================================
           Login Card - Glassmorphism
        ======================================== */
        .login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-xl);
            box-shadow:
                0 25px 50px -12px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset,
                0 -20px 30px -20px rgba(255, 255, 255, 0.02) inset;
            overflow: hidden;
            transform: translateY(30px);
            opacity: 0;
        }

        /* ========================================
           Card Header
        ======================================== */
        .card-header {
            padding: 40px 40px 30px;
            text-align: center;
            position: relative;
        }

        .logo-container {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow:
                0 10px 40px rgba(14, 165, 233, 0.4),
                0 0 0 4px rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .logo-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(
                45deg,
                transparent,
                rgba(255, 255, 255, 0.1),
                transparent
            );
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }

        .logo-container i {
            font-size: 2rem;
            color: var(--white);
            position: relative;
            z-index: 1;
        }

        .card-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .card-header p {
            font-size: 0.9rem;
            color: var(--gray-400);
            font-weight: 400;
        }

        /* ========================================
           Card Body
        ======================================== */
        .card-body {
            padding: 10px 40px 40px;
        }

        /* ========================================
           Alert Messages
        ======================================== */
        .alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            font-size: 0.875rem;
            font-weight: 500;
            animation: slideDown 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #FCA5A5;
        }

        .alert-error i {
            color: var(--error);
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #6EE7B7;
        }

        /* ========================================
           Form Styles
        ======================================== */
        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--gray-300);
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .form-label .required {
            color: var(--error);
            margin-left: 2px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            color: var(--gray-400);
            font-size: 1rem;
            transition: color var(--transition-base);
            pointer-events: none;
            z-index: 2;
        }

        .form-input {
            width: 100%;
            padding: 16px 18px 16px 50px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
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
            border-color: rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.08);
        }

        .form-input:focus {
            border-color: var(--primary);
            background: rgba(14, 165, 233, 0.08);
            box-shadow:
                0 0 0 4px rgba(14, 165, 233, 0.15),
                0 0 20px rgba(14, 165, 233, 0.1);
        }

        .form-input:focus + .input-icon,
        .input-wrapper:focus-within .input-icon {
            color: var(--primary);
        }

        /* Password toggle button */
        .password-toggle {
            position: absolute;
            right: 14px;
            background: none;
            border: none;
            color: var(--gray-400);
            cursor: pointer;
            padding: 8px;
            border-radius: var(--radius-sm);
            transition: all var(--transition-fast);
            z-index: 2;
        }

        .password-toggle:hover {
            color: var(--primary-light);
            background: rgba(255, 255, 255, 0.1);
        }

        /* Input with toggle */
        .input-with-toggle {
            padding-right: 50px;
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
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        .validation-message {
            font-size: 0.8125rem;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .validation-message.error {
            color: #FCA5A5;
        }

        /* ========================================
           Remember & Forgot Row
        ======================================== */
        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
        }

        /* Custom Checkbox */
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .checkbox-wrapper input {
            display: none;
        }

        .checkbox-custom {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
            background: rgba(255, 255, 255, 0.05);
        }

        .checkbox-custom i {
            font-size: 0.7rem;
            color: var(--white);
            opacity: 0;
            transform: scale(0);
            transition: all var(--transition-fast);
        }

        .checkbox-wrapper input:checked + .checkbox-custom {
            background: var(--primary);
            border-color: var(--primary);
        }

        .checkbox-wrapper input:checked + .checkbox-custom i {
            opacity: 1;
            transform: scale(1);
        }

        .checkbox-wrapper:hover .checkbox-custom {
            border-color: var(--primary-light);
        }

        .checkbox-label {
            font-size: 0.875rem;
            color: var(--gray-300);
            user-select: none;
        }

        /* Forgot password link */
        .forgot-link {
            font-size: 0.875rem;
            color: var(--primary-light);
            text-decoration: none;
            font-weight: 500;
            transition: all var(--transition-fast);
        }

        .forgot-link:hover {
            color: var(--white);
            text-decoration: underline;
        }

        /* ========================================
           Submit Button
        ======================================== */
        .btn-submit {
            width: 100%;
            padding: 16px 24px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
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

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.2),
                transparent
            );
            transition: left 0.5s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow:
                0 10px 40px rgba(14, 165, 233, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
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
           Divider
        ======================================== */
        .divider {
            display: flex;
            align-items: center;
            margin: 28px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        }

        .divider span {
            padding: 0 16px;
            color: var(--gray-500);
            font-size: 0.8125rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        /* ========================================
           Security Badge
        ======================================== */
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px;
            background: rgba(16, 185, 129, 0.1);
            border-radius: var(--radius-md);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .security-badge i {
            color: var(--success);
            font-size: 0.875rem;
        }

        .security-badge span {
            font-size: 0.8125rem;
            color: var(--gray-400);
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
            color: var(--primary-light);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition-fast);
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
           Floating Particles Decoration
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
            opacity: 0.1;
            animation: float 20s infinite ease-in-out;
        }

        .floating-element:nth-child(1) {
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .floating-element:nth-child(2) {
            top: 20%;
            right: 15%;
            animation-delay: -5s;
        }

        .floating-element:nth-child(3) {
            bottom: 20%;
            left: 20%;
            animation-delay: -10s;
        }

        .floating-element:nth-child(4) {
            bottom: 15%;
            right: 10%;
            animation-delay: -15s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            25% {
                transform: translateY(-20px) rotate(5deg);
            }
            50% {
                transform: translateY(-10px) rotate(-5deg);
            }
            75% {
                transform: translateY(-30px) rotate(3deg);
            }
        }

        .floating-element svg {
            width: 60px;
            height: 60px;
            fill: currentColor;
            color: var(--primary-light);
        }

        /* ========================================
           Cursor Glow Effect
        ======================================== */
        .cursor-glow {
            position: fixed;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 2;
            transform: translate(-50%, -50%);
            transition: opacity 0.3s ease;
        }

        /* ========================================
           Responsive Design
        ======================================== */
        @media (max-width: 640px) {
            .login-wrapper {
                padding: 16px;
                align-items: flex-start;
                padding-top: 40px;
            }

            .login-card {
                max-width: 100%;
                border-radius: var(--radius-lg);
            }

            .card-header {
                padding: 32px 24px 24px;
            }

            .card-header h1 {
                font-size: 1.5rem;
            }

            .logo-container {
                width: 70px;
                height: 70px;
            }

            .card-body {
                padding: 8px 24px 32px;
            }

            .card-footer {
                padding: 20px 24px;
            }

            .form-options {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }

            .cursor-glow {
                display: none;
            }

            .floating-elements {
                display: none;
            }
        }

        @media (max-width: 380px) {
            .card-header {
                padding: 24px 20px 20px;
            }

            .card-body {
                padding: 8px 20px 28px;
            }

            .card-footer {
                padding: 16px 20px;
            }

            .form-input {
                padding: 14px 16px 14px 46px;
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

        /* ========================================
           Loading State for Card
        ======================================== */
        .login-card.loaded {
            opacity: 1;
            transform: translateY(0);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ========================================
           Input Glow Animation
        ======================================== */
        .input-glow {
            position: absolute;
            inset: 0;
            border-radius: var(--radius-md);
            opacity: 0;
            transition: opacity var(--transition-base);
            pointer-events: none;
            background: linear-gradient(135deg,
                rgba(14, 165, 233, 0.2) 0%,
                rgba(139, 92, 246, 0.2) 100%
            );
            filter: blur(8px);
        }

        .input-wrapper:focus-within .input-glow {
            opacity: 1;
        }
    </style>
</head>
<body>
    <!-- 3D Background -->
    <div id="vanta-bg"></div>

    <!-- Overlay -->
    <div class="bg-overlay"></div>

    <!-- Cursor Glow Effect -->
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
            <svg viewBox="0 0 24 24"><path d="M10.5 15H8V12H10.5V9.5H13.5V12H16V15H13.5V17.5H10.5V15M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3M19 19H5V5H19V19Z"/></svg>
        </div>
        <div class="floating-element">
            <svg viewBox="0 0 24 24"><path d="M12 21.35L10.55 20.03C5.4 15.36 2 12.27 2 8.5C2 5.41 4.42 3 7.5 3C9.24 3 10.91 3.81 12 5.08C13.09 3.81 14.76 3 16.5 3C19.58 3 22 5.41 22 8.5C22 12.27 18.6 15.36 13.45 20.03L12 21.35Z"/></svg>
        </div>
    </div>

    <!-- Main Content -->
    <div class="login-wrapper">
        <div class="login-card" id="loginCard">
            <!-- Header -->
            <div class="card-header">
                <div class="logo-container">
                    <i class="fas fa-user-md"></i>
                </div>
                <h1><?php echo SITE_NAME; ?></h1>
                <p>Acceso al sistema médico profesional</p>
            </div>

            <!-- Body -->
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm" novalidate>
                    <!-- Email Field -->
                    <div class="form-group">
                        <label for="email" class="form-label">
                            Email <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <div class="input-glow"></div>
                            <i class="fas fa-envelope input-icon"></i>
                            <input
                                type="email"
                                class="form-input"
                                id="email"
                                name="email"
                                value="<?php echo htmlspecialchars($email); ?>"
                                placeholder="correo@ejemplo.com"
                                required
                                autocomplete="email"
                                aria-describedby="emailHelp"
                            >
                        </div>
                        <div id="emailHelp" class="validation-message" style="display: none;"></div>
                    </div>

                    <!-- Password Field -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            Contraseña <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <div class="input-glow"></div>
                            <i class="fas fa-lock input-icon"></i>
                            <input
                                type="password"
                                class="form-input input-with-toggle"
                                id="password"
                                name="password"
                                placeholder="Ingrese su contraseña"
                                required
                                autocomplete="current-password"
                            >
                            <button class="password-toggle" type="button" id="togglePassword" aria-label="Mostrar contraseña">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember & Forgot -->
                    <div class="form-options">
                        <label class="checkbox-wrapper">
                            <input type="checkbox" id="remember" name="remember">
                            <span class="checkbox-custom">
                                <i class="fas fa-check"></i>
                            </span>
                            <span class="checkbox-label">Recordarme</span>
                        </label>
                        <a href="forgot-password.php" class="forgot-link">¿Olvidaste tu contraseña?</a>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="fas fa-sign-in-alt"></i>
                        <span id="btnText">Iniciar Sesión</span>
                    </button>
                </form>

                <div class="divider">
                    <span>Seguridad</span>
                </div>

                <div class="security-badge">
                    <i class="fas fa-shield-alt"></i>
                    <span>Tu información está protegida con encriptación SSL</span>
                </div>
            </div>

            <!-- Footer -->
            <div class="card-footer">
                <p>
                    ¿No tienes cuenta?
                    <a href="register.php">Regístrate gratis</a>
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
        // Initialize Vanta.js 3D Background
        // ========================================
        let vantaEffect = null;

        function initVanta() {
            if (typeof VANTA !== 'undefined') {
                vantaEffect = VANTA.WAVES({
                    el: "#vanta-bg",
                    mouseControls: true,
                    touchControls: true,
                    gyroControls: false,
                    minHeight: 200.00,
                    minWidth: 200.00,
                    scale: 1.00,
                    scaleMobile: 1.00,
                    color: 0x0a2540,
                    shininess: 35.00,
                    waveHeight: 20.00,
                    waveSpeed: 0.75,
                    zoom: 0.85
                });
            }
        }

        // Initialize when DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
            // Init 3D Background
            initVanta();

            // Animate card entrance
            setTimeout(() => {
                document.getElementById('loginCard').classList.add('loaded');
            }, 100);

            // Focus management
            const emailField = document.getElementById('email');
            const passwordField = document.getElementById('password');

            if (!emailField.value) {
                emailField.focus();
            } else {
                passwordField.focus();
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
            // Smooth follow
            glowX += (cursorX - glowX) * 0.1;
            glowY += (cursorY - glowY) * 0.1;

            cursorGlow.style.left = glowX + 'px';
            cursorGlow.style.top = glowY + 'px';

            requestAnimationFrame(animateCursor);
        }

        animateCursor();

        // ========================================
        // Password Toggle
        // ========================================
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';

            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);

            this.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');

            // Animate icon
            gsap.from(icon, {
                scale: 0.5,
                rotation: 180,
                duration: 0.3,
                ease: 'back.out(1.7)'
            });
        });

        // ========================================
        // Email Validation
        // ========================================
        const emailInput = document.getElementById('email');
        const emailHelp = document.getElementById('emailHelp');

        function validateEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        emailInput.addEventListener('blur', function() {
            const email = this.value.trim();

            if (email && !validateEmail(email)) {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
                emailHelp.innerHTML = '<i class="fas fa-exclamation-circle"></i> Por favor, ingrese un email válido';
                emailHelp.className = 'validation-message error';
                emailHelp.style.display = 'flex';
            } else if (email) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                emailHelp.style.display = 'none';
            } else {
                this.classList.remove('is-invalid', 'is-valid');
                emailHelp.style.display = 'none';
            }
        });

        emailInput.addEventListener('input', function() {
            if (this.classList.contains('is-invalid') && validateEmail(this.value.trim())) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                emailHelp.style.display = 'none';
            }
        });

        // ========================================
        // Form Submission
        // ========================================
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');

        loginForm.addEventListener('submit', function(e) {
            const email = emailInput.value.trim();
            const password = passwordInput.value;

            // Validate
            let hasErrors = false;

            if (!email) {
                emailInput.classList.add('is-invalid');
                hasErrors = true;
            }

            if (!password) {
                passwordInput.classList.add('is-invalid');
                hasErrors = true;
            }

            if (email && !validateEmail(email)) {
                emailInput.classList.add('is-invalid');
                hasErrors = true;
            }

            if (hasErrors) {
                e.preventDefault();

                // Shake the card
                gsap.to('#loginCard', {
                    x: [-10, 10, -10, 10, 0],
                    duration: 0.4,
                    ease: 'power2.out'
                });

                return false;
            }

            // Show loading state
            submitBtn.disabled = true;
            btnText.innerHTML = '<span class="spinner"></span> Iniciando sesión...';

            // Animate button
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
        const checkbox = document.querySelector('.checkbox-wrapper input');
        const checkboxCustom = document.querySelector('.checkbox-custom');

        checkbox.addEventListener('change', function() {
            if (this.checked) {
                gsap.from(checkboxCustom.querySelector('i'), {
                    scale: 0,
                    rotation: -180,
                    duration: 0.3,
                    ease: 'back.out(2)'
                });
            }
        });

        // ========================================
        // Button Ripple Effect
        // ========================================
        submitBtn.addEventListener('click', function(e) {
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
        // Keyboard Shortcuts
        // ========================================
        document.addEventListener('keydown', function(e) {
            // Alt + L = Focus email
            if (e.altKey && e.key === 'l') {
                e.preventDefault();
                emailInput.focus();
            }
            // Alt + P = Focus password
            if (e.altKey && e.key === 'p') {
                e.preventDefault();
                passwordInput.focus();
            }
        });

        // ========================================
        // Parallax on Card
        // ========================================
        const loginCard = document.getElementById('loginCard');

        document.addEventListener('mousemove', (e) => {
            if (window.innerWidth < 768) return; // Disable on mobile

            const rect = loginCard.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            const deltaX = (e.clientX - centerX) / 50;
            const deltaY = (e.clientY - centerY) / 50;

            gsap.to(loginCard, {
                rotateY: deltaX,
                rotateX: -deltaY,
                duration: 0.5,
                ease: 'power2.out',
                transformPerspective: 1000
            });
        });

        // Reset on mouse leave
        document.addEventListener('mouseleave', () => {
            gsap.to(loginCard, {
                rotateY: 0,
                rotateX: 0,
                duration: 0.5,
                ease: 'power2.out'
            });
        });

        // ========================================
        // Console Log
        // ========================================
        console.log('%c Doctor Frontera ', 'background: linear-gradient(135deg, #0EA5E9, #8B5CF6); color: white; padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: bold;');
        console.log('%c Sistema de login inicializado ', 'color: #10B981; font-size: 12px;');
    </script>
</body>
</html>
