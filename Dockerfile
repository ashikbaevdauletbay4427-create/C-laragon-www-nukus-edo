FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite zip

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN cp .env.example .env \
    && composer install --no-dev --optimize-autoloader \
    && php artisan key:generate --force \
    && mkdir -p database && touch database/database.sqlite \
    && php artisan migrate --force && php artisan db:seed --force && php artisan storage:link

CMD php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
