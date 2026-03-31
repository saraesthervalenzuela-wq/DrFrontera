<?php
/**
 * Panel de Administración de Soporte
 * Para operadores de soporte
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Iniciar sesión
session_start();

// Verificar autenticación de administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: ' . SITE_URL . '/auth/login.php');
    exit;
}

$db = new Database();

// Obtener estadísticas
$stats = [
    'tickets_abiertos' => $db->selectOne("SELECT COUNT(*) as count FROM tickets_soporte WHERE estado = 'abierto'")['count'],
    'tickets_en_proceso' => $db->selectOne("SELECT COUNT(*) as count FROM tickets_soporte WHERE estado = 'en_proceso'")['count'],
    'tickets_hoy' => $db->selectOne("SELECT COUNT(*) as count FROM tickets_soporte WHERE DATE(created_at) = CURDATE()")['count'],
    'operadores_activos' => $db->selectOne("SELECT COUNT(*) as count FROM operadores_soporte WHERE estado = 'disponible'")['count']
];

// Obtener tickets recientes
$tickets = $db->select("
    SELECT t.*, u.nombre as usuario_nombre, u.email as usuario_email,
           o.nombre as operador_nombre,
           (SELECT COUNT(*) FROM chat_mensajes WHERE ticket_id = t.id AND leido = 0 AND remitente_tipo = 'usuario') as mensajes_no_leidos,
           (SELECT COUNT(*) FROM chat_mensajes WHERE ticket_id = t.id) as total_mensajes
    FROM tickets_soporte t
    INNER JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN operadores_soporte o ON t.operador_id = o.id
    ORDER BY t.ultima_actividad DESC
    LIMIT 50
");

$pageTitle = 'Panel de Soporte';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Doctor Frontera</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
        }

        body {
            background: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }

        .navbar {
            background: var(--primary-gradient);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }

        .navbar-brand {
            color: white !important;
            font-weight: 600;
            font-size: 1.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border-left: 4px solid;
            transition: transform 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }

        .stat-card.primary { border-color: #667eea; }
        .stat-card.success { border-color: var(--success-color); }
        .stat-card.warning { border-color: var(--warning-color); }
        .stat-card.info { border-color: var(--info-color); }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
        }

        .stat-card.primary .stat-icon { background: rgba(102, 126, 234, 0.1); color: #667eea; }
        .stat-card.success .stat-icon { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-card.warning .stat-icon { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-card.info .stat-icon { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .tickets-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .tickets-header {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .filter-tabs {
            background: #f8fafc;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .filter-tabs .btn-group {
            width: 100%;
        }

        .filter-tabs .btn {
            flex: 1;
            border-radius: 8px;
            margin: 0 4px;
            font-weight: 500;
        }

        .ticket-item {
            padding: 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .ticket-item:hover {
            background: #f8fafc;
        }

        .ticket-item:last-child {
            border-bottom: none;
        }

        .ticket-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-abierto { background: #dbeafe; color: #1e40af; }
        .badge-en_proceso { background: #fef3c7; color: #92400e; }
        .badge-cerrado { background: #d1fae5; color: #065f46; }
        .badge-cancelado { background: #fee2e2; color: #991b1b; }

        .priority-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .priority-baja { background: #e0e7ff; color: #4338ca; }
        .priority-normal { background: #dbeafe; color: #1e40af; }
        .priority-alta { background: #fed7aa; color: #9a3412; }
        .priority-urgente { background: #fecaca; color: #991b1b; }

        .message-badge {
            background: #dc2626;
            color: white;
            border-radius: 100px;
            padding: 0.125rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .tickets-header {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>/admin/">
                <i class="fas fa-headset me-2"></i>
                Panel de Soporte
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white">
                    <i class="fas fa-user me-1"></i>
                    <?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?>
                </span>
                <a href="<?php echo SITE_URL; ?>/admin/" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>
                    Volver al Admin
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="stat-value"><?php echo $stats['tickets_abiertos']; ?></div>
                <div class="stat-label">Tickets Abiertos</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?php echo $stats['tickets_en_proceso']; ?></div>
                <div class="stat-label">En Proceso</div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value"><?php echo $stats['tickets_hoy']; ?></div>
                <div class="stat-label">Hoy</div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-user-headset"></i>
                </div>
                <div class="stat-value"><?php echo $stats['operadores_activos']; ?></div>
                <div class="stat-label">Operadores Activos</div>
            </div>
        </div>

        <!-- Lista de Tickets -->
        <div class="tickets-container">
            <div class="tickets-header">
                <h4 class="mb-0">
                    <i class="fas fa-ticket me-2"></i>
                    Tickets Recientes
                </h4>
                <button class="btn btn-light btn-sm" onclick="location.reload()">
                    <i class="fas fa-sync-alt me-1"></i>
                    Actualizar
                </button>
            </div>

            <div class="filter-tabs">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary active" data-filter="all">
                        <i class="fas fa-list me-1"></i> Todos
                    </button>
                    <button type="button" class="btn btn-outline-primary" data-filter="abierto">
                        <i class="fas fa-inbox me-1"></i> Abiertos
                    </button>
                    <button type="button" class="btn btn-outline-primary" data-filter="en_proceso">
                        <i class="fas fa-clock me-1"></i> En Proceso
                    </button>
                    <button type="button" class="btn btn-outline-primary" data-filter="cerrado">
                        <i class="fas fa-check me-1"></i> Cerrados
                    </button>
                </div>
            </div>

            <div id="ticketsList">
                <?php if (empty($tickets)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h5>No hay tickets</h5>
                        <p>Todos los tickets han sido atendidos</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <div class="ticket-item" data-estado="<?php echo $ticket['estado']; ?>" onclick="abrirTicket(<?php echo $ticket['id']; ?>)">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="fw-bold">#<?php echo $ticket['id']; ?></span>
                                        <span class="ticket-badge badge-<?php echo $ticket['estado']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $ticket['estado'])); ?>
                                        </span>
                                        <span class="priority-badge priority-<?php echo $ticket['prioridad']; ?>">
                                            <?php echo ucfirst($ticket['prioridad']); ?>
                                        </span>
                                        <?php if ($ticket['mensajes_no_leidos'] > 0): ?>
                                            <span class="message-badge">
                                                <?php echo $ticket['mensajes_no_leidos']; ?> nuevo<?php echo $ticket['mensajes_no_leidos'] > 1 ? 's' : ''; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <h6 class="mb-1"><?php echo htmlspecialchars($ticket['asunto']); ?></h6>

                                    <div class="d-flex align-items-center gap-3 text-muted small">
                                        <span>
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($ticket['usuario_nombre']); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo ucfirst($ticket['categoria']); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-comments me-1"></i>
                                            <?php echo $ticket['total_mensajes']; ?> mensaje<?php echo $ticket['total_mensajes'] != 1 ? 's' : ''; ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('d/m/Y H:i', strtotime($ticket['ultima_actividad'])); ?>
                                        </span>
                                    </div>

                                    <?php if ($ticket['operador_nombre']): ?>
                                        <div class="mt-2 small text-success">
                                            <i class="fas fa-user-headset me-1"></i>
                                            Atendiendo: <?php echo htmlspecialchars($ticket['operador_nombre']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="text-end">
                                    <button class="btn btn-sm btn-primary" onclick="event.stopPropagation(); abrirTicket(<?php echo $ticket['id']; ?>)">
                                        <i class="fas fa-comment-dots me-1"></i>
                                        Atender
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Chat -->
    <div class="modal fade" id="chatModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header" style="background: var(--primary-gradient); color: white;">
                    <h5 class="modal-title">
                        <i class="fas fa-comments me-2"></i>
                        Chat de Soporte
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="chatContent" style="min-height: 400px;">
                    <div class="text-center py-5">
                        <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                        <p class="mt-3">Cargando chat...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="input-group">
                        <input type="text" class="form-control" id="mensajeInput" placeholder="Escribe un mensaje...">
                        <button class="btn btn-primary" onclick="enviarMensaje()">
                            <i class="fas fa-paper-plane me-1"></i>
                            Enviar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Datos del usuario para JavaScript -->
    <script id="adminUserData" type="application/json">
        <?php
        echo json_encode([
            'id' => $_SESSION['usuario_id'],
            'nombre' => $_SESSION['nombre'] ?? 'Admin',
            'tipo' => $_SESSION['tipo_usuario'] ?? 'admin',
            'session_id' => session_id()
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
    </script>

    <script>
    // Configuración del WebSocket
    window.SOPORTE_WS_URL = 'ws://<?php echo $_SERVER['HTTP_HOST']; ?>:8080';
    window.SOPORTE_API_URL = '<?php echo SITE_URL; ?>/api/soporte.php';
    </script>

    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Admin Soporte WebSocket -->
    <script src="<?php echo SITE_URL; ?>/assets/js/admin-soporte.js"></script>

    <script>
        // Filtro de tickets
        document.querySelectorAll('[data-filter]').forEach(btn => {
            btn.addEventListener('click', function() {
                const filter = this.dataset.filter;

                // Actualizar botones activos
                document.querySelectorAll('[data-filter]').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                // Filtrar tickets
                document.querySelectorAll('.ticket-item').forEach(ticket => {
                    if (filter === 'all' || ticket.dataset.estado === filter) {
                        ticket.style.display = 'block';
                    } else {
                        ticket.style.display = 'none';
                    }
                });
            });
        });

        // Auto-refresh cada 30 segundos
        setInterval(() => {
            // Verificar nuevos tickets sin recargar página
            console.log('Checking for new tickets...');
        }, 30000);
    </script>
</body>
</html>
