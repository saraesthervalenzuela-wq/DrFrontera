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

try {
    $db = getDB();
    $currentUser = getCurrentUser();
    
    // El ID del médico ya debería estar en la sesión o recuperarse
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

    $fecha = sanitize($_POST['fecha'] ?? date('Y-m-d'));
    $motivo = sanitize($_POST['motivo_consulta'] ?? '');
    $diagnostico = sanitize($_POST['diagnostico'] ?? '');
    $tratamiento = sanitize($_POST['tratamiento'] ?? '');
    $notas = sanitize($_POST['notas'] ?? '');
    
    $peso = sanitize($_POST['peso'] ?? '');
    $estatura = sanitize($_POST['estatura'] ?? '');
    $presion = sanitize($_POST['presion_arterial'] ?? '');
    $freq_cardiaca = sanitize($_POST['frecuencia_cardiaca'] ?? '');
    $temperatura = sanitize($_POST['temperatura'] ?? '');

    if (empty($motivo)) {
        throw new Exception("El motivo de consulta es obligatorio.");
    }

    $sql = "INSERT INTO paciente_consultas 
        (paciente_id, medico_id, fecha, motivo, diagnostico, tratamiento, notas, peso, estatura, presion_arterial, frecuencia_cardiaca, temperatura) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $consultaId = $db->execute($sql, [
        $pacienteId, $medicoId, $fecha, $motivo, $diagnostico, $tratamiento, $notas, 
        $peso, $estatura, $presion, $freq_cardiaca, $temperatura
    ]);

    if (!$consultaId) {
        throw new Exception("Hubo un error al guardar el registro de la consulta.");
    }

    // --- GUARDAR EXTRAS SEGÚN EL ROL DEL MÉDICO ---
    $rol_id = $currentUser['rol_id'];

    if ($rol_id == ROLE_DENTISTA) {
        $db->execute("INSERT INTO paciente_consultas_odontologia 
            (consulta_id, odontograma, indice_placa, indice_gingival, sangrado, profundidad_sondaje, movilidad_dental, recesion_gingival, perdida_osea, tipo_mordida, maloclusiones, bruxismo, radiografias_periapicales, radiografias_panoramica, radiografias_bitewing, habito_bruxismo, habito_onicofagia, habito_respiracion_bucal, plan_tratamiento) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
            $consultaId, 
            $_POST['odon_odontograma'] ?? '', 
            $_POST['odon_indice_placa'] ?? '',
            $_POST['odon_indice_gingival'] ?? '',
            $_POST['odon_sangrado'] ?? '',
            $_POST['odon_profundidad'] ?? '',
            $_POST['odon_movilidad'] ?? '',
            $_POST['odon_recesion'] ?? '',
            $_POST['odon_perdida_osea'] ?? '',
            $_POST['odon_tipo_mordida'] ?? '',
            $_POST['odon_maloclusiones'] ?? '',
            isset($_POST['odon_bruxismo']) ? 1 : 0,
            $_POST['odon_rad_periapicales'] ?? '',
            $_POST['odon_rad_panoramica'] ?? '',
            $_POST['odon_rad_bitewing'] ?? '',
            isset($_POST['odon_hab_bruxismo']) ? 1 : 0,
            isset($_POST['odon_hab_onicofagia']) ? 1 : 0,
            isset($_POST['odon_hab_respiracion']) ? 1 : 0,
            $_POST['odon_plan'] ?? ''
        ]);
    } else if ($rol_id == ROLE_PSICOLOGO) {
        $db->execute("INSERT INTO paciente_consultas_psicologia 
            (consulta_id, motivo_detallado, historia_problema_inicio, historia_problema_frecuencia, historia_problema_intensidad, historia_problema_detonantes, historia_personal_desarrollo, historia_personal_familia, historia_personal_educacion, historia_personal_trabajo, evaluacion_estado_animo, evaluacion_pensamientos, evaluacion_conductas, riesgo_suicida, riesgo_autolesiones, riesgo_conductas, pruebas_proyectivas, pruebas_inventarios, pruebas_escalas, diagnostico_psicologico, terapia_tipo, terapia_objetivos, terapia_frecuencia) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
            $consultaId,
            $_POST['psico_motivo_detallado'] ?? '',
            $_POST['psico_problema_inicio'] ?? '',
            $_POST['psico_problema_frecuencia'] ?? '',
            $_POST['psico_problema_intensidad'] ?? '',
            $_POST['psico_problema_detonantes'] ?? '',
            $_POST['psico_personal_desarrollo'] ?? '',
            $_POST['psico_personal_familia'] ?? '',
            $_POST['psico_personal_educacion'] ?? '',
            $_POST['psico_personal_trabajo'] ?? '',
            $_POST['psico_emocional_animo'] ?? '',
            $_POST['psico_emocional_pensamientos'] ?? '',
            $_POST['psico_emocional_conductas'] ?? '',
            $_POST['psico_riesgo_suicida'] ?? '',
            $_POST['psico_riesgo_autolesiones'] ?? '',
            $_POST['psico_riesgo_conductas'] ?? '',
            $_POST['psico_pruebas_proyectivos'] ?? '',
            $_POST['psico_pruebas_inventarios'] ?? '',
            $_POST['psico_pruebas_escalas'] ?? '',
            $_POST['psico_diagnostico'] ?? '',
            $_POST['psico_terapia_tipo'] ?? '',
            $_POST['psico_terapia_objetivos'] ?? '',
            $_POST['psico_terapia_frecuencia'] ?? ''
        ]);
    } else if ($rol_id == ROLE_NUTRIOLOGO) {
        $db->execute("INSERT INTO paciente_consultas_nutricion 
            (consulta_id, antropometria_imc, antropometria_cintura, antropometria_grasa, evaluacion_dietetica_24h, evaluacion_dietetica_frecuencia, evaluacion_dietetica_habitos, historia_alimentaria_comidas, historia_alimentaria_preferencias, historia_alimentaria_alergias, actividad_fisica_tipo, actividad_fisica_frecuencia, actividad_fisica_intensidad, bioquimica_glucosa, bioquimica_colesterol, bioquimica_trigliceridos, bioquimica_otros, diagnostico_nutricional, plan_alimentacion) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
            $consultaId,
            $_POST['nutri_imc'] ?? '',
            $_POST['nutri_cintura'] ?? '',
            $_POST['nutri_grasa'] ?? '',
            $_POST['nutri_diet_24h'] ?? '',
            $_POST['nutri_diet_frecuencia'] ?? '',
            $_POST['nutri_diet_habitos'] ?? '',
            $_POST['nutri_hist_comidas'] ?? '',
            $_POST['nutri_hist_preferencias'] ?? '',
            $_POST['nutri_hist_alergias'] ?? '',
            $_POST['nutri_act_tipo'] ?? '',
            $_POST['nutri_act_frecuencia'] ?? '',
            $_POST['nutri_act_intensidad'] ?? '',
            $_POST['nutri_bio_glucosa'] ?? '',
            $_POST['nutri_bio_colesterol'] ?? '',
            $_POST['nutri_bio_trigliceridos'] ?? '',
            $_POST['nutri_bio_otros'] ?? '',
            $_POST['nutri_diagnostico'] ?? '',
            $_POST['nutri_plan'] ?? ''
        ]);
    } else if ($rol_id == ROLE_VETERINARIO) {
        $db->execute("INSERT INTO paciente_consultas_veterinaria 
            (consulta_id, vacunacion, desparasitacion, alimentacion, ambiente_tipo, ambiente_contacto_otros, comportamiento_cambios, comportamiento_actividad, examen_fisico_temp, examen_fisico_fc, examen_fisico_fr, estudios_rayosx, estudios_ultrasonido, estudios_laboratorio, plan_tratamiento) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
            $consultaId,
            $_POST['vet_vacunacion'] ?? '',
            $_POST['vet_desparasitacion'] ?? '',
            $_POST['vet_alimentacion'] ?? '',
            $_POST['vet_ambiente_tipo'] ?? '',
            $_POST['vet_ambiente_contacto'] ?? '',
            $_POST['vet_comportamiento_cambios'] ?? '',
            $_POST['vet_comportamiento_actividad'] ?? '',
            $_POST['vet_examen_temp'] ?? '',
            $_POST['vet_examen_fc'] ?? '',
            $_POST['vet_examen_fr'] ?? '',
            $_POST['vet_estudios_rayosx'] ?? '',
            $_POST['vet_estudios_ultrasonido'] ?? '',
            $_POST['vet_estudios_laboratorio'] ?? '',
            $_POST['vet_plan'] ?? ''
        ]);
    }

    ob_end_clean();
    echo json_encode([
        'success' => true, 
        'message' => 'Consulta registrada correctamente.',
        'id' => $consultaId
    ]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
