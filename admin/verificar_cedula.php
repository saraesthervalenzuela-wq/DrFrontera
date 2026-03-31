<?php
/**
 * Sistema de Verificación de Cédulas Profesionales
 * Verifica cédulas contra el Registro Nacional de Profesionistas de la SEP
 */

require_once '../config/config.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

// Solo permitir solicitudes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Verificar que el usuario sea administrador
requireAdmin();

// Obtener datos del POST
$cedula = sanitize($_POST['cedula'] ?? '');
$nombre = sanitize($_POST['nombre'] ?? '');
$apellido = sanitize($_POST['apellido'] ?? '');

if (empty($cedula)) {
    echo json_encode(['success' => false, 'message' => 'Cédula requerida']);
    exit;
}

/**
 * Función para verificar cédula profesional con la API de la SEP
 */
function verificarCedulaSEP($cedula, $nombreCompleto = '') {
    // URL del servicio de verificación de la SEP
    $url = "https://www.cedulaprofesional.sep.gob.mx/cedula/buscador/resultadoBusquedaQuery.action";

    // Preparar datos para la búsqueda
    $postData = [
        'json' => json_encode([
            'maxResult' => '1000',
            'nombre' => '',
            'paterno' => '',
            'materno' => '',
            'idCedula' => $cedula
        ])
    ];

    // Inicializar cURL con configuración mejorada
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15); // Reducido a 15 segundos
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // Timeout de conexión
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Accept: application/json, text/javascript, */*; q=0.01',
        'Accept-Language: es-MX,es;q=0.9',
        'X-Requested-With: XMLHttpRequest'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        // El servicio de la SEP no está disponible
        return [
            'success' => true,
            'verificado' => 'pendiente',
            'servicio_disponible' => false,
            'message' => 'El servicio de la SEP no está disponible temporalmente. Puedes verificar la cédula manualmente.',
            'alternativa' => 'Verifica la cédula manualmente en: https://www.cedulaprofesional.sep.gob.mx/cedula/presidencia/indexAvanzada.action',
            'fuente' => 'SEP API',
            'error_tecnico' => $error
        ];
    }

    if ($httpCode !== 200) {
        return [
            'success' => true,
            'verificado' => 'pendiente',
            'servicio_disponible' => false,
            'message' => 'El servicio de verificación de la SEP no está disponible en este momento.',
            'alternativa' => 'Verifica la cédula manualmente en: https://www.cedulaprofesional.sep.gob.mx/cedula/presidencia/indexAvanzada.action',
            'fuente' => 'SEP API'
        ];
    }

    // Decodificar respuesta JSON
    $data = json_decode($response, true);

    if (!$data || !isset($data['items'])) {
        return [
            'success' => false,
            'verificado' => false,
            'message' => 'No se pudo verificar la cédula. Formato de respuesta inválido.',
            'fuente' => 'SEP API'
        ];
    }

    // Verificar si se encontraron resultados
    if (empty($data['items'])) {
        return [
            'success' => true,
            'verificado' => false,
            'message' => 'Cédula no encontrada en el registro de la SEP',
            'fuente' => 'SEP API',
            'datos' => null
        ];
    }

    // Obtener el primer resultado (debería ser único por cédula)
    $profesionista = $data['items'][0];

    $resultado = [
        'success' => true,
        'verificado' => true,
        'message' => 'Cédula verificada correctamente',
        'fuente' => 'SEP - Registro Nacional de Profesionistas',
        'datos' => [
            'cedula' => $profesionista['idCedula'] ?? '',
            'nombre' => trim(($profesionista['nombre'] ?? '') . ' ' . ($profesionista['paterno'] ?? '') . ' ' . ($profesionista['materno'] ?? '')),
            'nombre_profesionista' => $profesionista['nombre'] ?? '',
            'apellido_paterno' => $profesionista['paterno'] ?? '',
            'apellido_materno' => $profesionista['materno'] ?? '',
            'titulo' => $profesionista['titulo'] ?? '',
            'institucion' => $profesionista['institucionEducativa'] ?? '',
            'fecha_expedicion' => $profesionista['fechaExpedicion'] ?? '',
            'tipo_registro' => $profesionista['tipoRegistro'] ?? ''
        ]
    ];

    // Verificar coincidencia de nombre si se proporcionó
    if (!empty($nombreCompleto)) {
        $nombreCedula = strtolower(trim($resultado['datos']['nombre']));
        $nombreProporcionado = strtolower(trim($nombreCompleto));

        // Calcular similitud de nombres
        similar_text($nombreCedula, $nombreProporcionado, $porcentaje);

        if ($porcentaje < 60) {
            $resultado['advertencia'] = 'El nombre en la cédula no coincide exactamente con el nombre proporcionado';
            $resultado['coincidencia'] = round($porcentaje, 2) . '%';
            $resultado['nombre_esperado'] = $nombreCompleto;
            $resultado['nombre_encontrado'] = $resultado['datos']['nombre'];
        } else {
            $resultado['coincidencia'] = round($porcentaje, 2) . '%';
        }
    }

    return $resultado;
}

/**
 * Función alternativa: Verificar formato de cédula
 */
function validarFormatoCedula($cedula) {
    // Limpiar cédula (solo números)
    $cedulaLimpia = preg_replace('/[^0-9]/', '', $cedula);

    // Validaciones básicas
    if (strlen($cedulaLimpia) < 7 || strlen($cedulaLimpia) > 8) {
        return [
            'valido' => false,
            'message' => 'La cédula debe tener 7 u 8 dígitos'
        ];
    }

    if (!ctype_digit($cedulaLimpia)) {
        return [
            'valido' => false,
            'message' => 'La cédula solo debe contener números'
        ];
    }

    return [
        'valido' => true,
        'cedula_limpia' => $cedulaLimpia,
        'message' => 'Formato válido'
    ];
}

// Validar formato primero
$validacionFormato = validarFormatoCedula($cedula);

if (!$validacionFormato['valido']) {
    echo json_encode([
        'success' => false,
        'verificado' => false,
        'message' => $validacionFormato['message']
    ]);
    exit;
}

// Preparar nombre completo para verificación
$nombreCompleto = trim($nombre . ' ' . $apellido);

// Intentar verificar con la SEP
$resultado = verificarCedulaSEP($validacionFormato['cedula_limpia'], $nombreCompleto);

// Si la verificación fue exitosa (cédula encontrada), guardar el resultado en la base de datos
if ($resultado['success'] && $resultado['verificado'] === true) {
    try {
        $db = getDB();

        // Buscar si ya existe un registro de verificación para esta cédula
        $verificacionExistente = $db->selectOne(
            "SELECT id FROM cedulas_verificadas WHERE cedula = ?",
            [$validacionFormato['cedula_limpia']]
        );

        if (!$verificacionExistente) {
            // Insertar nuevo registro de verificación
            $db->execute(
                "INSERT INTO cedulas_verificadas
                (cedula, nombre_sep, titulo, institucion, fecha_expedicion, fecha_verificacion, verificado_por)
                VALUES (?, ?, ?, ?, ?, NOW(), ?)",
                [
                    $validacionFormato['cedula_limpia'],
                    $resultado['datos']['nombre'],
                    $resultado['datos']['titulo'],
                    $resultado['datos']['institucion'],
                    $resultado['datos']['fecha_expedicion'],
                    $_SESSION['user_id'] ?? null
                ]
            );
        }
    } catch (Exception $e) {
        // Si no existe la tabla, no es crítico, continuar
        error_log("Error al guardar verificación de cédula: " . $e->getMessage());
    }
}

echo json_encode($resultado);
