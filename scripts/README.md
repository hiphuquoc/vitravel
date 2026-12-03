# Scripts — vitravel-web

## Dev (máy local / Docker volume-mount)

Tránh `docker compose build` mỗi lần đổi CSS/JS — volume đã mount code:

```bash
bash scripts/dev-refresh.sh          # npm build + artisan clear
bash scripts/dev-refresh.sh --restart
bash scripts/dev-refresh.sh --skip-npm
```

## Production (VPS)

```bash
bash scripts/deploy-docker.sh
bash scripts/deploy-docker.sh --skip-pull
bash scripts/deploy-docker.sh --skip-assets
```

Luồng: `git pull main` → composer → npm build → migrate → cache → restart container (nếu có).

## Docker disk hygiene

Script deploy **không** `docker compose build` (image `laravel-dev-php84` dùng chung).  
Nếu máy/VPS từng build image (`--no-cache`): **bắt buộc** prune Build Cache — xem `/home/dev/projects/server/DOCKER-DISK-HYGIENE.md`.
