
FROM php:8.4-cli

# Install system dependencies required by PostgreSQL
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libicu-dev \
    && docker-php-ext-install pdo_pgsql intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Set the application directory
WORKDIR /var/www/html

# Start Laravel development server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]

EXPOSE 8000
