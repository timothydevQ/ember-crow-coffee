FROM wordpress:7-php8.3-fpm
RUN pecl install redis && docker-php-ext-enable redis \
 && apt-get update && apt-get install -y --no-install-recommends msmtp && rm -rf /var/lib/apt/lists/* \
 && printf 'account default\nhost mailpit\nport 1025\nfrom roastery@ember.local\n' > /etc/msmtprc \
 && mkdir -p /var/log/ember && chown www-data:www-data /var/log/ember
COPY php.ini /usr/local/etc/php/conf.d/zz-ember.ini
