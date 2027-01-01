FROM php:8.2-apache

# Install system CA certificates (for TiDB Cloud TLS) and PHP MySQL extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates \
    && docker-php-ext-install mysqli pdo pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite and allow .htaccess overrides
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Basic production PHP defaults (can be overridden by APP_DEBUG=true in config/env.php)
RUN { \
        echo 'expose_php = Off'; \
        echo 'display_errors = Off'; \
        echo 'log_errors = On'; \
    } > /usr/local/etc/php/conf.d/grocify-prod.ini

# Copy application source into Apache's document root
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

# Listen on Render's injected PORT env var (falls back to 80 locally)
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
