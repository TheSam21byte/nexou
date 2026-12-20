#!/usr/bin/env bash
set -euo pipefail

HTTP_PORT="${HTTP_PORT:-8080}"
if [ -f ".env" ]; then
    ENV_PORT="$(grep -E '^HTTP_PORT=' .env | head -n1 | cut -d'=' -f2- || true)"
    if [ -n "${ENV_PORT}" ]; then
        HTTP_PORT="${ENV_PORT}"
    fi
fi

echo "[1/5] Estado de contenedores:"
docker compose ps

echo "[2/5] Comprobando que db y ai NO publican puertos en el host..."
if docker compose port db 3306 >/dev/null 2>&1 || docker compose port ai 8000 >/dev/null 2>&1; then
    echo "ERROR: db o ai tienen puertos publicados en el host." >&2
    exit 1
fi
echo "OK: db y ai están aislados en la red privada Docker."

echo "[3/5] Comprobando healthcheck de phpBB (http://localhost:${HTTP_PORT}/_healthz)..."
curl -fsS "http://localhost:${HTTP_PORT}/_healthz"
echo ""

echo "[4/5] Comprobando comunicación interna phpbb -> ai (/health y /health/ready)..."
docker compose exec -T phpbb curl -fsS http://ai:8000/health
echo ""
docker compose exec -T phpbb curl -fsS http://ai:8000/health/ready
echo ""

echo "[5/5] Comprobando endpoint mock autenticado desde phpbb -> ai..."
docker compose exec -T phpbb sh -c 'curl -fsS -X POST http://ai:8000/api/v1/chat -H "Content-Type: application/json" -H "X-Internal-Token: $AI_INTERNAL_TOKEN" -d "{\"message\":\"Prueba de conectividad interna\",\"context\":[]}"'
echo ""
echo "Verificación completada correctamente."
