<?php
/**
 * Configuración de la base de datos para Doctor Frontera
 * Este archivo contiene todas las configuraciones de conexión a MySQL
 */

// Configuración de la base de datos
// Detectar si estamos en Docker o en desarrollo local
$isDocker = getenv('DOCKER_ENV') === 'true' || file_exists('/.dockerenv');

// Usar variables de entorno si están disponibles, sino usar valores por defecto
define('DB_HOST', getenv('DB_HOST') ?: ($isDocker ? 'mysql' : 'localhost'));
define('DB_NAME', getenv('DB_NAME') ?: 'vacunam1_doctor_frontera');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Clase para manejar la conexión a la base de datos
class Database {
    private $host = DB_HOST;
    private $dbname = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    public $pdo;

    /**
     * Constructor que establece la conexión
     */
    public function __construct() {
        $this->connect();
    }

    /**
     * Método para conectar a la base de datos usando PDO
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
            ];

            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch (PDOException $e) {
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            die("Error de conexión a la base de datos. Por favor, contacte al administrador.");
        }
    }

    /**
     * Obtiene la conexión PDO
     * @return PDO
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Ejecuta una consulta SELECT
     * @param string $query - La consulta SQL
     * @param array $params - Parámetros para la consulta preparada
     * @return array
     */
    public function select($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en consulta SELECT: " . $e->getMessage());
            throw new Exception("Error en consulta SELECT: " . $e->getMessage());
        }
    }

    /**
     * Ejecuta una consulta SELECT que retorna un solo registro
     * @param string $query - La consulta SQL
     * @param array $params - Parámetros para la consulta preparada
     * @return array|false
     */
    public function selectOne($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error en consulta SELECT ONE: " . $e->getMessage());
            throw new Exception("Error en consulta SELECT ONE: " . $e->getMessage());
        }
    }

    /**
     * Ejecuta una consulta INSERT, UPDATE o DELETE - VERSIÓN CORREGIDA
     * @param string $query - La consulta SQL
     * @param array $params - Parámetros para la consulta preparada
     * @return bool|int - True para UPDATE/DELETE, ID para INSERT
     */
    public function execute($query, $params = []) {
        try {
            // Log para debugging
            error_log("DB Execute - Query: " . $query);
            error_log("DB Execute - Params: " . print_r($params, true));
        
            $stmt = $this->pdo->prepare($query);
        
            // Verificar que la preparación fue exitosa
            if (!$stmt) {
                $errorInfo = $this->pdo->errorInfo();
                throw new Exception("Error preparando consulta: " . $errorInfo[2]);
            }   
        
            // Ejecutar la consulta
            $result = $stmt->execute($params);
            
            // Verificar que la ejecución fue exitosa
            if ($result === false) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception("Error ejecutando consulta: " . $errorInfo[2]);
            }
        
            // Si es un INSERT, devolver el ID insertado
            if (stripos(trim($query), 'INSERT') === 0) {
                $insertId = (int)$this->pdo->lastInsertId();
                error_log("DB Execute - INSERT exitoso, ID: " . $insertId);
                
                // CRÍTICO: Verificar que obtuvimos un ID válido
                if ($insertId === 0) {
                    error_log("ADVERTENCIA: lastInsertId() retornó 0");
                    // Intentar obtener el último ID manualmente
                    $lastId = $this->selectOne("SELECT LAST_INSERT_ID() as id");        
                    $insertId = $lastId['id'] ?? 0;
                    error_log("ID obtenido manualmente: " . $insertId);
                }
            
                return $insertId;
            }
        
            // Para UPDATE, DELETE - obtener filas afectadas
            $affectedRows = $stmt->rowCount();
            error_log("DB Execute - Operación exitosa, filas afectadas: " . $affectedRows);
        
            return true;
        
        } catch (PDOException $e) {
            error_log("Error PDO en execute(): " . $e->getMessage());
            error_log("Query que falló: " . $query);
            error_log("Parámetros: " . print_r($params, true));
            throw new Exception("Error en la base de datos: " . $e->getMessage());
        } catch (Exception $e) {
            error_log("Error general en execute(): " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Obtiene el último ID insertado
     * @return int
     */
    public function lastInsertId() {
        try {
            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error obteniendo lastInsertId: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene el número de filas afectadas por la última operación
     * @return int
     */
    public function getAffectedRows() {
        try {
            $stmt = $this->pdo->query("SELECT ROW_COUNT() as affected");
            $result = $stmt->fetch();
            return $result['affected'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * Verifica si una tabla existe
     * @param string $tableName
     * @return bool
     */
    public function tableExists($tableName) {
        try {
            $result = $this->pdo->query("SHOW TABLES LIKE '{$tableName}'");
            return $result->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Verifica si una columna existe en una tabla
     * @param string $tableName
     * @param string $columnName
     * @return bool
     */
    public function columnExists($tableName, $columnName) {
        try {
            $result = $this->pdo->query("SHOW COLUMNS FROM {$tableName} LIKE '{$columnName}'");
            return $result->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Inicia una transacción
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * Confirma una transacción
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Revierte una transacción
     */
    public function rollback() {
        return $this->pdo->rollback();
    }

    /**
     * Cierra la conexión
     */
    public function close() {
        $this->pdo = null;
    }

    /**
     * Obtiene información de la última operación para debugging
     * @return array
     */
    public function getLastError() {
        return $this->pdo->errorInfo();
    }
}

// Función global para obtener una instancia de la base de datos
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new Database();
    }
    return $db;
}

// Función para sanitizar datos de entrada
function sanitize($data) {
    if (is_null($data)) {
        return null;
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Función para validar email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Función para generar token aleatorio
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Función para hashear contraseñas
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Función para verificar contraseñas
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Función para generar contraseña aleatoria
function generateRandomPassword($length = 10) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    $max = strlen($characters) - 1;
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, $max)];
    }
    
    return $password;
}

// Función para logging mejorado
function logError($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' - Context: ' . json_encode($context) : '';
    error_log("[$timestamp] $message$contextStr");
}

// Función para validar y limpiar arrays
function sanitizeArray($array) {
    if (!is_array($array)) {
        return [];
    }
    
    return array_map(function($item) {
        if (is_array($item)) {
            return sanitizeArray($item);
        }
        return sanitize($item);
    }, $array);
}

// Crear también conexión mysqli para compatibilidad con código existente
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Error de conexión mysqli: " . $conn->connect_error);
    }
    
    $conn->set_charset(DB_CHARSET);
    
} catch (Exception $e) {
    error_log("Error estableciendo conexión mysqli: " . $e->getMessage());
    die("Error de conexión a la base de datos.");
}
?>