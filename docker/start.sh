#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Configure Apache to listen on dynamic platform PORT (Railway / Render) — idempotent across restarts
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Guarantee only a single Apache MPM (mpm_prefork for mod_php) is enabled
find /etc/apache2/mods-enabled -maxdepth 1 -name 'mpm_*' ! -name 'mpm_prefork.*' -delete
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Ensure Laravel writable directories exist (including inside a mounted Railway Volume at /var/www/html/storage/app)
mkdir -p \
    storage/app/public/vehicles \
    storage/app/public/website-media \
    storage/app/public/website-media/thumbs \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Ensure Apache (www-data) owns and can write to mounted persistent volume & cache dirs
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Recreate public/storage -> storage/app/public symlink cleanly on every boot
rm -rf public/storage
php artisan storage:link --force || ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage

# Run database migrations non-destructively with retry (handles database cold start on Railway/Render)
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

# Seed baseline roles, settings, CMS media, storefront catalog (idempotent; DemoDataSeeder only if SEED_DEMO=true and DB unseeded)
php artisan db:seed --force || true

# Clear stale caches and warm fresh production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Log media verification summary on startup
php artisan car365:verify-media || true

# Verify Apache configuration and loaded MPM before starting
apache2ctl configtest
echo "Loaded Apache MPM: $(apache2ctl -M 2>/dev/null | grep 'mpm_' || true)"

echo "Car365 starting Apache on port ${PORT}..."
exec apache2-foreground
