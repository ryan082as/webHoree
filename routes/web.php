<?php

use App\Http\Controllers\WebPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebPageController::class, 'beranda'])->name('beranda');
Route::get('/gerai/{id}', [WebPageController::class, 'detail'])->whereNumber('id')->name('gerai.detail');
Route::get('/login', [WebPageController::class, 'auth'])->name('login');
Route::get('/kelola', [WebPageController::class, 'kelola'])->name('kelola');
Route::get('/admin/pemilik', [WebPageController::class, 'adminPemilik'])->name('admin.pemilik');
Route::get('/docs/{slug?}', [WebPageController::class, 'regulasi'])->name('regulasi');
