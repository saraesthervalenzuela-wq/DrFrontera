<?php
/**
 * Gestión de Citas - Panel Administrativo
 * Doctor Frontera - Fase 4
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Verificar autenticación y permisos de admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../auth/login.php');
    exit;
}

$db = getDB();
$pageTitle = "Gestión de Citas";

// Filtros
$estado_filter = $_GET['estado'] ?? '';
$medico_filter = $_GET['medico'] ?? '';
$fecha_filter = $_GET['fecha'] ?? '';
$search = $_GET['search'] ?? '';

// Construir query con filtros
$whereConditions = [];
$params = [];

if (!empty($estado_filter)) {
    $whereConditions[] = "c.estado = ?";
    $params[] = $estado_filter;
}

if (!empty($medico_filter)) {
    $whereConditions[] = "c.medico_id = ?";
    $params[] = $medico_filter;
}

if (!empty($fecha_filter)) {
    $whereConditions[] = "DATE(c.created_at) = ?";
    $params[] = $fecha_filter;
}

if (!empty($search)) {
    $whereConditions[] = "(c.nombre_paciente LIKE ? OR c.email_paciente LIKE ? OR c.codigo_cita LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Obtener citas con información del médico
$citas = $db->select("
    SELECT c.*, 
           CONCAT(u.nombre, ' ', u.apellido) as medico_nombre,
           e.nombre as especialidad_nombre,
           m.cedula_profesional
    FROM citas c
    JOIN medicos m ON c.medico_id = m.id
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN especialidades e ON m.especialidad_id = e.id
    $whereClause
    ORDER BY c.created_at DESC
    LIMIT 100
", $params);

// Obtener médicos para filtro
$medicos = $db->select("
    SELECT m.id, CONCAT(u.nombre, ' ', u.apellido) as nombre_completo
    FROM medicos m
    JOIN usuarios u ON m.usuario_id = u.id
    WHERE m.verificado = 1
    ORDER BY u.nombre, u.apellido
");

// Estadísticas rápidas
$stats = $db->selectOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
        SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
        SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as hoy
    FROM citas
");

include '../admin/includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../admin/includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-calendar-alt me-2"></i>Gestión de Citas
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="exportData()">
                        <i class="fas fa-download me-1"></i>Exportar
                    </button>
                </div>
            </div>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card text-center border-primary">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><?php echo $stats['total']; ?></h5>
                            <p class="card-text">Total</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center border-warning">
                        <div class="card-body">
                            <h5 class="card-title text-warning"><?php echo $stats['pendientes']; ?></h5>
                            <p class="card-text">Pendientes</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center border-success">
                        <div class="card-body">
                            <h5 class="card-title text-success"><?php echo $stats['confirmadas']; ?></h5>
                            <p class="card-text">Confirmadas</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center border-danger">
                        <div class="card-body">
                            <h5 class="card-title text-danger"><?php echo $stats['canceladas']; ?></h5>
                            <p class="card-text">Canceladas</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center border-info">
                        <div class="card-body">
                            <h5 class="card-title text-info"><?php echo $stats['completadas']; ?></h5>
                            <p class="card-text">Completadas</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center border-secondary">
                        <div class="card-body">
                            <h5 class="card-title text-secondary"><?php echo $stats['hoy']; ?></h5>
                            <p class="card-text">Hoy</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Filtros
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Buscar</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   placeholder="Paciente, email o código...">
                        </div>
                        <div class="col-md-2">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="">Todos</option>
                                <option value="pendiente" <?php echo $estado_filter === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="confirmada" <?php echo $estado_filter === 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                <option value="cancelada" <?php echo $estado_filter === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                <option value="completada" <?php echo $estado_filter === 'completada' ? 'selected' : ''; ?>>Completada</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="medico" class="form-label">Médico</label>
                            <select class="form-select" id="medico" name="medico">
                                <option value="">Todos</option>
                                <?php foreach ($medicos as $medico): ?>
                                <option value="<?php echo $medico['id']; ?>" 
                                        <?php echo $medico_filter == $medico['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($medico['nombre_completo']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="fecha" class="form-label">Fecha</label>
                            <input type="date" class="form-control" id="fecha" name="fecha" 
                                   value="<?php echo htmlspecialchars($fecha_filter); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filtrar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabla de Citas -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>Citas (<?php echo count($citas); ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($citas)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No se encontraron citas</h5>
                        <p class="text-muted">Prueba modificando los filtros de búsqueda</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Paciente</th>
                                    <th>Médico</th>
                                    <th>Fecha Solicitud</th>
                                    <th>Fecha Preferida</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td>
                                        <code><?php echo htmlspecialchars($cita['codigo_cita']); ?></code>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($cita['nombre_paciente']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($cita['email_paciente']); ?></small><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($cita['telefono_paciente']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>Dr. <?php echo htmlspecialchars($cita['medico_nombre']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($cita['especialidad_nombre'] ?? ''); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <small><?php echo formatDate($cita['created_at'], 'd/m/Y H:i'); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($cita['fecha_preferida_original']): ?>
                                            <?php echo formatDate($cita['fecha_preferida_original'], 'd/m/Y'); ?><br>
                                            <small class="text-muted">
                                                <?php 
                                                $hora_texto = match($cita['hora_preferida_original']) {
                                                    'morning' => 'Mañana',
                                                    'afternoon' => 'Tarde', 
                                                    'evening' => 'Noche',
                                                    default => 'Cualquier hora'
                                                };
                                                echo $hora_texto;
                                                ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">Flexible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $estadoClass = match($cita['estado']) {
                                            'pendiente' => 'warning',
                                            'confirmada' => 'success',
                                            'cancelada' => 'danger',
                                            'completada' => 'info',
                                            default => 'secondary'
                                        };
                                        ?>
                                        <span class="badge bg-<?php echo $estadoClass; ?>">
                                            <?php echo ucfirst($cita['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    onclick="viewAppointment(<?php echo $cita['id']; ?>)"
                                                    title="Ver detalles">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-success" 
                                                    onclick="updateStatus(<?php echo $cita['id']; ?>, 'confirmada')"
                                                    title="Confirmar"
                                                    <?php echo $cita['estado'] !== 'pendiente' ? 'disabled' : ''; ?>>
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="updateStatus(<?php echo $cita['id']; ?>, 'cancelada')"
                                                    title="Cancelar"
                                                    <?php echo in_array($cita['estado'], ['cancelada', 'completada']) ? 'disabled' : ''; ?>>
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal Ver Cita -->
<div class="modal fade" id="appointmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles de la Cita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="appointmentModalBody">
                <!-- Contenido cargado dinámicamente -->
            </div>
        </div>
    </div>
</div>

<script>
function viewAppointment(appointmentId) {
    fetch('appointment-details.php?id=' + appointmentId)
        .then(response => response.text())
        .then(html => {
            document.getElementById('appointmentModalBody').innerHTML = html;
            new bootstrap.Modal(document.getElementById('appointmentModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar los detalles');
        });
}

function updateStatus(appointmentId, newStatus) {
    if (!confirm(`¿Confirmas cambiar el estado a "${newStatus}"?`)) {
        return;
    }
    
    fetch('update-appointment-status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            appointment_id: appointmentId,
            status: newStatus
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar el estado');
    });
}

function exportData() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', '1');
    window.location.href = '?' + params.toString();
}
</script>

<?php include '../admin/includes/footer.php'; ?>