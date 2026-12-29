FROM php:8.4.27-apache-trixie
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite
COPY docker/php.ini /usr/local/etc/php/conf.d/locanda.ini
COPY docker/apache.conf /etc/apache2/conf-enabled/zz-locanda.conf
