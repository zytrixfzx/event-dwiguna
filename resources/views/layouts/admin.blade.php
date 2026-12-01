<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard Admin — EVENT DWIGUNA')</title>
    @vite(['resources/css/app.css', 'resources/js/public.ts'])
    @stack('styles')
</head>
<body class="premium-admin min-h-screen bg-[#fff7ed] font-sans text-charcoal antialiased" x-data="{ sidebar: false }">
    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-50 w-64 transform border-r border-stone-200 bg-white text-stone-700 shadow-sm transition lg:static lg:translate-x-0" :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex h-16 items-center gap-3 border-b border-stone-200 px-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 font-display text-base font-semibold text-dwiguna-dark">DE</span>
                <div>
                    <p class="font-display text-lg leading-none text-charcoal">EVENT DWIGUNA</p>
                    <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-stone-500">Panel Admin</p>
                </div>
            </div>
            <nav class="h-[calc(100vh-8rem)] overflow-y-auto px-3 py-4 text-[13px]">
                @php
                    $navGroups = [
                        'Kelola' => [
                            ['admin.dashboard', 'Dashboard'],
                            ['admin.events.index', 'Event'],
                            ['admin.registrations.index', 'Pendaftaran'],
                            ['admin.tickets.index', 'Tiket'],
                            ['admin.scanner-accesses.index', 'Akses Scanner'],
                        ],
                    ];
                @endphp
                @foreach ($navGroups as $group => $links)
                    <p class="mb-1.5 mt-5 px-2 text-[10px] font-semibold uppercase tracking-[0.22em] text-stone-500 first:mt-0">{{ $group }}</p>
                    @foreach ($links as [$routeName, $label])
                        @php
                            $activePattern = match ($routeName) {
                                'profile.edit' => 'profile.*',
                                default => str_contains($routeName, '.index')
                                    ? str_replace('.index', '', $routeName).'.*'
                                    : $routeName.'.*',
                            };
                            $isActive = request()->routeIs($routeName) || request()->routeIs($activePattern);
                        @endphp
                        <a href="{{ route($routeName) }}" class="group mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2 transition duration-200 {{ $isActive ? 'bg-orange-50 text-dwiguna-dark' : 'text-stone-600 hover:bg-stone-100 hover:text-charcoal' }}">
                            <span class="h-4 w-px transition-colors duration-200 {{ $isActive ? 'bg-dwiguna' : 'bg-transparent group-hover:bg-stone-400' }}"></span>
                            <span class="transition-transform duration-200 {{ $isActive ? '' : 'group-hover:translate-x-0.5' }}">{{ $label }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="border-t border-stone-200 p-4">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-[13px] font-medium text-stone-600 transition hover:bg-orange-50 hover:text-dwiguna-dark"><span class="h-4 w-px bg-transparent"></span><span>Keluar</span></button>
            </form>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col" @click.away="sidebar = false">
            <header class="flex h-16 shrink-0 items-center justify-between border-b border-stone-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center border border-stone-200 text-stone-600 lg:hidden" @click="sidebar = !sidebar" aria-label="Buka menu">≡</button>
                    <div>
                        <h1 class="font-display text-2xl font-semibold leading-none text-charcoal">@yield('heading', 'Dashboard')</h1>
                        <p class="mt-1 hidden text-xs text-stone-500 sm:block">@yield('subheading', 'Kelola event, pendaftaran, tiket, dan akses scanner.')</p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" target="_blank" class="hidden text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500 transition hover:text-dwiguna-dark sm:block">Lihat website</a>
                    <div class="flex items-center gap-3 border-l border-stone-200 pl-4">
                        <span class="flex h-8 w-8 items-center justify-center border border-stone-200 bg-stone-50 text-xs font-semibold text-charcoal">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                        <div class="hidden sm:block"><p class="text-xs font-semibold text-charcoal">{{ auth()->user()->name }}</p><p class="text-[11px] text-stone-400">Administrator</p></div>
                    </div>
                </div>
            </header>

            <main class="animate-page-in flex-1 p-4 sm:p-6 lg:p-8">
                @if (session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.300ms x-init="setTimeout(() => show = false, 4000)" class="mb-5 border-l-2 border-dwiguna bg-orange-50 px-4 py-3 text-sm text-orange-900">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-5 border-l-2 border-stone-400 bg-stone-100 px-4 py-3 text-sm text-stone-800">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 border-l-2 border-stone-400 bg-stone-100 px-4 py-3 text-sm text-stone-800">
                        <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
