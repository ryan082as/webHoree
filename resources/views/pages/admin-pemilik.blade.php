@extends('layouts.app')

@section('title', 'Kelola Pemilik UMKM — petaRasa Admin')
@section('page', 'admin-pemilik')

@section('content')
    <div id="admin-loading" class="neo-card p-6 space-y-4">
        <div class="h-6 w-1/3 skeleton-pulse"></div>
        <div class="h-40 w-full skeleton-pulse border-2 border-neo-ink"></div>
    </div>

    <div id="admin-error" class="hidden neo-card p-8 text-center">
        <p class="font-mono text-sm font-black uppercase text-red-700 mb-1">Gagal Memuat Data Pemilik UMKM</p>
        <p id="admin-error-msg" class="text-sm text-neo-muted mb-4">Terjadi kesalahan saat menghubungi server.</p>
        <button type="button" id="btn-retry-admin" class="neo-btn neo-btn-primary">Coba Lagi</button>
    </div>

    <div id="admin-content" class="hidden space-y-6">
        {{-- Header Panel --}}
        <section class="neo-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="neo-badge bg-neo-mint mb-2">Panel Administrator</span>
                <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight">Kelola Pemilik UMKM</h1>
                <p class="text-xs sm:text-sm text-neo-muted mt-1">
                    Tambah, ubah, atau hapus akun pemilik UMKM (Nama UMKM, Email, dan Kata Sandi). Gerai otomatis dibuat saat akun ditambahkan.
                </p>
            </div>
            <button type="button" id="btn-open-add-owner" class="neo-btn neo-btn-primary shrink-0">
                + Tambah Pemilik UMKM
            </button>
        </section>

        {{-- Search & Scroll-Paginated Table --}}
        <section class="neo-card overflow-hidden">
            <div class="p-4 sm:p-5 border-b-2 border-neo-ink bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex-1">
                    <label for="admin-owner-search" class="sr-only">Cari nama UMKM atau email</label>
                    <input id="admin-owner-search" type="search"
                           placeholder="Cari berdasarkan nama UMKM atau alamat email..."
                           class="neo-input">
                </div>
                <span id="admin-owner-counter" class="font-mono text-xs font-extrabold uppercase text-neo-muted shrink-0">
                    Total: 0 Pemilik
                </span>
            </div>

            <div class="p-4 sm:p-5 space-y-4">
                <div class="overflow-x-auto border-2 border-neo-ink bg-white">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b-2 border-neo-ink bg-neo-surface font-mono text-[11px] font-black uppercase tracking-wider">
                                <th class="py-3 px-4">Nama UMKM</th>
                                <th class="py-3 px-4">Email Akun</th>
                                <th class="py-3 px-4 hidden md:table-cell">Status Gerai</th>
                                <th class="py-3 px-4 hidden sm:table-cell">Menu / Ulasan</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="admin-owner-tbody" class="divide-y-2 divide-neo-ink/15 text-sm"></tbody>
                    </table>
                </div>

                <div id="admin-owner-empty" class="hidden p-8 text-center border-2 border-neo-ink bg-white">
                    <p class="font-mono text-xs font-black uppercase mb-1">Pemilik UMKM Tidak Ditemukan</p>
                    <p class="text-xs text-neo-muted">Belum ada data pemilik UMKM yang cocok dengan pencarian Anda.</p>
                </div>

                {{-- Scroll Pagination Footer --}}
                <div class="flex flex-col items-center gap-2 pt-2">
                    <div id="admin-owner-sentinel" class="w-full h-2" aria-hidden="true"></div>
                    <div id="admin-owner-loading" class="hidden items-center gap-2 font-mono text-xs font-bold uppercase text-neo-muted">
                        <span class="w-4 h-4 border-2 border-neo-ink border-t-neo-mint rounded-full animate-spin inline-block"></span>
                        Memuat daftar pemilik lainnya...
                    </div>
                    <button type="button" id="btn-admin-load-more" class="hidden neo-btn neo-btn-outline">
                        Muat Lebih Banyak
                    </button>
                    <p id="admin-owner-end" class="hidden font-mono text-[11px] font-bold uppercase text-neo-muted">
                        Semua pemilik UMKM telah ditampilkan
                    </p>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal: Tambah / Edit Pemilik UMKM (HANYA Nama UMKM, Email, Password) --}}
    <div id="modal-owner" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="neo-card w-full max-w-md p-5 sm:p-6">
            <h3 id="modal-owner-title" class="font-mono text-sm font-black uppercase tracking-wider mb-1">
                Tambah Pemilik UMKM
            </h3>
            <p id="modal-owner-subtitle" class="text-xs text-neo-muted mb-4">
                Atur Nama UMKM, Email login, dan Kata Sandi pemilik gerai.
            </p>

            <form id="form-owner" class="space-y-3.5" novalidate>
                <input type="hidden" id="owner-edit-id">

                <div>
                    <label for="owner-nama-umkm" class="neo-label">Nama UMKM</label>
                    <input id="owner-nama-umkm" name="nama_umkm" type="text" placeholder="Contoh: Warung Soto UMM" class="neo-input">
                    <span id="error-owner-nama_umkm" class="field-error"></span>
                </div>

                <div>
                    <label for="owner-email" class="neo-label">Email</label>
                    <input id="owner-email" name="email" type="email" placeholder="pemilik@petarasa.id" class="neo-input">
                    <span id="error-owner-email" class="field-error"></span>
                </div>

                <div>
                    <label for="owner-password" class="neo-label">Password</label>
                    <input id="owner-password" name="password" type="password" placeholder="Minimal 6 karakter" class="neo-input">
                    <span id="owner-password-hint" class="hidden text-[11px] text-neo-muted block mt-1">
                        Kosongkan jika tidak ingin mengganti password saat ini.
                    </span>
                    <span id="error-owner-password" class="field-error"></span>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t-2 border-neo-ink/15">
                    <button type="button" id="btn-cancel-owner" class="neo-btn neo-btn-outline">Batal</button>
                    <button type="submit" id="btn-save-owner" class="neo-btn neo-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
