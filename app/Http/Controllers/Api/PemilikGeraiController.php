<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGeraiRequest;
use App\Http\Resources\GeraiResource;
use App\Models\UmkmGerai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PemilikGeraiController extends Controller
{
    public function show(Request $request): GeraiResource|JsonResponse
    {
        $gerai = UmkmGerai::query()
            ->where('user_id', $request->user()->id)
            ->with('pemilik')
            ->withAvg('ulasan', 'rating_bintang')
            ->withCount(['menus', 'ulasan'])
            ->first();

        if (! $gerai) {
            return response()->json([
                'message' => 'Gerai UMKM untuk akun Anda belum ditemukan. Hubungi Admin petaRasa.',
            ], 404);
        }

        return new GeraiResource($gerai);
    }

    public function update(UpdateGeraiRequest $request, UmkmGerai $gerai): JsonResponse
    {
        Gate::authorize('manage', $gerai);

        $validated = $request->validated();
        unset($validated['foto']);

        if ($request->hasFile('foto')) {
            $oldPath = $gerai->foto_path;
            $newPath = $request->file('foto')->store('gerai', 'public');
            $validated['foto_path'] = $newPath;

            if (
                $oldPath
                && ! str_starts_with($oldPath, 'http://')
                && ! str_starts_with($oldPath, 'https://')
                && Storage::disk('public')->exists($oldPath)
            ) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $gerai->fill($validated);
        $gerai->save();

        $gerai->load('pemilik')
            ->loadAvg('ulasan', 'rating_bintang')
            ->loadCount(['menus', 'ulasan']);

        return (new GeraiResource($gerai))
            ->additional(['message' => 'Profil gerai berhasil diperbarui.'])
            ->response()
            ->setStatusCode(200);
    }

    public function updateStatus(Request $request, UmkmGerai $gerai): JsonResponse
    {
        Gate::authorize('manage', $gerai);

        $validated = $request->validate([
            'is_buka' => ['required', 'boolean'],
        ], [
            'is_buka.required' => 'Status operasional wajib disertakan.',
            'is_buka.boolean' => 'Status operasional harus bernilai true atau false.',
        ]);

        $gerai->is_buka = (bool) $validated['is_buka'];
        $gerai->save();

        $gerai->load('pemilik')
            ->loadAvg('ulasan', 'rating_bintang')
            ->loadCount(['menus', 'ulasan']);

        $label = $gerai->is_buka ? 'BUKA' : 'TUTUP';

        return (new GeraiResource($gerai))
            ->additional(['message' => "Status gerai berhasil diubah menjadi {$label}."])
            ->response()
            ->setStatusCode(200);
    }
}
