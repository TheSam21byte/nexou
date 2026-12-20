#!/usr/bin/env bash
set -euo pipefail

HTTP_PORT="${HTTP_PORT:-8080}"
if [ -f ".env" ]; then
    ENV_PORT="$(grep -E '^HTTP_PORT=' .env | head -n1 | cut -d'=' -f2- || true)"
    if [ -n "${ENV_PORT}" ]; then
        HTTP_PORT="${ENV_PORT}"
    fi
fi

if ! curl -fsS "http://localhost:${HTTP_PORT}/_healthz" | grep -q '"installed":true'; then
    echo "ERROR: phpBB aún no aparece instalado (PHPBB_INSTALLED ausente en config.php)." >&2
    exit 1
fi

echo "Reiniciando phpbb para retirar /install..."
docker compose restart phpbb
sleep 3

CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:${HTTP_PORT}/install/")"
if [ "${CODE}" = "404" ] || [ "${CODE}" = "403" ]; then
    echo "OK: /install/ quedó bloqueado (HTTP ${CODE})."
else
    echo "ERROR: /install/ devolvió HTTP ${CODE}." >&2
    exit 1
fi
