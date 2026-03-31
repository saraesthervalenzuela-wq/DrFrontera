<?php
require_once '../config/config.php';
require_once '../config/functions.php';

$db = getDB();
$slug = $_GET['slug'] ?? '';

if ($slug) {
    // Obtener medico_id
    $medico = $db->selectOne(
        "SELECT mp.medico_id FROM medicos_perfiles mp WHERE mp.slug = ?",
        [$slug]
    );
    
    if ($medico) {
        echo "<h3>Medico ID: " . $medico['medico_id'] . "</h3>";
        
        // Horarios
        $horarios = $db->select(
            "SELECT * FROM medicos_horarios WHERE medico_id = ?",
            [$medico['medico_id']]
        );
        
        echo "<h4>Horarios encontrados: " . count($horarios) . "</h4>";
        echo "<pre>";
        print_r($horarios);
        echo "</pre>";
    }
}