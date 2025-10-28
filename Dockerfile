
FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    unzip \
    git \
    libzip-dev \
    zip \
    && docker-php-ext-install pdo pdo_mysql

RUN a2enmod rewrite

# Copy full app to /var/www/app
COPY . /var/www/app/

WORKDIR /var/www/app/

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN composer install

# Serve from /var/www/app/public instead of moving files
RUN rm -rf /var/www/html && ln -s /var/www/app/public /var/www/html

RUN chown -R www-data:www-data /var/www/app