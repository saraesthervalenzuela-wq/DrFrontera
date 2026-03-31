<?php
/**
 * CiplasticWebhook.php
 *
 * Envía webhooks a Ciplastic CRM (GoHighLevel) cada vez que se crea,
 * confirma o cancela una cita del Dr. Hermes Avila Pelayo.
 *
 * INSTALACIÓN:
 * 1. Copiar este archivo a /config/CiplasticWebhook.php
 * 2. Agregar las constantes en /config/config.php (ver abajo)
 * 3. Agregar require_once en config.php
 * 4. Agregar las llamadas en los archivos indicados
 */

class CiplasticWebhook
{
    // ============================================
    // CONFIGURACIÓN - Agregar en config/config.php:
    //
    // define('CIPLASTIC_WEBHOOK_URL', 'https://qepnjoczsqrwdpkgvubi.supabase.co/functions/v1/webhook-cita');
    // define('CIPLASTIC_WEBHOOK_SECRET', 'ciplastic_drfrontera_2026');
    // define('CIPLASTIC_MEDICO_ID', 2); // ID del Dr. Hermes Avila Pelayo en tabla medicos
    // ============================================

    /**
     * Enviar webhook cuando se CREA una cita
     */
    public static function citaCreada($citaId)
    {
        return self::enviarWebhook('cita_creada', $citaId);
    }

    /**
     * Enviar webhook cuando se CONFIRMA una cita
     */
    public static function citaConfirmada($citaId)
    {
        return self::enviarWebhook('cita_confirmada', $citaId);
    }

    /**
     * Enviar webhook cuando se CANCELA una cita
     */
    public static function citaCancelada($citaId)
    {
        return self::enviarWebhook('cita_cancelada', $citaId);
    }

    /**
     * Enviar webhook cuando se COMPLETA una cita
     */
    public static function citaCompletada($citaId)
    {
        return self::enviarWebhook('cita_completada', $citaId);
    }

    /**
     * Lógica principal: consulta la cita de la BD y encola el webhook
     * (El envío real lo hace n8n Cloud vía /api/ciplastic-queue.php)
     */
    private static function enviarWebhook($evento, $citaId)
    {
        try {
            if (!defined('CIPLASTIC_WEBHOOK_URL') || !defined('CIPLASTIC_WEBHOOK_SECRET')) {
                error_log("[CiplasticWebhook] Constantes no definidas. Revisar config.php");
                return false;
            }

            $cita = self::obtenerCita($citaId);
            if (!$cita) {
                error_log("[CiplasticWebhook] Cita no encontrada: $citaId");
                return false;
            }

            if (defined('CIPLASTIC_MEDICO_ID') && (int)$cita['medico_id'] !== (int)CIPLASTIC_MEDICO_ID) {
                return true;
            }

            $payload = [
                'evento' => $evento,
                'cita' => [
                    'id'          => (string)$cita['id'],
                    'fecha'       => $cita['fecha_cita'],
                    'hora_inicio' => substr($cita['hora_inicio'], 0, 5),
                    'hora_fin'    => substr($cita['hora_fin'], 0, 5),
                    'tipo'        => $cita['tipo_consulta'] ?? 'presencial',
                    'estatus'     => $cita['estado'] ?? 'pendiente',
                ],
                'paciente' => [
                    'nombre'   => trim(($cita['paciente_nombre'] ?? '') . ' ' . ($cita['paciente_apellido'] ?? '')),
                    'telefono' => $cita['paciente_telefono'] ?? '',
                    'email'    => $cita['paciente_email'] ?? '',
                ],
                'medico' => [
                    'id'     => (string)$cita['medico_id'],
                    'nombre' => 'Hermes Avila Pelayo',
                ],
            ];

            return self::encolarWebhook($evento, $citaId, $payload);

        } catch (Exception $e) {
            error_log("[CiplasticWebhook] Excepción: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Guarda el webhook en la cola (tabla ciplastic_webhook_queue)
     * para que n8n Cloud lo procese y envíe a Supabase
     */
    private static function encolarWebhook($tipo, $citaId, $payload)
    {
        try {
            $db = getDB();
            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $firma = hash_hmac('sha256', $payloadJson, CIPLASTIC_WEBHOOK_SECRET);
            $db->execute(
                "INSERT INTO ciplastic_webhook_queue (tipo, cita_id, payload, payload_raw, firma, estado) VALUES (?, ?, ?, ?, ?, 'pendiente')",
                [$tipo, $citaId, $payloadJson, $payloadJson, $firma]
            );
            error_log("[CiplasticWebhook] Encolado - Tipo: $tipo, Cita: $citaId, Firma: $firma");
            return true;
        } catch (Exception $e) {
            error_log("[CiplasticWebhook] Error al encolar: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Consultar horarios disponibles del Dr. Hermes en Ciplastic CRM
     *
     * @param string $fecha Fecha en formato YYYY-MM-DD
     * @param string|null $fechaFin Fecha fin opcional para consultar un rango
     * @return array|null Array de slots por fecha, o null si hubo error
     */
    /**
     * Consultar horarios disponibles del Dr. Hermes en Ciplastic CRM
     *
     * NOTA: Como el servidor no puede hacer HTTPS saliente, los slots
     * se consultan desde la tabla ciplastic_slots_cache (actualizada por n8n).
     * Si no hay cache, retorna null (se muestran horarios normales como fallback).
     */
    public static function obtenerSlotsDisponibles($fecha, $fechaFin = null)
    {
        try {
            $db = getDB();
            $cache = $db->selectOne(
                "SELECT slots_data, updated_at FROM ciplastic_slots_cache WHERE fecha = ? AND updated_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)",
                [$fecha]
            );
            if ($cache && $cache['slots_data']) {
                $data = json_decode($cache['slots_data'], true);
                return $data;
            }
            // Sin cache reciente, retornar null (fallback a horarios normales)
            return null;
        } catch (Exception $e) {
            error_log("[CiplasticWebhook] Error consultando slots cache: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Consulta los datos de la cita desde la BD
     * Usa la clase Database de Doctor Frontera (getDB())
     */
    private static function obtenerCita($citaId)
    {
        try {
            // Usar la clase Database de Doctor Frontera
            if (function_exists('getDB')) {
                $db = getDB();
                $pdo = $db->getConnection();
            } else {
                // Fallback: incluir database.php si no está cargado
                require_once __DIR__ . '/database.php';
                if (function_exists('getDB')) {
                    $db = getDB();
                    $pdo = $db->getConnection();
                } else {
                    error_log("[CiplasticWebhook] No se encontró getDB()");
                    return null;
                }
            }

            $stmt = $pdo->prepare("
                SELECT id, medico_id, fecha_cita, hora_inicio, hora_fin,
                       paciente_nombre, paciente_apellido, paciente_telefono,
                       paciente_email, tipo_consulta, estado
                FROM citas
                WHERE id = ?
            ");
            $stmt->execute([$citaId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("[CiplasticWebhook] Error BD: " . $e->getMessage());
            return null;
        }
    }
}
