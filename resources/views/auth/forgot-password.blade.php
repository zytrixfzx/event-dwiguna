@extends('layouts.auth')

@section('content')
    <h1 class="font-display text-xl text-charcoal">Lupa Kata Sandi</h1>
    <p class="mt-1 text-sm text-stone-500">Kami akan mengirim tautan penggantian kata sandi ke email Anda.</p>

    @if (session('status'))<div class="mt-4 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-charcoal">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="w-full w-full bg-dwiguna px-4 py-3 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Kirim Tautan</button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-medium text-dwiguna-dark hover:underline">Kembali ke masuk</a></p>
@endsection
