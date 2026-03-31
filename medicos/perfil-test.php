<?php
// Activar errores para debug (mantener solo en desarrollo)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

try {
    // Cargar configuraciones
    require_once '../config/config.php';
    require_once '../config/functions.php';

    // Obtener conexión DB
    $db = getDB();

    // Obtener parámetros
    $slug = $_GET['slug'] ?? '';

    if (empty($slug)) {
        throw new Exception("No se proporcionó un slug");
    }

    // Buscar médico por slug - CONSULTA CORREGIDA
    if ($slug) {
        $medico = $db->selectOne(
            "SELECT mp.*, m.usuario_id, m.created_at, m.updated_at,
                    u.nombre, u.apellido, u.email, u.activo,
                    u.telefono as usuario_telefono,
                    u.foto_perfil as usuario_foto,
                    e.nombre as especialidad_nombre,
                    e.prefijo as especialidad_prefijo,
                    e.logo as especialidad_logo,
                    mp.visitas_perfil as visitas_perfil,
                    COALESCE(u.telefono, mp.celular_publico) as telefono_publico,
                    COALESCE(u.foto_perfil, mp.foto_perfil, m.foto_perfil) as foto_principal
            FROM medicos_perfiles mp
            JOIN medicos m ON mp.medico_id = m.id
            JOIN usuarios u ON m.usuario_id = u.id
            LEFT JOIN especialidades e ON mp.especialidad_id = e.id
            WHERE mp.slug = ? AND mp.verificado = 1 AND u.activo = 1 AND mp.perfil_activo = 1",
            [$slug]
        );
    }

    if (!$medico) {
        throw new Exception("Médico no encontrado");
    }

    // Función para obtener la imagen de fondo según la especialidad
    function getSpecialtyBackgroundImage($especialidad) {
        // Normalizar el nombre de la especialidad para el nombre del archivo
        $especialidad_normalizada = strtolower(trim($especialidad ?? ''));
        $especialidad_normalizada = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $especialidad_normalizada);
        $especialidad_normalizada = preg_replace('/[^a-z0-9]/', '_', $especialidad_normalizada);

        // Mapeo de especialidades a nombres de archivo
        $especialidades_imagenes = [
            'cardiologia' => 'cardiologia.jpg',
            'dermatologia' => 'dermatologia.jpg',
            'neurologia' => 'neurologia.jpg',
            'pediatria' => 'pediatria.jpg',
            'ginecologia' => 'ginecologia.jpg',
            'oftalmologia' => 'oftalmologia.jpg',
            'traumatologia' => 'traumatologia.jpg',
            'psiquiatria' => 'psiquiatria.jpg',
            'medicina_interna' => 'medicina_interna.jpg',
            'cirugia_general' => 'cirugia_general.jpg',
            'endocrinologia' => 'endocrinologia.jpg',
            'gastroenterologia' => 'gastroenterologia.jpg',
            'neumologia' => 'neumologia.jpg',
            'urologia' => 'urologia.jpg',
            'oncologia' => 'oncologia.jpg',
            'radiologia' => 'radiologia.jpg',
            'anestesiologia' => 'anestesiologia.jpg',
            'medicina_familiar' => 'medicina_familiar.jpg',
            'geriatria' => 'geriatria.jpg',
            'reumatologia' => 'reumatologia.jpg'
        ];

        // Buscar la imagen correspondiente
        if (isset($especialidades_imagenes[$especialidad_normalizada])) {
            return $especialidades_imagenes[$especialidad_normalizada];
        }

        // Imagen por defecto si no se encuentra la especialidad
        return 'medico_general.jpg';
    }

    // Obtener la imagen de fondo para el header
    $header_background_image = getSpecialtyBackgroundImage($medico['especialidad_nombre']);

    // Debug - verificar qué imagen se está usando
    error_log("DEBUG: Especialidad: " . $medico['especialidad_nombre']);
    error_log("DEBUG: Imagen seleccionada: " . $header_background_image);

    // Actualizar visitas de forma segura
    try {
        $db->execute(
            "UPDATE medicos_perfiles SET visitas_perfil = visitas_perfil + 3 WHERE medico_id = ?",
            [$medico['medico_id']]
        );
    } catch (Exception $e) {
        error_log("Error actualizando estadísticas: " . $e->getMessage());
    }

    // Obtener datos adicionales de forma segura
    $ubicaciones = [];
    $certificados = [];
    $horarios = [];
    $reseñas = [];

    try {
        $ubicaciones = $db->select(
            "SELECT * FROM medicos_ubicaciones WHERE medico_id = ? AND activo = 1",
            [$medico['medico_id']]
        );
    } catch (Exception $e) {
        error_log("Error obteniendo ubicaciones: " . $e->getMessage());
    }

    try {
        $certificados = $db->select(
            "SELECT * FROM medicos_certificados WHERE medico_id = ? AND publico = 1",
            [$medico['medico_id']]
        );
    } catch (Exception $e) {
        error_log("Error obteniendo certificados: " . $e->getMessage());
    }

    // Obtener horarios
    try {
        $horarios = $db->select(
            "SELECT mh.*, mu.nombre_consultorio
             FROM medicos_horarios mh
             LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
             WHERE mh.medico_id = ? AND mh.activo = 1
             ORDER BY mh.dia_semana, mh.hora_inicio",
            [$medico['medico_id']]
        );

        // Debug para verificar
        error_log("Horarios encontrados para medico_id " . $medico['medico_id'] . ": " . count($horarios));
    } catch (Exception $e) {
        error_log("Error obteniendo horarios: " . $e->getMessage());
    }

    // Obtener reseñas aprobadas
    try {
        $reseñas = $db->select(
            "SELECT mr.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido
             FROM medicos_reseñas mr
             LEFT JOIN usuarios u ON mr.usuario_id = u.id
             WHERE mr.medico_id = ? AND mr.aprobado = 1
             ORDER BY mr.created_at DESC
             LIMIT 10",
            [$medico['medico_id']]
        );
    } catch (Exception $e) {
        error_log("Error obteniendo reseñas: " . $e->getMessage());
    }

    // Procesar JSON de forma segura
    $idiomas = [];
    $servicios = [];

    if (!empty($medico['idiomas_hablados'])) {
        try {
            $idiomas = json_decode($medico['idiomas_hablados'], true) ?: [];
        } catch (Exception $e) {
            error_log("Error procesando idiomas: " . $e->getMessage());
        }
    }

    if (!empty($medico['servicios_ofrecidos'])) {
        try {
            $servicios = json_decode($medico['servicios_ofrecidos'], true) ?: [];
        } catch (Exception $e) {
            error_log("Error procesando servicios: " . $e->getMessage());
        }
    }

    // Agrupar horarios por día
    $horariosPorDia = [];
    $diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    foreach ($horarios as $horario) {
        // Convertir día_semana (0-6) a nombre del día
        $diaIndex = (int)$horario['dia_semana'];
        $dia = $diasSemana[$diaIndex];

        if (!isset($horariosPorDia[$dia])) {
            $horariosPorDia[$dia] = [];
        }
        $horariosPorDia[$dia][] = $horario;
    }

    // Debug
    error_log("Horarios agrupados: " . print_r(array_keys($horariosPorDia), true));

} catch (Exception $e) {
    error_log("Error en perfil.php: " . $e->getMessage());
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Perfil no encontrado - Doctor Frontera</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <h1 class="card-title text-danger">Perfil no encontrado</h1>
                            <p class="card-text">Lo sentimos, el perfil médico que buscas no está disponible.</p>
                            <a href="../index.php" class="btn btn-primary">Volver al inicio</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?> - Doctor Frontera</title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="Perfil profesional de <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido'] . ($medico['especialidad_nombre'] ? ', especialista en ' . $medico['especialidad_nombre'] : '') . '. Consulta información, horarios y reseñas.'); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido'] . ', ' . ($medico['especialidad_nombre'] ?? 'médico') . ', consulta médica'); ?>">
    <meta name="robots" content="index, follow">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../favicon-32x32.png">

    <!-- Fuentes modernas -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;500;600;700;800;900&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Swiper.js -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <!-- AOS - Animate On Scroll -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        /* ==================== VARIABLES GLOBALES - PALETA AZUL VIBRANTE ==================== */
        :root {
            /* Colores principales - Paleta azul Doctor Frontera */
            --primary: #2c5282;
            --primary-light: #3182ce;
            --primary-dark: #1e3a5f;
            --secondary: #10B981;
            --accent: #60A5FA;

            /* Gradientes modernos */
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #2c5282 0%, #3182ce 100%);
            --gradient-3: linear-gradient(135deg, #10B981 0%, #059669 100%);
            --gradient-ocean: linear-gradient(135deg, #2c5282 0%, #1e3a5f 50%, #3182ce 100%);

            /* Grises modernos */
            --gray-50: #F9FAFB;
            --gray-100: #F3F4F6;
            --gray-200: #E5E7EB;
            --gray-300: #D1D5DB;
            --gray-400: #9CA3AF;
            --gray-500: #6B7280;
            --gray-600: #4B5563;
            --gray-700: #374151;
            --gray-800: #1F2937;
            --gray-900: #111827;

            /* Sombras modernas */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(44, 82, 130, 0.1), 0 2px 4px -1px rgba(44, 82, 130, 0.06);
            --shadow-md: 0 10px 15px -3px rgba(44, 82, 130, 0.1), 0 4px 6px -2px rgba(44, 82, 130, 0.05);
            --shadow-lg: 0 20px 25px -5px rgba(44, 82, 130, 0.15), 0 10px 10px -5px rgba(44, 82, 130, 0.04);
            --shadow-xl: 0 25px 50px -12px rgba(44, 82, 130, 0.25);
            --shadow-2xl: 0 35px 60px -15px rgba(44, 82, 130, 0.35);

            /* Transiciones */
            --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-base: 300ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 500ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-bounce: 600ms cubic-bezier(0.68, -0.55, 0.265, 1.55);

            /* Border radius */
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            --radius-full: 9999px;
        }

        /* ==================== RESET Y BASE ==================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        html {
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
            color: var(--gray-800);
            background: #f5f5f5;
            overflow-x: hidden;
        }

        /* ==================== HERO CON PARTICLES.JS ==================== */
        .profile-hero {
            position: relative;
            min-height: 550px;
            background-image: url('<?php echo htmlspecialchars('../assets/images/especialidades/' . $header_background_image); ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            display: flex;
            align-items: center;
            overflow: hidden;
            margin-top: 70px;
        }

        #particles-js {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1;
        }

        .profile-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-ocean);
            opacity: 0.92;
            z-index: 2;
        }

        .profile-hero-content {
            position: relative;
            z-index: 3;
            padding: 3rem 0;
        }

        /* ==================== AVATAR CON GLASSMORPHISM ==================== */
        .doctor-avatar-wrapper {
            position: relative;
            display: inline-block;
        }

        .doctor-avatar {
            width: 220px;
            height: 220px;
            border-radius: var(--radius-2xl);
            border: 6px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            box-shadow:
                0 8px 32px 0 rgba(31, 38, 135, 0.37),
                0 25px 50px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.5);
            object-fit: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-base);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(2deg); }
        }

        .doctor-avatar:hover {
            transform: scale(1.05) rotate(-2deg);
            box-shadow:
                0 8px 32px 0 rgba(31, 38, 135, 0.5),
                0 30px 60px rgba(0, 0, 0, 0.5);
        }

        .verified-badge-modern {
            position: absolute;
            bottom: 10px;
            right: -10px;
            background: var(--secondary);
            color: white;
            padding: 0.65rem 1.25rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.5);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 10px 25px rgba(16, 185, 129, 0.5);
            }
            50% {
                transform: scale(1.08);
                box-shadow: 0 15px 35px rgba(16, 185, 129, 0.7);
            }
        }

        /* ==================== DOCTOR INFO ==================== */
        .doctor-info-modern {
            color: white;
            text-shadow: 0 2px 15px rgba(0, 0, 0, 0.4);
        }

        .doctor-name-modern {
            font-family: 'Outfit', sans-serif;
            font-size: 3.5rem;
            font-weight: 900;
            margin-bottom: 0.75rem;
            line-height: 1.2;
            background: linear-gradient(135deg, #ffffff 0%, #e0f2fe 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .doctor-specialty-modern {
            font-size: 1.75rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .doctor-specialty-modern i {
            animation: heartbeat 2s ease-in-out infinite;
        }

        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            10%, 30% { transform: scale(1.1); }
            20%, 40% { transform: scale(1); }
        }

        /* ==================== STATS CARDS FLOTANTES ==================== */
        .stats-row-modern {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1.5rem;
            margin-top: 2.5rem;
        }

        .stat-card-modern {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-xl);
            padding: 1.75rem 1.5rem;
            text-align: center;
            transition: all var(--transition-base);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            opacity: 0;
            transition: opacity var(--transition-base);
        }

        .stat-card-modern:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        .stat-card-modern:hover::before {
            opacity: 1;
        }

        .stat-number-modern {
            font-family: 'Outfit', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            color: white;
            display: block;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .stat-label-modern {
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.95rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        /* ==================== BREADCRUMBS MODERNO ==================== */
        .breadcrumb-modern {
            background: white;
            border-radius: var(--radius-xl);
            padding: 1.25rem 2rem;
            box-shadow: var(--shadow-lg);
            margin-bottom: 2.5rem;
            border: 2px solid var(--gray-100);
            position: relative;
            z-index: 1;
        }

        .breadcrumb-modern a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition-base);
            position: relative;
        }

        .breadcrumb-modern a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width var(--transition-base);
        }

        .breadcrumb-modern a:hover {
            color: var(--primary-light);
        }

        .breadcrumb-modern a:hover::after {
            width: 100%;
        }

        /* ==================== CARDS CON NEUMORPHISM Y GLASSMORPHISM ==================== */
        .card-modern {
            background: white;
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            border: none;
            margin-bottom: 2.5rem;
            overflow: visible;
            transition: all var(--transition-base);
            position: relative;
            z-index: 1;
        }

        .card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-2);
            opacity: 0;
            transition: opacity var(--transition-base);
        }

        .card-modern:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .card-modern:hover::before {
            opacity: 1;
        }

        .card-header-modern {
            background: var(--gradient-2);
            color: white;
            padding: 1.75rem 2rem;
            border: none;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-family: 'Outfit', sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
        }

        .card-header-modern i {
            font-size: 2rem;
            animation: iconFloat 3s ease-in-out infinite;
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }

        .card-body-modern {
            padding: 2.5rem;
        }

        /* ==================== SERVICIOS CON EFECTO TILT 3D ==================== */
        .service-item-modern {
            background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
            border-radius: var(--radius-xl);
            padding: 2rem;
            margin-bottom: 1.5rem;
            border-left: 6px solid var(--primary);
            transition: all var(--transition-base);
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .service-item-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            background: var(--gradient-2);
            transition: width var(--transition-base);
            z-index: 0;
        }

        .service-item-modern::after {
            content: '';
            position: absolute;
            top: 50%;
            right: 2rem;
            transform: translateY(-50%);
            font-family: 'Font Awesome 6 Free';
            content: '\f054';
            font-weight: 900;
            font-size: 1.5rem;
            color: var(--primary);
            opacity: 0;
            transition: all var(--transition-base);
        }

        .service-item-modern:hover {
            transform: translateX(15px) scale(1.02);
            box-shadow: var(--shadow-xl);
            border-left-width: 8px;
        }

        .service-item-modern:hover::before {
            width: 100%;
            opacity: 0.03;
        }

        .service-item-modern:hover::after {
            opacity: 1;
            right: 1.5rem;
        }

        .service-name {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 0.75rem;
            position: relative;
            z-index: 1;
        }

        .service-price {
            color: var(--primary);
            font-size: 1.75rem;
            font-weight: 900;
            margin-bottom: 0.75rem;
            font-family: 'Outfit', sans-serif;
            position: relative;
            z-index: 1;
        }

        .service-description {
            color: var(--gray-600);
            line-height: 1.8;
            position: relative;
            z-index: 1;
        }

        /* ==================== BOTONES MODERNOS CON RIPPLE ==================== */
        .btn-modern-primary,
        .btn-modern-success,
        .btn-modern-whatsapp,
        .btn-modern-emergency {
            position: relative;
            border: none;
            padding: 1.25rem 2.5rem;
            border-radius: var(--radius-xl);
            font-weight: 800;
            font-size: 1.15rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            transition: all var(--transition-base);
            margin-bottom: 1.25rem;
            width: 100%;
            overflow: hidden;
            font-family: 'Outfit', sans-serif;
            letter-spacing: 0.5px;
        }

        .btn-modern-primary::before,
        .btn-modern-success::before,
        .btn-modern-whatsapp::before,
        .btn-modern-emergency::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-modern-primary:hover::before,
        .btn-modern-success:hover::before,
        .btn-modern-whatsapp:hover::before,
        .btn-modern-emergency:hover::before {
            width: 350px;
            height: 350px;
        }

        .btn-modern-primary {
            background: var(--gradient-2);
            color: white;
            box-shadow: 0 10px 25px rgba(44, 82, 130, 0.4);
        }

        .btn-modern-primary:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 35px rgba(44, 82, 130, 0.6);
            color: white;
        }

        .btn-modern-success {
            background: var(--gradient-3);
            color: white;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);
        }

        .btn-modern-success:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.6);
            color: white;
        }

        .btn-modern-whatsapp {
            background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
            color: white;
            box-shadow: 0 10px 25px rgba(37, 211, 102, 0.4);
        }

        .btn-modern-whatsapp:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 35px rgba(37, 211, 102, 0.6);
            color: white;
        }

        .btn-modern-emergency {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            box-shadow: 0 10px 25px rgba(220, 38, 38, 0.4);
            animation: emergencyPulse 2s infinite;
        }

        @keyframes emergencyPulse {
            0%, 100% {
                box-shadow: 0 10px 25px rgba(220, 38, 38, 0.4);
            }
            50% {
                box-shadow: 0 10px 35px rgba(220, 38, 38, 0.7);
            }
        }

        .btn-modern-emergency:hover {
            transform: translateY(-5px) scale(1.02);
            color: white;
        }

        /* ==================== INFO ITEMS ==================== */
        .info-item-modern {
            display: flex;
            align-items: flex-start;
            gap: 1.25rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
            border-radius: var(--radius-xl);
            margin-bottom: 1.25rem;
            transition: all var(--transition-base);
            border: 2px solid transparent;
        }

        .info-item-modern:hover {
            transform: translateX(8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
        }

        .info-item-modern i {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient-2);
            color: white;
            border-radius: var(--radius-lg);
            font-size: 1.5rem;
            flex-shrink: 0;
            box-shadow: var(--shadow);
        }

        /* ==================== HORARIOS INTERACTIVOS ==================== */
        .schedule-day {
            background: white;
            border-radius: var(--radius-xl);
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 3px solid var(--gray-200);
            transition: all var(--transition-base);
            position: relative;
            overflow: hidden;
        }

        .schedule-day::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            background: var(--gradient-2);
            transform: scaleY(0);
            transition: transform var(--transition-base);
        }

        .schedule-day:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-xl);
            transform: translateX(5px);
        }

        .schedule-day:hover::before {
            transform: scaleY(1);
        }

        .schedule-day-name {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .schedule-time {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            padding: 1rem 1.25rem;
            background: var(--gray-50);
            border-radius: var(--radius-lg);
            margin-bottom: 0.75rem;
            transition: all var(--transition-base);
            border: 2px solid transparent;
        }

        .schedule-time:hover {
            background: white;
            border-color: var(--primary-light);
            transform: translateX(10px);
            box-shadow: var(--shadow-md);
        }

        .schedule-time i {
            color: var(--primary);
            font-size: 1.25rem;
        }

        /* ==================== UBICACIONES CON MAPAS ==================== */
        .location-card-modern {
            background: white;
            border-radius: var(--radius-2xl);
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            border: 3px solid var(--gray-200);
            transition: all var(--transition-base);
            position: relative;
            overflow: hidden;
        }

        .location-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            background: var(--gradient-2);
        }

        .location-card-modern::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-2);
            opacity: 0;
            transition: opacity var(--transition-base);
            pointer-events: none;
        }

        .location-card-modern:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-2xl);
            transform: translateY(-8px);
        }

        .location-card-modern:hover::after {
            opacity: 0.02;
        }

        .location-name {
            font-family: 'Outfit', sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 1.5rem;
        }

        .map-container {
            border-radius: var(--radius-xl);
            overflow: hidden;
            margin-top: 1.5rem;
            box-shadow: var(--shadow-xl);
            border: 3px solid var(--gray-200);
            transition: all var(--transition-base);
        }

        .map-container:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-2xl);
        }

        .map-container iframe {
            width: 100%;
            height: 350px;
            border: none;
        }

        /* ==================== GALERÍA CON EFECTO HOVER ==================== */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .gallery-item {
            position: relative;
            border-radius: var(--radius-2xl);
            overflow: hidden;
            aspect-ratio: 1;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            cursor: pointer;
        }

        .gallery-item::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--gradient-2);
            opacity: 0;
            transition: opacity var(--transition-base);
            z-index: 1;
        }

        .gallery-item::after {
            content: '\f00e';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0);
            font-size: 3rem;
            color: white;
            z-index: 2;
            transition: transform var(--transition-base);
        }

        .gallery-item:hover {
            transform: scale(1.05) rotate(2deg);
            box-shadow: var(--shadow-2xl);
        }

        .gallery-item:hover::before {
            opacity: 0.7;
        }

        .gallery-item:hover::after {
            transform: translate(-50%, -50%) scale(1);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-base);
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        /* ==================== VIDEO MODERNO ==================== */
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            border: 3px solid var(--gray-200);
            transition: all var(--transition-base);
        }

        .video-container:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-2xl);
            transform: scale(1.02);
        }

        .video-container iframe,
        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }

        /* ==================== RESEÑAS ==================== */
        .review-card-modern {
            background: white;
            border-radius: var(--radius-xl);
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 3px solid var(--gray-200);
            transition: all var(--transition-base);
            position: relative;
            overflow: hidden;
        }

        .review-card-modern::before {
            content: '\f10d';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 3rem;
            color: var(--gray-100);
            opacity: 0.5;
        }

        .review-card-modern:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-xl);
            transform: translateY(-5px);
        }

        .review-header {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            margin-bottom: 1.25rem;
            position: relative;
            z-index: 1;
        }

        .review-avatar {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-full);
            background: var(--gradient-2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 800;
            font-size: 1.5rem;
            box-shadow: var(--shadow-lg);
            flex-shrink: 0;
        }

        .review-stars {
            color: #F59E0B;
            font-size: 1.25rem;
            display: flex;
            gap: 0.25rem;
        }

        /* ==================== SHARE BUTTONS ==================== */
        .share-buttons-modern {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .share-btn {
            padding: 1rem 1.75rem;
            border-radius: var(--radius-xl);
            border: none;
            color: white;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            transition: all var(--transition-base);
            box-shadow: var(--shadow-md);
            font-family: 'Outfit', sans-serif;
            position: relative;
            overflow: hidden;
        }

        .share-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.5s, height 0.5s;
        }

        .share-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .share-btn:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            color: white;
        }

        .share-btn.facebook { background: linear-gradient(135deg, #1877F2 0%, #0d5dbf 100%); }
        .share-btn.twitter { background: linear-gradient(135deg, #1DA1F2 0%, #0c85d0 100%); }
        .share-btn.linkedin { background: linear-gradient(135deg, #0A66C2 0%, #004182 100%); }
        .share-btn.whatsapp { background: linear-gradient(135deg, #25D366 0%, #128c7e 100%); }
        .share-btn.email { background: linear-gradient(135deg, var(--gray-700) 0%, var(--gray-900) 100%); }

        /* ==================== MODAL MODERNO ==================== */
        .modal-content-modern {
            border-radius: var(--radius-2xl);
            border: none;
            box-shadow: var(--shadow-2xl);
            overflow: hidden;
        }

        .modal-header-modern {
            background: var(--gradient-2);
            color: white;
            border-radius: var(--radius-2xl) var(--radius-2xl) 0 0;
            padding: 2rem 2.5rem;
            border: none;
        }

        .modal-body-modern {
            padding: 2.5rem;
        }

        .form-control {
            border-radius: var(--radius-lg);
            border: 2px solid var(--gray-200);
            padding: 0.875rem 1.25rem;
            transition: all var(--transition-base);
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(44, 82, 130, 0.1);
        }

        .form-label {
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.75rem;
            font-family: 'Outfit', sans-serif;
        }

        /* ==================== SIDEBAR STICKY ==================== */
        .sidebar-sticky {
            position: sticky;
            top: 100px;
        }

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 768px) {
            .profile-hero {
                min-height: 450px;
                background-attachment: scroll;
            }

            .doctor-avatar {
                width: 160px;
                height: 160px;
            }

            .doctor-name-modern {
                font-size: 2.25rem;
            }

            .doctor-specialty-modern {
                font-size: 1.35rem;
            }

            .stats-row-modern {
                grid-template-columns: 1fr 1fr;
            }

            .stat-number-modern {
                font-size: 2rem;
            }

            .card-body-modern {
                padding: 1.5rem;
            }

            .service-item-modern {
                padding: 1.5rem;
            }

            .gallery-grid {
                grid-template-columns: 1fr;
            }

            .sidebar-sticky {
                position: relative;
                top: 0;
            }
        }

        /* ==================== ANIMACIONES ADICIONALES ==================== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>
    <!-- Navbar Universal -->
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Hero Header con Particles.js -->
    <section class="profile-hero" data-aos="fade-in">
        <div id="particles-js"></div>
        <div class="profile-hero-content w-100">
            <div class="container">
                <div class="row align-items-center">
                    <!-- Avatar -->
                    <div class="col-lg-3 text-center mb-4 mb-lg-0" data-aos="zoom-in" data-aos-delay="100">
                        <div class="doctor-avatar-wrapper">
                            <?php if (!empty($medico['foto_principal'])): ?>
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_principal']); ?>"
                                     alt="<?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?>"
                                     class="doctor-avatar">
                            <?php else: ?>
                                <div class="doctor-avatar">
                                    <i class="fas fa-user-md fa-5x" style="color: white; opacity: 0.7;"></i>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($medico['verificado'])): ?>
                            <div class="verified-badge-modern">
                                <i class="fas fa-check-circle"></i>
                                <span>Verificado</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Información del Doctor -->
                    <div class="col-lg-9" data-aos="fade-left" data-aos-delay="200">
                        <div class="doctor-info-modern">
                            <h1 class="doctor-name-modern">
                                <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>
                            </h1>

                            <?php if (!empty($medico['especialidad_nombre'])): ?>
                            <div class="doctor-specialty-modern">
                                <i class="fas fa-stethoscope"></i>
                                <span><?php echo htmlspecialchars($medico['especialidad_nombre']); ?></span>
                            </div>
                            <?php endif; ?>

                            <!-- Stats -->
                            <div class="stats-row-modern">
                                <?php if (!empty($medico['experiencia_anos'])): ?>
                                <div class="stat-card-modern" data-aos="fade-up" data-aos-delay="300">
                                    <span class="stat-number-modern"><?php echo htmlspecialchars($medico['experiencia_anos']); ?>+</span>
                                    <span class="stat-label-modern">Años de Experiencia</span>
                                </div>
                                <?php endif; ?>

                                <div class="stat-card-modern" data-aos="fade-up" data-aos-delay="400">
                                    <span class="stat-number-modern"><?php echo number_format($medico['visitas_perfil'] ?? 0); ?></span>
                                    <span class="stat-label-modern">Visitas al Perfil</span>
                                </div>

                                <?php if (!empty($medico['ciudad'])): ?>
                                <div class="stat-card-modern" data-aos="fade-up" data-aos-delay="500">
                                    <i class="fas fa-map-marker-alt" style="font-size: 1.75rem; margin-bottom: 0.5rem;"></i>
                                    <span class="stat-label-modern"><?php echo htmlspecialchars($medico['ciudad']); ?></span>
                                </div>
                                <?php endif; ?>

                                <div class="stat-card-modern" data-aos="fade-up" data-aos-delay="600">
                                    <span class="stat-number-modern"><?php echo count($reseñas); ?></span>
                                    <span class="stat-label-modern">Reseñas</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Breadcrumbs -->
    <div class="container mt-4">
        <nav aria-label="breadcrumb" data-aos="fade-down">
            <ol class="breadcrumb breadcrumb-modern mb-0">
                <li class="breadcrumb-item"><a href="../index.php"><i class="fas fa-home"></i> Inicio</a></li>
                <li class="breadcrumb-item"><a href="index.php">Médicos</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?></li>
            </ol>
        </nav>
    </div>

    <!-- Contenido Principal -->
    <div class="container mt-4 mb-5">
        <div class="row">
            <!-- Columna Principal -->
            <div class="col-lg-8">
                <!-- Biografía -->
                <?php if (!empty($medico['biografia'])): ?>
                <div class="card-modern" data-aos="fade-up">
                    <div class="card-header-modern">
                        <i class="fas fa-user-circle"></i>
                        <span>Sobre Mí</span>
                    </div>
                    <div class="card-body-modern">
                        <p style="line-height: 1.9; color: var(--gray-700); font-size: 1.05rem;">
                            <?php echo nl2br(htmlspecialchars($medico['biografia'])); ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Servicios -->
                <?php if (!empty($servicios) && is_array($servicios)): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header-modern">
                        <i class="fas fa-concierge-bell"></i>
                        <span>Servicios Ofrecidos</span>
                    </div>
                    <div class="card-body-modern">
                        <?php foreach ($servicios as $servicio): ?>
                        <div class="service-item-modern">
                            <h4 class="service-name">
                                <i class="fas fa-check-circle" style="color: var(--secondary); margin-right: 0.5rem;"></i>
                                <?php echo htmlspecialchars($servicio['nombre'] ?? ''); ?>
                            </h4>
                            <?php if (!empty($servicio['precio'])): ?>
                            <div class="service-price">$<?php echo number_format($servicio['precio'], 2); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($servicio['descripcion'])): ?>
                            <p class="service-description mb-0"><?php echo htmlspecialchars($servicio['descripcion']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Educación y Certificaciones -->
                <?php if (!empty($certificados)): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header-modern">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Educación y Certificaciones</span>
                    </div>
                    <div class="card-body-modern">
                        <?php foreach ($certificados as $cert): ?>
                        <div class="info-item-modern">
                            <i class="fas fa-certificate"></i>
                            <div>
                                <h5 style="font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem; font-family: 'Outfit', sans-serif; font-size: 1.25rem;">
                                    <?php echo htmlspecialchars($cert['titulo']); ?>
                                </h5>
                                <?php if (!empty($cert['institucion'])): ?>
                                <p style="color: var(--primary); font-weight: 700; margin-bottom: 0.5rem; font-size: 1.05rem;">
                                    <?php echo htmlspecialchars($cert['institucion']); ?>
                                </p>
                                <?php endif; ?>
                                <?php if (!empty($cert['año'])): ?>
                                <p style="color: var(--gray-600); margin: 0; font-weight: 600;">
                                    <i class="fas fa-calendar"></i> <?php echo htmlspecialchars($cert['año']); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Galería de Fotos -->
                <?php
                $galeria = [];
                if (!empty($medico['galeria_imagenes'])) {
                    try {
                        $galeria = json_decode($medico['galeria_imagenes'], true) ?: [];
                    } catch (Exception $e) {
                        error_log("Error procesando galería: " . $e->getMessage());
                    }
                }
                if (!empty($galeria) && is_array($galeria)):
                ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-header-modern">
                        <i class="fas fa-images"></i>
                        <span>Galería</span>
                    </div>
                    <div class="card-body-modern">
                        <div class="gallery-grid">
                            <?php foreach ($galeria as $imagen): ?>
                            <div class="gallery-item" data-aos="zoom-in">
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($imagen); ?>"
                                     alt="Galería"
                                     onclick="window.open(this.src, '_blank')">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Video de YouTube -->
                <?php if (!empty($medico['video_youtube'])): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="400">
                    <div class="card-header-modern">
                        <i class="fab fa-youtube"></i>
                        <span>Video de Presentación</span>
                    </div>
                    <div class="card-body-modern">
                        <div class="video-container">
                            <?php
                            $video_url = $medico['video_youtube'];
                            if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $video_url, $matches)) {
                                $video_id = $matches[1];
                                echo '<iframe src="https://www.youtube.com/embed/' . htmlspecialchars($video_id) . '" allowfullscreen></iframe>';
                            } else {
                                echo '<p>URL de video no válida</p>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Video Reel -->
                <?php if (!empty($medico['video_reel'])): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="500">
                    <div class="card-header-modern">
                        <i class="fas fa-film"></i>
                        <span>Video Reel</span>
                    </div>
                    <div class="card-body-modern">
                        <div class="video-container">
                            <video controls style="width: 100%; border-radius: var(--radius-xl);">
                                <source src="<?php echo UPLOAD_URL . htmlspecialchars($medico['video_reel']); ?>" type="video/mp4">
                                Tu navegador no soporta el elemento de video.
                            </video>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Horarios/Agenda -->
                <?php if (!empty($horariosPorDia)): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="600">
                    <div class="card-header-modern">
                        <i class="fas fa-clock"></i>
                        <span>Horarios de Atención</span>
                    </div>
                    <div class="card-body-modern">
                        <?php $delay = 0; foreach ($diasSemana as $dia): ?>
                            <?php if (isset($horariosPorDia[$dia])): ?>
                            <div class="schedule-day" data-aos="fade-right" data-aos-delay="<?php echo $delay; ?>">
                                <div class="schedule-day-name">
                                    <i class="fas fa-calendar-day"></i>
                                    <?php echo htmlspecialchars($dia); ?>
                                </div>
                                <?php foreach ($horariosPorDia[$dia] as $horario): ?>
                                <div class="schedule-time">
                                    <i class="fas fa-clock"></i>
                                    <span style="font-weight: 700; color: var(--gray-900);">
                                        <?php echo date('g:i A', strtotime($horario['hora_inicio'])); ?> -
                                        <?php echo date('g:i A', strtotime($horario['hora_fin'])); ?>
                                    </span>
                                    <?php if (!empty($horario['nombre_consultorio'])): ?>
                                    <span style="color: var(--gray-600); margin-left: auto; font-weight: 600;">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($horario['nombre_consultorio']); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php $delay += 50; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Ubicaciones -->
                <?php if (!empty($ubicaciones)): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="700">
                    <div class="card-header-modern">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Ubicaciones</span>
                    </div>
                    <div class="card-body-modern">
                        <?php foreach ($ubicaciones as $ubicacion): ?>
                        <div class="location-card-modern" data-aos="zoom-in">
                            <?php if (!empty($ubicacion['nombre_consultorio'])): ?>
                            <h4 class="location-name">
                                <i class="fas fa-hospital" style="color: var(--primary); margin-right: 0.75rem;"></i>
                                <?php echo htmlspecialchars($ubicacion['nombre_consultorio']); ?>
                            </h4>
                            <?php endif; ?>

                            <?php if (!empty($ubicacion['direccion'])): ?>
                            <div class="info-item-modern">
                                <i class="fas fa-map-marker-alt"></i>
                                <span style="font-weight: 600; color: var(--gray-700);">
                                    <?php echo htmlspecialchars($ubicacion['direccion']); ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($ubicacion['telefono'])): ?>
                            <div class="info-item-modern">
                                <i class="fas fa-phone"></i>
                                <span style="font-weight: 600; color: var(--gray-700);">
                                    <?php echo htmlspecialchars($ubicacion['telefono']); ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($ubicacion['mapa_iframe'])): ?>
                            <div class="map-container">
                                <?php echo $ubicacion['mapa_iframe']; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Reseñas -->
                <?php if (!empty($reseñas)): ?>
                <div class="card-modern" data-aos="fade-up" data-aos-delay="800">
                    <div class="card-header-modern">
                        <i class="fas fa-star"></i>
                        <span>Reseñas de Pacientes</span>
                    </div>
                    <div class="card-body-modern">
                        <?php foreach ($reseñas as $reseña): ?>
                        <div class="review-card-modern" data-aos="fade-up">
                            <div class="review-header">
                                <div class="review-avatar">
                                    <?php
                                    $nombre = $reseña['usuario_nombre'] ?? 'A';
                                    echo strtoupper(substr($nombre, 0, 1));
                                    ?>
                                </div>
                                <div>
                                    <strong style="color: var(--gray-900); font-size: 1.15rem; font-family: 'Outfit', sans-serif;">
                                        <?php echo htmlspecialchars(($reseña['usuario_nombre'] ?? 'Anónimo') . ' ' . ($reseña['usuario_apellido'] ?? '')); ?>
                                    </strong>
                                    <div class="review-stars">
                                        <?php
                                        $calificacion = $reseña['calificacion'] ?? 5;
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $calificacion ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <p style="color: var(--gray-700); margin: 0; line-height: 1.8; font-size: 1.05rem;">
                                <?php echo htmlspecialchars($reseña['comentario'] ?? ''); ?>
                            </p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sidebar-sticky">
                    <!-- Botones de Contacto -->
                    <div class="card-modern" data-aos="fade-left">
                        <div class="card-header-modern">
                            <i class="fas fa-phone-alt"></i>
                            <span>Contacto</span>
                        </div>
                        <div class="card-body-modern">
                            <!-- Agendar Cita -->
                            <button class="btn-modern-primary" data-bs-toggle="modal" data-bs-target="#appointmentModal">
                                <i class="fas fa-calendar-plus"></i>
                                <span>Agendar Cita</span>
                            </button>

                            <!-- Teléfono -->
                            <?php if (!empty($medico['celular_publico'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($medico['celular_publico']); ?>" class="btn-modern-success">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($medico['celular_publico']); ?></span>
                            </a>
                            <?php endif; ?>

                            <!-- WhatsApp Normal -->
                            <?php if (!empty($medico['celular_publico'])): ?>
                            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $medico['celular_publico']); ?>"
                               target="_blank"
                               class="btn-modern-whatsapp">
                                <i class="fab fa-whatsapp"></i>
                                <span>WhatsApp</span>
                            </a>
                            <?php endif; ?>

                            <!-- WhatsApp Emergencia -->
                            <?php if (!empty($medico['whatsapp_emergencia'])): ?>
                            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $medico['whatsapp_emergencia']); ?>"
                               target="_blank"
                               class="btn-modern-emergency">
                                <i class="fas fa-ambulance"></i>
                                <span>WhatsApp Emergencia</span>
                            </a>
                            <?php endif; ?>

                            <!-- Email -->
                            <?php if (!empty($medico['email_publico'])): ?>
                            <a href="mailto:<?php echo htmlspecialchars($medico['email_publico']); ?>" class="btn-modern-primary">
                                <i class="fas fa-envelope"></i>
                                <span>Enviar Email</span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Información Adicional -->
                    <div class="card-modern" data-aos="fade-left" data-aos-delay="100">
                        <div class="card-header-modern">
                            <i class="fas fa-info-circle"></i>
                            <span>Información Adicional</span>
                        </div>
                        <div class="card-body-modern">
                            <!-- Idiomas -->
                            <?php if (!empty($idiomas)): ?>
                            <div class="info-item-modern">
                                <i class="fas fa-language"></i>
                                <div>
                                    <strong style="color: var(--gray-900); font-size: 1.1rem; font-family: 'Outfit', sans-serif;">Idiomas</strong>
                                    <p style="margin: 0; color: var(--gray-700); font-weight: 600;">
                                        <?php echo htmlspecialchars(implode(', ', $idiomas)); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Ciudad -->
                            <?php if (!empty($medico['ciudad'])): ?>
                            <div class="info-item-modern">
                                <i class="fas fa-map-marker-alt"></i>
                                <div>
                                    <strong style="color: var(--gray-900); font-size: 1.1rem; font-family: 'Outfit', sans-serif;">Ciudad</strong>
                                    <p style="margin: 0; color: var(--gray-700); font-weight: 600;">
                                        <?php echo htmlspecialchars($medico['ciudad'] . ($medico['estado'] ? ', ' . $medico['estado'] : '')); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Sitio Web -->
                            <?php if (!empty($medico['sitio_web'])): ?>
                            <div class="info-item-modern">
                                <i class="fas fa-globe"></i>
                                <div>
                                    <strong style="color: var(--gray-900); font-size: 1.1rem; font-family: 'Outfit', sans-serif;">Sitio Web</strong>
                                    <p style="margin: 0;">
                                        <a href="<?php echo htmlspecialchars($medico['sitio_web']); ?>"
                                           target="_blank"
                                           style="color: var(--primary); text-decoration: none; font-weight: 700;">
                                            Ver sitio web
                                        </a>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- LinkedIn -->
                            <?php if (!empty($medico['linkedin'])): ?>
                            <div class="info-item-modern">
                                <i class="fab fa-linkedin"></i>
                                <div>
                                    <strong style="color: var(--gray-900); font-size: 1.1rem; font-family: 'Outfit', sans-serif;">LinkedIn</strong>
                                    <p style="margin: 0;">
                                        <a href="<?php echo htmlspecialchars($medico['linkedin']); ?>"
                                           target="_blank"
                                           style="color: var(--primary); text-decoration: none; font-weight: 700;">
                                            Ver perfil
                                        </a>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Tipos de Consulta -->
                            <?php
                            $tipos_consulta = [];
                            if (!empty($medico['tipos_consulta'])) {
                                try {
                                    $tipos_consulta = json_decode($medico['tipos_consulta'], true) ?: [];
                                } catch (Exception $e) {}
                            }
                            if (!empty($tipos_consulta)):
                            ?>
                            <div class="info-item-modern">
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <strong style="color: var(--gray-900); font-size: 1.1rem; font-family: 'Outfit', sans-serif;">Tipos de Consulta</strong>
                                    <p style="margin: 0; color: var(--gray-700); font-weight: 600;">
                                        <?php echo htmlspecialchars(implode(', ', $tipos_consulta)); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Share Buttons -->
                    <div class="card-modern" data-aos="fade-left" data-aos-delay="200">
                        <div class="card-header-modern">
                            <i class="fas fa-share-alt"></i>
                            <span>Compartir Perfil</span>
                        </div>
                        <div class="card-body-modern">
                            <div class="share-buttons-modern">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>"
                                   target="_blank"
                                   class="share-btn facebook">
                                    <i class="fab fa-facebook-f"></i>
                                    <span>Compartir en Facebook</span>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode('Conoce a ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>"
                                   target="_blank"
                                   class="share-btn twitter">
                                    <i class="fab fa-twitter"></i>
                                    <span>Compartir en Twitter</span>
                                </a>
                                <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>"
                                   target="_blank"
                                   class="share-btn linkedin">
                                    <i class="fab fa-linkedin-in"></i>
                                    <span>Compartir en LinkedIn</span>
                                </a>
                                <a href="https://wa.me/?text=<?php echo urlencode('Conoce a ' . $medico['nombre'] . ' ' . $medico['apellido'] . ': ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>"
                                   target="_blank"
                                   class="share-btn whatsapp">
                                    <i class="fab fa-whatsapp"></i>
                                    <span>Compartir por WhatsApp</span>
                                </a>
                                <a href="mailto:?subject=<?php echo urlencode('Perfil de ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>&body=<?php echo urlencode('Te comparto este perfil médico: ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>"
                                   class="share-btn email">
                                    <i class="fas fa-envelope"></i>
                                    <span>Compartir por Email</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Agendar Cita -->
    <div class="modal fade" id="appointmentModal" tabindex="-1" aria-labelledby="appointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-content-modern">
                <div class="modal-header modal-header-modern">
                    <h5 class="modal-title" id="appointmentModalLabel" style="font-family: 'Outfit', sans-serif; font-size: 1.75rem; font-weight: 800;">
                        <i class="fas fa-calendar-plus"></i>
                        Agendar Cita con <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-body-modern">
                    <form id="appointmentForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> Nombre Completo
                                </label>
                                <input type="text" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-phone"></i> Teléfono
                                </label>
                                <input type="tel" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i> Email
                                </label>
                                <input type="email" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-calendar"></i> Fecha Preferida
                                </label>
                                <input type="date" class="form-control" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-comment"></i> Motivo de la Consulta
                                </label>
                                <textarea class="form-control" rows="4" required></textarea>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: var(--radius-lg); padding: 0.875rem 1.75rem; margin-right: 0.75rem; font-weight: 700;">
                                Cancelar
                            </button>
                            <button type="submit" class="btn btn-primary" style="background: var(--gradient-2); border: none; border-radius: var(--radius-lg); padding: 0.875rem 2.5rem; font-weight: 800;">
                                <i class="fas fa-paper-plane"></i> Enviar Solicitud
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Particles.js -->
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>

    <!-- GSAP + ScrollTrigger -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>

    <!-- Swiper.js -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <!-- AOS -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <script>
        // ==================== PARTICLES.JS CONFIGURATION ====================
        particlesJS('particles-js', {
            particles: {
                number: {
                    value: 80,
                    density: {
                        enable: true,
                        value_area: 800
                    }
                },
                color: {
                    value: '#ffffff'
                },
                shape: {
                    type: 'circle',
                    stroke: {
                        width: 0,
                        color: '#000000'
                    }
                },
                opacity: {
                    value: 0.5,
                    random: false,
                    anim: {
                        enable: false,
                        speed: 1,
                        opacity_min: 0.1,
                        sync: false
                    }
                },
                size: {
                    value: 3,
                    random: true,
                    anim: {
                        enable: false,
                        speed: 40,
                        size_min: 0.1,
                        sync: false
                    }
                },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: '#ffffff',
                    opacity: 0.4,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 2,
                    direction: 'none',
                    random: false,
                    straight: false,
                    out_mode: 'out',
                    bounce: false,
                    attract: {
                        enable: false,
                        rotateX: 600,
                        rotateY: 1200
                    }
                }
            },
            interactivity: {
                detect_on: 'canvas',
                events: {
                    onhover: {
                        enable: true,
                        mode: 'grab'
                    },
                    onclick: {
                        enable: true,
                        mode: 'push'
                    },
                    resize: true
                },
                modes: {
                    grab: {
                        distance: 140,
                        line_linked: {
                            opacity: 1
                        }
                    },
                    bubble: {
                        distance: 400,
                        size: 40,
                        duration: 2,
                        opacity: 8,
                        speed: 3
                    },
                    repulse: {
                        distance: 200,
                        duration: 0.4
                    },
                    push: {
                        particles_nb: 4
                    },
                    remove: {
                        particles_nb: 2
                    }
                }
            },
            retina_detect: true
        });

        // ==================== AOS INITIALIZATION ====================
        AOS.init({
            duration: 1000,
            once: true,
            easing: 'ease-out-cubic',
            offset: 50
        });

        // ==================== GSAP ANIMATIONS ====================
        gsap.registerPlugin(ScrollTrigger);

        // Parallax effect for hero
        gsap.to('.profile-hero', {
            backgroundPosition: '50% 100%',
            ease: 'none',
            scrollTrigger: {
                trigger: '.profile-hero',
                start: 'top top',
                end: 'bottom top',
                scrub: true
            }
        });

        // Cards and service items will use AOS animations instead of GSAP
        // This prevents visibility issues on page load

        // ==================== FORM SUBMISSION ====================
        document.getElementById('appointmentForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('¡Solicitud de cita enviada! Nos pondremos en contacto contigo pronto.');
            bootstrap.Modal.getInstance(document.getElementById('appointmentModal')).hide();
            this.reset();
        });

        // ==================== SMOOTH SCROLL ====================
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // ==================== STAT COUNTER ANIMATION ====================
        const observerOptions = {
            threshold: 0.5,
            rootMargin: '0px'
        };

        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const statNumber = entry.target;
                    const finalValue = parseInt(statNumber.textContent.replace(/\D/g, ''));
                    const duration = 2000;
                    const increment = finalValue / (duration / 16);
                    let currentValue = 0;

                    const counter = setInterval(() => {
                        currentValue += increment;
                        if (currentValue >= finalValue) {
                            statNumber.textContent = statNumber.textContent.includes('+')
                                ? finalValue + '+'
                                : finalValue.toLocaleString();
                            clearInterval(counter);
                        } else {
                            statNumber.textContent = Math.floor(currentValue).toLocaleString();
                        }
                    }, 16);

                    statsObserver.unobserve(statNumber);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.stat-number-modern').forEach(stat => {
            statsObserver.observe(stat);
        });
    </script>
</body>
</html>
