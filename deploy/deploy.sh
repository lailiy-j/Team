#!/usr/bin/env bash
# Update website ke versi terbaru dari GitHub. Dijalankan DI SERVER sebagai azureuser:
#   cd /var/www/abadi-makmur && bash deploy/deploy.sh          (branch be, default)
#   cd /var/www/abadi-makmur && bash deploy/deploy.sh main     (branch lain)
# Aman diulang. Migrasi hanya menambah tabel/kolom (tidak pernah migrate:fresh).
#
# Hak akses: kode milik azureuser, grup www-data (PHP-FPM).
# Perintah artisan dijalankan sebagai www-data supaya file cache/log bisa ditulis website.
set -euo pipefail

APP_DIR=/var/www/abadi-makmur
BRANCH=${1:-be}
ARTISAN="sudo -u www-data php artisan"

cd "$APP_DIR"

perbaiki_hak_akses() {
    sudo chown -R azureuser:www-data storage bootstrap/cache
    sudo find storage bootstrap/cache -type d -exec chmod 2775 {} +
    sudo find storage bootstrap/cache -type f -exec chmod 664 {} +
}

echo "==> Hak akses folder yang ditulis aplikasi"
perbaiki_hak_akses

echo "==> Mode perawatan (pengunjung melihat halaman 'sedang diperbarui')"
$ARTISAN down --retry=30 || true
# Kalau gagal di tengah jalan, website tetap dinyalakan lagi
trap '$ARTISAN up || true' EXIT

echo "==> Ambil kode terbaru dari branch $BRANCH"
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"

echo "==> Library PHP (tanpa paket development)"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "==> Build tampilan (CSS/JS)"
npm ci --no-audit --no-fund
NODE_OPTIONS=--max-old-space-size=512 npm run build

echo "==> Hak akses lagi (file baru dari git/composer)"
perbaiki_hak_akses

echo "==> Migrasi database (hanya menambah)"
$ARTISAN migrate --force

echo "==> Cache konfigurasi, route, dan view"
$ARTISAN optimize:clear
$ARTISAN config:cache
$ARTISAN route:cache
$ARTISAN view:cache

echo "==> Muat ulang PHP-FPM (opcache bersih)"
sudo systemctl reload php8.3-fpm

$ARTISAN up
trap - EXIT
echo "==> Selesai. Website sudah versi terbaru."
