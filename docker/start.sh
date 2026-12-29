#!/bin/sh
set -eu

export PORT="${PORT:-10000}"
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

APP_URL="${APP_URL:-http://localhost}"
if normalized_app_url="$(APP_URL="$APP_URL" php -r '$url = trim((string) getenv("APP_URL")); $parts = parse_url($url); if (!is_array($parts) || !in_array(strtolower($parts["scheme"] ?? ""), ["http", "https"], true) || empty($parts["host"])) { exit(1); } echo rtrim($url, "/");')"; then
    export APP_URL="$normalized_app_url"
else
    echo "Invalid APP_URL; using http://localhost for startup." >&2
    export APP_URL="http://localhost"
fi

if ! php artisan optimize; then
    echo "Laravel optimization failed; continuing startup without cached optimizations." >&2
fi
php artisan migrate --force
php-fpm -D
exec nginx -g 'daemon off;'
