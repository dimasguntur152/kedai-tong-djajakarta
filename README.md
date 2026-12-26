# Kedai Tong Djajakarta

Website pemesanan menu dan sistem manajemen katalog **Kedai Tong Djajakarta** (UMM P2MW — Entrepreneur Corner). Aplikasi ini dibangun menggunakan **HTML, CSS (Tailwind CSS), dan Vanilla JavaScript** pada sisi frontend, serta **Laravel 12 (PHP 8.2+), Laravel Sanctum, dan TiDB Cloud / MySQL** pada sisi backend API.

---

## Link Akses Online

- **Website Utama (Frontend — GitHub Pages):** https://dimasguntur152.github.io/kedai-tong-djajakarta/
- **Backend API (Laravel — Abasthan):** https://testing-hidden-snake.abasthan.app
- **Endpoint Menu Publik:** https://testing-hidden-snake.abasthan.app/api/menus
- **Repository GitHub:** https://github.com/dimasguntur152/kedai-tong-djajakarta

---

## Tim Pengembang

| No | Nama | NIM | Peran |
|---:|---|---|---|
| 1 | **Dimas Guntur Prasetya Sumoro** | `202410370110152` | Ketua Kelompok |
| 2 | Sri Rahayu | `202410370110116` | Anggota |
| 3 | Nanda Andriani | `202410370110119` | Anggota |
| 4 | Nasywah Dzufairah Azahra | `202410370110121` | Anggota |

---

## Fitur Utama

### Halaman Pengunjung / Pemesanan
- **Katalog Menu Dinamis:** Menampilkan daftar menu dari database beserta kategori (*Kopi*, *Non-Kopi*, *Makanan*, *Lain-lain*), label (*BEST SELLER*), dan status ketersediaan (*Tersedia* / *Habis*).
- **Pencarian & Filter Kategori:** Pencarian menu secara real-time dan filter berdasarkan kategori.
- **Keranjang & Checkout WhatsApp:** Tambah/kurang jumlah pesanan di keranjang, isi data pemesan, dan kirim detail pesanan langsung ke WhatsApp kedai.
- **Informasi Lokasi & Papan Informasi:** Menampilkan alamat kedai (*Basement GKB 2, UMM*), jam operasional, cerita kedai, tautan media sosial (Instagram & TikTok), serta galeri foto.

### Panel Admin & Keamanan
- **Autentikasi Token (Laravel Sanctum):** Login admin menggunakan email dan password (`POST /api/login`), verifikasi sesi (`GET /api/me`), serta pencabutan token saat logout (`POST /api/logout`).
- **Role Access & Middleware Proteksi Rute:** Pemisahan hak akses berbasis `role` (`admin` dan `user`) melalui `RoleMiddleware` (`role:admin`) dan `auth:sanctum`. Rute publik hanya dapat membaca menu, sedangkan operasi tulis (`POST`, `PUT/PATCH`, `DELETE`) serta fitur admin hanya dapat diakses oleh Admin.
- **Manajemen Menu (CRUD):** Tambah, ubah, dan hapus menu beserta status ketersediaannya langsung dari dashboard admin.
- **Validasi Upload & Storage Aman (`SecureStorageService`):**
  - Validasi gambar menu: format `JPG`, `JPEG`, `PNG`, `WEBP`, maksimal `5 MB`, dimensi maksimal `4096 × 4096` piksel, pengecekan MIME aktual dan `getimagesize()`, serta penamaan file acak berbasis UUID.
  - Pemisahan storage publik (`storage/app/public/menus`) untuk gambar menu dan storage privat (`storage/app/private/admin-files`) untuk berkas admin, dilengkapi proteksi *path traversal* serta penghapusan gambar lama otomatis saat menu diperbarui atau dihapus.

---

## Arsitektur & Teknologi

| Komponen | Teknologi / Layanan |
|---|---|
| **Frontend** | HTML5, CSS3 (`src/output.css`), Vanilla JavaScript (`js/api.js`, `js/script.js`, `js/admin.js`), GitHub Pages |
| **Backend** | Laravel 12, PHP 8.2 / 8.3, Laravel Sanctum 4, Abasthan Cloud |
| **Database** | TiDB Cloud Serverless (MySQL-compatible dengan koneksi TLS/SSL) |

---

## Struktur Direktori

```text
kedai-tong-djajakarta/
├── index.html                  # Halaman utama, pemesanan, dan panel admin (SPA)
├── js/
│   ├── api.js                  # Klien API & manajemen Bearer token Sanctum
│   ├── script.js               # Logika katalog menu, keranjang, checkout WhatsApp, dan navigasi
│   └── admin.js                # Logika login admin, pemulihan sesi, dan CRUD menu
├── src/
│   ├── main.css                # Sumber stylesheet (Tailwind CSS)
│   └── output.css              # Stylesheet hasil build
├── assets/                     # Logo dan banner kedai
├── menu.json                   # Data awal menu untuk seeder
└── backend/                    # Aplikasi Laravel 12 API
    ├── app/
    │   ├── Http/
    │   │   ├── Controllers/Api/
    │   │   │   ├── AuthController.php
    │   │   │   ├── MenuController.php
    │   │   │   └── AdminFileController.php
    │   │   └── Middleware/
    │   │       └── RoleMiddleware.php
    │   ├── Models/             # User, Menu, Category
    │   └── Services/
    │       └── SecureStorageService.php
    ├── config/                 # Konfigurasi database (TLS/SSL), CORS, Sanctum, filesystems
    ├── database/
    │   ├── migrations/
    │   └── seeders/            # DatabaseSeeder & MenuSeeder
    ├── routes/api.php          # Definisi endpoint API publik & terproteksi
    └── tests/Feature/
        └── AuthAndSecurityTest.php
```

---

## Daftar Endpoint API

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/up` | Publik | Health check aplikasi Laravel |
| `GET` | `/api/menus` | Publik | Mengambil seluruh daftar menu beserta kategori |
| `GET` | `/api/menus/{menu}` | Publik | Mengambil detail satu menu |
| `POST` | `/api/login` | Publik | Login Admin (email & password) untuk mendapatkan Bearer token |
| `GET` | `/api/me` | Admin (`auth:sanctum`, `role:admin`) | Mengambil profil Admin yang sedang login |
| `POST` | `/api/logout` | Admin (`auth:sanctum`, `role:admin`) | Mencabut token aktif |
| `POST` | `/api/menus` | Admin (`auth:sanctum`, `role:admin`) | Menambahkan menu baru beserta upload gambar |
| `PUT/PATCH` | `/api/menus/{menu}` | Admin (`auth:sanctum`, `role:admin`) | Memperbarui data dan gambar menu |
| `DELETE` | `/api/menus/{menu}` | Admin (`auth:sanctum`, `role:admin`) | Menghapus menu beserta gambarnya |
| `GET` | `/api/admin/dashboard` | Admin (`auth:sanctum`, `role:admin`) | Statistik menu & berkas privat admin |
| `GET/POST/DELETE` | `/api/admin/files` | Admin (`auth:sanctum`, `role:admin`) | Pengelolaan berkas privat admin pada disk `local` |

---

## Menjalankan di Lingkungan Lokal (Opsional untuk Pengembangan)

Website sudah terhubung langsung ke backend **Abasthan** dan database **TiDB Cloud**, sehingga pengguna tidak perlu menjalankan server lokal untuk mengakses versi online. Untuk pengembangan lokal:

### 1. Prasyarat
- Git
- PHP 8.2 atau lebih baru (dengan ekstensi `pdo_mysql`, `openssl`, `pdo_sqlite`, `fileinfo`, `gd`)
- Composer
- MySQL / MariaDB (opsional jika menggunakan database lokal)

### 2. Clone Repository
```powershell
git clone https://github.com/dimasguntur152/kedai-tong-djajakarta.git
cd kedai-tong-djajakarta
```

### 3. Konfigurasi Backend Laravel
```powershell
cd backend
composer install
Copy-Item .env.example .env
```

Atur koneksi database di `backend/.env` (jangan mengunggah `.env` ke GitHub):
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=web_kedai_tong_djajakarta
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan setup database, seeder, dan storage link:
```powershell
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan db:seed --class=MenuSeeder
php artisan storage:link
```

Jalankan server Laravel lokal:
```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

### 4. Jalankan Pengujian Backend
```powershell
cd backend
php artisan test
```

### 5. Build Stylesheet (Jika Mengubah `src/main.css`)
```powershell
npm install
npm run build:css
```

---

© 2026 Kedai Tong Djajakarta
