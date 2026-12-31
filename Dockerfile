FROM php:8.2-apache

# Extensions PHP pour MySQL (absentes de l'image par defaut => cause de l'erreur de connexion)
RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
