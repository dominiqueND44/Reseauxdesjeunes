#!/usr/bin/env bash
# =============================================================================
#  Importe le contenu du site (base MySQL + fichiers envoyés : images, PDF,
#  vidéos) sur le serveur. À lancer APRÈS installer-serveur.sh.
#
#     sudo bash importer-donnees.sh rjpamgf.sql storage-public.tgz
#
#  ATTENTION : remplace tout le contenu actuel du site en ligne.
#  Une sauvegarde de l'existant est faite avant dans /root/sauvegardes-rjpamgf/.
# =============================================================================
set -euo pipefail

API_DIR=/var/www/rjpamgf/rjpamgf-api
SQL=${1:?Usage : sudo bash importer-donnees.sh fichier.sql storage-public.tgz}
TGZ=${2:?Usage : sudo bash importer-donnees.sh fichier.sql storage-public.tgz}

[[ $EUID -eq 0 ]] || { echo "Lancez avec sudo."; exit 1; }
[[ -f "$SQL" && -f "$TGZ" ]] || { echo "Fichier introuvable : $SQL ou $TGZ"; exit 1; }

read -rp "Remplacer TOUT le contenu du site en ligne par ces fichiers ? (oui/non) " OK
[[ "$OK" == "oui" ]] || { echo "Annulé."; exit 0; }

DATE=$(date +%Y-%m-%d-%H%M)
mkdir -p /root/sauvegardes-rjpamgf
echo "==> Sauvegarde de l'existant"
mysqldump --single-transaction rjpamgf > /root/sauvegardes-rjpamgf/rjpamgf-$DATE.sql
tar -czf /root/sauvegardes-rjpamgf/storage-public-$DATE.tgz -C $API_DIR/storage/app public

echo "==> Import de la base"
mysql -e "DROP DATABASE rjpamgf; CREATE DATABASE rjpamgf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql rjpamgf < "$SQL"

echo "==> Import des fichiers"
STAGE=$(mktemp -d)
tar -xzf "$TGZ" -C "$STAGE"
SRC="$STAGE"; [[ -d "$STAGE/public" ]] && SRC="$STAGE/public"
rsync -a --delete --exclude .gitignore "$SRC"/ $API_DIR/storage/app/public/
rm -rf "$STAGE"
chown -R www-data:www-data $API_DIR/storage

echo "==> Migrations éventuelles et vidage des caches"
cd $API_DIR
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
chown -R www-data:www-data $API_DIR/storage $API_DIR/bootstrap/cache

echo "Terminé. Ancienne version sauvegardée dans /root/sauvegardes-rjpamgf/ ($DATE)."
