# PRD: Fitur Tag Catatan (`note_tags`)

## 1. Masalah
Saat ini setiap catatan pada Aplikasi Catatan hanya memiliki `title` dan `content` tanpa pengelompokan topik. Ketika daftar catatan bertambah banyak, pengguna kesulitan membedakan konteks catatan secara cepat (misalnya catatan kuliah, pekerjaan, atau pribadi). Dibutuhkan label singkat (**tag**) pada setiap catatan dengan batas ketat maksimal **3 tag per catatan** agar tampilan tetap ringkas dan terstruktur.

## 2. Penggunanya Siapa
Pengguna terdaftar Aplikasi Catatan yang telah terautentikasi (Laravel Sanctum Bearer token) dan mengelola catatan miliknya sendiri melalui antarmuka web Vue.js maupun REST API.

## 3. Out of Scope
Untuk menjaga ukuran fitur tetap kecil dan fokus, hal berikut **tidak** termasuk dalam iterasi ini:
- Filter atau pencarian catatan berdasarkan tag.
- Warna, ikon, atau pengurutan kustom pada tag.
- Mengubah nama tag secara langsung (edit/rename tag — cukup hapus lalu tambah baru).
- Daftar tag global yang dibagikan lintas catatan atau lintas pengguna, serta autocomplete tag.

## 4. Acceptance Criteria

### Skenario Sukses
1. **Tambah tag (maksimal 3 per catatan):** Pengguna login dapat menambahkan tag (teks 1–30 karakter, otomatis di-trim dan dinormalisasi huruf kecil) ke catatan miliknya lewat `POST /api/notes/{note}/tags` dan menerima HTTP `201` berisi data tag baru.
2. **Tampilkan tag di daftar catatan:** `GET /api/notes` menyertakan array `tags` pada setiap item catatan (HTTP `200`), dan frontend Vue menampilkan badge tag pada masing-masing kartu catatan.
3. **Hapus tag:** Pengguna login dapat menghapus tag dari catatan miliknya lewat `DELETE /api/notes/{note}/tags/{tag}` dan menerima HTTP `204`; setelah dihapus, slot tag berkurang sehingga pengguna dapat menambah tag baru lagi hingga batas 3.
4. **Cascade delete:** Ketika sebuah catatan dihapus, seluruh tag miliknya di `note_tags` ikut terhapus otomatis.

### Skenario Gagal
1. **Melebihi batas maksimal 3 tag (HTTP `422`):** Menambahkan tag ke-4 pada catatan yang sama ditolak dengan HTTP `422` dan pesan error validasi pada field `name`.
2. **Tag duplikat pada catatan yang sama (HTTP `422`):** Menambahkan nama tag yang sudah ada pada catatan yang sama (termasuk perbedaan huruf besar/kecil, misal `"Kuliah"` saat `"kuliah"` sudah ada) ditolak dengan HTTP `422`.
3. **Nama tag tidak valid (HTTP `422`):** Mengirim `name` kosong, hanya spasi, atau lebih dari 30 karakter ditolak dengan HTTP `422`.
4. **Tidak terautentikasi (HTTP `401`):** Memanggil `POST /api/notes/{note}/tags` atau `DELETE /api/notes/{note}/tags/{tag}` tanpa token Sanctum yang valid ditolak dengan HTTP `401`.
5. **Bukan pemilik catatan (HTTP `403`) & resource tidak ditemukan (HTTP `404`):** Menambah atau menghapus tag pada catatan milik pengguna lain ditolak dengan HTTP `403`; mengakses `note` atau `tag` yang tidak ada (atau `tag` bukan milik `note` tersebut) mengembalikan HTTP `404`.
