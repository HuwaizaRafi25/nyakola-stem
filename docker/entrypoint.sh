#!/bin/sh
set -e

if [ -n "$MYSQLHOST" ] && [ -z "$DB_HOST" ]; then
    export DB_CONNECTION="${DB_CONNECTION:-mysql}"
    export DB_HOST="$MYSQLHOST"
    export DB_PORT="${DB_PORT:-${MYSQLPORT:-3306}}"
    export DB_DATABASE="${DB_DATABASE:-$MYSQLDATABASE}"
    export DB_USERNAME="${DB_USERNAME:-$MYSQLUSER}"
    export DB_PASSWORD="${DB_PASSWORD:-$MYSQLPASSWORD}"
fi

if [ ! -f .env ] && [ -z "$APP_KEY" ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f database/database.sqlite ]; then
    mkdir -p database
    touch database/database.sqlite
fi

if [ "${DB_CONNECTION}" = "mysql" ] && [ -n "${DB_HOST}" ]; then
    echo "Menunggu MySQL di ${DB_HOST}:${DB_PORT:-3306}..."
    i=0
    until php -r "try { new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306'), getenv('DB_USERNAME'), getenv('DB_PASSWORD')); exit(0); } catch (Throwable \$e) { exit(1); }" 2>/dev/null; do
        i=$((i + 1))
        if [ "$i" -ge 30 ]; then
            echo "MySQL tidak merespons setelah 30 percobaan."
            exit 1
        fi
        sleep 2
    done
fi

php artisan storage:link || true
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

php artisan migrate --force

MODULE_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\Module::count();" 2>/dev/null || echo "0")

if [ "$MODULE_COUNT" = "0" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port=${PORT:-8080}
