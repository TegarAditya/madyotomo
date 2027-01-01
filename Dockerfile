FROM dunglas/frankenphp:php8.4-alpine AS php-base

RUN install-php-extensions \
    ctype \
    curl \
    dom \
    fileinfo \
    filter \
    gd \
    hash \
    intl \
    mbstring \
    openssl \
    pcntl \
    pcre \
    pdo \
    pdo_mysql \
    session \
    tokenizer \
    xml \
    zip \
    @composer


FROM php-base AS php-vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-scripts --prefer-dist --no-dev --no-interaction --optimize-autoloader


FROM node:22-alpine AS node-builder
WORKDIR /app

COPY package*.json ./

COPY vite.config.js ./

RUN npm ci --silent

COPY resources/ ./resources/

# Vite imports Filament theme files from /vendor path.
COPY --from=php-vendor /app/vendor ./vendor

RUN npm run build


FROM php-base

RUN addgroup -g 1000 app \
    && adduser -D -u 1000 -G app app

WORKDIR /app

# Copy application files
COPY --chown=app:app . .

# Reuse installed PHP dependencies from php-vendor stage
COPY --from=php-vendor --chown=app:app /app/vendor ./vendor

# Copy built assets from the node-builder stage
# Adjust paths if your build outputs elsewhere
COPY --from=node-builder /app/public ./public

# Dump authoritative classmap autoloader (config/routes/views are cached at startup)
RUN composer dump-autoload --optimize --classmap-authoritative

RUN mkdir -p storage bootstrap/cache /data/caddy /config/caddy \
    && chown -R app:app storage bootstrap/cache public/build /data /config \
    && chmod -R 775 storage bootstrap/cache public/build

COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

USER app

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["php", "artisan", "octane:frankenphp", "--workers=2"]