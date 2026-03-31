<?php
/**
 * Helper para preparar datos de citas y envío de correos
 */

require_once __DIR__ . '/EmailService.php';

class CitaEmailHelper {
    
    /**
     * Preparar datos completos de una cita para enviar email
     */
    public static function prepararDatosCita($citaId) {
        $db = getDB();
        
        // Obtener datos completos de la cita (INCLUYE notas_consulta)
        $cita = $db->selectOne(
            "SELECT c.*, 
                    mu.nombre_consultorio, 
                    mu.direccion,
                    u.nombre as medico_nombre, 
                    u.apellido as medico_apellido,
                    u.email as medico_email,
                    c.notas_consulta,
                    m.id as medico_id
             FROM citas c
             LEFT JOIN medicos_ubicaciones mu ON c.ubicacion_id = mu.id
             LEFT JOIN medicos m ON c.medico_id = m.id
             LEFT JOIN usuarios u ON m.usuario_id = u.id
             WHERE c.id = ?",
            [$citaId]
        );
        
        if (!$cita) {
            return null;
        }
        
        // Formatear datos para el email
        return self::formatearDatosCita($cita);
    }
    
    /**
     * Formatear datos de cita para emails
     */
    public static function formatearDatosCita($cita) {
        // Formatear fecha en español
        $fecha = new DateTime($cita['fecha_cita']);
        $diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 
                  'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        
        $diaSemana = $diasSemana[$fecha->format('w')];
        $dia = $fecha->format('d');
        $mes = $meses[(int)$fecha->format('m')];
        $anio = $fecha->format('Y');
        
        $fechaFormateada = "$diaSemana, $dia de $mes de $anio";
        
        // Preparar datos
        $medicoSlug = '';
        if (!empty($cita['medico_nombre']) && !empty($cita['medico_apellido'])) {
            // Crear slug a partir del nombre: "Abel Dominguez" -> "abel-domingueztarango"
            $nombreCompleto = $cita['medico_nombre'] . ' ' . $cita['medico_apellido'];
            $medicoSlug = strtolower($nombreCompleto);
            $medicoSlug = str_replace(' ', '', $medicoSlug); // quitar espacios
            // Quitar acentos
            $medicoSlug = iconv('UTF-8', 'ASCII//TRANSLIT', $medicoSlug);
            $medicoSlug = preg_replace('/[^a-z0-9]/', '', $medicoSlug);
        }
        
        return [
            'cita_id' => $cita['id'],
            'paciente_nombre' => $cita['paciente_nombre'],
            'paciente_email' => $cita['paciente_email'],
            'paciente_telefono' => $cita['paciente_telefono'],
            'medico_nombre' => ($cita['medico_nombre'] ?? 'Dr.') . ' ' . ($cita['medico_apellido'] ?? ''),
            'medico_email' => $cita['medico_email'] ?? '',
            'medico_slug' => $medicoSlug,
            'medico_id' => $cita['medico_id'] ?? 0,
            'fecha_cita' => $cita['fecha_cita'],
            'fecha_formateada' => $fechaFormateada,
            'hora_inicio' => substr($cita['hora_inicio'], 0, 5),
            'hora_fin' => substr($cita['hora_fin'], 0, 5),
            'consultorio' => $cita['nombre_consultorio'] ?? 'Consultorio Principal',
            'direccion' => $cita['direccion'] ?? 'Dirección no especificada',
            'tipo_consulta' => $cita['tipo_consulta'] ?? 'Consulta General',
            'motivo_consulta' => $cita['motivo_consulta'] ?? 'No especificado',
            'estado' => $cita['estado'],
            'motivo_cancelacion' => $cita['motivo_cancelacion'] ?? '',
            'notas_consulta' => $cita['notas_consulta'] ?? ''
        ];
    }
    
    /**
     * Enviar email cuando se crea una cita
     */
    public static function enviarEmailsCitaCreada($citaId) {
        try {
            $datos = self::prepararDatosCita($citaId);
            if (!$datos) {
                error_log("❌ No se encontró la cita ID: $citaId");
                return false;
            }
            
            $emailService = new EmailService();
            
            // Email al paciente (IMPORTANTE: siempre intentar enviar)
            $enviado1 = false;
            try {
                $enviado1 = $emailService->enviarCitaCreada($datos);
                if ($enviado1) {
                    error_log("✅ Email de confirmación enviado al paciente: {$datos['paciente_email']}");
                } else {
                    error_log("⚠️ No se pudo enviar email al paciente: {$datos['paciente_email']}");
                }
            } catch (Exception $e) {
                error_log("❌ Error enviando email al paciente: " . $e->getMessage());
            }
            
            // Email al médico (opcional, no debe fallar si esto falla)
            $enviado2 = false;
            if (!empty($datos['medico_email'])) {
                try {
                    $enviado2 = $emailService->enviarNotificacionNuevaCita($datos, $datos['medico_email']);
                    if ($enviado2) {
                        error_log("✅ Email de notificación enviado al médico: {$datos['medico_email']}");
                    } else {
                        error_log("⚠️ No se pudo enviar email al médico: {$datos['medico_email']}");
                    }
                } catch (Exception $e) {
                    error_log("❌ Error enviando email al médico: " . $e->getMessage());
                }
            }
            
            // Retornar true si al menos el email al paciente se envió
            if ($enviado1) {
                error_log("✅ Email de confirmación enviado al paciente para cita #$citaId");
                return true;
            }
            
            error_log("❌ No se pudo enviar email de confirmación al paciente para cita #$citaId");
            return false;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando emails para cita #$citaId: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar email cuando se confirma una cita
     */
    public static function enviarEmailCitaConfirmada($citaId) {
        try {
            $datos = self::prepararDatosCita($citaId);
            if (!$datos) {
                return false;
            }
            
            $emailService = new EmailService();
            
            // Email al paciente CON calendario
            $enviado1 = $emailService->enviarCitaConfirmada($datos);
            
            // Email al médico CON calendario
            $enviado2 = $emailService->enviarCitaConfirmadaMedico($datos, $datos['medico_email']);
            
            if ($enviado1 && $enviado2) {
                error_log("✅ Emails de confirmación enviados para cita #$citaId");
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando email de confirmación: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar email cuando se rechaza una cita
     */
    public static function enviarEmailCitaRechazada($citaId) {
        try {
            $datos = self::prepararDatosCita($citaId);
            if (!$datos) {
                return false;
            }
            
            $emailService = new EmailService();
            
            // Email al paciente
            $enviado1 = $emailService->enviarCitaRechazada($datos);
            
            // Email al médico
            $enviado2 = $emailService->enviarCitaRechazadaMedico($datos, $datos['medico_email']);
            
            if ($enviado1 && $enviado2) {
                error_log("✅ Emails de rechazo enviados para cita #$citaId");
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando email de rechazo: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar email cuando se cancela una cita
     */
    public static function enviarEmailCitaCancelada($citaId) {
        try {
            $datos = self::prepararDatosCita($citaId);
            if (!$datos) {
                return false;
            }
            
            $emailService = new EmailService();
            
            // Email al paciente
            $enviado1 = $emailService->enviarCitaCancelada($datos);
            
            // Email al médico
            $enviado2 = $emailService->enviarCitaCanceladaMedico($datos, $datos['medico_email']);
            
            if ($enviado1 && $enviado2) {
                error_log("✅ Emails de cancelación enviados para cita #$citaId");
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando email de cancelación: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar email cuando se completa una cita
     */
    public static function enviarEmailCitaCompletada($citaId) {
        try {
            $datos = self::prepararDatosCita($citaId);
            if (!$datos) {
                return false;
            }
            
            $emailService = new EmailService();
            
            // Email al paciente (agradecimiento)
            $enviado1 = $emailService->enviarCitaCompletada($datos);
            
            // Email al médico (confirmación)
            $enviado2 = $emailService->enviarCitaCompletadaMedico($datos, $datos['medico_email']);
            
            if ($enviado1 && $enviado2) {
                error_log("✅ Emails de cita completada enviados para cita #$citaId");
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando email de completada: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar recordatorio de cita (para ejecutar con cron)
     */
    public static function enviarRecordatoriosCitas() {
        $db = getDB();
        
        // Obtener citas confirmadas para mañana
        $manana = date('Y-m-d', strtotime('+1 day'));
        
        $citas = $db->select(
            "SELECT id FROM citas 
             WHERE fecha_cita = ? 
             AND estado = 'confirmada'
             AND recordatorio_enviado = 0",
            [$manana]
        );
        
        $enviados = 0;
        foreach ($citas as $cita) {
            try {
                $datos = self::prepararDatosCita($cita['id']);
                if ($datos) {
                    $emailService = new EmailService();
                    if ($emailService->enviarRecordatorioCita($datos)) {
                        // Marcar recordatorio como enviado
                        $db->execute(
                            "UPDATE citas SET recordatorio_enviado = 1 WHERE id = ?",
                            [$cita['id']]
                        );
                        $enviados++;
                    }
                }
            } catch (Exception $e) {
                error_log("Error enviando recordatorio para cita #{$cita['id']}: " . $e->getMessage());
            }
        }
        
        error_log("✅ Recordatorios enviados: $enviados de " . count($citas));
        return $enviados;
    }
}