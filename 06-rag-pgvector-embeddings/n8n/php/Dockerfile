# The official PHP image cannot talk to Postgres - we add the pdo_pgsql driver.

# Base: official PHP 8.5 for the command line (cli), on Debian "trixie"
FROM php:8.5.13-cli-trixie

# 1. download the list of Linux packages
# 2. install libpq-dev - the Postgres library the driver needs
# 3. docker-php-ext-install pdo_pgsql - the important line: the Postgres driver for PHP
# 4. clean up the package list - smaller image
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && rm -rf /var/lib/apt/lists/*

# Default folder in the container - our rag folder is shared here (see compose.yaml: ../rag:/app)
WORKDIR /app
