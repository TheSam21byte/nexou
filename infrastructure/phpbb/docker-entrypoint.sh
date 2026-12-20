#!/usr/bin/env bash
set -euo pipefail

WEBROOT="/var/www/html"
CONFIG_DIR="/var/www/phpbb-config"
CONFIG_FILE="${CONFIG_DIR}/config.php"
SEED_DIR="/usr/local/share/phpbb-seed"
INSTALL_BACKUP="/usr/local/share/phpbb-install-backup"

mkdir -p "${CONFIG_DIR}" "${WEBROOT}/cache" "${WEBROOT}/files" "${WEBROOT}/store" "${WEBROOT}/images"

# Inicializar volúmenes persistentes vacíos desde copias semilla de la imagen (sin sobrescribir datos existentes)
if [ -z "$(ls -A "${WEBROOT}/images" 2>/dev/null || true)" ] && [ -d "${SEED_DIR}/images" ]; then
    cp -a "${SEED_DIR}/images/." "${WEBROOT}/images/"
fi

if [ ! -f "${WEBROOT}/files/.htaccess" ] && [ -d "${SEED_DIR}/files" ]; then
    cp -an "${SEED_DIR}/files/." "${WEBROOT}/files/"
fi

if [ ! -f "${WEBROOT}/store/.htaccess" ] && [ -d "${SEED_DIR}/store" ]; then
    cp -an "${SEED_DIR}/store/." "${WEBROOT}/store/"
fi

# Asegurar config.php persistente mediante enlace simbólico
if [ ! -f "${CONFIG_FILE}" ]; then
    touch "${CONFIG_FILE}"
fi

if [ ! -L "${WEBROOT}/config.php" ]; then
    rm -f "${WEBROOT}/config.php"
    ln -s "${CONFIG_FILE}" "${WEBROOT}/config.php"
fi

# Detectar si phpBB ya fue instalado
IS_INSTALLED="false"
if [ -s "${CONFIG_FILE}" ] && grep -q "PHPBB_INSTALLED" "${CONFIG_FILE}"; then
    IS_INSTALLED="true"
fi

# Gestionar acceso a /install conforme a documentación oficial de phpBB
if [ "${IS_INSTALLED}" = "true" ] && [ "${PHPBB_ALLOW_INSTALL:-false}" != "true" ]; then
    if [ -d "${WEBROOT}/install" ]; then
        rm -rf "${INSTALL_BACKUP}"
        mv "${WEBROOT}/install" "${INSTALL_BACKUP}"
    fi
    chown root:www-data "${CONFIG_FILE}"
    chmod 0640 "${CONFIG_FILE}"
else
    if [ ! -d "${WEBROOT}/install" ] && [ -d "${INSTALL_BACKUP}" ]; then
        cp -a "${INSTALL_BACKUP}" "${WEBROOT}/install"
    fi
    chown www-data:www-data "${CONFIG_FILE}"
    chmod 0660 "${CONFIG_FILE}"
fi

# Permisos seguros para directorios que phpBB necesita escribir (nunca chmod 777)
mkdir -p "${WEBROOT}/images/avatars/upload"
chown -R www-data:www-data \
    "${WEBROOT}/cache" \
    "${WEBROOT}/files" \
    "${WEBROOT}/store" \
    "${WEBROOT}/images/avatars/upload"

chmod 0770 "${WEBROOT}/cache" "${WEBROOT}/files" "${WEBROOT}/store" "${WEBROOT}/images/avatars/upload"

exec apache2-foreground
