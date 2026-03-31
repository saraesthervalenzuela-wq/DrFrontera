<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Médicos - Doctor Frontera</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .content {
            padding: 40px;
        }

        .alert {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.1em;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 5px solid #ffc107;
        }

        .section-title {
            font-size: 1.8em;
            color: #333;
            margin: 40px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.95em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.95em;
        }

        tbody tr {
            transition: all 0.3s ease;
        }

        tbody tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
            min-width: 80px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }

        .badge-verified-yes {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .badge-verified-no {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }

        .badge-featured-yes {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #000;
        }

        .badge-featured-no {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
        }

        .url-list {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .url-item {
            background: white;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        .url-item:last-child {
            margin-bottom: 0;
        }

        .url-item strong {
            color: #667eea;
            display: block;
            margin-bottom: 8px;
            font-size: 1.1em;
        }

        .url-item a {
            color: #495057;
            text-decoration: none;
            word-break: break-all;
            font-family: 'Courier New', monospace;
            background: #e9ecef;
            padding: 8px 12px;
            border-radius: 6px;
            display: inline-block;
            margin-top: 5px;
            transition: all 0.3s ease;
        }

        .url-item a:hover {
            background: #667eea;
            color: white;
            transform: translateX(5px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .stat-number {
            font-size: 3em;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .footer-note {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            margin-top: 40px;
            border-top: 3px solid #667eea;
            border-radius: 0 0 20px 20px;
            color: #6c757d;
            font-style: italic;
        }

        .id-badge {
            background: #667eea;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 700;
        }

        .filters-container {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .filters-title {
            font-size: 1.3em;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-label {
            font-weight: 600;
            color: #495057;
            font-size: 0.9em;
        }

        .filter-input,
        .filter-select {
            padding: 12px 15px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
            background: white;
        }

        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1em;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏥 Sistema de Verificación de Médicos</h1>
            <p>Doctor Frontera - Panel de Control</p>
        </div>
        <div class="content">
<?php
require_once '../config/config.php';
require_once '../config/functions.php';

try {
    $db = getDB();

    // Obtener parámetros de filtro
    $filtroVerificado = isset($_GET['verificado']) ? $_GET['verificado'] : '';
    $filtroDestacado = isset($_GET['destacado']) ? $_GET['destacado'] : '';
    $filtroBusqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';

    // Construir consulta con filtros
    $whereConditions = ["u.rol_id = 2"];
    $params = [];

    if ($filtroVerificado !== '') {
        $whereConditions[] = "COALESCE(mp.verificado, 0) = ?";
        $params[] = (int)$filtroVerificado;
    }

    if ($filtroDestacado !== '') {
        $whereConditions[] = "COALESCE(mp.mostrar_en_inicio, 0) = ?";
        $params[] = (int)$filtroDestacado;
    }

    if ($filtroBusqueda !== '') {
        $whereConditions[] = "(u.nombre LIKE ? OR u.email LIKE ?)";
        $searchTerm = "%{$filtroBusqueda}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $whereClause = implode(" AND ", $whereConditions);

    // Verificar médicos con filtros
    $medicos = $db->select(
        "SELECT m.id, m.usuario_id, u.nombre, u.email, u.rol_id,
                COALESCE(mp.verificado, 0) as verificado,
                COALESCE(mp.mostrar_en_inicio, 0) as destacado
         FROM medicos m
         INNER JOIN usuarios u ON m.usuario_id = u.id
         LEFT JOIN medicos_perfiles mp ON m.id = mp.medico_id
         WHERE {$whereClause}
         ORDER BY u.nombre",
        $params
    );

    // Mostrar formulario de filtros
    ?>
    <div class="filters-container">
        <div class="filters-title">
            <span>🔍</span>
            <span>Filtros de Búsqueda</span>
        </div>
        <form method="GET" action="">
            <div class="filters-grid">
                <div class="filter-group">
                    <label class="filter-label">Buscar por Nombre o Email</label>
                    <input type="text" name="busqueda" class="filter-input"
                           placeholder="Ingresa nombre o email..."
                           value="<?php echo htmlspecialchars($filtroBusqueda); ?>">
                </div>
                <div class="filter-group">
                    <label class="filter-label">Estado de Verificación</label>
                    <select name="verificado" class="filter-select">
                        <option value="">Todos</option>
                        <option value="1" <?php echo $filtroVerificado === '1' ? 'selected' : ''; ?>>✓ Verificados</option>
                        <option value="0" <?php echo $filtroVerificado === '0' ? 'selected' : ''; ?>>✗ No Verificados</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-label">Médicos Destacados</label>
                    <select name="destacado" class="filter-select">
                        <option value="">Todos</option>
                        <option value="1" <?php echo $filtroDestacado === '1' ? 'selected' : ''; ?>>⭐ Destacados</option>
                        <option value="0" <?php echo $filtroDestacado === '0' ? 'selected' : ''; ?>>No Destacados</option>
                    </select>
                </div>
            </div>
            <div class="filter-buttons">
                <button type="submit" class="btn btn-primary">
                    <span>🔍</span>
                    <span>Aplicar Filtros</span>
                </button>
                <a href="?" class="btn btn-secondary">
                    <span>🔄</span>
                    <span>Limpiar Filtros</span>
                </a>
            </div>
        </form>
    </div>
    <?php

    // Verificar si hay filtros activos
    $hayFiltrosActivos = $filtroVerificado !== '' || $filtroDestacado !== '' || $filtroBusqueda !== '';

    if (empty($medicos)) {
        if ($hayFiltrosActivos) {
            echo "<div class='alert alert-warning'>";
            echo "<span style='font-size: 2em;'>🔍</span>";
            echo "<span>No se encontraron médicos que coincidan con los filtros aplicados. Intenta modificar los criterios de búsqueda.</span>";
            echo "</div>";
        } else {
            echo "<div class='alert alert-error'>";
            echo "<span style='font-size: 2em;'>❌</span>";
            echo "<span>No se encontraron médicos en el sistema</span>";
            echo "</div>";
        }

        // Verificar usuarios con rol médico
        $usuarios_medicos = $db->select("SELECT id, nombre, email FROM usuarios WHERE rol_id = 2", []);

        if (empty($usuarios_medicos)) {
            echo "<div class='alert alert-warning'>";
            echo "<span style='font-size: 2em;'>⚠️</span>";
            echo "<span>No hay usuarios con rol de médico (rol_id = 2)</span>";
            echo "</div>";
        } else {
            echo "<h3 class='section-title'><span>👥</span> Usuarios con rol médico sin perfil</h3>";
            echo "<div class='table-container'>";
            echo "<table>";
            echo "<thead><tr><th>ID Usuario</th><th>Nombre</th><th>Email</th></tr></thead>";
            echo "<tbody>";
            foreach ($usuarios_medicos as $user) {
                echo "<tr>";
                echo "<td><span class='id-badge'>{$user['id']}</span></td>";
                echo "<td>{$user['nombre']}</td>";
                echo "<td>{$user['email']}</td>";
                echo "</tr>";
            }
            echo "</tbody></table></div>";
            echo "<div class='alert alert-warning'>";
            echo "<span style='font-size: 1.5em;'>📝</span>";
            echo "<span><strong>Nota:</strong> Estos usuarios necesitan un registro en la tabla 'medicos'</span>";
            echo "</div>";
        }
    } else {
        // Mostrar indicador de filtros activos
        if ($hayFiltrosActivos) {
            $filtrosTexto = [];
            if ($filtroBusqueda !== '') {
                $filtrosTexto[] = "Búsqueda: '" . htmlspecialchars($filtroBusqueda) . "'";
            }
            if ($filtroVerificado !== '') {
                $filtrosTexto[] = ($filtroVerificado === '1' ? 'Verificados' : 'No Verificados');
            }
            if ($filtroDestacado !== '') {
                $filtrosTexto[] = ($filtroDestacado === '1' ? 'Destacados' : 'No Destacados');
            }

            echo "<div class='alert alert-warning'>";
            echo "<span style='font-size: 1.5em;'>🔍</span>";
            echo "<span><strong>Filtros activos:</strong> " . implode(' • ', $filtrosTexto) . "</span>";
            echo "</div>";
        }

        // Estadísticas
        $totalMedicos = count($medicos);
        $medicosVerificados = array_filter($medicos, fn($m) => $m['verificado'] == 1);
        $medicosDestacados = array_filter($medicos, fn($m) => $m['destacado'] == 1);

        echo "<div class='stats-grid'>";
        echo "<div class='stat-card'>";
        echo "<div class='stat-number'>{$totalMedicos}</div>";
        echo "<div class='stat-label'>Total Médicos</div>";
        echo "</div>";
        echo "<div class='stat-card'>";
        echo "<div class='stat-number'>" . count($medicosVerificados) . "</div>";
        echo "<div class='stat-label'>✓ Verificados</div>";
        echo "</div>";
        echo "<div class='stat-card'>";
        echo "<div class='stat-number'>" . count($medicosDestacados) . "</div>";
        echo "<div class='stat-label'>⭐ Destacados</div>";
        echo "</div>";
        echo "</div>";

        echo "<div class='alert alert-success'>";
        echo "<span style='font-size: 2em;'>✅</span>";
        echo "<span><strong>Médicos encontrados en el sistema</strong></span>";
        echo "</div>";

        echo "<div class='table-container'>";
        echo "<table>";
        echo "<thead><tr><th>ID</th><th>Usuario ID</th><th>Nombre</th><th>Email</th><th>Verificado</th><th>Destacado</th></tr></thead>";
        echo "<tbody>";
        foreach ($medicos as $medico) {
            echo "<tr>";
            echo "<td><span class='id-badge'>{$medico['id']}</span></td>";
            echo "<td>{$medico['usuario_id']}</td>";
            echo "<td><strong>{$medico['nombre']}</strong></td>";
            echo "<td>{$medico['email']}</td>";

            // Columna de verificación con estilo
            if ($medico['verificado'] == 1) {
                echo "<td style='text-align: center;'><span class='badge badge-verified-yes'>✓ VERIFICADO</span></td>";
            } else {
                echo "<td style='text-align: center;'><span class='badge badge-verified-no'>✗ NO VERIFICADO</span></td>";
            }

            // Columna de destacado con estilo
            if ($medico['destacado'] == 1) {
                echo "<td style='text-align: center;'><span class='badge badge-featured-yes'>⭐ DESTACADO</span></td>";
            } else {
                echo "<td style='text-align: center;'><span class='badge badge-featured-no'>NO DESTACADO</span></td>";
            }

            echo "</tr>";
        }
        echo "</tbody></table></div>";
        
        // Mostrar URLs de prueba
        echo "<h3 class='section-title'><span>🔗</span> URLs de Prueba</h3>";
        echo "<div class='url-list'>";
        foreach ($medicos as $medico) {
            $url = "widget.php?medico_id={$medico['id']}&mode=full";
            echo "<div class='url-item'>";
            echo "<strong>{$medico['nombre']}</strong>";
            echo "<a href='$url' target='_blank'>$url</a>";
            echo "</div>";
        }
        echo "</div>";
    }

    // Verificar horarios
    echo "<h3 class='section-title'><span>📅</span> Verificación de Horarios</h3>";
    $horarios = $db->select(
        "SELECT mh.*, mu.nombre_consultorio, u.nombre
         FROM medicos_horarios mh
         LEFT JOIN medicos_ubicaciones mu ON mh.ubicacion_id = mu.id
         LEFT JOIN medicos m ON mh.medico_id = m.id
         LEFT JOIN usuarios u ON m.usuario_id = u.id
         WHERE mh.activo = 1
         ORDER BY mh.medico_id, mh.dia_semana, mh.hora_inicio",
        []
    );

    if (empty($horarios)) {
        echo "<div class='alert alert-error'>";
        echo "<span style='font-size: 2em;'>❌</span>";
        echo "<span>No hay horarios configurados</span>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-success'>";
        echo "<span style='font-size: 2em;'>✅</span>";
        echo "<span><strong>" . count($horarios) . "</strong> horarios encontrados</span>";
        echo "</div>";

        echo "<div class='table-container'>";
        echo "<table>";
        echo "<thead><tr><th>Médico</th><th>Día</th><th>Hora Inicio</th><th>Hora Fin</th><th>Duración</th><th>Consultorio</th></tr></thead>";
        echo "<tbody>";

        $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

        foreach ($horarios as $horario) {
            echo "<tr>";
            echo "<td><strong>{$horario['nombre']}</strong></td>";
            echo "<td>{$dias[$horario['dia_semana']]}</td>";
            echo "<td>{$horario['hora_inicio']}</td>";
            echo "<td>{$horario['hora_fin']}</td>";
            echo "<td><span class='badge badge-featured-yes'>{$horario['duracion_cita']} min</span></td>";
            echo "<td>{$horario['nombre_consultorio']}</td>";
            echo "</tr>";
        }
        echo "</tbody></table></div>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-error'>";
    echo "<span style='font-size: 2em;'>⚠️</span>";
    echo "<span><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</span>";
    echo "</div>";
}
?>
        </div>
        <div class="footer-note">
            <p>⚠️ Este es un archivo de verificación temporal</p>
            <p><strong>Elimina este archivo después de verificar el sistema</strong></p>
        </div>
    </div>
</body>
</html>