@extends('layouts.app')

@section('title', 'Detail Gerai — petaRasa')
@section('page', 'detail')

@section('content')
    <div id="detail-root" data-gerai-id="{{ $geraiId }}">
        {{-- Top Back Bar --}}
        <div class="mb-5 flex items-center justify-between gap-3">
            <a href="{{ route('beranda') }}" class="neo-btn neo-btn-outline">
                &larr; Beranda
            </a>
            <span class="font-mono text-xs font-bold uppercase text-neo-muted hidden sm:inline">
                Detail Gerai
            </span>
        </div>

        {{-- Initial Skeleton --}}
        <div id="detail-skeleton" class="neo-card p-4 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-4 h-44 skeleton-pulse border-2 border-neo-ink"></div>
                <div class="md:col-span-8 space-y-2.5">
                    <div class="h-6 w-2/3 skeleton-pulse"></div>
                    <div class="h-4 w-1/2 skeleton-pulse"></div>
                    <div class="h-4 w-full skeleton-pulse"></div>
                    <div class="h-8 w-1/2 skeleton-pulse"></div>
                </div>
            </div>
        </div>

        {{-- Error State --}}
        <div id="detail-error" class="hidden neo-card p-8 text-center">
            <p class="font-mono text-sm font-black uppercase text-red-700 mb-1">Gerai Tidak Ditemukan</p>
            <p id="detail-error-msg" class="text-sm text-neo-muted mb-4">Data gerai tidak tersedia.</p>
            <a href="{{ route('beranda') }}" class="neo-btn neo-btn-primary">Kembali ke Beranda</a>
        </div>

        {{-- Main Detail Content --}}
        <div id="detail-content" class="hidden space-y-4">
            {{-- Hero Store Profile --}}
            <section class="neo-card overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-12">
                    <div class="md:col-span-4 relative border-b-2 md:border-b-0 md:border-r-2 border-neo-ink bg-neo-surface h-44 sm:h-48 md:h-auto md:max-h-[210px]">
                        <img id="detail-foto" src="" alt="Foto Gerai" class="w-full h-full object-cover">
                        <span id="detail-status-kelayakan" class="neo-badge bg-neo-mint absolute top-2.5 left-2.5">
                            -
                        </span>
                        <span id="detail-open-badge" class="neo-badge absolute top-2.5 right-2.5 bg-white">
                            -
                        </span>
                    </div>

                    <div class="md:col-span-8 p-4 sm:p-5 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                <span id="detail-kategori" class="neo-badge bg-white">-</span>
                                <span id="detail-rating-pill" class="neo-badge bg-amber-100">★ 0.0 (0 ulasan)</span>
                            </div>

                            <h1 id="detail-nama" class="text-xl sm:text-2xl font-black uppercase tracking-tight leading-tight">
                                -
                            </h1>

                            <p id="detail-meta" class="font-mono text-[11px] font-bold text-neo-muted uppercase mt-1">
                                -
                            </p>

                            <p id="detail-alamat" class="text-xs sm:text-sm font-medium mt-2 leading-relaxed">
                                -
                            </p>
                        </div>

                        <div class="pt-2.5 border-t-2 border-neo-ink/15 flex items-center justify-between gap-2 text-xs font-mono font-bold">
                            <span id="detail-jam">Jam Operasional: -</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Mini Location Map (OpenStreetMap + Fallback) --}}
            <section class="neo-card p-3 sm:p-3.5">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h2 class="font-mono text-xs font-black uppercase tracking-wider">Peta Lokasi</h2>
                    <span id="detail-coords" class="font-mono text-[11px] font-bold text-neo-muted">-</span>
                </div>
                <div class="relative">
                    <div id="detail-map-canvas" class="relative z-0 w-full h-36 sm:h-40 border-2 border-neo-ink bg-neo-surface"></div>
                    <a id="detail-gmaps-link" href="#" target="_blank" rel="noopener noreferrer"
                       title="Buka Rute di Google Maps" aria-label="Buka Rute di Google Maps"
                       class="absolute bottom-6 right-2.5 z-20 w-9 h-9 rounded-full border-2 border-neo-ink bg-white hover:bg-neo-mint shadow-[2px_2px_0_#111111] flex items-center justify-center transition hover:-translate-x-0.5 hover:-translate-y-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#52B79B" stroke="#111111" stroke-width="2" stroke-linejoin="round"/>
                            <circle cx="12" cy="9" r="2.5" fill="#FFFFFF" stroke="#111111" stroke-width="1.8"/>
                        </svg>
                    </a>
                </div>
                <div id="detail-map-fallback" class="hidden p-3 border-2 border-neo-ink bg-amber-50 text-xs"></div>
            </section>

            {{-- Tabs Card: MENU | ULASAN --}}
            <section class="neo-card overflow-hidden">
                <div class="p-4 sm:p-5 border-b-2 border-neo-ink bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 id="detail-tab-title" class="font-mono text-sm font-black uppercase tracking-wider">
                        Daftar Menu
                    </h2>

                    <div class="inline-flex border-2 border-neo-ink bg-neo-card self-start sm:self-auto" role="tablist">
                        <button type="button" data-tab="menu" role="tab"
                                class="detail-tab-btn font-mono text-xs font-black uppercase px-3.5 py-2 border-r-2 border-neo-ink bg-neo-mint cursor-pointer">
                            Menu (<span id="tab-count-menu">0</span>)
                        </button>
                        <button type="button" data-tab="ulasan" role="tab"
                                class="detail-tab-btn font-mono text-xs font-extrabold uppercase px-3.5 py-2 bg-neo-card hover:bg-white cursor-pointer">
                            Ulasan (<span id="tab-count-ulasan">0</span>)
                        </button>
                    </div>
                </div>

                {{-- TAB 1: MENU (with Search, Sort, Scroll Pagination) --}}
                <div id="panel-menu" class="p-4 sm:p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <input id="detail-menu-search" type="search" placeholder="Cari nama atau deskripsi menu..."
                               class="neo-input flex-1">
                        <select id="detail-menu-sort" class="neo-input sm:!w-48 font-mono text-xs font-bold uppercase cursor-pointer">
                            <option value="default">Urutan Favorit</option>
                            <option value="termurah">Harga Termurah</option>
                            <option value="termahal">Harga Termahal</option>
                        </select>
                    </div>

                    <div id="detail-menu-list" class="divide-y-2 divide-neo-ink/15 border-2 border-neo-ink bg-white"></div>

                    <div id="detail-menu-empty" class="hidden p-8 text-center border-2 border-neo-ink bg-white">
                        <p class="font-mono text-xs font-black uppercase mb-1">Menu Tidak Ditemukan</p>
                        <p class="text-xs text-neo-muted">Data menu tidak sesuai kata kunci.</p>
                    </div>

                    <div id="detail-menu-scroll-footer" class="flex flex-col items-center gap-2 pt-2">
                        <div id="detail-menu-sentinel" class="w-full h-2" aria-hidden="true"></div>
                        <div id="detail-menu-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                            <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                            Memuat menu...
                        </div>
                        <button type="button" id="btn-load-more-menu" class="hidden neo-btn neo-btn-outline">
                            Muat Lainnya
                        </button>
                        <p id="detail-menu-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                            Seluruh menu ditampilkan
                        </p>
                    </div>
                </div>

                {{-- TAB 2: ULASAN (with Rating Filter, Scroll Pagination, CRUD Own Review & Owner Replies) --}}
                <div id="panel-ulasan" class="hidden p-4 sm:p-5 space-y-5">
                    {{-- Write Review Form (Shown for Pengguna) --}}
                    <div id="review-form-box" class="hidden border-2 border-neo-ink bg-white p-4">
                        <h3 class="font-mono text-xs font-black uppercase tracking-wider mb-3">
                            Tulis Ulasan Anda
                        </h3>
                        <form id="form-create-ulasan" class="space-y-3" novalidate>
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <span class="neo-label">Rating Bintang</span>
                                    <div id="star-picker-create" class="flex items-center gap-1">
                                        @for($s = 1; $s <= 5; $s++)
                                            <button type="button" data-star="{{ $s }}"
                                                    aria-label="Beri {{ $s }} bintang"
                                                    class="star-btn p-0.5 cursor-pointer transition-transform hover:scale-110">
                                                <svg class="star-svg w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="#111111" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                                </svg>
                                            </button>
                                        @endfor
                                        <span id="star-label-create" class="font-mono text-xs font-extrabold ml-2">(0 / 5)</span>
                                    </div>
                                    <input type="hidden" name="rating_bintang" id="input-rating-create" value="">
                                    <span id="error-rating_bintang" class="field-error"></span>
                                </div>

                                <button type="submit" id="btn-submit-ulasan" class="neo-btn neo-btn-primary shrink-0">
                                    Kirim Ulasan &rarr;
                                </button>
                            </div>

                            <div>
                                <label for="input-isi-ulasan" class="neo-label">Ulasan</label>
                                <textarea id="input-isi-ulasan" name="isi_ulasan" rows="3"
                                          placeholder="Tulis penilaian rasa, kebersihan, atau layanan..."
                                          class="neo-input"></textarea>
                                <span id="error-isi_ulasan" class="field-error"></span>
                            </div>
                        </form>
                    </div>

                    {{-- Filter Rating Chips --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div id="rating-filter-chips" class="flex flex-wrap items-center gap-1.5">
                            <button type="button" class="neo-chip neo-chip-active" data-rating="">Semua Rating</button>
                            @for($r = 5; $r >= 1; $r--)
                                <button type="button" class="neo-chip" data-rating="{{ $r }}">★ {{ $r }}</button>
                            @endfor
                        </div>
                        <span id="ulasan-summary-note" class="font-mono text-xs font-bold text-neo-muted"></span>
                    </div>

                    {{-- Review List --}}
                    <div id="detail-ulasan-list" class="space-y-3"></div>

                    <div id="detail-ulasan-empty" class="hidden p-8 text-center border-2 border-neo-ink bg-white">
                        <p class="font-mono text-xs font-black uppercase mb-1">Belum Ada Ulasan</p>
                        <p class="text-xs text-neo-muted">Data ulasan tidak ditemukan.</p>
                    </div>

                    <div id="detail-ulasan-scroll-footer" class="flex flex-col items-center gap-2 pt-2">
                        <div id="detail-ulasan-sentinel" class="w-full h-2" aria-hidden="true"></div>
                        <div id="detail-ulasan-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                            <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                            Memuat ulasan...
                        </div>
                        <button type="button" id="btn-load-more-ulasan" class="hidden neo-btn neo-btn-outline">
                            Muat Lainnya
                        </button>
                        <p id="detail-ulasan-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                            Seluruh ulasan ditampilkan
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Edit Own Review Modal --}}
    <div id="modal-edit-ulasan" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="neo-card w-full max-w-md p-5 sm:p-6">
            <h3 class="font-mono text-sm font-black uppercase tracking-wider mb-4">Edit Ulasan Anda</h3>
            <form id="form-edit-ulasan" class="space-y-3" novalidate>
                <input type="hidden" id="edit-ulasan-id">
                <div>
                    <span class="neo-label">Rating Bintang</span>
                    <div id="star-picker-edit" class="flex items-center gap-1">
                        @for($s = 1; $s <= 5; $s++)
                            <button type="button" data-star="{{ $s }}"
                                    aria-label="Beri {{ $s }} bintang"
                                    class="star-edit-btn p-0.5 cursor-pointer transition-transform hover:scale-110">
                                <svg class="star-svg w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="#111111" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            </button>
                        @endfor
                        <span id="star-label-edit" class="font-mono text-xs font-extrabold ml-2">(0 / 5)</span>
                    </div>
                    <input type="hidden" name="rating_bintang" id="edit-rating-input" value="">
                    <span id="error-edit-rating_bintang" class="field-error"></span>
                </div>
                <div>
                    <label for="edit-isi-ulasan" class="neo-label">Komentar Ulasan</label>
                    <textarea id="edit-isi-ulasan" name="isi_ulasan" rows="4" class="neo-input"></textarea>
                    <span id="error-edit-isi_ulasan" class="field-error"></span>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" id="btn-cancel-edit-ulasan" class="neo-btn neo-btn-outline">Batal</button>
                    <button type="submit" id="btn-save-edit-ulasan" class="neo-btn neo-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
