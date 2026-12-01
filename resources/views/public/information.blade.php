@extends('layouts.public')

@section('title', 'Informasi & FAQ — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Pusat Informasi</p>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Informasi & pertanyaan umum.</h1>
            <p class="mt-4 max-w-2xl text-[15px] leading-7 text-stone-600">Semua yang perlu Anda ketahui tentang pendaftaran, tiket, kehadiran, dan sertifikat.</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[.85fr_1.15fr]">
        <div class="space-y-0 divide-y divide-stone-200 border-y border-stone-200">
            @foreach ([
                ['title' => 'Cara Mendaftar', 'text' => 'Pilih event, klik Daftar Sekarang, lalu isi data diri. Tidak perlu membuat akun.'],
                ['title' => 'Tiket Digital', 'text' => 'Tiket berisi QR unik dikirim otomatis ke email Anda setelah pendaftaran berhasil.'],
                ['title' => 'Kehadiran', 'text' => 'Tunjukkan QR tiket kepada petugas scanner saat check-in dan check-out di lokasi acara.'],
                ['title' => 'Sertifikat', 'text' => 'Diterbitkan otomatis setelah kehadiran terverifikasi dan syarat event terpenuhi.'],
            ] as $item)
                <div class="py-5">
                    <h2 class="font-display text-2xl text-charcoal">{{ $item['title'] }}</h2>
                    <p class="mt-2 text-sm leading-7 text-stone-600">{{ $item['text'] }}</p>
                </div>
            @endforeach
        </div>

        <div x-data="{ open: null }">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">FAQ</p>
            <h2 class="mt-3 font-display text-3xl text-charcoal">Pertanyaan yang sering diajukan</h2>
            <div class="mt-6 divide-y divide-stone-200 border-y border-stone-200">
                @forelse ($faqs as $faq)
                    <div>
                        <button type="button" class="flex w-full items-start justify-between gap-4 py-4 text-left" @click="open === {{ $loop->index }} ? open = null : open = {{ $loop->index }}">
                            <span class="font-medium text-charcoal">{{ $faq->question }}</span>
                            <span class="text-stone-400" x-text="open === {{ $loop->index }} ? '−' : '+'">+</span>
                        </button>
                        <div class="pb-4 pr-8 text-sm leading-7 text-stone-600" x-show="open === {{ $loop->index }}" x-cloak x-transition.opacity.duration.150ms>{!! nl2br(e($faq->answer)) !!}</div>
                    </div>
                @empty
                    <p class="py-5 text-sm text-stone-500">Belum ada FAQ.</p>
                @endforelse
            </div>

            <div class="mt-8 border border-stone-200 bg-stone-50 p-6">
                <h3 class="font-display text-2xl text-charcoal">Tiket belum diterima?</h3>
                <p class="mt-2 text-sm leading-7 text-stone-600">Gunakan halaman Cek Tiket dengan kode registrasi dan email yang Anda gunakan saat mendaftar.</p>
                <a href="{{ route('tickets.check') }}" class="mt-4 inline-flex border-b border-dwiguna/40 pb-0.5 text-sm font-semibold text-dwiguna-dark transition hover:border-dwiguna hover:text-dwiguna-dark">Cek Tiket Sekarang</a>
            </div>
        </div>
    </div>
@endsection
