FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    ca-certificates \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo_mysql gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN printf "upload_max_filesize=256M\npost_max_size=260M\nmemory_limit=256M\nmax_execution_time=300\n" > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

RUN rm -rf /var/www/html/bin /var/www/html/android-wrapper /var/www/html/deploy-bundle /var/www/html/common/db.local.php /var/www/html/common/.installed.lock /var/www/html/beubihar.db* /var/www/html/*.zip /var/www/html/*.bak /var/www/html/*.corrupt \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/uploads \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

EXPOSE 8080

# Auto-initialize DB schema + seed BEU courses/organizers on container start, then bind IPv4 0.0.0.0:$PORT cleanly for ClawCloud Run / Cloud Containers
CMD ["sh", "-c", "php /var/www/html/install.php || true; P=${PORT:-8080}; printf \"Listen 0.0.0.0:%s\\n\" \"$P\" > /etc/apache2/ports.conf && sed -i \"s/:80/:$P/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
