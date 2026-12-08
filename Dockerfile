# Stage 1: Build aset frontend Vite (untuk halaman welcome/asset bundle)
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json vite.config.js ./
COPY resources ./resources

RUN npm install --no-audit --no-fund && npm run build

# Stage 2: Runtime PHP 8.2 + Apache untuk Laravel 12
FROM php:8.2-apache

WORKDIR /var/www/html

# Instal dependensi sistem & ekstensi PHP yang dibutuhkan Laravel 12 + TiDB (MySQL + TLS)
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        xml \
        bcmath \
        zip \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan Apache mod_rewrite & arahkan DocumentRoot ke public/
RUN a2enmod rewrite headers
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# Pengaturan PHP & OPcache untuk production
RUN { \
        echo "expose_php=Off"; \
        echo "memory_limit=256M"; \
        echo "upload_max_filesize=10M"; \
        echo "post_max_size=12M"; \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=8"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/production.ini

# Salin Composer binary resmi
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Salin source aplikasi (file sensitif & artefak dev dikecualikan lewat .dockerignore)
COPY . .

# Salin hasil build frontend dari Stage 1
COPY --from=assets /app/public/build ./public/build

# Instal dependensi PHP production
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

# Pastikan direktori storage & cache siap dan permission tepat
RUN mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

# Siapkan entrypoint startup script (normalisasi CRLF jika dibangun dari Windows)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
