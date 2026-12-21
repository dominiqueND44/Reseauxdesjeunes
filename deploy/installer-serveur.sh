#!/usr/bin/env bash
# =============================================================================
#  Installation complète du site RJPAMGF/ME sur un serveur Ubuntu 24.04
#  (Oracle Cloud « Always Free », Ampere A1 ou VM.Standard.E2.1.Micro)
#
#  Installe : Nginx, PHP 8.4, MySQL 8, Composer, Node 22, Certbot (HTTPS)
#  Déploie  : l'API Laravel (rjpamgf-api) et le site React (rjpamgf-site)
#
#  Utilisation, sur le serveur :
#     sudo bash installer-serveur.sh
#  Le script pose ses questions (domaines, e-mail...). Il peut être relancé
#  sans risque : ce qui est déjà fait est conservé.
# =============================================================================
set -euo pipefail

APP_DIR=/var/www/rjpamgf
API_DIR=$APP_DIR/rjpamgf-api
SITE_DIR=$APP_DIR/rjpamgf-site
SECRETS=/root/rjpamgf-secrets.txt
REPO_URL_DEFAULT=https://github.com/dominiqueND44/Reseauxdesjeunes.git

etape() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
info()  { printf '    %s\n' "$*"; }
alerte(){ printf '\033[1;33m[!] %s\033[0m\n' "$*"; }

if [[ $EUID -ne 0 ]]; then
    echo "Lancez ce script avec sudo : sudo bash $0"; exit 1
fi
export DEBIAN_FRONTEND=noninteractive

# --------------------------------------------------------------------------
etape "Questions"
IP_PUBLIQUE=$(curl -fsS --max-time 10 https://api.ipify.org || true)
info "Adresse IP publique détectée : ${IP_PUBLIQUE:-inconnue}"
IP_TIRETS=${IP_PUBLIQUE//./-}

echo
echo "  Domaine du site public. Laissez vide si vous n'avez pas encore de nom de domaine :"
echo "  une adresse gratuite basée sur l'IP sera utilisée (${IP_TIRETS}.sslip.io)."
read -rp "  Domaine du site (ex. reseaudesjeunes-mgf-me.org) : " SITE_DOMAIN
if [[ -z "$SITE_DOMAIN" ]]; then
    SITE_DOMAIN="${IP_TIRETS}.sslip.io"
    API_DOMAIN="api.${IP_TIRETS}.sslip.io"
else
    read -rp "  Domaine de l'API et de l'administration [api.${SITE_DOMAIN}] : " API_DOMAIN
    API_DOMAIN=${API_DOMAIN:-api.$SITE_DOMAIN}
fi
read -rp "  Votre e-mail (avis Let's Encrypt pour le HTTPS) : " LE_EMAIL
read -rp "  Adresse du dépôt Git [$REPO_URL_DEFAULT] : " REPO_URL
REPO_URL=${REPO_URL:-$REPO_URL_DEFAULT}
info "Site : https://$SITE_DOMAIN   |   API + admin : https://$API_DOMAIN"

# --------------------------------------------------------------------------
etape "Mise à jour du système et mémoire d'échange (swap 2 Go)"
apt-get update -y
apt-get upgrade -y
apt-get install -y software-properties-common curl git unzip ca-certificates gnupg \
    nginx mysql-server rsync certbot python3-certbot-nginx netfilter-persistent iptables-persistent
if ! swapon --show | grep -q /swapfile; then
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi
timedatectl set-timezone Africa/Dakar || true

# --------------------------------------------------------------------------
etape "Pare-feu du serveur : ouverture des ports 80 et 443"
# Les images Ubuntu d'Oracle bloquent tout sauf SSH dans iptables : on insère
# les règles AVANT la règle de rejet, puis on les enregistre.
for PORT in 80 443; do
    if ! iptables -C INPUT -p tcp --dport $PORT -m conntrack --ctstate NEW -j ACCEPT 2>/dev/null; then
        POS=$(iptables -L INPUT --line-numbers -n | awk '$2=="REJECT"{print $1; exit}')
        iptables -I INPUT "${POS:-1}" -p tcp --dport $PORT -m conntrack --ctstate NEW -j ACCEPT
    fi
done
netfilter-persistent save

# --------------------------------------------------------------------------
etape "PHP 8.4"
if ! command -v php8.4 >/dev/null; then
    add-apt-repository -y ppa:ondrej/php
    apt-get update -y
fi
apt-get install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl \
    php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath php8.4-opcache
# Envoi de vidéos jusqu'à 200 Mo depuis l'administration
cat > /etc/php/8.4/fpm/conf.d/99-rjpamgf.ini <<'INI'
upload_max_filesize = 210M
post_max_size = 220M
memory_limit = 256M
max_execution_time = 300
max_input_time = 300
expose_php = Off
INI
systemctl restart php8.4-fpm

etape "Composer"
if ! command -v composer >/dev/null; then
    EXPECTED=$(curl -fsS https://composer.github.io/installer.sig)
    php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
    ACTUAL=$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
    [[ "$EXPECTED" == "$ACTUAL" ]] || { echo "Signature Composer invalide"; exit 1; }
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
fi

etape "Node.js 22 (pour construire le site React)"
if ! node -v 2>/dev/null | grep -q '^v22'; then
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y nodejs
fi

# --------------------------------------------------------------------------
etape "Base de données MySQL"
touch $SECRETS && chmod 600 $SECRETS
DB_PASS=$(grep '^DB_PASSWORD=' $SECRETS 2>/dev/null | cut -d= -f2- || true)
if [[ -z "$DB_PASS" ]]; then
    DB_PASS=$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-24)
    echo "DB_PASSWORD=$DB_PASS" >> $SECRETS
fi
mysql <<SQL
CREATE DATABASE IF NOT EXISTS rjpamgf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'rjpamgf'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER 'rjpamgf'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON rjpamgf.* TO 'rjpamgf'@'localhost';
FLUSH PRIVILEGES;
SQL

# --------------------------------------------------------------------------
etape "Récupération du code"
if [[ -d $APP_DIR/.git ]]; then
    git -C $APP_DIR pull --ff-only
else
    info "Si le dépôt est privé, Git demandera votre nom d'utilisateur GitHub et un"
    info "« personal access token » (pas votre mot de passe) comme mot de passe."
    git clone "$REPO_URL" $APP_DIR
fi

# --------------------------------------------------------------------------
etape "API Laravel"
cd $API_DIR
[[ -f .env ]] || cp .env.example .env
set_env() {   # set_env CLE valeur : remplace ou ajoute la ligne dans .env
    local key=$1 value=$2
    if grep -qE "^#?\s*${key}=" .env; then
        sed -i -E "s|^#?\s*${key}=.*|${key}=${value//|/\\|}|" .env
    else
        echo "${key}=${value}" >> .env
    fi
}
set_env APP_NAME '"RJPAMGF/ME"'
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "https://$API_DOMAIN"
set_env APP_LOCALE fr
set_env APP_FALLBACK_LOCALE fr
set_env APP_TIMEZONE Africa/Dakar
set_env LOG_LEVEL warning
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE rjpamgf
set_env DB_USERNAME rjpamgf
set_env DB_PASSWORD "$DB_PASS"
set_env FRONT_URL "https://$SITE_DOMAIN"
set_env CORS_ALLOWED_ORIGINS "https://$SITE_DOMAIN,https://www.$SITE_DOMAIN"
set_env SESSION_SECURE_COOKIE true
grep -q '^MAIL_MAILER=' .env || set_env MAIL_MAILER log

chown -R www-data:www-data $API_DIR/storage $API_DIR/bootstrap/cache
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
grep -qE '^APP_KEY=base64:' .env || php artisan key:generate --force
php artisan storage:link --force
php artisan migrate --force
php artisan optimize
chown -R www-data:www-data $API_DIR/storage $API_DIR/bootstrap/cache

# Tâches planifiées de Laravel (nettoyage mensuel des statistiques)
echo "* * * * * www-data cd $API_DIR && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/rjpamgf

# --------------------------------------------------------------------------
etape "Site React"
cd $SITE_DIR
echo "VITE_API_URL=https://$API_DOMAIN/api" > .env.production.local
npm ci --no-audit --no-fund
npm run build

# --------------------------------------------------------------------------
etape "Nginx"
cat > /etc/nginx/sites-available/rjpamgf <<NGINX
# Site public React
server {
    listen 80;
    server_name $SITE_DOMAIN www.$SITE_DOMAIN;
    root $SITE_DIR/dist;
    index index.html;

    # Le français est la langue par défaut, sans préfixe
    location = /fr  { return 301 /; }
    location ^~ /fr/ { rewrite ^/fr/(.*)\$ /\$1 permanent; }

    location /assets/ { expires 1y; add_header Cache-Control "public, immutable"; try_files \$uri =404; }
    location / { try_files \$uri \$uri/ /index.html; }
    location = /index.html { add_header Cache-Control "no-cache"; }

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;
}

# API Laravel + administration
server {
    listen 80;
    server_name $API_DOMAIN;
    root $API_DIR/public;
    index index.php;
    client_max_body_size 220M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }
    location /storage/ { expires 30d; try_files \$uri =404; }

    location ~ ^/index\.php(/|\$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 300;
    }
    location ~ /\.(?!well-known).* { deny all; }

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;
}
NGINX
ln -sf /etc/nginx/sites-available/rjpamgf /etc/nginx/sites-enabled/rjpamgf
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

# --------------------------------------------------------------------------
etape "HTTPS (Let's Encrypt)"
DOMAINES=(-d "$SITE_DOMAIN" -d "$API_DOMAIN")
# www. uniquement s'il pointe bien vers ce serveur
if [[ "$(getent ahostsv4 "www.$SITE_DOMAIN" | awk 'NR==1{print $1}')" == "$IP_PUBLIQUE" ]]; then
    DOMAINES+=(-d "www.$SITE_DOMAIN")
fi
if certbot --nginx --non-interactive --agree-tos --redirect -m "$LE_EMAIL" "${DOMAINES[@]}"; then
    HTTPS_OK=1
else
    HTTPS_OK=0
    alerte "Le certificat HTTPS n'a pas pu être obtenu. Vérifiez que les domaines pointent"
    alerte "vers $IP_PUBLIQUE et que les ports 80/443 sont ouverts dans Oracle Cloud"
    alerte "(Security List), puis relancez :  sudo certbot --nginx ${DOMAINES[*]}"
fi

# --------------------------------------------------------------------------
etape "Terminé"
info "Site public        : https://$SITE_DOMAIN"
info "Administration     : https://$API_DOMAIN/admin"
info "Mot de passe MySQL : dans $SECRETS (lisible seulement par root)"
info ""
info "Étape suivante : importer la base et les fichiers avec"
info "   sudo bash $APP_DIR/deploy/importer-donnees.sh rjpamgf.sql storage-public.tgz"
[[ $HTTPS_OK == 1 ]] || alerte "HTTPS à finaliser (voir plus haut)."
