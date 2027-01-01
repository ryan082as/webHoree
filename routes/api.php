<?php

use App\Http\Controllers\Api\AdminPemilikController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GeraiController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PemilikGeraiController;
use App\Http\Controllers\Api\UlasanController;
use Illuminate\Support\Facades\Route;

// 1. Autentikasi (Publik & Protected)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// 2. Endpoint Publik (Beranda, Peta, Detail Gerai, Menu, Ulasan, Regulasi SOP)
Route::middleware('throttle:api')->group(function () {
    Route::get('/gerai', [GeraiController::class, 'index']);
    Route::get('/gerai/peta', [GeraiController::class, 'peta']);
    Route::get('/gerai/{gerai}', [GeraiController::class, 'show']);
    Route::get('/gerai/{gerai}/menus', [MenuController::class, 'index']);
    Route::get('/gerai/{gerai}/ulasan', [UlasanController::class, 'index']);
    Route::get('/regulasi', [GeraiController::class, 'regulasiIndex']);
    Route::get('/regulasi/{slug}', [GeraiController::class, 'regulasiShow']);
});

// 3. Endpoint Terproteksi (Auth + Role-Based Access Control)
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // Aksi Ulasan Pengguna
    Route::post('/gerai/{gerai}/ulasan', [UlasanController::class, 'store'])
        ->middleware('role:pengguna');
    Route::patch('/ulasan/{ulasan}', [UlasanController::class, 'update'])
        ->middleware('role:pengguna');
    Route::delete('/ulasan/{ulasan}', [UlasanController::class, 'destroy'])
        ->middleware('role:pengguna,pemilik_umkm');

    // Panel Kelola Toko (Khusus Pemilik UMKM)
    Route::prefix('pemilik')->middleware('role:pemilik_umkm')->group(function () {
        Route::get('/gerai', [PemilikGeraiController::class, 'show']);
        Route::patch('/gerai/{gerai}', [PemilikGeraiController::class, 'update']);
        Route::patch('/gerai/{gerai}/status', [PemilikGeraiController::class, 'updateStatus']);

        Route::post('/gerai/{gerai}/menus', [MenuController::class, 'store']);
        Route::patch('/menus/{menu}', [MenuController::class, 'update']);
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);

        Route::post('/ulasan/{ulasan}/balasan', [UlasanController::class, 'reply']);
    });

    // Panel Kelola Pemilik UMKM (Khusus Admin: nama_umkm, email, password)
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/pemilik-umkm', [AdminPemilikController::class, 'index']);
        Route::post('/pemilik-umkm', [AdminPemilikController::class, 'store']);
        Route::patch('/pemilik-umkm/{user}', [AdminPemilikController::class, 'update']);
        Route::delete('/pemilik-umkm/{user}', [AdminPemilikController::class, 'destroy']);
    });
});
