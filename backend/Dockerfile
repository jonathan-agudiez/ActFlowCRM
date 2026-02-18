FROM php:8.3-cli

# System deps
RUN apt-get update && apt-get install -y \
    git unzip curl rsync libzip-dev libpng-dev libonig-dev libxml2-dev \
    mariadb-client \
    libssl-dev pkg-config \
 && docker-php-ext-install pdo_mysql zip \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && rm -rf /var/lib/apt/lists/*

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www/html

# Copy custom overlay
COPY custom /opt/actflow-custom
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000
CMD ["/entrypoint.sh"]
