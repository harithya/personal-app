#!/bin/sh

set -e

cd /var/www/html

mkdir -p \
    bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

chown -R www-data:www-data storage bootstrap/cache

if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT} (database: ${DB_DATABASE})..."

    until php -r '
        try {
            new PDO(
                sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_DATABASE")),
                getenv("DB_USERNAME"),
                getenv("DB_PASSWORD"),
            );
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        sleep 2
    done
fi

php artisan migrate --force
php artisan storage:link || true

chown -R www-data:www-data storage bootstrap/cache

# Webhook GOWA hanya disimpan oleh request web; pesan baru diproses oleh
# queue worker. Tanpa worker ini pesan masuk tidak pernah muncul di inbox.
# Loop menjalankan ulang worker kalau berhenti (max-time / crash).
if [ "${RUN_QUEUE_WORKER:-true}" = "true" ] && [ "${QUEUE_CONNECTION:-database}" != "sync" ]; then
    echo "Starting queue worker..."
    (
        while true; do
            su-exec www-data php artisan queue:work --tries=3 --backoff=5 --max-time=3600 --sleep=1 || true
            sleep 2
        done
    ) &
fi

# PHP-FPM handles PHP behind Caddy (fastcgi at 127.0.0.1:9000).
echo "Starting PHP-FPM..."
php-fpm -D

echo "Starting Caddy..."
exec caddy run --config /etc/caddy/Caddyfile --adapter caddyfile
