#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Sesuaikan port Apache dengan environment PORT dari Render (default 10000)
APACHE_PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${APACHE_PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${APACHE_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori writable selalu tersedia pada filesystem ephemeral
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Bersihkan dan bangun ulang cache konfigurasi Laravel berdasarkan env runtime
php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Opsional: jalankan migrasi otomatis saat boot (berguna pada Render Free tanpa akses Shell)
if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

# Opsional: jalankan seeder hanya jika tabel users masih kosong (mencegah duplikasi saat wake-up dari sleep)
if [ "${RUN_SEED_ON_BOOT:-false}" = "true" ]; then
    USER_COUNT=$(php -r "
        require 'vendor/autoload.php';
        \$app = require 'bootstrap/app.php';
        \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        try {
            echo App\Models\User::count();
        } catch (Throwable \$e) {
            echo '-1';
        }
    ")
    if [ "${USER_COUNT}" = "0" ]; then
        echo "Empty users table detected. Running initial database seed..."
        php artisan db:seed --force
    else
        echo "Skipping seed (users count: ${USER_COUNT})."
    fi
fi

exec apache2-foreground
