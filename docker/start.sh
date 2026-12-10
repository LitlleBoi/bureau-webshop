#!/bin/sh
# Startscript van de container op Render
set -e

# Render geeft zelf de poort door
PORT="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Render genereert een sleutel zonder het voorvoegsel dat Laravel verwacht
case "$APP_KEY" in
    base64:*) ;;
    *) export APP_KEY="base64:${APP_KEY}" ;;
esac

export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost}}"

php artisan migrate --force
php artisan db:seed --force   # vult alleen een lege database
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
