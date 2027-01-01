@extends('layouts.app')

@section('title', 'Detail Gerai — petaRasa')
@section('page', 'detail')

@section('content')
    <div id="detail-root" data-gerai-id="{{ $geraiId }}">
        {{-- Top Back Bar --}}
        <div class="mb-5 flex items-center justify-between gap-3">
            <a href="{{ route('beranda') }}" class="neo-btn neo-btn-outline">
                &larr; Kembali ke Beranda
            </a>
            <span class="font-mono text-xs font-bold uppercase text-neo-muted hidden sm:inline">
                Detail Profil, Menu &amp; Ulasan Gerai
            </span>
        </div>

        {{-- Initial Skeleton --}}
        <div id="detail-skeleton" class="neo-card p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-5 h-56 skeleton-pulse border-2 border-neo-ink"></div>
                <div class="md:col-span-7 space-y-3">
                    <div class="h-7 w-2/3 skeleton-pulse"></div>
                    <div class="h-4 w-1/2 skeleton-pulse"></div>
                    <div class="h-4 w-full skeleton-pulse"></div>
                    <div class="h-10 w-1/2 skeleton-pulse"></div>
                </div>
            </div>
        </div>

        {{-- Error State --}}
        <div id="detail-error" class="hidden neo-card p-8 text-center">
            <p class="font-mono text-sm font-black uppercase text-red-700 mb-1">Gerai Tidak Dapat Dimuat</p>
            <p id="detail-error-msg" class="text-sm text-neo-muted mb-4">Data gerai tidak ditemukan di server.</p>
            <a href="{{ route('beranda') }}" class="neo-btn neo-btn-primary">Kembali ke Beranda</a>
        </div>

        {{-- Main Detail Content --}}
        <div id="detail-content" class="hidden space-y-6">
            {{-- Hero Store Profile --}}
            <section class="neo-card overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-12">
                    <div class="md:col-span-5 relative border-b-2 md:border-b-0 md:border-r-2 border-neo-ink bg-neo-surface min-h-[230px]">
                        <img id="detail-foto" src="" alt="Foto Gerai" class="w-full h-full max-h-[320px] object-cover">
                        <span id="detail-status-kelayakan" class="neo-badge bg-neo-mint absolute top-3 left-3">
                            -
                        </span>
                        <span id="detail-open-badge" class="neo-badge absolute top-3 right-3 bg-white">
                            -
                        </span>
                    </div>

                    <div class="md:col-span-7 p-5 sm:p-6 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span id="detail-kategori" class="neo-badge bg-white">-</span>
                                <span id="detail-rating-pill" class="neo-badge bg-amber-100">★ 0.0 (0 ulasan)</span>
                                <span id="detail-skor-pill" class="neo-badge bg-neo-mint-soft">Skor Audit 0/100</span>
                            </div>

                            <h1 id="detail-nama" class="text-2xl sm:text-3xl font-black uppercase tracking-tight leading-tight">
                                -
                            </h1>

                            <p id="detail-meta" class="font-mono text-xs font-bold text-neo-muted uppercase mt-1.5">
                                -
                            </p>

                            <p id="detail-alamat" class="text-sm font-medium mt-3 leading-relaxed">
                                -
                            </p>

                            <div id="detail-legal-badges" class="flex flex-wrap gap-2 mt-3"></div>
                        </div>

                        <div class="pt-3 border-t-2 border-neo-ink/15 flex flex-wrap items-center justify-between gap-2 text-xs font-mono font-bold">
                            <span id="detail-jam">Jam Operasional: -</span>
                            <a id="detail-gmaps-link" href="#" target="_blank" rel="noopener noreferrer"
                               class="underline font-extrabold text-neo-ink hover:text-neo-mint-dark">
                                Buka Rute di Google Maps &nearr;
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Mini Location Map (OpenStreetMap + Fallback) --}}
            <section class="neo-card p-4">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <h2 class="font-mono text-xs font-black uppercase tracking-wider">Lokasi Gerai di Peta</h2>
                    <span id="detail-coords" class="font-mono text-[11px] font-bold text-neo-muted">-</span>
                </div>
                <div id="detail-map-canvas" class="w-full h-56 border-2 border-neo-ink bg-neo-surface"></div>
                <div id="detail-map-fallback" class="hidden p-3.5 border-2 border-neo-ink bg-amber-50 text-xs"></div>
            </section>

            {{-- Tabs Card: MENU | ULASAN | RAPOR AUDIT --}}
            <section class="neo-card overflow-hidden">
                <div class="p-4 sm:p-5 border-b-2 border-neo-ink bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 id="detail-tab-title" class="font-mono text-sm font-black uppercase tracking-wider">
                            Daftar Menu Gerai
                        </h2>
                        <p id="detail-tab-subtitle" class="text-xs text-neo-muted mt-0.5">
                            Scroll ke bawah untuk memuat menu berikutnya secara otomatis.
                        </p>
                    </div>

                    <div class="inline-flex border-2 border-neo-ink bg-neo-card self-start sm:self-auto" role="tablist">
                        <button type="button" data-tab="menu" role="tab"
                                class="detail-tab-btn font-mono text-xs font-black uppercase px-3.5 py-2 border-r-2 border-neo-ink bg-neo-mint cursor-pointer">
                            Menu (<span id="tab-count-menu">0</span>)
                        </button>
                        <button type="button" data-tab="ulasan" role="tab"
                                class="detail-tab-btn font-mono text-xs font-extrabold uppercase px-3.5 py-2 border-r-2 border-neo-ink bg-neo-card hover:bg-white cursor-pointer">
                            Ulasan (<span id="tab-count-ulasan">0</span>)
                        </button>
                        <button type="button" data-tab="audit" role="tab"
                                class="detail-tab-btn font-mono text-xs font-extrabold uppercase px-3.5 py-2 bg-neo-card hover:bg-white cursor-pointer">
                            Rapor Audit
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
                        <p class="text-xs text-neo-muted">Belum ada menu yang cocok dengan kata kunci pencarian.</p>
                    </div>

                    <div id="detail-menu-scroll-footer" class="flex flex-col items-center gap-2 pt-2">
                        <div id="detail-menu-sentinel" class="w-full h-2" aria-hidden="true"></div>
                        <div id="detail-menu-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                            <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                            Memuat menu lainnya...
                        </div>
                        <button type="button" id="btn-load-more-menu" class="hidden neo-btn neo-btn-outline">
                            Muat Menu Lainnya
                        </button>
                        <p id="detail-menu-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                            Semua menu telah ditampilkan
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
                            <div>
                                <span class="neo-label">Rating Bintang</span>
                                <div id="star-picker-create" class="flex items-center gap-1.5">
                                    @for($s = 1; $s <= 5; $s++)
                                        <button type="button" data-star="{{ $s }}"
                                                class="star-btn w-9 h-9 border-2 border-neo-ink font-black text-base bg-amber-300 cursor-pointer">
                                            ★
                                        </button>
                                    @endfor
                                    <span id="star-label-create" class="font-mono text-xs font-extrabold ml-2">(5 / 5)</span>
                                </div>
                                <input type="hidden" name="rating_bintang" id="input-rating-create" value="5">
                                <span id="error-rating_bintang" class="field-error"></span>
                            </div>

                            <div>
                                <label for="input-isi-ulasan" class="neo-label">Komentar Ulasan</label>
                                <textarea id="input-isi-ulasan" name="isi_ulasan" rows="3"
                                          placeholder="Bagikan pengalaman rasa, kebersihan, dan pelayanan gerai ini..."
                                          class="neo-input"></textarea>
                                <span id="error-isi_ulasan" class="field-error"></span>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" id="btn-submit-ulasan" class="neo-btn neo-btn-primary">
                                    Kirim Ulasan &rarr;
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Guest CTA to Login for Review --}}
                    <div id="review-guest-cta" class="hidden border-2 border-neo-ink bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs font-semibold text-neo-muted">
                            Ingin menulis ulasan dan memberi rating untuk gerai ini? Masuk menggunakan akun Pengguna Anda.
                        </p>
                        <a href="{{ route('login') }}" class="neo-btn neo-btn-primary shrink-0">
                            Masuk untuk Mengulas
                        </a>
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
                        <p class="text-xs text-neo-muted">Tidak ada ulasan untuk filter yang dipilih.</p>
                    </div>

                    <div id="detail-ulasan-scroll-footer" class="flex flex-col items-center gap-2 pt-2">
                        <div id="detail-ulasan-sentinel" class="w-full h-2" aria-hidden="true"></div>
                        <div id="detail-ulasan-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                            <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                            Memuat ulasan lainnya...
                        </div>
                        <button type="button" id="btn-load-more-ulasan" class="hidden neo-btn neo-btn-outline">
                            Muat Ulasan Lainnya
                        </button>
                        <p id="detail-ulasan-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                            Semua ulasan telah ditampilkan
                        </p>
                    </div>
                </div>

                {{-- TAB 3: RAPOR AUDIT 4 PILAR --}}
                <div id="panel-audit" class="hidden p-4 sm:p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="audit-pillars-grid"></div>
                    <div class="border-2 border-neo-ink bg-white p-4">
                        <p class="font-mono text-xs font-black uppercase tracking-wider mb-1">Catatan Rekomendasi Asesor</p>
                        <p id="audit-rekomendasi" class="text-sm text-neo-muted leading-relaxed">-</p>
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
                    <div id="star-picker-edit" class="flex items-center gap-1.5">
                        @for($s = 1; $s <= 5; $s++)
                            <button type="button" data-star="{{ $s }}"
                                    class="star-edit-btn w-9 h-9 border-2 border-neo-ink font-black text-base bg-amber-300 cursor-pointer">
                                ★
                            </button>
                        @endfor
                        <span id="star-label-edit" class="font-mono text-xs font-extrabold ml-2">(5 / 5)</span>
                    </div>
                    <input type="hidden" name="rating_bintang" id="edit-rating-input" value="5">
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
