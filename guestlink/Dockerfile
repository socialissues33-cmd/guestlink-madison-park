# GuestLink – Madison Park Hotel (Production Laravel 12 + SQLite WAL Container)
# Optimized for Render.com Free Tier (512MB RAM), Railway.app, Fly.io, or any Docker cloud host.
FROM php:8.3-apache

# Install runtime libs + temporary build deps, compile PHP extensions, then purge *-dev packages for a lean image
RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip \
        sqlite3 \
        libsqlite3-0 \
        libpng16-16 \
        libjpeg62-turbo \
        libfreetype6 \
        libzip4 \
        libonig5 \
        libsqlite3-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_sqlite \
        gd \
        bcmath \
        zip \
        mbstring \
        opcache \
    && apt-get purge -y --auto-remove \
        libsqlite3-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libonig-dev \
    && a2enmod rewrite deflate headers expires \
    && rm -rf /var/lib/apt/lists/*

# Tune PHP & OPcache for fast responses while staying safely inside 512MB cloud container RAM
RUN { \
        echo "memory_limit=128M"; \
        echo "upload_max_filesize=12M"; \
        echo "post_max_size=16M"; \
        echo "max_execution_time=45"; \
        echo "realpath_cache_size=4096K"; \
        echo "realpath_cache_ttl=600"; \
        echo "opcache.enable=1"; \
        echo "opcache.enable_file_override=1"; \
        echo "opcache.memory_consumption=64"; \
        echo "opcache.interned_strings_buffer=12"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "expose_php=Off"; \
    } > /usr/local/etc/php/conf.d/guestlink-prod.ini

# Tune Apache mpm_prefork to prevent OOM crashes under concurrent guest polling spikes on 512MB RAM
RUN { \
        echo '<IfModule mpm_prefork_module>'; \
        echo '    StartServers             2'; \
        echo '    MinSpareServers          2'; \
        echo '    MaxSpareServers          5'; \
        echo '    MaxRequestWorkers        16'; \
        echo '    MaxConnectionsPerChild   500'; \
        echo '</IfModule>'; \
    } > /etc/apache2/mods-available/mpm_prefork.conf

# Configure Apache DocumentRoot -> /var/www/html/public + KeepAlive + Gzip + Safe Versioned Static Cache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && { \
        echo 'ServerTokens Prod'; \
        echo 'ServerSignature Off'; \
        echo 'KeepAlive On'; \
        echo 'MaxKeepAliveRequests 100'; \
        echo 'KeepAliveTimeout 5'; \
        echo '<Directory /var/www/html/public>'; \
        echo '    Options -Indexes +FollowSymLinks'; \
        echo '    AllowOverride All'; \
        echo '    Require all granted'; \
        echo '    <FilesMatch "\.(jpg|jpeg|png|webp|gif|svg|css|js|ico|woff2)$">'; \
        echo '        Header set Cache-Control "public, max-age=604800, stale-while-revalidate=86400"'; \
        echo '        <If "%{QUERY_STRING} =~ /(^|&)v=/">'; \
        echo '            Header set Cache-Control "public, max-age=31536000, immutable"'; \
        echo '        </If>'; \
        echo '    </FilesMatch>'; \
        echo '</Directory>'; \
        echo '<IfModule mod_deflate.c>'; \
        echo '    AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript text/javascript application/json image/svg+xml application/xml'; \
        echo '</IfModule>'; \
    } > /etc/apache2/conf-available/guestlink.conf \
    && a2enconf guestlink

WORKDIR /var/www/html

# Install Composer dependencies first for faster Docker layer caching
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy application source (includes public/images and bundled database/database.sqlite)
COPY . .

# Run package discovery, pre-compile Blade views & events, and ensure writable runtime directories
RUN mkdir -p \
        storage/app/public \
        storage/app/backups \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        public/uploads/maintenance \
        public/uploads/service \
        public/uploads/menu \
    && rm -f bootstrap/cache/*.php storage/tunnel.log database/*.sqlite-wal database/*.sqlite-shm \
    && composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan view:cache \
    && php artisan event:cache \
    && chown -R www-data:www-data storage bootstrap/cache database public/uploads \
    && chmod -R 775 storage bootstrap/cache database public/uploads

# Install production entrypoint (strip CRLF in case built from Windows)
COPY docker/entrypoint.sh /usr/local/bin/guestlink-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/guestlink-entrypoint.sh \
    && chmod +x /usr/local/bin/guestlink-entrypoint.sh

ENV PORT=8080
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:' . (getenv('PORT') ?: '8080') . '/up') !== false ? 0 : 1);"

ENTRYPOINT ["/usr/local/bin/guestlink-entrypoint.sh"]
