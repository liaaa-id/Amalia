
FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql

RUN a2enmod rewrite

COPY . /var/www/html/

RUN sed -i 's/Listen 80/Listen 3000/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:3000>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 3000

CMD ["apache2-foreground"]
