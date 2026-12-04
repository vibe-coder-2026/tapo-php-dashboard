FROM debian:13-slim
ENV TERM=xterm \
    TZ=Europe/Sofia \
    DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get install --no-install-recommends -y \
    curl \
    php-cli \
    php-curl \
    php-mbstring \
    php-sqlite3 \
    unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=docker.io/composer:2.2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist

COPY src/ src/
COPY *.php ./

EXPOSE 9100

CMD ["php", "launcher.php", "--port=9100"]
