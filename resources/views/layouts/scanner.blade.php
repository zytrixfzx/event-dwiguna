<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scanner Tiket — EVENT DWIGUNA')</title>
    @vite(['resources/css/app.css', 'resources/js/public.ts'])
    @stack('styles')
</head>
<body class="min-h-screen bg-[#fff7ed] font-sans text-charcoal antialiased">
    <header class="border-b border-stone-200 bg-white text-charcoal">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 font-display text-base font-semibold text-dwiguna-dark">DE</span>
                <div>
                    <p class="font-display text-xl leading-none">Scanner Tiket</p>
                    <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-stone-400">EVENT DWIGUNA</p>
                </div>
            </div>
            <span class="rounded-full border border-orange-200 bg-orange-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-orange-800">Khusus Panitia</span>
        </div>
    </header>

    <main class="animate-page-in mx-auto max-w-3xl px-4 py-8 sm:px-6">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
