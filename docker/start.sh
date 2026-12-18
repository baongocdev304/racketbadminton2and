#!/usr/bin/env bash
set -e

# Configure Apache to listen on Render's $PORT (defaults to 80)
PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure APP_KEY is a valid base64-encoded 32-byte key for Laravel AES-256-CBC
if [ -n "${APP_KEY:-}" ] && [[ "${APP_KEY}" != base64:* ]]; then
    export APP_KEY="base64:$(printf '%s' "${APP_KEY}" | openssl dgst -sha256 -binary | base64)"
fi

# Recreate public/storage symlink cleanly inside container
rm -rf public/storage
php artisan storage:link || true

# Clear and rebuild caches
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run database migrations
php artisan migrate --force

# Seed initial demo data once if database has no users yet
USER_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo App\Models\User::count();
' 2>/dev/null || echo "0")

if [ "${USER_COUNT}" = "0" ]; then
    echo "Database is empty — running DatabaseSeeder..."
    php artisan db:seed --force || true
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
