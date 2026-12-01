@extends('layouts.auth')

@section('content')
    <h1 class="font-display text-xl text-charcoal">Verifikasi Dua Faktor</h1>
    <p class="mt-1 text-sm text-stone-500">Masukkan kode dari aplikasi authenticator Anda.</p>

    @if ($errors->any())
        <div class="mt-4 bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('two-factor.login') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="code" class="mb-1.5 block text-sm font-medium text-charcoal">Kode 6 Digit</label>
            <input id="code" type="text" inputmode="numeric" name="code" autocomplete="one-time-code" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        </div>
        <div>
            <label for="recovery_code" class="mb-1.5 block text-sm font-medium text-charcoal">Atau Kode Pemulihan</label>
            <input id="recovery_code" type="text" name="recovery_code" class="w-full border border-stone-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        </div>
        <button type="submit" class="w-full w-full bg-dwiguna px-4 py-3 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Verifikasi</button>
    </form>
@endsection
