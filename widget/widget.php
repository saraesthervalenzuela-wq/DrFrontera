<?php
/**
 * Widget de Citas Médicas - Versión con horarios horizontales
 */
 
header('X-Frame-Options: ALLOWALL');
header('Content-Security-Policy: frame-ancestors *');

$medico_id = $_GET['medico_id'] ?? '';
$api_url = $_GET['api_url'] ?? '';
$button_text = $_GET['button_text'] ?? 'Agendar Cita Médica';
$theme_color = $_GET['theme_color'] ?? '#2c5282';
$mode = $_GET['mode'] ?? 'button';
$initial_date = $_GET['initial_date'] ?? '';

if (empty($medico_id)) {
    die('<div style="color: red; padding: 20px; text-align: center;">Error: ID de médico requerido</div>');
}

if (empty($api_url)) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $api_url = $protocol . '://' . $host . '/medicos/api/citas_v2.php';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Widget de Citas Médicas</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --widget-primary: <?php echo htmlspecialchars($theme_color); ?>;
            --widget-secondary: <?php echo htmlspecialchars($theme_color); ?>dd;
        }
        
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #ffffff;
            overflow-x: hidden; /* Evitar scroll horizontal */
        }
        
        .medical-widget {
            max-width: 100%;
            width: 100%;
            position: relative;
            background-color: #ffffff;
        }
        
        .widget-trigger {
            background: linear-gradient(135deg, var(--widget-primary) 0%, var(--widget-secondary) 100%);
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .widget-trigger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 82, 130, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .widget-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 1);
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }
        
        .widget-content {
            background: white;
            border-radius: 12px;
            max-width: 100%; /* Cambiado de 1600px a 100% */
            width: 100%; /* Cambiado de 98% a 100% */
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            margin: 0; /* Sin márgenes */
        }
        
        .widget-header {
            background: linear-gradient(135deg, var(--widget-primary) 0%, var(--widget-secondary) 100%);
            color: white;
            padding: 20px;
            border-radius: 12px 12px 0 0;
            text-align: center;
            position: relative;
        }
        
        .widget-body {
            padding: 20px; /* Reducido para dar más espacio a las columnas */
        }
        
        .close-widget {
            position: absolute;
            top: 10px;
            right: 15px;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            opacity: 0.8;
        }
        
        .close-widget:hover {
            opacity: 1;
        }
        
        /* NUEVO: Estilos para tabla horizontal de horarios */
        /* Contenedor de horarios con GRID FLEXIBLE */
        .schedule-grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 10px;
            margin: 20px 0;
            width: 100%;
        }
        
        /* Para pantallas muy grandes, limitar a 6 columnas máximo */
        @media (min-width: 1400px) {
            .schedule-grid-container {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 12px;
            }
        }
        
        /* ELIMINAR ESTILOS DE TABLA ANTIGUOS */
        .schedule-table-container {
            overflow-x: auto;
            margin: 20px 0;
        }
        
        .schedule-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            background: transparent;
        }
        
        .schedule-table td {
            padding: 0;
            text-align: center;
            vertical-align: top;
            width: 16.66%;
        }
        
        .time-slot-cell {
            cursor: pointer;
            padding: 14px 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s ease;
            background: white;
            min-height: 90px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            width: 100%; /* Ocupa todo el ancho de su celda de grid */
        }
        
        .time-slot-cell.available {
            background: #f0f9ff;
            border-color: #bae6fd;
        }
        
        .time-slot-cell.available:hover {
            background: var(--widget-primary);
            color: white;
            border-color: var(--widget-primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
        }
        
        .time-slot-cell.selected {
            background: var(--widget-primary);
            color: white;
            border-color: var(--widget-primary);
            font-weight: bold;
            box-shadow: 0 6px 16px rgba(44, 82, 130, 0.4);
        }
        
        .time-slot-cell.unavailable {
            background: #f5f5f5;
            color: #999;
            cursor: not-allowed;
            opacity: 0.5;
            border-color: #e0e0e0;
        }
        
        .time-label {
            font-weight: 600;
            font-size: 14px;
            display: block;
            margin-bottom: 4px;
            line-height: 1.2;
            white-space: nowrap; /* Evita que el texto se parta */
        }
        
        .location-label {
            font-size: 11px;
            color: #666;
            display: block;
            margin-top: 4px;
            line-height: 1.2;
        }
        
        .time-slot-cell.selected .location-label,
        .time-slot-cell.available:hover .location-label {
            color: rgba(255, 255, 255, 0.9);
        }
        
        .duration-label {
            font-size: 10px;
            color: #999;
            display: block;
            margin-top: 2px;
            line-height: 1.2;
        }
        
        .time-slot-cell.selected .duration-label,
        .time-slot-cell.available:hover .duration-label {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--widget-primary) 0%, var(--widget-secondary) 100%);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--widget-primary)ee 0%, var(--widget-secondary)ee 100%);
        }
        
        .appointment-summary {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--widget-primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin: 16px 0;
        }
        
        .alert-info {
            background: #e0f2fe;
            border: 1px solid #81d4fa;
            color: #0277bd;
        }
        
        .alert-success {
            background: #e8f5e8;
            border: 1px solid #81c784;
            color: #2e7d32;
        }
        
        .alert-danger {
            background: #ffebee;
            border: 1px solid #e57373;
            color: #c62828;
        }
        
        /* Responsive para GRID */
        @media (max-width: 1200px) {
            .schedule-grid-container {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 8px;
            }
        }
        
        @media (max-width: 768px) {
            .schedule-grid-container {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 8px;
            }
            
            .time-slot-cell {
                min-height: 85px;
                padding: 12px 8px;
            }
            
            .time-label {
                font-size: 13px;
            }
        }
        
        @media (max-width: 480px) {
            .schedule-grid-container {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .time-slot-cell {
                min-height: 80px;
            }
        }
        
        <?php if ($mode === 'iframe'): ?>
        .widget-trigger {
            font-size: 14px;
            padding: 10px 20px;
        }
        <?php endif; ?>
        
        <?php if ($mode === 'full'): ?>
        .medical-widget {
            padding: 20px;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <div class="medical-widget">
        <?php if ($mode === 'button' || $mode === 'iframe'): ?>
        <button class="widget-trigger" onclick="<?php echo $mode === 'iframe' ? 'openInNewWindow()' : 'openWidget()'; ?>">
            <i class="fas fa-calendar-plus me-2"></i>
            <?php echo htmlspecialchars($button_text); ?>
        </button>
        <?php endif; ?>
        
        <?php if ($mode === 'button' || $mode === 'full'): ?>
        <div class="widget-modal" id="widgetModal" <?php echo $mode === 'full' ? 'style="display: flex;"' : ''; ?>>
            <div class="widget-content">
                <div class="widget-header">
                    <?php if ($mode === 'button'): ?>
                    <button class="close-widget" onclick="closeWidget()">&times;</button>
                    <?php endif; ?>
                    <h4 class="mb-0">
                        <i class="fas fa-stethoscope me-2"></i>
                        Agendar Nueva Cita
                    </h4>
                    <p class="mb-0 mt-2 opacity-75">Selecciona fecha y horario disponible</p>
                </div>
                
                <div class="widget-body">
                    <form id="appointmentForm">
                        <input type="hidden" id="medicoId" value="<?php echo htmlspecialchars($medico_id); ?>">
                        <input type="hidden" id="apiUrl" value="<?php echo htmlspecialchars($api_url); ?>">
                        
                        <!-- Selector de fecha -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="date" class="form-control" id="appointmentDate" required>
                                    <label for="appointmentDate">Fecha de la cita *</label>
                                </div>
                            </div>
                        </div>

                        <!-- Tabla de horarios horizontal -->
                        <div class="mb-4">
                            <h6 class="mb-3">
                                <i class="fas fa-clock me-2"></i>
                                Horarios Disponibles
                            </h6>
                            <div id="timeSlotsContainer">
                                <div class="text-center py-4">
                                    <p class="text-muted">Selecciona una fecha para ver horarios disponibles</p>
                                </div>
                            </div>
                        </div>

                        <!-- Información del paciente -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="patientName" required>
                                    <label for="patientName">Nombre completo *</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="patientEmail" required>
                                    <label for="patientEmail">Correo electrónico *</label>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="tel" class="form-control" id="patientPhone" required>
                                    <label for="patientPhone">Teléfono *</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select class="form-select" id="consultationType">
                                        <option value="">Seleccionar...</option>
                                        <option value="primera_vez">Primera vez</option>
                                        <option value="seguimiento">Seguimiento</option>
                                        <option value="urgencia">Urgencia</option>
                                        <option value="revision">Revisión</option>
                                    </select>
                                    <label for="consultationType">Tipo de consulta</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-floating">
                                <textarea class="form-control" id="consultationReason" style="height: 100px"></textarea>
                                <label for="consultationReason">Motivo de la consulta</label>
                            </div>
                        </div>

                        <!-- Resumen -->
                        <div id="appointmentSummary" class="appointment-summary" style="display: none;">
                            <h6 class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Resumen de la Cita
                            </h6>
                            <div id="summaryContent"></div>
                        </div>

                        <!-- Botones -->
                        <div class="d-flex gap-2 mt-4">
                            <?php if ($mode === 'button'): ?>
                            <button type="button" class="btn btn-secondary flex-fill" onclick="closeWidget()">
                                <i class="fas fa-times me-2"></i>Cancelar
                            </button>
                            <?php elseif ($mode === 'full'): ?>
                            <button type="button" class="btn btn-secondary flex-fill" onclick="window.close()">
                                <i class="fas fa-times me-2"></i>Cerrar
                            </button>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary flex-fill" id="submitBtn" disabled>
                                <i class="fas fa-paper-plane me-2"></i>Enviar Solicitud
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        const WIDGET_CONFIG = {
            medicoId: '<?php echo addslashes($medico_id); ?>',
            apiUrl: '<?php echo addslashes($api_url); ?>',
            mode: '<?php echo addslashes($mode); ?>'
        };

        let selectedSlot = null;
        let currentDate = null;

        function openInNewWindow() {
            const width = 900;
            const height = 700;
            const left = (screen.width - width) / 2;
            const top = (screen.height - height) / 2;
            
            window.open(
                '?medico_id=<?php echo urlencode($medico_id); ?>&api_url=<?php echo urlencode($api_url); ?>&mode=full&theme_color=<?php echo urlencode($theme_color); ?>',
                'CitasMedicas',
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
            );
        }

        function openWidget() {
            const modal = document.getElementById('widgetModal');
            if (modal) {
                modal.style.display = 'flex';
                initializeWidget();
            }
        }

        function closeWidget() {
            const modal = document.getElementById('widgetModal');
            if (modal) {
                modal.style.display = 'none';
                resetForm();
            }
        }

        function initializeWidget() {
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('appointmentDate');
            if (dateInput) {
                dateInput.min = today;
                // Usar initial_date si está disponible, sino usar today
                const initialDate = '<?php echo !empty($initial_date) ? htmlspecialchars($initial_date, ENT_QUOTES) : ""; ?>';
                dateInput.value = initialDate || today;
                currentDate = initialDate || today;
            }

            setupEventListeners();
            loadTimeSlots();
        }

        function setupEventListeners() {
            const dateInput = document.getElementById('appointmentDate');
            if (dateInput) {
                dateInput.addEventListener('change', function() {
                    currentDate = this.value;
                    selectedSlot = null;
                    loadTimeSlots();
                    updateSubmitButton();
                });
            }

            const form = document.getElementById('appointmentForm');
            if (form) {
                form.addEventListener('submit', handleSubmit);
            }

            ['patientName', 'patientEmail', 'patientPhone'].forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    field.addEventListener('input', updateSubmitButton);
                }
            });
        }

        async function loadTimeSlots() {
            const container = document.getElementById('timeSlotsContainer');
            if (!container) return;

            container.innerHTML = `
                <div class="text-center py-4">
                    <div class="loading-spinner"></div>
                    <p class="mt-2 text-muted">Cargando horarios disponibles...</p>
                </div>
            `;

            try {
                const params = new URLSearchParams({
                    action: 'get_available_slots',
                    medico_id: WIDGET_CONFIG.medicoId,
                    fecha: currentDate
                });

                const response = await fetch(`${WIDGET_CONFIG.apiUrl}?${params}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = await response.json();

                if (data.success) {
                    displayTimeSlotsTable(data.data?.slots || data.slots || []);
                } else {
                    throw new Error(data.message || 'Error cargando horarios');
                }
            } catch (error) {
                console.error('Error loading slots:', error);
                container.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error cargando horarios: ${error.message}
                    </div>
                `;
            }
        }

        function displayTimeSlotsTable(slots) {
            const container = document.getElementById('timeSlotsContainer');
            if (!container) return;

            if (slots.length === 0) {
                container.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay horarios disponibles para esta fecha.
                    </div>
                `;
                return;
            }

            // Crear tabla horizontal tipo calendario
            let tableHtml = `
                <div class="schedule-table-container">
                    <table class="schedule-table">
                        <tbody>
            `;

            // Dividir en filas de 6 columnas en pantallas grandes
            const slotsPerRow = 6;
            for (let i = 0; i < slots.length; i += slotsPerRow) {
                tableHtml += '<tr>';
                
                for (let j = 0; j < slotsPerRow; j++) {
                    const slot = slots[i + j];
                    
                    if (slot) {
                        const duration = slot.duration || 30;
                        const durationText = duration >= 60 
                            ? `${Math.floor(duration / 60)}h ${duration % 60}min`.replace(' 0min', '') 
                            : `${duration}min`;

                        const cellClass = slot.available ? 'available' : 'unavailable';
                        const onclick = slot.available ? `selectSlotFromTable('${slot.start}', '${slot.end}', '${slot.location || 'Consultorio'}', ${duration}, this)` : '';

                        tableHtml += `
                            <td>
                                <div class="time-slot-cell ${cellClass}" 
                                     ${onclick ? `onclick="${onclick}"` : ''}
                                     data-start="${slot.start}" 
                                     data-end="${slot.end}">
                                    <span class="time-label">${slot.start} - ${slot.end}</span>
                                    <span class="location-label">${slot.location || 'Consultorio'}</span>
                                    <span class="duration-label"><i class="fas fa-clock"></i> ${durationText}</span>
                                </div>
                            </td>
                        `;
                    } else {
                        tableHtml += '<td></td>';
                    }
                }
                
                tableHtml += '</tr>';
            }

            tableHtml += `
                        </tbody>
                    </table>
                </div>
            `;

            container.innerHTML = tableHtml;
        }

        function selectSlotFromTable(start, end, location, duration, element) {
            document.querySelectorAll('.time-slot-cell.selected').forEach(cell => {
                cell.classList.remove('selected');
            });

            element.classList.add('selected');

            selectedSlot = { start, end, location, duration };
            updateSummary();
            updateSubmitButton();
        }

        function updateSummary() {
            if (!selectedSlot) return;

            const summaryDiv = document.getElementById('appointmentSummary');
            const summaryContent = document.getElementById('summaryContent');
            
            if (!summaryDiv || !summaryContent) return;

            const dateObj = new Date(currentDate + 'T00:00:00');
            const formattedDate = dateObj.toLocaleDateString('es-ES', {
                weekday: 'long',
                year: 'numeric',
                month: 'long', 
                day: 'numeric'
            });

            summaryContent.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <strong>Fecha:</strong><br>
                        ${formattedDate}
                    </div>
                    <div class="col-md-6">
                        <strong>Horario:</strong><br>
                        ${selectedSlot.start} - ${selectedSlot.end}
                    </div>
                    <div class="col-md-6 mt-2">
                        <strong>Duración:</strong><br>
                        ${selectedSlot.duration} minutos
                    </div>
                    <div class="col-md-6 mt-2">
                        <strong>Lugar:</strong><br>
                        ${selectedSlot.location}
                    </div>
                </div>
            `;

            summaryDiv.style.display = 'block';
        }

        function updateSubmitButton() {
            const submitBtn = document.getElementById('submitBtn');
            if (!submitBtn) return;
            
            const name = document.getElementById('patientName')?.value.trim() || '';
            const email = document.getElementById('patientEmail')?.value.trim() || '';
            const phone = document.getElementById('patientPhone')?.value.trim() || '';

            const isValid = name && email && phone && selectedSlot;
            submitBtn.disabled = !isValid;
        }

        async function handleSubmit(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            if (!submitBtn) return;
            
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Enviando...';

            try {
                const formData = {
                    action: 'create_appointment',
                    medico_id: WIDGET_CONFIG.medicoId,
                    fecha: currentDate,
                    hora_inicio: selectedSlot.start,
                    hora_fin: selectedSlot.end,
                    paciente_nombre: document.getElementById('patientName').value.trim(),
                    paciente_email: document.getElementById('patientEmail').value.trim(),
                    paciente_telefono: document.getElementById('patientPhone').value.trim(),
                    tipo_consulta: document.getElementById('consultationType').value,
                    motivo_consulta: document.getElementById('consultationReason').value.trim()
                };

                const response = await fetch(WIDGET_CONFIG.apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });

                // Verificar si la respuesta es OK
                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('Error HTTP:', response.status, errorText);
                    throw new Error(`Error del servidor (${response.status}): ${errorText.substring(0, 100)}`);
                }

                // Intentar parsear JSON
                let data;
                try {
                    const responseText = await response.text();
                    console.log('Respuesta del servidor:', responseText);
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('Error parseando JSON:', parseError);
                    throw new Error('La respuesta del servidor no es válida. Por favor intenta de nuevo.');
                }

                if (data.success) {
                    showSuccessMessage();
                    setTimeout(() => {
                        if (WIDGET_CONFIG.mode === 'full') {
                            window.close();
                        } else {
                            closeWidget();
                        }
                    }, 3000);
                } else {
                    throw new Error(data.message || 'Error al procesar la solicitud');
                }
            } catch (error) {
                console.error('Error completo:', error);
                const errorMessage = error.message || 'Error desconocido al enviar la solicitud. Por favor intenta de nuevo.';
                showErrorMessage(errorMessage);
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }

        function showSuccessMessage() {
            const container = document.querySelector('.widget-body');
            if (!container) return;
            
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success';
            successDiv.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>
                <strong>¡Solicitud enviada correctamente!</strong><br>
                El médico se pondrá en contacto contigo pronto para confirmar la cita.
            `;
            container.insertBefore(successDiv, container.firstChild);
        }

        function showErrorMessage(message) {
            const container = document.querySelector('.widget-body');
            if (!container) return;
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'alert alert-danger';
            errorDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Error:</strong> ${message}
            `;
            container.insertBefore(errorDiv, container.firstChild);
            
            setTimeout(() => {
                errorDiv.remove();
            }, 5000);
        }

        function resetForm() {
            const form = document.getElementById('appointmentForm');
            if (form) {
                form.reset();
            }
            
            const summaryDiv = document.getElementById('appointmentSummary');
            if (summaryDiv) {
                summaryDiv.style.display = 'none';
            }
            
            document.querySelectorAll('.time-slot-cell.selected').forEach(cell => {
                cell.classList.remove('selected');
            });
            
            document.querySelectorAll('.alert').forEach(alert => alert.remove());
            
            selectedSlot = null;
            updateSubmitButton();
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (WIDGET_CONFIG.mode === 'full') {
                initializeWidget();
            }
            
            const modal = document.getElementById('widgetModal');
            if (modal && WIDGET_CONFIG.mode === 'button') {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeWidget();
                    }
                });
            }
        });
    </script>
</body>
</html>