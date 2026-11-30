FROM php:8.2-fpm-alpine

# Set working directory
WORKDIR /var/www

# Install system dependencies & official PHP extension installer
RUN apk add --no-cache \
    curl \
    git \
    bash \
    zip \
    unzip \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    tzdata \
    su-exec

# Use mlocati/docker-php-extension-installer for robust multi-arch (AMD64 & Mac ARM64) build
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    intl \
    zip \
    opcache \
    redis

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Custom PHP settings for high-performance and large uploads
RUN { \
    echo 'upload_max_filesize = 120M;'; \
    echo 'post_max_size = 128M;'; \
    echo 'memory_limit = 512M;'; \
    echo 'max_execution_time = 300;'; \
    echo 'date.timezone = Asia/Jakarta;'; \
} > /usr/local/etc/php/conf.d/custom-erp.ini

# Copy entrypoint script
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

