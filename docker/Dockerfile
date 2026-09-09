# Fuerzalia - imagen de desarrollo: Apache + PHP 8.3
#
# No se usa en Hostinger; allí el servidor ya viene montado. Esto es
# solo para poder probar la aplicación en local sin instalar nada.

FROM php:8.3-apache

# pdo_mysql es imprescindible; el resto ya viene en la imagen base.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers expires

# La raíz del dominio es /public, igual que hay que configurar en Hostinger.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri 's!DocumentRoot /var/www/html!DocumentRoot ${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
    # Sin AllowOverride All, Apache ignora el .htaccess y las rutas amigables
    # no funcionarían.
    && printf '<Directory /var/www/html/public>\n\
    Options -Indexes +FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n' > /etc/apache2/conf-available/fuerzalia.conf \
    && a2enconf fuerzalia

# En desarrollo queremos ver los errores.
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html

# Al arrancar: si no hay config.php, se crea a partir de la de Docker.
COPY entrypoint.sh /usr/local/bin/fuerzalia-entrypoint
RUN chmod +x /usr/local/bin/fuerzalia-entrypoint

ENTRYPOINT ["fuerzalia-entrypoint"]
CMD ["apache2-foreground"]
