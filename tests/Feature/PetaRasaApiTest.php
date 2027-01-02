<?php

namespace Tests\Feature;

use App\Models\MenuPopuler;
use App\Models\UlasanKuliner;
use App\Models\UmkmGerai;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PetaRasaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_catalog_requires_auth_and_supports_search_filter_sort_and_scroll_pagination(): void
    {
        $gerai = UmkmGerai::firstOrFail();

        // Seluruh endpoint katalog wajib autentikasi Bearer token (401 jika tanpa login)
        $this->getJson('/api/gerai')->assertUnauthorized();
        $this->getJson('/api/gerai/peta')->assertUnauthorized();
        $this->getJson("/api/gerai/{$gerai->id}")->assertUnauthorized();
        $this->getJson("/api/gerai/{$gerai->id}/menus")->assertUnauthorized();
        $this->getJson("/api/gerai/{$gerai->id}/ulasan")->assertUnauthorized();

        $pengguna = User::where('email', 'mahasiswa@petarasa.id')->firstOrFail();

        $page1 = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai?per_page=6&page=1');
        $page1->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.total', 14)
            ->assertJsonPath('has_more', true);

        $page3 = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai?per_page=6&page=3');
        $page3->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('has_more', false);

        $search = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai?search=Bakso&kategori=Makanan%20%26%20Minuman&is_buka=1');
        $search->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_usaha', 'BAKSO MALANG CAK CULL');

        $sortZa = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai?sort=za&per_page=14');
        $sortZa->assertOk();
        $this->assertSame('Warung Lalapan Cak Udi', $sortZa->json('data.0.nama_usaha'));

        $sortDesc = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai?sort=rating_desc&per_page=14');
        $sortDesc->assertOk();
        $sortAsc = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai?sort=rating_asc&per_page=14');
        $sortAsc->assertOk();
        $this->assertGreaterThanOrEqual(
            (float) $sortAsc->json('data.0.rating_rata_rata'),
            (float) $sortDesc->json('data.0.rating_rata_rata')
        );

        $peta = $this->actingAs($pengguna, 'sanctum')->getJson('/api/gerai/peta');
        $peta->assertOk()->assertJsonCount(14, 'data');
    }

    public function test_menu_and_ulasan_endpoints_support_pagination_search_and_filter(): void
    {
        $pengguna = User::where('email', 'mahasiswa@petarasa.id')->firstOrFail();
        $gerai = UmkmGerai::where('nama_usaha', 'Kontainer Cafe UMM')->firstOrFail();

        $menusPage1 = $this->actingAs($pengguna, 'sanctum')->getJson("/api/gerai/{$gerai->id}/menus?per_page=8&page=1&sort=termurah");
        $menusPage1->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('has_more', true);

        $menusSearch = $this->actingAs($pengguna, 'sanctum')->getJson("/api/gerai/{$gerai->id}/menus?search=Matcha");
        $menusSearch->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Matcha Latte Ice');

        $ulasanPage1 = $this->actingAs($pengguna, 'sanctum')->getJson("/api/gerai/{$gerai->id}/ulasan?per_page=5&page=1");
        $ulasanPage1->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('summary.jumlah_ulasan', 12);

        $ulasanFiltered = $this->actingAs($pengguna, 'sanctum')->getJson("/api/gerai/{$gerai->id}/ulasan?rating=5");
        $ulasanFiltered->assertOk();
        foreach ($ulasanFiltered->json('data') as $row) {
            $this->assertSame(5, $row['rating_bintang']);
        }
    }

    public function test_auth_register_ignores_injected_role_and_logout_revokes_token(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'Budi Uji',
            'email' => 'budi.uji@petarasa.id',
            'password' => 'secret123',
            'role' => 'admin', // Harus diabaikan oleh sistem!
        ]);

        $register->assertCreated()
            ->assertJsonPath('user.role', 'pengguna');

        $token = $register->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'budi.uji@petarasa.id');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        // Pastikan token benar-benar terhapus dari tabel personal_access_tokens
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_returns_401_on_invalid_credentials_and_422_on_empty_input(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/auth/login', [
            'email' => 'mahasiswa@petarasa.id',
            'password' => 'salahbanget',
        ])->assertUnauthorized();
    }

    public function test_pengguna_can_crud_own_ulasan_and_duplicate_returns_409(): void
    {
        $pengguna = User::where('email', 'mahasiswa@petarasa.id')->firstOrFail();
        $otherUser = User::where('email', 'rina@petarasa.id')->firstOrFail();
        $gerai = UmkmGerai::where('nama_usaha', 'ALMEERA WARTEG')->firstOrFail();

        // Create ulasan
        $create = $this->actingAs($pengguna, 'sanctum')
            ->postJson("/api/gerai/{$gerai->id}/ulasan", [
                'rating_bintang' => 5,
                'isi_ulasan' => 'Ayam lengkuas dan sambal terasinya enak sekali!',
            ]);
        $create->assertCreated()->assertJsonPath('data.rating_bintang', 5);
        $ulasanId = $create->json('data.id');

        // Duplicate ulasan -> 409 Conflict
        $this->actingAs($pengguna, 'sanctum')
            ->postJson("/api/gerai/{$gerai->id}/ulasan", [
                'rating_bintang' => 4,
                'isi_ulasan' => 'Coba tulis dua kali',
            ])->assertStatus(409);

        // User lain tidak boleh edit/hapus ulasan ini -> 403 Forbidden
        $this->actingAs($otherUser, 'sanctum')
            ->patchJson("/api/ulasan/{$ulasanId}", [
                'rating_bintang' => 1,
                'isi_ulasan' => 'Coba bajak ulasan orang',
            ])->assertForbidden();

        // Pembuat ulasan boleh edit & hapus miliknya sendiri
        $this->actingAs($pengguna, 'sanctum')
            ->patchJson("/api/ulasan/{$ulasanId}", [
                'rating_bintang' => 4,
                'isi_ulasan' => 'Sudah diperbarui: porsi besar dan tempat bersih.',
            ])->assertOk()->assertJsonPath('data.rating_bintang', 4);

        $this->actingAs($pengguna, 'sanctum')
            ->deleteJson("/api/ulasan/{$ulasanId}")
            ->assertOk();

        $this->assertDatabaseMissing('ulasan_kuliner', ['id' => $ulasanId]);
    }

    public function test_pemilik_umkm_can_manage_own_store_upload_photo_crud_menu_and_reply(): void
    {
        Storage::fake('public');

        $owner = User::where('email', 'kontainer@petarasa.id')->firstOrFail();
        $otherOwner = User::where('email', 'almeera@petarasa.id')->firstOrFail();
        $gerai = $owner->gerai()->firstOrFail();
        $otherGerai = $otherOwner->gerai()->firstOrFail();

        // Toggle BUKA/TUTUP gerai sendiri
        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pemilik/gerai/{$gerai->id}/status", ['is_buka' => false])
            ->assertOk()
            ->assertJsonPath('data.is_buka', false);

        // Tidak boleh ubah status gerai pemilik lain -> 403
        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pemilik/gerai/{$otherGerai->id}/status", ['is_buka' => false])
            ->assertForbidden();

        // Upload foto via POST + _method=PATCH (FormData spoofing)
        $fakeImage = UploadedFile::fake()->image('gerai-baru.jpg', 640, 480);
        $updateRes = $this->actingAs($owner, 'sanctum')
            ->post("/api/pemilik/gerai/{$gerai->id}", [
                '_method' => 'PATCH',
                'nama_pemilik' => 'Pengelola Baru Kontainer',
                'jam_buka' => '07:30',
                'jam_tutup' => '22:30',
                'foto' => $fakeImage,
            ], ['Accept' => 'application/json']);

        $updateRes->assertOk()
            ->assertJsonPath('data.nama_pemilik', 'Pengelola Baru Kontainer')
            ->assertJsonPath('data.nama_usaha', 'Kontainer Cafe UMM'); // Nama UMKM tetap terkunci!
        Storage::disk('public')->assertExists($updateRes->json('data.foto_path'));

        // CRUD Menu
        $menuRes = $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pemilik/gerai/{$gerai->id}/menus", [
                'nama' => 'Es Kopi Aren Spesial',
                'deskripsi' => 'Kopi susu gula aren khas UMM',
                'harga' => 19000,
                'is_favorit' => true,
            ]);
        $menuRes->assertCreated();
        $menuId = $menuRes->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pemilik/menus/{$menuId}", ['harga' => 21000])
            ->assertOk()
            ->assertJsonPath('data.harga', 21000);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/pemilik/menus/{$menuId}")
            ->assertOk();
        $this->assertDatabaseMissing('menu_populer', ['id' => $menuId]);

        // Balas ulasan pada gerai sendiri
        $ulasan = UlasanKuliner::where('gerai_id', $gerai->id)->firstOrFail();
        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pemilik/ulasan/{$ulasan->id}/balasan", [
                'teks_pesan' => 'Terima kasih banyak atas masukannya!',
            ])->assertCreated();

        // Tidak boleh balas ulasan gerai lain -> 403
        $otherUlasan = UlasanKuliner::where('gerai_id', $otherGerai->id)->firstOrFail();
        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pemilik/ulasan/{$otherUlasan->id}/balasan", [
                'teks_pesan' => 'Balasan tidak sah',
            ])->assertForbidden();
    }

    public function test_admin_can_crud_pemilik_umkm_with_only_nama_email_password_and_non_admin_is_blocked(): void
    {
        $admin = User::where('email', 'admin@petarasa.id')->firstOrFail();
        $pengguna = User::where('email', 'mahasiswa@petarasa.id')->firstOrFail();

        // Unauthenticated ditolak 401
        $this->getJson('/api/admin/pemilik-umkm')->assertUnauthorized();

        // Non-admin ditolak 403
        $this->actingAs($pengguna, 'sanctum')
            ->getJson('/api/admin/pemilik-umkm')
            ->assertForbidden();

        // Admin validasi 422 pada input kosong & email duplikat
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/pemilik-umkm', [
                'nama_umkm' => '',
                'email' => 'kontainer@petarasa.id',
                'password' => '123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_umkm', 'email', 'password']);

        // Admin target non-pemilik (pengguna biasa) ditolak 404
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/pemilik-umkm/{$pengguna->id}")
            ->assertNotFound();

        // Admin Read (paginated 8/page)
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/pemilik-umkm?per_page=8&page=1')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('meta.total', 14)
            ->assertJsonPath('has_more', true);

        // Admin Create pemilik UMKM baru (atomik buat user + gerai)
        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/pemilik-umkm', [
                'nama_umkm' => 'Warung Geprek UMM Baru',
                'email' => 'geprekbaru@petarasa.id',
                'password' => 'rahasia123',
            ]);
        $created->assertCreated()
            ->assertJsonPath('data.nama_umkm', 'Warung Geprek UMM Baru')
            ->assertJsonPath('data.email', 'geprekbaru@petarasa.id');
        $newOwnerId = $created->json('data.id');
        $newGeraiId = $created->json('data.gerai_id');
        $this->assertNotNull($newGeraiId);

        // Admin Update nama_umkm & email (password kosong -> tidak berubah)
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/pemilik-umkm/{$newOwnerId}", [
                'nama_umkm' => 'Warung Geprek UMM Mantap',
                'email' => 'geprekmantap@petarasa.id',
                'password' => '',
            ])->assertOk()
            ->assertJsonPath('data.nama_umkm', 'Warung Geprek UMM Mantap');

        $this->assertDatabaseHas('umkm_gerai', [
            'id' => $newGeraiId,
            'nama_usaha' => 'Warung Geprek UMM Mantap',
        ]);

        // Pastikan pemilik baru bisa login dengan kredensial yang dibuat Admin
        $this->postJson('/api/auth/login', [
            'email' => 'geprekmantap@petarasa.id',
            'password' => 'rahasia123',
        ])->assertOk()->assertJsonPath('user.role', 'pemilik_umkm');

        // Admin Delete pemilik UMKM -> user & gerai ikut terhapus
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/pemilik-umkm/{$newOwnerId}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $newOwnerId]);
        $this->assertDatabaseMissing('umkm_gerai', ['id' => $newGeraiId]);
    }
}
