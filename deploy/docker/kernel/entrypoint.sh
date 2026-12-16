#!/bin/sh
set -e

php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan event:cache --no-interaction

exec "$@"
