@extends('layouts.auth')

@section('content')
    <h1 class="font-display text-xl text-charcoal">Atur Ulang Kata Sandi</h1>
    <p class="mt-1 text-sm text-stone-500">Masukkan kata sandi baru untuk akun Anda.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-charcoal">Email</label>
            <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required readonly class="w-full border border-stone-300 bg-stone-50 px-3 py-2.5 text-sm">
            @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-charcoal">Kata Sandi Baru</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password-confirmation" class="mb-1.5 block text-sm font-medium text-charcoal">Konfirmasi Kata Sandi</label>
            <input id="password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        </div>
        <button type="submit" class="w-full w-full bg-dwiguna px-4 py-3 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Simpan Kata Sandi</button>
    </form>
@endsection
