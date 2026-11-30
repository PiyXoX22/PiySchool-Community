#!/bin/bash
set -e

echo "Starting PiySchool Community deployment..."

# 1. Enter maintenance mode
if [ -n "${MAINTENANCE_SECRET:-}" ]; then
    php artisan down --secret="${MAINTENANCE_SECRET}" || true
else
    php artisan down || true
fi

# 2. Pull latest code
git pull origin main

# 3. Install production dependencies
composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev

# 4. Run database migrations
php artisan migrate --force

# 5. Refresh caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Restart queue worker (if any)
php artisan queue:restart || true

# 7. Exit maintenance mode
php artisan up

echo "Deployment completed successfully."
