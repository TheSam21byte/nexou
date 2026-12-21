#!/usr/bin/env bash
set -euo pipefail

ENV_FILE="${ENV_FILE:-.env}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-AdminNexoU2026!}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@nexou.local}"
DEMO_PASSWORD="${NEXOU_DEMO_PASSWORD:-DemoNexoU2026!}"

if [ ! -f "${ENV_FILE}" ]; then
    echo "ERROR: No existe ${ENV_FILE}. Copia .env.example a .env primero." >&2
    exit 1
fi

get_env() {
    grep -E "^$1=" "${ENV_FILE}" | head -n1 | cut -d'=' -f2- || true
}

HTTP_PORT="$(get_env HTTP_PORT)"; HTTP_PORT="${HTTP_PORT:-8080}"
DB_NAME="$(get_env DB_NAME)"; DB_NAME="${DB_NAME:-nexou_phpbb}"
DB_USER="$(get_env DB_USER)"; DB_USER="${DB_USER:-nexou_user}"
DB_PASS="$(get_env DB_PASSWORD)"
APP_NAME="$(get_env APP_NAME)"; APP_NAME="${APP_NAME:-NexoU}"

echo "[1/6] Levantando y esperando salud de los contenedores..."
docker compose --env-file "${ENV_FILE}" up -d --build --wait

echo "[2/6] Verificando estado de instalación de phpBB..."
if ! curl -fsS "http://127.0.0.1:${HTTP_PORT}/_healthz" | grep -q '"installed":true'; then
    TMP_CFG="$(mktemp)"
    cat > "${TMP_CFG}" <<EOF
installer:
    admin:
        name: ${ADMIN_USER}
        password: ${ADMIN_PASSWORD}
        email: ${ADMIN_EMAIL}
    board:
        lang: en
        name: ${APP_NAME}
        description: Diferentes universidades. Una sola comunidad
    database:
        dbms: mysqli
        dbhost: db
        dbport: ''
        dbuser: ${DB_USER}
        dbpasswd: ${DB_PASS}
        dbname: ${DB_NAME}
        table_prefix: phpbb_
    email:
        enabled: false
        smtp_delivery: false
    server:
        cookie_secure: false
        server_protocol: 'http://'
        force_server_vars: false
        server_name: localhost
        server_port: ${HTTP_PORT}
        script_path: /
    extensions: []
EOF
    PHPBB_CID="$(docker compose --env-file "${ENV_FILE}" ps -q phpbb)"
    docker cp "${TMP_CFG}" "${PHPBB_CID}:/tmp/install-config.yml"
    rm -f "${TMP_CFG}"
    docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php /var/www/html/install/phpbbcli.php install /tmp/install-config.yml
    docker compose --env-file "${ENV_FILE}" exec -T phpbb rm -f /tmp/install-config.yml
    docker compose --env-file "${ENV_FILE}" restart phpbb
    sleep 4
fi

echo "[3/6] Instalando y activando university_theme..."
docker compose --env-file "${ENV_FILE}" exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' <<'SQL'
INSERT INTO phpbb_styles (style_name, style_copyright, style_active, style_path, bbcode_bitfield, style_parent_id, style_parent_tree)
SELECT 'university_theme', 'NexoU Academic Team (E2)', 1, 'university_theme', 'kNg=', 1, 'prosilver'
WHERE NOT EXISTS (SELECT 1 FROM phpbb_styles WHERE style_path = 'university_theme');
UPDATE phpbb_config SET config_value = (SELECT style_id FROM phpbb_styles WHERE style_path = 'university_theme' LIMIT 1) WHERE config_name = 'default_style';
UPDATE phpbb_config SET config_value = 1 WHERE config_name = 'override_user_style';
SQL

echo "[4/6] Habilitando extensiones (community, wiki, aiassistant) y aplicando migraciones pendientes..."
for ext in university/community university/wiki university/aiassistant; do
    docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php extension:disable "${ext}" >/dev/null 2>&1 || true
    docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php extension:enable "${ext}"
done
docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php cache:purge

echo "[5/6] Sembrando datos sintéticos idempotentes..."
docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php nexou:community validate
docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php nexou:community apply
docker compose --env-file "${ENV_FILE}" exec -T -u www-data -e "NEXOU_DEMO_PASSWORD=${DEMO_PASSWORD}" phpbb php bin/phpbbcli.php nexou:community demo
docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php nexou:wiki:seed

echo "[6/6] Purgando caché y verificando estado..."
docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php cache:purge
docker compose --env-file "${ENV_FILE}" exec -T -u www-data phpbb php bin/phpbbcli.php nexou:community status

echo "MVP NexoU listo en http://localhost:${HTTP_PORT}/"
