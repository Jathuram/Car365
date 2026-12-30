# Stage 1: Build frontend assets (Tailwind CSS + Alpine.js + Vite)
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY vite.config.js ./
RUN npm run build

# Stage 2: Production PHP 8.3 + Apache runtime
FROM php:8.3-apache

# System dependencies & PHP extensions (MySQL, Postgres, GD/WebP, Zip, Intl, OPcache)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libpq-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# Enforce a single Apache MPM (mpm_prefork required by mod_php) and enable rewrite/headers
RUN (a2dismod -f mpm_event mpm_worker || true) \
    && find /etc/apache2/mods-enabled -maxdepth 1 -name 'mpm_*' ! -name 'mpm_prefork.*' -delete \
    && a2enmod mpm_prefork rewrite headers

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Point Apache DocumentRoot to /var/www/html/public, set ServerName, ensure FollowSymLinks, and validate single-MPM config
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf 'ServerName localhost\n<Directory /var/www/html/public>\n    Options +FollowSymLinks -Indexes\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/car365-public.conf \
    && a2enconf car365-public \
    && apache2ctl configtest \
    && [ "$(apache2ctl -M 2>/dev/null | grep -c 'mpm_.*_module')" -eq 1 ] \
    && apache2ctl -M 2>/dev/null | grep -q 'mpm_prefork_module'

# PHP upload & production limits
RUN { \
        echo 'upload_max_filesize=20M'; \
        echo 'post_max_size=25M'; \
        echo 'memory_limit=256M'; \
        echo 'max_execution_time=120'; \
        echo 'opcache.enable=1'; \
        echo 'opcache.validate_timestamps=0'; \
    } > /usr/local/etc/php/conf.d/car365.ini

WORKDIR /var/www/html

# Copy application source
COPY . .

# Copy compiled Vite assets from Stage 1
COPY --from=frontend /app/public/build ./public/build

# Install production PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Ensure startup script has LF line endings and executable permissions
RUN sed -i 's/\r$//' /var/www/html/docker/start.sh \
    && chmod +x /var/www/html/docker/start.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8080

CMD ["/var/www/html/docker/start.sh"]
