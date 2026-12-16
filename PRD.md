# PRD: Fitur Library (Koleksi Buku)

## Masalah
Saat ini pengguna hanya dapat mengelola daftar buku secara datar melalui menu `Books` tanpa cara untuk mengelompokkan buku berdasarkan tema, daftar bacaan, atau kategori pribadi. Akibatnya, pengguna kesulitan mengorganisasi buku yang sudah ada ke dalam koleksi tertentu dan melihat isi koleksi tersebut secara terpisah.

## Penggunanya Siapa
Pengguna terautentikasi (melalui Laravel Sanctum token) pada aplikasi Books App yang ingin membuat, mengelola, dan mengisi koleksi buku (`library`) dari katalog buku (`books`) yang tersedia.

## Out of Scope
- Berbagi koleksi antar pengguna atau hak akses publik/privat per pengguna (`user_id` pada library tidak termasuk di iterasi ini).
- Pembuatan buku baru langsung dari halaman detail library (penambahan hanya memilih dari buku yang sudah ada di tabel `books`).
- Pengurutan manual (drag-and-drop), pencarian/filter lanjutan, atau metadata tambahan pada relasi buku di dalam library (seperti catatan atau status baca).

## Acceptance Criteria
1. **Autentikasi & CRUD Library**: Pengguna terautentikasi dapat membuat (`POST /api/libraries`), melihat daftar (`GET /api/libraries`), melihat detail (`GET /api/libraries/{id}`), mengubah (`PUT /api/libraries/{id}`), dan menghapus (`DELETE /api/libraries/{id}`) library dengan kolom `name` wajib diisi (string, maksimal 255 karakter, unik). Permintaan tanpa token ditolak `401`; pembuatan/pembaruan dengan `name` kosong atau duplikat ditolak `422`.
2. **Relasi Many-to-Many & Anti-Duplikasi**: Pengguna dapat menambahkan buku dari tabel `books` ke library (`POST /api/libraries/{id}/books`) dan menghapus buku dari library (`DELETE /api/libraries/{id}/books/{bookId}`). Menambahkan buku yang sudah terdaftar di library yang sama atau `book_id` yang tidak valid ditolak `422`. Menghapus library hanya menghapus relasi di `library_books` dan tidak menghapus buku di tabel `books`.
3. **Aturan Bisnis — Batas Kapasitas Library**: Setiap library maksimal hanya dapat menampung **10 buku**. Permintaan penambahan buku ke-11 pada library yang sudah berisi 10 buku ditolak dengan status `422` dan pesan bahwa kapasitas library telah mencapai batas maksimal.
4. **Halaman Detail & Antarmuka Frontend**: Pengguna dapat membuka daftar library, melakukan CRUD library, serta membuka halaman detail library yang menampilkan daftar buku di dalamnya dan menyediakan kontrol untuk menambah buku dari tabel `books` maupun menghapus buku dari library tersebut.
