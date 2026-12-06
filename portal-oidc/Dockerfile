FROM php:8.4-apache

# PHP: 本番用設定（エラーを画面に出さない）＋タイムゾーン
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && echo "date.timezone=Asia/Tokyo" > "$PHP_INI_DIR/conf.d/timezone.ini"

# Apache: HTTPS を有効化
RUN a2enmod ssl rewrite headers \
 && a2dissite 000-default
COPY apache/portal.conf /etc/apache2/sites-available/portal.conf
RUN a2ensite portal

# PHP ライブラリ（jumbojett/openid-connect-php）を composer で導入
#   curl 拡張は php イメージに同梱済み
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/portal
COPY src/composer.json ./
RUN composer install --no-dev --no-interaction --optimize-autoloader

COPY src/ ./
