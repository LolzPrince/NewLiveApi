# Этап сборки
FROM php:8.3-fpm as builder

# Установка зависимостей и очистка кэша
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype-dev \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Настройка PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install pdo_mysql mbstring zip exif gd

# Установка Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Создание пользователя
RUN groupadd -g 1000 appuser && useradd -u 1000 -g appuser -m appuser
USER appuser

# Этап выполнения
FROM php:8.3-fpm

# Копируем только нужные файлы из builder
COPY --from=builder /usr/local/etc/php /usr/local/etc/php
COPY --from=builder /usr/local/bin/composer /usr/local/bin/composer
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/

# Установка только runtime зависимостей
RUN apt-get update && apt-get install -y \
    libpng20 \
    libjpeg62-turbo \
    libfreetype6 \
    libzip4 \
    libonig5 \
    libxml2 \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Копирование конфигов
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

# Создание пользователя
RUN groupadd -g 1000 appuser && useradd -u 1000 -g appuser -m appuser
USER appuser

# Рабочая директория
WORKDIR /var/www

# Точка входа
CMD ["php-fpm"]
