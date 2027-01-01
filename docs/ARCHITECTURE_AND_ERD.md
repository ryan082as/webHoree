# Perancangan Arsitektur, ERD, dan Spesifikasi Endpoint API — petaRasa Web

## 1. Latar Belakang & Pernyataan Masalah

Perkembangan ekosistem kuliner Usaha Mikro, Kecil, dan Menengah (UMKM) di sekitar Kampus Universitas Muhammadiyah Malang (UMM) dan Malang Raya membutuhkan sarana informasi digital yang terstruktur, cepat diakses, dan dapat dipertanggungjawabkan. Pada praktiknya, calon konsumen kerap mengalami kesulitan memperoleh informasi status operasional (*buka/tutup*), daftar menu terkini beserta harga, serta ulasan terpercaya yang disertai tanggapan resmi dari pemilik gerai. Di sisi lain, pemilik usaha kuliner memerlukan kanal pengelolaan katalog menu dan interaksi pelanggan yang ringkas tanpa ketergantungan pada aplikasi *native* semata.

Oleh karena itu, dirancang aplikasi web **petaRasa** (*"Petunjuk Pasti Kuliner Pilihan"*) menggunakan arsitektur **Laravel 12 RESTful API** sebagai penyedia layanan data *JSON* sekaligus *server-side shell* berbasis **PHP Blade** yang dijalankan pada lingkungan **Laragon**, serta berinteraksi secara asinkron dengan antarmuka klien melalui **JavaScript modern (*Fetch API*)**.

### 1.1. Arsitektur Peran Pengguna (*Role-Based Views*)

Sistem memisahkan hak akses dan tampilan antarmuka ke dalam tiga peran yang tegas:

a. **Pengguna (`pengguna`) dan Pengunjung Publik**
   - Mengakses **Beranda** untuk menjelajahi katalog gerai UMKM secara publik (*read-only*) dilengkapi pencarian asinkron (*debounce*), filter kategori, filter status *Sedang Buka*, pengurutan (*A–Z, Z–A, Rating Tertinggi*), *scroll pagination*, peta lokasi interaktif (*OpenStreetMap/Leaflet*), dan informasi cuaca Malang (*Open-Meteo*).
   - Mengakses **Detail Gerai** untuk melihat profil usaha, peta lokasi mini, daftar menu terpaginasi (*scroll pagination*), rapor kelayakan 4 pilar, serta membaca ulasan beserta balasan resmi pemilik. Pengguna terautentikasi dapat menambah, mengubah, dan menghapus ulasan miliknya sendiri.

b. **Pemilik UMKM (`pemilik_umkm`)**
   - Mengakses **Beranda** dan **Detail Gerai** sebagaimana pengguna umum.
   - Mengakses panel **Kelola Toko** untuk mengubah status operasional (`BUKA`/`TUTUP`), memperbarui profil usaha, jam operasional, koordinat lokasi, dan foto gerai (*multipart `FormData`* dengan *method spoofing* `_method=PATCH`), melakukan operasi CRUD penuh pada daftar menu gerainya, serta membalas maupun memoderasi ulasan yang masuk pada gerainya.

c. **Admin (`admin`)**
   - Mengakses **Beranda** dan **Detail Gerai**.
   - Mengakses panel **Kelola Pemilik UMKM** untuk melakukan operasi CRUD asinkron terhadap akun pemilik UMKM dengan tiga parameter inti: **Nama UMKM (`nama_umkm`)**, **Email (`email`)**, dan **Kata Sandi (`password`)**.

### 1.2. Prinsip Perancangan Antarmuka & *User Experience* (UX)

Perancangan antarmuka menerapkan *style guideline* **Neo-Brutalism** petaRasa (latar `#E4E6E8`, kartu `#F4F4F4`, garis tepi tegas `2px #111111` dengan *hard offset shadow*, serta warna aksen mint `#52B79B`) dengan memperhatikan prinsip *clarity* (kejelasan hierarki informasi), *microcopy* yang informatif, serta pengelolaan lima *UI state* wajib: *skeleton loading*, *empty state* dengan aksi pemulihan, *error state* dengan tombol *Coba Lagi*, pesan error validasi `422` pada setiap kolom masukan, serta *toast* dan *modal* konfirmasi kustom tanpa `alert()` bawaan *browser*.

---

## 2. Arsitektur Data & *Entity Relationship Diagram* (ERD)

**Relational Schema.** Basis data MySQL 8.0 terdiri atas lima tabel ternormalisasi (`users`, `umkm_gerai`, `menu_populer`, `ulasan_kuliner`, dan `balasan_ulasan`) ditambah tabel sistem `personal_access_tokens` milik Laravel Sanctum. Seluruh relasi antar-tabel menggunakan *foreign key* dengan kebijakan *cascade delete* agar konsistensi referensial terjaga.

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

**Weighted Assessment Model.** Skor total kelayakan bisnis gerai kuliner dihitung melalui `App\Services\AssessmentService` menggunakan pembobotan empat pilar:

$$S_{\text{total}} = \text{round}(0.30 H + 0.30 K + 0.20 P + 0.20 O)$$

dengan $H$ adalah skor higiene sanitasi, $K$ skor keuangan & HPP, $P$ skor pemasaran digital, dan $O$ skor operasional dapur ($0 \le H, K, P, O \le 100$). Klasifikasi status ditetapkan menjadi: *Sangat Layak* ($\ge 85$), *Cukup Layak* ($70\text{--}84$), *Perlu Pembinaan* ($55\text{--}69$), dan *Risiko Tinggi* ($< 55$).

**Authentication & Trade-off Analysis.** Autentikasi API menerapkan **Laravel Sanctum (*Bearer Personal Access Token*)** yang terpasang langsung bersama `php artisan install:api`. Kelebihan pendekatan ini adalah: (1) berjalan langsung di lingkungan PHP 8.5 Laragon tanpa ketergantungan ekstensi `ext-sodium`; (2) token disimpan dalam bentuk *hash* SHA-256 di `personal_access_tokens` dan dapat langsung dicabut (*revoked*) seketika saat *logout*. Keterbatasannya adalah: (1) setiap permintaan terproteksi memerlukan satu pencarian indeks pada tabel token dibanding validasi *stateless* JWT; (2) penyimpanan token di `localStorage` sisi klien menuntut disiplin pencegahan XSS melalui sanitasi `escapeHTML()` di seluruh proses *rendering* DOM.

---

## 3. Spesifikasi Endpoint RESTful API (`/api/...`)

| Metode | Endpoint | Autentikasi & Role | Deskripsi Fungsional | Status HTTP |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Publik | Registrasi akun baru (`role` ditetapkan otomatis `'pengguna'`) | `201`, `422` |
| `POST` | `/api/auth/login` | Publik | Autentikasi email & kata sandi; mengembalikan *Bearer token* dan data user | `200`, `401`, `422` |
| `GET` | `/api/auth/me` | Bearer (`auth:sanctum`) | Mengambil profil pengguna aktif beserta ringkasan gerai (jika pemilik) | `200`, `401` |
| `POST` | `/api/auth/logout` | Bearer (`auth:sanctum`) | Menghapus token akses aktif di server | `200`, `401` |
| `GET` | `/api/gerai` | Publik | Katalog gerai (*search, kategori, is_buka, sort, scroll pagination*) | `200` |
| `GET` | `/api/gerai/peta` | Publik | Daftar koordinat seluruh gerai untuk penanda peta Leaflet | `200` |
| `GET` | `/api/gerai/{gerai}` | Publik | Detail gerai beserta `rating_rata_rata`, jumlah menu, dan jumlah ulasan | `200`, `404` |
| `GET` | `/api/gerai/{gerai}/menus` | Publik | Daftar menu terpaginasi (*search, sort harga, scroll pagination*) | `200`, `404` |
| `GET` | `/api/gerai/{gerai}/ulasan` | Publik | Daftar ulasan terpaginasi (*filter rating, scroll pagination*, *eager load* balasan) | `200`, `404` |
| `GET` | `/api/regulasi` | Publik | Daftar dokumen panduan regulasi dan SOP UMKM kuliner | `200` |
| `GET` | `/api/regulasi/{slug}` | Publik | Detail dokumen SOP (`halal`, `pirt`, `higiene`) | `200`, `404` |
| `POST` | `/api/gerai/{gerai}/ulasan` | Bearer (`pengguna`) | Menambahkan ulasan & rating 1–5 (1 ulasan per pengguna per gerai) | `201`, `403`, `409`, `422` |
| `PATCH` | `/api/ulasan/{ulasan}` | Bearer (Pembuat ulasan) | Mengubah rating/isi ulasan milik sendiri | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/ulasan/{ulasan}` | Bearer (Pembuat / Pemilik gerai) | Menghapus ulasan beserta seluruh balasannya (*cascade*) | `200`, `403`, `404` |
| `GET` | `/api/pemilik/gerai` | Bearer (`role:pemilik_umkm`) | Mengambil profil gerai milik akun pemilik yang login | `200`, `403`, `404` |
| `PATCH` | `/api/pemilik/gerai/{gerai}` | Bearer (`pemilik_umkm` pemilik) | Memperbarui profil, jam, koordinat, & upload foto (`FormData` + `_method=PATCH`) | `200`, `403`, `422` |
| `PATCH` | `/api/pemilik/gerai/{gerai}/status` | Bearer (`pemilik_umkm` pemilik) | Mengubah status operasional `is_buka` (`BUKA`/`TUTUP`) | `200`, `403`, `422` |
| `POST` | `/api/pemilik/gerai/{gerai}/menus` | Bearer (`pemilik_umkm` pemilik) | Menambahkan menu baru pada gerai sendiri | `201`, `403`, `422` |
| `PATCH` | `/api/pemilik/menus/{menu}` | Bearer (`pemilik_umkm` pemilik) | Memperbarui data menu milik sendiri | `200`, `403`, `422` |
| `DELETE` | `/api/pemilik/menus/{menu}` | Bearer (`pemilik_umkm` pemilik) | Menghapus menu milik sendiri | `200`, `403`, `404` |
| `POST` | `/api/pemilik/ulasan/{ulasan}/balasan` | Bearer (`pemilik_umkm` gerai terkait) | Mengirim balasan resmi gerai terhadap ulasan pelanggan | `201`, `403`, `422` |
| `GET` | `/api/admin/pemilik-umkm` | Bearer (`role:admin`) | Daftar pemilik UMKM terpaginasi (*search, scroll pagination*) | `200`, `403` |
| `POST` | `/api/admin/pemilik-umkm` | Bearer (`role:admin`) | Membuat akun pemilik UMKM (`nama_umkm`, `email`, `password`) + gerai otomatis | `201`, `403`, `422` |
| `PATCH` | `/api/admin/pemilik-umkm/{user}` | Bearer (`role:admin`) | Memperbarui `nama_umkm`, `email`, dan `password` (opsional) secara atomik | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/admin/pemilik-umkm/{user}` | Bearer (`role:admin`) | Menghapus akun pemilik UMKM beserta gerai, foto, menu, dan ulasannya | `200`, `403`, `404` |

### Integrasi API Publik Eksternal & Mekanisme *Fallback*

1. **OpenStreetMap + Nominatim + Leaflet:** Digunakan untuk memetakan koordinat gerai sekitar Kampus UMM serta pencarian koordinat otomatis dari alamat pada modal *Edit Toko*. Jika koneksi gagal atau melebihi batas waktu (*timeout*), antarmuka otomatis beralih ke tampilan *fallback* berupa kartu alamat teks dan tautan langsung Google Maps tanpa menimbulkan galat pada *browser console*.
2. **Open-Meteo Weather API:** Digunakan untuk menampilkan kondisi cuaca Malang secara *real-time* beserta pintasan rekomendasi kategori kuliner. Jika permintaan gagal, sistem menampilkan penanda informasi statis secara halus.
