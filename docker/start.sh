#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Configure Apache to listen on dynamic platform PORT (Railway / Render) — idempotent across restarts
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure Laravel writable directories exist
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Ensure storage symlink exists
php artisan storage:link --force || true

# Run database migrations with retry (handles database cold start on Railway/Render)
MAX_RETRIES=10
COUNT=0
until php artisan migrate --force; do
    COUNT=$((COUNT + 1))
    if [ "$COUNT" -ge "$MAX_RETRIES" ]; then
        echo "Migration failed after ${MAX_RETRIES} attempts."
        exit 1
    fi
    echo "Database not ready yet, retrying migration (${COUNT}/${MAX_RETRIES})..."
    sleep 3
done

# Seed baseline roles, settings, CMS media, storefront catalog (and demo data when SEED_DEMO=true)
php artisan db:seed --force || true

# Warm production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Car365 starting Apache on port ${PORT}..."
exec apache2-foreground
