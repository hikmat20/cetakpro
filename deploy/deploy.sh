#!/usr/bin/env bash
# Skrip deploy untuk server (jalankan sebagai user aplikasi, mis. "deploy").
#   ./deploy/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

# Pastikan situs kembali online walaupun ada langkah yang gagal.
trap 'php artisan up || true' EXIT

php artisan down --retry=30 || true

git pull --ff-only origin main

composer install --no-dev --optimize-autoloader --no-interaction

# Build aset frontend hanya bila ada Node di server.
if command -v npm >/dev/null 2>&1 && [ -f package.json ]; then
  npm ci --no-audit --no-fund
  npm run build
fi

php artisan migrate --force
php artisan storage:link || true

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Muat ulang worker antrean agar memakai kode terbaru.
php artisan queue:restart

echo "Deploy selesai."
