FROM php:8.2-apache

# 1. Встановлюємо системні залежності та драйвери для PostgreSQL
RUN apt-get update && apt-get install -y \
    libpq-dev \
    krb5-user \
    libapache2-mod-auth-gssapi \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers auth_gssapi

RUN echo "ServerName kea-viewer.example.local" > /etc/apache2/conf-available/servername.conf && \
    a2enconf servername

RUN mkdir -p /etc/apache2/keytabs

# Копіювання файлу keytab всередину образу
COPY ./auth/http.keytab /etc/apache2/keytabs/http.keytab

RUN chgrp www-data /etc/apache2/keytabs/http.keytab && \
    chmod 640 /etc/apache2/keytabs/http.keytab

# Копіювання конфігу krb5.conf
COPY ./auth/krb5.conf /etc/krb5.conf
RUN chmod 644 /etc/krb5.conf

COPY config/site.conf /etc/apache2/sites-available/000-default.conf

COPY src/ /var/www/html/

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80