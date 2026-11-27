#!/bin/bash
set -e

echo "==> Running PostgreSQL migrations and seeding..."
php artisan migrate --force
php artisan db:seed --force

echo "==> Caching Laravel configuration and routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Starting Nginx and PHP-FPM via Supervisord..."
exec /usr/bin/supervisord -c /etc/supervisord.conf
