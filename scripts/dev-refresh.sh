#!/usr/bin/env bash
# Dev local — Vite + clear cache Laravel (Docker volume-mount).
# Không rebuild PHP image. Không seed.
#
# Dùng:
#   bash scripts/dev-refresh.sh              # build (ci nếu thiếu node_modules hoặc binary frontend)
#   bash scripts/dev-refresh.sh --ci         # luôn npm ci rồi build
#   bash scripts/dev-refresh.sh --fast       # chỉ npm run build (bỏ qua ci; binary phải sẵn)
#   bash scripts/dev-refresh.sh --skip-npm   # chỉ clear Laravel cache
#   bash scripts/dev-refresh.sh --restart    # + docker restart container
#
# Biến môi trường:
#   CONTAINER_NAME        — mặc định vitravel-web
#   NODE_DOCKER_IMAGE     — mặc định node:22-bookworm-slim (khi host không có npm)
#   NODE_EXTRA_CA_CERTS   — PEM CA bổ sung nếu Docker không tin registry HTTPS
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

CONTAINER_NAME="${CONTAINER_NAME:-vitravel-web}"
NODE_DOCKER_IMAGE="${NODE_DOCKER_IMAGE:-node:22-bookworm-slim}"
FRONTEND_BIN="vite"
BUILD_CMD="npm run build"
MANIFEST="public/build/manifest.json"
SKIP_NPM=0
FORCE_CI=0
FORCE_FAST=0
DO_RESTART=0
DOCKER_NPM_PREPARED=0
EXTRA_CA_FILE=""

for arg in "$@"; do
  case "$arg" in
    --skip-npm) SKIP_NPM=1 ;;
    --ci) FORCE_CI=1 ;;
    --fast) FORCE_FAST=1 ;;
    --restart) DO_RESTART=1 ;;
    -h|--help)
      sed -n '2,16p' "$0"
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

frontend_ready() {
  [[ -e "node_modules/.bin/$FRONTEND_BIN" || -f "node_modules/$FRONTEND_BIN/bin/$FRONTEND_BIN.js" ]]
}

need_npm_ci() {
  [[ "$FORCE_CI" -eq 1 ]] && return 0
  if [[ "$FORCE_FAST" -eq 1 ]]; then
    if ! frontend_ready; then
      echo "Thiếu node_modules/.bin/$FRONTEND_BIN — chạy lại không --fast, hoặc --ci." >&2
      exit 1
    fi
    return 1
  fi
  frontend_ready && return 1
  return 0
}

docker_registry_ok() {
  local -a args=(docker run --rm)
  if [[ -n "$EXTRA_CA_FILE" && -f "$EXTRA_CA_FILE" ]]; then
    args+=(-e NODE_EXTRA_CA_CERTS=/extra-ca.pem -v "$EXTRA_CA_FILE":/extra-ca.pem:ro)
  fi
  args+=("$NODE_DOCKER_IMAGE" node -e 'fetch("https://registry.npmjs.org/-/ping").then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))')
  "${args[@]}" >/dev/null 2>&1
}

export_windows_roots() {
  local dest="$1"
  local mode="$2"
  local ps1 win_ps1 win_dest win_tmp
  has_cmd powershell.exe || return 1
  has_cmd wslpath || return 1
  mkdir -p "$(dirname "$dest")"
  ps1="$(dirname "$dest")/export-windows-roots.ps1"
  cat > "$ps1" <<'PS1'
param(
  [Parameter(Mandatory = $true)][string]$Dest,
  [Parameter(Mandatory = $true)][string]$Mode
)
$stores = @(
  "Cert:\LocalMachine\Root",
  "Cert:\CurrentUser\Root"
)
$certs = foreach ($store in $stores) {
  Get-ChildItem $store -ErrorAction SilentlyContinue
}
if ($Mode -eq "scan") {
  $certs = $certs | Where-Object {
    $_.Subject -match "Norton|Web/Mail Shield|SSL/TLS scanning|HTTPS Scanning|Antivirus"
  }
}
if (-not $certs) { exit 2 }
$seen = @{}
$pem = foreach ($cert in $certs) {
  if ($seen.ContainsKey($cert.Thumbprint)) { continue }
  $seen[$cert.Thumbprint] = $true
  "-----BEGIN CERTIFICATE-----"
  [Convert]::ToBase64String($cert.RawData, "InsertLineBreaks")
  "-----END CERTIFICATE-----"
}
[IO.File]::WriteAllText($Dest, (($pem -join "`n") + "`n"))
PS1
  win_tmp="$(powershell.exe -NoProfile -Command '$env:TEMP' | tr -d '\r')" || return 1
  [[ -n "$win_tmp" ]] || return 1
  win_dest="${win_tmp}\\dev-refresh-extra-ca.pem"
  win_ps1="${win_tmp}\\dev-refresh-export-windows-roots.ps1"
  cp "$ps1" "$(wslpath -u "$win_ps1")" || return 1
  powershell.exe -NoProfile -File "$win_ps1" -Dest "$win_dest" -Mode "$mode" >/dev/null || return 1
  local wsl_tmp
  wsl_tmp="$(wslpath -u "$win_dest")" || return 1
  [[ -s "$wsl_tmp" ]] || return 1
  cp "$wsl_tmp" "$dest" || return 1
}

prepare_docker_npm() {
  [[ "$DOCKER_NPM_PREPARED" -eq 1 ]] && return 0
  DOCKER_NPM_PREPARED=1
  if [[ -n "${NODE_EXTRA_CA_CERTS:-}" && -f "$NODE_EXTRA_CA_CERTS" ]]; then
    EXTRA_CA_FILE="$NODE_EXTRA_CA_CERTS"
  fi
  if docker_registry_ok; then
    return 0
  fi
  local cache="${XDG_CACHE_HOME:-$HOME/.cache}/dev-refresh/extra-ca.pem"
  if [[ -f "$cache" ]]; then
    EXTRA_CA_FILE="$cache"
    if docker_registry_ok; then
      log "Docker npm dùng CA bổ sung đã lưu"
      return 0
    fi
  fi
  if export_windows_roots "$cache" scan && [[ -s "$cache" ]]; then
    EXTRA_CA_FILE="$cache"
    if docker_registry_ok; then
      log "Docker npm nạp CA HTTPS scanning từ Windows"
      return 0
    fi
  fi
  if export_windows_roots "$cache" all && [[ -s "$cache" ]]; then
    EXTRA_CA_FILE="$cache"
    if docker_registry_ok; then
      log "Docker npm nạp Root CA từ Windows"
      return 0
    fi
  fi
  echo "Docker không xác thực được HTTPS tới registry.npmjs.org. Đặt NODE_EXTRA_CA_CERTS trỏ tới file PEM CA." >&2
  exit 1
}

restore_npm_owner() {
  local uid gid
  uid="$(id -u)"
  gid="$(id -g)"
  [[ "$uid" -eq 0 ]] && return 0
  has_cmd docker || return 0
  local -a targets=()
  [[ -e node_modules ]] && targets+=(/app/node_modules)
  [[ -e public/build ]] && targets+=(/app/public/build)
  [[ -e public/mix-manifest.json ]] && targets+=(/app/public/mix-manifest.json)
  [[ -e public/hot ]] && targets+=(/app/public/hot)
  ((${#targets[@]} > 0)) || return 0
  docker run --rm -v "$ROOT":/app "$NODE_DOCKER_IMAGE" chown -R "$uid:$gid" "${targets[@]}" >/dev/null || warn "Không đổi được quyền node_modules/assets."
  if [[ "$FRONTEND_BIN" == "mix" ]]; then
    docker run --rm -v "$ROOT":/app "$NODE_DOCKER_IMAGE" \
      sh -lc "find /app/public -user 0 -exec chown $uid:$gid {} +" >/dev/null \
      || warn "Không đổi được quyền file Mix trong public/."
  fi
}

run_npm() {
  export NPM_CONFIG_UPDATE_NOTIFIER=false
  if has_cmd npm; then
    sh -lc "$*"
    return
  fi
  if has_cmd docker; then
    if [[ "$*" == *"npm ci"* || "$*" == *"npm install"* ]]; then
      prepare_docker_npm
    fi
    log "npm qua docker ${NODE_DOCKER_IMAGE}"
    local -a args=(docker run --rm -e NPM_CONFIG_UPDATE_NOTIFIER=false)
    if [[ -n "$EXTRA_CA_FILE" && -f "$EXTRA_CA_FILE" ]]; then
      args+=(-e NODE_EXTRA_CA_CERTS=/extra-ca.pem -v "$EXTRA_CA_FILE":/extra-ca.pem:ro)
    fi
    args+=(-v "$ROOT":/app -w /app "$NODE_DOCKER_IMAGE" sh -lc "$*")
    "${args[@]}"
    restore_npm_owner
    return
  fi
  echo "Thiếu npm (Node >= 20) và không có docker." >&2
  exit 1
}

log "Root: $ROOT"
if container_running; then
  log "PHP: docker exec $CONTAINER_NAME"
else
  warn "Container $CONTAINER_NAME không chạy — artisan sẽ dùng php host (nếu có)."
fi

if [[ "$SKIP_NPM" -eq 0 ]]; then
  if need_npm_ci; then
    log "npm ci + $BUILD_CMD (Vite)"
    if [[ -f package-lock.json ]]; then
      run_npm "npm ci --no-fund --no-audit && $BUILD_CMD"
    else
      run_npm "npm install --no-fund --no-audit && $BUILD_CMD"
    fi
  else
    log "$BUILD_CMD (Vite, đã có node_modules/.bin/$FRONTEND_BIN)"
    run_npm "$BUILD_CMD"
  fi

  if ! frontend_ready; then
    echo "Sau cài đặt vẫn thiếu node_modules/.bin/$FRONTEND_BIN." >&2
    exit 1
  fi

  if [[ -f "$MANIFEST" ]]; then
    log "Vite OK — $MANIFEST sẵn sàng"
  else
    echo "Sau build vẫn thiếu $MANIFEST." >&2
    exit 1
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

printf '\nDONE — assets + cache đã làm mới (không rebuild Docker image, không seed).\n'
printf 'Upcode/push kèm assets build nếu production cần CSS/JS mới.\n'
printf 'Deploy VPS: bash scripts/deploy-docker.sh\n'
