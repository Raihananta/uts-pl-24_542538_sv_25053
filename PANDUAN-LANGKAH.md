# Panduan Langkah Pengerjaan (dari nol sampai laporan)

Panduan ini mengikuti urutan yang paling aman. File di paket ini sudah lengkap, jadi tugasmu:
menjalankan, memverifikasi, lalu **memasukkannya ke GitHub secara bertahap lewat branch dan Pull
Request** (supaya riwayat PR, branch protection, dan CI terlihat saat dinilai). Penjelasan konsep
yang lebih panjang ada di dokumen panduan Claude.

Tanda 📸 = screenshot untuk laporan PDF.

---

## Tahap A. Persiapan

### A1. Pasang dan cek tools

```bash
git --version
php -v            # 8.2 atau lebih baru
composer -V       # 2.x
node -v           # 20.19+ atau 22
npm -v
docker --version
docker compose version
```

Jika ada yang belum terpasang: Git (git-scm.com), PHP + Composer (Windows: Laragon atau XAMPP +
Composer), Node.js (nodejs.org, versi LTS), Docker Desktop (docker.com), Postman (postman.com).

### A2. Siapkan akun GitHub

- Pastikan sudah login ke github.com dengan akun pribadimu.
- Atur identitas Git:

```bash
git config --global user.name 'Nama Kamu'
git config --global user.email 'email-akun-github@example.com'
```

- Siapkan cara login saat `git push`: Personal Access Token atau `gh auth login` (GitHub CLI).

---

## Tahap B. Buat repository baru

1. Buka https://github.com/new
2. Owner: akun pribadimu. Nama: misalnya `uts-kepl-namakamu`.
3. Pilih **Public**.
4. **Jangan** centang README, .gitignore, atau license (repo dibiarkan kosong, karena file ada di paket ini).
5. Klik **Create repository**. Salin URL-nya: `https://github.com/<USERNAME>/<REPO>.git`.

---

## Tahap C. Siapkan proyek di komputer

### C1. Ekstrak dan jalankan setup

Ekstrak `uts-kepl.zip`, masuk ke foldernya, lalu:

```bash
# Linux / macOS / Git Bash
./setup.sh

# Windows PowerShell
powershell -ExecutionPolicy Bypass -File .\setup.ps1
```

Skrip ini: membuat Laravel di `backend/`, memasang Sanctum, menyalin controller/model/test/Dockerfile,
menambal `User.php` dan `bootstrap/app.php`, menjalankan migrasi, `npm install` di `frontend/`, dan
membuat `.env` (lengkap dengan `APP_KEY`) untuk Docker Compose.

Jika tertulis `GAGAL otomatis: edit bootstrap/app.php manual`, buka `backend/bootstrap/app.php` dan
ubah blok `withExceptions` menjadi:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Illuminate\Http\Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
    );
})
```

### C2. Verifikasi backend

```bash
cd backend
php artisan route:list --path=api      # 📸
php artisan test                        # 📸 semua harus PASS
php artisan serve                       # biarkan berjalan
```

Jika test gagal karena database, cek `backend/phpunit.xml`: baris `DB_CONNECTION` = `sqlite` dan
`DB_DATABASE` = `:memory:` harus aktif (tidak dikomentari).

### C3. Uji dengan Postman

1. Postman -> **Import** -> pilih `postman/UTS-Notes-API.postman_collection.json`.
2. Jalankan berurutan: **Register (201)**, **Login (200)**, lalu request lainnya. Token tersimpan otomatis.
3. 📸 Screenshot respons untuk kode 200, 201, 401, 404, 422 dan tampilan koleksi.
4. Opsional: ekspor ulang dari Postman (Collection v2.1) dan timpa file di `postman/` jika kamu mengubahnya.

### C4. Verifikasi frontend

Terminal baru (backend tetap berjalan):

```bash
cd frontend
npm run dev                             # http://localhost:5173
```

Daftar akun, login, tambah/ubah/hapus catatan. 📸 Screenshot halaman login, halaman catatan, dan tab
**Network** DevTools yang menampilkan header `Authorization: Bearer ...`.

### C5. Verifikasi Docker (sebelum masuk Git)

```bash
# dari root proyek
docker compose up -d --build
docker compose ps                       # 📸 db healthy, backend dan frontend Up
```

Buka http://localhost:8080, uji alur lengkap. Uji persistensi:

```bash
docker compose down
docker compose up -d
# login lagi; catatan lama harus masih ada
```

Jika bermasalah, lihat `docker compose logs backend` dan tabel pemecahan masalah di `README.md`.
Setelah beres: `docker compose down`.

### C6. Bersihkan file bantu (opsional)

`backend-overlay/`, `tools/`, `setup.sh`, `setup.ps1`, dan file panduan ini hanya alat bantu. Kamu
tidak perlu memasukkannya ke Git (langkah di bawah memakai `git add` per path, jadi file tersebut
otomatis tidak ikut). Simpan zip aslinya sebagai cadangan.

Pastikan dua file ini ada karena dibutuhkan CI dan Docker: `frontend/package-lock.json` dan
`backend/composer.lock`.

---

## Tahap D. Masukkan ke GitHub secara bertahap

> Jangan memakai `git add .` pada tahap ini. Tambahkan per path agar tiap branch berisi isi yang tepat.

### D1. Commit awal ke main dan buat dev

```bash
git init -b main
git add README.md .gitignore
git commit -m 'chore: inisialisasi repository'
git remote add origin https://github.com/<USERNAME>/<REPO>.git
git push -u origin main

git checkout -b dev
git push -u origin dev
```

Ganti `<USERNAME>` dan `<REPO>` pada badge di `README.md` nanti (bisa lewat PR docs).

### D2. Pola kerja untuk setiap branch (ulangi tiap soal)

```bash
git checkout dev && git pull
git checkout -b <nama-branch>
# git add <path-path>  ->  git commit -m '<tipe>: <deskripsi>'
git push -u origin <nama-branch>
```

Lalu di GitHub: **Compare & pull request**, pastikan **base: dev**, **Create pull request**, tunggu
check (kalau ada) hijau, **Merge pull request**. Setelah merge: `git checkout dev && git pull`.

Opsional dengan GitHub CLI: `gh pr create --base dev --fill` lalu `gh pr merge --merge`.

### D3. Branch 1: backend (soal 1)

```bash
git checkout dev && git pull
git checkout -b feat/backend-api
git add backend postman
git restore --staged backend/Dockerfile backend/Dockerfile.frankenphp backend/.dockerignore
git commit -m 'feat: tambah REST API notes dengan Sanctum, feature test, dan Postman collection'
git push -u origin feat/backend-api
```

Buat PR ke `dev` lalu merge. 📸 Screenshot PR.

### D4. Branch 2: frontend (soal 2)

```bash
git checkout dev && git pull
git checkout -b feat/frontend-vue
git add frontend
git restore --staged frontend/Dockerfile frontend/nginx.conf frontend/.dockerignore
git commit -m 'feat: tambah frontend Vue dengan login dan CRUD catatan'
git push -u origin feat/frontend-vue
```

PR ke `dev` lalu merge.

### D5. Branch 3: workflow CI (soal 3)

```bash
git checkout dev && git pull
git checkout -b ci/workflow
git add .github/workflows/ci.yml
git commit -m 'ci: tambah workflow CI dua job'
git push -u origin ci/workflow
```

Buat PR ke `dev`. Di halaman PR muncul dua check: `backend-test` dan `frontend-build`. Tunggu hijau,
📸 screenshot halaman PR dan tab **Actions**, lalu merge.

### D6. Latihan membaca log saat CI gagal (soal 3)

```bash
git checkout dev && git pull
git checkout -b fix/demo-ci-gagal
```

Ubah satu assertion di `backend/tests/Feature/NoteApiTest.php`, misalnya pada
`test_register_returns_201_and_token` ganti `assertStatus(201)` menjadi `assertStatus(200)`.

```bash
git add backend/tests
git commit -m 'test: simulasi kegagalan CI'
git push -u origin fix/demo-ci-gagal
```

Buat PR ke `dev`. Job `backend-test` akan merah:

1. Klik **Details** pada check yang gagal.
2. Klik step yang bertanda merah (**Jalankan feature test**) dan baca pesan errornya
   (misalnya `Expected response status code [200] but received 201`). 📸
3. Perbaiki: kembalikan menjadi `assertStatus(201)`, commit `fix: perbaiki assertion test`, push.
4. Check menjadi hijau. 📸 Merge PR.

Catat penyebab dan perbaikannya untuk laporan.

### D7. Aktifkan branch protection (soal 3)

Lakukan setelah CI pernah berjalan.

1. Repo -> **Settings -> Rules -> Rulesets -> New ruleset -> New branch ruleset**
   (atau **Settings -> Branches -> Add branch protection rule** jika tampilan klasik).
2. Nama: `protect-main-dev`. **Enforcement status: Active**.
3. **Target branches -> Add target -> Include by pattern**: tambahkan `main` dan `dev`.
4. Centang **Require a pull request before merging**.
5. Centang **Require status checks to pass** -> **Add checks** -> pilih `backend-test` dan `frontend-build`.
6. **Create**. 📸 Screenshot halaman pengaturan ini (wajib masuk laporan).

Buktikan proteksinya:

```bash
git checkout main && git pull
git commit --allow-empty -m 'test: coba push langsung'
git push origin main          # harus DITOLAK (protected branch)   📸
git reset --hard origin/main  # batalkan commit kosong lokal
```

Jika push masih lolos: pastikan akunmu tidak ada di daftar **Bypass** pada ruleset.

### D8. Branch 4: Dockerfile (soal 5)

```bash
git checkout dev && git pull
git checkout -b build/dockerfile
git add backend/Dockerfile backend/.dockerignore frontend/Dockerfile frontend/nginx.conf frontend/.dockerignore
git commit -m 'build: tambah Dockerfile backend dan frontend multi-stage'
git push -u origin build/dockerfile
```

Uji image sebelum PR:

```bash
docker build -t uts-frontend:1.0 --build-arg VITE_API_URL=http://localhost:8000/api ./frontend
docker build -t uts-backend:1.0 ./backend
docker images                              # 📸
docker run -d --name uts-frontend -p 8080:80 uts-frontend:1.0
docker ps                                  # 📸
docker logs uts-frontend                   # 📸
docker stop uts-frontend && docker rm uts-frontend
```

Buat PR ke `dev` (CI harus hijau), lalu merge. 📸 Screenshot isi kedua Dockerfile dan `.dockerignore`.

### D9. Branch 5: Docker Compose (soal 6)

```bash
git checkout dev && git pull
git checkout -b build/docker-compose
git add docker-compose.yml .env.example
git status                    # pastikan .env TIDAK ikut
git commit -m 'build: tambah docker compose untuk db, backend, dan frontend'
git push -u origin build/docker-compose
```

PR ke `dev`, merge. Verifikasi final dari repo bersih (sangat disarankan):

```bash
cd ..
git clone https://github.com/<USERNAME>/<REPO>.git uji-clone
cd uji-clone
git checkout dev
cp .env.example .env          # isi APP_KEY dan password
docker compose up -d --build
docker compose ps             # 📸
```

### D10. Rilis pertama ke main

Buat PR **dev -> main** (base: `main`, compare: `dev`). Tunggu check hijau, lalu merge.
(Setelah protection aktif, merge ke `main` hanya bisa lewat PR.)

---

## Tahap E. Continuous Deployment ke GHCR (soal 4)

### E1. Buat token dan simpan sebagai Secret

1. GitHub -> foto profil -> **Settings -> Developer settings -> Personal access tokens -> Tokens (classic) -> Generate new token (classic)**.
2. Centang scope **`write:packages`** (otomatis termasuk `read:packages`). Generate, salin token.
3. Repo -> **Settings -> Secrets and variables -> Actions -> New repository secret**.
4. Name: `GHCR_TOKEN`, Secret: token tadi. **Add secret**. 📸 (nilai tidak ditampilkan, hanya nama).

### E2. Tambahkan workflow deploy

```bash
git checkout dev && git pull
git checkout -b ci/deploy-ghcr
git add .github/workflows/deploy.yml
git commit -m 'ci: tambah workflow deploy image ke GHCR'
git push -u origin ci/deploy-ghcr
```

PR ke `dev`, merge. Lalu PR **dev -> main** dan merge. Push ke `main` memicu workflow **CD**.

### E3. Verifikasi

- Tab **Actions**: run **CD** (dua job: backend dan frontend) harus hijau. 📸
- Profil/halaman repo -> **Packages**: ada `uts-kepl-backend` dan `uts-kepl-frontend`. 📸
- Jadikan publik: buka package -> **Package settings -> Change visibility -> Public**.
- Uji tarik:

```bash
docker pull ghcr.io/<username-huruf-kecil>/uts-kepl-backend:main
docker pull ghcr.io/<username-huruf-kecil>/uts-kepl-frontend:main
```

Jika gagal `denied`: cek scope token, `permissions: packages: write`, dan nama image huruf kecil
(sudah ditangani workflow).

---

## Tahap F. Bonus FrankenPHP (+10, opsional)

```bash
git checkout dev && git pull
git checkout -b feat/frankenphp
cd backend
composer require laravel/octane
php artisan octane:install --server=frankenphp     # jika diminta unduh binary lokal, boleh tolak
mv Dockerfile.frankenphp Dockerfile                # timpa Dockerfile lama
cd ..
docker compose up -d --build
docker compose logs backend                        # 📸 log Octane/FrankenPHP
curl -I http://localhost:8000/up                   # 📸 header "Server: Caddy"
git add backend/composer.json backend/composer.lock backend/config backend/Dockerfile
git commit -m 'feat: jalankan backend Laravel di FrankenPHP dengan Octane'
git push -u origin feat/frankenphp
```

PR ke `dev` (CI hijau), merge, lalu PR **dev -> main**.

---

## Tahap G. Finalisasi repo

- Ganti `<USERNAME>`/`<REPO>` pada badge `README.md` dan isi nama/NIM di bagian Penulis
  (branch `docs/readme`, PR ke `dev`, lalu ke `main`).
- Pastikan `main` hijau di tab **Actions** untuk CI dan CD.
- Pastikan repo **Public**.

---

## Tahap H. Laporan PDF (wajib, tanpa laporan tidak dinilai)

Tulis di Word/Google Docs lalu ekspor ke PDF. Setiap screenshot diberi keterangan singkat.

| Bagian | Isi yang harus ada |
|---|---|
| Halaman judul | nama, NIM, tautan repo publik |
| Soal 1 Backend | langkah, `route:list`, Postman (200/201/401/404/422), `php artisan test`, Postman Collection |
| Soal 2 Frontend | langkah, halaman login dan catatan, header `Authorization` di Network |
| Soal 3 GitHub dan CI | branch, PR, **halaman branch protection**, push langsung ditolak, CI hijau, CI gagal + log + perbaikan |
| Soal 4 CD | `deploy.yml`, halaman Secrets, run CD hijau, Packages GHCR |
| Soal 5 Dockerfile | kedua Dockerfile, `.dockerignore`, `docker build`, `docker images`, `docker ps`, `docker logs` |
| Soal 6 Compose | `docker-compose.yml`, **output `docker compose ps`**, aplikasi berjalan, bukti data persisten |
| Soal 7 Bonus | log FrankenPHP, header `Server: Caddy` (jika dikerjakan) |
| Penutup | **penjelasan alur data Vue -> Laravel -> database** dan **kendala serta solusi** |

Contoh penjelasan alur data (tulis ulang dengan kata-katamu): lihat bagian "Arsitektur dan alur data"
di `README.md`.

Untuk bagian kendala, tulis masalah yang benar-benar kamu alami. Daftar masalah umum ada di bagian
"Pemecahan masalah" pada `README.md`.

---

## Checklist akhir

- [ ] Repo Public, tautan benar
- [ ] Branch `main`, `dev`, dan beberapa branch fitur; ada riwayat PR yang sudah di-merge
- [ ] Commit memakai Conventional Commits
- [ ] Branch protection aktif (wajib PR + status check), ada bukti push langsung ditolak
- [ ] CI dua job hijau di `main`; ada bukti CI gagal beserta log dan perbaikannya
- [ ] `php artisan test` hijau; `postman/UTS-Notes-API.postman_collection.json` ada di repo
- [ ] `.env` tidak ter-commit; `.env.example` ada
- [ ] Dockerfile backend dan frontend (multi-stage), `.dockerignore`, tanpa rahasia di Dockerfile
- [ ] Clone bersih + `docker compose up -d --build` berhasil
- [ ] Workflow CD hijau; image ada di GHCR
- [ ] (Bonus) backend berjalan di FrankenPHP
- [ ] Laporan PDF lengkap dan tautan repo tercantum
