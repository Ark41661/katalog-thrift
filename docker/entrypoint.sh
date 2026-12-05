#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Bind Apache dynamically to Render's assigned $PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure APP_KEY is provided via environment variable (never regenerate on boot!)
if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY environment variable is not set!" >&2
    echo "Generate one locally with: php artisan key:generate --show" >&2
    exit 1
fi

# Ensure writable permissions
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Discover packages & recreate storage symlink
php artisan package:discover --ansi
php artisan storage:link --force || true

# Rebuild Laravel caches cleanly for production
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations unless explicitly skipped
if [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

# Optional one-time seeding (enable RUN_SEED=true only for initial setup, then turn back to false)
if [ "${RUN_SEED:-false}" = "true" ]; then
    echo "Running database seeders..."
    php artisan db:seed --force
fi

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
