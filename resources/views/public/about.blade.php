@extends('layouts.public')

@section('title', 'Tentang EVENT DWIGUNA')

@section('content')
    <section class="bg-[#fff7ed]">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#e87524]">Tentang Platform</p>
            <h1 class="mt-4 max-w-3xl text-4xl font-extrabold leading-tight tracking-tight text-charcoal sm:text-5xl">Satu alur sederhana untuk pengalaman event yang lebih baik.</h1>
            <p class="mt-5 max-w-2xl text-base leading-7 text-stone-600">EVENT DWIGUNA menghubungkan informasi kegiatan, pendaftaran peserta, tiket digital, absensi, dan sertifikat dalam satu platform.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16">
        <div class="grid gap-5 md:grid-cols-3">
            @foreach ([
                ['title' => 'Mudah diakses', 'text' => 'Pengunjung dapat melihat event dan mendaftar tanpa membuat akun.'],
                ['title' => 'Tiket terverifikasi', 'text' => 'Setiap peserta memperoleh QR unik yang divalidasi langsung oleh server.'],
                ['title' => 'Kehadiran lengkap', 'text' => 'Check-in dan check-out dicatat terpisah untuk mendukung penerbitan sertifikat.'],
            ] as $item)
                <article class="rounded-xl border border-stone-200 bg-white p-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-50 text-lg font-bold text-dwiguna-dark" aria-hidden="true">✓</span>
                    <h2 class="mt-4 text-lg font-bold text-charcoal">{{ $item['title'] }}</h2>
                    <p class="mt-2 text-sm leading-7 text-stone-600">{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-14 rounded-2xl bg-[#fff7ed] p-6 sm:p-9">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#e87524]">Alur peserta</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-charcoal">Dari daftar hingga menerima sertifikat.</h2>
            <ol class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    'Pilih event yang sedang membuka pendaftaran.',
                    'Isi nama, email, dan nomor WhatsApp Anda.',
                    'Simpan tiket QR yang dikirim ke email.',
                    'Lakukan check-in dan check-out agar sertifikat dapat diterbitkan.',
                ] as $index => $step)
                    <li class="border-t-2 border-dwiguna pt-4">
                        <span class="text-xs font-bold uppercase tracking-[0.14em] text-[#e87524]">Langkah 0{{ $index + 1 }}</span>
                        <p class="mt-2 text-sm leading-7 text-stone-600">{{ $step }}</p>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="mt-10 flex flex-wrap gap-3">
            <a href="{{ route('events.index') }}" class="rounded-md bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Jelajahi Event</a>
            <a href="{{ route('information.index') }}" class="rounded-md border border-stone-300 px-5 py-3 text-sm font-semibold text-stone-700 transition hover:border-dwiguna">Pusat Informasi</a>
        </div>
    </section>
@endsection
