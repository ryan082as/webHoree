# petaRasa Web — *"Petunjuk Pasti Kuliner Pilihan"*

Aplikasi web katalog kuliner dan pengelolaan gerai Usaha Mikro, Kecil, dan Menengah (UMKM) di sekitar Kampus Universitas Muhammadiyah Malang (UMM) serta Malang Raya. Sistem dikembangkan sebagai proyek **Ujian Akhir Semester (UAS) Mata Kuliah Pemrograman Web** (Semester Ganjil 2026/2027, Program Studi Informatika UMM) berbasis arsitektur **Laravel 12 RESTful API**, **PHP Blade**, **Tailwind CSS v4**, dan **JavaScript (*Fetch API*)** pada lingkungan **Laragon**.

---

## 1. Latar Belakang dan Tujuan Perancangan

Pertumbuhan sektor kuliner UMKM merupakan salah satu penggerak utama perekonomian lokal, khususnya di kawasan perguruan tinggi yang memiliki mobilitas konsumen harian tinggi seperti lingkungan Kampus III Universitas Muhammadiyah Malang (UMM) dan wilayah Tlogomas, Malang. Dalam praktiknya, calon konsumen kerap menghadapi keterbatasan informasi operasional yang mutakhir, mulai dari kepastian status buka atau tutup gerai, transparansi daftar menu beserta harga, hingga ketersediaan ulasan pelanggan yang disertai tanggapan resmi dari pengelola usaha. Sebaliknya, para pelaku UMKM kuliner membutuhkan sarana digital yang ringkas untuk memutakhirkan katalog menu dan berinteraksi dengan pelanggan tanpa bergantung sepenuhnya pada aplikasi *native* pihak ketiga.

Berdasarkan permasalahan tersebut, dirancang sistem web **petaRasa** (*"Petunjuk Pasti Kuliner Pilihan"*) yang memisahkan secara tegas peran penyedia layanan data *backend* melalui **antarmuka pemrograman aplikasi (*Application Programming Interface/API*)** berbasis **Laravel 12** dan lapisan presentasi antarmuka berbasis **PHP Blade** serta konsumsi asinkron **JavaScript (*Fetch API*)**. Melalui rancangan ini, seluruh interaksi pencarian, penyaringan, pengurutan, *paginasi gulir (scroll pagination)*, dan transaksi *Create, Read, Update, Delete* (CRUD) dilakukan tanpa pemuatan ulang halaman (*zero page reload*), sehingga *pengalaman pengguna (user experience)* meningkat secara terukur baik pada perangkat *desktop* maupun *mobile*.

### 1.1. Ruang Lingkup Peran dan Fitur Utama

Sistem menerapkan pemisahan tampilan dan hak akses berbasis tiga peran utama (*Role-Based Views*) tanpa menyertakan fitur pengikut (*follower*):

a. **Pengguna (`pengguna`) dan Pengunjung Publik**
   - **Beranda (`/`):** Menampilkan katalog gerai UMKM kuliner secara publik (*read-only*) dilengkapi pencarian asinkron dengan jeda (*debounce*), filter kategori (`Semua`, `Makanan`, `Minuman`, `Makanan & Minuman`) dan status `Buka`, pengurutan (`A–Z`, `Z–A`, `Tertinggi`, `Terendah`), *scroll pagination* berbasis `IntersectionObserver`, tampilan peta interaktif (*OpenStreetMap/Leaflet*), dan informasi cuaca Malang secara *real-time* (*Open-Meteo*).
   - **Detail Gerai (`/gerai/{id}`):** Menyajikan profil usaha, peta lokasi mini, tab **Menu** dengan *scroll pagination*, pencarian, dan pengurutan harga, tab **Ulasan** dengan *scroll pagination*, filter bintang, serta balasan resmi pemilik gerai, dan tab **Rapor Audit** empat pilar kelayakan UMKM. Pengguna terautentikasi dapat membuat, menyunting, dan menghapus ulasannya sendiri (dibatasi satu ulasan per pengguna per gerai).
   - **Regulasi & SOP (`/docs/{slug}`):** Menyediakan panduan praktis sertifikasi Halal, izin P-IRT, dan standar higiene sanitasi dapur kuliner.

b. **Pemilik UMKM (`pemilik_umkm`)**
   - Mengakses **Beranda** serta **Detail Gerai** seperti pengguna umum.
   - **Kelola Toko (`/kelola`):** Menyediakan panel manajemen gerai pribadi untuk mengubah status operasional (`BUKA`/`TUTUP`) secara instan, menyunting profil gerai, koordinat lokasi (dibantu *geocoding* Nominatim), dan mengunggah foto usaha melalui *multipart `FormData`* (*method spoofing* `_method=PATCH`) dengan kolom `nama_usaha` bersifat *read-only*, mengelola katalog menu secara penuh (CRUD + *scroll pagination*), serta membaca, membalas, dan memoderasi ulasan pada gerainya.

c. **Admin (`admin`)**
   - Mengakses **Beranda** serta **Detail Gerai**.
   - **Kelola Pemilik UMKM (`/admin/pemilik`):** Menyediakan panel manajemen akun pemilik UMKM secara asinkron dengan ruang lingkup terfokus pada tiga parameter inti: **Nama UMKM (`nama_umkm`)**, **Email (`email`)**, dan **Kata Sandi (`password`)**. Pembuatan akun pemilik baru secara atomik (*database transaction*) sekaligus membuat entitas gerai terkait pada tabel `umkm_gerai`, sedangkan penghapusan akun membersihkan seluruh data gerai, foto, menu, dan ulasan secara berantai (*cascade*).

### 1.2. Pedoman Antarmuka (*Style Guideline*) dan Lima *UI State*

Antarmuka petaRasa dibangun mengikuti *style guideline* **Neo-Brutalism** (latar `#E4E6E8`, permukaan kartu `#F4F4F4`, garis tepi tegas `2px #111111` dengan *hard offset shadow*, dan aksen mint `#52B79B`) dengan penekanan pada prinsip *clarity* (keterbacaan hierarki informasi) serta *microcopy* berbahasa Indonesia yang jelas. Lima status antarmuka (*UI states*) dikelola secara eksplisit pada seluruh halaman: (1) *skeleton loading* dan indikator muat *scroll pagination*; (2) *empty state* dengan tombol pemulihan filter; (3) *error state* dengan tombol *Coba Lagi*; (4) pesan galat validasi `422` pada setiap kolom formulir (*inline per-field error*); serta (5) notifikasi *toast* (termasuk *flash toast* lintas-*redirect*) dan modal konfirmasi kustom sebagai pengganti dialog `alert()`/`window.confirm()` bawaan *browser*.

---

## 2. Arsitektur Sistem dan Desain Basis Data

### 2.1. Arsitektur Aplikasi

**Modular Architecture.** Proyek mengadopsi pendekatan monolitik modular dalam satu repositori Laravel 12 agar siap dijalankan secara langsung di lingkungan **Laragon**:
- **Lapisan Routing & Controller (`app/Http/Controllers/Api/*`):** Menyediakan 25 endpoint RESTful di bawah prefiks `/api/...` yang terpisah dari *Blade shell controller* (`WebPageController`).
- **Lapisan Validasi & Transformasi (`app/Http/Requests/*`, `app/Http/Resources/*`):** Setiap permintaan *write* divalidasi melalui kelas `FormRequest` terpisah dengan pesan galat berbahasa Indonesia, dan setiap respons diserialisasi secara konsisten melalui `JsonResource`.
- **Lapisan Layanan Bisnis & Otorisasi (`app/Services/AssessmentService.php`, `app/Policies/*`, `app/Http/Middleware/CheckRole.php`):** Menangani kalkulasi skor kelayakan empat pilar, perlindungan peran, serta isolasi kepemilikan data antar-pengguna.
- **Lapisan Frontend Asinkron (`resources/views/*`, `resources/js/core/*`, `resources/js/pages/*`):** Berinteraksi ke *backend* secara terpusat melalui klien `apiFetch` pada `resources/js/core/api.js` dengan injeksi otomatis *header* `Authorization: Bearer <token>`.

**Scroll Pagination Engine.** Pemanggilan daftar panjang pada **Beranda (Gerai)**, **Detail Gerai (Menu & Ulasan)**, **Kelola Toko (Menu & Ulasan)**, dan **Kelola Pemilik UMKM (Admin)** memanfaatkan utilitas terpadu `createInfiniteScroll` (`IntersectionObserver`) disertai tombol cadangan *"Muat Lebih Banyak"* serta pengaman *race condition* berbasis nomor urut permintaan (*request sequence counter*).

**External Public API Integration & Fallback.** Sistem mengintegrasikan dua layanan publik eksternal secara langsung pada sisi klien (`resources/js/core/externalApis.js`):
1. **OpenStreetMap + Nominatim + Leaflet:** Visualisasi titik lokasi gerai kuliner di sekitar Kampus UMM dan fitur pencarian koordinat otomatis dari alamat pada formulir *Edit Toko*. Apabila koneksi eksternal gagal atau melewati batas waktu (*timeout*), antarmuka otomatis menampilkan *fallback* berupa kartu alamat teks dan tautan Google Maps tanpa menghasilkan galat konsol.
2. **Open-Meteo Weather API:** Menampilkan suhu dan kondisi cuaca terkini Kota Malang beserta rekomendasi kategori kuliner yang relevan, dengan *fallback* banner informasi statis apabila layanan tidak terjangkau.

### 2.2. *Entity Relationship Diagram* (ERD) dan Model Penilaian

**Relational Database Schema.** Basis data relasional MySQL 8.0 terdiri atas lima tabel domain utama (`users`, `umkm_gerai`, `menu_populer`, `ulasan_kuliner`, `balasan_ulasan`) serta tabel `personal_access_tokens` bawaan Laravel Sanctum. Seluruh relasi menerapkan *foreign key* dengan kebijakan *cascade delete* dan pencegahan *N+1 query* melalui *eager loading* (`with`, `withCount`, `withAvg`) serta aktivasi `Model::shouldBeStrict()` pada lingkungan pengembangan.

```mermaid
erDiagram
    users ||--o| umkm_gerai : "memiliki"
    umkm_gerai ||--o{ menu_populer : "mempunyai"
    umkm_gerai ||--o{ ulasan_kuliner : "menerima"
    users ||--o{ ulasan_kuliner : "menulis"
    ulasan_kuliner ||--o{ balasan_ulasan : "memiliki"
    users ||--o{ balasan_ulasan : "membalas"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role
        timestamp created_at
    }

    umkm_gerai {
        bigint id PK
        bigint user_id FK
        string nama_usaha
        string nama_pemilik
        string kategori
        string lokasi_kota
        decimal latitude
        decimal longitude
        integer tahun_berdiri
        string foto_path
        boolean is_buka
        string jam_buka
        string jam_tutup
        boolean sertifikat_halal
        boolean izin_pirt_bpom
        boolean terdaftar_online_food
        boolean adopsi_qris
        integer skor_higiene
        integer skor_keuangan
        integer skor_pemasaran
        integer skor_operasional
        integer skor_total
        string status_kelayakan
        text rekomendasi_asesor
    }

    menu_populer {
        bigint id PK
        bigint gerai_id FK
        string nama
        text deskripsi
        integer harga
        boolean is_favorit
        timestamp created_at
    }

    ulasan_kuliner {
        bigint id PK
        bigint gerai_id FK
        bigint user_id FK
        integer rating_bintang
        text isi_ulasan
        timestamp created_at
    }

    balasan_ulasan {
        bigint id PK
        bigint ulasan_id FK
        bigint user_id FK
        text teks_pesan
        timestamp created_at
    }
```

**Weighted Assessment Model.** Nilai kelayakan bisnis setiap gerai dihitung secara deterministik pada `App\Services\AssessmentService` menggunakan model pembobotan linier empat pilar:

$$S_{\text{total}} = \text{round}(0.30 H + 0.30 K + 0.20 P + 0.20 O)$$

dengan $H$ menyatakan skor higiene sanitasi, $K$ skor keuangan & HPP, $P$ skor pemasaran digital, dan $O$ skor operasional dapur pada rentang $0 \le H, K, P, O \le 100$. Klasifikasi kelayakan ditetapkan menjadi: *Sangat Layak* ($S_{\text{total}} \ge 85$), *Cukup Layak* ($70 \le S_{\text{total}} \le 84$), *Perlu Pembinaan* ($55 \le S_{\text{total}} \le 69$), dan *Risiko Tinggi* ($S_{\text{total}} < 55$).

**Authentication & Security Trade-offs.** Mekanisme autentikasi menggunakan **Laravel Sanctum (*Bearer Personal Access Token*)** alih-alih JWT *third-party*. Keputusan ini diambil berdasarkan dua pertimbangan teknis: (1) berjalan langsung pada instalasi standar PHP 8.2–8.5 Laragon tanpa ketergantungan ekstensi `ext-sodium`; dan (2) mendukung pencabutan token seketika (*immediate revocation*) saat *logout*. Konsekuensi teknisnya berupa tambahan satu kueri indeks pada `personal_access_tokens` di setiap permintaan terproteksi serta kewajiban sanitasi seluruh masukan teks menggunakan `escapeHTML()` untuk mencegah pencurian token berbasis XSS.

---

## 3. Panduan Instalasi dan Menjalankan Aplikasi (Laragon)

### 3.1. Prasyarat Lingkungan

- **Laragon** (Windows) dengan **PHP >= 8.2** (teruji pada PHP `8.5.12`), **MySQL 8.0**, **Composer >= 2.x**, dan **Node.js >= 20.x** (`npm`).

### 3.2. Langkah Instalasi

1. **Kloning repositori** ke direktori proyek (misalnya `E:\ide\web\web` atau `C:\laragon\www\petarasa`):
   ```bash
   git clone https://github.com/ryan082as/webHoree.git
   cd webHoree
   ```
2. **Aktifkan layanan MySQL** pada Laragon (*Start All*), kemudian buat basis data MySQL bernama `petarasa_web` (dan opsional `petarasa_web_test` untuk menjalankan PHPUnit):
   ```sql
   CREATE DATABASE IF NOT EXISTS petarasa_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE IF NOT EXISTS petarasa_web_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. **Salin dan sesuaikan berkas konfigurasi lingkungan:**
   ```bash
   copy .env.example .env
   ```
   Pastikan parameter basis data pada `.env` sesuai dengan MySQL Laragon:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=petarasa_web
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. **Pasang dependensi PHP dan JavaScript, buat kunci aplikasi, serta bangun aset *frontend*:**
   ```bash
   composer install
   php artisan key:generate
   npm install
   npm run build
   ```
5. **Jalankan migrasi basis data, *seeder* data awal kuliner UMM, dan tautan penyimpanan foto:**
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
   *Seeder* mengisi secara otomatis **27 akun pengguna**, **14 gerai UMKM kuliner Malang/UMM** (termasuk 3 gerai utama *Kontainer Cafe UMM*, *ALMEERA WARTEG*, dan *BAKSO MALANG CAK CULL*), **107 item menu**, **67 ulasan pelanggan**, dan **28 balasan resmi gerai**.
6. **Jalankan server aplikasi:**
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Buka `http://127.0.0.1:8000` pada *browser* (atau akses melalui *Virtual Host* Laragon yang diarahkan ke direktori `public/`).

---

## 4. Kredensial Akun Uji

Seluruh akun uji yang dihasilkan oleh `DatabaseSeeder` menggunakan kata sandi seragam **`petarasa123`**.

| Peran (`role`) | Email | Kata Sandi | Akses Panel & Catatan Pengujian |
| :--- | :--- | :--- | :--- |
| **Admin** (`admin`) | `admin@petarasa.id` | `petarasa123` | Beranda + **Kelola Pemilik UMKM** (`/admin/pemilik` — CRUD Nama UMKM, Email, Password) |
| **Pemilik UMKM** (`pemilik_umkm`) | `kontainer@petarasa.id` | `petarasa123` | Beranda + **Kelola Toko** (`/kelola` — Kontainer Cafe UMM, 16 menu, 12 ulasan) |
| **Pemilik UMKM** (`pemilik_umkm`) | `almeera@petarasa.id` | `petarasa123` | Beranda + **Kelola Toko** (`/kelola` — ALMEERA WARTEG, 16 menu, 11 ulasan) |
| **Pemilik UMKM** (`pemilik_umkm`) | `cakcull@petarasa.id` | `petarasa123` | Beranda + **Kelola Toko** (`/kelola` — BAKSO MALANG CAK CULL, 16 menu, 11 ulasan) |
| **Pengguna** (`pengguna`) | `mahasiswa@petarasa.id` | `petarasa123` | Beranda + Detail Gerai (memiliki ulasan pada gerai #1 untuk uji Edit/Hapus; belum mengulas gerai #2 untuk uji Tambah Ulasan) |

---

## 5. Ringkasan Endpoint RESTful API

Spesifikasi lengkap, contoh *payload*, dan koleksi Postman siap impor tersedia pada [docs/API_AND_TESTING.md](docs/API_AND_TESTING.md) serta [docs/postman_collection.json](docs/postman_collection.json).

| Kelompok | Metode & Endpoint | Akses | Fungsi Utama |
| :--- | :--- | :--- | :--- |
| **Autentikasi** | `POST /api/auth/register` · `POST /api/auth/login` · `GET /api/auth/me` · `POST /api/auth/logout` | Publik / Bearer | Registrasi (`pengguna`), penerbitan *Bearer token*, cek sesi, & *revoke token* |
| **Katalog Publik** | `GET /api/gerai` · `GET /api/gerai/peta` · `GET /api/gerai/{gerai}` · `GET /api/gerai/{gerai}/menus` · `GET /api/gerai/{gerai}/ulasan` · `GET /api/regulasi[/{slug}]` | Publik | Katalog gerai, peta koordinat, detail gerai, menu, ulasan + balasan, & SOP (*search, filter, sort, scroll pagination*) |
| **Ulasan Pengguna** | `POST /api/gerai/{gerai}/ulasan` · `PATCH /api/ulasan/{ulasan}` · `DELETE /api/ulasan/{ulasan}` | Bearer (`pengguna` / `pemilik_umkm`) | Tambah ulasan unik (1 per gerai), sunting ulasan sendiri, & hapus ulasan |
| **Kelola Toko** | `GET /api/pemilik/gerai` · `PATCH /api/pemilik/gerai/{gerai}` · `PATCH /api/pemilik/gerai/{gerai}/status` · `POST /api/pemilik/gerai/{gerai}/menus` · `PATCH/DELETE /api/pemilik/menus/{menu}` · `POST /api/pemilik/ulasan/{ulasan}/balasan` | Bearer (`pemilik_umkm`) | Kelola profil & foto gerai (`_method=PATCH`), status `BUKA/TUTUP`, CRUD menu, & kirim balasan resmi |
| **Kelola Pemilik** | `GET /api/admin/pemilik-umkm` · `POST /api/admin/pemilik-umkm` · `PATCH /api/admin/pemilik-umkm/{user}` · `DELETE /api/admin/pemilik-umkm/{user}` | Bearer (`admin`) | Manajemen akun pemilik UMKM (`nama_umkm`, `email`, `password`) secara atomik |

---

## 6. Hasil Pengujian dan Verifikasi Sistem

Pengujian dilakukan melalui dua lapisan verifikasi independen:

| Lapisan Pengujian | Perintah / Lingkungan | Cakupan Verifikasi | Hasil |
| :--- | :--- | :--- | :--- |
| **Otomatis (PHPUnit)** | `php artisan test` (MySQL `petarasa_web_test`) | 9 skenario (*Unit & Feature*): formula audit, katalog + *scroll pagination*, anti-eskalasi *role*, kode `200/201/401/403/404/409/422`, *upload* foto, CRUD menu/ulasan/admin | **9/9 Passed (96 assertions, 2,83s)** |
| **Antarmuka (*Browser E2E*)** | `http://127.0.0.1:8000` (`1280×800` & `375×812`) | Seluruh 5 alur peran (Publik, Detail, Pengguna, Pemilik UMKM, Admin), *scroll pagination*, Peta Leaflet, Cuaca Open-Meteo, validasi `422` per-kolom, *route guard* + *flash toast*, & modal konfirmasi kustom | **5/5 Alur Passed · 0 Console Errors** |

---

## 7. Kesimpulan

Berdasarkan tahapan perancangan, implementasi, dan pengujian empiris terhadap aplikasi **petaRasa Web**, dapat disimpulkan beberapa hal berikut:

a. Arsitektur basis data relasional 5 tabel pada MySQL 8.0 yang dipadukan dengan 25 *endpoint* Laravel 12 RESTful API, autentikasi Sanctum *Bearer Token*, *role middleware*, *Policy*, dan `FormRequest` telah memenuhi standar keamanan akses, validasi ketat, serta konsistensi respons *JSON* lintas kode status (`200`, `201`, `401`, `403`, `404`, `409`, `422`).
b. Integrasi antarmuka berbasis PHP Blade, Tailwind CSS v4 (*Neo-Brutalism*), dan JavaScript *Fetch API* berhasil menghadirkan pengalaman interaksi asinkron tanpa muat ulang halaman, lengkap dengan *scroll pagination* pada seluruh daftar data, lima *UI state* terkelola, serta integrasi API eksternal (OpenStreetMap/Nominatim & Open-Meteo) dengan mekanisme *fallback* yang tangguh.
c. Verifikasi otomatis PHPUnit (9/9 *test*, 96 *assertion*) dan pengujian *end-to-end browser* pada seluruh peran (`pengguna`, `pemilik_umkm`, `admin`) menunjukkan bahwa seluruh fungsionalitas utama berjalan akurat tanpa galat pada *browser console*, sehingga aplikasi siap digunakan maupun dikembangkan lebih lanjut.
