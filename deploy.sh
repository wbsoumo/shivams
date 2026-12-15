#!/usr/bin/env bash
set -euo pipefail

DEPLOY_DIR="$(pwd)"
APP_HOME="$(cd ../.. && pwd)"
SHARED_DIR="$APP_HOME/shared"
PUBLIC_HTML="$APP_HOME/public_html"

echo "Deploying from $DEPLOY_DIR to $PUBLIC_HTML ..."

# 1. Install production Composer dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# 2. Prepare persistent shared directories (.env and storage)
mkdir -p \
    "$SHARED_DIR/storage/app/orders" \
    "$SHARED_DIR/storage/framework/cache/data" \
    "$SHARED_DIR/storage/framework/sessions" \
    "$SHARED_DIR/storage/framework/views" \
    "$SHARED_DIR/storage/logs"

if [ ! -f "$SHARED_DIR/.env" ]; then
    cp .env.example "$SHARED_DIR/.env"
fi

rm -f .env
ln -s "$SHARED_DIR/.env" .env

rm -rf storage
ln -s "$SHARED_DIR/storage" storage

# 3. Sync public assets into ~/public_html (keeping ~/public_html and uploads/ intact)
mkdir -p "$PUBLIC_HTML/uploads"
rm -f "$PUBLIC_HTML/setup-db.php"

if [ -d public/uploads ]; then
    cp -rn public/uploads/. "$PUBLIC_HTML/uploads/" 2>/dev/null || true
    cp -f public/uploads/.htaccess "$PUBLIC_HTML/uploads/.htaccess" 2>/dev/null || true
fi

for item in public/* public/.[!.]* public/..?*; do
    [ -e "$item" ] || continue
    base="$(basename "$item")"
    if [ "$base" = "index.php" ] || [ "$base" = "uploads" ]; then
        continue
    fi
    rm -rf "$PUBLIC_HTML/$base"
    cp -r "$item" "$PUBLIC_HTML/$base"
done

# 4. Write public_html/index.php pointing to deploys/current
cat > "$PUBLIC_HTML/index.php" <<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$appBase = dirname(__DIR__).'/deploys/current';

if (file_exists($maintenance = $appBase.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appBase.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appBase.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
PHP

chmod -R a+rX "$PUBLIC_HTML" 2>/dev/null || true
chmod -R 775 "$SHARED_DIR/storage" 2>/dev/null || true

# 5. Run migrations safely if .env already has APP_KEY & DB_PASSWORD configured
if grep -Eq '^APP_KEY="?base64:' "$SHARED_DIR/.env" && grep -Eq '^DB_PASSWORD="?[^"]+' "$SHARED_DIR/.env"; then
    php artisan migrate --force || true
    php artisan optimize:clear || true
fi

echo "Deploy completed cleanly!"
