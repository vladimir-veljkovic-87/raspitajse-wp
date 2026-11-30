FROM php:8.3-cli-bookworm@sha256:ab657f49471efd8ec265ce14ee20a855e19aee3f3ed3c55910528dab9fa3ffd8
RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server mariadb-client git rsync python3 ripgrep unzip ca-certificates \
    && docker-php-ext-install -j1 mysqli \
    && rm -rf /var/lib/apt/lists/*
