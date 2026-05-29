# =========================
# 1. FRONTEND BUILD STAGE
# =========================
FROM node:18 AS node_builder

WORKDIR /app
COPY . .

RUN npm install
RUN npm run build


# =========================
# 2. PHP APACHE RUNTIME
# =========================
FROM php:7.4-apache

RUN apt-get update && apt-get install -y \
    git unzip curl libzip-dev libicu-dev libonig-dev \
    libxml2-dev libxslt1-dev libldap2-dev \
    imagemagick ghostscript poppler-utils ffmpeg \
    gosu \
    && docker-php-ext-install \
        pdo_mysql \
        mbstring \
        zip \
        intl \
        xsl \
        ldap \
        opcache \
        pcntl \
        sockets

RUN a2enmod rewrite

# composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# copy backend source
COPY . .

# copy NODE 18 build result
COPY --from=node_builder /app/node_modules ./node_modules
COPY --from=node_builder /app /var/www/html
COPY --from=node_builder /app/plugins ./plugins

# install php deps
RUN composer install --no-dev --optimize-autoloader

# symfony asset publish
RUN php symfony plugin:publish-assets || true

# install acpu
RUN pecl install apcu \
    && docker-php-ext-enable apcu
#install memcache
RUN pecl channel-update pecl.php.net \
    && pecl install memcache-4.0.5.2 \
    && docker-php-ext-enable memcache

RUN echo "memory_limit=2048M" > /usr/local/etc/php/conf.d/zz-memory.ini

RUN chown -R www-data:www-data /var/www/html

COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh
ENTRYPOINT ["/entrypoint.sh"]

CMD ["apache"]
