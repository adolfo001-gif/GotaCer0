# Gota Cero para Render: PHP 8.3 + Apache
FROM php:8.3-apache

# Extensión de MySQL, certificados (conexión cifrada a la base) y módulos de Apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends ca-certificates \
 && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers

# PHP en modo producción (sin mostrar errores al público) y límites acordes a la app (fotos de 3 MB)
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf '%s\n' \
    'upload_max_filesize=4M' \
    'post_max_size=6M' \
    'expose_php=Off' \
    'display_errors=Off' \
    'log_errors=On' \
    'date.timezone=America/Mexico_City' \
    > "$PHP_INI_DIR/conf.d/zz-simcra.ini"

# Apache: respeta los .htaccess del proyecto y escucha en el puerto que indique Render
RUN printf '%s\n' \
    'ServerName localhost' \
    'ServerTokens Prod' \
    'ServerSignature Off' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '</Directory>' \
    > /etc/apache2/conf-available/simcra.conf \
 && a2enconf simcra

ENV PORT=10000
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 10000
