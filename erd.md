# ERD: Fitur Library (Koleksi Buku)

## Diagram Relasi Entitas

```mermaid
erDiagram
    LIBRARIES ||--o{ LIBRARY_BOOKS : "memiliki"
    BOOKS ||--o{ LIBRARY_BOOKS : "tergabung dalam"

    LIBRARIES {
        bigint id PK "Auto-increment primary key"
        varchar(255) name UK "NOT NULL, UNIQUE"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    BOOKS {
        bigint id PK "Auto-increment primary key (sudah ada)"
        varchar(255) title "NOT NULL"
        varchar(255) author "NOT NULL"
        integer publish_year "NOT NULL"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    LIBRARY_BOOKS {
        bigint id PK "Auto-increment primary key"
        bigint library_id FK "NOT NULL, REFERENCES libraries(id) ON DELETE CASCADE"
        bigint book_id FK "NOT NULL, REFERENCES books(id) ON DELETE CASCADE"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }
```

## Detail Tabel & Kolom

### 1. `libraries` (Tabel Baru)
Menyimpan daftar koleksi buku.

| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | ID unik library |
| `name` | `VARCHAR(255)` | `NOT NULL`, `UNIQUE` | Nama koleksi/library (harus unik) |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu diperbarui |

### 2. `library_books` (Tabel Pivot Baru)
Menghubungkan relasi *many-to-many* antara `libraries` dan `books`.

| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | ID unik baris pivot |
| `library_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> libraries(id) ON DELETE CASCADE` | Referensi ke `libraries` |
| `book_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> books(id) ON DELETE CASCADE` | Referensi ke `books` |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu buku ditambahkan ke library |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu diperbarui |

## Aturan yang Ditegakkan di Level Database
1. **Unik Nama Library**: `UNIQUE` index pada `libraries.name` mencegah nama library duplikat di level database.
2. **Integritas Referensial (`FOREIGN KEY`)**: `library_books.library_id` merujuk ke `libraries.id` dan `library_books.book_id` merujuk ke `books.id`, keduanya dengan `ON DELETE CASCADE` sehingga penghapusan library atau buku otomatis membersihkan baris relasi di `library_books` tanpa meninggalkan data yatim (*orphan*).
3. **Anti-Duplikasi Relasi (`COMPOSITE UNIQUE`)**: `UNIQUE(library_id, book_id)` pada `library_books` mencegah buku yang sama dimasukkan lebih dari satu kali ke dalam library yang sama.
4. **Non-Nullable**: `libraries.name`, `library_books.library_id`, dan `library_books.book_id` didefinisikan `NOT NULL`.
