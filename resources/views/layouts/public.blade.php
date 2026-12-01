<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Temukan event, daftar tanpa akun, dan simpan tiket QR Anda di EVENT DWIGUNA.">
    <title>@yield('title', 'EVENT DWIGUNA — Temukan event berikutnya')</title>
    @vite(['resources/css/app.css', 'resources/js/public.ts'])
    @stack('styles')
</head>
<body class="min-h-screen bg-white text-charcoal antialiased">
    <a href="#main-content" class="reference-skip-link">Lewati ke konten</a>

    <div class="reference-newsbar">
        <div class="reference-newsbar-label"><span aria-hidden="true">●</span> EVENT TERBARU</div>
        <div class="reference-newsbar-window">
            <div class="reference-newsbar-track">
                <a href="{{ route('events.index') }}">Temukan event pilihan dan daftar dengan mudah tanpa akun.</a>
                <span aria-hidden="true">•</span>
                <a href="{{ route('tickets.check') }}">Tiket QR dan informasi kehadiran tersedia melalui EVENT DWIGUNA.</a>
                <span aria-hidden="true">•</span>
                <a href="{{ route('events.index') }}">Jelajahi agenda event terbaru.</a>
            </div>
        </div>
    </div>

    <header class="reference-header" x-data="{ mobileOpen: false }">
        <div class="reference-header-inner">
            <a href="{{ route('home') }}" class="reference-brand" aria-label="EVENT DWIGUNA, beranda">
                <span class="reference-brand-mark"><img src="{{ asset('images/school/logo.png') }}" alt="" class="h-full w-full rounded-full object-contain"></span>
                <span class="reference-brand-copy">
                    <strong>EVENT DWIGUNA</strong>
                    <small>Temukan · Daftar · Hadir</small>
                </span>
            </a>
            <div class="reference-socials" aria-label="Akses cepat">
                <a href="{{ route('events.index') }}" aria-label="Jelajah event">E</a>
                <a href="{{ route('tickets.check') }}" aria-label="Cek tiket">T</a>
            </div>
            <div class="reference-clock"><b>EVENT</b><span>·</span><b>DWIGUNA</b></div>
        </div>
    </header>

    <nav class="reference-navbar" aria-label="Navigasi utama" x-data="{ mobileOpen: false }">
        <div class="reference-navbar-inner">
            <ul class="reference-nav-list">
                <li><a href="{{ route('home') }}" @class(['reference-nav-active' => request()->routeIs('home')])>Beranda</a></li>
                <li><a href="{{ route('about') }}" @class(['reference-nav-active' => request()->routeIs('about')])>Tentang Kami</a></li>
                <li><a href="{{ route('events.index') }}" @class(['reference-nav-active' => request()->routeIs('events.*')])>Jelajah Event</a></li>
                <li><a href="{{ route('information.index') }}" @class(['reference-nav-active' => request()->routeIs('information.*')])>Informasi</a></li>
                <li><a href="{{ route('tickets.check') }}" @class(['reference-nav-active' => request()->routeIs('tickets.*')])>Cek Tiket</a></li>
                <li><a href="{{ route('login') }}">Admin</a></li>
            </ul>

            <button type="button" class="reference-mobile-toggle" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen.toString()" aria-controls="reference-mobile-menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                Menu
            </button>
        </div>
        <div id="reference-mobile-menu" class="reference-mobile-menu" x-show="mobileOpen" x-cloak x-transition.opacity.duration.200ms>
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('about') }}">Tentang Kami</a>
            <a href="{{ route('events.index') }}">Jelajah Event</a>
            <a href="{{ route('information.index') }}">Informasi</a>
            <a href="{{ route('tickets.check') }}">Cek Tiket</a>
            <a href="{{ route('login') }}">Masuk Admin</a>
        </div>
    </nav>

    <main id="main-content" @class(['premium-public' => request()->routeIs('home')])>
        @if (session('success') || session('error'))
            <div class="reference-flash">
                @if (session('success'))
                    <div class="reference-flash-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="reference-flash-error">{{ session('error') }}</div>
                @endif
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="reference-footer">
        <div class="reference-footer-inner">
            <div class="reference-footer-about">
                <a href="{{ route('home') }}" class="reference-footer-brand">
                    <span class="reference-brand-mark"><img src="{{ asset('images/school/logo.png') }}" alt="" class="h-full w-full rounded-full object-contain"></span>
                    <span class="reference-brand-copy"><strong>EVENT DWIGUNA</strong><small>Temukan · Daftar · Hadir</small></span>
                </a>
                <p>Temukan event, daftar tanpa akun, dan nikmati tiket QR dalam satu platform.</p>
            </div>
            <div>
                <h2>Jelajahi</h2>
                <a href="{{ route('events.index') }}">Semua event</a>
                <a href="{{ route('information.index') }}">Informasi</a>
            </div>
            <div>
                <h2>Tiket</h2>
                <a href="{{ route('tickets.check') }}">Temukan tiket</a>
                <a href="{{ route('school.contact') }}">Hubungi kami</a>
            </div>
            <div>
                <h2>Pengelola</h2>
                <a href="{{ route('login') }}">Masuk admin</a>
            </div>
        </div>
        <p class="reference-footer-copy">© {{ now()->year }} EVENT DWIGUNA. Semua hak dilindungi.</p>
    </footer>

    @stack('scripts')
</body>
</html>
