#!/usr/bin/env bash
# Menyiapkan proyek: membuat Laravel di folder backend, menyalin file overlay,
# memasang dependensi frontend, dan membuat file .env untuk Docker Compose.
# Prasyarat: php (8.2+), composer, node (20+), npm.
set -e
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"

for c in php composer node npm; do
  command -v "$c" >/dev/null || { echo "Perintah '$c' tidak ditemukan. Pasang dulu."; exit 1; }
done

echo "==> [1/5] Membuat project Laravel di ./backend"
if [ ! -d backend ]; then
  composer create-project laravel/laravel backend
fi

echo "==> [2/5] Memasang Sanctum / routes API"
cd backend
if [ ! -f routes/api.php ]; then
  php artisan install:api --no-interaction
fi

echo "==> [3/5] Menyalin file backend (controller, model, test, Dockerfile, dll)"
cp -R ../backend-overlay/. .
php ../tools/patch.php
php artisan migrate --force
cd ..

echo "==> [4/5] Memasang dependensi frontend"
cd frontend
npm install
cd ..

echo "==> [5/5] Membuat .env untuk Docker Compose"
if [ ! -f .env ]; then
  KEY=$(cd backend && php artisan key:generate --show)
  sed "s|^APP_KEY=.*|APP_KEY=${KEY}|" .env.example > .env
  echo ".env dibuat (APP_KEY sudah terisi). Ganti password di dalamnya bila perlu."
fi

echo
echo "Selesai. Lanjut:"
echo "  - Tes backend : cd backend && php artisan test"
echo "  - Jalankan dev: (terminal 1) cd backend && php artisan serve"
echo "                  (terminal 2) cd frontend && npm run dev"
echo "  - Docker      : docker compose up -d --build"
