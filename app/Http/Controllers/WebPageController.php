<?php

namespace App\Http\Controllers;

use App\Services\AssessmentService;
use Illuminate\View\View;

class WebPageController extends Controller
{
    public function beranda(): View
    {
        return view('pages.beranda', [
            'kategoriList' => AssessmentService::KATEGORI_LIST,
        ]);
    }

    public function detail(int $id): View
    {
        return view('pages.detail', [
            'geraiId' => $id,
        ]);
    }

    public function auth(): View
    {
        return view('pages.auth');
    }

    public function kelola(): View
    {
        return view('pages.kelola', [
            'kategoriList' => AssessmentService::KATEGORI_LIST,
        ]);
    }

    public function adminPemilik(): View
    {
        return view('pages.admin-pemilik');
    }

    public function regulasi(string $slug = 'halal'): View
    {
        return view('pages.regulasi', [
            'activeSlug' => strtolower(trim($slug)),
        ]);
    }
}
