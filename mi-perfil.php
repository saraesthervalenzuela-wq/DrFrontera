<?php
/**
 * Mi Perfil - Doctor Frontera
 * Panel de usuario para gestionar información personal y profesional
 * Rediseño 3D Inmersivo Premium con Vanta GLOBE
 */

// Iniciar output buffering para capturar cualquier salida accidental
ob_start();

require_once 'config/config.php';
require_once 'config/functions.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar autenticación
if (!isLoggedIn()) {
    header('Location: auth/login.php');
    exit;
}

// IMPORTANTE: Siempre obtener datos frescos de la sesión
// Esto asegura que si se actualizó la sesión, tengamos los datos más recientes
$currentUser = getCurrentUser();
$db = getDB();

// Determinar qué sección mostrar
$section = $_GET['section'] ?? 'vista-previa';

// Verificar permisos según el rol
$allowedSections = ['vista-previa', 'mi-informacion', 'mis-instituciones']; // Instituciones disponible para todos

// Agregar secciones adicionales para profesionales de salud
if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    $allowedSections[] = 'perfil-medico';
    $allowedSections[] = 'mis-citas';
    $allowedSections[] = 'generar-receta';
    $allowedSections[] = 'recetas';
    $allowedSections[] = 'pacientes';
    $allowedSections[] = 'registro-paciente';
    $allowedSections[] = 'editar-paciente';
    $allowedSections[] = 'perfil-paciente';
}

// Verificar si es principal de alguna institución para permitir agenda institucional
$medicoDataCheck = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
$medicoIdCheck = $medicoDataCheck ? $medicoDataCheck['id'] : 0;
$esPrincipalCheck = false;

if ($medicoIdCheck > 0) {
    $checkMedico = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND profesional_principal = 1 LIMIT 1", [$medicoIdCheck]);
    if ($checkMedico) $esPrincipalCheck = true;
}
if (!$esPrincipalCheck) {
    $checkUsuario = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND profesional_principal = 1 LIMIT 1", [$currentUser['id']]);
    if ($checkUsuario) $esPrincipalCheck = true;
}

if ($esPrincipalCheck) {
    $allowedSections[] = 'agenda-institucional';
}

// Si la sección no está permitida, redirigir a vista previa
if (!in_array($section, $allowedSections)) {
    $section = 'vista-previa';
}

// PROCESAR POST DE AGENDA INSTITUCIONAL - Antes de cualquier HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['cita_id'])) {
    error_log("🔵 === INICIO POST HANDLER ===");
    error_log("POST data: " . print_r($_POST, true));

    try {
        error_log("1️⃣ Cargando CitaEmailHelper...");
        if (file_exists(__DIR__ . '/config/CitaEmailHelper.php')) {
            require_once __DIR__ . '/config/CitaEmailHelper.php';
            error_log("✅ CitaEmailHelper cargado");
        }

        $citaId = (int)$_POST['cita_id'];
        $action = $_POST['action'];
        error_log("2️⃣ Cita ID: $citaId, Acción: $action");

        // UPDATE INMEDIATO
        error_log("3️⃣ Ejecutando UPDATE para: $action");
        if ($action === 'aceptar') {
            $db->execute("UPDATE citas SET estado = 'confirmada', updated_at = NOW() WHERE id = ?", [$citaId]);
            $verificar = $db->selectOne("SELECT estado FROM citas WHERE id = ?", [$citaId]);
            error_log("✅ Estado confirmada: " . ($verificar ? $verificar['estado'] : 'ERROR'));
        } elseif ($action === 'rechazar') {
            $motivo = isset($_POST['motivo_rechazo']) ? sanitize($_POST['motivo_rechazo']) : 'No especificado';
            $db->execute("UPDATE citas SET estado = 'rechazada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ?", [$motivo, $citaId]);
            $verificar = $db->selectOne("SELECT estado FROM citas WHERE id = ?", [$citaId]);
            error_log("❌ Estado rechazada: " . ($verificar ? $verificar['estado'] : 'ERROR'));
        } elseif ($action === 'completar') {
            $notas = isset($_POST['notas_consulta']) ? sanitize($_POST['notas_consulta']) : '';
            $db->execute("UPDATE citas SET estado = 'completada', notas_consulta = ?, updated_at = NOW() WHERE id = ?", [$notas, $citaId]);
            $verificar = $db->selectOne("SELECT estado FROM citas WHERE id = ?", [$citaId]);
            error_log("✔️ Estado completada: " . ($verificar ? $verificar['estado'] : 'ERROR'));
        } elseif ($action === 'cancelar') {
            $motivo = isset($_POST['motivo_cancelacion']) ? sanitize($_POST['motivo_cancelacion']) : 'Cancelada por el médico';
            $db->execute("UPDATE citas SET estado = 'cancelada', motivo_cancelacion = ?, updated_at = NOW() WHERE id = ?", [$motivo, $citaId]);
            $verificar = $db->selectOne("SELECT estado FROM citas WHERE id = ?", [$citaId]);
            error_log("⛔ Estado cancelada: " . ($verificar ? $verificar['estado'] : 'ERROR'));
        }

        error_log("4️⃣ Obteniendo datos para redirección...");
        $citaInfo = $db->selectOne("
            SELECT mu.institucion_id
            FROM citas c
            LEFT JOIN medicos_ubicaciones mu ON c.ubicacion_id = mu.id
            WHERE c.id = ?
        ", [$citaId]);
        $institucionId = $citaInfo ? $citaInfo['institucion_id'] : 0;
        $filtroEstado = isset($_POST['filtro_estado']) ? $_POST['filtro_estado'] : 'todas';
        error_log("Institución ID: $institucionId, Filtro: $filtroEstado");

        // Enviar email (si falla, no importa)
        error_log("5️⃣ Intentando enviar email...");
        try {
            if ($action === 'aceptar') {
                CitaEmailHelper::enviarEmailCitaConfirmada($citaId);
                CiplasticWebhook::citaConfirmada($citaId);
            } elseif ($action === 'rechazar') {
                CitaEmailHelper::enviarEmailCitaRechazada($citaId);
                CiplasticWebhook::citaCancelada($citaId);
            } elseif ($action === 'completar') {
                CitaEmailHelper::enviarEmailCitaCompletada($citaId);
                CiplasticWebhook::citaCompletada($citaId);
            } elseif ($action === 'cancelar') {
                CitaEmailHelper::enviarEmailCitaCancelada($citaId);
                CiplasticWebhook::citaCancelada($citaId);
            }
            error_log("✅ Email enviado");
        } catch (Exception $e) {
            error_log("⚠️ Error email (no crítico): " . $e->getMessage());
        }

        // Construir URL de redirección
        error_log("6️⃣ Construyendo URL de redirección...");
        $mensajes = array(
            'aceptar' => 'Cita aceptada correctamente',
            'rechazar' => 'Cita rechazada correctamente',
            'completar' => 'Cita completada correctamente',
            'cancelar' => 'Cita cancelada correctamente'
        );
        $mensaje = isset($mensajes[$action]) ? $mensajes[$action] : 'Acción completada';
        $redirectUrl = "mi-perfil.php?section=agenda-institucional&msg=" . urlencode($mensaje) . "&type=success";
        if ($institucionId > 0) {
            $redirectUrl .= "&estado_" . $institucionId . "=" . urlencode($filtroEstado);
        }
        error_log("URL: $redirectUrl");

        error_log("7️⃣ Ejecutando redirección...");
        header("Location: " . $redirectUrl);
        exit;

    } catch (Exception $e) {
        error_log("💥 ERROR CRÍTICO en POST handler: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        // Mostrar error al usuario
        echo "Error: " . $e->getMessage();
        exit;
    }
}

// Obtener datos del médico si es profesional de salud
if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    $medicoData = $db->selectOne(
        "SELECT m.*, mp.*, m.id as id
         FROM medicos m
         LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
         WHERE m.usuario_id = ?",
        [$currentUser['id']]
    );
}

$pageTitle = 'Mi Perfil - ' . SITE_NAME;

// Rol info
$rolNames = [1 => 'Administrador', 2 => 'Médico', 3 => 'Paciente', 4 => 'Veterinario', 5 => 'Dentista', 6 => 'Psicólogo', 7 => 'Nutriólogo'];
$rolColors = [1 => 'admin', 2 => 'medico', 3 => 'paciente', 4 => 'veterinario', 5 => 'dentista', 6 => 'psicologo', 7 => 'nutriologo'];
$rolIcons = [1 => 'fa-shield-alt', 2 => 'fa-user-md', 3 => 'fa-user', 4 => 'fa-paw', 5 => 'fa-tooth', 6 => 'fa-brain', 7 => 'fa-apple-alt'];
$rolId = $currentUser['rol_id'];
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>

    <!-- Preconnect para performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6.5+ -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <!-- Three.js & Vanta.js GLOBE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanta@latest/dist/vanta.globe.min.js"></script>

    <!-- GSAP 3.12+ para animaciones premium -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>

    <style>
        /* ========================================
           CSS Variables - Premium Design System
        ======================================== */
        :root {
            /* Colores principales */
            --primary: #0EA5E9;
            --primary-dark: #0369A1;
            --primary-light: #38BDF8;
            --primary-glow: rgba(14, 165, 233, 0.5);

            --accent: #8B5CF6;
            --accent-dark: #7C3AED;
            --accent-light: #A78BFA;

            /* Colores de estado */
            --success: #10B981;
            --success-light: #34D399;
            --error: #EF4444;
            --error-light: #F87171;
            --warning: #F59E0B;
            --warning-light: #FBBF24;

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

            /* Glassmorphism */
            --glass-bg: rgba(255, 255, 255, 0.03);
            --glass-bg-hover: rgba(255, 255, 255, 0.06);
            --glass-border: rgba(255, 255, 255, 0.08);
            --glass-border-hover: rgba(255, 255, 255, 0.15);
            --glass-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);

            /* Sidebar */
            --sidebar-width: 300px;
            --sidebar-collapsed: 80px;

            /* Tipografía */
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;

            /* Espaciado */
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --radius-2xl: 32px;

            /* Transiciones */
            --transition-fast: 150ms ease;
            --transition-base: 250ms ease;
            --transition-slow: 400ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-bounce: 500ms cubic-bezier(0.68, -0.55, 0.265, 1.55);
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
            background: linear-gradient(135deg, #0a0f1a 0%, #0d1525 50%, #0a192f 100%);
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--white);
        }

        /* ========================================
           3D Background - GLOBE Effect
        ======================================== */
        #vanta-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
            display: none !important;
        }

        #vanta-bg canvas {
            pointer-events: none !important;
        }

        .bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(ellipse at 30% 20%, rgba(14, 165, 233, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 70% 80%, rgba(139, 92, 246, 0.06) 0%, transparent 50%),
                radial-gradient(ellipse at center, transparent 0%, rgba(0, 0, 0, 0.4) 100%);
            z-index: 1;
            pointer-events: none;
        }

        /* ========================================
           Cursor Glow Effect
        ======================================== */
        .cursor-glow {
            position: fixed;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 2;
            transform: translate(-50%, -50%);
            transition: opacity 0.3s ease;
        }

        /* ========================================
           Main Layout Container
        ======================================== */
        .app-container {
            position: relative;
            z-index: 10;
            display: flex;
            min-height: 100vh;
        }

        /* ========================================
           Sidebar - Glassmorphism Premium
        ======================================== */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: rgba(10, 15, 30, 0.85);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            border-right: 1px solid var(--glass-border);
            z-index: 1000;
            display: flex;
            flex-direction: column;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed);
        }

        .sidebar.collapsed .sidebar-text,
        .sidebar.collapsed .user-info,
        .sidebar.collapsed .role-badge-text,
        .sidebar.collapsed .nav-badge {
            opacity: 0;
            visibility: hidden;
        }

        .sidebar.collapsed .user-avatar-wrapper {
            margin: 0 auto;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 14px;
        }

        .sidebar.collapsed .nav-link i {
            margin-right: 0;
        }

        /* Sidebar Header - User Profile */
        .sidebar-header {
            padding: 28px 24px;
            border-bottom: 1px solid var(--glass-border);
            position: relative;
            overflow: hidden;
        }

        .sidebar-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100%;
            background: linear-gradient(135deg,
                rgba(14, 165, 233, 0.1) 0%,
                rgba(139, 92, 246, 0.05) 100%);
            z-index: -1;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-avatar-wrapper {
            position: relative;
            flex-shrink: 0;
        }

        .user-avatar {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            border: 3px solid transparent;
            background: linear-gradient(135deg, var(--primary), var(--accent)) padding-box,
                        linear-gradient(135deg, var(--primary), var(--accent)) border-box;
            object-fit: cover;
            transition: all 0.3s ease;
        }

        .user-avatar-placeholder {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .user-avatar-placeholder::before {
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

        .status-indicator {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 16px;
            height: 16px;
            background: var(--success);
            border: 3px solid #0a0f1a;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
            50% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        }

        .user-info {
            flex: 1;
            min-width: 0;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .user-name {
            font-size: 1rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            letter-spacing: -0.01em;
        }

        .user-email {
            font-size: 0.75rem;
            color: var(--gray-400);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 10px;
        }

        /* Role Badge */
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .role-badge.admin {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(239, 68, 68, 0.1));
            color: #FCA5A5;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .role-badge.medico {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.1));
            color: #6EE7B7;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .role-badge.paciente {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.2), rgba(14, 165, 233, 0.1));
            color: #7DD3FC;
            border: 1px solid rgba(14, 165, 233, 0.3);
        }

        .role-badge.veterinario {
            background: linear-gradient(135deg, rgba(234, 88, 12, 0.2), rgba(234, 88, 12, 0.1));
            color: #FDBA74;
            border: 1px solid rgba(234, 88, 12, 0.3);
        }

        .role-badge.dentista {
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(6, 182, 212, 0.1));
            color: #67E8F9;
            border: 1px solid rgba(6, 182, 212, 0.3);
        }

        .role-badge.psicologo {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(139, 92, 246, 0.1));
            color: #C4B5FD;
            border: 1px solid rgba(139, 92, 246, 0.3);
        }

        .role-badge.nutriologo {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.2), rgba(34, 197, 94, 0.1));
            color: #86EFAC;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        /* Sidebar Navigation */
        .sidebar-nav {
            flex: 1;
            padding: 20px 12px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .nav-section {
            margin-bottom: 24px;
        }

        .nav-section-title {
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            padding: 0 12px;
            margin-bottom: 12px;
        }

        .sidebar.collapsed .nav-section-title {
            opacity: 0;
            height: 0;
            margin: 0;
            overflow: hidden;
        }

        .nav-list {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 4px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 14px 16px;
            border-radius: var(--radius-md);
            color: var(--gray-400);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: var(--primary);
            transform: scaleY(0);
            transition: transform 0.25s ease;
            border-radius: 0 3px 3px 0;
        }

        .nav-link:hover {
            background: var(--glass-bg-hover);
            color: var(--white);
        }

        .nav-link:hover::before {
            transform: scaleY(0.5);
        }

        .nav-link.active {
            background: linear-gradient(135deg,
                rgba(14, 165, 233, 0.15) 0%,
                rgba(14, 165, 233, 0.05) 100%);
            color: var(--white);
            border: 1px solid rgba(14, 165, 233, 0.2);
        }

        .nav-link.active::before {
            transform: scaleY(1);
        }

        .nav-link i {
            width: 20px;
            font-size: 1rem;
            margin-right: 14px;
            transition: all 0.25s ease;
        }

        .nav-link:hover i {
            color: var(--primary);
            transform: scale(1.1);
        }

        .nav-link.active i {
            color: var(--primary);
        }

        .sidebar-text {
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .nav-badge {
            margin-left: auto;
            padding: 3px 10px;
            background: var(--error);
            color: var(--white);
            font-size: 0.7rem;
            font-weight: 700;
            border-radius: 20px;
            min-width: 24px;
            text-align: center;
            animation: badgePulse 2s infinite;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        @keyframes badgePulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid var(--glass-border);
        }

        .toggle-btn {
            width: 100%;
            padding: 12px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-md);
            color: var(--gray-400);
            font-size: 0.875rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s ease;
        }

        .toggle-btn:hover {
            background: var(--glass-bg-hover);
            border-color: var(--glass-border-hover);
            color: var(--white);
        }

        .toggle-btn i {
            transition: transform 0.3s ease;
        }

        .sidebar.collapsed .toggle-btn i {
            transform: rotate(180deg);
        }

        /* ========================================
           Main Content Area
        ======================================== */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            z-index: 10;
        }

        .sidebar.collapsed ~ .main-content {
            margin-left: var(--sidebar-collapsed);
        }

        /* Top Bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 20px 32px;
            background: rgba(10, 15, 30, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .mobile-toggle {
            display: none;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-md);
            padding: 10px 14px;
            color: var(--gray-400);
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .mobile-toggle:hover {
            background: var(--glass-bg-hover);
            color: var(--white);
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .page-title-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.1rem;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.3);
        }

        .page-title h1 {
            font-size: 1.375rem;
            font-weight: 700;
            color: var(--white);
            letter-spacing: -0.02em;
        }

        .page-title span {
            font-size: 0.8rem;
            color: var(--gray-500);
            display: block;
            margin-top: 2px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .datetime-display {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 18px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            color: var(--gray-400);
            font-size: 0.8rem;
        }

        .datetime-display i {
            color: var(--primary);
        }

        /* Content Area */
        .content-area {
            padding: 32px;
            min-height: calc(100vh - 90px);
        }

        /* ========================================
           Content Cards - Glassmorphism
        ======================================== */
        .content-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            overflow: hidden;
            margin-bottom: 28px;
            box-shadow: var(--glass-shadow);
            /* transition: all 0.4s ease; */ /* Deshabilitado por petición */
            opacity: 1; /* Siempre visible */
        }

        .content-card.visible {
            opacity: 1;
        }

        .content-card:hover {
            border-color: var(--glass-border-hover);
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.6);
        }

        .card-header-premium {
            padding: 24px 28px;
            background: linear-gradient(135deg,
                rgba(14, 165, 233, 0.1) 0%,
                rgba(139, 92, 246, 0.05) 100%);
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header-premium h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--white);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-header-premium h2 i {
            color: var(--primary);
        }

        .card-body-premium {
            padding: 28px;
        }

        /* ========================================
           Alert Messages - Premium Style
        ======================================== */
        .alert-premium {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 22px;
            border-radius: var(--radius-lg);
            margin-bottom: 24px;
            /* Animation handled by GSAP or manual classes */
        }


        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-premium.success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #6EE7B7;
        }

        .alert-premium.success i {
            color: var(--success);
        }

        .alert-premium.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #FCA5A5;
        }

        .alert-premium.error i {
            color: var(--error);
        }

        .alert-premium.warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);
            color: #FCD34D;
        }

        .alert-premium.warning i {
            color: var(--warning);
        }

        /* ========================================
           Floating Decorative Elements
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
            opacity: 0.04;
            animation: floatElement 30s infinite ease-in-out;
        }

        .floating-element:nth-child(1) { top: 10%; right: 10%; animation-delay: 0s; }
        .floating-element:nth-child(2) { top: 60%; right: 5%; animation-delay: -8s; }
        .floating-element:nth-child(3) { bottom: 15%; right: 15%; animation-delay: -16s; }
        .floating-element:nth-child(4) { top: 30%; right: 20%; animation-delay: -24s; }

        @keyframes floatElement {
            0%, 100% { transform: translateY(0) rotate(0deg) scale(1); }
            25% { transform: translateY(-30px) rotate(5deg) scale(1.05); }
            50% { transform: translateY(-15px) rotate(-5deg) scale(0.95); }
            75% { transform: translateY(-40px) rotate(3deg) scale(1.02); }
        }

        .floating-element svg {
            width: 100px;
            height: 100px;
            fill: currentColor;
            color: var(--primary-light);
        }

        /* ========================================
           Responsive Design
        ======================================== */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0 !important;
            }

            .mobile-toggle {
                display: flex;
            }

            .content-area {
                padding: 24px 20px;
            }

            .topbar {
                padding: 16px 20px;
            }
        }

        @media (max-width: 640px) {
            .sidebar {
                width: 100%;
            }

            .topbar-right {
                display: none;
            }

            .page-title h1 {
                font-size: 1.125rem;
            }

            .page-title-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .content-area {
                padding: 16px;
            }

            .card-body-premium {
                padding: 20px;
            }

            .cursor-glow,
            .floating-elements {
                display: none;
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
           Mobile Menu Overlay
        ======================================== */
        .mobile-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .mobile-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* ========================================
           Loading States
        ======================================== */
        .skeleton {
            background: linear-gradient(90deg,
                var(--glass-bg) 25%,
                var(--glass-bg-hover) 50%,
                var(--glass-bg) 75%);
            background-size: 200% 100%;
            animation: skeleton 1.5s infinite;
            border-radius: var(--radius-md);
        }

        @keyframes skeleton {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* ========================================
           Scrollbar Styling
        ======================================== */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gray-700);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gray-600);
        }

        /* ========================================
           Ripple Effect for Buttons
        ======================================== */
        .ripple {
            position: relative;
            overflow: hidden;
        }

        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: rippleAnim 0.6s linear;
            pointer-events: none;
        }

        @keyframes rippleAnim {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* ========================================
           Parallax Card Effect
        ======================================== */
        .parallax-card {
            transform-style: preserve-3d;
            perspective: 1000px;
        }

        /* ========================================
           Section Title Icons Map
        ======================================== */
        .section-icon-vista-previa { background: linear-gradient(135deg, #0EA5E9, #38BDF8); }
        .section-icon-mi-informacion { background: linear-gradient(135deg, #8B5CF6, #A78BFA); }
        .section-icon-perfil-medico { background: linear-gradient(135deg, #10B981, #34D399); }
        .section-icon-mis-citas { background: linear-gradient(135deg, #F59E0B, #FBBF24); }
        .section-icon-mis-instituciones { background: linear-gradient(135deg, #EF4444, #F87171); }
        .section-icon-agenda-institucional { background: linear-gradient(135deg, #6366F1, #818CF8); }
        .section-icon-recetas { background: linear-gradient(135deg, #ec4899, #f472b6); }
        .section-icon-pacientes { background: linear-gradient(135deg, #14b8a6, #2dd4bf); }
        .section-icon-registro-paciente { background: linear-gradient(135deg, #06b6d4, #22d3ee); }
        .section-icon-perfil-paciente { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }
    </style>
</head>
<body>
    <!-- 3D Background - GLOBE Effect -->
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

    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <!-- App Container -->
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <!-- User Profile Header -->
            <div class="sidebar-header">
                <div class="user-profile">
                    <div class="user-avatar-wrapper">
                        <?php if (!empty($currentUser['foto_perfil'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($currentUser['foto_perfil']); ?>"
                                 class="user-avatar" alt="Avatar" id="userAvatar">
                        <?php else: ?>
                            <div class="user-avatar-placeholder" id="userAvatar">
                                <i class="fas <?php echo $rolIcons[$rolId] ?? 'fa-user'; ?>"></i>
                            </div>
                        <?php endif; ?>
                        <div class="status-indicator"></div>
                    </div>
                    <div class="user-info">
                        <h3 class="user-name"><?php echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); ?></h3>
                        <p class="user-email"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                        <span class="role-badge <?php echo $rolColors[$rolId] ?? 'paciente'; ?>">
                            <i class="fas <?php echo $rolIcons[$rolId] ?? 'fa-user'; ?>"></i>
                            <span class="role-badge-text"><?php echo $rolNames[$rolId] ?? 'Usuario'; ?></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <h4 class="nav-section-title">Menú Principal</h4>
                    <ul class="nav-list">
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'vista-previa' ? 'active' : ''; ?>"
                               href="?section=vista-previa">
                                <i class="fas fa-eye"></i>
                                <span class="sidebar-text">Vista Previa</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'mi-informacion' ? 'active' : ''; ?>"
                               href="?section=mi-informacion">
                                <i class="fas fa-user-edit"></i>
                                <span class="sidebar-text">Mi Información</span>
                            </a>
                        </li>

                        <?php if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])): ?>
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'perfil-medico' ? 'active' : ''; ?>"
                               href="?section=perfil-medico">
                                <i class="fas fa-user-md"></i>
                                <span class="sidebar-text"><?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Perfil Veterinario' : 'Perfil Profesional'; ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'mis-citas' ? 'active' : ''; ?>"
                               href="?section=mis-citas">
                                <i class="fas fa-calendar-check"></i>
                                <span class="sidebar-text">Mis Citas</span>
                                <?php
                                $citasPendientes = 0;
                                if ($medicoData) {
                                    $citasPendientes = $db->selectOne(
                                        "SELECT COUNT(*) as total FROM citas WHERE medico_id = ? AND estado = 'pendiente'",
                                        [$medicoData['id']]
                                    )['total'] ?? 0;
                                }
                                if ($citasPendientes > 0):
                                ?>
                                <span class="nav-badge"><?php echo $citasPendientes; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'generar-receta' ? 'active' : ''; ?>"
                               href="?section=generar-receta">
                                <i class="fas fa-file-prescription"></i>
                                <span class="sidebar-text"><?php echo $currentUser['rol_id'] == ROLE_VETERINARIO ? 'Receta Veterinaria' : 'Generar Receta'; ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo in_array($section, ['pacientes', 'registro-paciente', 'perfil-paciente']) ? 'active' : ''; ?>"
                               href="?section=pacientes">
                                <i class="fas fa-users-medical"></i>
                                <span class="sidebar-text">Mis Pacientes</span>
                            </a>
                        </li>

                        <?php endif; ?>

                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'mis-instituciones' ? 'active' : ''; ?>"
                               href="?section=mis-instituciones">
                                <i class="fas fa-hospital"></i>
                                <span class="sidebar-text">Mis Instituciones</span>
                            </a>
                        </li>

                        <?php
                        $esPrincipalInstitucion = false;
                        $medicoDataNav = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
                        $medicoIdNav = $medicoDataNav ? $medicoDataNav['id'] : 0;

                        if ($medicoIdNav > 0) {
                            $checkMedicoNav = $db->selectOne("SELECT id FROM medicos_instituciones WHERE medico_id = ? AND profesional_principal = 1 LIMIT 1", [$medicoIdNav]);
                            if ($checkMedicoNav) $esPrincipalInstitucion = true;
                        }
                        if (!$esPrincipalInstitucion) {
                            $checkUsuarioNav = $db->selectOne("SELECT id FROM usuarios_instituciones WHERE usuario_id = ? AND profesional_principal = 1 LIMIT 1", [$currentUser['id']]);
                            if ($checkUsuarioNav) $esPrincipalInstitucion = true;
                        }

                        if ($esPrincipalInstitucion):
                        ?>
                        <li class="nav-item">
                            <a class="nav-link ripple <?php echo $section === 'agenda-institucional' ? 'active' : ''; ?>"
                               href="?section=agenda-institucional">
                                <i class="fas fa-calendar-alt"></i>
                                <span class="sidebar-text">Agenda Institucional</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="nav-section">
                    <h4 class="nav-section-title">Sistema</h4>
                    <ul class="nav-list">
                        <?php if (isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link ripple" href="admin/dashboard.php">
                                <i class="fas fa-tachometer-alt"></i>
                                <span class="sidebar-text">Panel Admin</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link ripple" href="index.php">
                                <i class="fas fa-home"></i>
                                <span class="sidebar-text">Volver al Inicio</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ripple" href="auth/logout.php">
                                <i class="fas fa-sign-out-alt"></i>
                                <span class="sidebar-text">Cerrar Sesión</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="sidebar-footer">
                <button class="toggle-btn ripple" id="toggleSidebar" aria-label="Toggle sidebar">
                    <i class="fas fa-chevron-left"></i>
                    <span class="sidebar-text">Colapsar</span>
                </button>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Top Bar -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-toggle ripple" id="mobileToggle" aria-label="Toggle menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="page-title">
                        <?php
                        $sectionIcons = [
                            'vista-previa' => 'fa-eye',
                            'mi-informacion' => 'fa-user-edit',
                            'perfil-medico' => 'fa-user-md',
                            'mis-citas' => 'fa-calendar-check',
                            'mis-instituciones' => 'fa-hospital',
                            'agenda-institucional' => 'fa-calendar-alt',
                            'generar-receta' => 'fa-file-prescription',
                            'recetas' => 'fa-folder-open',
                            'pacientes' => 'fa-users-medical',
                            'registro-paciente' => 'fa-user-plus',
                            'editar-paciente' => 'fa-user-edit',
                            'perfil-paciente' => 'fa-notes-medical'
                        ];
                        $sectionTitles = [
                            'vista-previa' => 'Vista Previa',
                            'mi-informacion' => 'Mi Información',
                            'perfil-medico' => 'Perfil Médico',
                            'mis-citas' => 'Mis Citas',
                            'mis-instituciones' => 'Mis Instituciones',
                            'agenda-institucional' => 'Agenda Institucional',
                            'generar-receta' => 'Generador de Receta Médica',
                            'recetas' => 'Historial de Recetas Generadas',
                            'pacientes' => 'Mis Pacientes',
                            'registro-paciente' => 'Registrar Nuevo Paciente',
                            'editar-paciente' => 'Editar Datos del Paciente',
                            'perfil-paciente' => 'Historial Clínico del Paciente'
                        ];
                        $sectionSubtitles = [
                            'vista-previa' => 'Así se ve tu perfil público',
                            'mi-informacion' => 'Gestiona tus datos personales',
                            'perfil-medico' => 'Configura tu perfil profesional',
                            'mis-citas' => 'Administra tus consultas',
                            'mis-instituciones' => 'Tus centros de trabajo',
                            'agenda-institucional' => 'Gestión de citas institucionales',
                            'generar-receta' => 'Completa los datos y descarga el PDF para imprimir o enviar',
                            'recetas' => 'Acá puedes ver, descargar o eliminar tus recetas pasadas',
                            'pacientes' => 'Gestiónalo y visualiza los datos de tus pacientes',
                            'registro-paciente' => 'Completar información para el alta de un paciente',
                            'editar-paciente' => 'Actualizar información del expediente',
                            'perfil-paciente' => 'Toda la información referente a este paciente'
                        ];
                        ?>
                        <div class="page-title-icon section-icon-<?php echo $section; ?>">
                            <i class="fas <?php echo $sectionIcons[$section] ?? 'fa-user'; ?>"></i>
                        </div>
                        <div>
                            <h1><?php echo $sectionTitles[$section] ?? 'Mi Perfil'; ?></h1>
                            <span><?php echo $sectionSubtitles[$section] ?? 'Panel de usuario'; ?></span>
                        </div>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="datetime-display">
                        <i class="fas fa-clock"></i>
                        <span id="currentDateTime"><?php echo date('d/m/Y H:i'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Content Area -->
            <div class="content-area">
                <?php
                // Mostrar mensajes flash
                if (isset($_GET['msg']) && isset($_GET['type'])):
                    $msgType = $_GET['type'] === 'success' ? 'success' : ($_GET['type'] === 'error' ? 'error' : 'warning');
                ?>
                <div class="alert-premium <?php echo $msgType; ?>" id="alertMessage">
                    <i class="fas fa-<?php echo $msgType === 'success' ? 'check-circle' : ($msgType === 'error' ? 'exclamation-circle' : 'exclamation-triangle'); ?>"></i>
                    <span><?php echo htmlspecialchars($_GET['msg']); ?></span>
                </div>
                <?php endif; ?>

                <?php
                // Incluir la sección correspondiente
                $sectionFile = __DIR__ . "/perfil/{$section}.php";

                if (file_exists($sectionFile)) {
                    include $sectionFile;
                } else {
                    ?>
                    <div class="content-card visible">
                        <div class="card-header-premium">
                            <h2><i class="fas fa-exclamation-triangle"></i> Sección no disponible</h2>
                        </div>
                        <div class="card-body-premium">
                            <p style="color: var(--gray-400);">La sección "<?php echo htmlspecialchars($section); ?>" no está disponible en este momento.</p>
                        </div>
                    </div>
                    <?php
                }
                ?>
            </div>
        </main>
    </div>

    <script>
        // ========================================
        // Initialize Vanta.js GLOBE Background
        // ========================================
        let vantaEffect = null;

        function initVanta() {
            if (typeof VANTA !== 'undefined' && window.innerWidth > 768) {
                try {
                    vantaEffect = VANTA.GLOBE({
                        el: "#vanta-bg",
                        mouseControls: true,
                        touchControls: true,
                        gyroControls: false,
                        minHeight: 200.00,
                        minWidth: 200.00,
                        scale: 1.00,
                        scaleMobile: 1.00,
                        color: 0x0EA5E9,
                        color2: 0x8B5CF6,
                        backgroundColor: 0x0a0f1a,
                        size: 1.20,
                        points: 10.00,
                        maxDistance: 25.00,
                        spacing: 15.00
                    });
                } catch (e) {
                    console.log('Vanta.js initialization skipped');
                }
            }
        }

        // ========================================
        // DOM Ready
        // ========================================
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize 3D background
            // initVanta(); // Deshabilitado por petición del usuario para mejor rendimiento

            // Animate content cards on load
            const cards = document.querySelectorAll('.content-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('visible');
                }, 100 + (index * 100));
            });

            // Auto-dismiss alerts
            const alertMessage = document.getElementById('alertMessage');
            
            // Entrance animation for alert
            if (alertMessage) {

                gsap.from(alertMessage, {
                    opacity: 0,
                    y: -20,
                    duration: 0.5,
                    ease: 'power2.out'
                });
                
                setTimeout(() => {

                    gsap.to(alertMessage, {
                        opacity: 0,
                        y: -20,
                        duration: 0.4,
                        onComplete: () => alertMessage.remove()
                    });
                }, 5000);
            }

            // Update time display
            function updateTime() {
                const now = new Date();
                const options = {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                };
                const timeEl = document.getElementById('currentDateTime');
                if (timeEl) {
                    timeEl.textContent = now.toLocaleDateString('es-MX', options);
                }
            }
            updateTime();
            setInterval(updateTime, 60000);
        });

        // ========================================
        // Cursor Glow Effect
        // ========================================
        const cursorGlow = document.getElementById('cursorGlow');
        let cursorX = 0, cursorY = 0;
        let glowX = 0, glowY = 0;

        if (window.innerWidth > 768) {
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
        }

        // ========================================
        // Sidebar Toggle
        // ========================================
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggleSidebar');
        const mobileToggle = document.getElementById('mobileToggle');
        const mobileOverlay = document.getElementById('mobileOverlay');

        // Desktop toggle
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');

            // Save preference
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));

            // GSAP animation
            gsap.from(sidebar, {
                duration: 0.3,
                ease: 'power2.out'
            });
        });

        // Load saved preference
        if (localStorage.getItem('sidebarCollapsed') === 'true' && window.innerWidth > 1024) {
            sidebar.classList.add('collapsed');
        }

        // Mobile toggle
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('mobile-open');
            mobileOverlay.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
        });

        mobileOverlay.addEventListener('click', function() {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });

        // ========================================
        // Ripple Effect
        // ========================================
        document.querySelectorAll('.ripple').forEach(button => {
            button.addEventListener('click', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                const ripple = document.createElement('span');
                ripple.className = 'ripple-effect';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';

                this.appendChild(ripple);

                setTimeout(() => ripple.remove(), 600);
            });
        });

        // ========================================
        // Nav Link Hover Animation
        // ========================================
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active')) {
                    gsap.to(this.querySelector('i'), {
                        scale: 1.2,
                        rotation: 5,
                        duration: 0.2,
                        ease: 'back.out(1.7)'
                    });
                }
            });

            link.addEventListener('mouseleave', function() {
                gsap.to(this.querySelector('i'), {
                    scale: 1,
                    rotation: 0,
                    duration: 0.2,
                    ease: 'power2.out'
                });
            });
        });

        // ========================================
        // Content Card Parallax
        // ========================================
        /* 
        // Deshabilitado por petición del usuario - Evita distracción en formularios
        if (window.innerWidth > 1024) {
            document.querySelectorAll('.content-card').forEach(card => {
                // Deshabilitar efecto tilt 3D en los apartados de pacientes para evitar mareos en el formulario
                const currentSection = '<?php echo $section; ?>';
                if (['pacientes', 'registro-paciente', 'perfil-paciente', 'editar-paciente'].includes(currentSection)) {
                    return;
                }

                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left - rect.width / 2;
                    const y = e.clientY - rect.top - rect.height / 2;

                    gsap.to(card, {
                        rotateY: x / 50,
                        rotateX: -y / 50,
                        duration: 0.3,
                        ease: 'power2.out',
                        transformPerspective: 1000
                    });
                });

                card.addEventListener('mouseleave', () => {
                    gsap.to(card, {
                        rotateY: 0,
                        rotateX: 0,
                        duration: 0.5,
                        ease: 'power2.out'
                    });
                });
            });
        }
        */

        // ========================================
        // User Avatar Hover
        // ========================================
        const userAvatar = document.getElementById('userAvatar');
        if (userAvatar) {
            userAvatar.addEventListener('mouseenter', function() {
                gsap.to(this, {
                    scale: 1.1,
                    rotation: 5,
                    duration: 0.3,
                    ease: 'back.out(1.7)'
                });
            });

            userAvatar.addEventListener('mouseleave', function() {
                gsap.to(this, {
                    scale: 1,
                    rotation: 0,
                    duration: 0.3,
                    ease: 'power2.out'
                });
            });
        }

        // ========================================
        // Keyboard Navigation
        // ========================================
        document.addEventListener('keydown', function(e) {
            // Escape to close mobile menu
            if (e.key === 'Escape') {
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }

            // Alt + S to toggle sidebar
            if (e.altKey && e.key === 's') {
                e.preventDefault();
                if (window.innerWidth > 1024) {
                    toggleBtn.click();
                } else {
                    mobileToggle.click();
                }
            }
        });

        // ========================================
        // Toast Notification System
        // ========================================
        function showToast(message, type = 'info', duration = 4000) {
            const toast = document.createElement('div');
            toast.className = `alert-premium ${type}`;
            toast.style.cssText = `
                position: fixed;
                bottom: 24px;
                right: 24px;
                z-index: 9999;
                max-width: 400px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            `;

            const icons = {
                success: 'check-circle',
                error: 'exclamation-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };

            toast.innerHTML = `
                <i class="fas fa-${icons[type] || icons.info}"></i>
                <span>${message}</span>
            `;

            document.body.appendChild(toast);

            gsap.from(toast, {
                x: 100,
                opacity: 0,
                duration: 0.4,
                ease: 'back.out(1.7)'
            });

            setTimeout(() => {
                gsap.to(toast, {
                    x: 100,
                    opacity: 0,
                    duration: 0.3,
                    onComplete: () => toast.remove()
                });
            }, duration);
        }


        // Make showToast globally available
        window.showToast = showToast;

        // ========================================
        // Console Branding
        // ========================================
        console.log('%c Doctor Frontera ', 'background: linear-gradient(135deg, #0EA5E9, #8B5CF6); color: white; padding: 12px 24px; border-radius: 8px; font-size: 16px; font-weight: bold;');
        console.log('%c Mi Perfil - Panel Premium ', 'color: #10B981; font-size: 12px;');
        console.log('%c Powered by Vanta.js GLOBE + GSAP ', 'color: #8B5CF6; font-size: 10px;');
    </script>
</body>
</html>
