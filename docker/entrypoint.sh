#!/bin/sh
set -e

mkdir -p /var/www/html/public/uploads/events /var/www/html/public/uploads/venues /var/www/html/public/uploads/speakers
chown -R www-data:www-data /var/www/html/var /var/www/html/public/uploads

php bin/console doctrine:migrations:migrate --no-interaction --env=prod || true
php bin/console cache:clear --env=prod

exec "$@"
