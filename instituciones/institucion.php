<?php
/**
 * Perfil de Institución - Doctor Frontera
 * Versión limpia y optimizada
 */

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
    $id = $_GET['id'] ?? '';

    if (empty($id)) {
        throw new Exception("No se proporcionó un ID de institución");
    }

    // Buscar institución por ID
    $institucion = $db->selectOne(
        "SELECT * FROM instituciones WHERE id = ? AND activo = 1",
        [$id]
    );

    if (!$institucion) {
        throw new Exception("Institución no encontrada");
    }

    // Actualizar visitas
    try {
        $db->execute(
            "UPDATE instituciones SET visitas_perfil = visitas_perfil + 3 WHERE id = ?",
            [$institucion['id']]
        );
    } catch (Exception $e) {
        error_log("Error actualizando estadísticas: " . $e->getMessage());
    }

    // Función para asegurar que la URL tenga protocolo
    function ensureUrlProtocol($url) {
        if (empty($url)) return '';
        $url = trim($url);
        if (!preg_match("~^(?:f|ht)tps?://~i", $url)) {
            $url = "https://" . $url;
        }
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        return '';
    }

    // Función para formatear número de WhatsApp
    function formatWhatsAppNumber($numero) {
        $numero_limpio = preg_replace('/[^\d+]/', '', $numero);
        if (strpos($numero_limpio, '+52') === 0) {
            return str_replace('+', '', $numero_limpio);
        }
        if (strpos($numero_limpio, '52') === 0 && strlen($numero_limpio) >= 12) {
            return $numero_limpio;
        }
        if (strlen($numero_limpio) == 10) {
            return '52' . $numero_limpio;
        }
        return $numero_limpio;
    }

    function getYoutubeId($url) {
        if (empty($url)) return null;

        $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i';
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
        return null;
    }

    // Procesar galería de fotos
    $galeria_fotos = [];
    if (!empty($institucion['galeria_fotos'])) {
        try {
            $galeria_fotos = json_decode($institucion['galeria_fotos'], true) ?: [];
        } catch (Exception $e) {
            error_log("Error procesando galería: " . $e->getMessage());
        }
    }

    // Obtener profesionales asociados
    $profesionales = getProfesionalesPorInstitucion($institucion['id'], 20);

    // Obtener IDs de médicos de esta institución para el calendario
    $medicosIds = array();
    foreach ($profesionales as $prof) {
        if (!empty($prof['medico_id'])) {
            $medicosIds[] = intval($prof['medico_id']);
        }
    }

    // Debug: Log los IDs de médicos
    error_log("Médicos de institución {$institucion['id']}: " . implode(', ', $medicosIds));

    // Obtener citas de la próxima semana
    $citasCalendario = array();

    if (!empty($medicosIds)) {
        $medicosIdsStr = implode(',', array_map('intval', $medicosIds));
        $fechaInicio = date('Y-m-d');
        $fechaFin = date('Y-m-d', strtotime('+7 days'));

        // Obtener todas las citas para filtrado dinámico en cliente
        $citasCalendario = $db->select("
            SELECT
                c.*,
                m.usuario_id,
                u.nombre as medico_nombre,
                u.apellido as medico_apellido,
                e.prefijo as especialidad_prefijo,
                e.nombre as especialidad_nombre
            FROM citas c
            INNER JOIN medicos m ON c.medico_id = m.id
            INNER JOIN usuarios u ON m.usuario_id = u.id
            LEFT JOIN especialidades e ON m.especialidad_id = e.id
            WHERE c.medico_id IN ($medicosIdsStr)
                AND c.fecha_cita BETWEEN ? AND ?
                AND c.estado IN ('pendiente', 'confirmada')
            ORDER BY c.fecha_cita ASC, c.hora_inicio ASC
        ", [$fechaInicio, $fechaFin]);
    }

    // Meta tags
    $pageTitle = htmlspecialchars($institucion['nombre']);
    $pageDescription = htmlspecialchars($institucion['descripcion'] ?? 'Institución médica de confianza');

} catch (Exception $e) {
    error_log("Error en institucion.php: " . $e->getMessage());
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Institución no encontrada - Doctor Frontera</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <h1 class="card-title text-danger">Institución no encontrada</h1>
                            <p class="card-text">Lo sentimos, la institución que buscas no está disponible.</p>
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
    <title><?php echo $pageTitle; ?> - Doctor Frontera</title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($institucion['nombre'] . ', ' . $institucion['tipo'] . ', ' . $institucion['ciudad']); ?>">

    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <style>
        :root {
            --primary: #2c5282;
            --primary-dark: #1e3a5f;
            --primary-light: #3182ce;
            --secondary: #10B981;
            --secondary-dark: #059669;
        }

        body {
            background: linear-gradient(135deg, #F0F9FF 0%, #E0E7FF 100%);
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        /* Institution Header - Diseño mejorado */
        .institution-header {
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            position: relative;
            min-height: 350px;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            /* Overlay azul directo en background, SIN ::after */
            background: linear-gradient(135deg, rgba(44, 82, 130, 0.92) 0%, rgba(49, 130, 206, 0.92) 100%);
            overflow: hidden;
        }

        /* Animated background pattern */
        .institution-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            animation: floatPattern 20s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes floatPattern {
            0%, 100% { opacity: 0.3; transform: translateY(0); }
            50% { opacity: 0.6; transform: translateY(-20px); }
        }

        /* El container debe tener z-index para estar encima del background */
        .institution-header .container {
            position: relative;
            z-index: 2;
        }

        /* Text shadow para mejorar legibilidad sobre la imagen */
        .institution-header h1,
        .institution-header h2,
        .institution-header h3,
        .institution-header p {
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        /* Logo wrapper con efecto de brillo */
        .logo-wrapper {
            position: relative;
            display: inline-block;
        }

        .logo-wrapper::before {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            border-radius: 25px;
            animation: rotateBorder 3s linear infinite;
            pointer-events: none;
        }

        @keyframes rotateBorder {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .institution-logo {
            width: 180px;
            height: 180px;
            border-radius: 25px;
            border: 5px solid rgba(255, 255, 255, 0.9);
            object-fit: contain;
            background: white;
            padding: 20px;
            box-shadow:
                0 15px 35px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            z-index: 1;
        }

        .institution-logo:hover {
            transform: translateY(-10px) scale(1.08);
            box-shadow:
                0 25px 50px rgba(0, 0, 0, 0.5),
                0 0 30px rgba(49, 130, 206, 0.4);
            border-color: var(--primary-light);
        }

        /* Institution info container */
        .institution-info {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .institution-info:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-5px);
        }

        .institution-info h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(to right, #fff, #e0f2fe);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .institution-info .badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.5rem 1rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .institution-info .badge:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }

        .institution-info .badge i {
            margin-right: 0.5rem;
        }

        /* Stats box mejorado */
        .stats-box {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.25);
            box-shadow:
                0 8px 25px rgba(0, 0, 0, 0.3),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .stats-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .stats-box:hover::before {
            left: 100%;
        }

        .stats-box:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-10px) scale(1.05);
            box-shadow:
                0 15px 40px rgba(0, 0, 0, 0.4),
                0 0 30px rgba(49, 130, 206, 0.3);
        }

        .stats-box .stats-number {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #fff 0%, #e0f2fe 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: none;
        }

        .stats-box .stats-label {
            font-size: 0.95rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }

        .stats-box .stats-icon {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 2.5rem;
            opacity: 0.15;
        }

        /* Cards - Hover mejorado */
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s ease;
            pointer-events: none;
            z-index: 1;
        }

        .card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 15px 40px rgba(44, 82, 130, 0.25);
        }

        .card:hover::before {
            left: 100%;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            font-size: 1.1rem;
            position: relative;
            z-index: 2;
        }

        .card-body {
            position: relative;
            z-index: 2;
        }

        /* Contact Buttons - Hover mejorado */
        .contact-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem 1.5rem;
            border-radius: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            width: 100%;
            margin-bottom: 1rem;
            position: relative;
            overflow: hidden;
        }

        .contact-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .contact-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .contact-btn i {
            transition: transform 0.3s ease;
        }

        .contact-btn:hover i {
            transform: scale(1.2) rotate(5deg);
        }

        .contact-btn.primary {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-dark) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .contact-btn.primary:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.5);
            color: white;
        }

        .contact-btn.secondary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(44, 82, 130, 0.3);
        }

        .contact-btn.secondary:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(44, 82, 130, 0.5);
            color: white;
        }

        .contact-btn.whatsapp {
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);
        }

        .contact-btn.whatsapp:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.5);
            color: white;
        }

        /* Social Media Buttons - Hover mejorado */
        .social-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem 1.5rem;
            border-radius: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            width: 100%;
            margin-bottom: 1rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .social-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            transform: translate(-50%, -50%);
            transition: width 0.5s, height 0.5s;
        }

        .social-btn:hover::after {
            width: 400px;
            height: 400px;
        }

        .social-btn i {
            font-size: 1.2rem;
            margin-right: 0.75rem;
            transition: transform 0.3s ease;
        }

        .social-btn:hover {
            transform: translateY(-3px) scale(1.05);
            color: white;
        }

        .social-btn:hover i {
            transform: scale(1.15) rotate(-5deg);
        }

        .facebook-btn {
            background: linear-gradient(135deg, #1877F2 0%, #0C63D4 100%);
            box-shadow: 0 4px 15px rgba(24, 119, 242, 0.3);
        }

        .facebook-btn:hover {
            box-shadow: 0 8px 25px rgba(24, 119, 242, 0.6);
        }

        .instagram-btn {
            background: linear-gradient(135deg, #E4405F 0%, #C13584 50%, #833AB4 100%);
            box-shadow: 0 4px 15px rgba(228, 64, 95, 0.3);
        }

        .instagram-btn:hover {
            box-shadow: 0 8px 25px rgba(228, 64, 95, 0.6);
        }

        .twitter-btn {
            background: linear-gradient(135deg, #1DA1F2 0%, #0C8BD9 100%);
            box-shadow: 0 4px 15px rgba(29, 161, 242, 0.3);
        }

        .twitter-btn:hover {
            box-shadow: 0 8px 25px rgba(29, 161, 242, 0.6);
        }

        /* Instagram button for reel */
        .btn-instagram {
            background: linear-gradient(135deg, #E4405F 0%, #C13584 50%, #833AB4 100%);
            color: white;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 4px 15px rgba(228, 64, 95, 0.3);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-instagram::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.5s, height 0.5s;
        }

        .btn-instagram:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-instagram:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(228, 64, 95, 0.6);
            color: white;
        }

        .btn-instagram i {
            transition: transform 0.3s ease;
        }

        .btn-instagram:hover i {
            transform: scale(1.2) rotate(-5deg);
        }

        /* Info Items - Hover mejorado */
        .info-item {
            padding: 1rem;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: 12px;
            margin-bottom: 1rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border-left: 3px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .info-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(44, 82, 130, 0.05), transparent);
            transition: left 0.5s ease;
        }

        .info-item:hover {
            background: linear-gradient(135deg, #e3f2fd 0%, #f0f7ff 100%);
            transform: translateX(8px) scale(1.02);
            border-left-color: var(--primary);
            box-shadow: 0 4px 15px rgba(44, 82, 130, 0.15);
        }

        .info-item:hover::before {
            left: 100%;
        }

        .info-item i {
            color: var(--primary);
            margin-right: 0.75rem;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .info-item:hover i {
            transform: scale(1.2) rotate(5deg);
            color: var(--primary-dark);
        }

        /* Gallery - Hover mejorado */
        .gallery-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            filter: brightness(0.95);
        }

        .gallery-image:hover {
            transform: scale(1.08) rotate(1deg);
            box-shadow: 0 15px 35px rgba(44, 82, 130, 0.4);
            filter: brightness(1.05) contrast(1.1);
            z-index: 10;
        }

        /* Wrapper para efecto de overlay en galería */
        .col-md-4 {
            position: relative;
        }

        .col-md-4::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle, transparent 50%, rgba(44, 82, 130, 0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
            border-radius: 15px;
            z-index: 1;
        }

        .col-md-4:hover::before {
            opacity: 1;
        }

        /* Profesionales Carousel */
        .profesionales-carousel-wrapper {
            position: relative;
            padding: 0 50px;
        }

        .swiper-profesionales {
            padding: 1rem 0;
        }

        .swiper-profesionales .swiper-slide {
            height: auto;
        }

        .profesional-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            border: 2px solid transparent;
        }

        .profesional-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(44, 82, 130, 0.05) 0%, rgba(49, 130, 206, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
        }

        .profesional-card:hover {
            transform: translateY(-12px) scale(1.03);
            box-shadow: 0 20px 40px rgba(44, 82, 130, 0.25);
            border-color: var(--primary-light);
        }

        .profesional-card:hover::before {
            opacity: 1;
        }

        .profesional-avatar {
            width: 100%;
            height: 250px;
            object-fit: cover;
            flex-shrink: 0;
            transition: all 0.4s ease;
            filter: brightness(0.95) saturate(0.9);
        }

        .profesional-card:hover .profesional-avatar {
            filter: brightness(1.05) saturate(1.1);
            transform: scale(1.05);
        }

        .profesional-info {
            padding: 1rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 2;
        }

        .profesional-info h6 {
            transition: color 0.3s ease;
        }

        .profesional-card:hover .profesional-info h6 {
            color: var(--primary);
        }

        .profesional-info .btn {
            margin-top: auto;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .profesional-info .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 82, 130, 0.3);
        }

        /* Swiper Navigation Buttons */
        .swiper-button-next,
        .swiper-button-prev {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
        }

        .swiper-button-next:after,
        .swiper-button-prev:after {
            font-size: 18px;
            color: var(--primary);
            font-weight: bold;
        }

        .swiper-button-next:hover,
        .swiper-button-prev:hover {
            background: var(--primary);
            transform: scale(1.1);
        }

        .swiper-button-next:hover:after,
        .swiper-button-prev:hover:after {
            color: white;
        }

        .swiper-button-disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        /* Swiper Pagination */
        .swiper-pagination-bullet {
            width: 10px;
            height: 10px;
            background: var(--primary);
            opacity: 0.3;
        }

        .swiper-pagination-bullet-active {
            opacity: 1;
            background: var(--primary);
        }

        /* CRITICAL: Fix navbar and header conflicts */
        nav.navbar,
        nav.navbar *,
        nav.navbar::before,
        nav.navbar::after,
        .navbar-brand::before,
        .navbar-brand::after,
        .institution-header::before,
        .institution-header::after {
            pointer-events: none !important;
        }

        nav.navbar .navbar-brand,
        nav.navbar .nav-link,
        nav.navbar .navbar-toggler,
        nav.navbar button,
        nav.navbar a,
        nav.navbar .dropdown-menu,
        nav.navbar .dropdown-menu * {
            pointer-events: auto !important;
        }

        /* Prevent header from extending beyond its bounds */
        .institution-header {
            overflow: hidden;
            isolation: isolate;
        }

        /* CRITICAL: Force sidebar to be clickable */
        .col-lg-4 {
            position: relative;
            z-index: 1000 !important;
        }

        .col-lg-4 *,
        .col-lg-4 .card,
        .col-lg-4 .card *,
        .col-lg-4 a,
        .col-lg-4 button,
        .col-lg-4 .info-item,
        .col-lg-4 .contact-btn,
        .col-lg-4 .social-btn,
        .col-lg-4 .share-btn {
            position: relative;
            z-index: 1001 !important;
            pointer-events: auto !important;
        }

        .col-lg-8 {
            position: relative;
            z-index: 1;
        }

        /* Ensure main content doesn't block sidebar */
        .container {
            position: relative;
            z-index: auto;
        }

        /* Map container */
        .map-container {
            height: 400px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .map-container:hover {
            box-shadow: 0 8px 25px rgba(44, 82, 130, 0.2);
            transform: scale(1.01);
        }

        /* Botón de "Cómo llegar" mejorado */
        .btn-primary.btn-lg {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .btn-primary.btn-lg::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.5s, height 0.5s;
        }

        .btn-primary.btn-lg:hover::before {
            width: 400px;
            height: 400px;
        }

        .btn-primary.btn-lg:hover {
            transform: translateY(-3px) scale(1.03);
            box-shadow: 0 8px 20px rgba(44, 82, 130, 0.4);
        }

        .btn-primary.btn-lg i {
            transition: transform 0.3s ease;
        }

        .btn-primary.btn-lg:hover i {
            transform: translateX(5px);
        }

        /* Share buttons */
        .share-buttons {
            display: flex;
            gap: 0.8rem;
            margin-top: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .share-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-size: 1.1rem;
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
            transition: width 0.4s, height 0.4s;
        }

        .share-btn:hover::before {
            width: 100px;
            height: 100px;
        }

        .share-btn:hover {
            transform: scale(1.25) rotate(10deg);
            box-shadow: 0 8px 20px rgba(0,0,0,0.4);
            color: white;
        }

        .share-btn i {
            transition: transform 0.3s ease;
            position: relative;
            z-index: 1;
        }

        .share-btn:hover i {
            transform: scale(1.1);
        }

        .share-facebook {
            background: linear-gradient(135deg, #1877f2 0%, #0C63D4 100%);
        }

        .share-twitter {
            background: linear-gradient(135deg, #1da1f2 0%, #0C8BD9 100%);
        }

        .share-whatsapp {
            background: linear-gradient(135deg, #25d366 0%, #128C7E 100%);
        }

        .share-link {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
        }

        /* Price badge - Hover mejorado */
        .price-badge {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            font-size: 2.5rem;
            padding: 1.5rem;
            border-radius: 15px;
            display: inline-block;
            font-weight: bold;
            letter-spacing: 0.5rem;
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .price-badge::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: rotate(45deg);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }

        .price-badge:hover {
            transform: scale(1.1) rotate(-2deg);
            box-shadow: 0 8px 25px rgba(243, 156, 18, 0.5);
        }

        /* Calendar Styles */
        .bg-gradient-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%) !important;
        }

        .citas-container {
            max-height: 500px;
            overflow-y: auto;
        }

        .cita-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .cita-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(44, 82, 130, 0.05), transparent);
            transition: left 0.5s ease;
        }

        .cita-card:hover {
            transform: translateX(8px) scale(1.02);
            box-shadow: 0 6px 20px rgba(44, 82, 130, 0.2);
            border-left-width: 6px;
        }

        .cita-card:hover::before {
            left: 100%;
        }

        .cita-fecha {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 0.5rem;
        }

        .cita-hora {
            background: var(--secondary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .filtros-calendario select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.5rem;
            transition: all 0.3s ease;
        }

        .filtros-calendario select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(44, 82, 130, 0.1);
        }

        .empty-state i {
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        /* YouTube Thumbnail Styles */
        .youtube-thumbnail-wrapper {
            position: relative;
            cursor: pointer;
            overflow: hidden;
            border-radius: 15px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .youtube-thumbnail-wrapper img {
            transition: all 0.4s ease;
            display: block;
        }

        .youtube-thumbnail-wrapper:hover img {
            transform: scale(1.05);
            filter: brightness(0.8);
        }

        .youtube-play-button {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80px;
            height: 80px;
            background: rgba(255, 0, 0, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 4px 20px rgba(255, 0, 0, 0.5);
        }

        .youtube-play-button i {
            color: white;
            font-size: 2.5rem;
            margin-left: 5px;
        }

        .youtube-thumbnail-wrapper:hover .youtube-play-button {
            transform: translate(-50%, -50%) scale(1.2);
            background: rgba(255, 0, 0, 1);
            box-shadow: 0 8px 30px rgba(255, 0, 0, 0.7);
        }

        /* YouTube Modal */
        .modal-content.youtube-modal {
            background: transparent;
            border: none;
        }

        .modal-content.youtube-modal .ratio {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Breadcrumb -->
    <div class="container mt-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../index.php"><i class="fas fa-home me-1"></i>Inicio</a></li>
                <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-hospital me-1"></i>Instituciones</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($institucion['nombre']); ?></li>
            </ol>
        </nav>
    </div>

    <!-- Institution Header -->
    <header class="institution-header" <?php if (!empty($institucion['fondo_personalizado'])): ?>style="background-image: linear-gradient(135deg, rgba(44, 82, 130, 0.92) 0%, rgba(49, 130, 206, 0.92) 100%), url('<?php echo UPLOAD_URL . htmlspecialchars($institucion['fondo_personalizado']); ?>');"<?php endif; ?>>
        <div class="container">
            <div class="row align-items-center g-4">
                <!-- Logo -->
                <div class="col-lg-2 col-md-3 text-center">
                    <div class="logo-wrapper">
                        <?php if (!empty($institucion['logo'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['logo']); ?>" class="institution-logo" alt="<?php echo htmlspecialchars($institucion['nombre']); ?>">
                        <?php else: ?>
                            <div class="institution-logo d-flex align-items-center justify-content-center">
                                <i class="fas fa-hospital fa-4x text-primary"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Institution Info -->
                <div class="col-lg-7 col-md-6">
                    <div class="institution-info">
                        <h1 class="mb-3"><?php echo htmlspecialchars($institucion['nombre']); ?></h1>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge">
                                <i class="fas fa-building"></i>
                                <?php echo htmlspecialchars($institucion['tipo']); ?>
                            </span>
                            <?php if (!empty($institucion['ciudad']) || !empty($institucion['estado'])): ?>
                            <span class="badge">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars(trim($institucion['ciudad'] . ', ' . $institucion['estado'], ', ')); ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($institucion['descripcion'])): ?>
                        <p class="mb-0 opacity-90" style="font-size: 1rem; line-height: 1.6;">
                            <?php
                            $desc = htmlspecialchars($institucion['descripcion']);
                            echo strlen($desc) > 150 ? substr($desc, 0, 150) . '...' : $desc;
                            ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Stats Box -->
                <div class="col-lg-3 col-md-3">
                    <div class="stats-box text-center">
                        <i class="fas fa-eye stats-icon"></i>
                        <div class="stats-number"><?php echo number_format($institucion['visitas_perfil'] ?? 0); ?></div>
                        <div class="stats-label">Visitas</div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container mb-5">
        <div class="row">
            <!-- Main Column -->
            <div class="col-lg-8">
                <!-- Description -->
                <?php if (!empty($institucion['descripcion'])): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-info-circle me-2"></i>Acerca de Nosotros
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($institucion['descripcion'])); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Gallery -->
                <?php if (!empty($galeria_fotos) && is_array($galeria_fotos)): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-images me-2"></i>Galería de Fotos
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach (array_slice($galeria_fotos, 0, 6) as $foto): ?>
                            <div class="col-md-4">
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($foto); ?>" class="gallery-image" alt="Galería" onclick="openImageModal('<?php echo UPLOAD_URL . htmlspecialchars($foto); ?>')">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Video de YouTube -->
                <?php
                $youtubeId = getYoutubeId($institucion['video_youtube'] ?? '');
                if ($youtubeId):
                ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fab fa-youtube me-2"></i>Video Institucional
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-center">
                            <div style="max-width: 800px; width: 100%;">
                                <div class="youtube-thumbnail-wrapper" onclick="openYoutubeModal('<?php echo $youtubeId; ?>')">
                                    <img src="https://img.youtube.com/vi/<?php echo $youtubeId; ?>/maxresdefault.jpg"
                                         alt="Video institucional"
                                         class="w-100 rounded shadow"
                                         onerror="this.src='https://img.youtube.com/vi/<?php echo $youtubeId; ?>/hqdefault.jpg'">
                                    <div class="youtube-play-button">
                                        <i class="fab fa-youtube"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Ubicación con Mapa -->
                <?php if (!empty($institucion['direccion'])): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-map-marked-alt me-2"></i>Ubicación
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h5 class="mb-2">
                                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                Dirección
                            </h5>
                            <p class="fs-5 mb-0"><?php echo nl2br(htmlspecialchars($institucion['direccion'])); ?></p>
                            <?php if (!empty($institucion['ciudad']) || !empty($institucion['estado'])): ?>
                            <p class="text-muted mb-0"><?php echo htmlspecialchars(trim($institucion['ciudad'] . ', ' . $institucion['estado'], ', ')); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="map-container">
                            <iframe
                                width="100%"
                                height="100%"
                                style="border:0;"
                                loading="lazy"
                                allowfullscreen
                                referrerpolicy="no-referrer-when-downgrade"
                                src="https://maps.google.com/maps?q=<?php echo urlencode($institucion['direccion']); ?>&output=embed">
                            </iframe>
                        </div>

                        <div class="mt-3">
                            <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($institucion['direccion']); ?>"
                               target="_blank"
                               class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-directions me-2"></i>Cómo llegar
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Professionals Carousel -->
                <?php if (!empty($profesionales)): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-user-md me-2"></i>Nuestros Profesionales
                        <span class="badge bg-light text-dark ms-2"><?php echo count($profesionales); ?></span>
                    </div>
                    <div class="card-body profesionales-carousel-wrapper">
                        <div class="swiper swiper-profesionales">
                            <div class="swiper-wrapper">
                                <?php foreach ($profesionales as $prof): ?>
                                <div class="swiper-slide">
                                    <div class="profesional-card">
                                        <?php if (!empty($prof['foto_perfil'])): ?>
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($prof['foto_perfil']); ?>" class="profesional-avatar" alt="<?php echo htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']); ?>">
                                        <?php else: ?>
                                            <div class="profesional-avatar bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user fa-4x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="profesional-info">
                                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']); ?></h6>
                                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($prof['especialidad_nombre'] ?? 'Profesional de la salud'); ?></p>
                                            <a href="/medicos/medico.php?id=<?php echo $prof['medico_id']; ?>" class="btn btn-sm btn-outline-primary w-100">Ver perfil</a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <!-- Navigation buttons -->
                            <div class="swiper-button-next"></div>
                            <div class="swiper-button-prev"></div>
                            <!-- Pagination -->
                            <div class="swiper-pagination"></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Calendario Semanal de Citas -->
                <?php if (!empty($profesionales)): ?>
                <div class="card">
                    <div class="card-header bg-gradient-primary text-white border-0">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="mb-2 mb-md-0">
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-week me-2"></i>
                                    Agenda Semanal
                                </h5>
                                <small class="opacity-75">Próximos 7 días</small>
                            </div>
                        </div>
                    </div>

                    <!-- Filtros -->
                    <div class="card-body border-bottom bg-light">
                        <div class="row g-3 filtros-calendario">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">
                                    <i class="fas fa-user-md me-1"></i>Filtrar por profesional
                                </label>
                                <select id="filtroProfesional" class="form-select">
                                    <option value="">Todos los profesionales</option>
                                    <?php foreach ($profesionales as $prof): ?>
                                    <option value="<?php echo $prof['medico_id']; ?>">
                                        <?php echo htmlspecialchars($prof['nombre_completo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">
                                    <i class="fas fa-calendar me-1"></i>Filtrar por día
                                </label>
                                <select id="filtroDia" class="form-select">
                                    <option value="">Todos los días</option>
                                </select>
                            </div>
                        </div>

                        <!-- Contador de resultados -->
                        <div class="mt-3">
                            <span id="contadorCitas" class="badge bg-light text-dark">
                                <i class="fas fa-calendar-check me-1"></i>
                                <span id="citasVisibles">0</span> de <span id="citasTotal">0</span> citas
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($citasCalendario)): ?>
                    <div class="card-body p-3">
                        <!-- Lista de citas -->
                        <div id="listaCitas" class="citas-container">
                            <!-- Se llenará con JavaScript -->
                        </div>

                        <!-- Mensaje cuando no hay resultados -->
                        <div id="sinResultados" class="text-center py-4" style="display: none;">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h6 class="text-muted">No hay citas que coincidan con los filtros</h6>
                        </div>
                    </div>

                    <!-- Datos en JSON para JavaScript -->
                    <script id="citasData" type="application/json">
                        <?php echo json_encode($citasCalendario, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                    </script>
                    <?php else: ?>
                    <!-- Mensaje cuando no hay citas -->
                    <div class="card-body text-center py-5">
                        <div class="empty-state">
                            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No hay citas programadas</h5>
                            <p class="text-muted mb-0">No hay citas en los próximos 7 días</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Contact Information -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-phone me-2"></i>Información de Contacto
                    </div>
                    <div class="card-body">
                        <?php if (!empty($institucion['telefono'])): ?>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <strong>Teléfono:</strong><br>
                            <a href="tel:<?php echo $institucion['telefono']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($institucion['telefono']); ?></a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($institucion['email'])): ?>
                        <div class="info-item">
                            <i class="fas fa-envelope"></i>
                            <strong>Email:</strong><br>
                            <a href="mailto:<?php echo $institucion['email']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($institucion['email']); ?></a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($institucion['direccion'])): ?>
                        <div class="info-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <strong>Dirección:</strong><br>
                            <?php echo htmlspecialchars($institucion['direccion']); ?>
                        </div>
                        <?php endif; ?>

                        <!-- Contact Buttons -->
                        <?php if (!empty($institucion['telefono'])): ?>
                        <a href="tel:<?php echo $institucion['telefono']; ?>" class="contact-btn primary">
                            <i class="fas fa-phone me-2"></i>Llamar Ahora
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($institucion['email'])): ?>
                        <a href="mailto:<?php echo $institucion['email']; ?>" class="contact-btn secondary">
                            <i class="fas fa-envelope me-2"></i>Enviar Email
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($institucion['whatsapp'])): ?>
                        <a href="https://wa.me/<?php echo formatWhatsAppNumber($institucion['whatsapp']); ?>?text=<?php echo rawurlencode('Hola, me contacto desde Doctor Frontera'); ?>" class="contact-btn whatsapp" target="_blank">
                            <i class="fab fa-whatsapp me-2"></i>WhatsApp
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Rango de Precios -->
                <?php if (!empty($institucion['rango_precios'])): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-dollar-sign me-2"></i>Rango de Precios
                    </div>
                    <div class="card-body text-center">
                        <div class="price-badge mb-3">
                            <?php
                            $rango = $institucion['rango_precios'];
                            echo str_repeat('$', strlen($rango));
                            ?>
                        </div>
                        <p class="text-muted mb-0">Rango aproximado de consultas y servicios</p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Social Media -->
                <?php if (!empty($institucion['facebook']) || !empty($institucion['instagram']) || !empty($institucion['twitter'])): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-share-alt me-2"></i>Síguenos en Redes Sociales
                    </div>
                    <div class="card-body">
                        <?php if (!empty($institucion['facebook'])):
                            $fb_url = ensureUrlProtocol($institucion['facebook']);
                            if ($fb_url):
                        ?>
                        <a href="<?php echo $fb_url; ?>" target="_blank" rel="noopener noreferrer" class="social-btn facebook-btn">
                            <i class="fab fa-facebook"></i>
                            <span>Síguenos en Facebook</span>
                        </a>
                        <?php endif; endif; ?>

                        <?php if (!empty($institucion['instagram'])):
                            $ig_url = ensureUrlProtocol($institucion['instagram']);
                            if ($ig_url):
                        ?>
                        <a href="<?php echo $ig_url; ?>" target="_blank" rel="noopener noreferrer" class="social-btn instagram-btn">
                            <i class="fab fa-instagram"></i>
                            <span>Síguenos en Instagram</span>
                        </a>
                        <?php endif; endif; ?>

                        <?php if (!empty($institucion['twitter'])):
                            $tw_url = ensureUrlProtocol($institucion['twitter']);
                            if ($tw_url):
                        ?>
                        <a href="<?php echo $tw_url; ?>" target="_blank" rel="noopener noreferrer" class="social-btn twitter-btn">
                            <i class="fab fa-twitter"></i>
                            <span>Síguenos en Twitter</span>
                        </a>
                        <?php endif; endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Video Reel -->
                <?php if (!empty($institucion['video_reel']) && trim($institucion['video_reel']) !== ''): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-film me-2"></i>Video Reel
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-center">
                            <div style="max-width: 400px; width: 100%;">
                                <video controls autoplay loop muted playsinline class="w-100 rounded shadow" style="max-height: 600px;">
                                    <source src="<?php echo UPLOAD_URL . htmlspecialchars($institucion['video_reel']); ?>" type="video/mp4">
                                    Tu navegador no soporta la reproducción de videos.
                                </video>

                                <!-- Botón de Instagram -->
                                <?php if (!empty($institucion['instagram'])):
                                    $ig_url = ensureUrlProtocol($institucion['instagram']);
                                    if ($ig_url):
                                ?>
                                <div class="text-center mt-3">
                                    <a href="<?php echo $ig_url; ?>"
                                       target="_blank"
                                       class="btn btn-instagram">
                                        <i class="fab fa-instagram me-2"></i>Ver más en Instagram
                                    </a>
                                </div>
                                <?php endif; endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Compartir Perfil -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-share-alt me-2"></i>Compartir
                    </div>
                    <div class="card-body">
                        <p class="mb-3 text-center">Comparte esta institución con familiares y amigos</p>
                        <div class="share-buttons">
                            <a href="#" class="share-btn share-facebook" onclick="shareProfile('facebook'); return false;" title="Compartir en Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="share-btn share-twitter" onclick="shareProfile('twitter'); return false;" title="Compartir en Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="share-btn share-whatsapp" onclick="shareProfile('whatsapp'); return false;" title="Compartir en WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <a href="#" class="share-btn share-link" onclick="copyProfileUrl(); return false;" title="Copiar enlace">
                                <i class="fas fa-link"></i>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- YouTube Modal -->
    <div class="modal fade" id="youtubeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content youtube-modal">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="ratio ratio-16x9">
                        <iframe id="youtubeIframe"
                                src=""
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen>
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Galería</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" class="img-fluid rounded" style="max-height: 75vh;">
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <script>
        // Image Modal
        function openImageModal(src) {
            document.getElementById('modalImage').src = src;
            const modal = new bootstrap.Modal(document.getElementById('imageModal'));
            modal.show();
        }

        // YouTube Modal
        function openYoutubeModal(videoId) {
            const youtubeIframe = document.getElementById('youtubeIframe');
            const modal = new bootstrap.Modal(document.getElementById('youtubeModal'));

            // Cargar video cuando se abre el modal con autoplay
            youtubeIframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
            modal.show();
        }

        // Limpiar iframe cuando se cierra el modal
        const youtubeModal = document.getElementById('youtubeModal');
        if (youtubeModal) {
            youtubeModal.addEventListener('hidden.bs.modal', function () {
                document.getElementById('youtubeIframe').src = '';
            });
        }

        // Initialize Profesionales Carousel
        document.addEventListener('DOMContentLoaded', function() {
            const swiperElement = document.querySelector('.swiper-profesionales');
            if (swiperElement) {
                const totalSlides = swiperElement.querySelectorAll('.swiper-slide').length;

                // Determinar si debe ser infinito
                // Solo es infinito si hay más slides que los visibles en una vista
                const shouldLoop = totalSlides > 3; // Más de 3 porque mostramos 3 a la vez en desktop

                const swiper = new Swiper('.swiper-profesionales', {
                    slidesPerView: 1,
                    spaceBetween: 20,
                    loop: shouldLoop,
                    autoplay: shouldLoop ? {
                        delay: 4000,
                        disableOnInteraction: false,
                        pauseOnMouseEnter: true
                    } : false,
                    pagination: {
                        el: '.swiper-pagination',
                        clickable: true,
                        dynamicBullets: true
                    },
                    navigation: {
                        nextEl: '.swiper-button-next',
                        prevEl: '.swiper-button-prev',
                    },
                    breakpoints: {
                        640: {
                            slidesPerView: 2,
                            spaceBetween: 20,
                        },
                        768: {
                            slidesPerView: 2,
                            spaceBetween: 25,
                        },
                        1024: {
                            slidesPerView: 3,
                            spaceBetween: 30,
                        }
                    }
                });

                // Si no hay suficientes slides para loop, ocultar botones cuando llegue al final
                if (!shouldLoop && totalSlides <= 3) {
                    // Ocultar navegación si todos los slides caben en la pantalla
                    document.querySelector('.swiper-button-next')?.remove();
                    document.querySelector('.swiper-button-prev')?.remove();
                    document.querySelector('.swiper-pagination')?.remove();
                }
            }
        });

        // Share profile functions
        function shareProfile(platform) {
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent(document.title);
            const text = encodeURIComponent('Conoce <?php echo addslashes($institucion["nombre"]); ?>');

            let shareUrl;

            switch(platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                    break;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${text}`;
                    break;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${text}%20${url}`;
                    break;
            }

            if (shareUrl) {
                window.open(shareUrl, '_blank', 'width=600,height=400');
            }
        }

        function copyProfileUrl() {
            const url = window.location.href;

            // Try to use modern clipboard API
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function() {
                    showCopyNotification();
                }).catch(function(err) {
                    fallbackCopyTextToClipboard(url);
                });
            } else {
                fallbackCopyTextToClipboard(url);
            }
        }

        function fallbackCopyTextToClipboard(text) {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.top = "-9999px";
            textArea.style.left = "-9999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();

            try {
                document.execCommand('copy');
                showCopyNotification();
            } catch (err) {
                alert('No se pudo copiar el enlace. Por favor, cópialo manualmente: ' + text);
            }

            document.body.removeChild(textArea);
        }

        function showCopyNotification() {
            // Create notification element
            const notification = document.createElement('div');
            notification.innerHTML = '<i class="fas fa-check-circle me-2"></i>¡Enlace copiado!';
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 1rem 1.5rem; border-radius: 10px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); z-index: 9999; font-weight: 600; animation: slideInRight 0.3s ease;';

            document.body.appendChild(notification);

            // Remove after 3 seconds
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }

        // Calendar functionality
        (function() {
            'use strict';

            const citasDataElement = document.getElementById('citasData');
            if (!citasDataElement) return;

            const citasData = JSON.parse(citasDataElement.textContent);
            const listaCitas = document.getElementById('listaCitas');
            const sinResultados = document.getElementById('sinResultados');
            const filtroProfesional = document.getElementById('filtroProfesional');
            const filtroDia = document.getElementById('filtroDia');
            const citasVisibles = document.getElementById('citasVisibles');
            const citasTotal = document.getElementById('citasTotal');

            // Poblar filtro de días
            const diasUnicos = [...new Set(citasData.map(c => c.fecha_cita))].sort();
            const mesesES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
            const diasES = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

            diasUnicos.forEach(fecha => {
                const date = new Date(fecha + 'T00:00:00');
                const diaSemana = diasES[date.getDay()];
                const dia = date.getDate();
                const mes = mesesES[date.getMonth()];
                const option = document.createElement('option');
                option.value = fecha;
                option.textContent = `${diaSemana.charAt(0).toUpperCase() + diaSemana.slice(1)} ${dia} de ${mes}`;
                filtroDia.appendChild(option);
            });

            // Función para crear tarjeta de cita
            function crearTarjetaCita(cita) {
                const fecha = new Date(cita.fecha_cita + 'T00:00:00');
                const diaSemana = diasES[fecha.getDay()];
                const dia = fecha.getDate();
                const mes = mesesES[fecha.getMonth()];
                const nombreMedico = `${cita.especialidad_prefijo || ''} ${cita.medico_nombre} ${cita.medico_apellido}`.trim();
                const especialidad = cita.especialidad_nombre || 'Profesional de la salud';

                return `
                    <div class="cita-card">
                        <div class="cita-fecha">
                            <i class="fas fa-calendar-day me-2"></i>
                            ${diaSemana.charAt(0).toUpperCase() + diaSemana.slice(1)} ${dia} de ${mes}
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1 fw-bold">${nombreMedico}</h6>
                                <p class="text-muted small mb-2">${especialidad}</p>
                                <span class="cita-hora">
                                    <i class="fas fa-clock me-1"></i>
                                    ${cita.hora_inicio.substring(0, 5)} - ${cita.hora_fin.substring(0, 5)}
                                </span>
                            </div>
                            <div class="text-end">
                                ${cita.estado === 'confirmada' ? '<span class="badge bg-success">Confirmada</span>' : '<span class="badge bg-warning">Pendiente</span>'}
                            </div>
                        </div>
                    </div>
                `;
            }

            // Función para filtrar y mostrar citas
            function filtrarCitas() {
                const profesionalId = filtroProfesional.value;
                const diaFecha = filtroDia.value;

                const citasFiltradas = citasData.filter(cita => {
                    const matchProfesional = !profesionalId || cita.medico_id == profesionalId;
                    const matchDia = !diaFecha || cita.fecha_cita === diaFecha;
                    return matchProfesional && matchDia;
                });

                if (citasFiltradas.length > 0) {
                    listaCitas.style.display = 'block';
                    sinResultados.style.display = 'none';

                    const html = citasFiltradas.map(cita => crearTarjetaCita(cita)).join('');
                    listaCitas.innerHTML = html;

                    citasVisibles.textContent = citasFiltradas.length;
                    citasTotal.textContent = citasData.length;
                } else {
                    listaCitas.style.display = 'none';
                    sinResultados.style.display = 'block';
                    citasVisibles.textContent = '0';
                    citasTotal.textContent = citasData.length;
                }
            }

            // Event listeners
            filtroProfesional.addEventListener('change', filtrarCitas);
            filtroDia.addEventListener('change', filtrarCitas);

            // Inicializar
            filtrarCitas();
        })();
    </script>

    <style>
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    </style>
</body>
</html>
