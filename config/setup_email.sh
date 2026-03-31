#!/bin/bash
# Script para configurar servidor de correo para doctorfrontera.com

echo "=== Configuración de Servidor de Correo ==="
echo ""
echo "Este script te ayudará a configurar el servidor de correo."
echo ""

# Verificar si Postfix está instalado
if ! command -v postfix &> /dev/null; then
    echo "Instalando Postfix..."
    sudo apt-get update
    sudo apt-get install -y postfix mailutils
fi

echo ""
echo "Opciones disponibles:"
echo "1. Configurar Postfix con SendGrid (Recomendado - Gratis hasta 100 emails/día)"
echo "2. Configurar Postfix con Mailgun (Gratis hasta 5,000 emails/mes)"
echo "3. Configurar Postfix con servidor SMTP personalizado"
echo "4. Solo configurar Postfix básico (sin relay)"
echo ""
read -p "Selecciona una opción (1-4): " opcion

case $opcion in
    1)
        echo ""
        echo "=== Configuración con SendGrid ==="
        echo "1. Crea una cuenta en https://sendgrid.com"
        echo "2. Verifica tu dominio doctorfrontera.com"
        echo "3. Genera un API Key"
        echo ""
        read -p "Ingresa tu API Key de SendGrid: " api_key
        
        # Configurar Postfix
        sudo postconf -e "myhostname = doctorfrontera.com"
        sudo postconf -e "mydomain = doctorfrontera.com"
        sudo postconf -e "relayhost = [smtp.sendgrid.net]:587"
        sudo postconf -e "smtp_sasl_auth_enable = yes"
        sudo postconf -e "smtp_sasl_password_maps = hash:/etc/postfix/sasl_passwd"
        sudo postconf -e "smtp_sasl_security_options = noanonymous"
        sudo postconf -e "smtp_tls_security_level = may"
        sudo postconf -e "smtp_tls_note_starttls_offer = yes"
        
        # Crear archivo de credenciales
        echo "[smtp.sendgrid.net]:587 apikey:${api_key}" | sudo tee /etc/postfix/sasl_passwd
        sudo postmap /etc/postfix/sasl_passwd
        sudo chmod 600 /etc/postfix/sasl_passwd /etc/postfix/sasl_passwd.db
        
        echo ""
        echo "✅ Postfix configurado con SendGrid"
        echo ""
        echo "Ahora configura EmailService.php con:"
        echo "Host: smtp.sendgrid.net"
        echo "Username: apikey"
        echo "Password: ${api_key}"
        echo "Port: 587"
        ;;
        
    2)
        echo ""
        echo "=== Configuración con Mailgun ==="
        echo "1. Crea una cuenta en https://www.mailgun.com"
        echo "2. Verifica tu dominio doctorfrontera.com"
        echo "3. Obtén las credenciales SMTP"
        echo ""
        read -p "Ingresa tu username SMTP (postmaster@doctorfrontera.com): " smtp_user
        read -p "Ingresa tu password SMTP: " smtp_pass
        
        # Configurar Postfix
        sudo postconf -e "myhostname = doctorfrontera.com"
        sudo postconf -e "mydomain = doctorfrontera.com"
        sudo postconf -e "relayhost = [smtp.mailgun.org]:587"
        sudo postconf -e "smtp_sasl_auth_enable = yes"
        sudo postconf -e "smtp_sasl_password_maps = hash:/etc/postfix/sasl_passwd"
        sudo postconf -e "smtp_sasl_security_options = noanonymous"
        sudo postconf -e "smtp_tls_security_level = may"
        sudo postconf -e "smtp_tls_note_starttls_offer = yes"
        
        # Crear archivo de credenciales
        echo "[smtp.mailgun.org]:587 ${smtp_user}:${smtp_pass}" | sudo tee /etc/postfix/sasl_passwd
        sudo postmap /etc/postfix/sasl_passwd
        sudo chmod 600 /etc/postfix/sasl_passwd /etc/postfix/sasl_passwd.db
        
        echo ""
        echo "✅ Postfix configurado con Mailgun"
        echo ""
        echo "Ahora configura EmailService.php con:"
        echo "Host: smtp.mailgun.org"
        echo "Username: ${smtp_user}"
        echo "Password: ${smtp_pass}"
        echo "Port: 587"
        ;;
        
    3)
        echo ""
        echo "=== Configuración con Servidor SMTP Personalizado ==="
        read -p "Ingresa el servidor SMTP (ej: smtp.tudominio.com): " smtp_host
        read -p "Ingresa el puerto (587 o 465): " smtp_port
        read -p "Ingresa el username: " smtp_user
        read -sp "Ingresa el password: " smtp_pass
        echo ""
        
        # Configurar Postfix
        sudo postconf -e "myhostname = doctorfrontera.com"
        sudo postconf -e "mydomain = doctorfrontera.com"
        sudo postconf -e "relayhost = [${smtp_host}]:${smtp_port}"
        sudo postconf -e "smtp_sasl_auth_enable = yes"
        sudo postconf -e "smtp_sasl_password_maps = hash:/etc/postfix/sasl_passwd"
        sudo postconf -e "smtp_sasl_security_options = noanonymous"
        sudo postconf -e "smtp_tls_security_level = may"
        sudo postconf -e "smtp_tls_note_starttls_offer = yes"
        
        # Crear archivo de credenciales
        echo "[${smtp_host}]:${smtp_port} ${smtp_user}:${smtp_pass}" | sudo tee /etc/postfix/sasl_passwd
        sudo postmap /etc/postfix/sasl_passwd
        sudo chmod 600 /etc/postfix/sasl_passwd /etc/postfix/sasl_passwd.db
        
        echo ""
        echo "✅ Postfix configurado con ${smtp_host}"
        ;;
        
    4)
        echo ""
        echo "=== Configuración Básica de Postfix ==="
        sudo postconf -e "myhostname = doctorfrontera.com"
        sudo postconf -e "mydomain = doctorfrontera.com"
        sudo postconf -e "inet_interfaces = loopback-only"
        sudo postconf -e "inet_protocols = ipv4"
        echo ""
        echo "⚠️  Nota: Esta configuración solo funcionará para correos locales."
        echo "Para enviar correos externos, necesitas configurar un relay SMTP."
        ;;
        
    *)
        echo "Opción inválida"
        exit 1
        ;;
esac

# Reiniciar Postfix
echo ""
echo "Reiniciando Postfix..."
sudo systemctl restart postfix

# Verificar estado
echo ""
echo "Estado de Postfix:"
sudo systemctl status postfix --no-pager | head -5

echo ""
echo "✅ Configuración completada!"
echo ""
echo "Para probar el envío de correos, ejecuta:"
echo "php test_email.php"


