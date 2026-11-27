#!/bin/bash
set -e

echo "==> Caching Laravel configuration and routes..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

echo "==> Running PostgreSQL migrations and seeding..."
php artisan migrate --force || true
php artisan db:seed --force || true

echo "==> Starting Nginx and PHP-FPM via Supervisord..."
exec /usr/bin/supervisord -c /etc/supervisord.conf
