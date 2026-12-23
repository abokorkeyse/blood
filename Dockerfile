FROM php:8.2-apache

RUN apt-get update \
    && apt-get upgrade -y \
    && docker-php-ext-install mysqli \
    && php -r 'exit(extension_loaded("curl") && extension_loaded("mbstring") ? 0 : 1);' \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-blood.conf /etc/apache2/sites-available/000-default.conf
RUN echo 'expose_php=Off' > "$PHP_INI_DIR/conf.d/blood.ini"
COPY *.php *.css *.js manifest.webmanifest offline.html /var/www/html/
COPY api/ /var/www/html/api/
COPY assets/ /var/www/html/assets/
COPY downloads/ /var/www/html/downloads/
COPY image/ /var/www/html/image/
COPY includes/ /var/www/html/includes/

RUN test ! -e /var/www/html/config.php \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

HEALTHCHECK --interval=15s --timeout=5s --start-period=10s --retries=3 \
    CMD php -r '$r=json_decode(file_get_contents("http://127.0.0.1/api/health"),true); exit(($r["data"]["status"] ?? "") === "healthy" ? 0 : 1);'

EXPOSE 80
