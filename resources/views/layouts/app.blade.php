<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="api-base-url" content="{{ url('/api') }}">
    <title>@yield('title', 'petaRasa — Petunjuk Pasti Kuliner Pilihan')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/petarasa-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-neo-bg text-neo-ink" data-page="@yield('page', 'beranda')">
    {{-- Sticky Top Neo-Brutalist Navbar --}}
    <header class="sticky top-0 z-40 bg-neo-card border-b-2 border-neo-ink">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 shrink-0 group">
                <img
                    src="{{ asset('images/petarasa-logo.png') }}"
                    alt="Logo petaRasa"
                    class="w-10 h-10 object-contain"
                >
                <div>
                    <span class="block text-base sm:text-lg font-black tracking-wider uppercase leading-none">PETARASA</span>
                    <span class="hidden sm:block font-mono text-[10px] font-bold text-neo-muted tracking-wide uppercase mt-0.5">
                        Kuliner UMKM Malang &amp; UMM
                    </span>
                </div>
            </a>

            {{-- Desktop Nav --}}
            <nav class="hidden md:flex items-center gap-2" aria-label="Navigasi Utama">
                <a href="{{ route('beranda') }}" data-nav="beranda"
                   class="font-mono text-xs font-extrabold uppercase tracking-wider px-3 py-2 border-2 border-transparent hover:border-neo-ink hover:bg-white transition">
                    Beranda
                </a>

                {{-- Menu khusus Pemilik UMKM (ditampilkan dinamis oleh JS sesuai role) --}}
                <a href="{{ route('kelola') }}" id="nav-kelola-desktop" data-nav="kelola"
                   class="hidden font-mono text-xs font-extrabold uppercase tracking-wider px-3 py-2 border-2 border-neo-ink bg-neo-mint shadow-[2px_2px_0_#111111] hover:bg-[#46a88c] transition">
                    Kelola Toko
                </a>

                {{-- Menu khusus Admin (ditampilkan dinamis oleh JS sesuai role) --}}
                <a href="{{ route('admin.pemilik') }}" id="nav-admin-desktop" data-nav="admin-pemilik"
                   class="hidden font-mono text-xs font-extrabold uppercase tracking-wider px-3 py-2 border-2 border-neo-ink bg-neo-mint shadow-[2px_2px_0_#111111] hover:bg-[#46a88c] transition">
                    Kelola Pemilik UMKM
                </a>

                <a href="{{ route('regulasi', ['slug' => 'halal']) }}" data-nav="regulasi"
                   class="font-mono text-xs font-extrabold uppercase tracking-wider px-3 py-2 border-2 border-transparent hover:border-neo-ink hover:bg-white transition">
                    Regulasi SOP
                </a>
            </nav>

            {{-- Auth / Account Controls --}}
            <div class="flex items-center gap-2">
                <div id="nav-auth-guest" class="flex items-center gap-2">
                    <a href="{{ route('login') }}" class="neo-btn neo-btn-primary">
                        Masuk / Daftar
                    </a>
                </div>

                <div id="nav-auth-user" class="hidden items-center gap-2">
                    <div class="hidden sm:flex flex-col items-end leading-tight mr-1">
                        <span id="nav-user-name" class="text-xs font-extrabold max-w-[140px] truncate">Pengguna</span>
                        <span id="nav-user-role" class="font-mono text-[10px] font-bold uppercase text-neo-muted">PENGGUNA</span>
                    </div>
                    <button type="button" id="btn-logout-desktop" class="neo-btn neo-btn-danger">
                        Keluar
                    </button>
                </div>

                {{-- Mobile Hamburger --}}
                <button type="button" id="btn-mobile-menu"
                        class="md:hidden neo-btn neo-btn-outline !px-2.5 !py-2"
                        aria-label="Buka menu navigasi" aria-expanded="false">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="square" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Collapsible Menu --}}
        <div id="mobile-nav-drawer" class="hidden md:hidden border-t-2 border-neo-ink bg-neo-surface px-4 py-3 space-y-2">
            <a href="{{ route('beranda') }}" class="block font-mono text-xs font-extrabold uppercase px-3 py-2 border-2 border-neo-ink bg-neo-card">
                Beranda
            </a>
            <a href="{{ route('kelola') }}" id="nav-kelola-mobile" class="hidden font-mono text-xs font-extrabold uppercase px-3 py-2 border-2 border-neo-ink bg-neo-mint">
                Kelola Toko
            </a>
            <a href="{{ route('admin.pemilik') }}" id="nav-admin-mobile" class="hidden font-mono text-xs font-extrabold uppercase px-3 py-2 border-2 border-neo-ink bg-neo-mint">
                Kelola Pemilik UMKM
            </a>
            <a href="{{ route('regulasi', ['slug' => 'halal']) }}" class="block font-mono text-xs font-extrabold uppercase px-3 py-2 border-2 border-neo-ink bg-neo-card">
                Regulasi SOP
            </a>
            <div id="mobile-user-info" class="hidden pt-2 border-t border-neo-ink/20 text-xs font-mono">
                Masuk sebagai: <strong id="mobile-user-label">-</strong>
            </div>
        </div>
    </header>

    {{-- Main Page Content --}}
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-auto border-t-2 border-neo-ink bg-neo-card">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-center sm:text-left">
            <p class="font-mono text-xs font-bold text-neo-ink uppercase tracking-wide">
                &copy; 2026 PETARASA UMKM &bull; PETUNJUK PASTI KULINER PILIHAN
            </p>
            <p class="font-mono text-[11px] font-semibold text-neo-muted">
                Pemrograman Web &bull; Laravel RESTful API + PHP Blade &bull; Informatika UMM
            </p>
        </div>
    </footer>

    {{-- Global Toast Notification Stack --}}
    <div id="toast-container"
         class="fixed bottom-4 right-4 z-50 flex flex-col gap-2.5 max-w-sm w-[calc(100%-2rem)] pointer-events-none"
         aria-live="polite"></div>

    {{-- Global Neo-Brutalist Confirmation Modal (Replaces window.confirm) --}}
    <div id="confirm-modal" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="neo-card w-full max-w-md p-5 sm:p-6">
            <h3 id="confirm-modal-title" class="font-mono text-sm font-black uppercase tracking-wider mb-2">
                Konfirmasi Tindakan
            </h3>
            <p id="confirm-modal-message" class="text-sm text-neo-muted leading-relaxed mb-5">
                Apakah Anda yakin ingin melanjutkan?
            </p>
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" id="confirm-modal-cancel" class="neo-btn neo-btn-outline">
                    Batal
                </button>
                <button type="button" id="confirm-modal-ok" class="neo-btn neo-btn-danger">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</body>
</html>
