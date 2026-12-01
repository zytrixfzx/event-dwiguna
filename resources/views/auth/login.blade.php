@extends('layouts.auth')

@section('title', 'Masuk — EVENT DWIGUNA')

@section('content')
    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Selamat datang kembali</p>
    <h1 class="mt-3 font-display text-3xl font-semibold text-charcoal">Masuk Admin</h1>
    <p class="mt-2 text-sm leading-7 text-stone-500">Halaman ini khusus administrator EVENT DWIGUNA.</p>

    @if (session('status'))<div class="mt-5 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-charcoal">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-charcoal outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            @error('email')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-charcoal">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-charcoal outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            @error('password')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-center justify-between gap-4 text-sm">
            <label class="flex items-center gap-2 text-stone-600"><input type="checkbox" name="remember" class="h-4 w-4 border-stone-300 text-dwiguna focus:ring-dwiguna/30"> Ingat saya</label>
            @if ($canResetPassword)
                <a href="{{ route('password.request') }}" class="font-medium text-dwiguna-dark transition hover:text-charcoal">Lupa sandi?</a>
            @endif
        </div>
        <button type="submit" class="w-full bg-dwiguna px-4 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Masuk</button>
    </form>

    <p class="mt-7 border-t border-stone-200 pt-5 text-center text-xs text-stone-500"><a href="{{ route('home') }}" class="transition hover:text-dwiguna-dark">← Kembali ke website publik</a></p>
@endsection
