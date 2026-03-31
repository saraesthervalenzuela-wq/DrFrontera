<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

$logFile = '/home/ubuntu/paginas_php/doctor_forntera/DoctorFrontera/logs/receta_debug.log';
if (!is_dir(dirname($logFile))) mkdir(dirname($logFile), 0777, true);

function debugLog($msg) {
    global $logFile;
    file_put_contents($logFile, date('[Y-m-d H:i:s] ') . $msg . PHP_EOL, FILE_APPEND);
}

debugLog("--- Nueva solicitud de guardado ---");
$currentUser = getCurrentUser();
debugLog("Usuario actual: " . ($currentUser ? json_encode($currentUser) : "No logueado"));

if (!$currentUser || ($currentUser['rol_id'] != ROLE_ADMIN && $currentUser['rol_id'] != ROLE_MEDICO && $currentUser['rol_id'] != ROLE_VETERINARIO)) {
    debugLog("ERROR: No autorizado. Rol: " . ($currentUser ? $currentUser['rol_id'] : "N/A"));
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$db = getDB();
debugLog("Conexión a BD obtenida.");

// Encontrar ID del médico
$medico_id = $currentUser['id']; // Por defecto usamos el ID de usuario
if ($currentUser['rol_id'] == ROLE_MEDICO || $currentUser['rol_id'] == ROLE_VETERINARIO) {
    try {
        $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
        if ($medicoData) {
            $medico_id = $medicoData['id'];
            debugLog("ID del médico encontrado: $medico_id");
        } else {
            debugLog("ADVERTENCIA: No se encontró registro en tabla medicos para usuario_id " . $currentUser['id']);
        }
    } catch (Exception $e) {
        debugLog("ERROR al buscar medico_id: " . $e->getMessage());
    }
}

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        debugLog("Método POST detectado.");
        // Obtener config
        $logo_base64 = $_POST['logo_base64'] ?? '';
        $firma_base64 = $_POST['firma_base64'] ?? '';
        $rx_base64 = $_POST['rx_base64'] ?? '';

        $removeLogoFlag = $_POST['removeLogoFlag'] ?? '0';
        debugLog("Flags: removeLogoFlag=$removeLogoFlag");
        
        if ($removeLogoFlag === '1') {
            $logo_base64 = '';
        }

        $query_config = "INSERT INTO medicos_recetas_config (medico_id, logo_base64, firma_base64, rx_base64)
                        VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        logo_base64 = IF(? = '1', '', IF(? != '', ?, logo_base64)),
                        firma_base64 = IF(? != '', ?, firma_base64),
                        rx_base64 = IF(? != '', ?, rx_base64)";
        $db->execute($query_config, [
            $medico_id, 
            $logo_base64, 
            $firma_base64, 
            $rx_base64,
            $removeLogoFlag, $logo_base64, $logo_base64,
            $firma_base64, $firma_base64,
            $rx_base64, $rx_base64
        ]);
        debugLog("Configuración de base64 actualizada.");

        // Procesar info de la receta
        $paciente_nombre = $_POST['paciente_nombre'] ?? '';
        $folio = $_POST['folio'] ?? '';
        $fecha = $_POST['fecha'] ?? date('Y-m-d');
        debugLog("Datos receta: Paciente=$paciente_nombre, Folio=$folio, Fecha=$fecha");
        
        // Convertir de dd/mm/YYYY a YYYY-mm-dd si es necesario
        if (strpos($fecha, '/') !== false) {
            $partes = explode('/', $fecha);
            if(count($partes) === 3) {
                $fecha = $partes[2] . '-' . $partes[1] . '-' . $partes[0];
                debugLog("Fecha convertida a: $fecha");
            }
        }

        $pdfPath = '';
        // Procesar PDF subido
        if (isset($_FILES['pdf'])) {
            debugLog("Archivo PDF detectado en $_FILES. Error code: " . $_FILES['pdf']['error']);
            if ($_FILES['pdf']['error'] == UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/recetas/';
                if (!is_dir($uploadDir)) {
                    debugLog("Creando directorio $uploadDir");
                    if (!mkdir($uploadDir, 0777, true)) {
                        debugLog("ERROR: No se pudo crear el directorio $uploadDir");
                        throw new Exception("No se pudo crear el directorio de subida.");
                    }
                }
                
                $fileName = 'receta_' . preg_replace('/[^A-Za-z0-9_\-]/', '', $folio) . '_' . time() . '.pdf';
                $destPath = $uploadDir . $fileName;
                debugLog("Moviendo PDF a $destPath");
                
                if (move_uploaded_file($_FILES['pdf']['tmp_name'], $destPath)) {
                    $pdfPath = 'uploads/recetas/' . $fileName;
                    debugLog("PDF guardado en $pdfPath");
                } else {
                    debugLog("ERROR al mover archivo de " . $_FILES['pdf']['tmp_name'] . " a $destPath");
                    throw new Exception("Error al mover el archivo PDF subido.");
                }
            } else {
                debugLog("ERROR en subida de PDF. Código: " . $_FILES['pdf']['error']);
                throw new Exception("Error en la subida del PDF: " . $_FILES['pdf']['error']);
            }
        } else {
            debugLog("AVISO: No se recibió ningún archivo PDF.");
        }

        // Insertamos historial de prescripcion
        if ($paciente_nombre && $folio) {
            debugLog("Insertando registro en medicos_recetas...");
            $query_insert = "INSERT INTO medicos_recetas (medico_id, paciente_nombre, folio, fecha, pdf_path) VALUES (?, ?, ?, ?, ?)";
            $id = $db->execute($query_insert, [$medico_id, $paciente_nombre, $folio, $fecha, $pdfPath]);
            
            if ($id) {
                debugLog("EXITO: Receta insertada con ID $id");
                echo json_encode(['success' => true, 'id' => $id, 'message' => 'Receta guardada correctamente']);
            } else {
                debugLog("ERROR: execute() retornó vacío para el INSERT.");
                echo json_encode(['success' => false, 'error' => 'No se pudo insertar la receta en la base de datos']);
            }
            exit;
        }

        debugLog("ERROR: Faltan datos obligatorios.");
        echo json_encode(['success' => false, 'error' => 'Faltan datos obligatorios para la receta (Paciente o Folio)']);
        exit;
    } else {
        debugLog("Aviso: Solicitud no es POST.");
    }
} catch (Exception $e) {
    debugLog("EXCEPCIÓN: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}


