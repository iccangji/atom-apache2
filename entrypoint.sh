#!/bin/bash
set -e

echo "Starting AtoM container..."

mkdir -p /var/www/html/cache
mkdir -p /var/www/html/log

chown -R www-data:www-data /var/www/html/cache || true
chown -R www-data:www-data /var/www/html/log || true
chmod -R 775 /var/www/html/cache || true
chmod -R 775 /var/www/html/log || true

case $1 in
    'worker')
        echo "Starting AtoM worker..."
        sleep 10
        exec gosu www-data php -d memory_limit=-1 \
            /var/www/html/symfony jobs:worker
        ;;
    'apache')
        echo "Starting Apache..."
        exec apache2-foreground
        ;;
    *)
        exec "$@"
        ;;
esac
