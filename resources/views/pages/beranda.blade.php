@extends('layouts.app')

@section('title', 'Beranda — petaRasa UMKM Kuliner Malang')
@section('page', 'beranda')

@section('content')
    {{-- External API #1: Malang Weather Banner (Open-Meteo + Fallback) --}}
    <section id="weather-banner" class="neo-card-sm p-3.5 sm:p-4 mb-6 bg-white flex items-center gap-3">
        <span id="weather-icon" class="w-10 h-10 flex items-center justify-center border-2 border-neo-ink bg-neo-mint text-lg font-black shrink-0">
            &#9728;
        </span>
        <p id="weather-title" class="font-mono text-xs font-black uppercase tracking-wide">
            Cuaca Hari Ini
        </p>
    </section>

    {{-- Catalog Toolbar: Search, View Switcher, Category/Open Chips & Sort --}}
    <section class="mb-6 space-y-4">
        <div class="flex flex-col sm:flex-row gap-3">
            {{-- Search Input --}}
            <div class="relative flex-1">
                <label for="search-gerai" class="sr-only">Cari gerai kuliner</label>
                <input
                    id="search-gerai"
                    type="text"
                    inputmode="search"
                    placeholder="Cari gerai, pemilik, atau lokasi..."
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

            {{-- View Mode Toggle: Toko / Map (External API #2: Leaflet OSM) --}}
            <div class="inline-flex border-2 border-neo-ink bg-neo-card shrink-0 self-end sm:self-auto" role="group" aria-label="Mode tampilan">
                <button type="button" id="btn-view-grid" class="font-mono text-[11px] font-black uppercase px-2.5 py-1.5 bg-neo-mint border-r-2 border-neo-ink cursor-pointer">
                    Toko
                </button>
                <button type="button" id="btn-view-map" class="font-mono text-[11px] font-extrabold uppercase px-2.5 py-1.5 bg-neo-card hover:bg-white cursor-pointer">
                    Map
                </button>
            </div>
        </div>

        {{-- Category Chips + Open Toggle (Left) & Sort Select (Right) --}}
        <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 min-w-0">
                <div id="category-chips" class="flex items-center gap-2 shrink-0">
                    <button type="button" class="neo-chip neo-chip-active" data-kategori="Semua">Semua</button>
                    @foreach($kategoriList as $kat)
                        <button type="button" class="neo-chip" data-kategori="{{ $kat }}">{{ $kat }}</button>
                    @endforeach
                </div>

                <button type="button" id="btn-filter-buka" class="neo-chip shrink-0" aria-pressed="false">
                    <span class="w-2 h-2 rounded-full bg-green-700 inline-block"></span>
                    Buka
                </button>
            </div>

            <div class="flex items-center gap-2 shrink-0 ml-auto">
                <button type="button" id="btn-refresh-gerai"
                        title="Muat Ulang" aria-label="Muat Ulang"
                        class="w-8 h-8 border-2 border-neo-ink bg-white hover:bg-neo-mint shadow-[2px_2px_0_#111111] flex items-center justify-center transition cursor-pointer">
                    <svg id="icon-refresh-gerai" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-2.64-6.36"/>
                        <polyline points="21 3 21 9 15 9"/>
                    </svg>
                </button>

                <label for="sort-gerai" class="sr-only">Urutkan gerai</label>
                <select id="sort-gerai" aria-label="Urutkan gerai"
                        class="neo-input !w-auto !py-1 font-mono text-[11px] font-bold uppercase cursor-pointer">
                    <option value="az">A - Z</option>
                    <option value="za">Z - A</option>
                    <option value="rating_desc">Tertinggi</option>
                    <option value="rating_asc">Terendah</option>
                </select>
            </div>
        </div>

        {{-- Inline Reset Filter (Only shown when filter active) --}}
        <div id="gerai-filter-bar" class="hidden justify-end text-xs font-mono font-bold">
            <button type="button" id="btn-reset-filters-inline" class="underline text-neo-ink cursor-pointer">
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
                        Peta Sebaran Gerai
                    </h2>
                    <p class="text-xs text-neo-muted">
                        Pilih penanda untuk melihat ringkasan gerai.
                    </p>
                </div>
                <span id="map-marker-count" class="neo-badge bg-neo-mint">0 Lokasi</span>
            </div>
            <div id="beranda-map-canvas" class="relative z-0 w-full h-[380px] sm:h-[440px] border-2 border-neo-ink bg-neo-surface"></div>
            <div id="beranda-map-fallback" class="hidden mt-3 p-4 border-2 border-neo-ink bg-amber-50 text-xs"></div>
        </div>
    </section>

    {{-- Grid View Panel with Scroll Pagination --}}
    <section id="gerai-grid-section">
        <div id="gerai-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5"></div>

        {{-- Error State --}}
        <div id="gerai-error-state" class="hidden neo-card p-8 text-center">
            <p class="font-mono text-sm font-black uppercase text-red-700 mb-1">Data Gagal Dimuat</p>
            <p id="gerai-error-message" class="text-sm text-neo-muted mb-4">Koneksi ke server terganggu.</p>
            <button type="button" id="btn-retry-gerai" class="neo-btn neo-btn-primary">
                Muat Ulang
            </button>
        </div>

        {{-- Empty State --}}
        <div id="gerai-empty-state" class="hidden neo-card p-8 text-center">
            <p class="font-mono text-sm font-black uppercase mb-1">Gerai Tidak Ditemukan</p>
            <p class="text-sm text-neo-muted mb-4">
                Tidak ada data gerai yang sesuai dengan filter.
            </p>
            <button type="button" id="btn-reset-filters-empty" class="neo-btn neo-btn-primary">
                Reset Filter
            </button>
        </div>

        {{-- Scroll Pagination Sentinel + Status --}}
        <div id="gerai-scroll-footer" class="mt-8 flex flex-col items-center justify-center gap-3">
            <div id="gerai-sentinel" class="w-full h-2" aria-hidden="true"></div>
            <div id="gerai-loading-more" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                Memuat data...
            </div>
            <p id="gerai-end-note" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                Seluruh data ditampilkan
            </p>
        </div>
    </section>
@endsection
