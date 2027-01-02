<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GeraiResource;
use App\Models\UmkmGerai;
use App\Services\AssessmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GeraiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 6)));
        $sort = (string) $request->query('sort', 'az');

        $query = UmkmGerai::query()
            ->withAvg('ulasan', 'rating_bintang')
            ->withCount(['menus', 'ulasan'])
            ->search($request->query('search'))
            ->kategori($request->query('kategori'));

        if ($request->filled('is_buka')) {
            $onlyOpen = filter_var($request->query('is_buka'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($onlyOpen !== null) {
                $query->where('is_buka', $onlyOpen);
            }
        }

        match ($sort) {
            'za' => $query->orderBy('nama_usaha', 'desc')->orderBy('id', 'asc'),
            'rating_desc', 'rating' => $query->orderByDesc('ulasan_avg_rating_bintang')->orderByDesc('ulasan_count')->orderBy('nama_usaha', 'asc'),
            'rating_asc' => $query->orderBy('ulasan_avg_rating_bintang', 'asc')->orderBy('ulasan_count', 'asc')->orderBy('nama_usaha', 'asc'),
            default => $query->orderBy('nama_usaha', 'asc')->orderBy('id', 'asc'),
        };

        $paginator = $query->paginate($perPage);

        return GeraiResource::collection($paginator)->additional([
            'has_more' => $paginator->hasMorePages(),
            'kategori_list' => AssessmentService::KATEGORI_LIST,
        ]);
    }

    public function peta(Request $request): JsonResponse
    {
        $query = UmkmGerai::query()
            ->withAvg('ulasan', 'rating_bintang')
            ->withCount('ulasan')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->search($request->query('search'))
            ->kategori($request->query('kategori'));

        if ($request->filled('is_buka')) {
            $onlyOpen = filter_var($request->query('is_buka'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($onlyOpen !== null) {
                $query->where('is_buka', $onlyOpen);
            }
        }

        $markers = $query->orderBy('id', 'asc')->get()->map(function (UmkmGerai $g) {
            $attrs = $g->getAttributes();
            $avg = $attrs['ulasan_avg_rating_bintang'] ?? null;

            return [
                'id' => $g->id,
                'nama_usaha' => $g->nama_usaha,
                'kategori' => $g->kategori,
                'lokasi_kota' => $g->lokasi_kota,
                'latitude' => $g->latitude,
                'longitude' => $g->longitude,
                'is_buka' => (bool) $g->is_buka,
                'jam_buka' => $g->jam_buka,
                'jam_tutup' => $g->jam_tutup,
                'skor_total' => (int) $g->skor_total,
                'rating_rata_rata' => $avg !== null ? round((float) $avg, 1) : 0.0,
                'jumlah_ulasan' => (int) ($attrs['ulasan_count'] ?? 0),
            ];
        });

        return response()->json([
            'data' => $markers,
        ]);
    }

    public function show(UmkmGerai $gerai): GeraiResource
    {
        $gerai->load('pemilik')
            ->loadAvg('ulasan', 'rating_bintang')
            ->loadCount(['menus', 'ulasan']);

        return new GeraiResource($gerai);
    }

    public function regulasiIndex(): JsonResponse
    {
        return response()->json([
            'data' => array_values(AssessmentService::REGULASI_SOP),
        ]);
    }

    public function regulasiShow(string $slug): JsonResponse
    {
        $key = strtolower(trim($slug));
        if (! isset(AssessmentService::REGULASI_SOP[$key])) {
            return response()->json([
                'message' => 'Dokumen panduan regulasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => AssessmentService::REGULASI_SOP[$key],
        ]);
    }
}
