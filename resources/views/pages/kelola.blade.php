@extends('layouts.app')

@section('title', 'Kelola Toko — petaRasa Pemilik UMKM')
@section('page', 'kelola')

@section('content')
    {{-- Skeleton while checking role & loading store --}}
    <div id="kelola-loading" class="neo-card p-6 space-y-4">
        <div class="h-6 w-1/3 skeleton-pulse"></div>
        <div class="h-24 w-full skeleton-pulse border-2 border-neo-ink"></div>
    </div>

    {{-- Error / Forbidden State --}}
    <div id="kelola-error" class="hidden neo-card p-8 text-center">
        <p class="font-mono text-sm font-black uppercase text-red-700 mb-1">Akses Kelola Toko Gagal</p>
        <p id="kelola-error-msg" class="text-sm text-neo-muted mb-4">Terjadi kesalahan saat memuat data gerai Anda.</p>
        <button type="button" id="btn-retry-kelola" class="neo-btn neo-btn-primary">Coba Lagi</button>
    </div>

    {{-- Main Kelola Toko Content --}}
    <div id="kelola-content" class="hidden space-y-6">
        {{-- Store Overview Card --}}
        <section class="neo-card p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 min-w-0">
                    <img id="kelola-foto" src="" alt="Foto Gerai"
                         class="w-24 h-24 object-cover border-2 border-neo-ink bg-neo-surface shrink-0">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span id="kelola-status-badge" class="neo-badge bg-neo-mint-soft">-</span>
                            <span id="kelola-kategori-badge" class="neo-badge bg-white">-</span>
                            <span id="kelola-skor-badge" class="neo-badge bg-amber-100">Skor Audit: -</span>
                        </div>
                        <h1 id="kelola-nama-usaha" class="text-xl sm:text-2xl font-black uppercase tracking-tight break-words">-</h1>
                        <p id="kelola-meta-line" class="font-mono text-xs font-bold text-neo-muted mt-1">-</p>
                        <p id="kelola-alamat" class="text-xs font-medium mt-1 text-neo-ink">-</p>
                    </div>
                </div>

                {{-- 4 Main Store Actions --}}
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5 shrink-0">
                    <button type="button" id="btn-toggle-status" class="neo-btn neo-btn-outline">
                        Ubah Status
                    </button>
                    <button type="button" id="btn-open-edit-toko" class="neo-btn neo-btn-outline">
                        Edit Toko
                    </button>
                    <button type="button" id="btn-open-ulasan-modal" class="neo-btn neo-btn-outline">
                        Ulasan (<span id="kelola-ulasan-count">0</span>)
                    </button>
                    <button type="button" id="btn-open-add-menu" class="neo-btn neo-btn-primary">
                        + Tambah Menu
                    </button>
                </div>
            </div>
        </section>

        {{-- Menu Management Table with Search, Sort, & Scroll Pagination --}}
        <section class="neo-card overflow-hidden">
            <div class="p-4 sm:p-5 border-b-2 border-neo-ink bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-mono text-sm font-black uppercase tracking-wider">
                        Daftar Menu Gerai (<span id="kelola-menu-total">0</span>)
                    </h2>
                    <p class="text-xs text-neo-muted mt-0.5">
                        Kelola seluruh menu secara asinkron. Scroll ke bawah untuk memuat halaman menu berikutnya.
                    </p>
                </div>

                <div class="inline-flex border-2 border-neo-ink bg-neo-card self-start sm:self-auto" role="group">
                    <button type="button" data-menu-sort="default"
                            class="kelola-sort-btn font-mono text-[11px] font-black uppercase px-3 py-1.5 border-r-2 border-neo-ink bg-neo-mint cursor-pointer">
                        Semua
                    </button>
                    <button type="button" data-menu-sort="termurah"
                            class="kelola-sort-btn font-mono text-[11px] font-extrabold uppercase px-3 py-1.5 border-r-2 border-neo-ink bg-neo-card hover:bg-white cursor-pointer">
                        Termurah
                    </button>
                    <button type="button" data-menu-sort="termahal"
                            class="kelola-sort-btn font-mono text-[11px] font-extrabold uppercase px-3 py-1.5 bg-neo-card hover:bg-white cursor-pointer">
                        Termahal
                    </button>
                </div>
            </div>

            <div class="p-4 sm:p-5 space-y-4">
                <input id="kelola-menu-search" type="search" placeholder="Cari menu di toko Anda..."
                       class="neo-input">

                <div id="kelola-menu-list" class="divide-y-2 divide-neo-ink/15 border-2 border-neo-ink bg-white"></div>

                <div id="kelola-menu-empty" class="hidden p-8 text-center border-2 border-neo-ink bg-white">
                    <p class="font-mono text-xs font-black uppercase mb-1">Belum Ada Menu</p>
                    <p class="text-xs text-neo-muted mb-3">Tambahkan menu pertama untuk gerai Anda atau ubah kata kunci pencarian.</p>
                    <button type="button" id="btn-empty-add-menu" class="neo-btn neo-btn-primary">+ Tambah Menu</button>
                </div>

                <div id="kelola-menu-scroll-footer" class="flex flex-col items-center gap-2 pt-2">
                    <div id="kelola-menu-sentinel" class="w-full h-2" aria-hidden="true"></div>
                    <div id="kelola-menu-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                        <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                        Memuat menu lainnya...
                    </div>
                    <button type="button" id="btn-kelola-load-more-menu" class="hidden neo-btn neo-btn-outline">
                        Muat Menu Lainnya
                    </button>
                    <p id="kelola-menu-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                        Semua menu telah ditampilkan
                    </p>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal: Edit Profil & Foto Toko (FormData + _method=PATCH + Nominatim Geocoding) --}}
    <div id="modal-edit-toko" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="neo-card w-full max-w-xl max-h-[92vh] overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h3 class="font-mono text-sm font-black uppercase tracking-wider">Edit Profil &amp; Foto Toko</h3>
                <button type="button" id="btn-close-edit-toko" class="neo-btn neo-btn-outline !px-2.5 !py-1">&times;</button>
            </div>

            <form id="form-edit-toko" class="space-y-3.5" novalidate>
                <div>
                    <label for="edit-toko-nama-usaha" class="neo-label">Nama UMKM (Dikelola Admin)</label>
                    <input id="edit-toko-nama-usaha" type="text" readonly
                           class="neo-input !bg-neo-surface !text-neo-muted cursor-not-allowed">
                    <span class="text-[11px] text-neo-muted">Hubungi Admin petaRasa jika ingin mengubah nama resmi UMKM.</span>
                </div>

                {{-- Upload Foto FormData --}}
                <div>
                    <label for="edit-toko-foto" class="neo-label">Foto Gerai (JPG, PNG, WEBP • Maks 2 MB)</label>
                    <div class="flex items-center gap-3">
                        <img id="edit-toko-foto-preview" src="" alt="Preview Foto"
                             class="w-20 h-20 object-cover border-2 border-neo-ink bg-neo-surface shrink-0">
                        <div class="flex-1">
                            <input id="edit-toko-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"
                                   class="neo-input !p-1.5 text-xs">
                            <span id="error-toko-foto" class="field-error"></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit-toko-pemilik" class="neo-label">Nama Pemilik</label>
                        <input id="edit-toko-pemilik" name="nama_pemilik" type="text" class="neo-input">
                        <span id="error-toko-nama_pemilik" class="field-error"></span>
                    </div>
                    <div>
                        <label for="edit-toko-kategori" class="neo-label">Kategori Kuliner</label>
                        <select id="edit-toko-kategori" name="kategori" class="neo-input cursor-pointer">
                            @foreach($kategoriList as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                        <span id="error-toko-kategori" class="field-error"></span>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="edit-toko-lokasi" class="neo-label !mb-0">Alamat Lokasi Gerai</label>
                        <button type="button" id="btn-geocode-alamat"
                                class="font-mono text-[10px] font-black uppercase px-2 py-1 border border-neo-ink bg-neo-mint hover:bg-[#46a88c] cursor-pointer">
                            Cari Koordinat Otomatis
                        </button>
                    </div>
                    <input id="edit-toko-lokasi" name="lokasi_kota" type="text" class="neo-input">
                    <span id="error-toko-lokasi_kota" class="field-error"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="edit-toko-lat" class="neo-label">Latitude</label>
                        <input id="edit-toko-lat" name="latitude" type="number" step="any" class="neo-input">
                        <span id="error-toko-latitude" class="field-error"></span>
                    </div>
                    <div>
                        <label for="edit-toko-lng" class="neo-label">Longitude</label>
                        <input id="edit-toko-lng" name="longitude" type="number" step="any" class="neo-input">
                        <span id="error-toko-longitude" class="field-error"></span>
                    </div>
                    <div>
                        <label for="edit-toko-tahun" class="neo-label">Tahun Berdiri</label>
                        <input id="edit-toko-tahun" name="tahun_berdiri" type="number" class="neo-input">
                        <span id="error-toko-tahun_berdiri" class="field-error"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-toko-buka" class="neo-label">Jam Buka (HH:MM)</label>
                        <input id="edit-toko-buka" name="jam_buka" type="text" placeholder="08:00" class="neo-input">
                        <span id="error-toko-jam_buka" class="field-error"></span>
                    </div>
                    <div>
                        <label for="edit-toko-tutup" class="neo-label">Jam Tutup (HH:MM)</label>
                        <input id="edit-toko-tutup" name="jam_tutup" type="text" placeholder="21:00" class="neo-input">
                        <span id="error-toko-jam_tutup" class="field-error"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1 text-xs font-mono font-bold">
                    <label class="flex items-center gap-2 border border-neo-ink bg-white px-2.5 py-2 cursor-pointer">
                        <input type="checkbox" id="edit-toko-halal" name="sertifikat_halal" class="w-4 h-4">
                        Sertifikat Halal
                    </label>
                    <label class="flex items-center gap-2 border border-neo-ink bg-white px-2.5 py-2 cursor-pointer">
                        <input type="checkbox" id="edit-toko-pirt" name="izin_pirt_bpom" class="w-4 h-4">
                        Izin P-IRT / BPOM
                    </label>
                    <label class="flex items-center gap-2 border border-neo-ink bg-white px-2.5 py-2 cursor-pointer">
                        <input type="checkbox" id="edit-toko-online" name="terdaftar_online_food" class="w-4 h-4">
                        Online Food
                    </label>
                    <label class="flex items-center gap-2 border border-neo-ink bg-white px-2.5 py-2 cursor-pointer">
                        <input type="checkbox" id="edit-toko-qris" name="adopsi_qris" class="w-4 h-4">
                        Pembayaran QRIS
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t-2 border-neo-ink/15">
                    <button type="button" id="btn-cancel-edit-toko" class="neo-btn neo-btn-outline">Batal</button>
                    <button type="submit" id="btn-save-edit-toko" class="neo-btn neo-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Tambah / Edit Menu --}}
    <div id="modal-menu" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="neo-card w-full max-w-md p-5 sm:p-6">
            <h3 id="modal-menu-title" class="font-mono text-sm font-black uppercase tracking-wider mb-4">Tambah Menu Baru</h3>
            <form id="form-menu" class="space-y-3.5" novalidate>
                <input type="hidden" id="menu-edit-id">
                <div>
                    <label for="menu-nama" class="neo-label">Nama Menu</label>
                    <input id="menu-nama" name="nama" type="text" placeholder="Contoh: Es Kopi Susu Gula Aren" class="neo-input">
                    <span id="error-menu-nama" class="field-error"></span>
                </div>
                <div>
                    <label for="menu-harga" class="neo-label">Harga (Rp)</label>
                    <input id="menu-harga" name="harga" type="number" min="500" step="500" placeholder="18000" class="neo-input">
                    <span id="error-menu-harga" class="field-error"></span>
                </div>
                <div>
                    <label for="menu-deskripsi" class="neo-label">Deskripsi Menu</label>
                    <textarea id="menu-deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi singkat bahan atau cita rasa..." class="neo-input"></textarea>
                    <span id="error-menu-deskripsi" class="field-error"></span>
                </div>
                <label class="flex items-center gap-2 border-2 border-neo-ink bg-white px-3 py-2 text-xs font-mono font-bold cursor-pointer">
                    <input type="checkbox" id="menu-favorit" name="is_favorit" class="w-4 h-4">
                    Tandai sebagai Menu Favorit
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" id="btn-cancel-menu" class="neo-btn neo-btn-outline">Batal</button>
                    <button type="submit" id="btn-save-menu" class="neo-btn neo-btn-primary">Simpan Menu</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Kelola Ulasan & Balasan Resmi (Scroll Pagination) --}}
    <div id="modal-ulasan-owner" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="neo-card w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="p-4 sm:p-5 border-b-2 border-neo-ink bg-white flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-mono text-sm font-black uppercase tracking-wider">
                        Ulasan Pelanggan (<span id="owner-ulasan-total">0</span>)
                    </h3>
                    <p class="text-xs text-neo-muted">Balas ulasan atas nama gerai atau hapus ulasan yang tidak sesuai.</p>
                </div>
                <button type="button" id="btn-close-ulasan-owner" class="neo-btn neo-btn-outline !px-2.5 !py-1">&times;</button>
            </div>

            <div id="owner-ulasan-scroll-container" class="p-4 sm:p-5 overflow-y-auto space-y-3 flex-1 bg-neo-card">
                <div id="owner-ulasan-list" class="space-y-3"></div>
                <div id="owner-ulasan-empty" class="hidden p-6 text-center border-2 border-neo-ink bg-white text-xs font-mono font-bold uppercase text-neo-muted">
                    Belum ada ulasan masuk untuk gerai Anda.
                </div>
                <div class="flex flex-col items-center gap-2 pt-1">
                    <div id="owner-ulasan-sentinel" class="w-full h-2"></div>
                    <div id="owner-ulasan-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                        <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                        Memuat ulasan lainnya...
                    </div>
                    <button type="button" id="btn-owner-load-more-ulasan" class="hidden neo-btn neo-btn-outline">
                        Muat Ulasan Lainnya
                    </button>
                    <p id="owner-ulasan-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                        Semua ulasan telah ditampilkan
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
