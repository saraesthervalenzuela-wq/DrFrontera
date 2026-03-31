<?php
header('Content-Type: application/json');
ob_start();

require_once '../config/config.php';

if (!isLoggedIn()) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Sesión expirada.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$currentUser = getCurrentUser();
// Todos los profesionales tienen acceso
if (!in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit;
}

try {
    $db = getDB();
    
    $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
    if (!$medicoData) {
        throw new Exception("Perfil médico no completado.");
    }
    $medicoId = $medicoData['id'];

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        throw new Exception("Error de seguridad: Token CSRF inválido.");
    }

    $pacienteId = (int)($_POST['paciente_id'] ?? 0);
    if (!$pacienteId) {
        throw new Exception("ID de paciente no proporcionado.");
    }

    // Verificar que el paciente pertenezca al médico
    $checkPaciente = $db->selectOne("SELECT id FROM pacientes WHERE id = ? AND medico_id = ?", [$pacienteId, $medicoId]);
    if (!$checkPaciente) {
        throw new Exception("No tienes permiso para editar este paciente o no existe.");
    }

    $nombre = sanitize($_POST['nombre'] ?? '');
    $apellidos = sanitize($_POST['apellidos'] ?? '');
    $fecha_nac = sanitize($_POST['fecha_nacimiento'] ?? null);
    $edad = sanitize($_POST['edad'] ?? null);
    $sexo = sanitize($_POST['sexo'] ?? '');
    $curp = sanitize($_POST['curp'] ?? '');
    $telefono = sanitize($_POST['telefono'] ?? '');
    $correo = sanitize($_POST['correo'] ?? '');
    $direccion = sanitize($_POST['direccion'] ?? '');
    
    $emergencia_contacto = sanitize($_POST['emergencia_contacto'] ?? '');
    $emergencia_telefono = sanitize($_POST['emergencia_telefono'] ?? '');
    $emergencia_parentesco = sanitize($_POST['emergencia_parentesco'] ?? '');

    if (empty($nombre) || empty($apellidos) || empty($fecha_nac) || empty($sexo) || empty($telefono)) {
        throw new Exception("Por favor completa todos los campos requeridos.");
    }

    // Iniciar transacción
    $db->beginTransaction();

    $sqlPaciente = "UPDATE pacientes SET 
        nombre = ?, apellidos = ?, fecha_nacimiento = ?, edad = ?, sexo = ?, curp = ?, 
        telefono = ?, correo = ?, direccion = ?, emergencia_contacto = ?, 
        emergencia_telefono = ?, emergencia_parentesco = ? 
        WHERE id = ? AND medico_id = ?";
    
    $db->execute($sqlPaciente, [
        $nombre, $apellidos, $fecha_nac, $edad, $sexo, $curp, 
        $telefono, $correo, $direccion, $emergencia_contacto, 
        $emergencia_telefono, $emergencia_parentesco, $pacienteId, $medicoId
    ]);

    // --- ACTUALIZAR DATOS DEL ANIMAL SI ES VETERINARIO ---
    if ($currentUser['rol_id'] == ROLE_VETERINARIO) {
        $vet_nombre = sanitize($_POST['vet_animal_nombre'] ?? '');
        $vet_especie = sanitize($_POST['vet_especie'] ?? '');
        $vet_raza = sanitize($_POST['vet_raza'] ?? '');
        
        if (!empty($vet_nombre)) {
            // Verificar si ya existe registro en pacientes_veterinaria
            $animalExists = $db->selectOne("SELECT id FROM pacientes_veterinaria WHERE paciente_id = ?", [$pacienteId]);
            if ($animalExists) {
                $db->execute("UPDATE pacientes_veterinaria SET nombre_animal = ?, especie = ?, raza = ? WHERE paciente_id = ?", [
                    $vet_nombre, $vet_especie, $vet_raza, $pacienteId
                ]);
            } else {
                $db->execute("INSERT INTO pacientes_veterinaria (paciente_id, nombre_animal, especie, raza) VALUES (?, ?, ?, ?)", [
                    $pacienteId, $vet_nombre, $vet_especie, $vet_raza
                ]);
            }
        }
    }

    $ant_diabetes = isset($_POST['ant_diabetes']) ? 1 : 0;
    $ant_hipertension = isset($_POST['ant_hipertension']) ? 1 : 0;
    $alergias = sanitize($_POST['alergias'] ?? '');

    // Actualizar historial
    $sqlHistorial = "UPDATE historial_clinico SET 
        antecedentes_diabetes = ?, antecedentes_hipertension = ?, alergias = ? 
        WHERE paciente_id = ?";

    $db->execute($sqlHistorial, [
        $ant_diabetes, $ant_hipertension, $alergias, $pacienteId
    ]);

    $db->commit();
    ob_end_clean();

    echo json_encode([
        'success' => true,
        'message' => 'Paciente actualizado exitosamente.'
    ]);

} catch (Exception $e) {
    if (isset($db)) {
        try { $db->rollback(); } catch(Exception $ex) {}
    }
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
