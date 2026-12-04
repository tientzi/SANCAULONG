#!/bin/sh
set -e

# Render cấp cổng qua biến PORT (mặc định 10000)
PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Hỗ trợ dán nội dung chứng chỉ SSL CA của Aiven / Cloud MySQL qua biến MYSQL_ATTR_SSL_CA_PEM
if [ -n "${MYSQL_ATTR_SSL_CA_PEM:-}" ]; then
    printf "%b\n" "$MYSQL_ATTR_SSL_CA_PEM" > /tmp/mysql-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/mysql-ca.pem
fi

mkdir -p storage/app/backups storage/app/public/danh-gia
chown -R www-data:www-data storage bootstrap/cache

# Chỉ cache cấu hình/route/view. KHÔNG migrate (schema nạp từ file .sql)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link 2>/dev/null || true

exec apache2-foreground
