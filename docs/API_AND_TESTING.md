# Dokumentasi RESTful API dan Evaluasi Pengujian Sistem — petaRasa Web

Dokumen ini memaparkan kontrak antarmuka pemrograman aplikasi (*Application Programming Interface/API*) pada sistem **petaRasa Web** beserta bukti evaluasi pengujian fungsional otomatis (*automated testing*) dan pengujian antarmuka ujung-ke-ujung (*end-to-end browser verification*). Seluruh spesifikasi disusun sebagai pelengkap teknis bagi berkas [README.md](../README.md) dan koleksi Postman [postman_collection.json](./postman_collection.json).

---

## 1. Kontrak Standar API, Autentikasi, dan Pengendalian Lalu Lintas

**Base URL & Format Data.** Seluruh *endpoint* berada di bawah awalan `/api` (contoh lokal: `http://127.0.0.1:8000/api`) dengan kewajiban *header* `Accept: application/json`. Pengecualian (*exception*) yang muncul pada rute `/api/*` dipaksa dikembalikan dalam format *JSON* melalui konfigurasi `shouldRenderJsonWhen` pada `bootstrap/app.php`.

**Autentikasi & Otorisasi Berbasis Peran.** Endpoint terproteksi menggunakan *header* `Authorization: Bearer <token>` yang diterbitkan oleh **Laravel Sanctum**. Pemeriksaan hak akses diterapkan pada dua lapisan yang saling menguatkan:
1. **Lapisan Peran (*Role Middleware* `App\Http\Middleware\CheckRole`):** Membatasi rute berdasarkan peran (`pengguna`, `pemilik_umkm`, atau `admin`) dan mengembalikan kode status `403 Forbidden` apabila peran tidak sesuai.
2. **Lapisan Kepemilikan Sumber Daya (*Laravel Policy*):** `GeraiPolicy`, `MenuPolicy`, dan `UlasanPolicy` memastikan pemilik UMKM hanya dapat memodifikasi gerai/menu miliknya sendiri serta pengguna hanya dapat menyunting ulasan yang dibuatnya sendiri.

**Rate Limiting.** Pembatasan laju permintaan didefinisikan pada `App\Providers\AppServiceProvider`:
- `throttle:auth`: maksimum `15` permintaan per menit per alamat IP untuk mencegah serangan *brute-force* pada `/api/auth/login` dan `/api/auth/register`.
- `throttle:api`: maksimum `120` permintaan per menit per akun terautentikasi atau alamat IP untuk seluruh endpoint katalog dan transaksi CRUD.

**Kontrak Metadata *Scroll Pagination*.** Setiap daftar terpaginasi (`/api/gerai`, `/api/gerai/{gerai}/menus`, `/api/gerai/{gerai}/ulasan`, dan `/api/admin/pemilik-umkm`) mengembalikan struktur *JSON* yang konsisten dengan properti `has_more` dan `meta`:

```json
{
  "success": true,
  "data": [ "...item halaman aktif..." ],
  "has_more": true,
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 6,
    "total": 14,
    "from": 1,
    "to": 6
  }
}
```

---

## 2. Daftar Lengkap 23 Endpoint RESTful API

Tabel 1 merangkum seluruh 23 endpoint aktif yang terdaftar pada `routes/api.php`.

| No. | Metode | Endpoint | Akses & Role | Ringkasan Fungsional | Kode Status |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | `POST` | `/api/auth/register` | Publik (`throttle:auth`) | Registrasi akun baru (`role` dipaksa `'pengguna'` di server) | `201`, `422` |
| 2 | `POST` | `/api/auth/login` | Publik (`throttle:auth`) | Autentikasi email & kata sandi; menerbitkan *Bearer token* | `200`, `401`, `422` |
| 3 | `GET` | `/api/auth/me` | Bearer (`auth:sanctum`) | Mengambil profil pengguna aktif & ringkasan gerai (jika pemilik) | `200`, `401` |
| 4 | `POST` | `/api/auth/logout` | Bearer (`auth:sanctum`) | Mencabut (*revoke*) token aktif di basis data | `200`, `401` |
| 5 | `GET` | `/api/gerai` | Bearer (`auth:sanctum`) | Katalog gerai (`search`, `kategori`, `is_buka`, `sort`, `per_page`, `page`) | `200`, `401` |
| 6 | `GET` | `/api/gerai/peta` | Bearer (`auth:sanctum`) | Data koordinat `latitude`/`longitude` gerai untuk peta Leaflet | `200`, `401` |
| 7 | `GET` | `/api/gerai/{gerai}` | Bearer (`auth:sanctum`) | Detail profil gerai, rata-rata rating, skor ulasan, & agregasi | `200`, `401`, `404` |
| 8 | `GET` | `/api/gerai/{gerai}/menus` | Bearer (`auth:sanctum`) | Daftar menu gerai (`search`, `sort`, `per_page`, `page`) | `200`, `401`, `404` |
| 9 | `GET` | `/api/gerai/{gerai}/ulasan` | Bearer (`auth:sanctum`) | Daftar ulasan & balasan resmi (`rating`, `per_page`, `page`) | `200`, `401`, `404` |
| 10 | `POST` | `/api/gerai/{gerai}/ulasan` | Bearer (`pengguna`) | Menulis ulasan & rating 1–5 (dibatasi 1 ulasan per pengguna per gerai) | `201`, `401`, `403`, `409`, `422` |
| 11 | `PATCH` | `/api/ulasan/{ulasan}` | Bearer (`pengguna` pembuat) | Menyunting rating & teks ulasan milik sendiri | `200`, `401`, `403`, `404`, `422` |
| 12 | `DELETE` | `/api/ulasan/{ulasan}` | Bearer (`pengguna`/`pemilik_umkm`) | Menghapus ulasan (oleh pembuat atau pemilik gerai terkait) | `200`, `401`, `403`, `404` |
| 13 | `GET` | `/api/pemilik/gerai` | Bearer (`pemilik_umkm`) | Mengambil data gerai yang terikat pada akun pemilik login | `200`, `401`, `403`, `404` |
| 14 | `PATCH` | `/api/pemilik/gerai/{gerai}` | Bearer (`pemilik_umkm` pemilik) | Memperbarui profil, jam, koordinat, & foto (`POST` + `_method=PATCH`) | `200`, `401`, `403`, `422` |
| 15 | `PATCH` | `/api/pemilik/gerai/{gerai}/status` | Bearer (`pemilik_umkm` pemilik) | Mengubah status operasional `is_buka` (`true`/`false`) | `200`, `401`, `403`, `422` |
| 16 | `POST` | `/api/pemilik/gerai/{gerai}/menus` | Bearer (`pemilik_umkm` pemilik) | Menambahkan item menu baru pada gerai sendiri | `201`, `401`, `403`, `422` |
| 17 | `PATCH` | `/api/pemilik/menus/{menu}` | Bearer (`pemilik_umkm` pemilik) | Memperbarui nama, deskripsi, harga, & tanda favorit menu | `200`, `401`, `403`, `404`, `422` |
| 18 | `DELETE` | `/api/pemilik/menus/{menu}` | Bearer (`pemilik_umkm` pemilik) | Menghapus item menu milik sendiri | `200`, `401`, `403`, `404` |
| 19 | `POST` | `/api/pemilik/ulasan/{ulasan}/balasan` | Bearer (`pemilik_umkm` pemilik) | Mengirim balasan resmi gerai terhadap ulasan pelanggan | `201`, `401`, `403`, `422` |
| 20 | `GET` | `/api/admin/pemilik-umkm` | Bearer (`admin`) | Daftar akun pemilik UMKM (`search`, `per_page`, `page`) | `200`, `401`, `403` |
| 21 | `POST` | `/api/admin/pemilik-umkm` | Bearer (`admin`) | Membuat akun pemilik (`nama_umkm`, `email`, `password`) + gerai atomik | `201`, `401`, `403`, `422` |
| 22 | `PATCH` | `/api/admin/pemilik-umkm/{user}` | Bearer (`admin`) | Mengubah `nama_umkm`, `email`, & `password` (opsional) secara atomik | `200`, `401`, `403`, `404`, `422` |
| 23 | `DELETE` | `/api/admin/pemilik-umkm/{user}` | Bearer (`admin`) | Menghapus akun pemilik beserta gerai, foto, menu, & ulasan (*cascade*) | `200`, `401`, `403`, `404` |

### 2.1. Contoh Respons *Failure Path* Terstruktur

**Validasi Gagal (`422 Unprocessable Content`)** — digunakan oleh *frontend* untuk menyorot kolom bermasalah secara spesifik (*per-field inline error*):

```json
{
  "message": "Nama UMKM wajib diisi. (and 2 more errors)",
  "errors": {
    "nama_umkm": ["Nama UMKM wajib diisi."],
    "email": ["Email pemilik UMKM wajib diisi."],
    "password": ["Kata sandi wajib diisi."]
  }
}
```

**Duplikasi Ulasan (`409 Conflict`)** — dikembalikan apabila akun `pengguna` mencoba mengirim lebih dari satu ulasan pada gerai yang sama:

```json
{
  "success": false,
  "message": "Anda sudah memberikan ulasan pada gerai ini. Gunakan fitur Edit untuk memperbarui ulasan Anda."
}
```

**Akses Ditolak (`403 Forbidden`)** — dikembalikan oleh `CheckRole` atau `Policy` ketika peran atau kepemilikan tidak sah:

```json
{
  "success": false,
  "message": "Anda tidak memiliki izin akses untuk tindakan ini."
}
```

---

## 3. Hasil Pengujian Empiris Sistem

Evaluasi perangkat lunak dilakukan pada dua tingkat pengujian guna memverifikasi integritas *backend* serta stabilitas integrasi *frontend*.

### 3.1. Pengujian Otomatis *Unit & Feature Test* (PHPUnit)

Pengujian otomatis dijalankan melalui perintah `php artisan test` pada basis data MySQL 8.0 terisolasi (`petarasa_web_test`) menggunakan `RefreshDatabase`. Hasil lengkap ditampilkan pada Tabel 2.

| No. | Kelas Pengujian | Skenario Uji | Cakupan Status HTTP & Verifikasi | Hasil |
| :-: | :--- | :--- | :--- | :-: |
| 1 | `AssessmentServiceTest` | Formula pembobotan skor 4 pilar ($0{,}30H + 0{,}30K + 0{,}20P + 0{,}20O$) | Akurasi skor & batas 4 klasifikasi kelayakan | **PASS** |
| 2 | `ExampleTest` | Ketersediaan rute halaman Beranda (`/`) | HTTP `200` pada *Blade shell* | **PASS** |
| 3 | `PetaRasaApiTest` | Katalog terproteksi: penolakan `401` tanpa token, pencarian, filter kategori & buka, pengurutan (`az`, `za`, `rating_desc`, `rating_asc`), *scroll pagination* | `401`, `200`, `has_more`, `meta.total`, `/gerai/peta` | **PASS** |
| 4 | `PetaRasaApiTest` | Paginasi, pencarian, pengurutan harga menu, serta filter rating ulasan | `200`, `404` untuk ID tidak ditemukan | **PASS** |
| 5 | `PetaRasaApiTest` | Registrasi publik (anti-*privilege escalation*) dan pencabutan token *logout* | `201`, `role` tetap `pengguna`, `401` pasca-*logout* | **PASS** |
| 6 | `PetaRasaApiTest` | Penolakan kredensial keliru dan masukan kosong pada *login* | `401` kredensial salah, `422` validasi kolom | **PASS** |
| 7 | `PetaRasaApiTest` | CRUD ulasan oleh `pengguna` dan pencegahan ulasan ganda | `201`, `409` duplikasi, `200` edit & hapus | **PASS** |
| 8 | `PetaRasaApiTest` | Kelola Toko oleh `pemilik_umkm`: status, profil + *upload* foto, CRUD menu, balasan | `200`, `201`, `403` lintas-pemilik, `nama_usaha` tetap terkunci | **PASS** |
| 9 | `PetaRasaApiTest` | Kelola Pemilik UMKM oleh `admin` (3 kolom inti) & blokir non-admin | `201`, `200`, `401`, `403`, `404`, `422` | **PASS** |

**Ringkasan Metrik Otomatis:** `9 passed` dari `9` skenario (`107 assertions`, durasi total `2,25 detik`, tingkat keberhasilan `100%`).

### 3.2. Pengujian *End-to-End* Antarmuka *Browser*

Verifikasi langsung dijalankan pada `http://127.0.0.1:8000` mencakup *viewport desktop* (`1280×800`) dan *mobile* (`375×812`). Tabel 3 menyajikan rangkuman hasil verifikasi antarmuka.

| No. | Alur Pengujian | Skenario Terverifikasi | Galat Konsol | Hasil |
| :-: | :--- | :--- | :-: | :-: |
| 1 | **Gerbang Login & Beranda** | Akses `/` & `/gerai/1` tanpa token langsung diarahkan ke `/login`; pasca-masuk, *scroll pagination* (`6 → 12 → 14` gerai), *debounce search* (`Bakso`), filter kategori (`Semua`, `Makanan`, `Minuman`, `Makanan & Minuman`) & `Buka`, pengurutan (`A–Z`, `Z–A`, `Tertinggi`, `Terendah`), tombol *refresh*, pengalih `Toko`/`Map` Leaflet (14 *marker*), banner cuaca Open-Meteo, & tampilan *mobile* `375px` tanpa *horizontal overflow* | `0` | **PASS** |
| 2 | **Detail Gerai (`/gerai/1`)** | Profil hero ringkas, *mini-map* Leaflet dengan tombol pin Google Maps mengambang, *scroll pagination* Menu (`8 → 16`) + cari & urutkan termurah, *scroll pagination* Ulasan (`5 → 12`) + filter bintang, serta verifikasi ketiadaan fitur *follower* | `0` | **PASS** |
| 3 | **Peran Pengguna (`mahasiswa@petarasa.id`)** | Navigasi terbatas (`Beranda`), *route guard* `/kelola` & `/admin/pemilik` beserta *flash toast* penolakan akses, CRUD ulasan penuh pada `/gerai/2` tanpa *reload* dan menggunakan modal konfirmasi kustom | `0` | **PASS** |
| 4 | **Peran Pemilik UMKM (`kontainer@petarasa.id`)** | Navigasi `Kelola Toko`, *toggle* `BUKA/TUTUP`, modal Edit Toko (`nama_usaha` *read-only* + tombol *geocoding* Nominatim), *scroll pagination* & CRUD menu, modal ulasan (*scroll pagination* + kirim balasan + reset input), dan *redirect* aman saat *logout* | `0` | **PASS** |
| 5 | **Peran Admin (`admin@petarasa.id`)** | Navigasi `Kelola Pemilik UMKM`, *scroll pagination* (`8 → 14`), verifikasi modal tepat 3 kolom (`Nama UMKM`, `Email`, `Password`), pesan galat `422` per-kolom saat submit kosong, serta operasi Tambah, Edit (sandi opsional), dan Hapus | `0` | **PASS** |

---

## 4. Analisis Kelebihan dan Keterbatasan Teknis

**Kelebihan Arsitektur.** Sistem memiliki empat keunggulan utama: (1) pemisahan tegas antara *Blade shell* dan layanan RESTful API memungkinkan interoperabilitas tinggi untuk pengembangan klien lain di masa depan; (2) implementasi *scroll pagination* seragam pada empat entitas (gerai, menu, ulasan, pemilik UMKM) menjaga beban memori dan waktu muat awal tetap rendah; (3) integrasi API eksternal (OpenStreetMap/Nominatim dan Open-Meteo) dilengkapi *fallback* terstruktur sehingga gangguan jaringan eksternal tidak memutus fungsi inti aplikasi; dan (4) seluruh proses *rendering* teks dinamis melalui fungsi `escapeHTML()` untuk memitigasi celah *Cross-Site Scripting* (XSS).

**Keterbatasan Sistem.** Secara objektif terdapat dua keterbatasan yang dicatat untuk pengembangan lanjutan: (1) penggunaan *Personal Access Token* Sanctum memerlukan satu kueri pencarian indeks pada tabel `personal_access_tokens` di setiap permintaan terproteksi dibanding verifikasi kriptografis *stateless* JWT, meskipun memberi keuntungan pencabutan sesi instan (*instant revocation*) dan kompatibilitas penuh pada PHP 8.5 Laragon tanpa `ext-sodium`; (2) penyimpanan token pada `localStorage` sisi klien masih bergantung pada disiplin sanitasi DOM terhadap serangan XSS apabila suatu saat pustaka pihak ketiga eksternal ditambahkan tanpa audit keamanan.
