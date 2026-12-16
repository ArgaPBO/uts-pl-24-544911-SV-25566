# Laporan Audit Keamanan

## 1. Ringkasan Temuan & Pemeriksaan

### A. Pengurusan Rahasia (Secrets) & Riwayat Git
- **Pemeriksaan**: Dilakukan `git ls-files` terhadap file `.env*`/`.key`/`.pem` serta pemindaian `git log --all` dan `git grep` terhadap pola rahasia (`APP_KEY`, `PASSWORD`, `TOKEN`, `PRIVATE KEY`), ditambah pemindaian `trivy fs --scanners secret`.
- **Temuan**:
  - Tidak ditemukan file `.env` asli maupun kunci privat yang ter-commit di repo maupun riwayat git (hanya `.env.example` dan `backend/.env.example`).
  - Root `.env.example` belum mencantumkan variabel `GRAFANA_ADMIN_PASSWORD=` padahal `docker-compose.yml` membutuhkannya.
  - Root `.gitignore` baru berisi 3 baris (`.env`, `.env.*`, `!.env.example`) dan belum menutup file kunci/log (`*.key`, `*.pem`, `*.log`).
  - `README.md` dan `Books API.postman_collection.json` memuat contoh kredensial dummy (`kepl_password`, `root_password`, `password123`).
- **Perbaikan**: Menambahkan `GRAFANA_ADMIN_PASSWORD=` ke `.env.example` dan memperketat `.gitignore`.
- **Sengaja Dibiarkan**: Contoh kredensial pada `README.md` dan koleksi Postman dibiarkan karena merupakan nilai dummy dokumentasi/pengujian lokal, bukan kredensial produksi.

### B. Pengerasan Dockerfile & `.dockerignore`
- **Temuan**:
  - `backend/Dockerfile` menggunakan `dunglas/frankenphp:1-php8.3.36-bookworm` (varian Debian Bookworm yang lebih besar, tag minor FrankenPHP mengambang `1-`), masih menyertakan `composer` di image runtime, dan **berjalan sebagai `root`** (tidak ada `USER` non-root).
  - `frontend/Dockerfile` menggunakan `node:22-alpine` (minor/patch belum dikunci) dan `nginx:1.30.5-alpine` yang **berjalan sebagai `root`** pada port `80`.
  - `frontend/.dockerignore` belum mengecualikan file pengujian (`tests/`, `*.test.*`, `*.spec.*`), dan root repo belum memiliki `.dockerignore`.
- **Perbaikan**:
  - `backend/Dockerfile`: Diubah ke multi-stage build berbasis `dunglas/frankenphp:1.14.1-php8.3.37-alpine` dan `composer:2.8.12`, membuang `composer` dari stage `production`, memindahkan kepemilikan file dengan `COPY --chown=www-data:www-data`, menyiapkan direktori writable Laravel dan Caddy (`/data/caddy`, `/config/caddy`, `storage/`, `bootstrap/cache/`), serta menetapkan `USER www-data`.
  - `frontend/Dockerfile` & `frontend/nginx.conf`: Mengunci `node:22.24.0-alpine` dan `nginx:1.30.9-alpine`, mengubah Nginx agar listen di port unprivileged `8080`, menggunakan `COPY --chown=nginx:nginx` dan `chown` pada `/var/cache/nginx`, `/var/log/nginx`, `/etc/nginx/conf.d`, `/var/run/nginx.pid`, serta menetapkan `USER nginx`.
  - Memperbarui `backend/.dockerignore`, `frontend/.dockerignore`, dan menambahkan `.dockerignore` di root agar `.git`, `.env`, `node_modules/`, `vendor/`, dan file pengujian tidak masuk ke build context.
- **Bukti Verifikasi Container**:
  - `docker compose run --rm --no-deps backend whoami` → `www-data` (uji tulis `/app/storage/logs/test.log` → `writable_ok`).
  - `docker compose run --rm --no-deps frontend whoami` → `nginx` (`nginx -t` → `test is successful`).

### C. Pengurangan Permukaan Terbuka (`docker-compose.yml`)
- **Temuan**: `backend` (`8000`), `prometheus` (`9090`), `cadvisor` (`8080`), dan `node-exporter` (`9100`) sebelumnya dipublish ke host meskipun hanya diakses antar-container melalui network internal `argauts-network`.
- **Perbaikan**: Menghapus `ports:` pada `backend`, `prometheus`, `cadvisor`, dan `node-exporter`.
- **Port yang Dipertahankan**:
  - `frontend` (`3000:8080`): Dipertahankan sebagai satu-satunya pintu masuk publik aplikasi web Vue sekaligus reverse proxy `/api/` ke `backend:8000`.
  - `grafana` (`127.0.0.1:3001:3000`): Dipertahankan (dibatasi ke `127.0.0.1`) agar developer/admin tetap bisa membuka dashboard monitoring dari browser lokal tanpa membukanya ke jaringan eksternal.
- **Sengaja Dibiarkan**:
  - `cadvisor` tetap menggunakan `privileged: true` dan mount `/var/lib/docker`, `/sys`, `/dev/kmsg` serta `node-exporter` tetap menggunakan `pid: host` dan mount `/:/host:ro` karena memang diperlukan untuk membaca metrik kontainer dan host. Risiko dimitigasi dengan menghapus eksposur portnya ke host.

### D. Pemindaian Otomatis Trivy
- **Perbaikan**: Menambahkan `.github/workflows/trivy.yml` yang berjalan pada `push` (branch `main`, `dev`, `feature/**`, `features/**`) dan `schedule` mingguan (`cron: '0 2 * * 1'`), memindai filesystem (`fs`) dan image (`backend`, `frontend`) dengan filter `CRITICAL,HIGH`.
- **Hasil Scan Lokal (`trivy fs` & `trivy image` dengan `--severity CRITICAL,HIGH`)**:
  - **Filesystem (`trivy fs`)**:
    - **Secrets**: `0` temuan.
    - **Misconfigurations** (`backend/Dockerfile`, `frontend/Dockerfile`): `0` temuan.
    - `backend/composer.lock`: **2 HIGH** pada `laravel/framework` `v12.70.0` (`CVE-2026-142610`, `CVE-2026-142612`, fixed di `12.74.0` / `13.38.0` / `13.44.1`).
    - `frontend/package-lock.json`: **1 HIGH** pada `follow-redirects` `1.16.1` (`CVE-2026-116689`, fixed di `1.16.2`).
  - **Container Image (`trivy image`)**:
    - `kepl-backend:latest` (`alpine 3.25.0`): `0` OS/Alpine CVE, `2 HIGH` di `laravel/framework`, dan `3 HIGH` di binary `usr/local/bin/frankenphp` (`CVE-2026-116587` pada `go-jose/v3`, `CVE-2026-97044` & `CVE-2026-97047` pada `golang.org/x/net`). `0 CRITICAL`.
    - `kepl-frontend:latest` (`alpine 3.24.4`): `3 HIGH` (`CVE-2026-140044` pada `busybox`, `busybox-binsh`, `ssl_client` `1.37.0-r31`, fixed di `1.37.0-r32`). `0 CRITICAL`.
- **Sengaja Dibiarkan**: Pembaruan versi `laravel/framework`, `follow-redirects`, serta paket upstream di base image (`frankenphp` & `busybox` pada `nginx:1.30.9-alpine`) belum diubah pada commit hardening ini agar tidak mematahkan kompatibilitas tanpa uji regresi, dan dicatat sebagai tindak lanjut pembaruan berkala.
