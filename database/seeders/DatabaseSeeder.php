<?php

namespace Database\Seeders;

use App\Models\BalasanUlasan;
use App\Models\MenuPopuler;
use App\Models\UlasanKuliner;
use App\Models\UmkmGerai;
use App\Models\User;
use App\Services\AssessmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $assessment = app(AssessmentService::class);
        $this->publishSeedPhotos();

        // 1. Akun Admin
        $admin = new User([
            'name' => 'Admin petaRasa',
            'email' => 'admin@petarasa.id',
            'password' => 'petarasa123',
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        // 2. Akun Pengguna (12 pengulas untuk mendemokan scroll pagination ulasan)
        $penggunaSeed = [
            ['name' => 'Ahmad Farhan', 'email' => 'mahasiswa@petarasa.id'],
            ['name' => 'Rina Kusuma', 'email' => 'rina@petarasa.id'],
            ['name' => 'Dimas Prasetyo', 'email' => 'dimas@petarasa.id'],
            ['name' => 'Nabila Azzahra', 'email' => 'nabila@petarasa.id'],
            ['name' => 'Fajar Ramadhan', 'email' => 'fajar@petarasa.id'],
            ['name' => 'Siti Rahmawati', 'email' => 'siti@petarasa.id'],
            ['name' => 'Bagas Mahendra', 'email' => 'bagas@petarasa.id'],
            ['name' => 'Citra Dewi', 'email' => 'citra@petarasa.id'],
            ['name' => 'Reza Aditya', 'email' => 'reza@petarasa.id'],
            ['name' => 'Putri Anggraini', 'email' => 'putri@petarasa.id'],
            ['name' => 'Ilham Nugroho', 'email' => 'ilham@petarasa.id'],
            ['name' => 'Dewi Kartika', 'email' => 'dewi@petarasa.id'],
        ];

        $penggunaList = [];
        foreach ($penggunaSeed as $p) {
            $user = new User([
                'name' => $p['name'],
                'email' => $p['email'],
                'password' => 'petarasa123',
            ]);
            $user->role = User::ROLE_PENGGUNA;
            $user->save();
            $penggunaList[] = $user;
        }

        // 3. 14 Pemilik UMKM & Gerai sekitar UMM / Malang Raya
        $geraiConfigs = [
            [
                'email' => 'kontainer@petarasa.id',
                'nama_usaha' => 'Kontainer Cafe UMM',
                'nama_pemilik' => 'Pengelola Kontainer Cafe UMM',
                'kategori' => 'Minuman & Kopi',
                'lokasi_kota' => 'Komplek UMM, Jl. Raya Tlogomas No.246, Malang',
                'latitude' => -7.9212000,
                'longitude' => 112.5993000,
                'tahun_berdiri' => 2019,
                'foto_path' => 'gerai/kontainer-cafe-umm.jpg',
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '22:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [94, 92, 90, 92],
                'rekomendasi' => 'Kafe ikonik di lingkungan kampus UMM. Standar kebersihan dan pengelolaan keuangan sangat prima, layak kemitraan permodalan.',
                'menus' => [
                    ['Kopi Susu Kontainer', 'Espresso blend, susu UHT, dan gula aren khas Malang.', 18000, true],
                    ['Matcha Latte Ice', 'Bubuk matcha Jepang diseduh susu segar dingin.', 22000, true],
                    ['Croissant Toast Keju', 'Croissant panggang isi keju cheddar leleh.', 16000, false],
                    ['Americano Dingin', 'Double shot espresso dengan air dingin dan es batu.', 15000, false],
                    ['Caramel Macchiato', 'Espresso, susu segar, sirup vanila, dan saus karamel.', 23000, true],
                    ['Cokelat Klasik Ice', 'Minuman cokelat pekat dingin, bisa pilih kurang manis.', 19000, false],
                    ['Lychee Tea', 'Es teh melati dengan sirup dan buah leci utuh.', 16000, false],
                    ['Kentang Goreng Balado', 'Kentang goreng potongan tipis tabur bumbu balado.', 15000, false],
                    ['Roti Bakar Cokelat Kacang', 'Roti tawar tebal bakar mentega isi meses dan kacang sangrai.', 17000, false],
                    ['Hazelnut Latte', 'Espresso arabika dengan susu creamy dan sirup hazelnut.', 22000, false],
                    ['Red Velvet Latte', 'Minuman red velvet lembut dengan topping cream cheese.', 21000, false],
                    ['Chicken Popcorn Barbeque', 'Potongan ayam krispi dengan saus barbeque smoky.', 20000, true],
                    ['Spaghetti Bolognese', 'Pasta al dente dengan saus daging sapi cincang tomat.', 24000, false],
                    ['Taro Milk Ice', 'Minuman talas manis dingin dengan susu full cream.', 18000, false],
                    ['Lemon Squash Mint', 'Soda segar dengan perasan jeruk nipis dan daun mint.', 15000, false],
                    ['Pisang Goreng Crispy Keju', 'Pisang kepok goreng krispi tabur susu kental dan keju.', 16000, false],
                ],
                'review_count' => 12,
                'include_primary_user' => true,
            ],
            [
                'email' => 'almeera@petarasa.id',
                'nama_usaha' => 'ALMEERA WARTEG',
                'nama_pemilik' => 'Ibu Almeera',
                'kategori' => 'Makanan Berat',
                'lokasi_kota' => 'Jl. Karyawiguna (Belakang Kampus UMM Gerbang 3), Malang',
                'latitude' => -7.9194000,
                'longitude' => 112.5968000,
                'tahun_berdiri' => 2020,
                'foto_path' => 'gerai/almeera-warteg.jpg',
                'is_buka' => true,
                'jam_buka' => '06:30',
                'jam_tutup' => '21:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [85, 88, 84, 87],
                'rekomendasi' => 'Perputaran omzet harian sangat tinggi berkat mahasiswa UMM. Disarankan melengkapi Sertifikat Laik Higiene Sanitasi (SLHS).',
                'menus' => [
                    ['Paket Nasi Ayam Lengkuas', 'Nasi putih, ayam goreng bumbu lengkuas, sambal terasi, dan lalapan.', 18000, true],
                    ['Cumi Basah Hitam Pedas', 'Tumis cumi tinta hitam dengan irisan cabai rawit dan daun jeruk.', 20000, true],
                    ['Orek Tempe & Telur Balado', 'Tempe orek kecap ditemani telur bulat bumbu balado.', 12000, false],
                    ['Nasi Tongkol Suwir Kemangi', 'Nasi putih dengan ikan tongkol suwir tumis pedas dan kemangi.', 15000, true],
                    ['Nasi Telur Dadar Krispi', 'Telur dadar tipis garing dengan nasi hangat dan sambal bawang.', 11000, false],
                    ['Sayur Sop Bakso', 'Kuah sop bening isi wortel, kentang, buncis, kol, dan bakso.', 10000, false],
                    ['Tumis Kangkung Terasi', 'Kangkung tumis bawang putih, cabai merah, dan terasi.', 8000, false],
                    ['Perkedel Kentang (2 pcs)', 'Perkedel kentang goreng lembut dengan irisan seledri.', 6000, false],
                    ['Es Teh Manis Jumbo', 'Teh seduh gelas besar dengan gula pasir asli.', 4000, false],
                    ['Ayam Bakar Madu', 'Ayam panggang olesan madu dan kecap manis disajikan hangat.', 19000, true],
                    ['Rendang Daging Sapi', 'Daging sapi empuk dimasak santan dan rempah Minang.', 23000, false],
                    ['Oseng Kikil Cabe Ijo', 'Kikil sapi lembut ditumis cabai hijau dan tomat segar.', 16000, false],
                    ['Sayur Lodeh Manisa', 'Kuah santan gurih dengan labu siam, tahu, dan tempe.', 8000, false],
                    ['Nasi Lele Goreng Kremes', 'Ikan lele goreng kering plus kremesan dan sambal tomat.', 15000, false],
                    ['Mendoan Hangat (3 pcs)', 'Tempe mendoan goreng setengah matang dengan cabai rawit.', 6000, false],
                    ['Es Jeruk Segar', 'Perasan jeruk manis segar dengan es batu.', 6000, false],
                ],
                'review_count' => 11,
                'include_primary_user' => false,
            ],
            [
                'email' => 'cakcull@petarasa.id',
                'nama_usaha' => 'BAKSO MALANG CAK CULL',
                'nama_pemilik' => 'Cak Cull',
                'kategori' => 'Makanan Berat',
                'lokasi_kota' => 'Jl. Sigura-Gura No.34, Lowokwaru, Malang',
                'latitude' => -7.9571000,
                'longitude' => 112.6085000,
                'tahun_berdiri' => 2017,
                'foto_path' => 'gerai/bakso-malang-cak-cull.jpg',
                'is_buka' => true,
                'jam_buka' => '10:00',
                'jam_tutup' => '21:30',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [95, 93, 92, 96],
                'rekomendasi' => 'Bakso legendaris kawasan kampus dengan cita rasa autentik konsisten. Siap ekspansi cabang baru dan pengajuan KUR Bank.',
                'menus' => [
                    ['Bakso Campur Spesial', 'Bakso halus, bakso urat, siomay basah, tahu bakso, dan kuah kaldu sapi.', 22000, true],
                    ['Bakso Tetelan Mercon', 'Bakso urat dengan tambahan tetelan daging sapi dan sambal rawit.', 28000, true],
                    ['Pangsit Goreng (3 pcs)', 'Kulit pangsit goreng isi adonan ayam giling renyah.', 10000, false],
                    ['Bakso Halus Polos', '5 butir bakso sapi halus dengan mi kuning, bihun, dan bawang goreng.', 16000, false],
                    ['Bakso Urat Jumbo', '1 bakso urat ukuran besar plus 2 bakso halus dan tahu putih.', 24000, true],
                    ['Bakso Keju Lumer', 'Bakso sapi isi potongan keju cheddar di bagian dalam.', 23000, false],
                    ['Siomay Kukus (3 pcs)', 'Siomay basah kukus isi daging ayam dan udang.', 9000, false],
                    ['Lontong Potong', 'Lontong daun pisang potong sebagai pendamping kuah bakso.', 4000, false],
                    ['Es Jeruk Peras', 'Perasan jeruk manis segar dengan sedikit gula dan es batu.', 7000, false],
                    ['Bakso Iga Sapi', 'Bakso halus disajikan dengan potongan iga sapi empuk.', 34000, true],
                    ['Mie Ayam Bakso', 'Mie ayam jamur gurih dengan tambahan 2 butir bakso halus.', 18000, false],
                    ['Bakso Telur Puyuh', 'Bakso sapi sedang berisi telur puyuh rebus.', 19000, false],
                    ['Tahu Walik Crispy', 'Tahu goreng terbalik isi adonan bakso ayam renyah.', 12000, false],
                    ['Gorengan Panjang (2 pcs)', 'Gorengan khas bakso Malang renyah cocok dicelup kuah.', 6000, false],
                    ['Es Teh Tarik', 'Teh susu kocok dingin dengan rasa creamy.', 9000, false],
                    ['Es Cao Gula Aren', 'Cincau hitam dingin dengan santan dan gula aren cair.', 8000, false],
                ],
                'review_count' => 11,
                'include_primary_user' => false,
            ],
            [
                'email' => 'kopisenja@petarasa.id',
                'nama_usaha' => 'Kopi Senja Tlogomas',
                'nama_pemilik' => 'Budi Santoso',
                'kategori' => 'Minuman & Kopi',
                'lokasi_kota' => 'Jl. Raya Tlogomas No.118, Lowokwaru, Malang',
                'latitude' => -7.9265000,
                'longitude' => 112.6024000,
                'tahun_berdiri' => 2021,
                'foto_path' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '09:00',
                'jam_tutup' => '23:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [84, 80, 88, 82],
                'rekomendasi' => 'Desain tempat menarik bagi mahasiswa. Optimalkan pencatatan HPP bahan baku mingguan.',
                'menus' => [
                    ['Es Kopi Senja', 'Kopi susu robusta Dampit dengan krimer dan gula aren.', 17000, true],
                    ['V60 Manual Brew Arjuno', 'Seduh manual biji arabika lereng Arjuno.', 22000, true],
                    ['Butterscotch Latte', 'Espresso dan susu dengan aroma karamel mentega.', 23000, false],
                    ['Cireng Bumbu Rujak', 'Cireng renyah disajikan dengan sambal rujak manis pedas.', 14000, false],
                    ['Toast Kaya Butter', 'Roti panggang selai srikaya dan mentega dingin.', 15000, false],
                    ['Peach Iced Tea', 'Teh dingin rasa buah persik menyegarkan.', 15000, false],
                ],
                'review_count' => 5,
                'include_primary_user' => false,
            ],
            [
                'email' => 'dapursengkaling@petarasa.id',
                'nama_usaha' => 'Dapur Katering Sengkaling',
                'nama_pemilik' => 'Ibu Ratna Sari',
                'kategori' => 'Katering',
                'lokasi_kota' => 'Jl. Raya Sengkaling No.45, Dau, Malang',
                'latitude' => -7.9168000,
                'longitude' => 112.5875000,
                'tahun_berdiri' => 2018,
                'foto_path' => 'https://images.unsplash.com/photo-1555244162-803834f70033?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '07:00',
                'jam_tutup' => '18:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [90, 86, 78, 88],
                'rekomendasi' => 'Dapur produksi bersih dan cocok untuk pesanan seminar kampus. Tingkatkan katalog promosi digital.',
                'menus' => [
                    ['Nasi Kotak Ayam Kremes', 'Nasi putih, ayam kremes, urap sayur, sambal, dan kerupuk.', 25000, true],
                    ['Nasi Tumpeng Mini', 'Nasi kuning lengkap dengan lauk ayam, perkedel, dan kering tempe.', 32000, true],
                    ['Paket Bento Mahasiswa', 'Nasi, chicken katsu, salad kol, dan saus mayo.', 19000, false],
                    ['Nasi Kotak Empal Gepuk', 'Nasi putih, daging empal empuk, sayur tumis, dan buah.', 34000, false],
                    ['Snack Box Seminar (3 Kue)', 'Lemper ayam, risoles mayo, puding buah, dan air mineral.', 14000, false],
                    ['Paket Katering Harian (5 Hari)', 'Langganan makan siang bergizi diantar ke kos/kampus.', 95000, false],
                ],
                'review_count' => 4,
                'include_primary_user' => false,
            ],
            [
                'email' => 'rotidau@petarasa.id',
                'nama_usaha' => 'Bakery & Pastry Dau',
                'nama_pemilik' => 'Chef Hendra Wijaya',
                'kategori' => 'Bakery & Pastry',
                'lokasi_kota' => 'Jl. Raya Mulyoagung No.82, Dau, Malang',
                'latitude' => -7.9182000,
                'longitude' => 112.5920000,
                'tahun_berdiri' => 2022,
                'foto_path' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '07:00',
                'jam_tutup' => '20:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [91, 85, 89, 86],
                'rekomendasi' => 'Kualitas adonan dan kemasan sudah sangat baik. Layak diperluas ke reseller kafe sekitar kampus.',
                'menus' => [
                    ['Butter Croissant', 'Pastry berlapis renyah menggunakan mentega premium.', 16000, true],
                    ['Pain au Chocolat', 'Croissant isi batang cokelat hitam lumer.', 18000, true],
                    ['Cinnamon Roll Cream Cheese', 'Roti gulung kayu manis dengan glasir keju lembut.', 19000, false],
                    ['Roti Sobek Cokelat Keju', 'Roti lembut isi cokelat dan keju parut cocok untuk berbagi.', 26000, false],
                    ['Banana Bread Walnut', 'Kue pisang panggang hangat dengan taburan kacang kenari.', 15000, false],
                    ['Danish Blueberry', 'Pastry renyah dengan vla vanila dan selai blueberry.', 17000, false],
                ],
                'review_count' => 4,
                'include_primary_user' => false,
            ],
            [
                'email' => 'keripikapel@petarasa.id',
                'nama_usaha' => 'Keripik Apel & Snack Malang Jaya',
                'nama_pemilik' => 'Pak Slamet Riyadi',
                'kategori' => 'Snack & Oleh-oleh',
                'lokasi_kota' => 'Jl. Raya Tlogomas No.54, Malang',
                'latitude' => -7.9289000,
                'longitude' => 112.6041000,
                'tahun_berdiri' => 2016,
                'foto_path' => 'https://images.unsplash.com/photo-1599490659213-e2b9527bd087?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '21:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [88, 84, 82, 85],
                'rekomendasi' => 'Produk oleh-oleh khas Malang dengan izin P-IRT lengkap. Perkuat pemasaran paket hampers wisuda.',
                'menus' => [
                    ['Keripik Apel Manalagi 150g', 'Keripik buah apel Batu digoreng vakum tanpa pemanis buatan.', 22000, true],
                    ['Keripik Tempe Sanan Original', 'Keripik tempe tipis renyah bumbu daun jeruk.', 16000, true],
                    ['Keripik Nangka Madu 100g', 'Keripik nangka matang renyah dan harum alami.', 24000, false],
                    ['Stik Talas Balado', 'Stik talas renyah bumbu balado pedas manis.', 14000, false],
                    ['Pia Mangkok Kacang Hijau (6 pcs)', 'Pia khas Malang kulit berlapis isi kacang hijau lembut.', 28000, false],
                    ['Kacang Telur Oven 200g', 'Kacang tanah panggang balut tepung gurih renyah.', 15000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'dimsumfrozen@petarasa.id',
                'nama_usaha' => 'Dimsum Frozen Landungsari',
                'nama_pemilik' => 'Nadia Putri',
                'kategori' => 'Frozen Food',
                'lokasi_kota' => 'Jl. Tirto Utomo No.12, Landungsari, Malang',
                'latitude' => -7.9234000,
                'longitude' => 112.5944000,
                'tahun_berdiri' => 2022,
                'foto_path' => 'https://images.unsplash.com/photo-1563245372-f21724e3856d?w=600&q=80',
                'is_buka' => false,
                'jam_buka' => '09:00',
                'jam_tutup' => '19:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [86, 82, 85, 80],
                'rekomendasi' => 'Rantai dingin freezer terjaga dengan baik. Tambahkan label tanggal produksi dan kedaluwarsa lebih besar.',
                'menus' => [
                    ['Dimsum Ayam Udang (Isi 12)', 'Dimsum beku daging ayam dan udang plus saus mentai/chili oil.', 32000, true],
                    ['Gyoza Ayam Panggang (Isi 10)', 'Gyoza siap pan-sear dengan saus wijen gurih.', 28000, true],
                    ['Nugget Ayam Sayur 250g', 'Nugget homemade tanpa pengawet isi wortel dan brokoli.', 26000, false],
                    ['Risoles Ragout Mayo (Isi 6)', 'Risoles beku isi smoked beef, telur, dan saus mayo.', 24000, false],
                    ['Bakso Aci Instan Komplit', 'Paket bakso aci beku plus cuanki, pilus, dan bumbu pedas.', 18000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'lalapancakudi@petarasa.id',
                'nama_usaha' => 'Warung Lalapan Cak Udi',
                'nama_pemilik' => 'Cak Udi',
                'kategori' => 'Makanan Berat',
                'lokasi_kota' => 'Jl. Tirto Utomo Gang IV, Landungsari, Malang',
                'latitude' => -7.9242000,
                'longitude' => 112.5961000,
                'tahun_berdiri' => 2018,
                'foto_path' => 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '16:00',
                'jam_tutup' => '23:30',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [76, 78, 72, 75],
                'rekomendasi' => 'Favorit mahasiswa malam hari. Perbaiki sistem pembuangan minyak goreng bekas dan pencatatan kas harian.',
                'menus' => [
                    ['Nasi Ayam Goreng Sambal Terasi', 'Ayam goreng bumbu kuning, nasi uduk/putih, dan sambal ulek.', 16000, true],
                    ['Nasi Bebek Goreng Laos', 'Bebek goreng empuk dengan serundeng lengkuas gurih.', 26000, true],
                    ['Nasi Mujaer Penyet', 'Ikan mujair goreng kering penyet sambal tomat segar.', 17000, false],
                    ['Tempe & Tahu Penyet', 'Paket ekonomis tahu tempe goreng, terong, dan sambal.', 10000, false],
                    ['Cah Jamur Tiram Pedas', 'Tumis jamur tiram segar bumbu bawang pedas.', 11000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'tehpocidinoyo@petarasa.id',
                'nama_usaha' => 'Kedai Teh & Boba Dinoyo',
                'nama_pemilik' => 'Ayu Lestari',
                'kategori' => 'Minuman & Kopi',
                'lokasi_kota' => 'Jl. MT Haryono No.167, Dinoyo, Malang',
                'latitude' => -7.9395000,
                'longitude' => 112.6089000,
                'tahun_berdiri' => 2023,
                'foto_path' => 'https://images.unsplash.com/photo-1558857563-b371033873b8?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '10:00',
                'jam_tutup' => '21:30',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [80, 74, 86, 78],
                'rekomendasi' => 'Promosi media sosial sangat aktif. Disarankan membuat SOP takaran gula dan higienitas penyimpanan boba.',
                'menus' => [
                    ['Brown Sugar Boba Fresh Milk', 'Susu segar dengan mutiara boba dimasak gula aren.', 18000, true],
                    ['Thai Tea Original', 'Teh Thailand autentik dengan susu evaporasi kental.', 14000, true],
                    ['Green Tea Latte', 'Teh hijau Thailand dingin creamy dan harum.', 15000, false],
                    ['Mango Yakult Splash', 'Sirup mangga segar dipadu Yakult dingin.', 16000, false],
                    ['Jasmine Tea Jumbo', 'Teh melati seduh segar ukuran 700ml.', 8000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
            [
                'email' => 'martabaksumbersari@petarasa.id',
                'nama_usaha' => 'Terang Bulan & Martabak Sumbersari',
                'nama_pemilik' => 'Mas Arifin',
                'kategori' => 'Snack & Oleh-oleh',
                'lokasi_kota' => 'Jl. Bendungan Sutami No.62, Sumbersari, Malang',
                'latitude' => -7.9585000,
                'longitude' => 112.6134000,
                'tahun_berdiri' => 2019,
                'foto_path' => 'https://images.unsplash.com/photo-1565299585323-38d6b0865b47?w=600&q=80',
                'is_buka' => false,
                'jam_buka' => '17:00',
                'jam_tutup' => '23:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [78, 80, 76, 79],
                'rekomendasi' => 'Porsi melimpah dan harga terjangkau. Perbarui kemasan kotak food-grade agar panas lebih tahan lama.',
                'menus' => [
                    ['Terang Bulan Cokelat Keju Susu', 'Adonan lembut bersarang topping meses, keju, dan susu.', 28000, true],
                    ['Martabak Telur Bebek Spesial', 'Kulit renyah isi 3 telur bebek, daging sapi cincang, dan daun bawang.', 34000, true],
                    ['Terang Bulan Red Velvet Oreo', 'Adonan red velvet dengan cream cheese dan remahan Oreo.', 32000, false],
                    ['Terang Bulan Mini Pandan', 'Ukuran personal rasa pandan dengan topping keju.', 15000, false],
                    ['Martabak Telur Ayam Biasa', 'Isi 2 telur ayam dan daging ayam bumbu kari.', 24000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
            [
                'email' => 'sotolamongandau@petarasa.id',
                'nama_usaha' => 'Soto Lamongan Cak Har',
                'nama_pemilik' => 'Cak Har',
                'kategori' => 'Makanan Berat',
                'lokasi_kota' => 'Jl. Raya Tlogomas No.192, Malang',
                'latitude' => -7.9228000,
                'longitude' => 112.6009000,
                'tahun_berdiri' => 2015,
                'foto_path' => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '06:00',
                'jam_tutup' => '20:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => false,
                'skor' => [82, 79, 68, 84],
                'rekomendasi' => 'Rasa kuah soto koya sangat konsisten. Sangat disarankan segera mengaktifkan pembayaran QRIS.',
                'menus' => [
                    ['Soto Ayam Kampung + Koya', 'Kuah kuning gurih, suwiran ayam kampung, soun, kol, dan koya melimpah.', 17000, true],
                    ['Soto Ayam Ceker', 'Soto ayam dengan tambahan 3 ceker empuk.', 19000, true],
                    ['Soto Daging Sapi', 'Soto kuah bening gurih dengan potongan daging sapi empuk.', 22000, false],
                    ['Sate Telur Puyuh', 'Sate bacem telur puyuh manis gurih.', 5000, false],
                    ['Teh Hangat Manis', 'Teh panas seduh cocok untuk sarapan pagi.', 4000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'donatkampus@petarasa.id',
                'nama_usaha' => 'Donat Kentang Kampus',
                'nama_pemilik' => 'Mbak Vina',
                'kategori' => 'Bakery & Pastry',
                'lokasi_kota' => 'Jl. Raya Jetis No.19, Dau, Malang',
                'latitude' => -7.9151000,
                'longitude' => 112.5902000,
                'tahun_berdiri' => 2023,
                'foto_path' => 'https://images.unsplash.com/photo-1551024601-bec78aea704b?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '19:30',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [87, 81, 84, 82],
                'rekomendasi' => 'Tekstur donat sangat lembut dan bersih. Pertimbangkan sistem pre-order box untuk acara organisasi.',
                'menus' => [
                    ['Donat Kentang Gula Halus', 'Donat kentang empuk klasik tabur gula donat dingin.', 5000, true],
                    ['Box Donat Mix 6 pcs', 'Pilihan 6 rasa glaze cokelat, tiramisu, matcha, dan keju.', 32000, true],
                    ['Bomboloni Custard Vanila', 'Donat isi krim vanila lembut tanpa lubang.', 9000, false],
                    ['Bomboloni Cokelat Lumer', 'Donat isi cokelat ganache pekat.', 9000, false],
                    ['Donat Abon Sapi Pedas', 'Donat gurih olesan mayo dan abon sapi.', 8000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
            [
                'email' => 'bebekfrozen@petarasa.id',
                'nama_usaha' => 'Ungkep & Bebek Frozen Bu Endang',
                'nama_pemilik' => 'Ibu Endang',
                'kategori' => 'Frozen Food',
                'lokasi_kota' => 'Perum Permata Hijau Blok C4, Tlogomas, Malang',
                'latitude' => -7.9250000,
                'longitude' => 112.6056000,
                'tahun_berdiri' => 2020,
                'foto_path' => 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?w=600&q=80',
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '17:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [89, 86, 75, 84],
                'rekomendasi' => 'Kemasan vakum sangat rapi dan higienis. Optimalkan foto produk untuk meningkatkan konversi online.',
                'menus' => [
                    ['Bebek Ungkep Vacum (1 Ekor)', 'Bebek bumbu rempah Madura siap goreng plus sambal hitam.', 68000, true],
                    ['Ayam Kampung Ungkep (1/2 Ekor)', 'Ayam kampung empuk bumbu kuning siap goreng.', 45000, true],
                    ['Paru Sapi Ungkep 250g', 'Paru sapi tipis bumbu ketumbar siap goreng kering.', 38000, false],
                    ['Sambal Bawang Botol 150g', 'Sambal bawang rumahan pedas mantap kemasan segel.', 18000, false],
                    ['Tahu & Tempe Bacem Frozen', 'Isi 10 potong tahu tempe bacem manis gurih.', 16000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
        ];

        $sampleReviewTexts = [
            [5, 'Tempatnya sangat nyaman buat nugas bareng teman kuliah. Rasanya mantap dan harganya ramah mahasiswa!'],
            [5, 'Pelayanannya cepat, tempatnya bersih, dan pembayaran pakai QRIS sangat praktis.'],
            [4, 'Porsinya pas dan bumbunya konsisten. Kadang ramai saat jam makan siang, jadi lebih enak datang agak awal.'],
            [5, 'Langganan sejak semester awal di UMM! Menu favoritnya selalu segar dan tidak pernah mengecewakan.'],
            [4, 'Harga sangat bersahabat untuk kantong anak kos. Kualitas sajian tetap terjaga rapi.'],
            [5, 'Rekomendasi terbaik di sekitar kampus! Karyawannya ramah dan penyajian cepat.'],
            [4, 'Menu variatif dan rasanya enak, cocok buat makan bareng teman sekelas habis praktikum.'],
            [5, 'Sudah beberapa kali pesan di sini, rasanya stabil dan kemasannya selalu bersih.'],
            [3, 'Rasa makanannya enak, hanya saja area parkir motor agak padat kalau sore hari.'],
            [5, 'Bumbu rempahnya terasa banget dan porsinya mengenyangkan. Pasti balik lagi!'],
            [4, 'Kualitas bagus untuk harga segini. Jam bukanya jelas jadi gampang cek sebelum berangkat.'],
            [5, 'Salah satu UMKM kuliner paling rapi di area Tlogomas. Sukses terus untuk pemiliknya!'],
        ];

        foreach ($geraiConfigs as $gIndex => $cfg) {
            $owner = new User([
                'name' => $cfg['nama_usaha'],
                'email' => $cfg['email'],
                'password' => 'petarasa123',
            ]);
            $owner->role = User::ROLE_PEMILIK_UMKM;
            $owner->save();

            [$h, $k, $p, $o] = $cfg['skor'];
            $skorTotal = $assessment->hitungSkorTotal($h, $k, $p, $o);
            $statusKelayakan = $assessment->tentukanStatusKelayakan($skorTotal);

            $gerai = new UmkmGerai([
                'nama_pemilik' => $cfg['nama_pemilik'],
                'kategori' => $cfg['kategori'],
                'lokasi_kota' => $cfg['lokasi_kota'],
                'latitude' => $cfg['latitude'],
                'longitude' => $cfg['longitude'],
                'tahun_berdiri' => $cfg['tahun_berdiri'],
                'foto_path' => $cfg['foto_path'],
                'is_buka' => $cfg['is_buka'],
                'jam_buka' => $cfg['jam_buka'],
                'jam_tutup' => $cfg['jam_tutup'],
                'sertifikat_halal' => $cfg['halal'],
                'izin_pirt_bpom' => $cfg['pirt'],
                'terdaftar_online_food' => $cfg['online'],
                'adopsi_qris' => $cfg['qris'],
            ]);
            $gerai->user_id = $owner->id;
            $gerai->nama_usaha = $cfg['nama_usaha'];
            $gerai->skor_higiene = $h;
            $gerai->skor_keuangan = $k;
            $gerai->skor_pemasaran = $p;
            $gerai->skor_operasional = $o;
            $gerai->skor_total = $skorTotal;
            $gerai->status_kelayakan = $statusKelayakan;
            $gerai->rekomendasi_asesor = $cfg['rekomendasi'];
            $gerai->save();

            foreach ($cfg['menus'] as $menuData) {
                MenuPopuler::create([
                    'gerai_id' => $gerai->id,
                    'nama' => $menuData[0],
                    'deskripsi' => $menuData[1],
                    'harga' => $menuData[2],
                    'is_favorit' => $menuData[3],
                ]);
            }

            // Buat ulasan unik per gerai
            $startOffset = $cfg['include_primary_user'] ? 0 : 1;
            $maxReviewers = count($penggunaList) - $startOffset;
            $totalToCreate = min($cfg['review_count'], $maxReviewers);

            for ($i = 0; $i < $totalToCreate; $i++) {
                $reviewer = $penggunaList[$startOffset + $i];
                $sample = $sampleReviewTexts[($gIndex + $i) % count($sampleReviewTexts)];

                $ulasan = UlasanKuliner::create([
                    'gerai_id' => $gerai->id,
                    'user_id' => $reviewer->id,
                    'rating_bintang' => $sample[0],
                    'isi_ulasan' => $sample[1],
                ]);

                // Beri balasan resmi pemilik pada 2 ulasan pertama tiap gerai
                if ($i < 2) {
                    BalasanUlasan::create([
                        'ulasan_id' => $ulasan->id,
                        'user_id' => $owner->id,
                        'teks_pesan' => "Terima kasih banyak kak {$reviewer->name} atas ulasan dan dukungannya untuk {$gerai->nama_usaha}! Ditunggu kedatangannya kembali.",
                    ]);
                }
            }
        }
    }

    private function publishSeedPhotos(): void
    {
        $assetsDir = database_path('seeders/assets');
        $files = [
            'kontainer-cafe-umm.jpg',
            'almeera-warteg.jpg',
            'bakso-malang-cak-cull.jpg',
        ];

        foreach ($files as $file) {
            $source = $assetsDir.DIRECTORY_SEPARATOR.$file;
            if (File::exists($source)) {
                Storage::disk('public')->put('gerai/'.$file, File::get($source));
            }
        }
    }
}
