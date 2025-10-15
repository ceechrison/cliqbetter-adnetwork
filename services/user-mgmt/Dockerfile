# User Management Service
FROM php:8.3-cli-alpine

RUN apk add --no-cache git libzip-dev libpng-dev oniguruma-dev autoconf g++ make libjpeg-turbo-dev libwebp-dev libxpm-dev bash \
 && docker-php-ext-install pdo pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json ./
RUN composer install --no-dev --prefer-dist --no-progress --no-interaction || true
COPY . .
EXPOSE 8000
CMD ["sh", "-lc", "composer install --no-dev --prefer-dist --no-progress --no-interaction && composer start"]
