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
                'kategori' => 'Makanan & Minuman',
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
                'kategori' => 'Makanan & Minuman',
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
                'kategori' => 'Makanan & Minuman',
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
                'email' => 'assalamualaikum@petarasa.id',
                'nama_usaha' => "Kedai Assalamu'alaikum",
                'nama_pemilik' => "Pengelola Kedai Assalamu'alaikum",
                'kategori' => 'Makanan & Minuman',
                'lokasi_kota' => 'Jl. Raya Tlogomas No.10, Tlogomas, Kec. Lowokwaru, Kota Malang, Jawa Timur 65151',
                'latitude' => -7.9223976,
                'longitude' => 112.5962016,
                'tahun_berdiri' => 2016,
                'foto_path' => 'gerai/kedai-assalamualaikum.jpg',
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '21:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [86, 84, 82, 85],
                'rekomendasi' => 'Kedai kuliner populer di depan Kampus III UMM dengan variasi menu rumahan dan harga terjangkau.',
                'menus' => [
                    ['Nasi Ayam Kremes', 'Nasi putih dengan ayam goreng kremes gurih, sambal, dan lalapan.', 15000, true],
                    ['Nasi Bebek Goreng Kremes', 'Bebek goreng empuk dengan kremesan renyah dan sambal bawang.', 22000, true],
                    ['Ketan Susu Keju', 'Ketan kukus hangat dengan susu kental manis dan taburan keju parut.', 10000, true],
                    ['Ketan Durian', 'Ketan lembut disiram saus durian manis legit.', 14000, false],
                    ['Nasi Lele Goreng', 'Ikan lele goreng garing dengan sambal tomat dan lalapan.', 12000, false],
                    ['Es Buah Segar', 'Campuran buah potong dingin dengan sirup dan susu.', 10000, false],
                ],
                'review_count' => 5,
                'include_primary_user' => false,
            ],
            [
                'email' => 'ss.sengkaling@petarasa.id',
                'nama_usaha' => 'Waroeng Spesial Sambal "SS" Sengkaling',
                'nama_pemilik' => 'Pengelola Waroeng SS Sengkaling',
                'kategori' => 'Makanan & Minuman',
                'lokasi_kota' => 'Jl. Raya Sengkaling No.150, Jetis, Mulyoagung, Kec. Dau, Kabupaten Malang, Jawa Timur 65233',
                'latitude' => -7.9170578,
                'longitude' => 112.5886175,
                'tahun_berdiri' => 2015,
                'foto_path' => 'gerai/waroeng-ss-sengkaling.jpg',
                'is_buka' => true,
                'jam_buka' => '10:00',
                'jam_tutup' => '22:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [90, 90, 88, 90],
                'rekomendasi' => 'Restoran spesialis aneka sambal segar dengan area makan luas dan alur layanan tertata.',
                'menus' => [
                    ['Ayam Goreng Kampung', 'Ayam kampung goreng gurih disajikan hangat.', 21000, true],
                    ['Sambal Terasi Segar', 'Sambal terasi ulek dadakan khas Waroeng SS.', 5500, true],
                    ['Sambal Bawang Pedas', 'Sambal cabai rawit dan bawang putih ulek panas.', 5000, false],
                    ['Iga Sapi Goreng', 'Potongan iga sapi empuk berbumbu rempah goreng.', 34000, true],
                    ['Cah Kangkung Polos', 'Tumis kangkung bawang putih gurih dan renyah.', 9500, false],
                    ['Es Jeruk Murni', 'Perasan jeruk manis segar dengan es batu.', 8000, false],
                ],
                'review_count' => 4,
                'include_primary_user' => false,
            ],
            [
                'email' => 'kharisma@petarasa.id',
                'nama_usaha' => 'Bakso & Mie Ayam Kharisma',
                'nama_pemilik' => 'Pengelola Bakso & Mie Ayam Kharisma',
                'kategori' => 'Makanan',
                'lokasi_kota' => 'Jl. Saxophone No.9, Tunggulwulung, Kec. Lowokwaru, Kota Malang, Jawa Timur 65143',
                'latitude' => -7.9243057,
                'longitude' => 112.6037368,
                'tahun_berdiri' => 2018,
                'foto_path' => 'gerai/bakso-mie-ayam-kharisma.jpg',
                'is_buka' => true,
                'jam_buka' => '09:00',
                'jam_tutup' => '21:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [85, 82, 80, 84],
                'rekomendasi' => 'Kedai bakso dan mie ayam Jakarta favorit kawasan Tunggulwulung dan Tlogomas.',
                'menus' => [
                    ['Mie Ayam Jakarta Spesial', 'Mie kenyal dengan topping ayam cincang gurih dan pangsit rebus.', 15000, true],
                    ['Mie Ayam Bakso', 'Mie ayam klasik dengan tambahan 2 butir bakso sapi halus.', 18000, true],
                    ['Bakso Campur', 'Bakso halus, bakso urat, tahu, dan gorengan dengan kuah kaldu.', 16000, false],
                    ['Mie Ayam Ceker', 'Mie ayam gurih dengan tambahan ceker empuk berbumbu.', 17000, false],
                    ['Pangsit Goreng (3 pcs)', 'Kulit pangsit goreng renyah pendamping mie ayam.', 6000, false],
                    ['Es Teh Manis', 'Teh melati dingin manis pas.', 4000, false],
                ],
                'review_count' => 4,
                'include_primary_user' => false,
            ],
            [
                'email' => 'kakrose@petarasa.id',
                'nama_usaha' => 'Geprek Kak Rose - Landungsari',
                'nama_pemilik' => 'Pengelola Geprek Kak Rose Landungsari',
                'kategori' => 'Makanan',
                'lokasi_kota' => 'Dusun Rambaan, Landungsari, Kec. Dau, Kabupaten Malang, Jawa Timur 65151',
                'latitude' => -7.9245518,
                'longitude' => 112.5969447,
                'tahun_berdiri' => 2019,
                'foto_path' => 'gerai/geprek-kak-rose-landungsari.jpg',
                'is_buka' => true,
                'jam_buka' => '13:00',
                'jam_tutup' => '20:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [84, 83, 86, 82],
                'rekomendasi' => 'Gerai ayam geprek mahasiswa dengan pilihan level sambal dan layanan cepat.',
                'menus' => [
                    ['Paket Nasi Ayam Geprek Original', 'Ayam krispi geprek sambal bawang dengan nasi hangat.', 15000, true],
                    ['Ayam Geprek Keju Mozarella', 'Ayam geprek sambal bawang dengan lelehan keju mozarella.', 22000, true],
                    ['Ayam Geprek Sambal Matah', 'Ayam goreng tepung dengan topping sambal matah segar.', 17000, false],
                    ['Tahu & Tempe Geprek', 'Tahu tempe krispi digeprek sambal bawang.', 9000, false],
                    ['Jamur Krispi Geprek', 'Jamur tiram goreng tepung renyah dengan sambal.', 11000, false],
                    ['Es Lemon Tea', 'Teh dingin segar dengan perasan jeruk lemon.', 7000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'sotobudewi@petarasa.id',
                'nama_usaha' => 'Warung Soto Bu Dewi',
                'nama_pemilik' => 'Ibu Dewi',
                'kategori' => 'Makanan',
                'lokasi_kota' => 'Jl. Raya Tlogomas No.24, Tlogomas, Kec. Lowokwaru, Kota Malang, Jawa Timur 65144',
                'latitude' => -7.9235868,
                'longitude' => 112.5982114,
                'tahun_berdiri' => 2015,
                'foto_path' => 'gerai/warung-soto-bu-dewi.jpg',
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '20:00',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [85, 81, 78, 84],
                'rekomendasi' => 'Warung soto hangat andalan sekitar Jalan Raya Tlogomas dengan kuah rempah konsisten.',
                'menus' => [
                    ['Soto Ayam Kampung', 'Soto kuah rempah dengan suwiran ayam kampung, soun, dan koya.', 16000, true],
                    ['Soto Daging Sapi', 'Soto daging sapi empuk dengan kuah kaldu gurih.', 20000, true],
                    ['Soto Ayam Pisah Nasi', 'Porsi soto ayam terpisah dari nasi putih hangat.', 18000, false],
                    ['Sate Telur Puyuh', 'Sate telur puyuh bacem manis gurih.', 5000, false],
                    ['Perkedel Kentang', 'Perkedel kentang goreng lembut sebagai lauk tambahan.', 4000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'cokelatklasik@petarasa.id',
                'nama_usaha' => 'Cokelat Klasik Cafe',
                'nama_pemilik' => 'Pengelola Cokelat Klasik Cafe',
                'kategori' => 'Minuman',
                'lokasi_kota' => 'Jl. Joyo Agung, Merjosari, Kec. Lowokwaru, Kota Malang, Jawa Timur 65144',
                'latitude' => -7.9389039,
                'longitude' => 112.5897326,
                'tahun_berdiri' => 2018,
                'foto_path' => 'gerai/cokelat-klasik-cafe.jpg',
                'is_buka' => true,
                'jam_buka' => '10:00',
                'jam_tutup' => '21:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [88, 86, 90, 87],
                'rekomendasi' => 'Kafe minuman cokelat dengan area duduk outdoor luas dan panorama kawasan Joyo Agung.',
                'menus' => [
                    ['Cokelat Klasik Original Ice', 'Minuman cokelat pekat khas Cokelat Klasik disajikan dingin.', 18000, true],
                    ['Choco Hazelnut', 'Cokelat dingin creamy dengan aroma kacang hazelnut.', 21000, true],
                    ['Hot Dark Chocolate', 'Cokelat hitam seduh hangat dengan rasa pahit manis seimbang.', 19000, false],
                    ['Choco Oreo Blend', 'Minuman cokelat blend dingin dengan remahan biskuit Oreo.', 22000, false],
                    ['Kentang Goreng Original', 'Kentang goreng renyah pendamping minuman.', 15000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'kopistudio24@petarasa.id',
                'nama_usaha' => 'Kopi Studio 24 Tirto Utomo',
                'nama_pemilik' => 'Pengelola Kopi Studio 24 Tirto Utomo',
                'kategori' => 'Minuman',
                'lokasi_kota' => 'Jl. Tirto Utomo No.2C, Dusun Rambaan, Landungsari, Kec. Dau, Kabupaten Malang, Jawa Timur 65151',
                'latitude' => -7.9237940,
                'longitude' => 112.5970748,
                'tahun_berdiri' => 2021,
                'foto_path' => 'gerai/kopi-studio-24-tirto-utomo.jpg',
                'is_buka' => true,
                'jam_buka' => '00:00',
                'jam_tutup' => '23:59',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [87, 84, 88, 86],
                'rekomendasi' => 'Kedai kopi 24 jam di koridor Tirto Utomo yang populer untuk belajar dan berdiskusi.',
                'menus' => [
                    ['Es Kopi Susu Studio', 'Espresso, susu segar, dan gula aren khas Kopi Studio 24.', 16000, true],
                    ['Caramel Latte Ice', 'Espresso dan susu creamy dengan sirup karamel.', 20000, true],
                    ['Matcha Milk Ice', 'Minuman teh hijau matcha dingin dengan susu segar.', 19000, false],
                    ['Americano Hot/Ice', 'Espresso seduh air panas atau dingin tanpa gula.', 14000, false],
                    ['Red Velvet Ice', 'Minuman red velvet lembut dan manis dingin.', 19000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
            [
                'email' => 'mangloo@petarasa.id',
                'nama_usaha' => 'Mangloo - UMM Landungsari',
                'nama_pemilik' => 'Pengelola Mangloo UMM Landungsari',
                'kategori' => 'Makanan & Minuman',
                'lokasi_kota' => 'Jl. Raya Tlogomas Pintu Keluar Terminal Landungsari, Kec. Dau, Kota Malang, Jawa Timur 65144',
                'latitude' => -7.9244705,
                'longitude' => 112.5985317,
                'tahun_berdiri' => 2022,
                'foto_path' => 'gerai/mangloo-umm-landungsari.jpg',
                'is_buka' => true,
                'jam_buka' => '00:00',
                'jam_tutup' => '23:59',
                'halal' => true,
                'pirt' => false,
                'online' => true,
                'qris' => true,
                'skor' => [86, 85, 89, 85],
                'rekomendasi' => 'Gerai rice bowl dan olahan nasi 24 jam dekat Terminal Landungsari dan Kampus III UMM.',
                'menus' => [
                    ['Nasi Daging Bumbu Ibuk', 'Nasi hangat dengan irisan daging sapi bumbu rempah gurih.', 24000, true],
                    ['Nasi Cumi Asin Pedas', 'Nasi putih dengan tumisan cumi asin cabai rawit.', 22000, true],
                    ['Nasi Telur Waras', 'Nasi hangat dengan telur dadar bumbu spesial dan sambal.', 15000, false],
                    ['Nasi Ayam Sambal Bawang', 'Potongan ayam goreng gurih dengan sambal bawang pedas.', 19000, false],
                    ['Es Teh Tarik', 'Teh susu dingin manis dan lembut.', 9000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
            [
                'email' => 'baksodamas@petarasa.id',
                'nama_usaha' => 'Bakso Damas',
                'nama_pemilik' => 'Pengelola Bakso Damas',
                'kategori' => 'Makanan',
                'lokasi_kota' => 'Jl. Soekarno Hatta No.70, Mojolangu, Kec. Lowokwaru, Kota Malang, Jawa Timur 65142',
                'latitude' => -7.9384870,
                'longitude' => 112.6251720,
                'tahun_berdiri' => 2010,
                'foto_path' => 'gerai/bakso-damas.jpg',
                'is_buka' => true,
                'jam_buka' => '10:00',
                'jam_tutup' => '00:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [92, 91, 88, 92],
                'rekomendasi' => 'Kedai bakso prasmanan populer di koridor Soekarno Hatta dengan aneka gorengan dan bakso urat.',
                'menus' => [
                    ['Bakso Urat Kasar', 'Bakso urat daging sapi kenyal dengan kuah kaldu gurih.', 7000, true],
                    ['Bakso Halus', 'Bakso daging sapi tekstur halus khas Malang.', 5000, true],
                    ['Bakso Puyuh', 'Bakso daging sapi isi telur puyuh rebus.', 7500, false],
                    ['Siomay Basah & Tahu Bakso', 'Pelengkap bakso kukus isi adonan daging.', 4500, false],
                    ['Gorengan Mekar & Panjang', 'Aneka gorengan renyah khas Bakso Damas.', 4000, false],
                ],
                'review_count' => 3,
                'include_primary_user' => false,
            ],
            [
                'email' => 'kopikenangan.tlogomas@petarasa.id',
                'nama_usaha' => 'Kopi Kenangan - Tlogomas Malang',
                'nama_pemilik' => 'Pengelola Kopi Kenangan Tlogomas',
                'kategori' => 'Minuman',
                'lokasi_kota' => 'Jl. Raya Tlogomas No.20, Tlogomas, Kec. Lowokwaru, Kota Malang, Jawa Timur 65144',
                'latitude' => -7.9270837,
                'longitude' => 112.6022541,
                'tahun_berdiri' => 2022,
                'foto_path' => 'gerai/kopi-kenangan-tlogomas.jpg',
                'is_buka' => true,
                'jam_buka' => '00:00',
                'jam_tutup' => '23:59',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [93, 92, 94, 92],
                'rekomendasi' => 'Gerai kopi modern di Jalan Raya Tlogomas dengan area duduk nyaman dan layanan cepat.',
                'menus' => [
                    ['Kopi Kenangan Mantan (Reguler)', 'Espresso, susu segar, dan gula aren khas Kopi Kenangan.', 19000, true],
                    ['Americano Ice', 'Double shot espresso disajikan dingin.', 17000, true],
                    ['Caramel Macchiato Ice', 'Espresso, susu creamy, dan saus karamel manis.', 26000, false],
                    ['Thai Tea Ice', 'Minuman teh Thailand dingin creamy.', 19000, false],
                    ['Choco Hazelnut Ice', 'Minuman cokelat dingin berpadu sirup hazelnut.', 24000, false],
                ],
                'review_count' => 2,
                'include_primary_user' => false,
            ],
            [
                'email' => 'rawonnguling@petarasa.id',
                'nama_usaha' => 'Rawon Nguling',
                'nama_pemilik' => 'Pengelola Rawon Nguling Malang',
                'kategori' => 'Makanan',
                'lokasi_kota' => 'Jl. Zainul Arifin No.62, Kiduldalem, Kec. Klojen, Kota Malang, Jawa Timur 65119',
                'latitude' => -7.9839130,
                'longitude' => 112.6339805,
                'tahun_berdiri' => 1983,
                'foto_path' => 'gerai/rawon-nguling.jpg',
                'is_buka' => false,
                'jam_buka' => '07:00',
                'jam_tutup' => '16:00',
                'halal' => true,
                'pirt' => true,
                'online' => true,
                'qris' => true,
                'skor' => [91, 90, 86, 90],
                'rekomendasi' => 'Rumah makan rawon legendaris Kota Malang dengan kualitas kuah kluwek dan daging empal yang terjaga.',
                'menus' => [
                    ['Nasi Rawon Biasa', 'Nasi putih dengan rawon daging sapi kuah kluwek, tauge, dan sambal.', 34000, true],
                    ['Rawon Dengkul Spesial', 'Kuah rawon kluwek dengan potongan dengkul sapi empuk.', 48000, true],
                    ['Empal Goreng', 'Irisan daging sapi goreng bumbu manis gurih.', 22000, false],
                    ['Mendol Tempe', 'Mendol tempe khas Malang berbumbu kencur dan daun jeruk.', 6000, false],
                    ['Paru Goreng', 'Irisan paru sapi goreng gurih renyah.', 20000, false],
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
                        'teks_pesan' => "Terima kasih atas ulasan yang diberikan untuk {$gerai->nama_usaha}. Masukan dicatat sebagai bahan evaluasi layanan.",
                    ]);
                }
            }
        }
    }

    private function publishSeedPhotos(): void
    {
        $assetsDir = database_path('seeders/assets');
        if (! File::isDirectory($assetsDir)) {
            return;
        }

        foreach (File::files($assetsDir) as $file) {
            $name = $file->getFilename();
            Storage::disk('public')->put('gerai/'.$name, File::get($file->getPathname()));
        }
    }
}
