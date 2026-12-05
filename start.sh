#!/usr/bin/env bash
set -euo pipefail

# NOTE: Production deployments should use Dockerfile + docker/entrypoint.sh.
# This fallback script avoids destructive key regeneration and unconditional seeding.

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY must be set in environment variables." >&2
    exit 1
fi

php artisan storage:link --force || true
php artisan optimize
php artisan migrate --force

if [ "${RUN_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
