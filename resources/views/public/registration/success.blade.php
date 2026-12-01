@extends('layouts.public')

@section('title', 'Pendaftaran Berhasil — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6">
        <div class="border border-stone-200 bg-white p-8 text-center sm:p-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-emerald-700">Pendaftaran Berhasil</p>
            <h1 class="mt-4 font-display text-4xl text-charcoal">Tiket Anda siap.</h1>
            <p class="mx-auto mt-4 max-w-xl text-sm leading-7 text-stone-600">Terima kasih, {{ $registration->name }}. Tiket digital Anda disiapkan untuk <strong class="font-medium text-charcoal">{{ $registration->email }}</strong>. Simpan QR code di bawah ini untuk keperluan check-in.</p>

            @if ($mailSimulated)
                <p class="mx-auto mt-3 max-w-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-900">Mode email simulasi aktif. Pesan belum dikirim ke penerima; tiket tetap dapat diunduh di halaman ini.</p>
            @endif

            <div class="mx-auto mt-8 max-w-sm border border-stone-200 bg-stone-50 p-6">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-stone-400">Kode Registrasi</p>
                <p class="mt-2 font-mono text-xl font-semibold tracking-wide text-dwiguna-dark">{{ $registration->code }}</p>
                @if ($qrCode)
                    <img src="{{ $qrCode }}" alt="QR code tiket {{ $registration->code }}" class="mx-auto mt-5 h-52 w-52 border border-stone-200 bg-white p-2">
                @endif
                <p class="mt-5 text-sm font-medium text-charcoal">{{ $registration->event->title }}</p>
                <p class="mt-1 text-xs leading-6 text-stone-500">{{ $registration->event->starts_at->translatedFormat('d F Y, H:i') }} WIB<br>{{ $registration->event->venue }}</p>
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <form method="POST" action="{{ route('tickets.download') }}">
                    @csrf
                    <input type="hidden" name="code" value="{{ $registration->code }}">
                    <input type="hidden" name="email" value="{{ $registration->email }}">
                    <button type="submit" class="bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Unduh Tiket PDF</button>
                </form>
                <a href="{{ route('events.show', $registration->event) }}" class="border border-stone-300 px-5 py-3 text-sm font-semibold text-charcoal transition hover:border-stone-400">Lihat Detail Event</a>
            </div>

            <p class="mt-8 text-xs leading-6 text-stone-500">Jika email tidak diterima dalam beberapa menit, periksa folder spam atau gunakan halaman <a href="{{ route('tickets.check') }}" class="font-medium text-dwiguna-dark hover:underline">Cek Tiket</a>.</p>
        </div>
    </div>
@endsection
