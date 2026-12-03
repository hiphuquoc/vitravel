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
bash scripts/deploy-docker.sh              # mặc định KHÔNG npm build
bash scripts/deploy-docker.sh --skip-pull
bash scripts/deploy-docker.sh --with-assets  # chỉ khi cần build trên VPS
```

Luồng mặc định: `git pull main` → composer → migrate → cache → restart container.  
**Vite build ở máy local** (`bash scripts/dev-refresh.sh`) rồi commit/`public/build` lên trước khi deploy.

## Docker disk hygiene

Script deploy **không** `docker compose build` (image `laravel-dev-php84` dùng chung).  
Nếu máy/VPS từng build image (`--no-cache`): **bắt buộc** prune Build Cache — xem `/home/dev/projects/server/DOCKER-DISK-HYGIENE.md`.
