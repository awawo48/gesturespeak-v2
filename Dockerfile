FROM php:8.3-apache

# System dependencies and PHP extensions required by Laravel 13, MySQL/TiDB SSL, GD, Zip, Intl
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache VirtualHost pointing DocumentRoot to Laravel's /public directory
RUN printf '%s\n' \
    '<VirtualHost *:8080>' \
    '    ServerName localhost' \
    '    DocumentRoot /var/www/html/public' \
    '    <Directory /var/www/html/public>' \
    '        Options -Indexes +FollowSymLinks' \
    '        AllowOverride All' \
    '        Require all granted' \
    '    </Directory>' \
    '    ErrorLog ${APACHE_LOG_DIR}/error.log' \
    '    CustomLog ${APACHE_LOG_DIR}/access.log combined' \
    '</VirtualHost>' \
    > /etc/apache2/sites-available/000-default.conf \
    && printf 'Listen 8080\n' > /etc/apache2/ports.conf \
    && printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# PHP runtime overrides for sign video uploads and production OPcache
RUN printf '%s\n' \
    'upload_max_filesize=32M' \
    'post_max_size=36M' \
    'memory_limit=256M' \
    'max_execution_time=60' \
    'opcache.enable=1' \
    'opcache.validate_timestamps=0' \
    > /usr/local/etc/php/conf.d/signcilik.ini

WORKDIR /var/www/html

# Copy application source and install production PHP dependencies
COPY . .

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Ensure TiDB Cloud CA bundle (ISRG Root X1) is always present in the image
RUN mkdir -p /var/www/html/storage/certs \
    && (test -s /var/www/html/storage/certs/isrgrootx1.pem \
        || curl -fsSL https://letsencrypt.org/certs/isrgrootx1.pem -o /var/www/html/storage/certs/isrgrootx1.pem)

# Prepare writable Laravel storage and cache directories
RUN mkdir -p \
        /var/www/html/storage/app/public/tts \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Entrypoint script (normalize any CRLF line endings defensively)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080
STOPSIGNAL SIGTERM

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
