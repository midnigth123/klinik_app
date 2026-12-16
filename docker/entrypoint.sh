#!/bin/bash
set -e

cd /var/www/html

mkdir -p writable/cache writable/logs writable/session writable/uploads writable/debugbar
chown -R www-data:www-data writable
chmod -R 775 writable

if [ ! -f vendor/autoload.php ]; then
    echo "[Entrypoint] Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist
fi

exec "$@"
