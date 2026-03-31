# Configuración de Servidor de Correo para doctorfrontera.com

## Opciones Disponibles

### Opción 1: Servicio SMTP Externo (Recomendado - Más Fácil)

#### A. SendGrid (Gratis hasta 100 emails/día)
1. Crear cuenta en: https://sendgrid.com
2. Verificar dominio: doctorfrontera.com
3. Generar API Key
4. Configurar en `EmailService.php`:
```php
$this->mailer->Host       = 'smtp.sendgrid.net';
$this->mailer->SMTPAuth   = true;
$this->mailer->Username   = 'apikey';
$this->mailer->Password   = 'TU_API_KEY_DE_SENDGRID';
$this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$this->mailer->Port       = 587;
```

#### B. Mailgun (Gratis hasta 5,000 emails/mes)
1. Crear cuenta en: https://www.mailgun.com
2. Verificar dominio: doctorfrontera.com
3. Obtener credenciales SMTP
4. Configurar en `EmailService.php`:
```php
$this->mailer->Host       = 'smtp.mailgun.org';
$this->mailer->SMTPAuth   = true;
$this->mailer->Username   = 'postmaster@doctorfrontera.com';
$this->mailer->Password   = 'TU_PASSWORD_DE_MAILGUN';
$this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$this->mailer->Port       = 587;
```

#### C. Amazon SES (Muy económico)
1. Crear cuenta AWS
2. Verificar dominio en SES
3. Crear credenciales SMTP
4. Configurar en `EmailService.php`

### Opción 2: Configurar Postfix como Servidor de Correo

#### Paso 1: Instalar y configurar Postfix
```bash
sudo apt-get update
sudo apt-get install -y postfix mailutils
```

#### Paso 2: Configurar Postfix para usar relay SMTP
```bash
# Editar configuración
sudo nano /etc/postfix/main.cf
```

Agregar/modificar:
```
myhostname = doctorfrontera.com
mydomain = doctorfrontera.com
relayhost = [smtp.sendgrid.net]:587
smtp_sasl_auth_enable = yes
smtp_sasl_password_maps = hash:/etc/postfix/sasl_passwd
smtp_sasl_security_options = noanonymous
smtp_tls_security_level = may
```

#### Paso 3: Crear archivo de credenciales
```bash
sudo nano /etc/postfix/sasl_passwd
```

Agregar:
```
[smtp.sendgrid.net]:587 apikey:TU_API_KEY_AQUI
```

#### Paso 4: Aplicar configuración
```bash
sudo postmap /etc/postfix/sasl_passwd
sudo chmod 600 /etc/postfix/sasl_passwd /etc/postfix/sasl_passwd.db
sudo systemctl restart postfix
```

### Opción 3: Configurar Servidor SMTP Propio

#### Requisitos:
1. **Registros DNS necesarios:**
   - MX record: `doctorfrontera.com. MX 10 mail.doctorfrontera.com.`
   - A record: `mail.doctorfrontera.com. A [IP_DEL_SERVIDOR]`
   - SPF record: `doctorfrontera.com. TXT "v=spf1 mx a ip4:[IP] ~all"`
   - DKIM record: (generar con OpenDKIM)
   - DMARC record: `_dmarc.doctorfrontera.com. TXT "v=DMARC1; p=none;"`

2. **Instalar y configurar:**
```bash
sudo apt-get install -y postfix dovecot-core dovecot-imapd opendkim opendkim-tools
```

3. **Configurar Postfix para recibir correos:**
   - Editar `/etc/postfix/main.cf`
   - Configurar virtual domains
   - Configurar mailboxes

4. **Configurar OpenDKIM para autenticación:**
   - Generar claves DKIM
   - Configurar DNS
   - Configurar Postfix para firmar correos

## Recomendación

**Para empezar rápido:** Usa SendGrid o Mailgun (Opción 1)
- Fácil de configurar
- No requiere configuración de DNS compleja
- Confiable y escalable
- Gratis para empezar

**Para producción:** Configura servidor propio (Opción 3)
- Control total
- Sin límites de terceros
- Requiere más configuración y mantenimiento

## Configuración Actual

El archivo `EmailService.php` está configurado para usar `localhost:25` (Postfix local).
Si Postfix está configurado como relay, funcionará automáticamente.

Para cambiar a un servicio externo, edita `config/EmailService.php` líneas 71-110.


