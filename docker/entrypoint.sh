#!/bin/sh
set -e
echo Iniciando despliegue de Kamelie...
cd /var/www/html/backend
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec $@