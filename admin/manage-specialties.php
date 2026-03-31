<?php
/**
 * Gestión de Especialidades Médicas - Doctor Frontera
 * Panel de administración para CRUD completo de especialidades
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar que sea administrador
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$especialidadId = $_GET['id'] ?? null;
$message = '';
$messageType = 'info';

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'create') {
            // Crear nueva especialidad
            $nombre = trim($_POST['nombre']);
            $prefijo = trim($_POST['prefijo'] ?? 'Dr.');
            $logo = trim($_POST['logo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $activo = isset($_POST['activo']) ? 1 : 0;
            
            // Validaciones
            if (empty($nombre)) {
                throw new Exception('El nombre de la especialidad es obligatorio');
            }
            
            if (strlen($nombre) < 3) {
                throw new Exception('El nombre debe tener al menos 3 caracteres');
            }
            
            // Verificar que no exista ya
            $existe = $db->selectOne("SELECT id FROM especialidades WHERE LOWER(nombre) = LOWER(?)", [$nombre]);
            if ($existe) {
                throw new Exception('Ya existe una especialidad con este nombre');
            }
            
            if ($db->execute("INSERT INTO especialidades (nombre, prefijo, logo, descripcion, activo, created_at) VALUES (?, ?, ?, ?, ?, NOW())", 
                    [$nombre, $prefijo, $logo, $descripcion, $activo])) {
                $message = 'Especialidad "' . $nombre . '" creada exitosamente';
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception('Error al crear la especialidad');
            }
            
        } elseif ($action === 'edit' && $especialidadId) {
            // Actualizar especialidad
            $nombre = trim($_POST['nombre']);
            $prefijo = trim($_POST['prefijo'] ?? 'Dr.');
            $logo = trim($_POST['logo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $activo = isset($_POST['activo']) ? 1 : 0;
            
            // Validaciones
            if (empty($nombre)) {
                throw new Exception('El nombre de la especialidad es obligatorio');
            }
            
            if (strlen($nombre) < 3) {
                throw new Exception('El nombre debe tener al menos 3 caracteres');
            }
            
            // Verificar que no exista ya (excepto la actual)
            $existe = $db->selectOne("SELECT id FROM especialidades WHERE LOWER(nombre) = LOWER(?) AND id != ?", [$nombre, $especialidadId]);
            if ($existe) {
                throw new Exception('Ya existe otra especialidad con este nombre');
            }
            
            if ($db->execute("UPDATE especialidades SET nombre = ?, prefijo = ?, logo = ?, descripcion = ?, activo = ?, updated_at = NOW() WHERE id = ?", 
                           [$nombre, $prefijo, $logo, $descripcion, $activo, $especialidadId])) {
                $message = 'Especialidad actualizada exitosamente';
                $messageType = 'success';
            } else {
                throw new Exception('Error al actualizar la especialidad');
            }
            
        } elseif ($action === 'delete' && $especialidadId) {
            // Verificar que no esté en uso
            $enUso = $db->selectOne("SELECT COUNT(*) as total FROM medicos WHERE especialidad_id = ?", [$especialidadId]);
            
            if ($enUso && $enUso['total'] > 0) {
                throw new Exception('No se puede eliminar esta especialidad porque está asignada a ' . $enUso['total'] . ' médico(s)');
            }
            
            $especialidadNombre = $db->selectOne("SELECT nombre FROM especialidades WHERE id = ?", [$especialidadId])['nombre'];
            
            if ($db->execute("DELETE FROM especialidades WHERE id = ?", [$especialidadId])) {
                $message = 'Especialidad "' . $especialidadNombre . '" eliminada exitosamente';
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception('Error al eliminar la especialidad');
            }
            
        } elseif ($action === 'toggle_status' && $especialidadId) {
            // Cambiar estado activo/inactivo
            $current = $db->selectOne("SELECT activo, nombre FROM especialidades WHERE id = ?", [$especialidadId]);
            if (!$current) {
                throw new Exception('Especialidad no encontrada');
            }
            
            $newValue = $current['activo'] ? 0 : 1;
            
            if ($db->execute("UPDATE especialidades SET activo = ?, updated_at = NOW() WHERE id = ?", [$newValue, $especialidadId])) {
                $message = 'Especialidad "' . $current['nombre'] . '" ' . ($newValue ? 'activada' : 'desactivada') . ' exitosamente';
                $messageType = 'success';
                $action = 'list';
            } else {
                throw new Exception('Error al cambiar estado');
            }
        }
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener datos según la acción
if ($action === 'list') {
    // Filtros
    $filtroActivo = $_GET['activo'] ?? '';
    $busqueda = trim($_GET['search'] ?? '');
    
    $whereConditions = [];
    $params = [];
    
    if ($filtroActivo !== '') {
        $whereConditions[] = "e.activo = ?";
        $params[] = (int)$filtroActivo;
    }
    
    if ($busqueda) {
        $whereConditions[] = "(e.nombre LIKE ? OR e.descripcion LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $especialidades = $db->select(
        "SELECT e.*, 
                (SELECT COUNT(*) FROM medicos WHERE especialidad_id = e.id) as medicos_count,
                DATE_FORMAT(e.created_at, '%d/%m/%Y %H:%i') as fecha_creacion_formateada
         FROM especialidades e 
         $whereClause
         ORDER BY e.nombre ASC",
        $params
    );
    
} elseif ($action === 'edit' && $especialidadId) {
    $especialidad = $db->selectOne("SELECT * FROM especialidades WHERE id = ?", [$especialidadId]);
    
    if (!$especialidad) {
        $message = 'Especialidad no encontrada';
        $messageType = 'error';
        $action = 'list';
    }
}

$pageTitle = $action === 'create' ? 'Crear Especialidad' : 
            ($action === 'edit' ? 'Editar Especialidad' : 'Gestión de Especialidades');

// Especialidades comunes para auto-sugerencias
$especialidadesComunes = [
    'Anestesiología', 'Cardiología', 'Cirugía General', 'Cirugía Pediátrica', 'Cirugía Plástica',
    'Dermatología', 'Endocrinología', 'Gastroenterología', 'Geriatría', 'Ginecología y Obstetricia',
    'Hematología', 'Infectología', 'Medicina de Emergencias', 'Medicina Familiar', 'Medicina Interna',
    'Nefrología', 'Neumología', 'Neurología', 'Neurocirugía', 'Oftalmología', 'Oncología',
    'Ortopedia y Traumatología', 'Otorrinolaringología', 'Patología', 'Pediatría', 'Psiquiatría',
    'Radiología', 'Reumatología', 'Urología'
];
// Logos disponibles - FontAwesome 6
// Logos disponibles - Todos los íconos médicos de FontAwesome 6
$logosDisponibles = [
    // === ÓRGANOS Y ANATOMÍA ===
    'heart' => 'Corazón',
    'heart-pulse' => 'Corazón con pulso',
    'heartbeat' => 'Latido cardíaco',
    'brain' => 'Cerebro',
    'lungs' => 'Pulmones',
    'lungs-virus' => 'Pulmones con virus',
    'kidneys' => 'Riñones',
    'liver' => 'Hígado',
    'stomach' => 'Estómago',
    'bone' => 'Hueso',
    'bone-break' => 'Fractura de hueso',
    'eye' => 'Ojo',
    'eye-dropper' => 'Gotas para ojos',
    'eye-low-vision' => 'Baja visión',
    'glasses' => 'Lentes',
    'ear-listen' => 'Oído',
    'ear-deaf' => 'Sordera',
    'tooth' => 'Diente',
    'teeth' => 'Dientes',
    'teeth-open' => 'Boca abierta',
    'hand-dots' => 'Mano con puntos',
    'hand-holding-medical' => 'Mano con cruz médica',
    'fingerprint' => 'Huella digital',
    
    // === INSTRUMENTOS MÉDICOS ===
    'stethoscope' => 'Estetoscopio',
    'syringe' => 'Jeringa',
    'pills' => 'Pastillas',
    'prescription' => 'Receta',
    'prescription-bottle' => 'Frasco de medicina',
    'prescription-bottle-medical' => 'Frasco médico',
    'capsules' => 'Cápsulas',
    'tablets' => 'Tabletas',
    'mortar-pestle' => 'Mortero',
    'microscope' => 'Microscopio',
    'x-ray' => 'Rayos X',
    'vial' => 'Vial',
    'vials' => 'Viales',
    'flask' => 'Matraz',
    'flask-vial' => 'Matraz con vial',
    'thermometer' => 'Termómetro',
    'temperature-high' => 'Temperatura alta',
    'temperature-low' => 'Temperatura baja',
    'bandage' => 'Vendaje',
    'band-aid' => 'Curita',
    'briefcase-medical' => 'Maletín médico',
    'kit-medical' => 'Kit médico',
    'first-aid' => 'Primeros auxilios',
    'bed-pulse' => 'Cama hospital',
    'hospital-user' => 'Paciente hospitalizado',
    'wheelchair' => 'Silla de ruedas',
    'wheelchair-move' => 'Silla de ruedas en movimiento',
    'crutch' => 'Muleta',
    'crutches' => 'Muletas',
    'walking' => 'Caminando',
    'circle-radiation' => 'Radiación',
    'radiation' => 'Símbolo radiación',
    
    // === PERSONAL MÉDICO ===
    'user-md' => 'Médico',
    'user-doctor' => 'Doctor',
    'user-nurse' => 'Enfermera',
    'users-medical' => 'Equipo médico',
    'hospital' => 'Hospital',
    'clinic-medical' => 'Clínica',
    'ambulance' => 'Ambulancia',
    'truck-medical' => 'Ambulancia truck',
    'helicopter' => 'Helicóptero',
    'helicopter-symbol' => 'Helicóptero médico',
    
    // === ESPECIALIDADES ===
    'baby' => 'Pediatría',
    'baby-carriage' => 'Cochecito bebé',
    'child' => 'Niño',
    'children' => 'Niños',
    'person-pregnant' => 'Embarazo',
    'person-breastfeeding' => 'Lactancia',
    'head-side-virus' => 'Infectología',
    'head-side-cough' => 'Tos',
    'head-side-mask' => 'Máscara',
    'head-side-medical' => 'Cabeza médica',
    'smoking' => 'Fumando',
    'smoking-ban' => 'No fumar',
    'lungs-virus' => 'Virus pulmonar',
    'disease' => 'Enfermedad',
    
    // === CIENCIA Y DIAGNÓSTICO ===
    'dna' => 'ADN',
    'virus' => 'Virus',
    'viruses' => 'Múltiples virus',
    'bacteria' => 'Bacteria',
    'bacterium' => 'Bacteria individual',
    'biohazard' => 'Biohazard',
    'disease' => 'Enfermedad',
    'allergies' => 'Alergias',
    'shield-virus' => 'Protección antivirus',
    'shield-heart' => 'Protección salud',
    'pump-medical' => 'Bomba médica',
    'staff-snake' => 'Vara de Esculapio',
    'staff-aesculapius' => 'Báculo de Esculapio',
    
    // === EMERGENCIAS ===
    'notes-medical' => 'Notas médicas',
    'file-medical' => 'Archivo médico',
    'clipboard-medical' => 'Portapapeles médico',
    'folder-medical' => 'Carpeta médica',
    'square-plus' => 'Más médico',
    'circle-plus' => 'Añadir médico',
    'house-medical' => 'Casa médica',
    'house-medical-circle-check' => 'Casa médica verificada',
    'star-of-life' => 'Estrella de la vida',
    'heart-circle-plus' => 'Corazón más',
    'heart-circle-check' => 'Corazón verificado',
    'heart-circle-exclamation' => 'Corazón alerta',
    'heart-crack' => 'Corazón roto',
    
    // === SALUD MENTAL ===
    'brain' => 'Cerebro/Psiquiatría',
    'head-side-brain' => 'Cabeza con cerebro',
    'circle-user' => 'Usuario',
    'user-check' => 'Usuario verificado',
    'user-shield' => 'Usuario protegido',
    'bed' => 'Cama',
    'couch' => 'Sofá terapia',
    
    // === TECNOLOGÍA MÉDICA ===
    'laptop-medical' => 'Laptop médica',
    'desktop' => 'Computadora',
    'mobile-screen' => 'Telemedicina',
    'phone-volume' => 'Llamada médica',
    'comments-medical' => 'Chat médico',
    'message-medical' => 'Mensaje médico',
    'clipboard-check' => 'Checklist',
    'clipboard-list' => 'Lista médica',
    'calendar-check' => 'Cita agendada',
    'calendar-days' => 'Calendario',
    'clock' => 'Horario',
    'clock-rotate-left' => 'Historial',
    
    // === SIGNOS VITALES ===
    'droplet' => 'Gota',
    'droplet-percent' => 'Porcentaje líquido',
    'weight-scale' => 'Báscula',
    'ruler' => 'Medición',
    'chart-line' => 'Gráfica',
    'chart-simple' => 'Estadísticas',
    'wave-pulse' => 'Pulso',
    'activity' => 'Actividad',
    
    // === OTROS RELACIONADOS ===
    'circle-info' => 'Información',
    'circle-question' => 'Pregunta',
    'triangle-exclamation' => 'Advertencia',
    'shield-check' => 'Verificado',
    'certificate' => 'Certificado',
    'award' => 'Premio',
    'ribbon' => 'Listón',
    'id-card' => 'Identificación',
    'id-badge' => 'Credencial',
    'location-dot' => 'Ubicación',
    'map-location-dot' => 'Mapa ubicación',
    'book-medical' => 'Libro médico',
    'graduation-cap' => 'Graduación',
    'flask-round-potion' => 'Poción',
    'lungs' => 'Respiración'
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --admin-primary: #2c3e50;
            --admin-secondary: #3498db;
            --admin-success: #27ae60;
            --admin-warning: #f39c12;
            --admin-danger: #e74c3c;
            --admin-info: #17a2b8;
            --sidebar-width: 280px;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar Styles */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        .admin-sidebar.collapsed {
            margin-left: calc(-1 * var(--sidebar-width) + 60px);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-header h4 {
            margin: 0;
            font-weight: 300;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.1);
            border-left-color: var(--admin-secondary);
        }

        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }

        .admin-main {
            margin-left: var(--sidebar-width);
            padding: 0;
            transition: all 0.3s ease;
        }

        .admin-main.expanded {
            margin-left: 60px;
        }

        .admin-topbar {
            background: white;
            padding: 15px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            font-size: 18px;
            color: var(--admin-primary);
            cursor: pointer;
        }

        /* Content Styles */
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, #34495e 100%);
            color: white;
            padding: 20px 25px;
            margin: 0;
        }

        .content-body {
            padding: 25px;
        }

        /* Specialty Cards */
        .specialty-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .specialty-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .specialty-header {
            background: linear-gradient(135deg, var(--admin-info) 0%, #5dade2 100%);
            color: white;
            padding: 20px;
            position: relative;
        }

        .specialty-info {
            padding: 20px;
        }

        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--admin-success);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-badge.inactive {
            background: var(--admin-danger);
        }

        /* Form Styles */
        .form-label {
            font-weight: 600;
            color: var(--admin-primary);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--admin-secondary);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .btn-admin {
            background: linear-gradient(135deg, var(--admin-secondary) 0%, #5dade2 100%);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
            color: white;
        }

        /* Filters */
        .filters-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        /* Stats */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
            margin-bottom: 25px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .stat-card.primary { border-left-color: var(--admin-primary); }
        .stat-card.success { border-left-color: var(--admin-success); }
        .stat-card.warning { border-left-color: var(--admin-warning); }
        .stat-card.info { border-left-color: var(--admin-info); }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            float: right;
            margin-top: -10px;
        }

        /* Auto-suggestions */
        .suggestions-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }

        .suggestion-item {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s;
        }

        .suggestion-item:hover, .suggestion-item.active {
            background-color: #f8f9fa;
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        /* Character counter */
        .character-counter {
            float: right;
            margin-top: 5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .stat-icon {
                display: none;
            }
        }
        
        /* Select con íconos */
        .logo-select {
            font-family: 'Font Awesome 6 Free', 'Segoe UI', sans-serif;
        }

        .logo-select option {
            padding: 8px 12px;
        }

        .logo-select option::before {
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            margin-right: 8px;
        }
        
        /* Custom Icon Select */
        .custom-icon-select {
            position: relative;
            width: 100%;
        }

        .selected-icon {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            min-height: 50px;
        }

        .selected-icon:hover {
            border-color: var(--admin-secondary);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .selected-icon i.fa-chevron-down {
            margin-left: auto;
            font-size: 0.8rem;
            transition: transform 0.3s ease;
        }

        .custom-icon-select.open .selected-icon i.fa-chevron-down {
            transform: rotate(180deg);
        }

        .icon-dropdown {
            position: absolute;
            top: calc(100% + 5px);
            left: 0;
            right: 0;
            background: white;
            border: 2px solid var(--admin-secondary);
            border-radius: 8px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-height: 400px;
            overflow: hidden;
            display: none;
            z-index: 1000;
        }

        .custom-icon-select.open .icon-dropdown {
            display: block;
            animation: slideDown 0.3s ease;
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

        .icon-search-box {
            padding: 10px;
            border-bottom: 1px solid #e9ecef;
            background: #f8f9fa;
        }

        .icon-options {
            max-height: 350px;
            overflow-y: auto;
        }

        .icon-option {
            padding: 12px 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
            border-bottom: 1px solid #f0f0f0;
        }

        .icon-option:hover {
            background: #f8f9fa;
            padding-left: 20px;
        }

        .icon-option:last-child {
            border-bottom: none;
        }

        .icon-option i {
            font-size: 1.2rem;
            width: 30px;
            color: var(--admin-secondary);
        }

        .icon-option.hidden {
            display: none;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-main" id="main">
        <!-- Top Bar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center">
                <button class="toggle-sidebar me-3" id="toggleSidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
            </div>
            
            <div class="d-flex align-items-center">
                <?php if ($action === 'list'): ?>
                <a href="?action=create" class="btn btn-success btn-sm me-2">
                    <i class="fas fa-plus me-1"></i>Nueva Especialidad
                </a>
                <?php endif; ?>
                <span class="me-3">
                    <i class="fas fa-user-circle me-2"></i>
                    <?php 
                    $currentUser = getCurrentUser();
                    echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); 
                    ?>
                </span>
            </div>
        </div>

        <!-- Content -->
        <div class="container-fluid p-4">
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType === 'error' ? 'danger' : $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <!-- Statistics -->
                <?php
                $totalEspecialidades = $db->selectOne("SELECT COUNT(*) as total FROM especialidades")['total'] ?? 0;
                $especialidadesActivas = $db->selectOne("SELECT COUNT(*) as total FROM especialidades WHERE activo = 1")['total'] ?? 0;
                $especialidadesEnUso = $db->selectOne("SELECT COUNT(DISTINCT especialidad_id) as total FROM medicos WHERE especialidad_id IS NOT NULL")['total'] ?? 0;
                $medicosConEspecialidad = $db->selectOne("SELECT COUNT(*) as total FROM medicos WHERE especialidad_id IS NOT NULL")['total'] ?? 0;
                ?>
                
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card primary" >
                            <div class="stat-number text-primary"><?php echo $totalEspecialidades; ?></div>
                            <div class="stat-label">Total Especialidades</div>
                            <i class="fas fa-stethoscope stat-icon text-primary"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card success"  data-aos-delay="100">
                            <div class="stat-number text-success"><?php echo $especialidadesActivas; ?></div>
                            <div class="stat-label">Activas</div>
                            <i class="fas fa-check-circle stat-icon text-success"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card info"  data-aos-delay="200">
                            <div class="stat-number text-info"><?php echo $especialidadesEnUso; ?></div>
                            <div class="stat-label">En Uso</div>
                            <i class="fas fa-user-md stat-icon text-info"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card warning"  data-aos-delay="300">
                            <div class="stat-number text-warning"><?php echo $medicosConEspecialidad; ?></div>
                            <div class="stat-label">Médicos Asignados</div>
                            <i class="fas fa-users stat-icon text-warning"></i>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="filters-container" >
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="action" value="list">
                        
                        <div class="col-md-6">
                            <label class="form-label">Buscar</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                                   placeholder="Nombre o descripción...">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="activo">
                                <option value="">Todas</option>
                                <option value="1" <?php echo ($_GET['activo'] ?? '') === '1' ? 'selected' : ''; ?>>Activas</option>
                                <option value="0" <?php echo ($_GET['activo'] ?? '') === '0' ? 'selected' : ''; ?>>Inactivas</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filtrar
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="?action=list" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Limpiar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Lista de Especialidades -->
                <div class="row">
                    <?php if (!empty($especialidades)): ?>
                        <?php foreach ($especialidades as $index => $esp): ?>
                        <div class="col-lg-4 col-md-6"  data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="specialty-card">
                                <div class="specialty-header">
                                    <?php if ($esp['activo']): ?>
                                        <div class="status-badge">
                                            <i class="fas fa-check-circle me-1"></i>Activa
                                            </div>
                                    <?php else: ?>
                                        <div class="status-badge inactive">
                                            <i class="fas fa-times-circle me-1"></i>Inactiva
                                        </div>
                                    <?php endif; ?>
    
                                    <div class="text-center">
                                        <?php if (!empty($esp['logo'])): ?>
                                            <i class="fas fa-<?php echo htmlspecialchars($esp['logo']); ?> fa-3x mb-3"></i>
                                        <?php else: ?>
                                            <i class="fas fa-stethoscope fa-3x mb-3"></i>
                                        <?php endif; ?>
                                        <h5 class="mb-0"><?php echo htmlspecialchars($esp['nombre']); ?></h5>
                                        <small class="mt-1 d-block opacity-75">
                                            Prefijo: <strong><?php echo htmlspecialchars($esp['prefijo'] ?? 'Dr.'); ?></strong>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="specialty-info">
                                    <?php if ($esp['descripcion']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">Descripción:</small>
                                        <p class="mb-0"><?php echo htmlspecialchars($esp['descripcion']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-user-md me-1"></i>Médicos asignados:
                                        </small>
                                        <p class="mb-0">
                                            <span class="badge bg-primary"><?php echo $esp['medicos_count']; ?> médicos</span>
                                        </p>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">Fecha de creación:</small>
                                        <p class="mb-0"><?php echo $esp['fecha_creacion_formateada'] ?? 'Sin fecha'; ?></p>
                                    </div>
                                    
                                    <!-- Acciones -->
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="?action=edit&id=<?php echo $esp['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-edit me-1"></i>Editar
                                        </a>
                                        
                                        <button onclick="toggleStatus(<?php echo $esp['id']; ?>, <?php echo $esp['activo'] ? 'false' : 'true'; ?>)" 
                                                class="btn btn-<?php echo $esp['activo'] ? 'warning' : 'success'; ?> btn-sm">
                                            <i class="fas fa-<?php echo $esp['activo'] ? 'pause' : 'play'; ?> me-1"></i>
                                            <?php echo $esp['activo'] ? 'Desactivar' : 'Activar'; ?>
                                        </button>
                                        
                                        <?php if ($esp['medicos_count'] == 0): ?>
                                        <button onclick="deleteSpecialty(<?php echo $esp['id']; ?>)" 
                                                class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-trash me-1"></i>Eliminar
                                        </button>
                                        <?php else: ?>
                                        <button class="btn btn-outline-secondary btn-sm" disabled 
                                                title="No se puede eliminar porque está en uso">
                                            <i class="fas fa-lock me-1"></i>En uso
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-stethoscope fa-5x text-muted mb-4"></i>
                                <h4 class="text-muted">No se encontraron especialidades</h4>
                                <p class="text-muted">
                                    <?php if ($_GET['search'] ?? '' || ($_GET['activo'] ?? '') !== ''): ?>
                                        Ajusta los filtros para ver más resultados
                                    <?php else: ?>
                                        Comienza creando tu primera especialidad médica
                                    <?php endif; ?>
                                </p>
                                <a href="?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Crear primera especialidad
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulario de Crear/Editar Especialidad -->
                <form method="POST" id="specialtyForm">
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="content-card" >
                                <h5 class="content-header">
                                    <i class="fas fa-stethoscope me-2"></i>
                                    <?php echo $action === 'create' ? 'Crear Nueva Especialidad' : 'Editar Especialidad'; ?>
                                </h5>
                                <div class="content-body">
                                    <div class="mb-3 position-relative">
                                        <label for="nombre" class="form-label">
                                            <i class="fas fa-tag me-2"></i>Nombre de la Especialidad *
                                        </label>
                                        <input type="text" class="form-control" id="nombre" name="nombre" 
                                               value="<?php echo htmlspecialchars($especialidad['nombre'] ?? ''); ?>" 
                                               required maxlength="100" placeholder="Ej: Cardiología"
                                               autocomplete="off">
                                        
                                        <!-- Dropdown de sugerencias -->
                                        <div class="suggestions-dropdown" id="suggestionsDropdown"></div>
                                    </div>
                                    
                                    <!-- Prefijo -->
                                    <div class="mb-3">
                                        <label for="prefijo" class="form-label">
                                            <i class="fas fa-user-tag me-2"></i>Prefijo del Profesional *
                                        </label>
                                        <select class="form-select" id="prefijo" name="prefijo" required>
                                            <option value="Dr." <?php echo ($especialidad['prefijo'] ?? 'Dr.') === 'Dr.' ? 'selected' : ''; ?>>Dr. / Dra. (Doctor/Doctora)</option>
                                            <option value="Lic." <?php echo ($especialidad['prefijo'] ?? '') === 'Lic.' ? 'selected' : ''; ?>>Lic. (Licenciado/Licenciada)</option>
                                            <option value="Enf." <?php echo ($especialidad['prefijo'] ?? '') === 'Enf.' ? 'selected' : ''; ?>>Enf. (Enfermero/Enfermera)</option>
                                            <option value="Prof." <?php echo ($especialidad['prefijo'] ?? '') === 'Prof.' ? 'selected' : ''; ?>>Prof. (Profesional)</option>
                                        </select>
                                        <small class="form-text text-muted">
                                            Prefijo que se mostrará antes del nombre del profesional (Ej: Dr. Juan Pérez)
                                        </small>
                                    </div>

                                    <!-- Logo de la Especialidad -->
                                    <div class="mb-3">
                                        <label for="logo" class="form-label">
                                            <i class="fas fa-icons me-2"></i>Ícono de la Especialidad
                                        </label>
    
                                        <!-- Hidden input que guardará el valor real -->
                                        <input type="hidden" id="logo" name="logo" value="<?php echo htmlspecialchars($especialidad['logo'] ?? ''); ?>">
    
                                        <!-- Custom Select con íconos -->
                                        <div class="custom-icon-select" id="customIconSelect">
                                            <div class="selected-icon" onclick="toggleIconDropdown()">
                                                <?php if (!empty($especialidad['logo'])): ?>
                                                    <i class="fas fa-<?php echo htmlspecialchars($especialidad['logo']); ?> me-2"></i>
                                                    <?php 
                                                    $selectedName = '';
                                                    foreach ($logosDisponibles as $icon => $nombre) {
                                                        if ($icon === $especialidad['logo']) {
                                                            $selectedName = $nombre;
                                                            break;
                                                        }
                                                    }
                                                    echo htmlspecialchars($selectedName);
                                                    ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Seleccionar ícono...</span>
                                                <?php endif; ?>
                                                <i class="fas fa-chevron-down ms-auto"></i>
                                            </div>
        
                                            <div class="icon-dropdown" id="iconDropdown">
                                                <div class="icon-search-box">
                                                    <input type="text" class="form-control form-control-sm" id="iconSearch" placeholder="Buscar ícono..." onkeyup="filterIcons()">
                                                </div>
                                                <div class="icon-options">
                                                    <div class="icon-option" onclick="selectIcon('', 'Sin ícono')">
                                                        <span class="text-muted">Sin ícono</span>
                                                    </div>
                                                    <?php foreach ($logosDisponibles as $icon => $nombre): ?>
                                                    <div class="icon-option" data-icon="<?php echo $icon; ?>" data-name="<?php echo strtolower($nombre); ?>" onclick="selectIcon('<?php echo $icon; ?>', '<?php echo htmlspecialchars($nombre); ?>')">
                                                    <i class="fas fa-<?php echo $icon; ?> me-2"></i>
                                                        <span><?php echo htmlspecialchars($nombre); ?></span>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
        
                                        <small class="form-text text-muted d-block">
                                            Ícono que representará esta especialidad en el sitio
                                        </small>
    
                                        <!-- Preview del ícono -->
                                        <div class="mt-3 text-center" id="logoPreview" style="display: <?php echo !empty($especialidad['logo']) ? 'block' : 'none'; ?>;">
                                            <div class="p-4 bg-light rounded">
                                                <i class="fas fa-<?php echo htmlspecialchars($especialidad['logo'] ?? 'stethoscope'); ?> fa-4x text-primary" id="previewIcon"></i>
                                                <p class="mt-2 mb-0 text-muted small">Vista previa del ícono</p>
                                            </div>
                                        </div>
                                    </div>
                                        <small class="form-text text-muted d-block">
                                            Ícono que representará esta especialidad en el sitio
                                        </small>
    
                                        <!-- Preview del ícono -->
                                        <div class="mt-3 text-center" id="logoPreview" style="display: <?php echo !empty($especialidad['logo']) ? 'block' : 'none'; ?>;">
                                            <div class="p-4 bg-light rounded">
                                                <i class="fas fa-<?php echo htmlspecialchars($especialidad['logo'] ?? 'stethoscope'); ?> fa-4x text-primary"></i>
                                                <p class="mt-2 mb-0 text-muted small">Vista previa del ícono</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="descripcion" class="form-label">
                                            <i class="fas fa-align-left me-2"></i>Descripción
                                        </label>
                                        <textarea class="form-control" id="descripcion" name="descripcion" 
                                                  rows="4" maxlength="500" 
                                                  placeholder="Descripción detallada de la especialidad médica..."><?php echo htmlspecialchars($especialidad['descripcion'] ?? ''); ?></textarea>
                                        <div class="d-flex justify-content-between">
                                            <small class="form-text text-muted">Opcional. Describe qué trata esta especialidad médica.</small>
                                            <small class="character-counter text-muted" id="charCounter">0/500</small>
                                        </div>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="activo" name="activo" 
                                               <?php echo ($especialidad['activo'] ?? 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="activo">
                                            <i class="fas fa-check-circle text-success me-1"></i>
                                            Especialidad activa
                                        </label>
                                        <small class="form-text text-muted d-block mt-1">
                                            Las especialidades inactivas no aparecen en los formularios de registro de médicos
                                        </small>
                                    </div>
                                    
                                    <?php if ($action === 'edit' && $especialidad): ?>
                                    <div class="mt-4 pt-3 border-top">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-user-md me-1"></i>Médicos asignados:
                                                </small>
                                                <p class="mb-2">
                                                    <?php 
                                                    $medicosCount = $db->selectOne("SELECT COUNT(*) as total FROM medicos WHERE especialidad_id = ?", [$especialidad['id']])['total'] ?? 0;
                                                    echo '<span class="badge bg-primary">' . $medicosCount . ' médicos</span>';
                                                    ?>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar-alt me-1"></i>Fecha de creación:
                                                </small>
                                                <p class="mb-2"><?php echo date('d/m/Y H:i', strtotime($especialidad['created_at'])); ?></p>
                                            </div>
                                            <?php if ($especialidad['updated_at']): ?>
                                            <div class="col-md-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-edit me-1"></i>Última actualización:
                                                </small>
                                                <p class="mb-0"><?php echo date('d/m/Y H:i', strtotime($especialidad['updated_at'])); ?></p>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($medicosCount > 0): ?>
                                        <div class="alert alert-info mt-3">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>Nota:</strong> Esta especialidad está asignada a <?php echo $medicosCount; ?> médico(s). 
                                            Los cambios afectarán sus perfiles.
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Botones de Acción -->
                            <div class="text-center"  data-aos-delay="100">
                                <button type="submit" class="btn btn-admin btn-lg me-3" id="submitBtn">
                                    <i class="fas fa-save me-2"></i>
                                    <?php echo $action === 'create' ? 'Crear Especialidad' : 'Actualizar Especialidad'; ?>
                                </button>
                                <a href="?action=list" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-arrow-left me-2"></i>Volver a la Lista
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Especialidades comunes para auto-sugerencias
        const especialidadesComunes = <?php echo json_encode($especialidadesComunes); ?>;
        
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Sidebar Toggle
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const main = document.getElementById('main');
            
            sidebar.classList.toggle('collapsed');
            main.classList.toggle('expanded');
        });

        // Auto-suggestions para especialidades
        <?php if ($action === 'create' || $action === 'edit'): ?>
        const nombreField = document.getElementById('nombre');
        const suggestionsDropdown = document.getElementById('suggestionsDropdown');
        let selectedSuggestionIndex = -1;

        nombreField.addEventListener('input', function() {
            const value = this.value.toLowerCase().trim();
            
            if (value.length < 2) {
                hideSuggestions();
                return;
            }
            
            const suggestions = especialidadesComunes.filter(especialidad => 
                especialidad.toLowerCase().includes(value) && 
                especialidad.toLowerCase() !== value
            ).slice(0, 5);
            
            if (suggestions.length > 0) {
                showSuggestions(suggestions);
            } else {
                hideSuggestions();
            }
        });

        // Navegación con teclado en sugerencias
        nombreField.addEventListener('keydown', function(e) {
            const suggestions = suggestionsDropdown.querySelectorAll('.suggestion-item');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedSuggestionIndex = Math.min(selectedSuggestionIndex + 1, suggestions.length - 1);
                updateSuggestionSelection(suggestions);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedSuggestionIndex = Math.max(selectedSuggestionIndex - 1, -1);
                updateSuggestionSelection(suggestions);
            } else if (e.key === 'Enter' && selectedSuggestionIndex >= 0) {
                e.preventDefault();
                selectSuggestion(suggestions[selectedSuggestionIndex].textContent);
            } else if (e.key === 'Escape') {
                hideSuggestions();
            }
        });

        function showSuggestions(suggestions) {
            suggestionsDropdown.innerHTML = '';
            selectedSuggestionIndex = -1;
            
            suggestions.forEach((suggestion, index) => {
                const item = document.createElement('div');
                item.className = 'suggestion-item';
                item.textContent = suggestion;
                item.addEventListener('click', () => selectSuggestion(suggestion));
                suggestionsDropdown.appendChild(item);
            });
            
            suggestionsDropdown.style.display = 'block';
        }

        function hideSuggestions() {
            suggestionsDropdown.style.display = 'none';
            selectedSuggestionIndex = -1;
        }

        function updateSuggestionSelection(suggestions) {
            suggestions.forEach((item, index) => {
                item.classList.toggle('active', index === selectedSuggestionIndex);
            });
        }

        function selectSuggestion(suggestion) {
            nombreField.value = suggestion;
            hideSuggestions();
            nombreField.focus();
            
            // Trigger change event for form validation
            nombreField.dispatchEvent(new Event('input'));
        }

        // Ocultar sugerencias al hacer clic fuera
        document.addEventListener('click', function(e) {
            if (!nombreField.contains(e.target) && !suggestionsDropdown.contains(e.target)) {
                hideSuggestions();
            }
        });

        // Character counter para descripción
        const descripcionField = document.getElementById('descripcion');
        const charCounter = document.getElementById('charCounter');

        function updateCharCounter() {
            const length = descripcionField.value.length;
            charCounter.textContent = `${length}/500`;
            charCounter.className = length > 450 ? 'character-counter text-danger' : 'character-counter text-muted';
        }

        descripcionField.addEventListener('input', updateCharCounter);
        updateCharCounter();

        // Form validation
        document.getElementById('specialtyForm').addEventListener('submit', function(e) {
            const nombre = nombreField.value.trim();
            
            if (!nombre) {
                e.preventDefault();
                showToast('El nombre de la especialidad es obligatorio', 'error');
                nombreField.focus();
                return false;
            }
            
            if (nombre.length < 3) {
                e.preventDefault();
                showToast('El nombre debe tener al menos 3 caracteres', 'error');
                nombreField.focus();
                return false;
            }
            
            if (nombre.length > 100) {
                e.preventDefault();
                showToast('El nombre no puede exceder 100 caracteres', 'error');
                nombreField.focus();
                return false;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
            submitBtn.disabled = true;
            
            // Re-enable after delay (form will submit normally)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        });

        // Confirmation before leaving with unsaved changes
        let formChanged = false;
        document.querySelectorAll('#specialtyForm input, #specialtyForm textarea').forEach(element => {
            element.addEventListener('input', () => {
                formChanged = true;
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'Tienes cambios sin guardar. ¿Estás seguro de salir?';
                return e.returnValue;
            }
        });

        // Reset form changed flag on submit
        document.getElementById('specialtyForm').addEventListener('submit', () => {
            formChanged = false;
        });
        <?php endif; ?>

        // Specialty management functions
        function toggleStatus(specialtyId, activate) {
            const action = activate === 'true' ? 'activar' : 'desactivar';
            
            if (confirm(`¿Estás seguro de ${action} esta especialidad?`)) {
                showLoading();
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=toggle_status&id=${specialtyId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteSpecialty(specialtyId) {
            if (confirm('¿Estás seguro de eliminar esta especialidad?\n\nEsta acción no se puede deshacer y eliminará permanentemente la especialidad del sistema.')) {
                showLoading();
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `?action=delete&id=${specialtyId}`;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Toast notification function
        function showToast(message, type = 'info') {
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '9999';
                document.body.appendChild(toastContainer);
            }

            const toastId = 'toast-' + Date.now();
            const icon = type === 'success' ? 'check-circle' : 
                        type === 'error' ? 'exclamation-circle' : 'info-circle';
            const bgClass = type === 'error' ? 'danger' : type;
            
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${bgClass} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${icon} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: type === 'error' ? 8000 : 5000
            });
            toast.show();
            
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Loading overlay
        function showLoading() {
            if (document.getElementById('loadingOverlay')) return;
            
            const overlay = document.createElement('div');
            overlay.id = 'loadingOverlay';
            overlay.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 9999;
            `;
            
            overlay.innerHTML = `
                <div class="text-center text-white">
                    <div class="spinner-border mb-3" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p>Procesando...</p>
                </div>
            `;
            
            document.body.appendChild(overlay);
        }

        // Search enhancement
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                if (this.value.length >= 3 || this.value.length === 0) {
                    searchTimeout = setTimeout(() => {
                        this.form.submit();
                    }, 1000);
                }
            });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + S to save (on form pages)
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                <?php if ($action === 'create' || $action === 'edit'): ?>
                e.preventDefault();
                document.getElementById('specialtyForm').submit();
                <?php endif; ?>
            }
            
            // Ctrl/Cmd + N to create new (on list page)
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                <?php if ($action === 'list'): ?>
                e.preventDefault();
                window.location.href = '?action=create';
                <?php endif; ?>
            }
            
            // Escape key to go back
            if (e.key === 'Escape') {
                <?php if ($action === 'create' || $action === 'edit'): ?>
                if (!formChanged || confirm('¿Descartar los cambios y volver a la lista?')) {
                    window.location.href = '?action=list';
                }
                <?php endif; ?>
            }
        });

        // Mobile responsive adjustments
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.add('collapsed');
            document.getElementById('main').classList.add('expanded');
        }

        // Auto-save draft (only for create/edit)
        <?php if ($action === 'create' || $action === 'edit'): ?>
        function saveDraft() {
            const nombre = nombreField.value.trim();
            const descripcion = descripcionField.value.trim();
            
            if (nombre) {
                localStorage.setItem('specialty_draft', JSON.stringify({
                    nombre: nombre,
                    descripcion: descripcion,
                    timestamp: Date.now()
                }));
            }
        }

        function loadDraft() {
            const draft = localStorage.getItem('specialty_draft');
            if (draft && <?php echo $action === 'create' ? 'true' : 'false'; ?>) {
                const data = JSON.parse(draft);
                // Only load if less than 24 hours old
                if (Date.now() - data.timestamp < 24 * 60 * 60 * 1000) {
                    if (!nombreField.value && data.nombre) {
                        nombreField.value = data.nombre;
                    }
                    if (!descripcionField.value && data.descripcion) {
                        descripcionField.value = data.descripcion;
                    }
                    updateCharCounter();
                }
            }
        }

        function clearDraft() {
            localStorage.removeItem('specialty_draft');
        }

        // Auto-save every 30 seconds
        setInterval(saveDraft, 30000);

        // Load draft on page load
        loadDraft();

        // Clear draft on successful submit
        document.getElementById('specialtyForm').addEventListener('submit', clearDraft);
        <?php endif; ?>

        // Show success message and scroll to top
        <?php if ($message && $messageType === 'success'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            setTimeout(() => {
                showToast('<?php echo addslashes($message); ?>', '<?php echo $messageType; ?>');
            }, 500);
        });
        <?php endif; ?>

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        console.log('Gestión de Especialidades - Doctor Frontera v1.0');
        console.log('Sistema cargado correctamente');
        
        // Preview del logo
        function updateLogoPreview() {
            const logoSelect = document.getElementById('logo');
            const logoPreview = document.getElementById('logoPreview');
            const selectedLogo = logoSelect.value;
    
            if (selectedLogo) {
                logoPreview.innerHTML = `
                    <div class="p-4 bg-light rounded">
                        <i class="fas fa-${selectedLogo} fa-4x text-primary"></i>
                        <p class="mt-2 mb-0 text-muted small">Vista previa del ícono</p>
                    </div>
                `;
                logoPreview.style.display = 'block';
            } else {
                logoPreview.style.display = 'none';
            }
        }
        
        // Mejorar visualización del select de logos
        document.addEventListener('DOMContentLoaded', function() {
            const logoSelect = document.getElementById('logo');
            if (logoSelect) {
                // Agregar íconos a cada opción visualmente
                Array.from(logoSelect.options).forEach(option => {
                    const icon = option.dataset.icon;
                    if (icon) {
                        // Agregar ícono al texto de la opción
                        const iconHTML = `\uf0f1`; // Placeholder, se renderiza con CSS
                        option.textContent = `  ${option.textContent}`;
                    }
                });
        
                // Mostrar ícono en el select cuando se selecciona
                logoSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const icon = selectedOption.dataset.icon;
            
                    if (icon) {
                        this.style.fontFamily = "'Font Awesome 6 Free', 'Segoe UI', sans-serif";
                    } else {
                        this.style.fontFamily = "'Segoe UI', sans-serif";
                    }
                });
            }
        });
        
        // Custom Icon Select Functions
        let iconDropdownOpen = false;

        function toggleIconDropdown() {
            const customSelect = document.getElementById('customIconSelect');
            iconDropdownOpen = !iconDropdownOpen;
    
            if (iconDropdownOpen) {
                customSelect.classList.add('open');
                // Focus en búsqueda
                setTimeout(() => {
                    document.getElementById('iconSearch').focus();
                }, 100);
            } else {
                customSelect.classList.remove('open');
            }
        }

        function selectIcon(iconValue, iconName) {
            // Actualizar hidden input
            document.getElementById('logo').value = iconValue;
    
            // Actualizar texto del select
            const selectedIcon = document.querySelector('.selected-icon');
            if (iconValue) {
                selectedIcon.innerHTML = `
                    <i class="fas fa-${iconValue} me-2"></i>
                    <span>${iconName}</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                `;
            } else {
                selectedIcon.innerHTML = `
                    <span class="text-muted">Seleccionar ícono...</span>
                    <i class="fas fa-chevron-down ms-auto"></i>
                `;
            }
    
            // Actualizar preview
            updateLogoPreviewCustom(iconValue);
            
            // Cerrar dropdown
            toggleIconDropdown();
        }

        function updateLogoPreviewCustom(iconValue) {
            const logoPreview = document.getElementById('logoPreview');
            const previewIcon = document.getElementById('previewIcon');
            
            if (iconValue) {
                previewIcon.className = `fas fa-${iconValue} fa-4x text-primary`;
                logoPreview.style.display = 'block';
            } else {
                logoPreview.style.display = 'none';
            }
        }
        
        function filterIcons() {
            const searchTerm = document.getElementById('iconSearch').value.toLowerCase();
            const options = document.querySelectorAll('.icon-option');
        
            options.forEach(option => {
                const iconName = option.dataset.name || '';
                if (iconName.includes(searchTerm) || searchTerm === '') {
                    option.classList.remove('hidden');
                } else {
                    option.classList.add('hidden');
                }
            });
        }

        // Cerrar dropdown al hacer clic fuera
        document.addEventListener('click', function(e) {
            const customSelect = document.getElementById('customIconSelect');
            if (customSelect && !customSelect.contains(e.target)) {
                if (iconDropdownOpen) {
                    toggleIconDropdown();
                }
            }
        });

        // Prevenir que el click dentro del dropdown lo cierre
        document.addEventListener('DOMContentLoaded', function() {
            const iconDropdown = document.getElementById('iconDropdown');
            if (iconDropdown) {
                iconDropdown.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
        });

        // Navegación con teclado
        document.addEventListener('keydown', function(e) {
            if (!iconDropdownOpen) return;
            
            if (e.key === 'Escape') {
                toggleIconDropdown();
            }
        });
    </script>
</body>
</html>