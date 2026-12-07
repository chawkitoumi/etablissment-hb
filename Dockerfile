FROM php:8.2-apache

# Extensions PHP pour MySQL + modules Apache (rewrite pour .htaccess, headers pour la sécurité)
RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite headers \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Sessions durcies : cookie HttpOnly + SameSite, mode strict, pas d'affichage des erreurs PHP au client
RUN { \
    echo "session.cookie_httponly=1"; \
    echo "session.cookie_samesite=Lax"; \
    echo "session.use_strict_mode=1"; \
    echo "display_errors=Off"; \
    echo "log_errors=On"; \
    echo "expose_php=Off"; \
    } > /usr/local/etc/php/conf.d/zz-app.ini

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
