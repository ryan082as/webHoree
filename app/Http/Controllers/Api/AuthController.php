<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
        $user->role = User::ROLE_PENGGUNA;
        $user->save();

        $token = $user->createToken('petarasa-web')->plainTextToken;

        return response()->json([
            'message' => 'Pendaftaran akun berhasil.',
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::query()
            ->with('gerai')
            ->where('email', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Alamat email atau kata sandi tidak sesuai.',
            ], 401);
        }

        $token = $user->createToken('petarasa-web')->plainTextToken;

        return response()->json([
            'message' => 'Berhasil masuk ke petaRasa.',
            'user' => new UserResource($user),
            'token' => $token,
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('gerai');

        return response()->json([
            'user' => new UserResource($user),
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Berhasil keluar dari sesi.',
        ], 200);
    }
}
