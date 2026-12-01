<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Akun EVENT DWIGUNA')</title>
    @vite(['resources/css/app.css', 'resources/js/public.ts'])
</head>
<body class="min-h-screen bg-stone-100 font-sans text-charcoal antialiased">
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-8 flex items-center justify-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center border border-stone-300 bg-white font-display text-lg font-semibold text-dwiguna-dark">DE</span>
                <span>
                    <span class="block font-display text-2xl leading-none tracking-tight text-charcoal">EVENT DWIGUNA</span>
                    <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.24em] text-stone-500">Administrator</span>
                </span>
            </a>
            <div class="border border-stone-200 bg-white p-7 sm:p-8">
                @if ($errors->any())
                    <div class="mb-5 border-l-2 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert" aria-live="polite">
                        <p class="font-semibold">Periksa kembali data yang Anda masukkan.</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
            <p class="mt-6 text-center text-xs text-stone-400">© {{ now()->year }} EVENT DWIGUNA.</p>
        </div>
    </div>
</body>
</html>
