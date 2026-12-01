@extends('layouts.auth')

@section('content')
    <h1 class="font-display text-xl text-charcoal">Konfirmasi Kata Sandi</h1>
    <p class="mt-1 text-sm text-stone-500">Masukkan kata sandi Anda untuk melanjutkan aksi sensitif ini.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-charcoal">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="w-full w-full bg-dwiguna px-4 py-3 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Konfirmasi</button>
    </form>
@endsection
