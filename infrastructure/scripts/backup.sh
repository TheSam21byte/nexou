#!/usr/bin/env bash
set -euo pipefail

OUTPUT_DIR="${1:-backups/backup-$(date +%Y%m%d-%H%M%S)}"
mkdir -p "${OUTPUT_DIR}"

echo "[1/2] Exportando base de datos MariaDB..."
docker compose exec -T db sh -c 'mariadb-dump --single-transaction --quick -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > "${OUTPUT_DIR}/database.sql"

echo "[2/2] Archivando config.php, files/, images/ y store/ desde phpbb..."
docker compose exec -T phpbb tar -czf - -C / var/www/phpbb-config var/www/html/files var/www/html/images var/www/html/store > "${OUTPUT_DIR}/phpbb-data.tar.gz"

echo "Respaldo completado en: ${OUTPUT_DIR}"
