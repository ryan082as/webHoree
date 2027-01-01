@extends('layouts.app')

@section('title', 'Beranda — petaRasa UMKM Kuliner Malang')
@section('page', 'beranda')

@section('content')
    {{-- External API #1: Malang Weather & Smart Culinary Recommendation Banner (Open-Meteo + Fallback) --}}
    <section id="weather-banner" class="neo-card-sm p-3.5 sm:p-4 mb-6 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span id="weather-icon" class="w-10 h-10 flex items-center justify-center border-2 border-neo-ink bg-neo-mint text-lg font-black shrink-0">
                &#9728;
            </span>
            <div>
                <p id="weather-title" class="font-mono text-xs font-black uppercase tracking-wide">
                    Memuat Cuaca Area Kampus UMM Malang...
                </p>
                <p id="weather-subtitle" class="text-xs text-neo-muted mt-0.5">
                    Menghubungkan ke layanan Open-Meteo untuk rekomendasi kuliner.
                </p>
            </div>
        </div>
        <button type="button" id="weather-cta-btn" class="hidden neo-btn neo-btn-primary shrink-0">
            Lihat Rekomendasi
        </button>
    </section>

    {{-- Catalog Toolbar: Search, Sort, View Switcher, Category & Open Filter --}}
    <section class="mb-6 space-y-4">
        <div class="flex flex-col lg:flex-row gap-3">
            {{-- Search Input --}}
            <div class="relative flex-1">
                <label for="search-gerai" class="sr-only">Cari gerai kuliner</label>
                <input
                    id="search-gerai"
                    type="search"
                    placeholder="Cari nama gerai, pemilik, atau lokasi di Malang..."
                    class="neo-input pr-10"
                    autocomplete="off"
                >
                <button
                    type="button"
                    id="btn-clear-search"
                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 font-mono text-xs font-black px-1.5 py-0.5 border border-neo-ink bg-neo-surface hover:bg-white cursor-pointer"
                    aria-label="Hapus pencarian"
                >
                    &times;
                </button>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5">
                {{-- Sort Select --}}
                <div class="flex items-center gap-2 flex-1 sm:flex-initial">
                    <label for="sort-gerai" class="font-mono text-[11px] font-extrabold uppercase whitespace-nowrap">
                        Urutkan:
                    </label>
                    <select id="sort-gerai" class="neo-input !w-auto !py-2 font-mono text-xs font-bold uppercase cursor-pointer">
                        <option value="default">Populer UMM</option>
                        <option value="az">Nama A - Z</option>
                        <option value="za">Nama Z - A</option>
                        <option value="rating">Rating Tertinggi</option>
                        <option value="skor">Skor Audit Tertinggi</option>
                    </select>
                </div>

                {{-- View Mode Toggle: Grid / Peta (External API #2: Leaflet OSM) --}}
                <div class="inline-flex border-2 border-neo-ink bg-neo-card shrink-0" role="group" aria-label="Mode tampilan">
                    <button type="button" id="btn-view-grid" class="font-mono text-xs font-black uppercase px-3 py-2 bg-neo-mint border-r-2 border-neo-ink cursor-pointer">
                        Grid
                    </button>
                    <button type="button" id="btn-view-map" class="font-mono text-xs font-extrabold uppercase px-3 py-2 bg-neo-card hover:bg-white cursor-pointer">
                        Peta
                    </button>
                </div>
            </div>
        </div>

        {{-- Category Chips + Open Only Toggle --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div id="category-chips" class="flex items-center gap-2 overflow-x-auto pb-1">
                <button type="button" class="neo-chip neo-chip-active" data-kategori="Semua">Semua</button>
                @foreach($kategoriList as $kat)
                    <button type="button" class="neo-chip" data-kategori="{{ $kat }}">{{ $kat }}</button>
                @endforeach
            </div>

            <button type="button" id="btn-filter-buka" class="neo-chip shrink-0" aria-pressed="false">
                <span class="w-2 h-2 rounded-full bg-green-700 inline-block"></span>
                Hanya Sedang Buka
            </button>
        </div>

        {{-- Active Result Counter --}}
        <div class="flex items-center justify-between text-xs font-mono font-bold text-neo-muted">
            <span id="gerai-counter">Memuat katalog gerai...</span>
            <button type="button" id="btn-reset-filters-inline" class="hidden underline text-neo-ink cursor-pointer">
                Reset Filter
            </button>
        </div>
    </section>

    {{-- Map View Panel (Leaflet + OpenStreetMap + Fallback) --}}
    <section id="gerai-map-section" class="hidden mb-6">
        <div class="neo-card p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="font-mono text-xs font-black uppercase tracking-wider">
                        Peta Sebaran Gerai Kuliner (OpenStreetMap)
                    </h2>
                    <p class="text-xs text-neo-muted">
                        Klik pin lokasi pada peta untuk melihat status buka, rating, dan membuka detail gerai.
                    </p>
                </div>
                <span id="map-marker-count" class="neo-badge bg-neo-mint">0 Lokasi</span>
            </div>
            <div id="beranda-map-canvas" class="w-full h-[380px] sm:h-[440px] border-2 border-neo-ink bg-neo-surface"></div>
            <div id="beranda-map-fallback" class="hidden mt-3 p-4 border-2 border-neo-ink bg-amber-50 text-xs"></div>
        </div>
    </section>

    {{-- Grid View Panel with Scroll Pagination --}}
    <section id="gerai-grid-section">
        <div id="gerai-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5"></div>

        {{-- Error State --}}
        <div id="gerai-error-state" class="hidden neo-card p-8 text-center">
            <p class="font-mono text-sm font-black uppercase text-red-700 mb-1">Gagal Memuat Katalog Gerai</p>
            <p id="gerai-error-message" class="text-sm text-neo-muted mb-4">Terjadi gangguan koneksi ke server API.</p>
            <button type="button" id="btn-retry-gerai" class="neo-btn neo-btn-primary">
                Coba Hubungkan Lagi
            </button>
        </div>

        {{-- Empty State --}}
        <div id="gerai-empty-state" class="hidden neo-card p-8 text-center">
            <p class="font-mono text-sm font-black uppercase mb-1">Gerai Tidak Ditemukan</p>
            <p class="text-sm text-neo-muted mb-4">
                Tidak ada gerai UMKM yang cocok dengan kata kunci atau filter yang dipilih.
            </p>
            <button type="button" id="btn-reset-filters-empty" class="neo-btn neo-btn-primary">
                Reset Pencarian &amp; Filter
            </button>
        </div>

        {{-- Scroll Pagination Sentinel + Status + Fallback Button --}}
        <div id="gerai-scroll-footer" class="mt-8 flex flex-col items-center justify-center gap-3">
            <div id="gerai-sentinel" class="w-full h-2" aria-hidden="true"></div>
            <div id="gerai-loading-more" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                Memuat gerai lainnya...
            </div>
            <button type="button" id="btn-load-more-gerai" class="hidden neo-btn neo-btn-outline">
                Muat Lebih Banyak Gerai
            </button>
            <p id="gerai-end-note" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                Semua gerai telah ditampilkan
            </p>
        </div>
    </section>
@endsection
