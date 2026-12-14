<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KasFlow — Kasir</title>
    @vite(['resources/css/kasir.css', 'resources/js/kasir.js'])
</head>
<body>
    {{-- Peran dan nama akun dipakai JavaScript untuk menampilkan fitur sesuai hak akses. --}}
    @php($isAdmin = auth()->user()->isAdmin())
    <script>
        window.KASFLOW_ROLE = @json(auth()->user()->role);
        window.KASFLOW_USER_NAME = @json(auth()->user()->name);
    </script>
    <div class="app-shell">
        {{-- Navigasi manajemen hanya ditampilkan untuk akun admin. --}}
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="#" data-page="dashboard">
                <span class="brand-mark">K</span>
                <span class="brand-copy"><strong>KasFlow</strong><small>POINT OF SALE</small></span>
            </a>
            <div class="workspace-label">WORKSPACE</div>
            <nav class="main-nav" aria-label="Navigasi utama">
                @if ($isAdmin)
                    <div class="nav-caption">MANAJEMEN</div>
                    <button class="nav-link" data-page="products"><span class="nav-icon">▤</span>Produk</button>
                    <button class="nav-link" data-page="categories"><span class="nav-icon">◈</span>Kategori</button>
                    <button class="nav-link active" data-page="reports"><span class="nav-icon">▥</span>Laporan</button>
                @else
                    <button class="nav-link active" data-page="dashboard"><span class="nav-icon">⌂</span>Dashboard</button>
                    <button class="nav-link" data-page="cashier"><span class="nav-icon">▣</span>Kasir <span class="nav-shortcut">F2</span></button>
                @endif
            </nav>
            <div class="sidebar-bottom">
                <button class="profile-summary" data-action="open-profile" type="button" aria-label="Buka profil akun">
                    <span class="avatar" data-profile-avatar>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="profile-copy"><strong data-profile-name>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                </button>
            </div>
        </aside>

        {{-- Konten halaman dirender dinamis oleh kasir.js di dalam area ini. --}}
        <main class="main-area">
            <header class="topbar">
                <div class="topbar-left"><button class="mobile-menu" id="mobile-menu" aria-label="Buka navigasi">☰</button><div class="breadcrumb">Workspace <span>/</span> <strong id="breadcrumb-current">Dashboard</strong></div></div>
                <div class="topbar-actions">
                    <label class="global-search"><span>⌕</span><input id="global-search" type="search" placeholder="Cari produk..."><kbd>Ctrl K</kbd></label>
                    <span class="topbar-divider"></span>
                    <button class="top-profile" data-action="open-profile" type="button" aria-label="Buka profil akun">
                        <span class="avatar avatar-small" data-profile-avatar>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span data-profile-name>{{ auth()->user()->name }}</span>
                    </button>
                </div>
            </header>
            <section id="page-content" class="page-content" aria-live="polite"></section>
        </main>
    </div>
    {{-- Elemen root untuk dialog, notifikasi, dan pesan sesi sementara. --}}
    <div id="modal-root"></div>
    <div id="toast-root" class="toast-root" aria-live="polite"></div>
    <div id="flash-message" data-message="{{ session('status') }}" hidden></div>
</body>
</html>
