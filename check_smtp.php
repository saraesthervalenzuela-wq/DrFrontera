<?php
/**
 * Script para detectar configuración SMTP correcta
 * Subir a la raíz de tu proyecto y ejecutar en el navegador
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detector de Configuración SMTP</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c5282;
            border-bottom: 3px solid #2c5282;
            padding-bottom: 10px;
        }
        .success {
            color: green;
            font-weight: bold;
        }
        .error {
            color: red;
        }
        .warning {
            color: orange;
        }
        .info {
            background: #e3f2fd;
            padding: 15px;
            border-left: 4px solid #2196f3;
            margin: 20px 0;
            border-radius: 4px;
        }
        .server-test {
            background: #f9f9f9;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            border-left: 4px solid #ccc;
        }
        .server-test.success {
            border-left-color: #4caf50;
            background: #e8f5e9;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
        .copy-btn {
            background: #2c5282;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            margin-left: 10px;
        }
        .copy-btn:hover {
            background: #1a365d;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Detector de Configuración SMTP</h1>
        
        <div class="info">
            <strong>ℹ️ Este script te ayudará a encontrar la configuración SMTP correcta para tu servidor.</strong>
        </div>

        <h2>📊 Información del Servidor</h2>
        <?php
        $hostname = gethostname();
        $server_ip = $_SERVER['SERVER_ADDR'] ?? gethostbyname($hostname);
        $domain = $_SERVER['HTTP_HOST'];
        
        echo "<p><strong>Hostname:</strong> <code>$hostname</code></p>";
        echo "<p><strong>IP del Servidor:</strong> <code>$server_ip</code></p>";
        echo "<p><strong>Dominio Actual:</strong> <code>$domain</code></p>";
        ?>

        <h2>🔌 Probando Servidores SMTP</h2>
        <p>Detectando qué servidores SMTP están disponibles...</p>

        <?php
        // Lista de posibles servidores SMTP
        $possible_servers = [
            'localhost' => 'Servidor local',
            'mail.' . $domain => 'mail.' . $domain,
            'svgt223.serverneubox.com.mx' => 'Servidor principal del hosting',
            'mail.vacunamex.com' => 'mail.vacunamex.com',
            'mail.doctorfrontera.vacunamex.com' => 'mail.doctorfrontera.vacunamex.com',
            $hostname => 'Hostname del servidor'
        ];

        $working_servers = [];
        $ports_to_test = [25, 587, 465];

        foreach ($possible_servers as $server => $description) {
            echo "<div class='server-test'>";
            echo "<h3>🖥️ $description</h3>";
            echo "<p><strong>Host:</strong> <code>$server</code></p>";
            
            $server_working = false;
            
            foreach ($ports_to_test as $port) {
                echo "<p>Probando puerto $port... ";
                
                $connection = @fsockopen($server, $port, $errno, $errstr, 5);
                
                if ($connection) {
                    echo "<span class='success'>✅ ABIERTO Y FUNCIONANDO</span></p>";
                    fclose($connection);
                    $server_working = true;
                    
                    $working_servers[] = [
                        'host' => $server,
                        'port' => $port,
                        'description' => $description
                    ];
                } else {
                    echo "<span class='error'>❌ No disponible</span>";
                    echo " <span class='warning'>(Error: $errstr)</span></p>";
                }
            }
            
            if ($server_working) {
                echo "</div>";
                echo "<script>document.currentScript.previousElementSibling.classList.add('success');</script>";
            } else {
                echo "</div>";
            }
        }
        ?>

        <h2>✅ Resultados y Recomendaciones</h2>
        
        <?php if (empty($working_servers)): ?>
            <div class="info" style="background: #fff3cd; border-left-color: #ffc107;">
                <strong>⚠️ No se encontraron servidores SMTP accesibles</strong>
                <p>Esto puede deberse a:</p>
                <ul>
                    <li>Firewall bloqueando las conexiones</li>
                    <li>Puertos SMTP cerrados en el servidor</li>
                    <li>Necesitas contactar a tu proveedor de hosting</li>
                </ul>
                <p><strong>Solución temporal:</strong> Usa Gmail como servidor SMTP (ver abajo)</p>
            </div>
        <?php else: ?>
            <div class="info" style="background: #e8f5e9; border-left-color: #4caf50;">
                <strong>✅ Se encontraron <?php echo count($working_servers); ?> configuración(es) que funcionan</strong>
            </div>
            
            <h3>📋 Configuraciones Recomendadas para EmailService.php:</h3>
            
            <?php foreach ($working_servers as $index => $config): ?>
                <div class="server-test success">
                    <h4>Opción <?php echo $index + 1; ?>: <?php echo $config['description']; ?></h4>
                    <pre style="background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;"><code>private function configureSMTP() {
    try {
        $this->mailer->isSMTP();
        $this->mailer->Host       = '<?php echo $config['host']; ?>';
        $this->mailer->SMTPAuth   = true;
        $this->mailer->Username   = 'noreply@doctorfrontera.vacunamex.com';
        $this->mailer->Password   = 'TU_CONTRASEÑA_AQUI';
        <?php if ($config['port'] == 587): ?>
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        <?php elseif ($config['port'] == 465): ?>
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        <?php else: ?>
        $this->mailer->SMTPSecure = ''; // Sin encriptación
        <?php endif; ?>
        $this->mailer->Port       = <?php echo $config['port']; ?>;
        $this->mailer->CharSet    = 'UTF-8';
        
        $this->mailer->setFrom($this->from_email, $this->from_name);
        
        <?php if ($config['host'] == 'localhost' || $config['port'] == 25): ?>
        // Desactivar verificación SSL para localhost
        $this->mailer->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        <?php endif; ?>
    } catch (Exception $e) {
        error_log("Error configurando SMTP: " . $e->getMessage());
    }
}</code></pre>
                    <button class="copy-btn" onclick="copyConfig(<?php echo $index; ?>)">📋 Copiar Configuración</button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <h2>🔑 Siguiente Paso: Crear Cuenta de Email</h2>
        <div class="info">
            <p><strong>Antes de usar la configuración, necesitas:</strong></p>
            <ol>
                <li>Ir a <strong>cPanel → Email Accounts</strong></li>
                <li>Crear la cuenta: <code>noreply@doctorfrontera.vacunamex.com</code></li>
                <li>Guardar la contraseña que crees</li>
                <li>Usar esa contraseña en la configuración de arriba</li>
            </ol>
        </div>

        <h2>📧 Alternativa: Usar Gmail</h2>
        <div class="info">
            <p>Si los servidores locales no funcionan, puedes usar Gmail:</p>
            <ol>
                <li>Ve a: <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
                <li>Genera una contraseña de aplicación</li>
                <li>Usa esta configuración:</li>
            </ol>
            <pre style="background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;"><code>$this->mailer->Host       = 'smtp.gmail.com';
$this->mailer->Username   = 'tu-email@gmail.com';
$this->mailer->Password   = 'tu contraseña de aplicación';
$this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$this->mailer->Port       = 587;</code></pre>
        </div>

        <h2>🧪 Próximos Pasos</h2>
        <div class="info" style="background: #e3f2fd; border-left-color: #2196f3;">
            <ol>
                <li>✅ Copia una de las configuraciones recomendadas arriba</li>
                <li>✅ Pega en <code>/config/EmailService.php</code> (líneas 30-45)</li>
                <li>✅ Crea la cuenta de email en cPanel</li>
                <li>✅ Actualiza la contraseña en EmailService.php</li>
                <li>✅ Ejecuta de nuevo: <code>test_email.php</code></li>
            </ol>
        </div>

        <p style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee; color: #666; font-size: 14px;">
            <strong>⚠️ Importante:</strong> Elimina este archivo (check_smtp.php) después de usarlo por seguridad.
        </p>
    </div>

    <script>
        function copyConfig(index) {
            const codeBlocks = document.querySelectorAll('pre code');
            const code = codeBlocks[index].textContent;
            
            navigator.clipboard.writeText(code).then(() => {
                alert('✅ Configuración copiada al portapapeles!\n\nAhora pégala en EmailService.php');
            }).catch(err => {
                alert('❌ Error copiando. Por favor copia manualmente.');
            });
        }
    </script>
</body>
</html>