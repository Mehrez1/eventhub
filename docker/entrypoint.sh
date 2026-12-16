#!/bin/sh
set -e

export PORT="${PORT:-80}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf

mkdir -p /var/www/html/public/uploads/events /var/www/html/public/uploads/venues /var/www/html/public/uploads/speakers
if [ -d /var/www/html/public/images/demo ]; then
    cp -n /var/www/html/public/images/demo/*.jpg /var/www/html/public/uploads/events/ 2>/dev/null || true
fi

php bin/console doctrine:migrations:migrate --no-interaction --env=prod || true
php bin/console app:seed-demo --env=prod || true
php bin/console cache:clear --env=prod

chown -R www-data:www-data /var/www/html/var /var/www/html/public/uploads

exec "$@"
