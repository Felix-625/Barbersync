#!/bin/bash
set -e

echo "==> Running PostgreSQL migrations..."
php artisan migrate --force

# Seeders build "today" and "previous days" data relative to the current date,
# so they must NOT run on every boot/restart. Set SEED_ON_BOOT=true in Render
# for one deploy when you want to (re)seed, then set it back to false.
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
    echo "==> Seeding database..."
    php artisan db:seed --force || echo "WARNING: seeding failed - continuing so the web service still starts."
else
    echo "==> Skipping seeders (SEED_ON_BOOT is not true)."
fi

echo "==> Caching Laravel configuration and routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Starting Nginx and PHP-FPM via Supervisord..."
exec /usr/bin/supervisord -c /etc/supervisord.conf
