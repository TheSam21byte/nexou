#!/usr/bin/env bash
set -euo pipefail

if [ ! -f ".env" ]; then
    echo "ERROR: No existe .env en la raíz. Copia .env.example a .env y configura tus secretos locales." >&2
    exit 1
fi

if grep -q "CHANGE_ME_" .env; then
    echo "AVISO: Se detectaron valores CHANGE_ME_ en .env. Reemplázalos por secretos locales." >&2
fi

echo "[1/3] Validando configuración de Docker Compose..."
docker compose config --quiet

echo "[2/3] Levantando servicios (db, ai, phpbb)..."
if [ "${1:-}" = "--skip-build" ]; then
    docker compose up -d
else
    docker compose up -d --build
fi

echo "[3/3] Estado de servicios:"
docker compose ps
