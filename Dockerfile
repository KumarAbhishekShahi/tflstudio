# Local test image for Leap Discovery Studio (studio).
# For testing on your own computer only. The live site runs on cPanel shared hosting with PHP 8.4.
# Build and start everything with:  docker compose up --build
FROM php:8.4-apache

ENV DEBIAN_FRONTEND=noninteractive
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev libicu-dev msmtp msmtp-mta; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" gd intl mysqli pdo_mysql zip exif opcache; \
    a2enmod rewrite headers expires; \
    sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-local.ini
COPY docker/msmtprc /etc/msmtprc
COPY docker/ /opt/app-docker/
COPY --chown=www-data:www-data . /var/www/html/
RUN rm -rf /var/www/html/docker
RUN chmod +x /opt/app-docker/entrypoint.sh

ENV APP_WRITABLE_DIRS="/var/www/html/data /var/www/.tflgate_studio"
ENTRYPOINT ["/opt/app-docker/entrypoint.sh"]
CMD ["apache2-foreground"]
