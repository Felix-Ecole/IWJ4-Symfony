FROM dunglas/frankenphp:1-php8.3-alpine

# Dépendances système et extensions PHP pour Symfony, Doctrine PostgreSQL, SQLite et GD (upload images)
RUN apk add --no-cache \
        bash \
        git \
        icu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        postgresql-dev \
        sqlite-dev \
        unzip \
    && install-php-extensions \
        pdo_pgsql \
        pdo_sqlite \
        intl \
        zip \
        gd \
        opcache \
        mbstring

# Installation officielle de Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Installation de Symfony CLI (binaire statique Alpine)
RUN wget -qO- https://get.symfony.com/cli/installer | bash -s -- --install-dir=/usr/local/bin

# Configuration PHP adaptée aux uploads d'images (<= 5 Mo)
COPY docker/php/conf.d/app.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/frankenphp/Caddyfile /etc/frankenphp/Caddyfile

WORKDIR /app

# Mise en cache des dépendances Composer
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist

COPY . .

RUN mkdir -p var public/uploads/thematics \
    && chmod -R 775 var public/uploads/thematics
