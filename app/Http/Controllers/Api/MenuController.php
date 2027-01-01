<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Resources\MenuResource;
use App\Models\MenuPopuler;
use App\Models\UmkmGerai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class MenuController extends Controller
{
    public function index(Request $request, UmkmGerai $gerai): AnonymousResourceCollection
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 8)));
        $sort = (string) $request->query('sort', 'default');

        $query = $gerai->menus()->search($request->query('search'));

        match ($sort) {
            'termurah' => $query->orderBy('harga', 'asc')->orderBy('id', 'asc'),
            'termahal' => $query->orderBy('harga', 'desc')->orderBy('id', 'asc'),
            default => $query->orderByDesc('is_favorit')->orderByDesc('id'),
        };

        $paginator = $query->paginate($perPage);

        return MenuResource::collection($paginator)->additional([
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function store(StoreMenuRequest $request, UmkmGerai $gerai): JsonResponse
    {
        Gate::authorize('manage', $gerai);

        $validated = $request->validated();
        $menu = $gerai->menus()->create([
            'nama' => trim($validated['nama']),
            'deskripsi' => trim($validated['deskripsi']),
            'harga' => (int) $validated['harga'],
            'is_favorit' => (bool) ($validated['is_favorit'] ?? false),
        ]);

        return (new MenuResource($menu))
            ->additional(['message' => 'Menu baru berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(StoreMenuRequest $request, MenuPopuler $menu): JsonResponse
    {
        Gate::authorize('manage', $menu);

        $validated = $request->validated();
        if (isset($validated['nama'])) {
            $validated['nama'] = trim($validated['nama']);
        }
        if (isset($validated['deskripsi'])) {
            $validated['deskripsi'] = trim($validated['deskripsi']);
        }

        $menu->update($validated);

        return (new MenuResource($menu))
            ->additional(['message' => 'Data menu berhasil diperbarui.'])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(MenuPopuler $menu): JsonResponse
    {
        Gate::authorize('manage', $menu);

        $menu->delete();

        return response()->json([
            'message' => 'Menu berhasil dihapus dari katalog.',
        ], 200);
    }
}
