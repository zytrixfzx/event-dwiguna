@extends('layouts.public')

@section('title', 'Cek Tiket — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Cek Tiket</p>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Cek status tiket Anda.</h1>
            <p class="mt-4 text-[15px] leading-7 text-stone-600">Masukkan kode registrasi dan email yang digunakan saat mendaftar.</p>
        </div>
    </section>

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-12">
        @if (session('status'))<div class="mb-5 border-l-2 border-dwiguna bg-orange-50 px-4 py-3 text-sm text-orange-900">{{ session('status') }}</div>@endif
        @if (isset($error))<div class="mb-5 border-l-2 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-900">{{ $error }}</div>@endif

        <form method="POST" action="{{ route('tickets.verify') }}" class="border border-stone-200 bg-white p-6 sm:p-8">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="code" class="mb-1.5 block text-sm font-medium text-charcoal">Kode Registrasi</label>
                    <input id="code" name="code" value="{{ old('code') }}" required placeholder="DWG-2026-XXXXXXXX" class="w-full border border-stone-300 px-3.5 py-2.5 text-sm uppercase outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    @error('code')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-charcoal">Email Pendaftar</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="w-full border border-stone-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    @error('email')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="mt-6 bg-dwiguna px-6 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Cek Tiket</button>
        </form>

        @if (isset($result) && $result)
            <div class="mt-8 border border-stone-200 bg-white p-6 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 pb-5">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-dwiguna-dark">Tiket Ditemukan</p>
                        <h2 class="mt-2 font-display text-3xl text-charcoal">{{ $result['event'] }}</h2>
                    </div>
                    <form method="POST" action="{{ route('tickets.download') }}">
                        @csrf
                        <input type="hidden" name="code" value="{{ $result['code'] }}">
                        <input type="hidden" name="email" value="{{ old('email', request('email')) }}">
                        <button type="submit" class="border border-stone-300 px-4 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Unduh PDF</button>
                    </form>
                </div>
                <dl class="mt-5 grid gap-x-8 gap-y-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Kode Registrasi</dt><dd class="mt-1 font-semibold text-charcoal">{{ $result['code'] }}</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Peserta</dt><dd class="mt-1 text-charcoal">{{ $result['participant'] }}</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Status Pendaftaran</dt><dd class="mt-1 text-charcoal">{{ $result['registrationStatus'] }}</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Status Tiket</dt><dd class="mt-1 text-charcoal">{{ $result['ticketStatus'] }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Waktu & Lokasi</dt><dd class="mt-1 text-charcoal">{{ $result['startsAt'] }} WIB<br>{{ $result['venue'] }}</dd></div>
                    @if ($result['certificateStatus'])
                        <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Sertifikat</dt><dd class="mt-1 text-charcoal">{{ $result['certificateStatus'] }}</dd></div>
                    @endif
                </dl>
            </div>
        @endif

        <p class="mt-8 text-center text-sm text-stone-500">Belum mendaftar? <a href="{{ route('events.index') }}" class="font-medium text-dwiguna-dark hover:underline">Jelajahi event tersedia</a>.</p>
    </div>
@endsection
