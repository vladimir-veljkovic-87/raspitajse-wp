FROM raspitajse-data-readiness-2715:latest
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype && docker-php-ext-install -j2 gd && rm -rf /var/lib/apt/lists/*
