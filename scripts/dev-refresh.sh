#!/usr/bin/env bash
# Làm mới frontend + cache Laravel trên máy dev (Docker volume-mount).
# Không rebuild image — chỉ Vite build + clear view/config trong container.
#
# Dùng:
#   bash scripts/dev-refresh.sh
#   bash scripts/dev-refresh.sh --skip-npm
#   bash scripts/dev-refresh.sh --restart
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

CONTAINER_NAME="${CONTAINER_NAME:-vitravel-web}"
SKIP_NPM=0
DO_RESTART=0

for arg in "$@"; do
  case "$arg" in
    --skip-npm) SKIP_NPM=1 ;;
    --restart) DO_RESTART=1 ;;
    -h|--help)
      sed -n '2,12p' "$0"
      exit 0
      ;;
    *)
      echo "Unknown arg: $arg" >&2
      exit 1
      ;;
  esac
done

log() { printf '\n==> %s\n' "$*"; }
warn() { printf 'WARN: %s\n' "$*" >&2; }
has_cmd() { command -v "$1" >/dev/null 2>&1; }

container_running() {
  has_cmd docker || return 1
  docker ps --format '{{.Names}}' 2>/dev/null | grep -qx "$CONTAINER_NAME"
}

run_artisan() {
  if container_running; then
    docker exec -w /var/www/html "$CONTAINER_NAME" php artisan "$@"
  elif has_cmd php; then
    php artisan "$@"
  else
    echo "Không có container $CONTAINER_NAME và không có php trên host." >&2
    exit 1
  fi
}

log "Root: $ROOT"

run_npm() {
  if has_cmd npm; then
    "$@"
    return
  fi
  # Máy dev không có Node trên host → dùng image node (không đụng PHP image).
  if has_cmd docker; then
    log "npm qua docker node:22-bookworm-slim"
    docker run --rm -v "$ROOT":/app -w /app node:22-bookworm-slim bash -lc "$*"
    return
  fi
  echo "Thiếu npm (Node >= 20) và không có docker." >&2
  exit 1
}

if [[ "$SKIP_NPM" -eq 0 ]]; then
  log "npm run build (Vite)"
  if [[ -f package-lock.json ]]; then
    run_npm 'npm ci --no-fund --no-audit && npm run build'
  else
    run_npm 'npm install --no-fund --no-audit && npm run build'
  fi
else
  log "Skip npm (--skip-npm)"
fi

log "Laravel optimize:clear + view:clear"
run_artisan optimize:clear
run_artisan view:clear || true

if [[ "$DO_RESTART" -eq 1 ]]; then
  if container_running; then
    log "Restart container $CONTAINER_NAME"
    docker restart "$CONTAINER_NAME" >/dev/null
  else
    warn "Container $CONTAINER_NAME không chạy — bỏ qua --restart"
  fi
fi

printf '\nDONE — assets + cache đã làm mới (không rebuild Docker image).\n'
printf 'Trước khi push: git status / xem lại public/build nếu commit assets.\n'
