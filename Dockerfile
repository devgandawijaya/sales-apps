# ==============================================================================
# Multi-Branch Sales & Distribution System (GT & MT Channels)
# Production-ready Dockerfile for Laravel 11 on PHP 8.3-FPM (Optimized Build)
# ==============================================================================

FROM php:8.3-fpm-alpine

# Set working directory
WORKDIR /var/www/html

# Set environment arguments
ARG PUID=1000
ARG PGID=1000

# Install helper resmi ekstensi PHP (menggunakan precompiled packages, memangkas waktu build)
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# Install sistem dasar & ekstensi PHP lengkap
RUN apk add --no-cache \
        bash \
        curl \
        git \
        libpq \
    && install-php-extensions \
        pdo \
        pdo_pgsql \
        pdo_mysql \
        mbstring \
        zip \
        exif \
        pcntl \
        bcmath \
        intl \
        opcache \
        gd \
        redis

# Install Composer
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

# Configure PHP & Opcache
COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Create non-root user matching host UID/GID
RUN addgroup -g ${PGID} www && \
    adduser -D -u ${PUID} -G www -s /bin/bash www

# Copy entrypoint script
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

# Expose PHP-FPM port
EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
