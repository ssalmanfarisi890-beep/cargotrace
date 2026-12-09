#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Sesuaikan port Apache dengan environment PORT dari Render/Railway (default 10000)
APACHE_PORT="${PORT:-10000}"
sed -i "s/^Listen [0-9][0-9]*/Listen ${APACHE_PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9][0-9]*>/<VirtualHost *:${APACHE_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Normalisasi APP_URL jika terdapat spasi, tanda kutip, atau prefiks 'APP_URL=' yang tidak sengaja tersalin
if [ -n "${APP_URL:-}" ]; then
    CLEAN_APP_URL=$(printf '%s' "${APP_URL}" | sed -E "s/^[[:space:]\"']+|[[:space:]\"']+$//g; s/^APP_URL=[[:space:]\"']*//i; s/[[:space:]]+//g; s|/+$||")
    if [ -n "${CLEAN_APP_URL}" ] && ! printf '%s' "${CLEAN_APP_URL}" | grep -qE '^[a-zA-Z][a-zA-Z0-9+.-]*://'; then
        CLEAN_APP_URL="https://${CLEAN_APP_URL}"
    fi
    if [ "${CLEAN_APP_URL}" != "${APP_URL}" ]; then
        echo "Notice: Normalized malformed APP_URL before booting Laravel." >&2
    fi
    export APP_URL="${CLEAN_APP_URL:-http://localhost}"
fi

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
