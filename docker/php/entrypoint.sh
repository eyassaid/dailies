#!/bin/sh
set -e

# Make Laravel's writable dirs (incl. Passport keys in storage/) owned by the php-fpm user
if [ -d /var/www/html/storage ]; then
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
fi

exec "$@"
