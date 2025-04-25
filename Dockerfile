FROM php:8.1-fpm

# Установка зависимостей
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    locales \
    zip \
    jpegoptim optipng pngquant gifsicle \
    vim \
    unzip \
    git \
    curl \
    libzip-dev \
    libonig-dev \
    libxml2-dev

# Очистка кеша
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Установка PHP расширений
RUN docker-php-ext-install pdo_mysql mbstring zip exif pcntl
RUN docker-php-ext-install gd
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install -j$(nproc) gd

# Установка Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Настройка рабочей директории
WORKDIR /var/www

# Копирование существующего composer.lock и composer.json
COPY composer.lock composer.json /var/www/

# Установка зависимостей проекта
RUN composer install --no-scripts --no-autoloader

# Копирование всего проекта
COPY . /var/www

# Генерация автозагрузчика
RUN composer dump-autoload --optimize && \
    composer run-script post-install-cmd

# Права на запись
RUN chown -R www-data:www-data /var/www/storage
RUN chmod -R 775 /var/www/storage
