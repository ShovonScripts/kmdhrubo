#!/usr/bin/env bash
set -euo pipefail

cd /var/www/kmdhrubo
git pull --ff-only origin main

# Backend deploy
cd /var/www/kmdhrubo/backend
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart

# Frontend deploy
cd /var/www/kmdhrubo/frontend
npm ci
npm run build
sudo systemctl restart kmdhrubo-web
sudo systemctl restart kmdhrubo-worker
