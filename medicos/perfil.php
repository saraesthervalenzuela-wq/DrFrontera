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
                    mp.mostrar_en_inicio,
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
        
        // DEBUG TEMPORAL - REMOVER DESPUÉS
    if (!empty($_GET['debug'])) {
        echo "<pre style='background: black; color: lime; padding: 20px; position: fixed; top: 80px; right: 20px; z-index: 9999; max-width: 400px; overflow: auto;'>";
        echo "MEDICO_ID: " . $medico['medico_id'] . "\n";
        echo "HORARIOS ENCONTRADOS: " . count($horarios) . "\n\n";
        print_r($horarios);
        echo "\n\nHORARIOS POR DÍA:\n";
        print_r($horariosPorDia);
        echo "</pre>";
    }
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
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #27ae60;
            --text-color: #2c3e50;
            --light-bg: #f8f9fa;
            --primary: #2c5282;
            --primary-light: #3182ce;
            --secondary: #38a169;
            --accent: #ed8936;
            --light: #f7fafc;
            --dark: #2d3748;
            --gray: #718096;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #f8f9fa;
            overflow-x: hidden;
        }

        /* Header */
        .navbar {
            padding: 0.3rem 0;
            height: 70px;
            overflow: visible;
            position: sticky;
            top: 0;
            z-index: 1050;
            background-color: white !important;
        }

        .navbar-brand {
            font-weight: bold;
            color: var(--primary-color) !important;
            display: flex;
            align-items: center;
            padding: 0;
            margin: 0;
            line-height: 1;
            position: relative;
            flex-shrink: 0;
        }

        .navbar-logo {
            left: 20px;
            height: 60px;
            width: auto;
            object-fit: contain;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 1000;
        }

        .navbar .container {
            align-items: center;
            height: 100%;
            max-width: 100%;
            padding: 0 5px;
        }

        .navbar-brand::after {
            content: "";
            width: 100px;
            height: 1px;
            display: block;
        }
        
        .navbar-nav .nav-link[href="../auth/login.php"] {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%) !important;
            color: white !important;
            border-radius: 25px;
            padding: 0.5rem 1.2rem !important;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.3);
            margin-left: 8px;
        }

        .navbar-nav .nav-link[href="../auth/login.php"]:hover {
            background: linear-gradient(135deg, #2980b9 0%, #1a252f 100%) !important;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.4);
        }

        /* Modificaciones para mover la navegación a la derecha */
        .navbar-collapse {
            flex-grow: 1;
            justify-content: flex-end;
        }

        .navbar-nav {
            gap: 8px;
            flex-wrap: nowrap;
        }

        .navbar-nav .nav-item {
            flex-shrink: 0;
        }

        .navbar-nav .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
            padding: 0.4rem 0.7rem !important;
            border-radius: 6px;
            white-space: nowrap;
            font-size: 0.9rem;
        }

        .navbar-nav .nav-link:hover {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--secondary-color) !important;
        }

        .navbar-nav .nav-link.active {
            background-color: rgba(52, 152, 219, 0.2) !important;
            color: var(--secondary-color) !important;
            font-weight: 600;
        }
        
        .navbar-nav .nav-link.active:hover {
            background-color: rgba(52, 152, 219, 0.3) !important;
        }

        /* Estilos para dropdown menus */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            z-index: 999999;
            display: none;
            min-width: 200px;
            padding: 0.5rem 0;
            margin: 0.125rem 0 0;
            font-size: 0.875rem;
            color: #212529;
            text-align: left;
            list-style: none;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid rgba(0,0,0,.15);
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }

        /* Mostrar dropdown al hacer hover */
        .dropdown:hover .dropdown-menu {
            display: block !important;
        }

        .dropdown-item {
            display: block;
            width: 100%;
            padding: 0.5rem 1rem;
            clear: both;
            font-weight: 400;
            color: #212529;
            text-align: inherit;
            text-decoration: none;
            white-space: nowrap;
            background-color: transparent;
            border: 0;
            font-size: 0.85rem;
            transition: background-color 0.15s ease-in-out, color 0.15s ease-in-out;
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            color: #1e2125;
            background-color: rgba(52, 152, 219, 0.1);
            text-decoration: none;
        }

        .dropdown-item:active {
            color: #fff;
            background-color: var(--secondary-color);
            text-decoration: none;
        }

        /* Dropdown toggle arrow */
        .dropdown-toggle::after {
            display: inline-block;
            margin-left: 0.255em;
            vertical-align: 0.255em;
            content: "";
            border-top: 0.3em solid;
            border-right: 0.3em solid transparent;
            border-bottom: 0;
            border-left: 0.3em solid transparent;
            transition: transform 0.2s ease;
        }

        .dropdown:hover .dropdown-toggle::after {
            transform: rotate(180deg);
        }

        /* Mega dropdowns */
        .mega-dropdown .dropdown-menu {
            min-width: 350px;
            z-index: 999999;
        }

        @media (min-width: 992px) {
            .mega-dropdown .dropdown-menu {
                width: 400px;
                left: 50%;
                transform: translateX(-50%);
                padding: 0.8rem;
            }
            
            .mega-dropdown:hover .dropdown-menu {
                display: flex !important;
                flex-wrap: wrap;
            }
            
            .mega-dropdown .dropdown-menu .dropdown-item {
                width: 50%;
                flex: 0 0 50%;
            }
        }

        /* Separadores en dropdowns */
        .dropdown-divider {
            height: 0;
            margin: 0.5rem 0;
            overflow: hidden;
            border-top: 1px solid rgba(0,0,0,0.15);
        }

        /* Dropdown menu end (alineado a la derecha) */
        .dropdown-menu-end {
            right: 0;
            left: auto;
        }

        /* Responsive navbar adjustments */
        @media (max-width: 991px) {
            .navbar-nav {
                gap: 5px;
                padding-top: 0.5rem;
            }
            
            .navbar-nav .nav-item {
                margin: 2px 0;
            }
            
            .dropdown-menu {
                position: static !important;
                float: none;
                width: auto;
                margin-top: 0.3rem;
                background-color: rgba(248, 249, 250, 0.95);
                border: 1px solid rgba(52, 152, 219, 0.2);
                box-shadow: inset 0 1px 4px rgba(0,0,0,0.1);
                border-radius: 6px;
            }
            
            .dropdown-item {
                padding: 0.4rem 1rem;
                color: var(--text-color);
                font-size: 0.8rem;
            }
        }

        .container {
            max-width: 100%;
            padding-left: 10px;
            padding-right: 10px;
        }

        /* Compactar aún más en pantallas pequeñas */
        @media (max-width: 1200px) {
            .navbar-nav .nav-link {
                font-size: 0.85rem;
                padding: 0.3rem 0.5rem !important;
            }
        }

        @media (max-width: 1400px) {
            .navbar-nav {
                gap: 5px;
            }
        }

        /* =================== BANNER CON IMAGEN DE ESPECIALIDAD =================== */
        .profile-header {
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            position: relative;
            min-height: 300px;
            display: flex;
            align-items: center;
            /* Fondo personalizado o por defecto */
            <?php if (!empty($medico['fondo_personalizado'])): ?>
            background-image: url('<?php echo UPLOAD_URL . htmlspecialchars($medico['fondo_personalizado']); ?>');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            <?php else: ?>
            background: linear-gradient(135deg, rgba(44, 82, 130, 0.9) 0%, rgba(49, 130, 206, 0.9) 100%);
            <?php endif; ?>
        }
        
        /* Banner personalizado superior */
        .medico-banner-personalizado {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            margin-bottom: 0;
        }
        
        /* Eliminamos el pseudo-elemento ::before que estaba bloqueando la imagen */
        
        .profile-header .container {
            position: relative;
            z-index: 2;
        }
        
        /* Mejorar legibilidad del texto sobre la imagen */
        .profile-header h1,
        .profile-header h2,
        .profile-header .verified-badge {
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7);
        }
        
        /* Contenedor para nombre y especialidad con fondo */
        .doctor-info-container {
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(8px);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        /* Stats boxes menos opacas */
        .profile-header .stats-box {
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Avatar con efectos visuales */
        .doctor-avatar {
            position: relative;
        }
        
        /* Efecto difuminado en los bordes con box-shadow múltiple */
        .doctor-avatar::before {
            content: '';
            position: absolute;
            top: -3px;
            left: -3px;
            right: -3px;
            bottom: -3px;
            border-radius: 18px;
            background: linear-gradient(45deg, 
                rgba(255, 255, 255, 0.3) 0%, 
                transparent 30%, 
                transparent 70%, 
                rgba(255, 255, 255, 0.3) 100%);
            z-index: -1;
        }
        
        .doctor-avatar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, 
                transparent 0%, 
                rgba(255, 255, 255, 0.1) 50%, 
                transparent 100%);
            pointer-events: none;
        }
        
        /* Forzar que las propiedades de background se apliquen */
        #profileHeader {
            background-attachment: scroll !important;
        }
        /* ================================================================================== */

        .doctor-avatar {
            width: 150px !important;
            height: 150px !important;
            border-radius: 15px !important;
            border: 3px solid rgba(255, 255, 255, 0.9) !important;
            object-fit: cover;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3) !important;
        }

        .verified-badge {
            background: var(--secondary);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .stats-box {
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .stats-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
        }

        .stats-label {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            border-radius: 12px 12px 0 0 !important;
            padding: 1rem 1.5rem;
            font-weight: 600;
            border: none;
        }

        .service-item {
            background: var(--light);
            border-radius: 8px;
            padding: 0.8rem 1rem;
            margin-bottom: 0.8rem;
            border-left: 4px solid var(--primary);
            transition: all 0.2s ease;
        }

        .service-item:hover {
            background: #e6f7ff;
            transform: translateX(5px);
        }

        .contact-btn {
            background: linear-gradient(135deg, var(--secondary) 0%, #48bb78 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.2rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            width: 100%;
            margin-bottom: 0.8rem;
        }

        .contact-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(56, 161, 105, 0.3);
            color: white;
        }

        .contact-btn.secondary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .contact-btn.secondary:hover {
            box-shadow: 0 5px 15px rgba(44, 82, 130, 0.3);
        }

        .contact-btn.whatsapp {
            background: #25d366;
            color: white;
        }

        .contact-btn.whatsapp:hover {
            background: #128c7e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
            color: white;
        }

        .contact-btn.whatsapp-emergency {
            background: #C70404;
            color: white;
        }

        .contact-btn.whatsapp-emergency:hover {
            background: #FF0A0A;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
            color: white;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding: 1rem;
            background: var(--light);
            border-radius: 8px;
        }

        .info-item i {
            width: 24px;
            color: var(--primary);
            margin-right: 1rem;
            margin-top: 0.2rem;
        }

        .location-item {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
        }

        .breadcrumb {
            background: white;
            border-radius: 8px;
            padding: 0.8rem 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .share-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .share-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .share-btn:hover {
            transform: scale(1.1);
        }

        .share-facebook { background: #1877f2; }
        .share-twitter { background: #1da1f2; }
        .share-whatsapp { background: #25d366; }
        .share-link { background: #6c757d; }

        /* Horarios Section */
        .schedule-card {
            border-left: 4px solid var(--primary);
        }

        .schedule-day {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem;
            margin-bottom: 0.5rem;
            background: #f8f9fa;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .clickable-day {
            cursor: pointer;
        }

        .clickable-day:hover {
            background: #e3f2fd;
            border-left: 3px solid var(--primary);
            transform: translateX(3px);
        }

        .schedule-day:hover {
            background: #e9ecef;
        }

        .day-name {
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
        }

        .schedule-times {
            color: var(--text-color);
        }

        .schedule-location {
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* Modal de citas */
        .appointment-modal .modal-dialog {
            max-width: 600px;
        }

        .time-slot {
            padding: 0.5rem 1rem;
            margin: 0.25rem;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }

        .time-slot:hover {
            border-color: var(--primary);
            background: #f8f9fa;
        }

        .time-slot.selected {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .time-slot.unavailable {
            background: #f8d7da;
            color: #721c24;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            opacity: 0.65;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }

        @media (max-width: 768px) {
            .doctor-avatar {
                width: 120px;
                height: 120px;
            }
            
            .doctor-info-container {
                padding: 1rem;
                margin-top: 1rem;
            }
            
            .stats-number {
                font-size: 1.5rem;
            }
            
            .contact-btn {
                padding: 0.7rem 1rem;
                font-size: 0.9rem;
            }
            
            .share-buttons {
                justify-content: center;
            }
            
            .schedule-day {
                flex-direction: column;
                align-items: flex-start;
            }
            
            /* Estilos para botones de redes sociales */
            .social-btn {
                transition: all 0.3s ease;
                border-radius: 20px;
                font-size: 0.8rem;
                padding: 0.4rem 0.8rem;
                margin-bottom: 0.5rem;
            }

            .social-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            }

            .facebook-btn {
                border-color: #1877f2;
                color: #1877f2;
            }

            .facebook-btn:hover {
                background-color: #1877f2;
                color: white;
                border-color: #1877f2;
            }

            .instagram-btn {
                border-color: #E4405F;
                color: #E4405F;
            }

            .instagram-btn:hover {
                background: linear-gradient(45deg, #f09433 0%,#e6683c 25%,#dc2743 50%,#cc2366 75%,#bc1888 100%);
                color: white;
                border-color: #E4405F;
            }

            .tiktok-btn {
                border-color: #000000;
                color: #000000;
            }

            .tiktok-btn:hover {
                background-color: #000000;
                color: white;
                border-color: #000000;
            }
            
            /* Botón de Instagram con gradiente oficial */
            .btn-instagram {
                background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%);
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 25px;
                font-weight: 600;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(188, 24, 136, 0.3);
            }

            .btn-instagram:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(188, 24, 136, 0.4);
                color: white;
                filter: brightness(1.1);
            }

            .btn-instagram:active {
                transform: translateY(0);
            }

            .btn-instagram i {
                font-size: 1.2rem;
            }
            
            /* Estilos para mapa */
            .map-link-preview {
                display: block;
            }

            .map-placeholder {
                height: 200px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 10px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                color: white;
                transition: all 0.3s ease;
            }

            .map-placeholder:hover {
                transform: scale(1.02);
                box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
            }

            .map-placeholder i {
                color: white;
            }

            .map-placeholder p {
                color: white;
                margin: 0;
            }

            .location-item {
                background: white;
                border-radius: 8px;
                padding: 1.5rem;
                margin-bottom: 1rem;
                border-left: 4px solid var(--primary);
            }
            
            /* Estilos para especialidades y certificaciones */
            .bg-light {
                transition: all 0.3s ease;
            }

            .bg-light:hover {
                background-color: #e3f2fd !important;
                transform: translateX(5px);
            }

            .border.rounded {
                transition: all 0.3s ease;
            }

            .border.rounded:hover {
                box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
                transform: translateY(-3px);
            }
        }
        
        /* Estilos para slots con duración personalizada */
        .time-slot {
            padding: 0.8rem 1rem;
            margin: 0.25rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
            position: relative;
        }

        .time-slot .text-primary {
            font-weight: 600;
        }
    
        .time-slot:hover:not(.unavailable) {
            border-color: var(--primary);
            background: #f8f9fa;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .time-slot.selected {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
        }

        .time-slot.selected .text-muted,
        .time-slot.selected .text-primary {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .time-slot.unavailable {
            background: #f8d7da;
            color: #721c24;
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* Badge de duración */
        .badge.bg-primary {
            font-size: 0.9rem;
            padding: 0.4rem 0.8rem;
        }

        /* Alert pequeño para horarios */
        .alert-sm {
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
        }
        
        /* Estilos para el cuadro de médico verificado en móviles */
        .verified-stats-box {
            background: rgba(52, 152, 219, 0.9) !important;
        }
        
        .verified-stats-box .stats-number {
            color: white;
        }
        
        .verified-stats-box .stats-label {
            color: white;
            opacity: 0.95;
        }
        
        .verified-icon {
            font-size: 1.8rem !important;
        }
        
        /* Mejoras para móviles en el header del perfil */
        @media (max-width: 991px) {
            .profile-header {
                padding: 1.5rem 0;
                min-height: auto;
            }
            
            .profile-header .row {
                flex-direction: column;
            }
            
            .profile-header .col-md-2,
            .profile-header .col-md-6,
            .profile-header .col-md-4 {
                width: 100%;
                margin-bottom: 1rem;
            }
            
            .doctor-info-container {
                padding: 1rem;
                margin-bottom: 1rem;
            }
            
            /* Ocultar las stats boxes originales en móviles y mostrar las nuevas */
            .profile-header .col-md-4 > .row:first-child {
                display: none;
            }
            
            /* Mostrar la nueva fila con vistas y verificado en 50/50 */
            .profile-header .col-md-4 .d-block.d-md-none .row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
                margin-top: 0 !important;
            }
            
            .profile-header .col-md-4 .d-block.d-md-none .col-6 {
                width: 100%;
                margin-bottom: 0;
            }
            
            .stats-box {
                padding: 0.75rem;
            }
            
            .stats-number {
                font-size: 1.5rem;
            }
            
            .stats-label {
                font-size: 0.75rem;
            }
            
            /* Ocultar badge verificado del contenedor de info en móviles */
            .doctor-info-container .verified-badge {
                display: none;
            }
        }
        
        @media (max-width: 576px) {
            .profile-header {
                padding: 1rem 0;
            }
            
            .doctor-avatar {
                width: 120px !important;
                height: 120px !important;
            }
            
            .doctor-info-container h1 {
                font-size: 1.5rem;
            }
            
            .doctor-info-container h2 {
                font-size: 1rem;
            }
            
            .stats-number {
                font-size: 1.3rem;
            }
            
            .verified-icon {
                font-size: 1.5rem !important;
            }
            
            /* Estilos para secciones desplegables en móviles */
            /* Biografía desplegable */
            .biografia-preview {
                max-height: 100px;
                overflow: hidden;
                transition: max-height 0.3s ease;
            }
            
            .biografia-full {
                display: none;
            }
            
            .biografia-content.expanded .biografia-preview {
                display: none !important;
            }
            
            .biografia-content.expanded .biografia-full {
                display: block !important;
            }
            
            .biografia-content:not(.expanded) .biografia-full.d-md-none {
                display: none !important;
            }
            
            .biografia-toggle {
                color: var(--primary);
                text-decoration: none;
                font-weight: 600;
            }
            
            .biografia-toggle i {
                transition: transform 0.3s ease;
            }
            
            .biografia-content.expanded .biografia-toggle i {
                transform: rotate(180deg);
            }
            
            /* Servicios desplegables */
            .servicios-body-mobile {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.4s ease, padding 0.4s ease;
                padding: 0 !important;
            }
            
            .servicios-body-mobile.expanded {
                max-height: 2000px;
                padding: 1.5rem !important;
            }
            
            /* En desktop, siempre visible */
            @media (min-width: 992px) {
                .servicios-body-mobile {
                    max-height: none !important;
                    padding: 1.5rem !important;
                }
                
                .agenda-body-mobile {
                    max-height: none !important;
                    padding: 1.5rem !important;
                }
            }
            
            .servicios-toggle-icon {
                transition: transform 0.3s ease;
            }
            
            .servicios-header-mobile.active .servicios-toggle-icon {
                transform: rotate(180deg);
            }
            
            /* Agenda desplegable - desplegada por defecto */
            .agenda-body-mobile {
                max-height: 3000px;
                overflow: visible;
                transition: max-height 0.4s ease, padding 0.4s ease;
                padding: 1.5rem !important;
            }
            
            .agenda-body-mobile.collapsed {
                max-height: 0;
                overflow: hidden;
                padding: 0 !important;
            }
            
            .agenda-body-mobile.expanded {
                max-height: 3000px;
                padding: 1.5rem !important;
            }
            
            .agenda-toggle-icon {
                transition: transform 0.3s ease;
            }
            
            .agenda-header-mobile.active .agenda-toggle-icon {
                transform: rotate(180deg);
            }
            
            /* Galería carrusel móvil */
            #galleryCarouselMobile .carousel-control-prev,
            #galleryCarouselMobile .carousel-control-next {
                width: 40px;
                height: 40px;
                top: 50%;
                transform: translateY(-50%);
                background-color: rgba(0, 0, 0, 0.5);
                border-radius: 50%;
            }
            
            #galleryCarouselMobile .carousel-control-prev {
                left: 10px;
            }
            
            #galleryCarouselMobile .carousel-control-next {
                right: 10px;
            }
            
            #galleryCarouselMobile .carousel-indicators {
                margin: 15px 0 0 0;
            }
        }
        
        /* Estilos para carrusel horizontal con scroll arrastrable */
        .gallery-carousel-container {
            position: relative;
            width: 100%;
            margin-bottom: 20px;
        }
        
        .gallery-carousel-wrapper {
            position: relative;
            width: 100%;
            overflow: hidden;
            border-radius: 8px;
            background: #f8f9fa;
            padding: 10px 0;
        }
        
        .gallery-carousel-track {
            display: flex;
            gap: 15px;
            padding: 0 15px;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-behavior: smooth;
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE/Edge */
            cursor: grab;
            user-select: none;
            -webkit-overflow-scrolling: touch; /* iOS smooth scroll */
        }
        
        .gallery-carousel-track::-webkit-scrollbar {
            display: none; /* Chrome/Safari */
        }
        
        .gallery-carousel-track:active {
            cursor: grabbing;
        }
        
        .gallery-carousel-item {
            flex: 0 0 auto;
            width: 300px;
            height: 300px;
            position: relative;
        }
        
        .gallery-carousel-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .gallery-carousel-image:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        /* Barra de scroll personalizada */
        .gallery-scrollbar-container {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            margin-top: 15px;
            position: relative;
            overflow: hidden;
        }
        
        .gallery-scrollbar-track {
            width: 100%;
            height: 100%;
            position: relative;
            background: #e2e8f0;
            border-radius: 4px;
        }
        
        .gallery-scrollbar-thumb {
            position: absolute;
            height: 100%;
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            border-radius: 4px;
            cursor: grab;
            transition: background 0.2s ease;
            min-width: 30px;
        }
        
        .gallery-scrollbar-thumb:active {
            cursor: grabbing;
            background: linear-gradient(135deg, #2980b9 0%, #1a252f 100%);
        }
        
        /* Indicadores de navegación */
        .gallery-carousel-indicators {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .gallery-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            border: none;
            background: #cbd5e0;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 0;
        }
        
        .gallery-indicator:hover {
            background: #a0aec0;
            transform: scale(1.2);
        }
        
        .gallery-indicator.active {
            background: #3498db;
            width: 30px;
            border-radius: 5px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .gallery-carousel-item {
                width: 250px;
                height: 250px;
            }
        }
        
        @media (max-width: 576px) {
            .gallery-carousel-item {
                width: 200px;
                height: 200px;
            }
        }
        
        /* En desktop, siempre visible y sin restricciones */
        @media (min-width: 992px) {
            .servicios-body-mobile {
                max-height: none !important;
                padding: 1.5rem !important;
                overflow: visible !important;
            }
            
            .agenda-body-mobile {
                max-height: none !important;
                padding: 1.5rem !important;
                overflow: visible !important;
            }
            
            .biografia-preview {
                max-height: none !important;
            }
            
            .biografia-full {
                display: none !important;
            }
        }

        /* Animación para slot seleccionado */
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .time-slot.selected {
            animation: pulse 0.3s ease-in-out;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Banner Personalizado (si existe) -->

    <!-- Breadcrumb -->
    <div class="container mt-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="../index.php"><i class="fas fa-home me-1"></i>Inicio</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="index.php"><i class="fas fa-users me-1"></i>Medicos</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Profile Header -->
    <header class="profile-header" id="profileHeader">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-2 text-center mb-3 mb-md-0">
                    <?php if (!empty($medico['foto_principal'])): ?>
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($medico['foto_principal']); ?>"  
                             class="doctor-avatar" 
                             alt="Dr. <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?>">
                    <?php else: ?>
                        <div class="doctor-avatar bg-light d-flex align-items-center justify-content-center mx-auto" style="color: #666;">
                            <i class="fas fa-user-md fa-3x"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 text-center text-md-start">
                    <div class="doctor-info-container">
                        <h1 class="h3 fw-bold mb-1">
                            <?php echo htmlspecialchars(($medico['especialidad_prefijo'] ?? 'Dr.') . ' ' . $medico['nombre'] . ' ' . $medico['apellido']); ?>
                        </h1>
            
                        <?php if (!empty($medico['especialidad_nombre'])): ?>
                        <h2 class="h5 mb-2 opacity-90">
                            <?php if (!empty($medico['especialidad_logo'])): ?>
                                <i class="fas fa-<?php echo htmlspecialchars($medico['especialidad_logo']); ?> me-2"></i>
                            <?php endif; ?>
                            Especialista en <?php echo htmlspecialchars($medico['especialidad_nombre']); ?>
                        </h2>
                        <?php endif; ?>
                        
                        <?php if ($medico['verificado']): ?>
                        <div class="verified-badge">
                            <i class="fas fa-check-circle me-1"></i>Médico Verificado
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($medico['mostrar_en_inicio']) && $medico['mostrar_en_inicio'] == 1): ?>
                        <div class="featured-badge" style="display: inline-block; background: #ffc107; color: #fff; padding: 8px 16px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-top: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
                            <i class="fas fa-star me-1" style="color: #fff;"></i>Destacado
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="row">
                        <div class="col-6 col-md-12 col-lg-6 mb-3 mb-lg-0">
                            <div class="stats-box">
                                <div class="stats-number"><?php echo number_format($medico['visitas_perfil'] ?? 0); ?></div>
                                <div class="stats-label">Visitas al perfil</div>
                            </div>
                        </div>
                        <?php if (!empty($medico['experiencia_anos']) && $medico['experiencia_anos'] > 0): ?>
                        <div class="col-6 col-md-12 col-lg-6">
                            <div class="stats-box">
                                <div class="stats-number"><?php echo $medico['experiencia_anos']; ?>+</div>
                                <div class="stats-label">Años de experiencia</div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Cuadro de médico verificado solo en móviles - mismo estilo que stats-box -->
                    <?php if ($medico['verificado']): ?>
                    <div class="d-block d-md-none mt-3">
                        <div class="row">
                            <div class="col-6">
                                <div class="stats-box">
                                    <div class="stats-number"><?php echo number_format($medico['visitas_perfil'] ?? 0); ?></div>
                                    <div class="stats-label">Visitas al perfil</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stats-box verified-stats-box">
                                    <div class="stats-number verified-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="stats-label">Médico Verificado</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="row">
            <!-- Main Column (reorganized content) -->
            <div class="col-lg-8">
                <!-- About Section -->
                <?php if (!empty($medico['biografia'])): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-user me-2"></i>Sobre el Doctor
                    </div>
                    <div class="card-body">
                        <?php 
                        $biografiaCompleta = nl2br(htmlspecialchars($medico['biografia']));
                        $biografiaCorta = substr(strip_tags($biografiaCompleta), 0, 150);
                        $necesitaExpandir = strlen(strip_tags($medico['biografia'])) > 150;
                        ?>
                        <div class="biografia-content">
                            <?php if ($necesitaExpandir): ?>
                            <!-- Móvil: preview y full -->
                            <div class="biografia-preview d-md-none">
                                <?php echo $biografiaCorta . '...'; ?>
                            </div>
                            <div class="biografia-full d-md-none">
                                <?php echo $biografiaCompleta; ?>
                            </div>
                            <button class="btn btn-link p-0 mt-2 biografia-toggle d-md-none" type="button">
                                <i class="fas fa-chevron-down me-1"></i>Ver más
                            </button>
                            <!-- Desktop: mostrar todo el texto -->
                            <div class="d-none d-md-block">
                                <?php echo $biografiaCompleta; ?>
                            </div>
                            <?php else: ?>
                            <!-- Si no necesita expandir, mostrar todo -->
                            <div>
                                <?php echo $biografiaCompleta; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Services -->
                <?php if (!empty($servicios)): ?>
                <div class="card">
                    <div class="card-header servicios-header-mobile d-md-none" style="cursor: pointer;">
                        <i class="fas fa-stethoscope me-2"></i>Servicios Ofrecidos
                        <i class="fas fa-chevron-down float-end servicios-toggle-icon"></i>
                    </div>
                    <div class="card-header d-none d-md-block">
                        <i class="fas fa-stethoscope me-2"></i>Servicios Ofrecidos
                    </div>
                    <div class="card-body servicios-body-mobile">
                        <?php foreach ($servicios as $servicio): ?>
                        <div class="service-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <strong><?php echo htmlspecialchars($servicio['nombre'] ?? $servicio); ?></strong>
                                    <?php if (!empty($servicio['descripcion'])): ?>
                                    <div class="mt-1 text-muted small">
                                        <?php echo htmlspecialchars($servicio['descripcion']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php if (isset($servicio['precio']) && $servicio['precio'] > 0): ?>
                                <span class="badge bg-success">$<?php echo number_format($servicio['precio'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Educación y Certificaciones -->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-graduation-cap me-2"></i>Educación y Certificaciones
                    </div>
                    <div class="card-body">
                        <!-- Medicina General -->
                        <div class="mb-4 pb-3 border-bottom">
                            <h6 class="fw-bold text-primary mb-3">
                                <i class="fas fa-university me-2"></i>Licenciatura en Medicina
                            </h6>
                            <p class="mb-1"><strong>Universidad:</strong> <?php echo htmlspecialchars($medico['universidad']); ?></p>
                            <?php if ($medico['ano_inicio_universidad']): ?>
                            <p class="mb-1">
                                <strong>Período:</strong> 
                                <?php echo htmlspecialchars($medico['ano_inicio_universidad']); ?> - 
                                <?php echo htmlspecialchars($medico['ano_fin_universidad'] ?: $medico['ano_graduacion']); ?>
                            </p>
                            <?php endif; ?>
                            <p class="mb-0"><strong>Cédula Profesional:</strong> <?php echo htmlspecialchars($medico['cedula_profesional']); ?></p>
                        </div>

                        <!-- Especialidades -->
                        <?php
                        $especialidades_medico = $db->select(
                            "SELECT me.*, e.nombre as especialidad_nombre, e.logo as especialidad_logo, e.prefijo as especialidad_prefijo
                             FROM medicos_especialidades me
                             LEFT JOIN especialidades e ON me.especialidad_id = e.id
                             WHERE me.medico_id = ?
                             ORDER BY me.es_principal DESC, me.ano_fin DESC",
                            [$medico['medico_id']]
                        );

                        if (!empty($especialidades_medico)):
                        ?>
                            <div class="mb-4 pb-3 border-bottom">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="fas fa-stethoscope me-2"></i>Especialidades Médicas
                                </h6>
                    
                                <div class="row">
                                    <?php foreach ($especialidades_medico as $esp): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="p-3 bg-light rounded">
                                            <div class="d-flex align-items-center mb-2">
                                                <?php if (!empty($esp['especialidad_logo'])): ?>
                                                    <i class="fas fa-<?php echo htmlspecialchars($esp['especialidad_logo']); ?> fa-2x text-primary me-3"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-stethoscope fa-2x text-primary me-3"></i>
                                                <?php endif; ?>
                                                
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-0">
                                                        <?php echo htmlspecialchars($esp['especialidad_nombre']); ?>
                                                        <?php if ($esp['es_principal']): ?>
                                                        <span class="badge bg-primary ms-2">Principal</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <?php if (!empty($esp['especialidad_prefijo'])): ?>
                                                    <small class="text-muted">Prefijo: <?php echo htmlspecialchars($esp['especialidad_prefijo']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                            
                                            <?php if (!empty($esp['universidad'])): ?>
                                            <p class="mb-1 small"><strong>Universidad:</strong> <?php echo htmlspecialchars($esp['universidad']); ?></p>
                                            <?php endif; ?>
                        
                                            <?php if ($esp['ano_inicio'] || $esp['ano_fin']): ?>
                                            <p class="mb-1 small">
                                                <strong>Período:</strong> 
                                                <?php echo $esp['ano_inicio'] ? htmlspecialchars($esp['ano_inicio']) : ''; ?>
                                                <?php echo ($esp['ano_inicio'] && $esp['ano_fin']) ? ' - ' : ''; ?>
                                                <?php echo $esp['ano_fin'] ? htmlspecialchars($esp['ano_fin']) : 'En curso'; ?>
                                            </p>
                                            <?php endif; ?>
                
                                            <?php if (!empty($esp['cedula'])): ?>
                                            <p class="mb-0 small"><strong>Cédula:</strong> <?php echo htmlspecialchars($esp['cedula']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- COFEPRIS -->
                        <?php if (!empty($medico['permiso_cofepris'])): ?>
                        <div class="mb-4 pb-3 border-bottom">
                            <h6 class="fw-bold text-primary mb-3">
                                <i class="fas fa-certificate me-2"></i>Permiso COFEPRIS
                            </h6>
                            <p class="mb-1"><strong>Número de Permiso:</strong> <?php echo htmlspecialchars($medico['permiso_cofepris']); ?></p>
                            <?php if ($medico['ano_cofepris']): ?>
                            <p class="mb-0"><strong>Año de Obtención:</strong> <?php echo htmlspecialchars($medico['ano_cofepris']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!--Permiso Publicitario COFEPRIS -->
                        <?php if (!empty($medico['permiso_publicitario_cofepris'])): ?>
                        <div class="mb-4 pb-3 border-bottom">
                            <h6 class="fw-bold text-primary mb-3">
                                <i class="fas fa-ad me-2"></i>Permiso Publicitario COFEPRIS
                            </h6>
                            <p class="mb-1"><strong>Número de Permiso:</strong> <?php echo htmlspecialchars($medico['permiso_publicitario_cofepris']); ?></p>
                            <?php if ($medico['ano_permiso_publicitario']): ?>
                            <p class="mb-0"><strong>Año de Obtención:</strong> <?php echo htmlspecialchars($medico['ano_permiso_publicitario']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
        
                        <!-- Certificaciones -->
                        <?php
                        $certificaciones = $db->select(
                            "SELECT * FROM medicos_certificaciones WHERE medico_id = ? ORDER BY ano_obtencion DESC",
                            [$medico['medico_id']]
                        );

                        if (!empty($certificaciones)):
                        ?>
                        <div class="mb-4 pb-3 border-bottom">
                            <h6 class="fw-bold text-primary mb-3">
                                <i class="fas fa-award me-2"></i>Certificaciones y Diplomados
                            </h6>
                            <div class="row">
                                <?php foreach ($certificaciones as $cert): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="p-3 border rounded bg-white shadow-sm">
                                        <div class="d-flex align-items-start">
                                            <i class="fas fa-certificate fa-2x text-warning me-3 mt-1"></i>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-2"><?php echo htmlspecialchars($cert['nombre_certificacion']); ?></h6>
                                                <p class="mb-1 text-muted small">
                                                    <i class="fas fa-building me-1"></i>
                                                    <?php echo htmlspecialchars($cert['institucion']); ?>
                                                </p>
                                                <p class="mb-0 text-muted small">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo htmlspecialchars($cert['ano_obtencion']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info mb-4">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay certificaciones adicionales registradas.
                        </div>
                        <?php endif; ?>
        
                        <!-- Años de Experiencia -->
                        <?php if ($medico['experiencia_anos']): ?>
                        <div class="mt-3 pt-3 border-top">
                            <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                                <i class="fas fa-briefcase-medical fa-2x text-primary mb-2"></i>
                                <h5 class="mb-0 text-primary"><?php echo htmlspecialchars($medico['experiencia_anos']); ?> años de experiencia profesional</h5>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                    
                <!-- Galería Frontera -->
                <?php if (!empty($medico['galeria_imagenes']) || !empty($medico['video_youtube'])): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-photo-video me-2"></i>Galería Frontera
                    </div>
                    <div class="card-body">
                        <!-- Tabs de navegación -->
                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <?php if (!empty($medico['galeria_imagenes'])): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="fotos-tab" data-bs-toggle="tab" data-bs-target="#fotos" type="button">
                                    <i class="fas fa-images me-1"></i>Fotos
                                </button>
                            </li>
                            <?php endif; ?>
            
                            <?php if (!empty($medico['video_youtube'])): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo empty($medico['galeria_imagenes']) ? 'active' : ''; ?>" id="youtube-tab" data-bs-toggle="tab" data-bs-target="#youtube" type="button">
                                    <i class="fab fa-youtube me-1"></i>YouTube
                                </button>
                            </li>
                            <?php endif; ?>
                        </ul>
        
                        <!-- Contenido de los tabs -->
                        <div class="tab-content">
                            <!-- Tab de Fotos -->
                            <?php 
                            $galeria = [];
                            $totalImagenes = 0;
                            $usarCarousel = false;
                            if (!empty($medico['galeria_imagenes'])) {
                                $galeria = json_decode($medico['galeria_imagenes'], true); 
                                $totalImagenes = count($galeria);
                                $usarCarousel = $totalImagenes >= 4;
                            }
                            ?>
                            <?php if (!empty($galeria)): ?>
                            <div class="tab-pane fade show active" id="fotos" role="tabpanel">
                                <?php if ($usarCarousel): ?>
                                <!-- Carrusel horizontal con scroll arrastrable (4+ imágenes) -->
                                <div class="gallery-carousel-container">
                                    <div class="gallery-carousel-wrapper" id="galleryCarouselScroll">
                                        <div class="gallery-carousel-track" id="galleryCarouselTrack">
                                            <?php foreach ($galeria as $index => $imagen): ?>
                                            <div class="gallery-carousel-item">
                                                <div class="position-relative">
                                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($imagen); ?>" 
                                                         alt="Imagen <?php echo $index + 1; ?>" 
                                                         class="gallery-carousel-image" 
                                                         onclick="openImageModal(this.src, <?php echo $index; ?>)">
                                                    <div class="position-absolute top-0 end-0 m-2">
                                                        <span class="badge bg-dark bg-opacity-75"><?php echo $index + 1; ?>/<?php echo $totalImagenes; ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <!-- Barra de scroll personalizada -->
                                    <div class="gallery-scrollbar-container">
                                        <div class="gallery-scrollbar-track" id="galleryScrollbarTrack">
                                            <div class="gallery-scrollbar-thumb" id="galleryScrollbarThumb"></div>
                                        </div>
                                    </div>
                                    <!-- Indicadores de navegación -->
                                    <div class="gallery-carousel-indicators">
                                        <?php for ($i = 0; $i < $totalImagenes; $i++): ?>
                                        <button type="button" class="gallery-indicator <?php echo $i === 0 ? 'active' : ''; ?>" 
                                                data-index="<?php echo $i; ?>" 
                                                onclick="scrollToImage(<?php echo $i; ?>)"
                                                aria-label="Imagen <?php echo $i + 1; ?>"></button>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <?php else: ?>
                                <!-- Grid normal (menos de 4 imágenes) -->
                                <!-- Desktop Grid -->
                                <div class="row d-none d-md-flex">
                                    <?php foreach ($galeria as $index => $imagen): ?>
                                    <div class="col-12 col-md-4 mb-3">
                                        <div class="position-relative">
                                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($imagen); ?>" 
                                                 alt="Imagen <?php echo $index + 1; ?>" 
                                                 class="img-fluid rounded shadow-sm gallery-image" 
                                                 style="width: 100%; height: 250px; object-fit: cover; cursor: pointer;"
                                                 onclick="openImageModal(this.src, <?php echo $index; ?>)">
                                                <div class="position-absolute top-0 end-0 m-2">
                                                <span class="badge bg-dark bg-opacity-75"><?php echo $index + 1; ?>/<?php echo $totalImagenes; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Mobile Carousel -->
                                <div id="galleryCarouselMobile" class="carousel slide d-md-none" data-bs-ride="carousel">
                                    <div class="carousel-inner">
                                        <?php foreach ($galeria as $index => $imagen): ?>
                                        <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                            <div class="position-relative">
                                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($imagen); ?>" 
                                                     alt="Imagen <?php echo $index + 1; ?>" 
                                                     class="img-fluid rounded shadow-sm gallery-image" 
                                                     style="width: 100%; height: 300px; object-fit: cover; cursor: pointer;"
                                                     onclick="openImageModal(this.src, <?php echo $index; ?>)">
                                                <div class="position-absolute top-0 end-0 m-2">
                                                    <span class="badge bg-dark bg-opacity-75"><?php echo $index + 1; ?>/<?php echo $totalImagenes; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if ($totalImagenes > 1): ?>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarouselMobile" data-bs-slide="prev">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                        <span class="visually-hidden">Anterior</span>
                                    </button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#galleryCarouselMobile" data-bs-slide="next">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                        <span class="visually-hidden">Siguiente</span>
                                    </button>
                                    <div class="carousel-indicators">
                                        <?php for ($i = 0; $i < $totalImagenes; $i++): ?>
                                        <button type="button" data-bs-target="#galleryCarouselMobile" data-bs-slide-to="<?php echo $i; ?>" 
                                                <?php echo $i === 0 ? 'class="active"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
                                        <?php endfor; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
            
                            <!-- Tab de YouTube -->
                            <?php if (!empty($medico['video_youtube'])): ?>
                            <div class="tab-pane fade <?php echo empty($medico['galeria_imagenes']) ? 'show active' : ''; ?>" id="youtube" role="tabpanel">
                                <div class="ratio ratio-16x9">
                                    <?php
                                    $youtube_url = $medico['video_youtube'];
                                    $video_id = '';
                                
                                    if (preg_match('/youtube\.com\/watch\?v=([^\&\?\/]+)/', $youtube_url, $matches)) {
                                        $video_id = $matches[1];
                                    } elseif (preg_match('/youtube\.com\/embed\/([^\&\?\/]+)/', $youtube_url, $matches)) {
                                        $video_id = $matches[1];
                                    } elseif (preg_match('/youtu\.be\/([^\&\?\/]+)/', $youtube_url, $matches)) {
                                        $video_id = $matches[1];
                                    }
                                    ?>
                                    <iframe src="https://www.youtube.com/embed/<?php echo $video_id; ?>" 
                                            title="Video de YouTube" 
                                            frameborder="0" 
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                            allowfullscreen
                                            class="rounded shadow"></iframe>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Schedule Section -->
                <div class="card schedule-card">
                    <div class="card-header agenda-header-mobile d-md-none" style="cursor: pointer;">
                        <i class="fas fa-calendar-alt me-2"></i>Agenda del Doctor
                        <i class="fas fa-chevron-down float-end agenda-toggle-icon"></i>
                    </div>
                    <div class="card-header d-none d-md-block">
                        <i class="fas fa-calendar-alt me-2"></i>Agenda del Doctor
                        <small class="text-white-50 ms-2">(Haz clic en un día para agendar cita)</small>
                    </div>
                    <div class="card-body agenda-body-mobile">
                        <?php if (!empty($horariosPorDia)): ?>
                            <?php foreach ($diasSemana as $index => $dia): ?>
                            <div class="schedule-day clickable-day" data-day="<?php echo $index; ?>" data-day-name="<?php echo $dia; ?>" onclick="showAppointmentForm(<?php echo $index; ?>, '<?php echo $dia; ?>')">
                                <div>
                                    <div class="day-name">
                                        <?php echo $dia; ?>
                                        <i class="fas fa-plus-circle text-primary ms-2" style="font-size: 0.8em;"></i>
                                    </div>
                                    <?php if (isset($horariosPorDia[$dia]) && !empty($horariosPorDia[$dia])): ?>
                                        <?php foreach ($horariosPorDia[$dia] as $horario): ?>
                                        <div class="schedule-times">
                                            <?php echo date('H:i', strtotime($horario['hora_inicio'])); ?> - 
                                            <?php echo date('H:i', strtotime($horario['hora_fin'])); ?>
                                        </div>
                                        <div class="schedule-location">
                                            <?php echo htmlspecialchars($horario['nombre_consultorio']); ?>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                    <div class="text-muted small">No disponible</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">Horarios no disponibles</h6>
                                <p class="text-muted small">El doctor aún no ha configurado sus horarios de atención.</p>
                                <div class="mt-3">
                                    <small class="text-muted">
                                        Para agendar una cita, contáctalo directamente usando los datos de contacto.
                                    </small>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Contact Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-phone me-2"></i>Información de Contacto
                    </div>
                    <div class="card-body">
                        <?php if (!empty($medico['celular_publico'])): ?>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <div>
                                <div class="fw-bold">Teléfono</div>
                                <a href="tel:<?php echo $medico['celular_publico']; ?>" class="text-decoration-none">
                                    <?php echo htmlspecialchars($medico['celular_publico']); ?>
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['email_publico'])): ?>
                        <div class="info-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <div class="fw-bold">Email</div>
                                <a href="mailto:<?php echo $medico['email_publico']; ?>" class="text-decoration-none">
                                    <?php echo htmlspecialchars($medico['email_publico']); ?>
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Contact Buttons -->
                        <?php if (!empty($medico['celular_publico'])): ?>
                        <a href="tel:<?php echo $medico['celular_publico']; ?>" class="contact-btn">
                            <i class="fas fa-phone me-2"></i>Llamar Ahora
                        </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['email_publico'])): ?>
                        <a href="mailto:<?php echo $medico['email_publico']; ?>" class="contact-btn secondary">
                            <i class="fas fa-envelope me-2"></i>Enviar Email
                        </a>
                        <?php endif; ?>
                        
                        <button class="contact-btn secondary" onclick="requestAppointment()">
                            <i class="fas fa-calendar-plus me-2"></i>Agendar Cita
                        </button>
                        
                        <?php if (!empty($medico['celular_publico'])): ?>
                        <?php
                        // Función para limpiar y formatear número de WhatsApp
                        function formatWhatsAppNumber($numero) {
                            // Limpiar el número de espacios, guiones, paréntesis
                            $numero_limpio = preg_replace('/[^\d+]/', '', $numero);
                            
                            // Si empieza con +52, mantenerlo tal como está
                            if (strpos($numero_limpio, '+52') === 0) {
                                return str_replace('+', '', $numero_limpio);
                            }
                            
                            // Si empieza con 52 pero sin +, agregarlo
                            if (strpos($numero_limpio, '52') === 0 && strlen($numero_limpio) >= 12) {
                                return $numero_limpio;
                            }
                            
                            // Si es un número local (10 dígitos), agregar código de país
                            if (strlen($numero_limpio) == 10) {
                                return '52' . $numero_limpio;
                            }
                            
                            return $numero_limpio;
                        }
                        ?>
                        <a href="https://wa.me/<?php echo formatWhatsAppNumber($medico['celular_publico']); ?>?text=<?php echo rawurlencode('Hola Dr. ' . $medico['nombre'] . ', te contacto desde Doctor Frontera'); ?>" 
                           class="contact-btn whatsapp" target="_blank">
                            <i class="fab fa-whatsapp me-2"></i>WhatsApp
                        </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['celular_privado'])): ?>
                        <a href="https://wa.me/<?php echo formatWhatsAppNumber($medico['celular_privado']); ?>?text=<?php echo rawurlencode('EMERGENCIA - Necesito atención urgente. Contacto desde Doctor Frontera'); ?>" 
                           class="contact-btn whatsapp-emergency" target="_blank">
                            <i class="fab fa-whatsapp me-2"></i>WhatsApp de Emergencia
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-info-circle me-2"></i>Información Adicional
                    </div>
                    <div class="card-body">
                        <?php if (!empty($idiomas)): ?>
                        <div class="info-item">
                            <i class="fas fa-language"></i>
                            <div>
                                <div class="fw-bold">Idiomas</div>
                                <div><?php echo implode(', ', array_map('htmlspecialchars', $idiomas)); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['ciudad']) || !empty($medico['estado'])): ?>
                        <div class="info-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <div class="fw-bold">Ubicación</div>
                                <div><?php echo htmlspecialchars(trim($medico['ciudad'] . ', ' . $medico['estado'], ', ')); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['sitio_web'])): ?>
                        <div class="info-item">
                            <i class="fas fa-globe"></i>
                            <div>
                                <div class="fw-bold">Sitio Web</div>
                                <div>
                                    <a href="<?php echo htmlspecialchars($medico['sitio_web']); ?>" target="_blank" class="text-decoration-none">
                                        <?php echo htmlspecialchars($medico['sitio_web']); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['linkedin'])): ?>
                        <div class="info-item">
                            <i class="fab fa-linkedin"></i>
                            <div>
                                <div class="fw-bold">LinkedIn</div>
                                <div>
                                    <a href="<?php echo htmlspecialchars($medico['linkedin']); ?>" target="_blank" class="text-decoration-none">
                                        Ver perfil profesional
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($medico['facebook']) || !empty($medico['instagram']) || !empty($medico['tiktok'])): ?>
                        <div class="info-item">
                            <i class="fas fa-share-alt"></i>
                            <div>
                                <div class="fw-bold">Redes Sociales</div>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php if (!empty($medico['facebook'])): ?>
                                    <a href="<?php echo htmlspecialchars($medico['facebook']); ?>" 
                                       target="_blank" 
                                       class="btn btn-outline-primary btn-sm social-btn facebook-btn">
                                        <i class="fab fa-facebook me-1"></i>Facebook
                                    </a>
                                <?php endif; ?>
            
                                <?php if (!empty($medico['instagram'])): ?>
                                <a href="<?php echo htmlspecialchars($medico['instagram']); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-primary btn-sm social-btn instagram-btn">
                                    <i class="fab fa-instagram me-1"></i>Instagram
                                </a>
                                <?php endif; ?>
            
                                <?php if (!empty($medico['tiktok'])): ?>
                                <a href="<?php echo htmlspecialchars($medico['tiktok']); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-primary btn-sm social-btn tiktok-btn">
                                    <i class="fab fa-tiktok me-1"></i>TikTok
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                        
                        <div class="info-item">
                            <i class="fas fa-calendar-alt"></i>
                            <div>
                                <div class="fw-bold">Tipos de Consulta</div>
                                <div>
                                    <?php
                                    $tipos = [];
                                    if ($medico['consulta_presencial']) $tipos[] = 'Presencial';
                                    if ($medico['consulta_online']) $tipos[] = 'Online';
                                    echo implode(', ', $tipos) ?: 'No especificado';
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Location -->
                <?php if (!empty($ubicaciones)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-map-marker-alt me-2"></i>Consultorios
                    </div>
                    <div class="card-body">
                        <?php foreach ($ubicaciones as $index => $ubicacion): ?>
                        <div class="location-item">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="fw-bold mb-2">
                                        <?php echo htmlspecialchars($ubicacion['nombre_consultorio']); ?>
                                        <?php if ($ubicacion['es_principal']): ?>
                                        <span class="badge bg-primary ms-2">Principal</span>
                                        <?php endif; ?>
                                    </h6>
                                    <?php if (!empty($ubicacion['direccion'])): ?>
                                    <p class="mb-2">
                                        <i class="fas fa-map-marker-alt text-primary me-1"></i>
                                        <?php echo htmlspecialchars($ubicacion['direccion']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <?php if (!empty($ubicacion['telefono'])): ?>
                                    <p class="mb-2">
                                        <i class="fas fa-phone text-success me-1"></i>
                                        <a href="tel:<?php echo $ubicacion['telefono']; ?>">
                                            <?php echo htmlspecialchars($ubicacion['telefono']); ?>
                                        </a>
                                    </p>
                                    <?php endif; ?>
                                    <?php if (!empty($ubicacion['horario_atencion'])): ?>
                                    <p class="mb-0">
                                        <i class="fas fa-clock text-info me-1"></i>
                                        <?php echo nl2br(htmlspecialchars($ubicacion['horario_atencion'])); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                
                                <div class="col-md-6">
                                    <?php if (!empty($ubicacion['direccion'])): ?>
                                    <iframe
                                        width="100%"
                                        height="200"
                                        style="border:0; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);"
                                        loading="lazy"
                                        allowfullscreen
                                        src="https://maps.google.com/maps?q=<?php echo urlencode($ubicacion['direccion']); ?>&output=embed">
                                        </iframe>
                                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($ubicacion['direccion']); ?>" 
                                       target="_blank" 
                                       class="btn btn-primary btn-sm w-100 mt-2">
                                        <i class="fas fa-directions me-1"></i> Cómo llegar
                                    </a>
                                    <?php else: ?>
                                    <div class="map-placeholder">
                                        <i class="fas fa-map-marked-alt fa-3x text-muted"></i>
                                        <p class="text-muted mt-2">Ubicación no disponible</p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Social Share -->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-share-alt me-2"></i>Compartir Perfil
                    </div>
                    <div class="card-body">
                        <p class="mb-3">Comparte este perfil con familiares y amigos</p>
                        <div class="share-buttons">
                            <a href="#" class="share-btn share-facebook" onclick="shareProfile('facebook')" title="Compartir en Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="share-btn share-twitter" onclick="shareProfile('twitter')" title="Compartir en Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="share-btn share-whatsapp" onclick="shareProfile('whatsapp')" title="Compartir en WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <a href="#" class="share-btn share-link" onclick="copyProfileUrl()" title="Copiar enlace">
                                <i class="fas fa-link"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <!-- Instagram Reel -->
                <?php if (!empty($medico['video_reel'])): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-film me-2"></i>Video Reel
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-center">
                            <div style="max-width: 400px; width: 100%;">
                                <video controls autoplay loop muted playsinline class="w-100 rounded shadow" style="max-height: 600px;">
                                    <source src="<?php echo UPLOAD_URL . htmlspecialchars($medico['video_reel']); ?>" type="video/mp4">
                                    Tu navegador no soporta la reproducción de videos.
                                </video>
                
                                <!-- Botón de Instagram -->
                                <?php if (!empty($medico['instagram'])): ?>
                                <div class="text-center mt-3">
                                    <a href="<?php echo htmlspecialchars($medico['instagram']); ?>" 
                                       target="_blank" 
                                       class="btn btn-instagram">
                                        <i class="fab fa-instagram me-2"></i>Ver más en Instagram
                                        </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para Agendar Cita -->
    <div class="modal fade appointment-modal" id="appointmentModal" tabindex="-1" aria-labelledby="appointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="appointmentModalLabel">
                        <i class="fas fa-calendar-plus me-2"></i>
                        Agendar Cita - <span id="selectedDayName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="appointmentForm">
                        <!-- Selector de fecha -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="date" class="form-control" id="appointmentDate" min="">
                                    <label for="appointmentDate">Fecha de la cita</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select class="form-select" id="appointmentLocation">
                                        <option value="">Seleccionar consultorio...</option>
                                        <?php foreach ($ubicaciones as $ubicacion): ?>
                                        <option value="<?php echo $ubicacion['id']; ?>">
                                            <?php echo htmlspecialchars($ubicacion['nombre_consultorio']); ?>
                                            <?php if ($ubicacion['es_principal']): ?>(Principal)<?php endif; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="appointmentLocation">Consultorio</label>
                                </div>
                            </div>
                        </div>

                        <!-- Horarios disponibles -->
                        <div class="mb-4">
                            <h6 class="mb-3">
                                <i class="fas fa-clock me-2"></i>
                                Seleccionar horario disponible
                            </h6>
                            <div id="availableTimeSlots" class="d-flex flex-wrap">
                                <div class="text-center w-100 py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando horarios...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Cargando horarios disponibles...</p>
                                </div>
                            </div>
                        </div>

                        <!-- Información del paciente -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="patientName" required>
                                    <label for="patientName">Nombre completo *</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="patientEmail" required>
                                    <label for="patientEmail">Correo electrónico *</label>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="tel" class="form-control" id="patientPhone" required>
                                    <label for="patientPhone">Teléfono *</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select class="form-select" id="consultationType">
                                        <option value="">Seleccionar...</option>
                                        <option value="primera_vez">Primera vez</option>
                                        <option value="seguimiento">Seguimiento</option>
                                        <option value="urgencia">Urgencia</option>
                                        <option value="revision">Revisión</option>
                                    </select>
                                    <label for="consultationType">Tipo de consulta</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-floating">
                                <textarea class="form-control" id="consultationReason" style="height: 100px" placeholder="Describa brevemente el motivo de su consulta"></textarea>
                                <label for="consultationReason">Motivo de la consulta</label>
                            </div>
                        </div>

                        <!-- Información seleccionada -->
                        <div id="appointmentSummary" class="bg-light p-3 rounded mb-3" style="display: none;">
                            <h6 class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Resumen de la cita
                            </h6>
                            <div id="summaryContent"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" id="submitAppointment" disabled>
                        <i class="fas fa-paper-plane me-2"></i>Enviar Solicitud
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <p class="mb-0 text-muted">
                            <strong>Doctor Frontera</strong> - Sistema de Gestión Médica
                            <br><small>Perfil generado el <?php echo date('d/m/Y H:i'); ?></small>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Leaflet JS para mapas gratuitos -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        let map;
        let markers = [];
        let isMapInitialized = false;
        
        // Datos de ubicaciones desde PHP
        const ubicaciones = <?php echo json_encode($ubicaciones); ?>;
        
        // Simple JavaScript for basic interactions
        function showToast(message, type = 'info') {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0 position-fixed bottom-0 end-0 m-3`;
            toast.style.zIndex = '9999';
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Initialize and show toast
            const bsToast = new bootstrap.Toast(toast, {
                autohide: true,
                delay: 3000
            });
            bsToast.show();
            
            // Remove toast after it's hidden
            toast.addEventListener('hidden.bs.toast', function() {
                document.body.removeChild(toast);
            });
        }

        // Datos médico desde PHP para JavaScript
        const medicoId = <?php echo isset($medico['medico_id']) ? (int)$medico['medico_id'] : 0; ?>;
        const horariosPorDia = <?php echo json_encode($horariosPorDia ?? []); ?>;
        const diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

        let selectedTimeSlot = null;
        let selectedDate = null;
        let selectedDay = null;

        // Calcular la próxima fecha para el día seleccionado
        function getNextDateForDay(targetDay) {
            const today = new Date();
            const todayDay = today.getDay();
            const daysUntilTarget = (targetDay - todayDay + 7) % 7;
            const targetDate = new Date(today);
    
            if (daysUntilTarget === 0 && today.getHours() >= 18) {
                targetDate.setDate(today.getDate() + 7);
            } else {
                targetDate.setDate(today.getDate() + daysUntilTarget);
            }
    
            return targetDate.toISOString().split('T')[0];
        }
        
        // Función para abrir el widget con una fecha específica
        function openWidgetWithDate(initialDate) {
            if (!medicoId || medicoId === 0) {
                showToast('Error: No se pudo obtener el ID del médico', 'error');
                return;
            }
            
            const apiUrl = '<?php echo SITE_URL; ?>/medicos/api/citas_v2.php';
            const widgetUrl = `<?php echo SITE_URL; ?>/widget/widget.php?medico_id=${medicoId}&api_url=${encodeURIComponent(apiUrl)}&mode=full&theme_color=%232c5282&initial_date=${initialDate}`;
            
            // Abrir el widget en una nueva ventana
            const width = 900;
            const height = 700;
            const left = (screen.width - width) / 2;
            const top = (screen.height - height) / 2;
            
            window.open(
                widgetUrl,
                'CitasMedicas',
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
            );
        }

        function requestAppointment() {
            showToast('Selecciona un día en la agenda para agendar tu cita', 'info');
        }

        // Función principal para mostrar el formulario de citas - Ahora abre el widget
        // IMPORTANTE: Esta función debe estar definida antes de que se use en el HTML
        function showAppointmentForm(dayIndex, dayName) {
            try {
                selectedDay = dayIndex;
                
                // Calcular la próxima fecha de este día de la semana
                const nextDate = getNextDateForDay(dayIndex);
                selectedDate = nextDate;
        
                // Abrir el widget con la fecha inicial
                openWidgetWithDate(nextDate);
            } catch (error) {
                console.error('Error en showAppointmentForm:', error);
                showToast('Error al abrir el formulario de citas. Por favor intenta de nuevo.', 'error');
            }
        }
        
        // Asegurar que la función esté disponible globalmente
        window.showAppointmentForm = showAppointmentForm;

        // CORRECCIÓN: Función para actualizar el título del modal
        function updateModalTitle(dayName) {
            const modalTitle = document.getElementById('selectedDayName');
            if (modalTitle) {
                modalTitle.textContent = dayName;
            }
        }

        // CORRECCIÓN: Función para obtener el nombre del día desde una fecha
        function getDayNameFromDate(dateString) {
            const date = new Date(dateString + 'T00:00:00');
            const dayIndex = date.getDay();
            return diasSemana[dayIndex];
        }
        
        // Configurar listeners del formulario (solo si el modal existe)
        function setupAppointmentFormListeners() {
            // Verificar si el modal existe antes de agregar listeners
            const dateInput = document.getElementById('appointmentDate');
            const locationInput = document.getElementById('appointmentLocation');
            
            if (dateInput) {
                dateInput.addEventListener('change', function() {
                    selectedDate = this.value;
                    selectedTimeSlot = null;
                
                    // Actualizar el título del modal con el día correcto
                    const dayName = getDayNameFromDate(selectedDate);
                    updateModalTitle(dayName);
                    
                    // Calcular el día de la semana
                    const date = new Date(selectedDate + 'T00:00:00');
                    selectedDay = date.getDay();
                
                    loadAvailableTimeSlots();
                    validateForm();
                });
            }
    
            if (locationInput) {
                locationInput.addEventListener('change', function() {
                    selectedTimeSlot = null;
                    loadAvailableTimeSlots();
                    validateForm();
                });
            }
        
            // Listeners para campos de paciente (solo si existen)
            ['patientName', 'patientEmail', 'patientPhone'].forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    field.addEventListener('input', validateForm);
                }
            });
    
            // Listener para envío de formulario (solo si existe)
            const submitBtn = document.getElementById('submitAppointment');
            if (submitBtn) {
                submitBtn.addEventListener('click', submitAppointmentRequest);
            }
        }

        // Cargar horarios disponibles
        async function loadAvailableTimeSlots() {
            const slotsContainer = document.getElementById('availableTimeSlots');
            if (!slotsContainer) return; // Si no existe el contenedor, salir
            
            const locationInput = document.getElementById('appointmentLocation');
            const locationId = locationInput ? locationInput.value : '';
            const date = selectedDate;

            if (!date) {
                slotsContainer.innerHTML = '<p class="text-muted text-center w-100">Por favor selecciona una fecha</p>';
                return;
            }
    
            // Mostrar loading
            slotsContainer.innerHTML = `
                <div class="text-center w-100 py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando horarios...</span>
                    </div>
                    <p class="mt-2 text-muted">Cargando horarios disponibles...</p>
                </div>
            `;

            try {
                const params = new URLSearchParams({
                    action: 'get_available_slots',
                    medico_id: medicoId,
                    fecha: date,
                    ubicacion_id: locationId || ''
                });

                const url = `api/citas_v2.php?${params.toString()}`;
                console.log('Llamando a:', url);
                
                const response = await fetch(url);
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                console.log('Datos recibidos:', data);
    
                if (data.success) {
                    const slots = data.data?.slots || data.slots || [];
                
                    // CORRECCIÓN: Verificar si hay slots disponibles
                    if (slots.length === 0) {
                        slotsContainer.innerHTML = `
                            <div class="alert alert-info w-100">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>No hay horarios disponibles para este día</strong><br>
                                <small>El doctor no tiene horarios configurados para ${getDayNameFromDate(date)}.</small>
                            </div>
                        `;
                        return;
                    }
            
                    displayTimeSlots(slots);
                } else {
                    throw new Error(data.message || 'Error cargando horarios');
                }
            } catch (error) {
                console.error('Error loading time slots:', error);
                slotsContainer.innerHTML = `
                    <div class="alert alert-danger w-100">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Error cargando horarios</strong><br>
                        ${error.message}<br>
                        <small>Por favor intenta de nuevo o contacta directamente al médico.</small>
                    </div>
                `;
            }
        }

        // Mostrar slots de tiempo
        function displayTimeSlots(slots) {
            const slotsContainer = document.getElementById('availableTimeSlots');
            if (!slotsContainer) return; // Si no existe el contenedor, salir
    
        if (slots.length === 0) {
            slotsContainer.innerHTML = `
                <div class="alert alert-info w-100">
                    <i class="fas fa-info-circle me-2"></i>
                    No hay horarios disponibles para este día
                </div>
            `;
            return;
        }

        const slotsHtml = slots.map(slot => {
            const duration = slot.duration || 30;
            const durationText = duration >= 60 
                ? `${duration / 60} hora${duration > 60 ? 's' : ''}` 
                : `${duration} min`;
        
            return `
                <div class="time-slot ${slot.available ? 'available' : 'unavailable'}" 
                     data-start="${slot.start}" 
                     data-end="${slot.end}"
                     data-duration="${duration}"
                     data-location="${slot.location}"
                     onclick="${slot.available ? `selectTimeSlot('${slot.start}', '${slot.end}', '${slot.location}', ${duration})` : ''}">
                    <div class="fw-bold">${slot.start} - ${slot.end}</div>
                    <small class="text-muted">${slot.location}</small>
                    <small class="d-block text-primary">
                        <i class="fas fa-clock me-1"></i>${durationText}
                    </small>
                    ${!slot.available ? '<small class="d-block text-danger">No disponible</small>' : ''}
                </div>
            `;
        }).join('');

        slotsContainer.innerHTML = slotsHtml;
    }

    // Actualizar función selectTimeSlot para incluir duración
    function selectTimeSlot(startTime, endTime, location, duration) {
        // Remover selección anterior
        document.querySelectorAll('.time-slot.selected').forEach(slot => {
            slot.classList.remove('selected');
        });

        // Seleccionar nuevo slot
        event.target.closest('.time-slot').classList.add('selected');

        selectedTimeSlot = {
            start: startTime,
            end: endTime,
            location: location,
            duration: duration || 30
        };

        // Actualizar resumen
        updateAppointmentSummary();
        validateForm();
    }

    // Actualizar función updateAppointmentSummary para mostrar duración
    function updateAppointmentSummary() {
        if (!selectedTimeSlot || !selectedDate) return;

        const summaryContainer = document.getElementById('appointmentSummary');
        const summaryContent = document.getElementById('summaryContent');

        const dateObj = new Date(selectedDate + 'T00:00:00');
        const formattedDate = dateObj.toLocaleDateString('es-ES', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    
        const locationSelect = document.getElementById('appointmentLocation');
        const locationName = locationSelect.selectedIndex > 0 
            ? locationSelect.options[locationSelect.selectedIndex].text 
            : selectedTimeSlot.location;    

        const duration = selectedTimeSlot.duration || 30;
        const durationText = duration >= 60 
            ? `${duration / 60} hora${duration > 60 ? 's' : ''}` 
            : `${duration} minutos`;

        summaryContent.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <strong>Fecha:</strong><br>
                    ${formattedDate}
                </div>
                <div class="col-md-6">
                    <strong>Horario:</strong><br>
                    ${selectedTimeSlot.start} - ${selectedTimeSlot.end}
                </div>
                <div class="col-md-6 mt-2">
                    <strong>Duración:</strong><br>
                    <span class="badge bg-primary">
                        <i class="fas fa-clock me-1"></i>${durationText}
                    </span>
                </div>
                <div class="col-md-6 mt-2">
                    <strong>Consultorio:</strong><br>
                    ${locationName}
                </div>
            </div>
        `;

        summaryContainer.style.display = 'block';
    }

        // Validar formulario (solo si el formulario existe)
        function validateForm() {
            const nameInput = document.getElementById('patientName');
            const emailInput = document.getElementById('patientEmail');
            const phoneInput = document.getElementById('patientPhone');
            const submitBtn = document.getElementById('submitAppointment');
            
            // Si no existe el formulario, salir silenciosamente
            if (!nameInput || !emailInput || !phoneInput || !submitBtn) {
                return;
            }
            
            const name = nameInput.value.trim();
            const email = emailInput.value.trim();
            const phone = phoneInput.value.trim();
        
            const isValid = name && email && phone && selectedTimeSlot && selectedDate;
    
            submitBtn.disabled = !isValid;
            submitBtn.classList.toggle('btn-primary', isValid);
            submitBtn.classList.toggle('btn-secondary', !isValid);
        }

        // Enviar solicitud de cita (solo si el formulario existe)
        async function submitAppointmentRequest() {
            const locationInput = document.getElementById('appointmentLocation');
            const nameInput = document.getElementById('patientName');
            const emailInput = document.getElementById('patientEmail');
            const phoneInput = document.getElementById('patientPhone');
            const typeInput = document.getElementById('consultationType');
            const reasonInput = document.getElementById('consultationReason');
            
            // Si no existe el formulario, salir silenciosamente
            if (!nameInput || !emailInput || !phoneInput) {
                return;
            }
            
            const ubicacionId = locationInput ? locationInput.value : '';
        
            const formData = {
                action: 'create_appointment',
                medico_id: medicoId,
                ubicacion_id: ubicacionId,
                fecha: selectedDate,
                hora_inicio: selectedTimeSlot.start,
                hora_fin: selectedTimeSlot.end,
                paciente_nombre: nameInput.value.trim(),
                paciente_email: emailInput.value.trim(),
                paciente_telefono: phoneInput.value.trim(),
                tipo_consulta: typeInput ? typeInput.value : '',
                motivo_consulta: reasonInput ? reasonInput.value.trim() : ''
            };

            console.log('Enviando datos:', formData);
    
            // Deshabilitar botón y mostrar loading
            const submitBtn = document.getElementById('submitAppointment');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Enviando...';
    
            try {
                const response = await fetch('api/citas_v2.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
        
                console.log('Response status:', response.status);
                const responseText = await response.text();
                console.log('Response raw:', responseText);
    
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (e) {
                    console.error('Error parsing JSON:', e);
                    throw new Error('Respuesta inválida del servidor');
                }
    
                console.log('Response data:', data);
    
                if (data.success) {
                    showToast('¡Solicitud de cita enviada correctamente! El doctor te contactará pronto.', 'success');
    
                    // Cerrar modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('appointmentModal'));
                    modal.hide();
            
                    // Limpiar formulario
                    resetAppointmentForm();
            
                    // Mostrar confirmación adicional
                    setTimeout(() => {
                        alert('✅ Tu solicitud ha sido enviada\n\n' +
                              'El doctor revisará tu solicitud y te contactará pronto para confirmar la cita.\n\n' +
                              'Recibirás una notificación por email a: ' + formData.paciente_email);
                    }, 500);
                } else {
                    throw new Error(data.message || 'Error al enviar la solicitud');
                }
            } catch (error) {
                console.error('Error submitting appointment:', error);
                showToast(error.message || 'Error al enviar la solicitud. Por favor intenta de nuevo.', 'error');
            } finally {
                // Restaurar botón
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }

        // Resetear formulario
        function resetAppointmentForm() {
            document.getElementById('patientName').value = '';
            document.getElementById('patientEmail').value = '';
            document.getElementById('patientPhone').value = '';
            document.getElementById('consultationType').value = '';
            document.getElementById('consultationReason').value = '';
            document.getElementById('appointmentSummary').style.display = 'none';
    
            selectedTimeSlot = null;
            selectedDate = null;
            selectedDay = null;
    
            document.querySelectorAll('.time-slot.selected').forEach(slot => {
                slot.classList.remove('selected');
            });
        }

        function shareProfile(platform) {
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent(document.title);
            const text = encodeURIComponent('Conoce el perfil profesional de <?php echo addslashes($medico["nombre"] . " " . $medico["apellido"]); ?>');
            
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
            navigator.clipboard.writeText(window.location.href).then(function() {
                showToast('Enlace copiado al portapapeles', 'success');
            }).catch(function(err) {
                console.error('Error copying to clipboard: ', err);
                showToast('Error al copiar enlace', 'error');
            });
        }

        // Función para inicializar el mapa con Leaflet (gratuito)
        function initMap() {
            const debugEl = document.getElementById('mapDebug');
            const loadingEl = document.getElementById('mapLoading');
            const mapEl = document.getElementById('consultoriosMap');
            
            if (debugEl) debugEl.style.display = 'block';
            
            function updateDebug(message) {
                console.log('MAPA:', message);
                if (debugEl) debugEl.innerHTML += message + '<br>';
            }
            
            updateDebug(`Iniciando mapa. Ubicaciones disponibles: ${ubicaciones.length}`);
            
            if (ubicaciones.length === 0) {
                updateDebug('No hay ubicaciones para mostrar');
                if (loadingEl) loadingEl.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay consultorios registrados para mostrar en el mapa.
                    </div>
                `;
                return;
            }
            
            updateDebug('Verificando que Leaflet esté cargado...');
            if (typeof L === 'undefined') {
                updateDebug('ERROR: Leaflet no está cargado');
                if (loadingEl) loadingEl.innerHTML = `
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error cargando la biblioteca de mapas. 
                        <a href="#" onclick="location.reload()" class="alert-link">Recargar página</a>
                    </div>
                `;
                return;
            }
            
            updateDebug('Leaflet cargado correctamente');
            
            // Centro por defecto (México)
            const defaultCenter = [23.6345, -102.5528];
            
            try {
                updateDebug('Creando mapa...');
                
                // Crear mapa con Leaflet
                map = L.map('consultoriosMap').setView(defaultCenter, 6);
                
                updateDebug('Agregando capa de tiles...');
                
                // Agregar tiles de OpenStreetMap (gratuito)
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 19
                }).addTo(map);
                
                updateDebug('Mapa creado exitosamente');
                
                // Ocultar loading y mostrar mapa
                if (loadingEl) loadingEl.style.display = 'none';
                if (mapEl) mapEl.style.display = 'block';
                
                isMapInitialized = true;
                
                // Forzar que el mapa se redibuje correctamente
                setTimeout(() => {
                    map.invalidateSize();
                    geocodeAndAddMarkers();
                }, 300);
                
            } catch (error) {
                updateDebug(`ERROR creando mapa: ${error.message}`);
                if (loadingEl) loadingEl.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle me-2"></i>
                        Error inicializando el mapa: ${error.message}
                    </div>
                `;
            }
        }

        // Función para geocodificar direcciones usando API gratuita de Nominatim
        async function geocodeAndAddMarkers() {
            if (!isMapInitialized) return;
            
            const bounds = [];
            let validLocations = 0;
            
            for (let i = 0; i < ubicaciones.length; i++) {
                const ubicacion = ubicaciones[i];
                if (!ubicacion.direccion) continue;
                
                try {
                    const coords = await geocodeAddress(ubicacion.direccion);
                    if (coords) {
                        const marker = createMarker(coords, ubicacion, i);
                        markers.push({ marker, coords, ubicacion });
                        bounds.push(coords);
                        validLocations++;
                    }
                } catch (error) {
                    console.warn(`No se pudo geocodificar: ${ubicacion.direccion}`, error);
                }
            }
            
            // Ajustar vista del mapa si hay ubicaciones válidas
            if (validLocations > 0) {
                if (validLocations === 1) {
                    map.setView(bounds[0], 15);
                } else {
                    const group = new L.featureGroup(markers.map(m => m.marker));
                    map.fitBounds(group.getBounds().pad(0.1));
                }
            }
        }

        // Función para geocodificar usando Nominatim (gratuito)
        async function geocodeAddress(address) {
            try {
                // Agregar México al final de la búsqueda para mejores resultados
                const searchAddress = address.includes('México') ? address : `${address}, México`;
                
                const response = await fetch(
                    `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchAddress)}&limit=1&countrycodes=mx`
                );
                
                if (!response.ok) throw new Error('Error en la geocodificación');
                
                const data = await response.json();
                
                if (data && data.length > 0) {
                    return [parseFloat(data[0].lat), parseFloat(data[0].lon)];
                }
                
                return null;
            } catch (error) {
                console.error('Error geocodificando:', error);
                return null;
            }
        }

        // Función para crear un marcador personalizado
        function createMarker(coords, ubicacion, index) {
            // Crear icono personalizado
            const customIcon = L.divIcon({
                className: 'custom-marker',
                html: `
                    <div style="
                        background: ${ubicacion.es_principal ? '#2c5282' : '#38a169'};
                        width: 30px;
                        height: 30px;
                        border-radius: 50% 50% 50% 0;
                        transform: rotate(-45deg);
                        border: 3px solid white;
                        box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    ">
                        <i class="fas fa-hospital" style="
                            color: white;
                            font-size: 12px;
                            transform: rotate(45deg);
                        "></i>
                    </div>
                `,
                iconSize: [30, 30],
                iconAnchor: [15, 30]
            });
            
            // Crear marcador
            const marker = L.marker(coords, { icon: customIcon }).addTo(map);
            
            // Crear popup con información
            const popupContent = createPopupContent(ubicacion);
            marker.bindPopup(popupContent, {
                maxWidth: 300,
                className: 'custom-popup'
            });
            
            return marker;
        }

        // Función para crear contenido del popup
        function createPopupContent(ubicacion) {
            return `
                <div style="font-family: 'Segoe UI', Arial, sans-serif; padding: 5px;">
                    <h6 style="margin: 0 0 10px 0; color: #2c5282; font-weight: bold; font-size: 14px;">
                        <i class="fas fa-hospital" style="margin-right: 5px;"></i>
                        ${ubicacion.nombre_consultorio}
                        ${ubicacion.es_principal ? '<span style="background: #2c5282; color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px; margin-left: 5px;">Principal</span>' : ''}
                    </h6>
                    ${ubicacion.direccion ? `
                        <p style="margin: 5px 0; font-size: 12px; line-height: 1.4;">
                            <i class="fas fa-map-marker-alt" style="color: #2c5282; margin-right: 5px; width: 12px;"></i>
                            ${ubicacion.direccion}
                        </p>
                    ` : ''}
                    ${ubicacion.telefono ? `
                        <p style="margin: 5px 0; font-size: 12px; line-height: 1.4;">
                            <i class="fas fa-phone" style="color: #38a169; margin-right: 5px; width: 12px;"></i>
                            <a href="tel:${ubicacion.telefono}" style="color: #38a169; text-decoration: none;">${ubicacion.telefono}</a>
                        </p>
                    ` : ''}
                    ${ubicacion.horario_atencion ? `
                        <p style="margin: 5px 0; font-size: 12px; line-height: 1.4;">
                            <i class="fas fa-clock" style="color: #ed8936; margin-right: 5px; width: 12px;"></i>
                            ${ubicacion.horario_atencion.replace(/\n/g, '<br>')}
                        </p>
                    ` : ''}
                    <div style="margin-top: 10px; text-align: center;">
                        <a href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(ubicacion.direccion)}" 
                           target="_blank" 
                           style="
                               background: linear-gradient(135deg, #2c5282, #3182ce); 
                               color: white; 
                               padding: 6px 12px; 
                               border-radius: 5px; 
                               text-decoration: none; 
                               font-size: 11px;
                               display: inline-block;
                               transition: all 0.2s ease;
                           "
                           onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 8px rgba(44,82,130,0.3)'"
                           onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                            <i class="fas fa-directions" style="margin-right: 4px;"></i>
                            Cómo llegar
                        </a>
                    </div>
                </div>
            `;
        }

        // Función para mostrar ubicación específica en mapa
        function showLocationOnMap(index) {
            // Cambiar a tab de mapa
            const mapTab = document.getElementById('map-tab');
            const mapTabInstance = new bootstrap.Tab(mapTab);
            mapTabInstance.show();
            
            // Inicializar mapa si no está inicializado
            if (!isMapInitialized) {
                setTimeout(() => initializeMap(), 100);
            }
            
            // Esperar un poco y luego centrar en el marcador
            setTimeout(() => {
                if (markers[index] && markers[index].marker) {
                    const markerData = markers[index];
                    map.setView(markerData.coords, 16);
                    
                    // Abrir popup
                    markerData.marker.openPopup();
                    
                    // Efecto de rebote en el marcador
                    setTimeout(() => {
                        const markerElement = markerData.marker.getElement();
                        if (markerElement) {
                            markerElement.style.animation = 'bounce 0.6s ease-in-out';
                            setTimeout(() => {
                                markerElement.style.animation = '';
                            }, 600);
                        }
                    }, 500);
                }
            }, 700);
        }

        // Función llamada desde el botón del tab
        function initializeMap() {
            if (!isMapInitialized && typeof L !== 'undefined') {
                setTimeout(initMap, 100);
            }
        }

        // Agregar estilos CSS para animaciones
        const style = document.createElement('style');
        style.textContent = `
            @keyframes bounce {
                0%, 20%, 60%, 100% { transform: translateY(0); }
                40% { transform: translateY(-10px); }
                80% { transform: translateY(-5px); }
            }
            
            .custom-popup .leaflet-popup-content-wrapper {
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
            
            .custom-popup .leaflet-popup-tip {
                background: white;
            }
            
            .leaflet-popup-content {
                margin: 8px 12px;
            }
        `;
        document.head.appendChild(style);

        // Fallback si no se puede cargar Leaflet
        setTimeout(() => {
            if (typeof L === 'undefined') {
                const mapContainer = document.getElementById('consultoriosMap');
                if (mapContainer) {
                    mapContainer.innerHTML = `
                        <div style="display: flex; align-items: center; justify-content: center; height: 100%; background: #f8f9fa; border-radius: 8px; text-align: center; padding: 20px;">
                            <div>
                                <i class="fas fa-map-marked-alt fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">Vista de mapa no disponible</h6>
                                <p class="text-muted small">No se pudo cargar la biblioteca de mapas.</p>
                                <div class="mt-3">
                                    ${ubicaciones.map(ubicacion => 
                                        ubicacion.direccion ? 
                                        `<a href="https://www.google.com/maps/search/${encodeURIComponent(ubicacion.direccion)}" target="_blank" class="btn btn-outline-primary btn-sm me-2 mb-2">
                                            <i class="fas fa-external-link-alt me-1"></i>${ubicacion.nombre_consultorio}
                                        </a>` : ''
                                    ).join('')}
                                </div>
                            </div>
                        </div>
                    `;
                }
            }
        }, 3000);

        // Aplicar imagen de fondo de especialidad
        // Funcionalidad para secciones desplegables en móviles
        document.addEventListener('DOMContentLoaded', function() {
            // Biografía desplegable
            const biografiaToggle = document.querySelector('.biografia-toggle');
            if (biografiaToggle) {
                biografiaToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const content = this.closest('.biografia-content');
                    const isExpanded = content.classList.contains('expanded');
                    
                    if (isExpanded) {
                        content.classList.remove('expanded');
                        this.innerHTML = '<i class="fas fa-chevron-down me-1"></i>Ver más';
                    } else {
                        content.classList.add('expanded');
                        this.innerHTML = '<i class="fas fa-chevron-up me-1"></i>Ver menos';
                    }
                });
            }
            
            // Servicios desplegables
            const serviciosHeader = document.querySelector('.servicios-header-mobile');
            if (serviciosHeader) {
                serviciosHeader.addEventListener('click', function() {
                    const body = document.querySelector('.servicios-body-mobile');
                    body.classList.toggle('expanded');
                    this.classList.toggle('active');
                });
            }
            
            // Agenda desplegable - desplegada por defecto
            const agendaHeader = document.querySelector('.agenda-header-mobile');
            if (agendaHeader) {
                const body = document.querySelector('.agenda-body-mobile');
                // Asegurar que esté expandida por defecto
                if (body) {
                    body.classList.add('expanded');
                    agendaHeader.classList.add('active');
                }
                
                agendaHeader.addEventListener('click', function() {
                    const body = document.querySelector('.agenda-body-mobile');
                    const isExpanded = body.classList.contains('expanded');
                    
                    if (isExpanded) {
                        body.classList.remove('expanded');
                        body.classList.add('collapsed');
                        this.classList.remove('active');
                    } else {
                        body.classList.remove('collapsed');
                        body.classList.add('expanded');
                        this.classList.add('active');
                    }
                });
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const profileHeader = document.getElementById('profileHeader');
            const specialtyImage = '<?php echo $header_background_image; ?>';
            const imageUrl = `../assets/images/specialties/${specialtyImage}`;
            
            console.log('Aplicando imagen de especialidad:', imageUrl);
            
            // Verificar si la imagen existe antes de aplicarla
            const img = new Image();
            img.onload = function() {
                console.log('Imagen cargada exitosamente:', imageUrl);
                
                // Aplicar el background sin overlay azul y ajuste vertical
                profileHeader.style.backgroundImage = `url('${imageUrl}')`;
                profileHeader.style.backgroundSize = 'auto 100%';
                profileHeader.style.backgroundPosition = 'center';
                profileHeader.style.backgroundRepeat = 'no-repeat';
                profileHeader.style.backgroundAttachment = 'scroll';
                
                console.log('Background aplicado correctamente');
            };
            img.onerror = function() {
                console.log('Error cargando imagen:', imageUrl);
                console.log('Usando imagen por defecto...');
                const defaultImageUrl = '../assets/images/specialties/medico_general.jpg';
                
                profileHeader.style.backgroundImage = `url('${defaultImageUrl}')`;
                profileHeader.style.backgroundSize = 'auto 100%';
                profileHeader.style.backgroundPosition = 'center';
                profileHeader.style.backgroundRepeat = 'no-repeat';
            };
            img.src = imageUrl;
        });
    </script>
    
    <!-- Modal para ver imágenes de galería -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Galería - Dr. <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" alt="" class="img-fluid rounded" style="max-height: 70vh;">
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary" onclick="prevImage()">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </button>
                        <span id="imageCounter" class="mx-3"></span>
                        <button type="button" class="btn btn-secondary" onclick="nextImage()">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>  
            </div>
        </div>
    </div>

    <script>
    let currentImageIndex = 0;
    const galeriaImages = <?php echo !empty($medico['galeria_imagenes']) ? $medico['galeria_imagenes'] : '[]'; ?>;
    
    // Funcionalidad del carrusel horizontal con scroll arrastrable
    <?php if ($usarCarousel): ?>
    (function() {
        const track = document.getElementById('galleryCarouselTrack');
        const scrollbarThumb = document.getElementById('galleryScrollbarThumb');
        const scrollbarTrack = document.getElementById('galleryScrollbarTrack');
        const indicators = document.querySelectorAll('.gallery-indicator');
        
        if (!track || !scrollbarThumb) return;
        
        let isDown = false;
        let startX;
        let scrollLeft;
        let isDraggingScrollbar = false;
        
        // Función para actualizar la barra de scroll
        function updateScrollbar() {
            const trackWidth = track.scrollWidth - track.clientWidth;
            const scrollLeft = track.scrollLeft;
            const thumbWidth = Math.max(30, (track.clientWidth / track.scrollWidth) * 100);
            const thumbPosition = (scrollLeft / trackWidth) * (100 - thumbWidth);
            
            scrollbarThumb.style.width = thumbWidth + '%';
            scrollbarThumb.style.left = thumbPosition + '%';
            
            // Actualizar indicadores activos
            updateActiveIndicator();
        }
        
        // Función para actualizar el indicador activo
        function updateActiveIndicator() {
            const itemWidth = track.querySelector('.gallery-carousel-item').offsetWidth + 15; // width + gap
            const scrollLeft = track.scrollLeft;
            const activeIndex = Math.round(scrollLeft / itemWidth);
            
            indicators.forEach((indicator, index) => {
                if (index === activeIndex) {
                    indicator.classList.add('active');
                } else {
                    indicator.classList.remove('active');
                }
            });
        }
        
        // Scroll arrastrable en el track
        track.addEventListener('mousedown', (e) => {
            isDown = true;
            track.style.cursor = 'grabbing';
            startX = e.pageX - track.offsetLeft;
            scrollLeft = track.scrollLeft;
        });
        
        track.addEventListener('mouseleave', () => {
            isDown = false;
            track.style.cursor = 'grab';
        });
        
        track.addEventListener('mouseup', () => {
            isDown = false;
            track.style.cursor = 'grab';
        });
        
        track.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - track.offsetLeft;
            const walk = (x - startX) * 2; // Velocidad de scroll
            track.scrollLeft = scrollLeft - walk;
            updateScrollbar();
        });
        
        // Touch events para móvil
        let touchStartX = 0;
        let touchScrollLeft = 0;
        
        track.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].pageX - track.offsetLeft;
            touchScrollLeft = track.scrollLeft;
        }, { passive: true });
        
        track.addEventListener('touchmove', (e) => {
            if (!touchStartX) return;
            const x = e.touches[0].pageX - track.offsetLeft;
            const walk = (x - touchStartX) * 2;
            track.scrollLeft = touchScrollLeft - walk;
            updateScrollbar();
        }, { passive: true });
        
        track.addEventListener('touchend', () => {
            touchStartX = 0;
        });
        
        // Scroll con la barra personalizada
        scrollbarThumb.addEventListener('mousedown', (e) => {
            isDraggingScrollbar = true;
            const startX = e.pageX;
            const startLeft = scrollbarThumb.offsetLeft;
            const trackWidth = scrollbarTrack.offsetWidth;
            const thumbWidth = scrollbarThumb.offsetWidth;
            
            function onMouseMove(e) {
                if (!isDraggingScrollbar) return;
                const deltaX = e.pageX - startX;
                let newLeft = startLeft + deltaX;
                newLeft = Math.max(0, Math.min(newLeft, trackWidth - thumbWidth));
                
                const scrollRatio = newLeft / (trackWidth - thumbWidth);
                const maxScroll = track.scrollWidth - track.clientWidth;
                track.scrollLeft = scrollRatio * maxScroll;
                updateScrollbar();
            }
            
            function onMouseUp() {
                isDraggingScrollbar = false;
                document.removeEventListener('mousemove', onMouseMove);
                document.removeEventListener('mouseup', onMouseUp);
            }
            
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', onMouseUp);
        });
        
        // Click en la barra de scroll para saltar
        scrollbarTrack.addEventListener('click', (e) => {
            if (e.target === scrollbarThumb) return;
            const rect = scrollbarTrack.getBoundingClientRect();
            const clickX = e.clientX - rect.left;
            const trackWidth = scrollbarTrack.offsetWidth;
            const thumbWidth = scrollbarThumb.offsetWidth;
            const clickRatio = clickX / trackWidth;
            
            const maxScroll = track.scrollWidth - track.clientWidth;
            track.scrollLeft = clickRatio * maxScroll;
            updateScrollbar();
        });
        
        // Actualizar scrollbar cuando se hace scroll
        track.addEventListener('scroll', updateScrollbar);
        
        // Inicializar scrollbar
        updateScrollbar();
        
        // Función para hacer scroll a una imagen específica
        window.scrollToImage = function(index) {
            const itemWidth = track.querySelector('.gallery-carousel-item').offsetWidth + 15;
            track.scrollTo({
                left: index * itemWidth,
                behavior: 'smooth'
            });
        };
    })();
    <?php endif; ?>

    function openImageModal(src, index) {
        currentImageIndex = index;
        document.getElementById('modalImage').src = src;
        updateImageCounter();
        const modal = new bootstrap.Modal(document.getElementById('imageModal'));
        modal.show();
    }

    function prevImage() {
        if (galeriaImages.length === 0) return;
        currentImageIndex = (currentImageIndex - 1 + galeriaImages.length) % galeriaImages.length;
        document.getElementById('modalImage').src = '<?php echo UPLOAD_URL; ?>' + galeriaImages[currentImageIndex];
        updateImageCounter();
    }

    function nextImage() {
        if (galeriaImages.length === 0) return;
        currentImageIndex = (currentImageIndex + 1) % galeriaImages.length;
        document.getElementById('modalImage').src = '<?php echo UPLOAD_URL; ?>' + galeriaImages[currentImageIndex];
        updateImageCounter();
    }   

    function updateImageCounter() {
        document.getElementById('imageCounter').textContent = `${currentImageIndex + 1} / ${galeriaImages.length}`;
    }
    </script>
</body>
</html>