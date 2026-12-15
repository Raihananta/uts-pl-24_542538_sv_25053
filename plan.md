# Rencana Implementasi Fitur Tag Catatan (`note_tags`)

Fitur dikerjakan bertahap dalam **5 langkah terpisah** dengan disiplin **1 langkah = 1 commit** (mengikuti alur *spec-first* dan *test-first*).

---

## Langkah 1: Dokumen Spesifikasi (PRD, ERD, OpenAPI, Plan)
- **Tujuan:** Mengunci ruang lingkup, struktur database, kontrak API, dan urutan kerja sebelum menulis kode apa pun.
- **File yang dibuat:**
  - `PRD.md`
  - `erd.md`
  - `openapi.yaml`
  - `plan.md`
- **Verifikasi:** Review konsistensi field, status HTTP (`200`, `201`, `204`, `401`, `403`, `404`, `422`), dan aturan batas maksimal 3 tag per catatan.
- **Contoh pesan commit:** `docs: add PRD, ERD, OpenAPI, and plan for note tags feature`

---

## Langkah 2: Migrasi Database & Model `NoteTag` Beserta Relasinya
- **Tujuan:** Menyiapkan skema tabel `note_tags` di database dan relasi Eloquent antara `Note` dan `NoteTag`.
- **File yang dibuat / diubah:**
  - `backend/database/migrations/xxxx_create_note_tags_table.php` (FK `note_id` cascade delete, `name` varchar(30) not null, unique `(note_id, name)`)
  - `backend/app/Models/NoteTag.php` (relasi `belongsTo(Note::class)`)
  - `backend/app/Models/Note.php` (menambahkan relasi `hasMany(NoteTag::class)`)
- **Verifikasi:** Jalankan migrasi (`php artisan migrate`) dan pastikan seluruh test lama (`NoteApiTest`, `HealthEndpointTest`, `StructuredLoggingTest`) tetap hijau.
- **Contoh pesan commit:** `feat(db): add note_tags migration and NoteTag Eloquent relations`

---

## Langkah 3: Feature Test Acceptance Criteria (Fase Merah / TDD)
- **Tujuan:** Menulis pengujian otomatis untuk seluruh acceptance criteria di `PRD.md` dan `openapi.yaml` sebelum endpoint dibuat, sehingga test terbukti gagal (*red*) terlebih dahulu.
- **File yang dibuat:**
  - `backend/tests/Feature/NoteTagApiTest.php` mencakup:
    - Menambah tag ke catatan sendiri (1–3 tag) -> `201`
    - Menambah tag ke-4 pada catatan yang sama -> ditolak `422`
    - Menambah tag duplikat (case-insensitive) -> ditolak `422`
    - Nama tag kosong / melebihi 30 karakter -> ditolak `422`
    - `GET /api/notes` menyertakan array `tags` -> `200`
    - Menghapus tag -> `204` dan slot tag kembali tersedia
    - Tanpa token -> `401`; catatan milik user lain -> `403`; note/tag tidak ditemukan -> `404`
    - Menghapus catatan menghapus tag terkait secara cascade
- **Verifikasi:** Jalankan `php artisan test --filter=NoteTagApiTest` dan pastikan test **gagal (merah)** karena route/controller belum diimplementasikan.
- **Contoh pesan commit:** `test: add acceptance tests for note tags API`

---

## Langkah 4: Implementasi Endpoint Backend `NoteTagController` & Routing (Fase Hijau)
- **Tujuan:** Mengimplementasikan logika backend sesuai kontrak `openapi.yaml` hingga seluruh test pada Langkah 3 dan test lama lulus (*green*).
- **File yang dibuat / diubah:**
  - `backend/app/Http/Controllers/NoteTagController.php` (`store` & `destroy` dengan otorisasi pemilik catatan `403`, validasi nama + unik + maksimal 3 tag `422`, normalisasi trim + lowercase, dan log terstruktur `actor`/`action`/`reason`)
  - `backend/app/Http/Controllers/NoteController.php` (eager load `with('tags')` pada `index` dan `show`)
  - `backend/routes/api.php` (daftarkan `POST /notes/{note}/tags` dan `DELETE /notes/{note}/tags/{tag}` dalam grup `auth:sanctum`)
- **Verifikasi:** Jalankan seluruh test suite (`php artisan test`) dan pastikan **100% lulus (hijau)**.
- **Contoh pesan commit:** `feat(api): implement note tags endpoints with 3-tag limit`

---

## Langkah 5: Integrasi Tampilan & Aksi Tag di Frontend Vue + Verifikasi Docker Compose
- **Tujuan:** Menampilkan daftar tag pada setiap kartu catatan di Vue, menyediakan input tambah tag dan tombol hapus tag, menampilkan pesan error validasi (termasuk saat mencoba menambah tag ke-4), serta memverifikasi end-to-end di Docker Compose.
- **File yang diubah:**
  - `frontend/src/views/NotesView.vue` (tampilan badge tag, form tambah tag per catatan, tombol hapus tag, serta penonaktifan/feedback error saat sudah 3 tag)
- **Verifikasi:**
  - `npm run build` di folder `frontend` lulus tanpa error.
  - `docker compose up -d --build`, lalu uji alur tambah 3 tag, tolak tag ke-4 (`422`), hapus tag, dan cek bahwa `/health`, log stdout JSON, serta monitoring Prometheus/Grafana tetap berjalan normal.
- **Contoh pesan commit:** `feat(ui): integrate note tags display and actions in NotesView`
