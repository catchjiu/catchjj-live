# catchjj.com - PHP 8.1 + Apache image for Coolify
FROM php:8.1-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends msmtp ca-certificates libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libzip-dev libcurl4-openssl-dev libonig-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql mbstring gd curl zip \
 && rm -rf /var/lib/apt/lists/*

# Apache: mod_rewrite + mod_headers, allow .htaccess overrides
RUN a2enmod rewrite headers expires \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && printf 'ServerName https://localhost:443\nUseCanonicalName Off\nSetEnvIf X-Forwarded-Proto "https" HTTPS=on\n' > /etc/apache2/conf-available/servername.conf && a2enconf servername

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-catchjj.ini
COPY docker/entrypoint.sh /usr/local/bin/catchjj-entrypoint
RUN chmod +x /usr/local/bin/catchjj-entrypoint

COPY public_html/ /var/www/html/

# Writable folders: uploads, cache (webroot) and catchjj_private (sibling of webroot,
# = dirname(__DIR__, 2) from admin/). Mount persistent volumes on all three.
RUN mkdir -p /var/www/html/uploads /var/www/html/cache /var/www/catchjj_private \
 && chown -R www-data:www-data /var/www/html/uploads /var/www/html/cache /var/www/catchjj_private

ENTRYPOINT ["catchjj-entrypoint"]
CMD ["apache2-foreground"]
