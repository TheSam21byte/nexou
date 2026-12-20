FROM php:8.3.19-apache-bookworm

ARG PHPBB_VERSION=3.3.20
ARG PHPBB_SHA256=1121db76343d67749aa12091fdcf75089f5b0b99ab85c5968e70bc5d59d2e297
ARG PHPBB_URL=https://download.phpbb.com/pub/release/3.3/${PHPBB_VERSION}/phpBB-${PHPBB_VERSION}.tar.bz2

LABEL org.opencontainers.image.title="nexou-phpbb" \
      org.opencontainers.image.description="phpBB 3.3.20 oficial con extensiones y tema modular NexoU" \
      org.opencontainers.image.version="${PHPBB_VERSION}"

# Dependencias del sistema para extensiones PHP requeridas por phpBB y utilidades de descarga/verificación
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        bzip2 \
        ca-certificates \
        curl \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
        unzip; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" \
        gd \
        intl \
        mbstring \
        mysqli \
        opcache \
        xml \
        zip; \
    # Verificar en tiempo de build que las extensiones requeridas están activas
    php -r 'foreach (["mysqli","mbstring","xml","json","gd","zip","intl","zlib","curl"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "Missing PHP ext: $e\n"); exit(1); } }'; \
    a2enmod rewrite headers; \
    apt-get purge -y --auto-remove; \
    rm -rf /var/lib/apt/lists/*

# Descargar paquete oficial completo de phpBB y verificar SHA-256
RUN set -eux; \
    curl -fsSL "${PHPBB_URL}" -o /tmp/phpbb.tar.bz2; \
    echo "${PHPBB_SHA256}  /tmp/phpbb.tar.bz2" | sha256sum -c -; \
    rm -rf /var/www/html/*; \
    tar -xjf /tmp/phpbb.tar.bz2 -C /var/www/html --strip-components=1; \
    rm -f /tmp/phpbb.tar.bz2; \
    # Guardar semillas de directorios persistentes para inicializar volúmenes vacíos en primer arranque
    mkdir -p /usr/local/share/phpbb-seed; \
    cp -a /var/www/html/images /usr/local/share/phpbb-seed/images; \
    cp -a /var/www/html/files /usr/local/share/phpbb-seed/files; \
    cp -a /var/www/html/store /usr/local/share/phpbb-seed/store; \
    mkdir -p /var/www/phpbb-config; \
    chown -R root:www-data /var/www/html; \
    chmod -R g+rX /var/www/html

# Configuración Apache, PHP y endpoint ligero de healthcheck fuera del núcleo
COPY infrastructure/phpbb/apache-phpbb.conf /etc/apache2/sites-available/000-default.conf
COPY infrastructure/phpbb/php-phpbb.ini /usr/local/etc/php/conf.d/99-phpbb.ini
COPY infrastructure/phpbb/healthz.php /usr/local/share/phpbb-health/healthz.php
COPY infrastructure/phpbb/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

# Copiar extensiones propias y tema hijo en las rutas oficiales de phpBB (sin sobrescribir núcleo ni prosilver)
COPY extensions/university/ /var/www/html/ext/university/
COPY styles/university_theme/ /var/www/html/styles/university_theme/

RUN set -eux; \
    sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh; \
    chmod 0755 /usr/local/bin/docker-entrypoint.sh; \
    chown -R root:www-data /var/www/html/ext/university /var/www/html/styles/university_theme /usr/local/share/phpbb-health; \
    chmod -R a+rX /var/www/html/ext/university /var/www/html/styles/university_theme /usr/local/share/phpbb-health

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1/_healthz || exit 1

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
