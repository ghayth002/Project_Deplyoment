# =============================================
# GreenBite — Dockerfile for Render deployment
# PHP 8.2 + Apache, document root = app/views/public
# =============================================

FROM php:8.2-apache

# ── System dependencies ───────────────────────────────────────────────────────
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    unzip \
    curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        pdo \
        pdo_mysql \
        gd \
        mbstring \
        zip \
        exif \
        pcntl \
        bcmath \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# ── Enable Apache modules ─────────────────────────────────────────────────────
RUN a2enmod rewrite headers

# ── Apache virtual host — point document root to app/views/public ─────────────
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/app/views/public\n\
    <Directory /var/www/html/app/views/public>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    # Allow access to the rest of the project (config, vendor, models)\n\
    <Directory /var/www/html>\n\
        Options -Indexes\n\
        AllowOverride None\n\
        Require all denied\n\
    </Directory>\n\
    # But allow public directory\n\
    <Directory /var/www/html/app/views/public>\n\
        Require all granted\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

# ── PHP configuration ─────────────────────────────────────────────────────────
RUN echo "upload_max_filesize = 20M\n\
post_max_size = 25M\n\
max_execution_time = 60\n\
memory_limit = 256M\n\
display_errors = Off\n\
log_errors = On" > /usr/local/etc/php/conf.d/greenbite.ini

# ── Copy project files ────────────────────────────────────────────────────────
WORKDIR /var/www/html
COPY . .

# ── Fix permissions ───────────────────────────────────────────────────────────
RUN chown -R www-data:www-data /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \;

# ── Render uses port 10000 by default for web services ────────────────────────
# Apache listens on 80, Render routes external traffic to it
EXPOSE 80

CMD ["apache2-foreground"]
