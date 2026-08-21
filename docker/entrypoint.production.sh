#!/bin/sh
set -eu

cd /var/www/html/backend

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ -d /srv/public ]; then
    mkdir -p /srv/public
    cp -a public/. /srv/public/
    chown -R www-data:www-data /srv/public
fi

if [ "$1" = "php-fpm" ]; then
    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"

