# 2Netib development image: PHP 8.3 + Apache with the extensions Moodle 5.3 requires.
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      git unzip libicu-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
      libzip-dev libpq-dev libxml2-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j4 gd intl zip pgsql soap exif opcache \
 && rm -rf /var/lib/apt/lists/*

# Moodle's PHPUnit suite checks for this locale.
RUN apt-get update && apt-get install -y --no-install-recommends locales \
 && sed -i 's/^# *\(en_AU.UTF-8\|en_US.UTF-8\)/\1/' /etc/locale.gen && locale-gen \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-netib.ini
COPY apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite

# Lets docker/school run Moodle's own functions at a time in the past. Nothing uses it unless asked to.
RUN apt-get update && apt-get install -y --no-install-recommends libfaketime && rm -rf /var/lib/apt/lists/*

RUN mkdir -p /var/moodledata /var/moodledata-check /var/phpunitdata /var/localcache \
 && chown www-data:www-data /var/moodledata /var/moodledata-check /var/phpunitdata /var/localcache

WORKDIR /var/www/html
