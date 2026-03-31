<?php
header('Content-Type: application/json');
ob_start();

require_once '../config/config.php';

if (!isLoggedIn()) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Sesión expirada. Por favor vuelva a iniciar sesión.']);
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
    
    // Log de inicio para depuración
    error_log("AJAX Guardar Paciente - Iniciando proceso para usuario: " . ($currentUser['email'] ?? 'N/A'));
    
    $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
    if (!$medicoData) {
        error_log("AJAX Guardar Paciente ERROR - Perfil médico no encontrado para usuario ID: " . $currentUser['id']);
        throw new Exception("Perfil médico no completado.");
    }
    $medicoId = $medicoData['id'];

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        error_log("AJAX Guardar Paciente ERROR - Token CSRF inválido");
        throw new Exception("Error de seguridad: Token CSRF inválido.");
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
    $ciudad_estado = sanitize($_POST['ciudad_estado'] ?? '');
    $codigo_postal = sanitize($_POST['codigo_postal'] ?? '');
    
    $emergencia_contacto = sanitize($_POST['emergencia_contacto'] ?? '');
    $emergencia_telefono = sanitize($_POST['emergencia_telefono'] ?? '');
    $emergencia_parentesco = sanitize($_POST['emergencia_parentesco'] ?? '');

    if (empty($nombre) || empty($apellidos) || empty($fecha_nac) || empty($sexo) || empty($telefono)) {
        throw new Exception("Por favor completa todos los campos requeridos con asterisco (*).");
    }

    $year = date('Y');
    $rand = strtoupper(substr(uniqid(), -5));
    $uid = "P-{$year}-{$rand}";

    // Iniciar transacción
    $db->beginTransaction();
    error_log("AJAX Guardar Paciente - Transacción iniciada");

    $sqlPaciente = "INSERT INTO pacientes 
        (medico_id, uid, nombre, apellidos, fecha_nacimiento, edad, sexo, curp, telefono, correo, direccion, ciudad_estado, codigo_postal, emergencia_contacto, emergencia_telefono, emergencia_parentesco) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $pacienteId = $db->execute($sqlPaciente, [
        $medicoId, $uid, $nombre, $apellidos, $fecha_nac, $edad, $sexo, $curp, 
        $telefono, $correo, $direccion, $ciudad_estado, $codigo_postal, 
        $emergencia_contacto, $emergencia_telefono, $emergencia_parentesco
    ]);

    // Verificar que el ID sea mayor a 0
    if (!$pacienteId || $pacienteId <= 0) {
        $checkPaciente = $db->selectOne("SELECT id FROM pacientes WHERE uid = ?", [$uid]);
        if ($checkPaciente) {
            $pacienteId = $checkPaciente['id'];
        } else {
            error_log("AJAX Guardar Paciente ERROR - No se pudo obtener un ID válido para el paciente. UID: " . $uid);
            throw new Exception("Hubo un error al generar el registro del paciente.");
        }
    }

    // --- GUARDAR DATOS DEL ANIMAL SI ES VETERINARIO ---
    if ($currentUser['rol_id'] == ROLE_VETERINARIO) {
        $vet_nombre = sanitize($_POST['vet_animal_nombre'] ?? '');
        $vet_especie = sanitize($_POST['vet_especie'] ?? '');
        $vet_raza = sanitize($_POST['vet_raza'] ?? '');
        
        if (!empty($vet_nombre)) {
            $db->execute("INSERT INTO pacientes_veterinaria (paciente_id, nombre_animal, especie, raza) VALUES (?, ?, ?, ?)", [
                $pacienteId, $vet_nombre, $vet_especie, $vet_raza
            ]);
        }
    }

    error_log("AJAX Guardar Paciente - Paciente guardado exitosamente con ID: " . $pacienteId);

    $ant_diabetes = isset($_POST['ant_diabetes']) ? 1 : 0;
    $ant_hipertension = isset($_POST['ant_hipertension']) ? 1 : 0;
    $ant_cancer = isset($_POST['ant_cancer']) ? 1 : 0;
    $ant_corazon = isset($_POST['ant_corazon']) ? 1 : 0;
    
    $enfermedades = sanitize($_POST['enfermedades_cronicas'] ?? '');
    $alergias = sanitize($_POST['alergias'] ?? '');
    $medicamentos = sanitize($_POST['medicamentos_actuales'] ?? '');
    $cirugias = sanitize($_POST['cirugias_previas'] ?? '');
    $hospitalizaciones = sanitize($_POST['hospitalizaciones_previas'] ?? '');
    
    $peso = sanitize($_POST['peso'] ?? '');
    $estatura = sanitize($_POST['estatura'] ?? '');
    $presion = sanitize($_POST['presion_arterial'] ?? '');
    $freq_cardiaca = sanitize($_POST['frecuencia_cardiaca'] ?? '');
    $temperatura = sanitize($_POST['temperatura'] ?? '');
    $tipo_sangre = sanitize($_POST['tipo_sangre'] ?? '');
    
    $motivo = sanitize($_POST['motivo_consulta'] ?? '');
    $notas = sanitize($_POST['notas_doctor'] ?? '');

    $sqlHistorial = "INSERT INTO historial_clinico 
        (paciente_id, enfermedades_cronicas, alergias, cirugias_previas, medicamentos_actuales, hospitalizaciones_previas, antecedentes_diabetes, antecedentes_hipertension, antecedentes_cancer, antecedentes_corazon, peso, estatura, presion_arterial, frecuencia_cardiaca, temperatura, tipo_sangre, motivo_consulta, notas_doctor) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $db->execute($sqlHistorial, [
        $pacienteId,
        $enfermedades, $alergias, $cirugias, $medicamentos, $hospitalizaciones,
        $ant_diabetes, $ant_hipertension, $ant_cancer, $ant_corazon,
        $peso, $estatura, $presion, $freq_cardiaca, $temperatura, $tipo_sangre,
        $motivo, $notas
    ]);

    $db->commit();
    error_log("AJAX Guardar Paciente - Transacción completada con éxito");
    
    ob_end_clean();

    echo json_encode([
        'success' => true,
        'message' => 'Paciente registrado exitosamente. Se ha creado su historial médico.',
        'paciente_id' => $pacienteId
    ]);

} catch (Exception $e) {
    if (isset($db)) {
        try {
            $db->rollback();
        } catch(Exception $ex) {}
    }
    error_log("AJAX Guardar Paciente EXCEPTION: " . $e->getMessage());
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
