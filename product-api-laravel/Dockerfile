# syntax=docker/dockerfile:1
# Images de l'API Laravel (Lab 11) : un seul Dockerfile avec deux cibles finales
#   docker build --target app   -> PHP-FPM (code + vendor, sans fichiers de dev)
#   docker build --target nginx -> Nginx qui sert public/ et passe le PHP a PHP-FPM
# Le lab utilisait php:8.2 ; le lock est resolu pour PHP 8.3 (Laravel 12, voir README).

# ---- Base commune : PHP-FPM alpine + extensions ----
FROM php:8.3-fpm-alpine AS base
RUN docker-php-ext-install pdo_mysql opcache \
 && rm -rf /tmp/* /usr/src/php*
# reglages opcache pour la production
RUN { \
      echo 'opcache.enable=1'; \
      echo 'opcache.validate_timestamps=0'; \
      echo 'opcache.memory_consumption=64'; \
      echo 'opcache.max_accelerated_files=10000'; \
    } > /usr/local/etc/php/conf.d/opcache-prod.ini
WORKDIR /var/www

# ---- Etape de build : dependances Composer ----
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# d'abord composer.json/lock (cache), sans scripts ni autoloader car le code n'est pas encore la
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist \
 && composer clear-cache
# ensuite le code (tests, .git, node_modules... exclus par .dockerignore)
COPY . .
# exercice 3 : on retire tests, docker/, logs, les sources de swagger-ui (seul dist/ sert)
# et les source maps / .md de vendor
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
 && php artisan package:discover --ansi \
 && php artisan l5-swagger:generate \
 && rm -rf tests docker storage/logs/*.log \
 && find vendor/swagger-api/swagger-ui -mindepth 1 -maxdepth 1 ! -name dist -exec rm -rf {} + \
 && find vendor -type f \( -name '*.map' -o -name '*.md' \) -delete

# ---- Cible PHP-FPM ----
FROM base AS app
COPY --from=vendor --chown=www-data:www-data /var/www /var/www
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint
# storage et bootstrap/cache doivent etre inscriptibles par www-data
RUN chmod -R ug+rwX storage bootstrap/cache
USER www-data
EXPOSE 9000
# FPM ecoute seulement apres les migrations (voir entrypoint)
HEALTHCHECK --interval=10s --timeout=3s --start-period=30s --retries=5 \
  CMD ["php", "-r", "exit(@fsockopen('127.0.0.1', 9000) ? 0 : 1);"]
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm", "-F"]

# ---- Cible Nginx ----
FROM nginx:1.29-alpine AS nginx
# le template est passe a envsubst au demarrage (PHP_FPM_HOST)
ENV PHP_FPM_HOST=php-fpm
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
# Nginx doit pouvoir lire public/ (fichiers statiques et index.php)
COPY --from=vendor /var/www/public /var/www/public
EXPOSE 80
# nginx:alpine n'a pas curl : wget de busybox
HEALTHCHECK --interval=10s --timeout=3s --start-period=20s --retries=5 \
  CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1/health"]
