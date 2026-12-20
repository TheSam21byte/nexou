#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="${1:-}"
CONFIRM="${2:-}"

if [ -z "${BACKUP_DIR}" ] || [ "${CONFIRM}" != "--confirm" ]; then
    echo "Uso: $0 <carpeta_backup> --confirm" >&2
    exit 1
fi

if [ ! -f "${BACKUP_DIR}/database.sql" ] || [ ! -f "${BACKUP_DIR}/phpbb-data.tar.gz" ]; then
    echo "ERROR: Faltan database.sql o phpbb-data.tar.gz en ${BACKUP_DIR}." >&2
    exit 1
fi

echo "[1/3] Restaurando base de datos MariaDB..."
docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < "${BACKUP_DIR}/database.sql"

echo "[2/3] Restaurando archivos persistentes de phpBB..."
docker compose exec -T phpbb tar -xzf - -C / < "${BACKUP_DIR}/phpbb-data.tar.gz"

echo "[3/3] Limpiando caché y reiniciando phpbb..."
docker compose exec -T phpbb sh -c 'rm -rf /var/www/html/cache/production /var/www/html/cache/installer'
docker compose restart phpbb

echo "Restauración completada."
