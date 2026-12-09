FROM php:8.2-apache

# Install system dependencies for gd and zip PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql gd zip \
    && a2enmod rewrite headers \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Recommended PHP production/cloud configuration
RUN { \
    echo "display_errors=Off"; \
    echo "log_errors=On"; \
    echo "error_log=/proc/self/fd/2"; \
    echo "upload_max_filesize=20M"; \
    echo "post_max_size=20M"; \
    echo "session.cookie_httponly=1"; \
    echo "session.use_strict_mode=1"; \
} > /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html

COPY . /var/www/html/

# Ensure uploads directory exists and is writable
RUN mkdir -p /var/www/html/assets/uploads \
    && chown -R www-data:www-data /var/www/html/assets/uploads

# Copy Apache startup script and ensure Unix LF line endings
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
