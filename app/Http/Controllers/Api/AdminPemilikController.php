<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePemilikUmkmRequest;
use App\Http\Requests\UpdatePemilikUmkmRequest;
use App\Http\Resources\PemilikUmkmResource;
use App\Models\UmkmGerai;
use App\Models\User;
use App\Services\AssessmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminPemilikController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 8)));
        $search = trim((string) $request->query('search', ''));

        $query = User::query()
            ->where('role', User::ROLE_PEMILIK_UMKM)
            ->with([
                'gerai' => fn ($q) => $q->withCount(['menus', 'ulasan']),
            ]);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('gerai', fn (Builder $g) => $g->where('nama_usaha', 'like', "%{$search}%"));
            });
        }

        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return PemilikUmkmResource::collection($paginator)->additional([
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function store(StorePemilikUmkmRequest $request, AssessmentService $assessment): JsonResponse
    {
        $validated = $request->validated();

        $owner = DB::transaction(function () use ($validated, $assessment): User {
            $user = new User([
                'name' => $validated['nama_umkm'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->role = User::ROLE_PEMILIK_UMKM;
            $user->save();

            $skorTotal = $assessment->hitungSkorTotal(75, 75, 75, 75);
            $statusKelayakan = $assessment->tentukanStatusKelayakan($skorTotal);

            $gerai = new UmkmGerai([
                'nama_pemilik' => $validated['nama_umkm'],
                'kategori' => 'Makanan Berat',
                'lokasi_kota' => 'Area Kampus UMM, Tlogomas, Malang',
                'latitude' => -7.9212000,
                'longitude' => 112.5993000,
                'tahun_berdiri' => (int) date('Y'),
                'is_buka' => true,
                'jam_buka' => '08:00',
                'jam_tutup' => '21:00',
                'sertifikat_halal' => false,
                'izin_pirt_bpom' => false,
                'terdaftar_online_food' => true,
                'adopsi_qris' => true,
            ]);
            $gerai->user_id = $user->id;
            $gerai->nama_usaha = $validated['nama_umkm'];
            $gerai->skor_higiene = 75;
            $gerai->skor_keuangan = 75;
            $gerai->skor_pemasaran = 75;
            $gerai->skor_operasional = 75;
            $gerai->skor_total = $skorTotal;
            $gerai->status_kelayakan = $statusKelayakan;
            $gerai->rekomendasi_asesor = 'Gerai baru terdaftar oleh Admin. Pemilik UMKM dipersilakan melengkapi profil, foto, dan daftar menu melalui menu Kelola Toko.';
            $gerai->save();

            return $user;
        });

        $owner->load(['gerai' => fn ($q) => $q->withCount(['menus', 'ulasan'])]);

        return (new PemilikUmkmResource($owner))
            ->additional(['message' => 'Akun pemilik UMKM dan gerai berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePemilikUmkmRequest $request, User $user): JsonResponse
    {
        if (! $user->isPemilikUmkm()) {
            return response()->json([
                'message' => 'Akun pemilik UMKM tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            if (isset($validated['nama_umkm'])) {
                $user->name = $validated['nama_umkm'];
            }
            if (isset($validated['email'])) {
                $user->email = $validated['email'];
            }
            if (! empty($validated['password'])) {
                $user->password = $validated['password'];
            }
            $user->save();

            if (isset($validated['nama_umkm'])) {
                $gerai = $user->gerai()->first();
                if ($gerai) {
                    $gerai->nama_usaha = $validated['nama_umkm'];
                    $gerai->save();
                }
            }
        });

        $user->load(['gerai' => fn ($q) => $q->withCount(['menus', 'ulasan'])]);

        return (new PemilikUmkmResource($user))
            ->additional(['message' => 'Data pemilik UMKM berhasil diperbarui.'])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(User $user): JsonResponse
    {
        if (! $user->isPemilikUmkm()) {
            return response()->json([
                'message' => 'Akun pemilik UMKM tidak ditemukan.',
            ], 404);
        }

        $fotoPath = $user->gerai()->value('foto_path');

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });

        if (
            $fotoPath
            && ! str_starts_with($fotoPath, 'http://')
            && ! str_starts_with($fotoPath, 'https://')
            && Storage::disk('public')->exists($fotoPath)
        ) {
            Storage::disk('public')->delete($fotoPath);
        }

        return response()->json([
            'message' => 'Akun pemilik UMKM beserta data gerainya berhasil dihapus.',
        ], 200);
    }
}
