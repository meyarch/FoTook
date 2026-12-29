#!/bin/sh
set -eu

export PORT="${PORT:-10000}"
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf
php artisan optimize
php-fpm -D
exec nginx -g 'daemon off;'
