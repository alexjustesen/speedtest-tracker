#!/bin/sh

set -e

if [ ! -f .env ]; then
    cp .env.example .env
fi

composer install --no-interaction

if grep -qx 'APP_KEY=' .env; then
    php artisan key:generate --no-interaction
fi

npm ci
npm run build

touch database/database.sqlite
php artisan migrate --no-interaction
