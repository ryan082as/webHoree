<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBalasanRequest;
use App\Http\Requests\StoreUlasanRequest;
use App\Http\Resources\BalasanResource;
use App\Http\Resources\UlasanResource;
use App\Models\BalasanUlasan;
use App\Models\UlasanKuliner;
use App\Models\UmkmGerai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UlasanController extends Controller
{
    public function index(Request $request, UmkmGerai $gerai): AnonymousResourceCollection
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 5)));

        $query = $gerai->ulasan()
            ->with(['user', 'balasan.user'])
            ->orderByDesc('id');

        if ($request->filled('rating')) {
            $rating = (int) $request->query('rating');
            if ($rating >= 1 && $rating <= 5) {
                $query->where('rating_bintang', $rating);
            }
        }

        $paginator = $query->paginate($perPage);

        $summary = $gerai->ulasan()
            ->selectRaw('COUNT(*) as jumlah_ulasan, AVG(rating_bintang) as rating_rata_rata')
            ->first();

        return UlasanResource::collection($paginator)->additional([
            'has_more' => $paginator->hasMorePages(),
            'summary' => [
                'jumlah_ulasan' => (int) ($summary->jumlah_ulasan ?? 0),
                'rating_rata_rata' => $summary && $summary->rating_rata_rata !== null
                    ? round((float) $summary->rating_rata_rata, 1)
                    : 0.0,
            ],
        ]);
    }

    public function store(StoreUlasanRequest $request, UmkmGerai $gerai): JsonResponse
    {
        $user = $request->user();

        $alreadyReviewed = UlasanKuliner::query()
            ->where('gerai_id', $gerai->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyReviewed) {
            return response()->json([
                'message' => 'Anda sudah menulis ulasan untuk gerai ini. Gunakan tombol Edit pada ulasan Anda.',
            ], 409);
        }

        $validated = $request->validated();
        $ulasan = UlasanKuliner::create([
            'gerai_id' => $gerai->id,
            'user_id' => $user->id,
            'rating_bintang' => (int) $validated['rating_bintang'],
            'isi_ulasan' => trim($validated['isi_ulasan']),
        ]);

        $ulasan->load(['user', 'balasan.user']);

        return (new UlasanResource($ulasan))
            ->additional(['message' => 'Ulasan Anda berhasil dikirim.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(StoreUlasanRequest $request, UlasanKuliner $ulasan): JsonResponse
    {
        Gate::authorize('update', $ulasan);

        $validated = $request->validated();
        if (isset($validated['isi_ulasan'])) {
            $validated['isi_ulasan'] = trim($validated['isi_ulasan']);
        }

        $ulasan->update($validated);
        $ulasan->load(['user', 'balasan.user']);

        return (new UlasanResource($ulasan))
            ->additional(['message' => 'Ulasan berhasil diperbarui.'])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(UlasanKuliner $ulasan): JsonResponse
    {
        Gate::authorize('delete', $ulasan);

        $ulasan->delete();

        return response()->json([
            'message' => 'Ulasan berhasil dihapus.',
        ], 200);
    }

    public function reply(StoreBalasanRequest $request, UlasanKuliner $ulasan): JsonResponse
    {
        Gate::authorize('reply', $ulasan);

        $balasan = BalasanUlasan::create([
            'ulasan_id' => $ulasan->id,
            'user_id' => $request->user()->id,
            'teks_pesan' => trim($request->validated()['teks_pesan']),
        ]);

        $balasan->load('user');

        return (new BalasanResource($balasan))
            ->additional(['message' => 'Balasan resmi gerai berhasil dikirim.'])
            ->response()
            ->setStatusCode(201);
    }
}
