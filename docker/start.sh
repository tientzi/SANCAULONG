#!/bin/sh
set -e

# Hugging Face Spaces chạy cổng 7860 (non-root UID 1000); Render cấp PORT (mặc định 10000)
if [ -n "${SPACE_ID:-}" ]; then
    export PORT="${PORT:-7860}"
    export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-true}"
    export SESSION_SAME_SITE="${SESSION_SAME_SITE:-none}"
else
    export PORT="${PORT:-10000}"
fi

mkdir -p storage/app/backups storage/app/public/danh-gia \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

# Hỗ trợ dán nội dung chứng chỉ SSL CA của Aiven / Cloud MySQL qua biến MYSQL_ATTR_SSL_CA_PEM
if [ -n "${MYSQL_ATTR_SSL_CA_PEM:-}" ]; then
    printf "%b\n" "$MYSQL_ATTR_SSL_CA_PEM" > /tmp/mysql-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/mysql-ca.pem
fi

# Chỉ cache cấu hình/route/view. KHÔNG migrate (schema nạp từ file .sql)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

exec apache2-foreground
