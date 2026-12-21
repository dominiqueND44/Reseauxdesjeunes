#!/usr/bin/env bash
# =============================================================================
#  Met en ligne la dernière version du code poussée sur GitHub (branche main).
#  Ne touche pas au contenu (base, images) saisi dans l'administration.
#
#     sudo bash /var/www/rjpamgf/deploy/mettre-a-jour.sh
# =============================================================================
set -euo pipefail

APP_DIR=/var/www/rjpamgf
[[ $EUID -eq 0 ]] || { echo "Lancez avec sudo."; exit 1; }

echo "==> Récupération du code"
git -C $APP_DIR pull --ff-only

echo "==> API Laravel"
cd $APP_DIR/rjpamgf-api
php artisan down --retry=30 || true
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
php artisan up

echo "==> Site React"
cd $APP_DIR/rjpamgf-site
npm ci --no-audit --no-fund
npm run build

systemctl reload php8.4-fpm nginx
echo "Mise à jour terminée."
