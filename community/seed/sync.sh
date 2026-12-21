#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"
if [[ "$(git branch --show-current)" != "feature/community" ]]; then
  echo "Sincroniza fuentes únicamente desde feature/community." >&2
  exit 1
fi
cp community/seed/nexou.seed.json extensions/university/community/config/nexou.seed.json
cp community/seed/seed.schema.json extensions/university/community/config/seed.schema.json
cp community/policies/foro.txt extensions/university/community/config/community_rules.txt
echo "Copias de distribución sincronizadas."
