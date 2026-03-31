<?php
/**
 * Archivo de configuración general para Doctor Frontera
 * Contiene constantes, configuraciones de sesión, y funciones globales
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

// Configuración de zona horaria
date_default_timezone_set('America/Tijuana');

// Configuraciones generales del sitio
define('SITE_NAME', 'Doctor Frontera');
// Detectar URL del sitio dinámicamente
if (isset($_SERVER['HTTP_HOST'])) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
    define('SITE_URL', $protocol . "://" . $_SERVER['HTTP_HOST']);
} else {
    define('SITE_URL', 'https://doctorfrontera.com');
}
define('SITE_EMAIL', 'contacto@doctorfrontera.com');
define('VERSION', '1.0.0');

// Configuraciones de directorios
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('UPLOAD_PATH', ROOT_PATH . '/assets/uploads/');
define('UPLOAD_URL', SITE_URL . '/assets/uploads/');

// Configuraciones de archivos
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp'
]);
define('ALLOWED_VIDEO_TYPES', [
    'video/mp4',
    'video/webm', 
    'video/x-msvideo',  // AVI
    'video/quicktime'    // MOV
]);
define('ALLOWED_DOC_TYPES', ['pdf', 'doc', 'docx', 'txt']);

// Configuraciones de seguridad
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_LIFETIME', 7200); // 2 horas
define('REMEMBER_TOKEN_LIFETIME', 30 * 24 * 60 * 60); // 30 días

// Configuraciones de email (para futuras funcionalidades)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');

// Configuraciones de paginación
define('ITEMS_PER_PAGE', 10);
define('NEWS_PER_PAGE', 6);
define('POSTS_PER_PAGE', 10);

// Roles de usuario
define('ROLE_ADMIN', 1);
define('ROLE_MEDICO', 2);
define('ROLE_USUARIO', 3);
define('ROLE_VETERINARIO', 4);
define('ROLE_DENTISTA', 5);
define('ROLE_PSICOLOGO', 6);
define('ROLE_NUTRIOLOGO', 7);

/**
 * Función para incluir archivos de forma segura
 */
function includeFile($file) {
    $fullPath = ROOT_PATH . '/' . $file;
    if (file_exists($fullPath)) {
        include $fullPath;
    } else {
        error_log("Archivo no encontrado: " . $fullPath);
    }
}

/**
 * Función para redireccionar
 */
function redirect($url, $statusCode = 302) {
    if (!headers_sent()) {
        if (strpos($url, 'http') !== 0) {
            $url = SITE_URL . '/' . ltrim($url, '/');
        }
        header("Location: $url", true, $statusCode);
        exit();
    } else {
        echo "<script>window.location.href='$url';</script>";
        exit();
    }
}

/**
 * Función para mostrar mensajes flash
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'][] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

/**
 * Función para obtener mensajes flash
 */
function getFlashMessages() {
    if (isset($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $messages;
    }
    return [];
}

/**
 * Función para generar token CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Función para verificar token CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Función para verificar si el usuario está logueado
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Función para obtener el usuario actual
 */
function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'email' => $_SESSION['user_email'],
            'nombre' => $_SESSION['user_nombre'],
            'apellido' => $_SESSION['user_apellido'],
            'rol_id' => $_SESSION['user_rol'],
            'foto_perfil' => $_SESSION['user_foto'] ?? null
        ];
    }
    return null;
}

/**
 * Función para verificar si el usuario es admin
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_rol'] == ROLE_ADMIN;
}

/**
 * Función para verificar si el usuario es médico
 */
function isMedico() {
    return isLoggedIn() && $_SESSION['user_rol'] == ROLE_MEDICO;
}

/**
 * Función para requerir login
 */
function requireLogin($redirectUrl = 'auth/login.php') {
    if (!isLoggedIn()) {
        redirect($redirectUrl);
    }
}

/**
 * Función para requerir rol de admin
 */
function requireAdmin($redirectUrl = 'index.php') {
    if (!isAdmin()) {
        setFlashMessage('error', 'Acceso denegado. Se requieren permisos de administrador.');
        redirect($redirectUrl);
    }
}

/**
 * Función para formatear fecha
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

/**
 * Función para formatear fecha de manera amigable
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'hace ' . $time . ' segundos';
    if ($time < 3600) return 'hace ' . floor($time/60) . ' minutos';
    if ($time < 86400) return 'hace ' . floor($time/3600) . ' horas';
    if ($time < 2592000) return 'hace ' . floor($time/86400) . ' días';
    if ($time < 31536000) return 'hace ' . floor($time/2592000) . ' meses';
    
    return 'hace ' . floor($time/31536000) . ' años';
}

/**
 * Función para limpiar URL (crear slug)
 */
function createSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[áàäâ]/u', 'a', $text);
    $text = preg_replace('/[éèëê]/u', 'e', $text);
    $text = preg_replace('/[íìïî]/u', 'i', $text);
    $text = preg_replace('/[óòöô]/u', 'o', $text);
    $text = preg_replace('/[úùüû]/u', 'u', $text);
    $text = preg_replace('/[ñ]/u', 'n', $text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/\s+/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

/**
 * Función para subir archivos
 */
function uploadFile($file, $directory = 'general', $allowedTypes = null, $maxSizeMB = 50) {
    // Si no se especifican tipos, usar los por defecto (imágenes)
    if ($allowedTypes === null) {
        $allowedTypes = ALLOWED_IMAGE_TYPES;
    }
    
    // Convertir MB a bytes
    $maxSize = $maxSizeMB * 1024 * 1024;
    
    // Verificar si hay errores en la subida
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error al subir el archivo: ' . $file['error']];
    }
    
    // Verificar tamaño
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'El archivo es demasiado grande. Máximo: ' . $maxSizeMB . 'MB'];
    }
    
    // Obtener extensión del archivo
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Crear lista de extensiones permitidas desde los tipos MIME
    $allowedExtensions = [];
    foreach ($allowedTypes as $type) {
        if (strpos($type, 'image/') === 0) {
            // Es un tipo de imagen
            $ext = str_replace('image/', '', $type);
            $allowedExtensions[] = $ext;
            if ($ext === 'jpeg') $allowedExtensions[] = 'jpg'; // Alias
        } elseif (strpos($type, 'video/') === 0) {
            // Es un tipo de video
            $ext = str_replace('video/', '', $type);
            if ($ext === 'x-msvideo') $ext = 'avi';
            if ($ext === 'quicktime') $ext = 'mov';
            $allowedExtensions[] = $ext;
        }
    }

    // Si no se pudo construir la lista, usar extensión directamente
    if (empty($allowedExtensions)) {
        $allowedExtensions = $allowedTypes;
    }

    // DEBUG: Registrar información
    error_log("Upload File - Nombre: " . $file['name']);
    error_log("Upload File - Extensión detectada: " . $extension);
    error_log("Upload File - Tipo MIME reportado: " . ($file['type'] ?? 'N/A'));
    error_log("Upload File - Extensiones permitidas: " . implode(', ', $allowedExtensions));

    // Verificar extensión
    if (!in_array($extension, $allowedExtensions)) {
        error_log("Upload File - ERROR: Extensión rechazada");
        return [
            'success' => false,
            'message' => 'Tipo de archivo no permitido. Permitidos: ' . implode(', ', $allowedExtensions)
        ];
    }
    
    // Validar que sea una imagen válida SOLO si no es un video
    $videoExtensions = ['mp4', 'mov', 'avi', 'wmv', 'webm'];
    $isVideo = in_array($extension, $videoExtensions);
    
    if (!$isVideo) {
        // Solo validar como imagen si NO es video
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            return ['success' => false, 'message' => 'El archivo no es una imagen válida'];
        }
    }
    
    // Crear directorio si no existe
    $uploadDir = UPLOAD_PATH . $directory . '/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return ['success' => false, 'message' => 'No se pudo crear el directorio: ' . $uploadDir];
        }
    }
    
    // Verificar que el directorio sea escribible
    if (!is_writable($uploadDir)) {
        return ['success' => false, 'message' => 'El directorio no tiene permisos de escritura: ' . $uploadDir];
    }
    
    // Verificar que el archivo temporal exista
    if (!file_exists($file['tmp_name'])) {
        return ['success' => false, 'message' => 'El archivo temporal no existe: ' . $file['tmp_name']];
    }
    
    // Verificar que el archivo temporal sea legible
    if (!is_readable($file['tmp_name'])) {
        return ['success' => false, 'message' => 'El archivo temporal no es legible: ' . $file['tmp_name']];
    }
    
    // Generar nombre único
    $fileName = uniqid() . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Mover archivo
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Establecer permisos
        chmod($filePath, 0644);
        
        return [
            'success' => true,
            'filename' => $fileName,
            'path' => $directory . '/' . $fileName,
            'url' => UPLOAD_URL . $directory . '/' . $fileName,
            'size' => $file['size'],
            'type' => $file['type']
        ];
    } else {
        $errorMsg = 'Error al guardar el archivo';
        $lastError = error_get_last();
        if ($lastError) {
            $errorMsg .= ': ' . $lastError['message'];
        }
        $errorMsg .= ' (Origen: ' . $file['tmp_name'] . ', Destino: ' . $filePath . ')';
        return ['success' => false, 'message' => $errorMsg];
    }
}

/**
 * Función para eliminar archivo
 */
function deleteFile($filePath) {
    $fullPath = UPLOAD_PATH . $filePath;
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

/**
 * Función para validar imagen
 */
function isValidImage($file) {
    $imageInfo = getimagesize($file['tmp_name']);
    return $imageInfo !== false;
}

/**
 * Función para redimensionar imagen
 */
function resizeImage($sourcePath, $destPath, $maxWidth, $maxHeight = null) {
    if ($maxHeight === null) {
        $maxHeight = $maxWidth;
    }
    
    $imageInfo = getimagesize($sourcePath);
    if (!$imageInfo) return false;
    
    list($originalWidth, $originalHeight) = $imageInfo;
    $imageType = $imageInfo[2];
    
    // Calcular nuevas dimensiones manteniendo proporción
    $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
    $newWidth = round($originalWidth * $ratio);
    $newHeight = round($originalHeight * $ratio);
    
    // Crear imagen según el tipo
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($sourcePath);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($sourcePath);
            break;
        default:
            return false;
    }
    
    // Crear nueva imagen
    $dest = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preservar transparencia para PNG y GIF
    if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        $transparent = imagecolorallocatealpha($dest, 255, 255, 255, 127);
        imagefill($dest, 0, 0, $transparent);
    }
    
    // Redimensionar
    imagecopyresampled($dest, $source, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
    
    // Guardar imagen según el tipo
    $result = false;
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($dest, $destPath, 85);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($dest, $destPath);
            break;
        case IMAGETYPE_GIF:
            $result = imagegif($dest, $destPath);
            break;
    }
    
    // Limpiar memoria
    imagedestroy($source);
    imagedestroy($dest);
    
    return $result;
}

// ============================================
// Webhook Ciplastic CRM (GoHighLevel)
// ============================================
define('CIPLASTIC_WEBHOOK_URL', 'https://qepnjoczsqrwdpkgvubi.supabase.co/functions/v1/webhook-cita');
define('CIPLASTIC_WEBHOOK_SECRET', 'ciplastic_drfrontera_2026');
define('CIPLASTIC_MEDICO_ID', 2); // Dr. Hermes Avila Pelayo (medico_id=2, usuario_id=5)

require_once __DIR__ . '/CiplasticWebhook.php';

/**
 * Función para mostrar errores en desarrollo
 */
if (isset($_SERVER['SERVER_NAME']) && ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1' || $_SERVER['SERVER_NAME'] === 'doctor_frontera_php')) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
    define('DEBUG_MODE', true);
} else {
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

/**
 * Función de debug
 */
function debug($data, $die = false) {
    if (DEBUG_MODE) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        if ($die) die();
    }
}

// Incluir la configuración de la base de datos
require_once __DIR__ . '/database.php';

/**
 * Verificar si el usuario tiene un rol específico
 */
function hasRole($roleName) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Verificar en variables de sesión
    if (isset($_SESSION['user_rol_nombre'])) {
        return $_SESSION['user_rol_nombre'] === $roleName;
    }
    
    // Si no está en sesión, consultar base de datos
    if (isset($_SESSION['user_id'])) {
        try {
            $db = getDB();
            $user = $db->selectOne(
                "SELECT r.nombre as rol_nombre 
                 FROM usuarios u 
                 JOIN roles r ON u.rol_id = r.id 
                 WHERE u.id = ?",
                [$_SESSION['user_id']]
            );
            
            if ($user) {
                $_SESSION['user_rol_nombre'] = $user['rol_nombre'];
                return $user['rol_nombre'] === $roleName;
            }
        } catch (Exception $e) {
            error_log("Error verificando rol: " . $e->getMessage());
        }
    }
    
    return false;
}

?>
