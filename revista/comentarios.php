<?php
// Sistema de comentarios con base de datos real
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Solo POST permitido']);
    exit;
}

// Obtener acción
$action = $_POST['action'] ?? '';

// Log básico
error_log("Comentarios - Action: $action - " . date('Y-m-d H:i:s'));

try {
    // Configuración de base de datos - CAMBIA ESTOS VALORES
    $host = 'localhost';
    $dbname = 'vacunam1_doctor_frontera'; // Cambia por el nombre de tu base de datos
    $username = 'vacunam1_drfrontera';         // Cambia por tu usuario
    $password = '@Alan935gg2k25';             // Cambia por tu contraseña
    
    // Conectar a la base de datos
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    // Respuesta según acción
    switch ($action) {
        case 'obtener':
            obtenerComentarios($pdo);
            break;
            
        case 'crear':
            crearComentario($pdo);
            break;
            
        case 'like':
            darLike($pdo);
            break;
            
        case 'reportar':
            reportarComentario($pdo);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida: ' . $action]);
    }
} catch (PDOException $e) {
    error_log('Error de conexión BD: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
} catch (Exception $e) {
    error_log('Error en comentarios.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function obtenerComentarios($pdo) {
    $noticiaId = (int)($_POST['noticia_id'] ?? 0);
    
    if ($noticiaId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de noticia inválido']);
        return;
    }
    
    try {
        // Verificar si existe la tabla comentarios
        $stmt = $pdo->query("SHOW TABLES LIKE 'comentarios'");
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Tabla comentarios no existe']);
            return;
        }
        
        // Obtener comentarios principales
        $stmt = $pdo->prepare("
            SELECT c.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido, u.foto_perfil, u.rol_id
            FROM comentarios c
            LEFT JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.noticia_id = ? AND c.estado = 'aprobado' AND c.comentario_padre_id IS NULL
            ORDER BY c.created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$noticiaId]);
        $comentarios = $stmt->fetchAll();
        
        // Para cada comentario, obtener respuestas
        foreach ($comentarios as &$comentario) {
            // Establecer nombre para mostrar
            if (!empty($comentario['usuario_nombre'])) {
                $comentario['nombre_display'] = $comentario['usuario_nombre'] . ' ' . $comentario['usuario_apellido'];
            } else {
                $comentario['nombre_display'] = $comentario['nombre'];
            }
            
            // Obtener respuestas
            $stmtRespuestas = $pdo->prepare("
                SELECT c.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido, u.foto_perfil, u.rol_id
                FROM comentarios c
                LEFT JOIN usuarios u ON c.usuario_id = u.id
                WHERE c.comentario_padre_id = ? AND c.estado = 'aprobado'
                ORDER BY c.created_at ASC
            ");
            $stmtRespuestas->execute([$comentario['id']]);
            $respuestas = $stmtRespuestas->fetchAll();
            
            foreach ($respuestas as &$respuesta) {
                if (!empty($respuesta['usuario_nombre'])) {
                    $respuesta['nombre_display'] = $respuesta['usuario_nombre'] . ' ' . $respuesta['usuario_apellido'];
                } else {
                    $respuesta['nombre_display'] = $respuesta['nombre'];
                }
            }
            
            $comentario['respuestas'] = $respuestas;
        }
        
        echo json_encode([
            'success' => true,
            'comentarios' => $comentarios,
            'total' => count($comentarios),
            'hay_mas' => false,
            'pagina_actual' => 1
        ]);
        
    } catch (Exception $e) {
        error_log('Error al obtener comentarios: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al obtener comentarios: ' . $e->getMessage()]);
    }
}

function crearComentario($pdo) {
    $noticiaId = (int)($_POST['noticia_id'] ?? 0);
    $contenido = trim($_POST['contenido'] ?? '');
    $comentarioPadreId = !empty($_POST['comentario_padre_id']) ? (int)$_POST['comentario_padre_id'] : null;
    
    if ($noticiaId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de noticia inválido']);
        return;
    }
    
    if (strlen($contenido) < 10) {
        echo json_encode(['success' => false, 'message' => 'El comentario debe tener al menos 10 caracteres']);
        return;
    }
    
    if (strlen($contenido) > 1000) {
        echo json_encode(['success' => false, 'message' => 'El comentario no puede exceder 1000 caracteres']);
        return;
    }
    
    try {
        // Verificar que la noticia existe
        $stmt = $pdo->prepare("SELECT id FROM noticias WHERE id = ?");
        $stmt->execute([$noticiaId]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Noticia no encontrada']);
            return;
        }
        
        // Obtener datos del usuario
        session_start();
        $usuarioId = $_SESSION['usuario_id'] ?? null;
        $nombre = '';
        $email = '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        if ($usuarioId) {
            // Usuario logueado
            $stmt = $pdo->prepare("SELECT nombre, apellido, email FROM usuarios WHERE id = ?");
            $stmt->execute([$usuarioId]);
            $usuario = $stmt->fetch();
            if ($usuario) {
                $nombre = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
                $email = $usuario['email'];
            }
        } else {
            // Usuario anónimo
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            
            if (empty($nombre) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Nombre y email son requeridos']);
                return;
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Email inválido']);
                return;
            }
        }
        
        // Verificar comentario padre si existe
        if ($comentarioPadreId) {
            $stmt = $pdo->prepare("SELECT id FROM comentarios WHERE id = ? AND noticia_id = ?");
            $stmt->execute([$comentarioPadreId, $noticiaId]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Comentario padre no encontrado']);
                return;
            }
        }
        
        // Insertar comentario
        $stmt = $pdo->prepare("
            INSERT INTO comentarios (noticia_id, usuario_id, comentario_padre_id, nombre, email, contenido, estado, likes, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 'aprobado', 0, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([$noticiaId, $usuarioId, $comentarioPadreId, $nombre, $email, $contenido, $ip, $userAgent]);
        
        if ($result) {
            $comentarioId = $pdo->lastInsertId();
            echo json_encode([
                'success' => true,
                'message' => 'Comentario publicado exitosamente',
                'comentario_id' => $comentarioId,
                'estado' => 'aprobado'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar comentario']);
        }
        
    } catch (Exception $e) {
        error_log('Error al crear comentario: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al crear comentario: ' . $e->getMessage()]);
    }
}

function darLike($pdo) {
    $comentarioId = (int)($_POST['comentario_id'] ?? 0);
    
    if ($comentarioId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de comentario inválido']);
        return;
    }
    
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        // Verificar que el comentario existe
        $stmt = $pdo->prepare("SELECT likes FROM comentarios WHERE id = ?");
        $stmt->execute([$comentarioId]);
        $comentario = $stmt->fetch();
        
        if (!$comentario) {
            echo json_encode(['success' => false, 'message' => 'Comentario no encontrado']);
            return;
        }
        
        // Verificar si ya existe un like desde esta IP (tabla comentarios_likes)
        $stmt = $pdo->prepare("SELECT id FROM comentarios_likes WHERE comentario_id = ? AND ip_address = ?");
        $stmt->execute([$comentarioId, $ip]);
        $likeExistente = $stmt->fetch();
        
        if ($likeExistente) {
            // Quitar like
            $stmt = $pdo->prepare("DELETE FROM comentarios_likes WHERE id = ?");
            $stmt->execute([$likeExistente['id']]);
            
            // Decrementar contador
            $stmt = $pdo->prepare("UPDATE comentarios SET likes = GREATEST(likes - 1, 0) WHERE id = ?");
            $stmt->execute([$comentarioId]);
            
            $nuevosLikes = max(0, $comentario['likes'] - 1);
            $accion = 'removed';
        } else {
            // Agregar like
            $stmt = $pdo->prepare("INSERT INTO comentarios_likes (comentario_id, ip_address, created_at) VALUES (?, ?, NOW())");
            $stmt->execute([$comentarioId, $ip]);
            
            // Incrementar contador
            $stmt = $pdo->prepare("UPDATE comentarios SET likes = likes + 1 WHERE id = ?");
            $stmt->execute([$comentarioId]);
            
            $nuevosLikes = $comentario['likes'] + 1;
            $accion = 'added';
        }
        
        echo json_encode([
            'success' => true,
            'likes' => $nuevosLikes,
            'accion' => $accion
        ]);
        
    } catch (Exception $e) {
        error_log('Error al procesar like: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al procesar like: ' . $e->getMessage()]);
    }
}

function reportarComentario($pdo) {
    $comentarioId = (int)($_POST['comentario_id'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    
    if ($comentarioId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de comentario inválido']);
        return;
    }
    
    if (empty($motivo)) {
        echo json_encode(['success' => false, 'message' => 'Motivo del reporte es requerido']);
        return;
    }
    
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        // Verificar que el comentario existe
        $stmt = $pdo->prepare("SELECT id FROM comentarios WHERE id = ?");
        $stmt->execute([$comentarioId]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Comentario no encontrado']);
            return;
        }
        
        // Verificar si ya se reportó desde esta IP
        $stmt = $pdo->prepare("SELECT id FROM comentarios_reportes WHERE comentario_id = ? AND ip_address = ?");
        $stmt->execute([$comentarioId, $ip]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Ya has reportado este comentario']);
            return;
        }
        
        // Insertar reporte
        $stmt = $pdo->prepare("
            INSERT INTO comentarios_reportes (comentario_id, ip_address, motivo, descripcion, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $result = $stmt->execute([$comentarioId, $ip, $motivo, $descripcion]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Reporte enviado. Gracias por ayudarnos a mantener la comunidad segura.'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al enviar reporte']);
        }
        
    } catch (Exception $e) {
        error_log('Error al reportar comentario: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al procesar reporte: ' . $e->getMessage()]);
    }
}
?>