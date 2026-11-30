#!/usr/bin/env bash
set -e

# Ensure ephemeral /tmp directories exist for Blade views, cache, sessions, and logs
mkdir -p /tmp/views /tmp/storage/framework/cache/data /tmp/storage/framework/sessions /tmp/storage/logs

# Only copy pre-migrated fallback SQLite if no permanent cloud DB is configured
if [ -z "${POSTGRES_URL_NON_POOLING:-}" ] && [ -z "${DATABASE_URL_UNPOOLED:-}" ] && [ -z "${POSTGRES_URL:-}" ] && [ -z "${DATABASE_URL:-}" ] && { [ -z "${DB_HOST:-}" ] || [ "${DB_CONNECTION:-}" = "sqlite" ]; }; then
    if [ ! -f /tmp/database.sqlite ] && [ -f /var/www/html/database/database.sqlite ]; then
        cp /var/www/html/database/database.sqlite /tmp/database.sqlite
    fi
fi

chown -R www-data:www-data /tmp/views /tmp/storage /tmp/database.sqlite 2>/dev/null || true

# Respect Vercel $PORT override if provided (default port 80)
if [ -n "${PORT:-}" ] && [ "${PORT}" != "80" ]; then
    sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/*.conf
fi

# Never block Apache startup with synchronous migrations on serverless cold starts.
# Whenever an external cloud DB is attached (PostgreSQL / MySQL) and AUTO_MIGRATE_ON_BOOT=true (default),
# apply any pending migrations idempotently in the background so newly deployed modules (e.g. /academy & Add-ons)
# never throw 500 Undefined Table errors on staging or fresh deployments.
if [ "${RUN_MIGRATIONS_ON_BOOT:-true}" = "true" ] || [ "${AUTO_BOOTSTRAP_EMPTY_DB:-true}" = "true" ]; then
    if [ -n "${POSTGRES_URL_NON_POOLING:-}" ] || [ -n "${DATABASE_URL_UNPOOLED:-}" ] || [ -n "${POSTGRES_URL:-}" ] || [ -n "${DATABASE_URL:-}" ] || { [ -n "${DB_HOST:-}" ] && [ "${DB_CONNECTION:-}" != "sqlite" ]; }; then
        (php artisan migrate --force --no-interaction >/dev/null 2>&1 || true) &
    fi
fi

exec "$@"
