# ERD: Skema Fitur Tag Catatan (`note_tags`)

## Diagram Relasi

```mermaid
erDiagram
    users ||--o{ notes : "memiliki"
    notes ||--o{ note_tags : "memiliki (maks 3)"

    users {
        bigint id PK
        varchar name "NOT NULL"
        varchar email UK "NOT NULL"
        varchar password "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }

    notes {
        bigint id PK
        bigint user_id FK "NOT NULL -> users.id (CASCADE)"
        varchar title "NOT NULL"
        text content "NULL"
        timestamp created_at
        timestamp updated_at
    }

    note_tags {
        bigint id PK
        bigint note_id FK "NOT NULL -> notes.id (CASCADE)"
        varchar(30) name "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
```

## Detail Tabel Baru: `note_tags`

| Kolom | Tipe Data (MySQL / SQLite) | Nullable | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` (Auto Increment) | `NOT NULL` | Primary key tag |
| `note_id` | `BIGINT UNSIGNED` | `NOT NULL` | Foreign key ke `notes.id` |
| `name` | `VARCHAR(30)` | `NOT NULL` | Nama tag (dinormalisasi trim + lowercase di aplikasi) |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu tag dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu tag diperbarui |

## Constraint & Integritas Data

1. **Primary Key:** `PRIMARY KEY (id)` pada `note_tags`.
2. **Foreign Key Cascade:** `FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE` — memastikan tidak ada tag yatim (*orphan record*) saat sebuah catatan dihapus.
3. **Unique Composite Key:** `UNIQUE KEY note_tags_note_id_name_unique (note_id, name)` — mencegah duplikasi nama tag pada catatan yang sama di level database (dua catatan berbeda tetap boleh memakai nama tag yang sama).
4. **Not Null:** Kolom `note_id` dan `name` wajib terisi (`NOT NULL`).
5. **Aturan Bisnis (Level Aplikasi):** Jumlah baris `note_tags` per `note_id` dibatasi maksimal **3** sebelum proses insert; percobaan menambahkan tag ke-4 ditolak dengan HTTP `422`.

## Relasi Eloquent (Laravel)

- `Note` (`hasMany`) -> `NoteTag::class` (`$note->tags()`)
- `NoteTag` (`belongsTo`) -> `Note::class` (`$noteTag->note()`)
