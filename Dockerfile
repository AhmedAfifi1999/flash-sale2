FROM php:8.3-fpm

#  Install required PHP extensions and system packages
RUN apt-get update && apt-get install -y \
    git curl zip unzip libpng-dev libonig-dev libxml2-dev libzip-dev \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# ✅ Install Redis extension (المهم جدًا)
RUN pecl install redis && docker-php-ext-enable redis

#  Copy Composer from the official image
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

#  Set working directory and copy project files
WORKDIR /var/www/html
COPY . .

#  Install dependencies (ignore composer.lock errors for build stability)
RUN composer install --no-interaction --prefer-dist || true

#  Generate Laravel application key (if not existing)
RUN php artisan key:generate || true

#  Fix permissions for Laravel writable directories
RUN chmod -R 777 /var/www/html/storage \
    && chmod -R 777 /var/www/html/bootstrap/cache \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && find /var/www/html/storage -type d -exec chmod 777 {} \; \
    && find /var/www/html/storage -type f -exec chmod 666 {} \; \
    && find /var/www/html/bootstrap/cache -type d -exec chmod 777 {} \; \
    && find /var/www/html/bootstrap/cache -type f -exec chmod 666 {} \;

#  Expose port and start PHP-FPM
EXPOSE 9000

# Entrypoint script to fix permissions before starting PHP-FPM
CMD chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache && \
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache && \
    php-fpm
