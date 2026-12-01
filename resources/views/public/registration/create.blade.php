@extends('layouts.public')

@section('title', 'Daftar: '.$event->title.' — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 sm:py-14">
            <a href="{{ route('events.show', $event) }}" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500 transition hover:text-dwiguna-dark">← Kembali ke detail event</a>
            <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Pendaftaran</p>
            <h1 class="mt-3 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Formulir pendaftaran</h1>
            <p class="mt-3 text-sm leading-7 text-stone-600">{{ $event->title }} · {{ $event->starts_at->translatedFormat('d F Y, H:i') }} WIB</p>
            <p class="mt-4 inline-flex rounded-full border border-orange-200 bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-800">Pendaftaran gratis</p>
        </div>
    </section>

    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-12">
        @if ($errors->any())
            <div class="mb-6 border-l-2 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                <p class="font-semibold">Mohon periksa kembali formulir Anda:</p>
                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('registration.store', $event) }}" x-data="{ submitting: false }" @submit="submitting = true" class="border border-stone-200 bg-white p-6 sm:p-8">
            @csrf
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Data Diri Peserta</p>
            <p class="mt-2 text-sm leading-7 text-stone-600">Isi dengan data yang benar. Tiket akan dikirim ke email yang Anda masukkan.</p>
            <div class="mt-7 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1.5 block text-sm font-medium text-charcoal">Nama Lengkap <span class="text-rose-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="w-full border border-stone-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    @error('name')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-charcoal">Email <span class="text-rose-600">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="w-full border border-stone-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    @error('email')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-medium text-charcoal">Nomor Telepon/WhatsApp <span class="text-rose-600">*</span></label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx" class="w-full border border-stone-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    @error('phone')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>
            </div>

            @if ($event->terms)
                <div class="mt-10 border-t border-stone-200 pt-8">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Ketentuan</p>
                    <div class="event-prose mt-3 max-h-52 overflow-y-auto border border-stone-200 bg-stone-50 p-4 text-sm">{!! \App\Support\HtmlSanitizer::sanitize($event->terms) !!}</div>
                </div>
            @endif

            <label class="mt-8 flex items-start gap-3 text-sm text-stone-600">
                <input type="checkbox" name="agree" value="1" class="mt-0.5 h-4 w-4 border-stone-300 text-dwiguna focus:ring-dwiguna/30" @checked(old('agree'))>
                <span>Saya menyetujui penggunaan data saya untuk keperluan administrasi event ini.</span>
            </label>
            @error('agree')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-stone-200 pt-6">
                <p class="text-xs leading-6 text-stone-500">Data Anda hanya digunakan untuk administrasi event ini.</p>
                <button type="submit" class="bg-dwiguna px-6 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark disabled:cursor-wait disabled:opacity-70" :disabled="submitting" x-text="submitting ? 'Memproses...' : 'Kirim Pendaftaran'">Kirim Pendaftaran</button>
            </div>
        </form>
    </div>
@endsection
