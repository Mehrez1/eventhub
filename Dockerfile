FROM php:8.3-apache

# Install system dependencies & PHP extensions required by Symfony 6.4
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) intl pdo_mysql zip gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# PHP production hardening
RUN { \
    echo 'expose_php = Off'; \
    echo 'display_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'upload_max_filesize = 5M'; \
    echo 'post_max_size = 8M'; \
} > /usr/local/etc/php/conf.d/eventhub-prod.ini

# Apache DocumentRoot on /public
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy project files
COPY . .

ENV APP_ENV=prod
ENV APP_DEBUG=0

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && php bin/console importmap:install --env=prod \
    && php bin/console asset-map:compile --env=prod \
    && mkdir -p public/uploads/events public/uploads/venues public/uploads/speakers var/cache var/log \
    && chown -R www-data:www-data var public/uploads

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
