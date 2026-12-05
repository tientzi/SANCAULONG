# syntax=docker/dockerfile:1

# ---- Giai đoạn 1: build asset Vite/Tailwind ----
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---- Giai đoạn 2: cài thư viện PHP ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts \
    --prefer-dist --optimize-autoloader --ignore-platform-reqs

# ---- Giai đoạn 3: image chạy thật (tương thích cả Hugging Face Spaces non-root UID 1000 & Render) ----
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libzip-dev libicu-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        default-mysql-client unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql bcmath intl zip opcache gd \
    && a2enmod rewrite headers deflate expires \
    && rm -rf /var/lib/apt/lists/* \
    && printf "opcache.enable=1\nopcache.memory_consumption=128\nopcache.interned_strings_buffer=16\nopcache.max_accelerated_files=10000\nopcache.validate_timestamps=0\nrealpath_cache_size=4096K\nrealpath_cache_ttl=600\n" > /usr/local/etc/php/conf.d/opcache-prod.ini \
    && printf "<IfModule mod_deflate.c>\n  AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript application/json image/svg+xml\n</IfModule>\n<IfModule mod_expires.c>\n  ExpiresActive On\n  ExpiresByType text/css \"access plus 1 year\"\n  ExpiresByType application/javascript \"access plus 1 year\"\n  ExpiresByType font/woff2 \"access plus 1 year\"\n  ExpiresByType font/woff \"access plus 1 year\"\n  ExpiresByType image/svg+xml \"access plus 1 month\"\n</IfModule>\n<Directory /var/www/html/public/build>\n  Header set Cache-Control \"public, max-age=31536000, immutable\"\n</Directory>\n" > /etc/apache2/conf-available/perf-tuning.conf \
    && a2enconf perf-tuning \
    && printf "# Gioi han tien trinh Apache cho may 512MB RAM va so ket noi CSDL (moi tien trinh giu toi da 1 ket noi khi DB_PERSISTENT=true)\n<IfModule mpm_prefork_module>\n  StartServers 2\n  MinSpareServers 2\n  MaxSpareServers 4\n  MaxRequestWorkers 8\n  MaxConnectionsPerChild 1000\n</IfModule>\nKeepAlive On\nMaxKeepAliveRequests 100\nKeepAliveTimeout 2\n" > /etc/apache2/conf-available/mpm-tuning.conf \
    && a2enconf mpm-tuning

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf 'Listen ${PORT}\n' > /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!ErrorLog .*!ErrorLog /dev/stderr!' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!CustomLog .*!CustomLog /dev/stdout combined!' /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chmod -R 777 /var/run/apache2 /var/lock/apache2 /var/log/apache2

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/backups storage/app/public/danh-gia bootstrap/cache \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chmod -R a+rwX storage bootstrap/cache \
    && chmod +x docker/start.sh

EXPOSE 7860 10000
CMD ["docker/start.sh"]
