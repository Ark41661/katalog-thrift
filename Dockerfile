# Stage 1: Build Tailwind CSS v4 + Vite production assets
FROM node:20-alpine AS frontend-builder
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
RUN npm ci
COPY resources ./resources
COPY public ./public
RUN npm run build

# Stage 2: Production PHP 8.4 + Apache runtime
FROM php:8.4-apache

# Install system dependencies, SSL certificates (required for TiDB Cloud SSL), and PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    git \
    unzip \
    libfreetype6-dev \
    libicu-dev \
    libjpeg62-turbo-dev \
    libonig-dev \
    libpng-dev \
    libsqlite3-dev \
    libwebp-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_sqlite \
        zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Configure Apache DocumentRoot to /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Production PHP & OPcache tuning
RUN printf 'memory_limit=256M\nupload_max_filesize=12M\npost_max_size=16M\nmax_execution_time=60\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/laravel-prod.ini \
    && printf 'opcache.enable=1\nopcache.memory_consumption=128\nopcache.interned_strings_buffer=16\nopcache.max_accelerated_files=10000\nopcache.validate_timestamps=0\n' > /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /var/www/html

# Copy application source
COPY . /var/www/html

# Copy built Tailwind v4 + Vite assets from Stage 1
COPY --from=frontend-builder /app/public/build /var/www/html/public/build

# Remove legacy Laravel 10 boilerplate files if still present in repository
RUN rm -f \
    app/Http/Kernel.php \
    app/Console/Kernel.php \
    app/Exceptions/Handler.php \
    app/Http/Middleware/Authenticate.php \
    app/Http/Middleware/EncryptCookies.php \
    app/Http/Middleware/PreventRequestsDuringMaintenance.php \
    app/Http/Middleware/RedirectIfAuthenticated.php \
    app/Http/Middleware/TrimStrings.php \
    app/Http/Middleware/TrustHosts.php \
    app/Http/Middleware/TrustProxies.php \
    app/Http/Middleware/ValidateSignature.php \
    app/Http/Middleware/VerifyCsrfToken.php \
    app/Providers/AuthServiceProvider.php \
    app/Providers/BroadcastServiceProvider.php \
    app/Providers/EventServiceProvider.php \
    app/Providers/RouteServiceProvider.php \
    tests/CreatesApplication.php

# Install production PHP dependencies
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --optimize-autoloader

# Prepare writable storage & cache directories
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Install entrypoint script (normalize Windows CRLF line endings automatically)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
