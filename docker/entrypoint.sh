#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Bind Apache to Render's injected PORT
printf 'Listen %s\n' "$PORT" > /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime storage and cache directories exist and are writable by Apache
mkdir -p \
    /var/www/html/storage/app/public/tts \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Link public storage and warm Laravel production caches
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force || true

# Ignore SIGWINCH in PID 1 so Render container signals never trigger Apache's graceful shutdown
trap '' WINCH
apache2-foreground &
APACHE_PID=$!
trap 'kill -TERM "$APACHE_PID" 2>/dev/null; wait "$APACHE_PID"' TERM INT
wait "$APACHE_PID"
