FROM php:8.4-apache

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libzip-dev libicu-dev unzip \
    && docker-php-ext-install pdo_pgsql pdo_mysql zip intl bcmath opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy Laravel source
COPY composer.json composer.lock artisan ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/

# Production environment
ENV APP_ENV=production APP_DEBUG=false

# Install Laravel dependencies and configure permissions
RUN mkdir -p bootstrap/cache storage/app/public storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && rm -f bootstrap/cache/*.php database/*.sqlite public/hot \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

# Configure Apache to serve Laravel public directory
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' 'AllowOverride All' 'Options -Indexes' 'Require all granted' '</Directory>' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Configure Render port
ENV PORT=10000
EXPOSE 10000

# Run migrations, seed initial data if empty, and start Apache
CMD ["sh", "-ec", "php artisan migrate --force --no-interaction && php artisan app:seed-if-empty --no-interaction && echo \"Listen $PORT\" > /etc/apache2/ports.conf && sed -i \"s/<VirtualHost .*>/<VirtualHost *:$PORT>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]