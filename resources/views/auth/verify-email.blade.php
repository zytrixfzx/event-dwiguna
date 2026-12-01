@extends('layouts.auth')

@section('content')
    <h1 class="font-display text-xl text-charcoal">Verifikasi Email</h1>
    <p class="mt-2 text-sm leading-7 text-stone-500">Silakan verifikasi alamat email akun Anda sebelum mengakses fitur tertentu.</p>

    @if (session('status'))<div class="mt-4 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <button type="submit" class="w-full w-full bg-dwiguna px-4 py-3 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Kirim Ulang Email Verifikasi</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="w-full border border-stone-300 px-4 py-3 text-sm font-semibold text-stone-600 hover:bg-stone-50">Keluar</button>
    </form>
@endsection
