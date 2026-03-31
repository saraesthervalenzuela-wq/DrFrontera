<?php
// Validar usuario
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$medicoData = null;
if (in_array($currentUser['rol_id'], [ROLE_MEDICO, ROLE_VETERINARIO, ROLE_DENTISTA, ROLE_PSICOLOGO, ROLE_NUTRIOLOGO])) {
    $medicoData = $db->selectOne("SELECT id FROM medicos WHERE usuario_id = ?", [$currentUser['id']]);
}

$medico_id = $medicoData ? $medicoData['id'] : $currentUser['id'];

if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['receta_id'])) {
    $receta_id = (int)$_POST['receta_id'];
    $receta = $db->selectOne("SELECT * FROM medicos_recetas WHERE id = ? AND medico_id = ?", [$receta_id, $medico_id]);
    if ($receta) {
        $db->execute("DELETE FROM medicos_recetas WHERE id = ?", [$receta_id]);
        if (!empty($receta['pdf_path']) && file_exists(__DIR__ . '/../' . $receta['pdf_path'])) {
            unlink(__DIR__ . '/../' . $receta['pdf_path']);
        }
        $msg = "Receta eliminada correctamente.";
        $type = "success";
    }
}

// Obtener recetas
$query = "SELECT * FROM medicos_recetas WHERE medico_id = ? ORDER BY created_at DESC";
$recetas = $db->select($query, [$medico_id]);

?>
<div class="content-card visible fade-in-up">
    <div class="card-header-premium" style="display:flex; justify-content:space-between; align-items:center;">
        <h2><i class="fas fa-history" style="color:var(--primary);"></i> Historial de Recetas Generadas</h2>
        <a href="?section=generar-receta" class="btn-premium btn-primary ripple"><i class="fas fa-plus"></i> Nueva Receta</a>
    </div>
    
    <?php if (isset($msg)): ?>
        <div class="alert-premium <?php echo $type; ?>" style="margin:20px;">
            <i class="fas fa-check-circle"></i>
            <span><?php echo $msg; ?></span>
        </div>
    <?php endif; ?>

    <div class="card-body-premium">
        <?php if (count($recetas) > 0): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Paciente</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recetas as $r): ?>
                        <tr>
                            <td style="font-weight:bold; color:var(--primary);"><?php echo htmlspecialchars($r['folio']); ?></td>
                            <td><?php echo htmlspecialchars($r['paciente_nombre']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($r['fecha'])); ?></td>
                            <td>
                                <!-- Ver QR en una ventana modal o enlace directo, 
                                o simplemente descargar el PDF -->
                                <?php if (!empty($r['pdf_path'])): ?>
                                    <a href="<?php echo htmlspecialchars($r['pdf_path']); ?>" download target="_blank" class="btn btn-sm btn-info tooltip" data-tooltip="Descargar" style="background:#0ea5e9; color:white; padding:8px 12px; border-radius:6px; text-decoration:none;">
                                        <i class="fas fa-download"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <a href="ver-receta.php?folio=<?php echo urlencode($r['folio']); ?>" target="_blank" class="btn btn-sm tooltip" data-tooltip="Ver en Web" style="background:#8b5cf6; color:white; padding:8px 12px; border-radius:6px; text-decoration:none; margin-left:8px;">
                                    <i class="fas fa-qrcode"></i>
                                </a>

                                <form method="POST" style="display:inline; margin-left:8px;" onsubmit="return confirm('¿Seguro que desea eliminar esta receta del historial? Esta acción es irreversible y el código QR de este archivo dejará de funcionar en la web.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="receta_id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger tooltip" data-tooltip="Eliminar" style="background:#ef4444; color:white; padding:8px 12px; border:none; border-radius:6px; cursor:pointer;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align:center; padding: 40px;">
                <i class="fas fa-folder-open" style="font-size:3rem; color:var(--gray-500); margin-bottom:10px;"></i>
                <p style="color:var(--gray-400);">Aún no tienes recetas creadas o almacenadas en tu historial.</p>
                <br>
                <a href="?section=generar-receta" class="btn-premium btn-primary ripple"><i class="fas fa-plus"></i> Crear Mi Primera Receta</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.data-table {
    width: 100%;
    border-collapse: collapse;
}
.data-table th, .data-table td {
    padding: 16px;
    border-bottom: 1px solid var(--gray-700);
    text-align: left;
    color: var(--gray-300);
}
.data-table th {
    font-weight:600;
    color: var(--gray-100);
}
.data-table tr:hover {
    background: rgba(255,255,255,0.02);
}
.tooltip {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}
.tooltip:hover {
    transform: translateY(-2px);
    opacity: 0.9;
}
.tooltip:hover::after {
    content: attr(data-tooltip);
    position: absolute;
    bottom: 110%; left: 50%;
    transform: translateX(-50%);
    background: rgba(0,0,0,0.8);
    color: #fff;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
    white-space: nowrap;
    z-index: 99;
}
</style>
