FROM php:8.4-fpm-bookworm

ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

RUN apt-get update && apt-get install -y --no-install-recommends \
        git curl unzip ca-certificates supervisor \
        libzip-dev libicu-dev libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev \
        libonig-dev libxml2-dev libcurl4-openssl-dev libssl-dev \
        sqlite3 libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath intl pdo_mysql pdo_sqlite mbstring exif pcntl gd zip opcache sockets \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY deploy/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY deploy/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY deploy/supervisor/supervisord.conf /etc/supervisor/conf.d/app.conf
COPY deploy/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

RUN groupadd -g ${WWWGROUP} app || true \
    && useradd -u ${WWWUSER} -g ${WWWGROUP} -m -s /bin/bash app || true

WORKDIR /var/www/html

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
