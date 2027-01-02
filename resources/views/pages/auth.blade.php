@extends('layouts.app')

@section('title', 'Masuk / Daftar — petaRasa')
@section('page', 'auth')

@section('content')
    <div class="max-w-md mx-auto my-4">
        <div class="neo-card overflow-hidden">
            {{-- Header --}}
            <div class="p-6 pb-5 text-center bg-white border-b-2 border-neo-ink">
                <div class="w-16 h-16 mx-auto mb-3 border-2 border-neo-ink bg-neo-card flex items-center justify-center p-1.5">
                    <img src="{{ asset('images/petarasa-logo.png') }}" alt="Logo petaRasa" class="w-full h-full object-contain">
                </div>
                <h1 id="auth-heading" class="text-xl font-black uppercase tracking-wider">Masuk petaRasa</h1>
                <p id="auth-subheading" class="text-xs text-neo-muted mt-1">
                    Autentikasi akun Pengguna, Pemilik UMKM, atau Admin.
                </p>
            </div>

            {{-- Split Tab Bar (MASUK | DAFTAR) --}}
            <div class="grid grid-cols-2 border-b-2 border-neo-ink">
                <button type="button" id="tab-login"
                        class="font-mono text-xs font-black uppercase py-3 border-r-2 border-neo-ink bg-neo-mint cursor-pointer">
                    Masuk
                </button>
                <button type="button" id="tab-register"
                        class="font-mono text-xs font-extrabold uppercase py-3 bg-neo-surface hover:bg-white cursor-pointer">
                    Daftar Pengguna
                </button>
            </div>

            {{-- Form Body --}}
            <div class="p-6">
                <div id="auth-alert" class="hidden mb-4 p-3 border-2 border-red-700 bg-red-50 text-xs font-bold text-red-800"></div>

                <form id="form-auth" class="space-y-4" novalidate>
                    <div id="field-name-wrap" class="hidden">
                        <label for="auth-name" class="neo-label">Nama Lengkap</label>
                        <input id="auth-name" name="name" type="text" placeholder="Contoh: Ahmad Farhan" class="neo-input">
                        <span id="error-name" class="field-error"></span>
                    </div>

                    <div>
                        <label for="auth-email" class="neo-label">Alamat Email</label>
                        <input id="auth-email" name="email" type="email" placeholder="contoh@petarasa.id" class="neo-input" autocomplete="email">
                        <span id="error-email" class="field-error"></span>
                    </div>

                    <div>
                        <label for="auth-password" class="neo-label">Kata Sandi</label>
                        <div class="relative">
                            <input id="auth-password" name="password" type="password" placeholder="Minimal 6 karakter" class="neo-input pr-10" autocomplete="current-password">
                            <button type="button" id="btn-toggle-pw"
                                    aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neo-ink hover:text-neo-mint-dark cursor-pointer flex items-center justify-center">
                                <svg id="icon-pw-show" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="icon-pw-hide" class="hidden w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                        <span id="error-password" class="field-error"></span>
                    </div>

                    <button type="submit" id="btn-submit-auth" class="neo-btn neo-btn-primary w-full !py-3">
                        Masuk &rarr;
                    </button>
                </form>

                {{-- Demo Accounts Reference for Evaluators --}}
                <div class="mt-6 pt-4 border-t-2 border-neo-ink/15">
                    <p class="font-mono text-[11px] font-black uppercase tracking-wide mb-2">
                        Akun Uji (Sandi: <span class="bg-white px-1 border border-neo-ink">petarasa123</span>)
                    </p>
                    <div class="grid grid-cols-1 gap-1.5 text-[11px] font-mono">
                        <button type="button" data-quick-email="mahasiswa@petarasa.id"
                                class="quick-fill-btn text-left px-2.5 py-1.5 border border-neo-ink bg-white hover:bg-neo-mint/30 cursor-pointer flex justify-between">
                            <span><strong>Pengguna:</strong> mahasiswa@petarasa.id</span>
                            <span class="underline">Isi</span>
                        </button>
                        <button type="button" data-quick-email="kontainer@petarasa.id"
                                class="quick-fill-btn text-left px-2.5 py-1.5 border border-neo-ink bg-white hover:bg-neo-mint/30 cursor-pointer flex justify-between">
                            <span><strong>Pemilik UMKM:</strong> kontainer@petarasa.id</span>
                            <span class="underline">Isi</span>
                        </button>
                        <button type="button" data-quick-email="admin@petarasa.id"
                                class="quick-fill-btn text-left px-2.5 py-1.5 border border-neo-ink bg-white hover:bg-neo-mint/30 cursor-pointer flex justify-between">
                            <span><strong>Admin:</strong> admin@petarasa.id</span>
                            <span class="underline">Isi</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
