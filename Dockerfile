##############################################
# Stage 1: Build frontend assets
##############################################

# Built assets are platform-independent, so this stage always runs natively
FROM --platform=$BUILDPLATFORM node:26-alpine AS npm
WORKDIR /app

COPY package.json package-lock.json /app/
RUN npm ci

COPY vite.config.js /app/
COPY resources/assets /app/resources/assets
RUN npm run build

##############################################
# Stage 2: nginx + PHP-FPM
##############################################

FROM serversideup/php:8.6-fpm-nginx-trixie

ENV PHP_OPCACHE_ENABLE=1 \
    NGINX_CLIENT_MAX_BODY_SIZE=1m \
    NGINX_ACCESS_LOG=/dev/null \
    TRUSTED_PROXY=off

USER root
# The image's default snippets add caching/security headers and gzip to every response and deny
# paths like /<token>/.env, which would alter the responses and captures of webhook requests
RUN rm /etc/nginx/server-opts.d/performance.conf /etc/nginx/server-opts.d/security.conf
COPY nginx.conf /etc/nginx/server-opts.d/webhook.conf
USER www-data

COPY --chown=www-data:www-data composer.json composer.lock /var/www/html/
RUN composer install --no-interaction --no-autoloader --no-dev --prefer-dist --no-scripts --no-cache

COPY --chown=www-data:www-data artisan /var/www/html/
COPY --chown=www-data:www-data storage /var/www/html/storage
COPY --chown=www-data:www-data bootstrap /var/www/html/bootstrap
COPY --chown=www-data:www-data public /var/www/html/public
COPY --chown=www-data:www-data config /var/www/html/config
COPY --chown=www-data:www-data routes /var/www/html/routes
COPY --chown=www-data:www-data resources/views /var/www/html/resources/views
COPY --chown=www-data:www-data app /var/www/html/app

# Config is not cached here since it's read from runtime environment variables
RUN composer dump-autoload --optimize --no-dev \
    && php artisan route:cache \
    && php artisan view:cache

COPY --chown=www-data:www-data --from=npm /app/public/build /var/www/html/public/build
