FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libcurl4-openssl-dev \
    ca-certificates \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql sqlite3 gd zip curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN printf "upload_max_filesize=256M\npost_max_size=260M\nmemory_limit=256M\nmax_execution_time=300\n" > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

RUN rm -rf /var/www/html/bin /var/www/html/android-wrapper /var/www/html/deploy-bundle /var/www/html/common/db.local.php /var/www/html/common/.installed.lock /var/www/html/beubihar.db* /var/www/html/*.zip /var/www/html/*.bak /var/www/html/*.corrupt \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/uploads

EXPOSE 80

# Auto-initialize DB schema + seed BEU courses/organizers on container start, then serve Apache on $PORT
CMD ["sh", "-c", "php /var/www/html/install.php || true; PORT=${PORT:-80}; sed -i \"s/80/$PORT/g\" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
