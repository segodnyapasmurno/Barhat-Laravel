FROM php:8.4-cli
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip git libonig-dev libxml2-dev \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /hotel
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer create-project --no-interaction --no-dev --no-scripts --prefer-dist laravel/laravel . "^12.0" \
    && rm -f .env public/favicon.ico && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["sh", "/start.sh"]
