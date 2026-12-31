# Konteks build = folder irr-project (lihat docker-compose.yml di folder ini)
FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev unzip \
    && docker-php-ext-install pdo_mysql zip \
    && a2enmod rewrite remoteip \
    && rm -rf /var/lib/apt/lists/*
COPY irr-backend/sys-config/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
# Ambil IP asli pengguna dari header kiriman nginx frontend
COPY irr-backend/sys-config/remoteip.conf /etc/apache2/conf-enabled/remoteip.conf
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri 's/Listen 80$/Listen 8080/; s/:80>/:8080>/' /etc/apache2/ports.conf /etc/apache2/sites-available/*.conf \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 /var/log/apache2

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY irr-backend/composer.json irr-backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY irr-backend/ .
# Laravel hanya butuh manifest; file aset disajikan container frontend
COPY --from=assets /usr/share/nginx/html/build/manifest.json public/build/manifest.json
RUN composer dump-autoload --optimize --no-dev --no-interaction
COPY irr-backend/sys-config/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
# Non-root: Apache mendengarkan di 8080 (port <1024 butuh root)
USER www-data
EXPOSE 8080
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
