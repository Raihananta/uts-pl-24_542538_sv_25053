# Versi Windows PowerShell dari setup.sh
# Jalankan:  powershell -ExecutionPolicy Bypass -File .\setup.ps1
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

foreach ($c in 'php','composer','node','npm') {
  if (-not (Get-Command $c -ErrorAction SilentlyContinue)) { throw "Perintah '$c' tidak ditemukan. Pasang dulu." }
}

Write-Host '==> [1/5] Membuat project Laravel di ./backend'
if (-not (Test-Path backend)) { composer create-project laravel/laravel backend }

Write-Host '==> [2/5] Memasang Sanctum / routes API'
Set-Location backend
if (-not (Test-Path routes/api.php)) { php artisan install:api --no-interaction }

Write-Host '==> [3/5] Menyalin file backend'
Copy-Item -Path ..\backend-overlay\* -Destination . -Recurse -Force
Copy-Item -Path ..\backend-overlay\.dockerignore -Destination . -Force
php ..\tools\patch.php
php artisan migrate --force
Set-Location ..

Write-Host '==> [4/5] Memasang dependensi frontend'
Set-Location frontend
npm install
Set-Location ..

Write-Host '==> [5/5] Membuat .env untuk Docker Compose'
if (-not (Test-Path .env)) {
  Push-Location backend
  $key = (php artisan key:generate --show).Trim()
  Pop-Location
  (Get-Content .env.example) -replace '^APP_KEY=.*', "APP_KEY=$key" | Set-Content .env
  Write-Host '.env dibuat (APP_KEY sudah terisi).'
}
Write-Host 'Selesai.'
