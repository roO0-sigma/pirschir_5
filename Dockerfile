# Dockerfile
FROM php:8.2-apache

# Установка расширений PDO MySQL, SOAP, ICU
RUN docker-php-ext-install pdo pdo_mysql
RUN apt-get update && apt-get install -y \
    libxml2-dev \
    && docker-php-ext-install soap
RUN apt-get update && apt-get install -y libicu-dev && \
    docker-php-ext-configure intl && \
    docker-php-ext-install intl

# Установка GD для работы с изображениями
RUN apt-get update && apt-get install -y \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

# Redis
RUN pecl install redis && \
    docker-php-ext-enable redis

RUN apt-get update && apt-get install -y \
    libaprutil1-dbd-mysql \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*
RUN a2enmod authn_core && \
    a2enmod authn_dbd && \
    a2enmod authz_dbd && \
    a2enmod authz_core && \
    a2enmod rewrite

RUN a2ensite 000-default

# для загрузки файлов и установка прав
RUN mkdir -p /var/www/pawnshop/uploads && \
    chown -R www-data:www-data /var/www/pawnshop/uploads && \
    chmod -R 755 /var/www/pawnshop/uploads
