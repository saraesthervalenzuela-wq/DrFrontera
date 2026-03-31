<?php
require_once 'config/config.php';
$db = getDB();

$queries = [
    // ODONTOLOGÍA
    "CREATE TABLE IF NOT EXISTS paciente_consultas_odontologia (
        id INT AUTO_INCREMENT PRIMARY KEY,
        consulta_id INT NOT NULL,
        odontograma TEXT,
        indice_placa VARCHAR(255),
        indice_gingival VARCHAR(255),
        sangrado VARCHAR(255),
        profundidad_sondaje VARCHAR(255),
        movilidad_dental VARCHAR(255),
        recesion_gingival VARCHAR(255),
        perdida_osea VARCHAR(255),
        tipo_mordida VARCHAR(255),
        maloclusiones TEXT,
        bruxismo TINYINT(1) DEFAULT 0,
        radiografias_periapicales TEXT,
        radiografias_panoramica TEXT,
        radiografias_bitewing TEXT,
        habito_bruxismo TINYINT(1) DEFAULT 0,
        habito_onicofagia TINYINT(1) DEFAULT 0,
        habito_respiracion_bucal TINYINT(1) DEFAULT 0,
        plan_tratamiento TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consulta_id) REFERENCES paciente_consultas(id) ON DELETE CASCADE
    )",

    // PSICOLOGÍA
    "CREATE TABLE IF NOT EXISTS paciente_consultas_psicologia (
        id INT AUTO_INCREMENT PRIMARY KEY,
        consulta_id INT NOT NULL,
        motivo_detallado TEXT,
        historia_problema_inicio TEXT,
        historia_problema_frecuencia TEXT,
        historia_problema_intensidad TEXT,
        historia_problema_detonantes TEXT,
        historia_personal_desarrollo TEXT,
        historia_personal_familia TEXT,
        historia_personal_educacion TEXT,
        historia_personal_trabajo TEXT,
        evaluacion_estado_animo TEXT,
        evaluacion_pensamientos TEXT,
        evaluacion_conductas TEXT,
        riesgo_suicida TEXT,
        riesgo_autolesiones TEXT,
        riesgo_conductas TEXT,
        pruebas_proyectivas TEXT,
        pruebas_inventarios TEXT,
        pruebas_escalas TEXT,
        diagnostico_psicologico TEXT,
        terapia_tipo TEXT,
        terapia_objetivos TEXT,
        terapia_frecuencia TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consulta_id) REFERENCES paciente_consultas(id) ON DELETE CASCADE
    )",

    // NUTRICIÓN
    "CREATE TABLE IF NOT EXISTS paciente_consultas_nutricion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        consulta_id INT NOT NULL,
        antropometria_imc VARCHAR(20),
        antropometria_cintura VARCHAR(20),
        antropometria_grasa VARCHAR(20),
        evaluacion_dietetica_24h TEXT,
        evaluacion_dietetica_frecuencia TEXT,
        evaluacion_dietetica_habitos TEXT,
        historia_alimentaria_comidas TEXT,
        historia_alimentaria_preferencias TEXT,
        historia_alimentaria_alergias TEXT,
        actividad_fisica_tipo TEXT,
        actividad_fisica_frecuencia TEXT,
        actividad_fisica_intensidad TEXT,
        bioquimica_glucosa VARCHAR(50),
        bioquimica_colesterol VARCHAR(50),
        bioquimica_trigliceridos VARCHAR(50),
        bioquimica_otros TEXT,
        diagnostico_nutricional TEXT,
        plan_alimentacion TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consulta_id) REFERENCES paciente_consultas(id) ON DELETE CASCADE
    )",

    // VETERINARIA
    "CREATE TABLE IF NOT EXISTS pacientes_veterinaria (
        id INT AUTO_INCREMENT PRIMARY KEY,
        paciente_id INT NOT NULL,
        especie VARCHAR(100),
        raza VARCHAR(100),
        nombre_animal VARCHAR(100),
        propietario_nombre VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (paciente_id) REFERENCES pacientes(id) ON DELETE CASCADE
    )",

    "CREATE TABLE IF NOT EXISTS paciente_consultas_veterinaria (
        id INT AUTO_INCREMENT PRIMARY KEY,
        consulta_id INT NOT NULL,
        vacunacion TEXT,
        desparasitacion TEXT,
        alimentacion TEXT,
        ambiente_tipo VARCHAR(100),
        ambiente_contacto_otros TEXT,
        comportamiento_cambios TEXT,
        comportamiento_actividad TEXT,
        examen_fisico_temp VARCHAR(20),
        examen_fisico_fc VARCHAR(20),
        examen_fisico_fr VARCHAR(20),
        estudios_rayosx TEXT,
        estudios_ultrasonido TEXT,
        estudios_laboratorio TEXT,
        plan_tratamiento TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consulta_id) REFERENCES paciente_consultas(id) ON DELETE CASCADE
    )"
];

foreach ($queries as $sql) {
    try {
        $db->execute($sql);
        echo "Query executed successfully.\n";
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
