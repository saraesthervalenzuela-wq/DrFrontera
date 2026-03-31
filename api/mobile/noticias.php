<?php
/**
 * API de Noticias para App Móvil - Doctor Frontera
 * Endpoint: /api/mobile/noticias.php
 */

require_once '../../config/config.php';
require_once '../../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    $db = getDB();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // Obtener noticias
        $limit = (int)($_GET['limit'] ?? 20);
        $offset = (int)($_GET['offset'] ?? 0);
        $categoria = $_GET['categoria'] ?? null;
        
        $query = "SELECT n.*, 
                         c.nombre as categoria_nombre,
                         u.nombre as autor_nombre,
                         u.apellido as autor_apellido,
                         CASE 
                           WHEN n.imagen_destacada IS NOT NULL AND n.imagen_destacada != '' 
                           THEN CONCAT('https://doctorfrontera.com/assets/uploads/', n.imagen_destacada)
                           ELSE NULL
                         END as imagen_destacada
                  FROM noticias n
                  LEFT JOIN categorias_noticias c ON n.categoria_id = c.id
                  LEFT JOIN usuarios u ON n.autor_id = u.id
                  WHERE n.estado = 'publicado'";
        
        $params = [];
        
        if ($categoria) {
            $query .= " AND n.categoria_id = ?";
            $params[] = $categoria;
        }
        
        $query .= " ORDER BY n.fecha_publicacion DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $noticias = $db->select($query, $params);
        
        // Obtener total para paginación
        $totalQuery = "SELECT COUNT(*) as total FROM noticias WHERE estado = 'publicado'";
        if ($categoria) {
            $totalQuery .= " AND categoria_id = ?";
            $total = $db->selectOne($totalQuery, [$categoria]);
        } else {
            $total = $db->selectOne($totalQuery);
        }
        
        $response = [
            'success' => true,
            'message' => 'Noticias obtenidas exitosamente',
            'data' => [
                'noticias' => $noticias,
                'total' => $total['total'] ?? 0,
                'limit' => $limit,
                'offset' => $offset
            ]
        ];
    } else {
        throw new Exception('Método no permitido');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
    error_log("Error en api/mobile/noticias.php: " . $e->getMessage());
}

echo json_encode($response);
?>


