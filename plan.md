# Plan Implementasi: Fitur Library

Setiap langkah di bawah ini berdiri sendiri dan dipetakan menjadi **1 commit**.

---

## Langkah 1: Migrasi Database dan Model Eloquent
- **Ruang lingkup**:
  - Membuat migrasi tabel `libraries` (`id`, `name` unique & not null, `timestamps`).
  - Membuat migrasi tabel `library_books` (`id`, `library_id` FK cascade, `book_id` FK cascade, composite unique `(library_id, book_id)`, `timestamps`).
  - Membuat model `App\Models\Library` dengan relasi `belongsToMany(Book::class, 'library_books')->withTimestamps()` dan menambahkan relasi `libraries()` pada `App\Models\Book`.
- **Kriteria selesai**: `php artisan migrate:fresh` berhasil tanpa error dan seluruh constraint database (`unique`, `foreign key`, `not null`) terbentuk sesuai `erd.md`.
- **Commit**: `feat: add libraries and library_books migrations and models`

## Langkah 2: Feature Test Acceptance Criteria (Test-First / Merah)
- **Ruang lingkup**:
  - Membuat `backend/tests/Feature/LibraryTest.php` yang menguji:
    - Permintaan tanpa token ditolak `401`.
    - CRUD library (`index`, `store`, `show`, `update`, `destroy`) dan validasi `name` kosong/duplikat ditolak `422`.
    - Menambah buku ke library (`POST /api/libraries/{id}/books`), mencegah buku duplikat di library yang sama (`422`), dan menghapus buku dari library (`DELETE /api/libraries/{id}/books/{bookId}`).
    - Aturan bisnis batas maksimal **10 buku** per library: penambahan buku ke-11 ditolak `422`.
- **Kriteria selesai**: Menjalankan `php artisan test --filter=LibraryTest` menghasilkan status **MERAH (gagal)** karena route dan controller belum dibuat.
- **Commit**: `test: add failing feature tests for library acceptance criteria`

## Langkah 3: Implementasi API Controller dan Route (Hijau)
- **Ruang lingkup**:
  - Membuat `App\Http\Controllers\Api\LibraryController` dengan method `index`, `store`, `show`, `update`, `destroy`, `attachBook`, dan `detachBook`, lengkap dengan validasi, aturan bisnis maksimal 10 buku per library, serta logging terstruktur.
  - Mendaftarkan route `/libraries` dan `/libraries/{library}/books` di `backend/routes/api.php` di dalam middleware `auth:sanctum`.
- **Kriteria selesai**: Menjalankan `php artisan test` (tanpa mengubah file test dari Langkah 2) menghasilkan status **HIJAU (seluruh test lulus)**.
- **Commit**: `feat: implement library CRUD and book attachment API`

## Langkah 4: Antarmuka Frontend Library List dan Detail
- **Ruang lingkup**:
  - Menambahkan route `/libraries` dan `/libraries/:id` di `frontend/src/router.js`.
  - Membuat `frontend/src/views/LibrariesView.vue` (daftar, buat, ubah, hapus library, serta tautan ke halaman detail) dan `frontend/src/views/LibraryDetailView.vue` (detail library, daftar buku dalam library, form tambah buku dari katalog `books`, dan tombol hapus buku dari library).
  - Menambahkan navigasi antar halaman `Books` dan `Libraries` pada `BooksView.vue`.
- **Kriteria selesai**: Build frontend (`npm run build` di `frontend/`) berhasil tanpa error dan seluruh komponen terhubung ke endpoint `/api/libraries`.
- **Commit**: `feat: add library list and detail UI in frontend`

## Langkah 5: Pembaruan Koleksi Postman/Dokumentasi & Verifikasi Docker Compose
- **Ruang lingkup**:
  - Menambahkan endpoint Library ke `Books API.postman_collection.json` dan memperbarui ringkasan endpoint di `README.md`.
  - Menjalankan stack via `docker compose up --build`, menjalankan migrasi di container backend, dan memverifikasi alur CRUD library serta tambah/hapus buku dari frontend (`http://localhost:3000`).
- **Kriteria selesai**: Seluruh container sehat (`docker compose ps`), API dan UI Library berfungsi end-to-end dari browser.
- **Commit**: `docs: update README and Postman collection for library endpoints`
