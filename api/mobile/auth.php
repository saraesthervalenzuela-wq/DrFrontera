<?php
/**
 * API de Autenticación para App Móvil - Doctor Frontera
 * Endpoint: /api/mobile/auth.php
 */

require_once '../../config/config.php';
require_once '../../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($method === 'POST') {
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'login':
                // Autenticar usuario
                $email = sanitize($input['email'] ?? '');
                $password = $input['password'] ?? '';
                
                if (empty($email) || empty($password)) {
                    throw new Exception('Email y contraseña son requeridos');
                }
                
                if (!isValidEmail($email)) {
                    throw new Exception('Email inválido');
                }
                
                $result = authenticateUser($email, $password);
                
                if ($result['success']) {
                    $user = $result['user'];
                    
                    // Generar token de sesión (simple, puedes mejorarlo con JWT)
                    $token = generateToken(32);
                    
                    // Guardar token en sesión (o en base de datos para persistencia)
                    $_SESSION['mobile_token'] = $token;
                    $_SESSION['mobile_user_id'] = $user['id'];
                    
                    // Retornar datos del usuario (sin password)
                    $response = [
                        'success' => true,
                        'message' => 'Autenticación exitosa',
                        'data' => [
                            'token' => $token,
                            'user' => [
                                'id' => $user['id'],
                                'email' => $user['email'],
                                'name' => $user['nombre'] . ' ' . $user['apellido'],
                                'nombre' => $user['nombre'],
                                'apellido' => $user['apellido'],
                                'rol_id' => $user['rol_id'],
                                'rol_nombre' => $user['rol_nombre'],
                                'foto_perfil' => $user['foto_perfil'] ?? null,
                            ]
                        ]
                    ];
                } else {
                    throw new Exception('Correo o contraseña incorrectas');
                }
                break;
                
            case 'logout':
                // Cerrar sesión
                unset($_SESSION['mobile_token']);
                unset($_SESSION['mobile_user_id']);
                $response = [
                    'success' => true,
                    'message' => 'Sesión cerrada exitosamente'
                ];
                break;
                
            case 'verify':
                // Verificar token de sesión
                $token = $input['token'] ?? '';
                
                if (empty($token)) {
                    throw new Exception('Token requerido');
                }
                
                if (isset($_SESSION['mobile_token']) && $_SESSION['mobile_token'] === $token) {
                    $userId = $_SESSION['mobile_user_id'] ?? null;
                    
                    if ($userId) {
                        $user = getUserProfile($userId);
                        
                        if ($user) {
                            $response = [
                                'success' => true,
                                'message' => 'Token válido',
                                'data' => [
                                    'user' => [
                                        'id' => $user['id'],
                                        'email' => $user['email'],
                                        'name' => $user['nombre'] . ' ' . $user['apellido'],
                                        'nombre' => $user['nombre'],
                                        'apellido' => $user['apellido'],
                                        'rol_id' => $user['rol_id'],
                                        'rol_nombre' => $user['rol_nombre'],
                                        'foto_perfil' => $user['foto_perfil'] ?? null,
                                    ]
                                ]
                            ];
                        } else {
                            throw new Exception('Usuario no encontrado');
                        }
                    } else {
                        throw new Exception('Sesión inválida');
                    }
                } else {
                    throw new Exception('Token inválido o expirado');
                }
                break;
                
            default:
                throw new Exception('Acción no válida');
        }
    } else {
        throw new Exception('Método no permitido');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
    error_log("Error en api/mobile/auth.php: " . $e->getMessage());
}

echo json_encode($response);
?>

