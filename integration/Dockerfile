FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libxml2-dev libonig-dev libcurl4-openssl-dev git unzip ca-certificates \
 && docker-php-ext-install -j2 pdo_mysql dom soap curl mbstring \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /workspace
