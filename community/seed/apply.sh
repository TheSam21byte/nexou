#!/usr/bin/env bash
set -euo pipefail
REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$REPO"
SERVICE="${NEXOU_PHPBB_SERVICE:-phpbb}"
ROOT="${NEXOU_PHPBB_ROOT:-/var/www/html}"
RUN_AS="${NEXOU_CONTAINER_USER:-www-data}"
MODE=apply
DEPLOY=copy
DEMO=false

usage() {
  cat <<'HELP'
Uso: bash community/seed/apply.sh [--service NOMBRE] [--root RUTA] [--user USUARIO]
       [--mounted] [--plan | --status] [--demo]
--mounted   La extensión ya está montada en ext/university/community.
--plan      Valida y muestra pendientes; para una extensión habilitada previamente.
--status    Verifica la instalación; no despliega ni habilita la extensión.
--demo      Importa datos ficticios después de apply. Solo entorno local.
HELP
}
while (($#)); do
  case "$1" in
    --service) SERVICE="${2:?falta servicio}"; shift 2;;
    --root) ROOT="${2:?falta ruta}"; shift 2;;
    --user) RUN_AS="${2:?falta usuario}"; shift 2;;
    --mounted) DEPLOY=mounted; shift;;
    --demo) DEMO=true; shift;;
    --plan) MODE=plan; shift;;
    --status) MODE=status; shift;;
    -h|--help) usage; exit 0;;
    *) echo "Opción desconocida: $1" >&2; exit 2;;
  esac
done
[[ "$ROOT" == /* ]] || { echo "La ruta phpBB debe ser absoluta." >&2; exit 2; }
if [[ "$MODE" != apply && "$DEMO" == true ]]; then
  echo "--demo solo es válido con apply." >&2; exit 2
fi
SRC=extensions/university/community
cmp -s community/seed/nexou.seed.json "$SRC/config/nexou.seed.json" &&
cmp -s community/seed/seed.schema.json "$SRC/config/seed.schema.json" &&
cmp -s community/policies/foro.txt "$SRC/config/community_rules.txt" ||
  { echo "Copias diferentes. Ejecuta sync.sh desde feature/community." >&2; exit 1; }

docker compose ps "$SERVICE"
cli() { docker compose exec -T --user "$RUN_AS" --workdir "$ROOT" "$SERVICE" php bin/phpbbcli.php "$@"; }
docker compose exec -T --user "$RUN_AS" --workdir "$ROOT" "$SERVICE"   sh -c 'test -f bin/phpbbcli.php && test -f config.php && php -r "exit(PHP_VERSION_ID >= 80100 ? 0 : 1);"'

if [[ "$MODE" != apply ]]; then
  cli nexou:community "$MODE"
  exit
fi
DEST="$ROOT/ext/university/community"
if [[ "$DEPLOY" == copy ]]; then
  docker compose exec -T "$SERVICE" mkdir -p "$DEST"
  docker compose cp "$SRC/." "$SERVICE:$DEST/"
fi
docker compose exec -T --user "$RUN_AS" --workdir "$ROOT" "$SERVICE"   sh -c 'test -f ext/university/community/composer.json && find ext/university/community -name "*.php" -type f -exec php -l {} \;'

# Requerir lint exitoso individualmente: find -exec puede devolver 0 aunque una comprobación falle.
docker compose exec -T --user "$RUN_AS" --workdir "$ROOT" "$SERVICE"   sh -c 'find ext/university/community -name "*.php" -type f -print0 | xargs -0 -r -n 1 php -l >/dev/null'
cli cache:purge
COMMANDS="$(cli list --raw)"
if ! grep -q '^nexou:community[[:space:]]' <<<"$COMMANDS"; then
  cli extension:enable university/community
fi
cli cache:purge
cli nexou:community validate
cli nexou:community plan
cli nexou:community apply
if [[ "$DEMO" == true ]]; then
  # La contraseña opcional viene del entorno local; nunca se escribe en el repo.
  # docker compose exec -e NAME reenvía el valor de la variable local sin mostrarlo.
  if [[ -n "${NEXOU_DEMO_PASSWORD:-}" ]]; then
    docker compose exec -T --env NEXOU_DEMO_PASSWORD --user "$RUN_AS" --workdir "$ROOT"       "$SERVICE" php bin/phpbbcli.php nexou:community demo
  else
    cli nexou:community demo
  fi
fi
cli cache:purge
cli nexou:community status
