#!/usr/bin/env bash
# ==============================================================================
# setup-lamp.sh — Instalador automatizado para Domótica & Electricidad
# Target: Ubuntu 22.04 LTS (Oracle Cloud Free Tier VM.Standard.A1.Flex)
# Uso:   sudo bash setup-lamp.sh
# ==============================================================================

set -euo pipefail

# --- Colores para output ---
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

log()  { echo -e "${GREEN}[+]${NC} $1"; }
warn() { echo -e "${YELLOW}[!]${NC} $1"; }
err()  { echo -e "${RED}[x]${NC} $1"; exit 1; }

[[ $EUID -eq 0 ]] || err "Este script debe ejecutarse con sudo."

# --- 1. Actualizar sistema ---
log "Actualizando paquetes del sistema..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -y && apt-get upgrade -y

# --- 2. Instalar stack LAMP ---
log "Instalando Apache, MySQL, PHP y extensiones..."
apt-get install -y \
    apache2 \
    mysql-server \
    php libapache2-mod-php php-mysql php-mbstring php-gd php-xml php-curl \
    unzip git certbot python3-certbot-apache \
    ufw

# --- 3. Habilitar módulos de Apache ---
log "Habilitando mod_rewrite, headers y expires..."
a2enmod rewrite headers expires deflate > /dev/null

# --- 4. Configurar firewall ---
log "Configurando UFW (puertos 22, 80, 443)..."
ufw allow OpenSSH
ufw allow 'Apache Full'
yes | ufw enable || true

# --- 5. Crear estructura del proyecto ---
PROJECT_DIR="/var/www/domotica"
log "Creando directorio del proyecto en $PROJECT_DIR ..."
mkdir -p "$PROJECT_DIR"
chown -R www-data:www-data "$PROJECT_DIR"
chmod -R 755 "$PROJECT_DIR"

# --- 6. Configurar VirtualHost ---
VHOST_FILE="/etc/apache2/sites-available/domotica.conf"
log "Creando VirtualHost en $VHOST_FILE ..."
cat > "$VHOST_FILE" <<'EOF'
<VirtualHost *:80>
    ServerAdmin admin@localhost
    DocumentRoot /var/www/domotica

    <Directory /var/www/domotica>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Variables de entorno (se completan en .env)
    SetEnv DB_HOST "localhost"
    SetEnv DB_NAME "domotica_electricidad"
    SetEnv DB_USER "domotica_user"
    SetEnv DB_PASSWORD "CAMBIAR_ESTO"
    SetEnv DB_CHARSET "utf8mb4"

    ErrorLog ${APACHE_LOG_DIR}/domotica-error.log
    CustomLog ${APACHE_LOG_DIR}/domotica-access.log combined
</VirtualHost>
EOF

a2dissite 000-default.conf > /dev/null || true
a2ensite domotica.conf > /dev/null
systemctl reload apache2

# --- 7. Generar contraseña aleatoria para MySQL ---
DB_PASS=$(openssl rand -base64 16 | tr -dc 'A-Za-z0-9' | head -c 20)
log "Contraseña generada para MySQL: $DB_PASS (guárdala)"

# --- 8. Crear DB y usuario ---
log "Creando base de datos y usuario MySQL..."
mysql <<SQL
CREATE DATABASE IF NOT EXISTS domotica_electricidad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'domotica_user'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON domotica_electricidad.* TO 'domotica_user'@'localhost';
FLUSH PRIVILEGES;
SQL

# --- 9. Crear .env con valores reales ---
ENV_FILE="$PROJECT_DIR/.env"
log "Creando .env en $ENV_FILE ..."
cat > "$ENV_FILE" <<EOF
DB_HOST=localhost
DB_NAME=domotica_electricidad
DB_USER=domotica_user
DB_PASSWORD=$DB_PASS
DB_CHARSET=utf8mb4
EOF
chown www-data:www-data "$ENV_FILE"
chmod 600 "$ENV_FILE"

# --- 10. Actualizar VirtualHost con la contraseña real ---
sed -i "s/CAMBIAR_ESTO/$DB_PASS/" "$VHOST_FILE"
systemctl reload apache2

echo ""
log "=========================================="
log "Stack LAMP instalado y configurado."
log "  Proyecto:    $PROJECT_DIR"
log "  DB:          domotica_electricidad"
log "  DB User:     domotica_user"
log "  DB Password: $DB_PASS"
log "=========================================="
echo ""
warn "SIGUIENTE PASO:"
echo "  1. Clona tu repositorio en $PROJECT_DIR:"
echo "     sudo -u www-data git clone <URL> $PROJECT_DIR"
echo "  2. Importa el esquema:"
echo "     mysql -u domotica_user -p domotica_electricidad < $PROJECT_DIR/schema.sql"
echo "  3. (Opcional) Configura HTTPS con: sudo certbot --apache -d tudominio.com"
echo ""
