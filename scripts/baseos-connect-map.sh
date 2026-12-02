#!/usr/bin/env bash
# Xuất map project_id / domain để cấu hình BaseOS Connect trên VPS.
# Chạy từ root Laravel (hoặc bất kỳ đâu — script tự cd về repo).
#
# Ví dụ:
#   bash scripts/baseos-connect-map.sh
#   bash scripts/baseos-connect-map.sh --format=markdown --write=storage/app/baseos-connect-map.md
#   bash scripts/baseos-connect-map.sh --format=defaults
#   bash scripts/baseos-connect-map.sh --format=json --write=storage/app/baseos-connect-map.json

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [[ ! -f artisan ]]; then
  echo "Không thấy artisan tại $ROOT" >&2
  exit 1
fi

php artisan project:baseos-connect-map "$@"
