FROM node:22.23.4-alpine AS assets
WORKDIR /app
# Konteks build = root repo (lihat docker-compose.yml)
COPY frontend/package*.json ./frontend/
RUN cd frontend && npm ci
COPY frontend ./frontend
COPY backend/resources/views ./backend/resources/views
RUN cd frontend && npm run build

FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev unzip \
    && docker-php-ext-install pdo_mysql zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
# Batas unggah PHP (bawaan 2M) harus >= aturan aplikasi 10 MB/berkas; sampai 13 berkas per permintaan
RUN echo "upload_max_filesize=12M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size=140M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_file_uploads=30" >> /usr/local/etc/php/conf.d/uploads.ini
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf     && sed -ri 's/Listen 80$/Listen 8080/; s/:80>/:8080>/' /etc/apache2/ports.conf /etc/apache2/sites-available/*.conf     && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 /var/log/apache2

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY backend/ .
COPY --from=assets /app/backend/public/build public/build
RUN composer dump-autoload --optimize --no-dev --no-interaction
COPY backend/docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint     && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache     && chown -R www-data:www-data storage bootstrap/cache
# Non-root: Apache mendengarkan di 8080 (port <1024 butuh root)
USER www-data
EXPOSE 8080
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
