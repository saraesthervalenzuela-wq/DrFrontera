<?php
/**
 * Helper para Integración con Calendarios
 * Genera archivos .ics y enlaces de Google Calendar
 */

class CalendarHelper {
    
    /**
     * Generar archivo .ics para una cita
     * Compatible con Google Calendar, Outlook, Apple Calendar
     */
    public static function generarICS($citaData) {
        // Preparar fecha y hora en formato UTC
        $fechaInicio = $citaData['fecha_cita'] . ' ' . $citaData['hora_inicio'];
        $fechaFin = $citaData['fecha_cita'] . ' ' . $citaData['hora_fin'];
        
        $dtInicio = new DateTime($fechaInicio, new DateTimeZone('America/Tijuana'));
        $dtFin = new DateTime($fechaFin, new DateTimeZone('America/Tijuana'));
        
        // Convertir a UTC para el .ics
        $dtInicio->setTimezone(new DateTimeZone('UTC'));
        $dtFin->setTimezone(new DateTimeZone('UTC'));
        
        // Formato iCalendar: 20251028T150000Z
        $inicio = $dtInicio->format('Ymd\THis\Z');
        $fin = $dtFin->format('Ymd\THis\Z');
        $ahora = gmdate('Ymd\THis\Z');
        
        // Generar UID único
        $uid = 'cita-' . $citaData['cita_id'] . '-' . time() . '@doctorfrontera.vacunamex.com';
        
        // Preparar descripción
        $descripcion = self::prepararDescripcion($citaData);
        
        // Crear contenido .ics
        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//Doctor Frontera//Sistema de Citas//ES\r\n";
        $ics .= "CALSCALE:GREGORIAN\r\n";
        $ics .= "METHOD:REQUEST\r\n";
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "UID:" . $uid . "\r\n";
        $ics .= "DTSTAMP:" . $ahora . "\r\n";
        $ics .= "DTSTART:" . $inicio . "\r\n";
        $ics .= "DTEND:" . $fin . "\r\n";
        $ics .= "SUMMARY:" . self::escaparICS("Cita Médica - Dr. " . $citaData['medico_nombre']) . "\r\n";
        $ics .= "DESCRIPTION:" . self::escaparICS($descripcion) . "\r\n";
        $ics .= "LOCATION:" . self::escaparICS($citaData['direccion']) . "\r\n";
        $ics .= "STATUS:CONFIRMED\r\n";
        $ics .= "SEQUENCE:0\r\n";
        
        // Agregar alarma (recordatorio 1 hora antes)
        $ics .= "BEGIN:VALARM\r\n";
        $ics .= "TRIGGER:-PT1H\r\n";
        $ics .= "ACTION:DISPLAY\r\n";
        $ics .= "DESCRIPTION:Recordatorio: Cita médica en 1 hora\r\n";
        $ics .= "END:VALARM\r\n";
        
        $ics .= "END:VEVENT\r\n";
        $ics .= "END:VCALENDAR\r\n";
        
        return $ics;
    }
    
    /**
     * Generar enlace de Google Calendar
     */
    public static function generarEnlaceGoogleCalendar($citaData) {
        // Preparar fechas en formato Google Calendar
        $fechaInicio = $citaData['fecha_cita'] . ' ' . $citaData['hora_inicio'];
        $fechaFin = $citaData['fecha_cita'] . ' ' . $citaData['hora_fin'];
        
        $dtInicio = new DateTime($fechaInicio, new DateTimeZone('America/Tijuana'));
        $dtFin = new DateTime($fechaFin, new DateTimeZone('America/Tijuana'));
        
        // Formato Google: 20251028T150000
        $inicio = $dtInicio->format('Ymd\THis');
        $fin = $dtFin->format('Ymd\THis');
        
        // Preparar parámetros
        $params = [
            'action' => 'TEMPLATE',
            'text' => 'Cita Médica - Dr. ' . $citaData['medico_nombre'],
            'dates' => $inicio . '/' . $fin,
            'details' => self::prepararDescripcion($citaData),
            'location' => $citaData['direccion'],
            'ctz' => 'America/Tijuana'
        ];
        
        // Construir URL
        $url = 'https://calendar.google.com/calendar/render?' . http_build_query($params);
        
        return $url;
    }
    
    /**
     * Generar enlace de Outlook Calendar
     */
    public static function generarEnlaceOutlook($citaData) {
        $fechaInicio = $citaData['fecha_cita'] . ' ' . $citaData['hora_inicio'];
        $fechaFin = $citaData['fecha_cita'] . ' ' . $citaData['hora_fin'];
        
        $dtInicio = new DateTime($fechaInicio, new DateTimeZone('America/Tijuana'));
        $dtFin = new DateTime($fechaFin, new DateTimeZone('America/Tijuana'));
        
        $dtInicio->setTimezone(new DateTimeZone('UTC'));
        $dtFin->setTimezone(new DateTimeZone('UTC'));
        
        $params = [
            'path' => '/calendar/action/compose',
            'rru' => 'addevent',
            'subject' => 'Cita Médica - Dr. ' . $citaData['medico_nombre'],
            'startdt' => $dtInicio->format('Y-m-d\TH:i:s\Z'),
            'enddt' => $dtFin->format('Y-m-d\TH:i:s\Z'),
            'body' => self::prepararDescripcion($citaData),
            'location' => $citaData['direccion']
        ];
        
        return 'https://outlook.live.com/calendar/0/deeplink/compose?' . http_build_query($params);
    }
    
    /**
     * Generar enlace de Office 365 Calendar
     */
    public static function generarEnlaceOffice365($citaData) {
        $fechaInicio = $citaData['fecha_cita'] . ' ' . $citaData['hora_inicio'];
        $fechaFin = $citaData['fecha_cita'] . ' ' . $citaData['hora_fin'];
        
        $dtInicio = new DateTime($fechaInicio, new DateTimeZone('America/Tijuana'));
        $dtFin = new DateTime($fechaFin, new DateTimeZone('America/Tijuana'));
        
        $dtInicio->setTimezone(new DateTimeZone('UTC'));
        $dtFin->setTimezone(new DateTimeZone('UTC'));
        
        $params = [
            'path' => '/calendar/action/compose',
            'rru' => 'addevent',
            'subject' => 'Cita Médica - Dr. ' . $citaData['medico_nombre'],
            'startdt' => $dtInicio->format('Y-m-d\TH:i:s\Z'),
            'enddt' => $dtFin->format('Y-m-d\TH:i:s\Z'),
            'body' => self::prepararDescripcion($citaData),
            'location' => $citaData['direccion']
        ];
        
        return 'https://outlook.office.com/calendar/0/deeplink/compose?' . http_build_query($params);
    }
    
    /**
     * Guardar archivo .ics en el servidor
     */
    public static function guardarArchivoICS($citaData, $directorio = '/tmp') {
        $ics = self::generarICS($citaData);
        $filename = 'cita-' . $citaData['cita_id'] . '-' . time() . '.ics';
        $filepath = $directorio . '/' . $filename;
        
        file_put_contents($filepath, $ics);
        
        return [
            'filepath' => $filepath,
            'filename' => $filename
        ];
    }
    
    /**
     * Preparar descripción del evento
     */
    private static function prepararDescripcion($citaData) {
        $desc = "Cita Médica con " . $citaData['medico_nombre'] . "\n\n";
        $desc .= "Paciente: " . $citaData['paciente_nombre'] . "\n";
        $desc .= "Teléfono: " . $citaData['paciente_telefono'] . "\n";
        
        if (!empty($citaData['tipo_consulta'])) {
            $desc .= "Tipo: " . $citaData['tipo_consulta'] . "\n";
        }
        
        if (!empty($citaData['motivo_consulta'])) {
            $desc .= "Motivo: " . $citaData['motivo_consulta'] . "\n";
        }
        
        $desc .= "\nConsultorio: " . $citaData['consultorio'] . "\n";
        $desc .= "Dirección: " . $citaData['direccion'] . "\n\n";
        $desc .= "---\n";
        $desc .= "Sistema de citas Doctor Frontera\n";
        $desc .= "https://v1.doctorfrontera.vacunamex.com";
        
        return $desc;
    }
    
    /**
     * Escapar texto para formato iCalendar
     */
    private static function escaparICS($texto) {
        // Reemplazar saltos de línea
        $texto = str_replace(["\r\n", "\n", "\r"], "\\n", $texto);
        // Escapar comas, punto y coma, y backslashes
        $texto = str_replace(["\\", ",", ";"], ["\\\\", "\\,", "\\;"], $texto);
        // Limitar longitud de líneas a 75 caracteres (estándar iCalendar)
        return self::foldLine($texto);
    }
    
    /**
     * Dividir líneas largas según estándar iCalendar (max 75 chars)
     */
    private static function foldLine($texto, $maxLength = 75) {
        if (strlen($texto) <= $maxLength) {
            return $texto;
        }
        
        $result = '';
        $lines = str_split($texto, $maxLength);
        
        for ($i = 0; $i < count($lines); $i++) {
            if ($i > 0) {
                $result .= "\r\n "; // Espacio al inicio para continuar línea
            }
            $result .= $lines[$i];
        }
        
        return $result;
    }
    
    /**
     * Generar HTML con botones para agregar a calendario
     */
    public static function generarBotonesCalendario($citaData) {
        $googleUrl = self::generarEnlaceGoogleCalendar($citaData);
        $outlookUrl = self::generarEnlaceOutlook($citaData);
        $office365Url = self::generarEnlaceOffice365($citaData);
        
        $html = <<<HTML
<div style="margin: 25px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; text-align: center;">
    <p style="margin: 0 0 15px 0; font-weight: bold; color: #2c5282; font-size: 16px;">
        📅 Agregar a tu Calendario
    </p>
    <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
        <a href="{$googleUrl}" target="_blank" 
           style="display: inline-block; padding: 10px 20px; background: #4285f4; color: white; 
                  text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 14px;">
            📅 Google Calendar
        </a>
        <a href="{$outlookUrl}" target="_blank" 
           style="display: inline-block; padding: 10px 20px; background: #0078d4; color: white; 
                  text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 14px;">
            📆 Outlook
        </a>
        <a href="{$office365Url}" target="_blank" 
           style="display: inline-block; padding: 10px 20px; background: #d83b01; color: white; 
                  text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 14px;">
            📧 Office 365
        </a>
    </div>
    <p style="margin: 15px 0 0 0; font-size: 12px; color: #666;">
        O descarga el archivo adjunto .ics para usar con cualquier aplicación de calendario
    </p>
</div>
HTML;
        
        return $html;
    }
}