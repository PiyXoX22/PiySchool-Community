#!/bin/sh
set -e

# Pastikan direktori storage & bootstrap/cache ada dan memiliki izin tulis
mkdir -p /var/www/storage/framework/cache/data \
         /var/www/storage/framework/sessions \
         /var/www/storage/framework/views \
         /var/www/storage/logs \
         /var/www/storage/app/public \
         /var/www/bootstrap/cache

# Perbaiki kepemilikan folder agar bisa ditulis oleh webserver di Windows maupun Mac
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Opsional: jalankan migrasi otomatis (termasuk auto-seed sekolah & akun bawaan) saat boot container VPS/Docker
if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ] && [ -f /var/www/artisan ]; then
    php /var/www/artisan migrate --force --no-interaction || true
fi

# Jalankan command utama container (php-fpm / queue worker)
exec "$@"

