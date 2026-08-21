FROM php:8.4-fpm-alpine

# Instalar dependencias del sistema requeridas para PostgreSQL, Redis y utilidades
RUN apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS

# Instalar extensiones nativas de PHP
RUN docker-php-ext-install pdo pdo_pgsql zip mbstring pcntl

# Instalar extensión de Redis vía PECL
RUN pecl install redis && docker-php-ext-enable redis

# Limpiar cache de compilación para reducir tamaño de la imagen
RUN apk del $PHPIZE_DEPS

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copiar código del proyecto
COPY backend /var/www/html/backend

# Directorio de trabajo en el contenedor
WORKDIR /var/www/html/backend

# Instalar dependencias PHP (para producción)
# RUN composer install --no-dev --optimize-autoloader

# Ajuste de permisos básico
RUN chown -R www-data:www-data /var/www/html

USER www-data

# Script de arranque (opcional)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
# RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000
CMD ["php-fpm"]
