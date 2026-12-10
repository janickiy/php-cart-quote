FROM php:8.3-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-dev --prefer-dist --no-autoloader --no-progress

COPY application ./application
COPY config ./config
COPY data ./data
COPY domain ./domain
COPY infrastructure ./infrastructure
COPY migrations ./migrations
COPY modules ./modules
COPY public ./public
COPY tests ./tests
COPY yii ./
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p runtime \
    && chown www-data:www-data runtime
