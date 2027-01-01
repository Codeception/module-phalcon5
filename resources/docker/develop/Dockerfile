# syntax=docker/dockerfile:1
ARG PHP_VERSION=8.4

FROM php:${PHP_VERSION}-fpm

ARG UID=1000
ARG GID=1000
ARG USER=phalcon
ARG GROUP=phalcon

ENV COMPOSER_HOME=/app/.composer

COPY --from=composer/composer:2 --chmod=0755 /usr/bin/composer /usr/bin/composer
COPY --chown=${UID}:${GID} resources/docker/develop/.bashrc /app/.bashrc
COPY resources/docker/develop/extra.ini /usr/local/etc/php/conf.d/extra.ini

SHELL [ "/bin/bash", "-o", "pipefail", "-c" ]

RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt/lists,sharing=locked <<EOT
set -eux
# Add user and group
groupadd -g "${GID}" "${GROUP}"
useradd -l -u "${UID}" -g "${GID}" -d /app -s /bin/bash "${USER}"
install -d -m 0770 -o "${USER}" -g "${GROUP}" /app "${COMPOSER_HOME}"
# Production php.ini
cp -p /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
# Dev utilities
apt-get update
apt-get install -yq --no-install-recommends \
    git \
    libtool \
    locales \
    nano \
    unzip \
    wget \
    zip
# tests/_bootstrap.php uses this locale
sed -i -e 's/# en_US.UTF-8 UTF-8/en_US.UTF-8 UTF-8/' /etc/locale.gen
locale-gen
# Own the WORKDIR
install -d -o "${USER}" -g "${GROUP}" /srv
EOT

ARG PHALCON_VERSION=5.25.0
# PIE refuses versions that have security advisories. "false" permits them
ARG BLOCK_INSECURE=true

# PIE installs and enables Phalcon. It is only available during this step.
# This step does not use the apt cache: its lock makes parallel builds wait.
RUN --mount=type=bind,from=ghcr.io/php/pie:1-bin,source=/pie,target=/usr/local/bin/pie <<EOT
set -eux
docker-php-ext-install pdo_mysql
# A separate Composer home: the setting must not apply to the project
install -d /opt/pie
echo "{\"config\":{\"audit\":{\"block-insecure\":${BLOCK_INSECURE}}}}" > /opt/pie/config.json
COMPOSER_HOME=/opt/pie pie install --no-cache "phalcon/cphalcon:${PHALCON_VERSION}"
rm -r /opt/pie
# Stop the build if the extension does not load
php -m | grep -x phalcon
EOT

# The PHP 8.6 image does not have mbstring. Codeception needs it
RUN <<EOT
set -eux
if ! php -m | grep -qx mbstring; then
    apt-get update
    apt-get install -yq --no-install-recommends libonig-dev
    docker-php-ext-install mbstring
    rm -rf /var/lib/apt/lists/*
fi
EOT

WORKDIR /srv
USER ${USER}
