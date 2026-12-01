@extends('layouts.public')

@section('title', 'Hubungi Kami — EVENT DWIGUNA')

@section('content')
    <section class="bg-[#fff7ed]">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#e87524]">Bantuan & pertanyaan</p>
            <h1 class="mt-3 text-4xl font-extrabold tracking-tight text-charcoal sm:text-5xl">Hubungi tim EVENT DWIGUNA.</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-stone-600">Kirim pertanyaan seputar event, pendaftaran, tiket, absensi, atau sertifikat melalui formulir ini.</p>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">
        @if (session('success'))
            <div class="mb-6 border-l-4 border-dwiguna bg-orange-50 px-4 py-3 text-sm text-orange-900">{{ session('success') }}</div>
        @endif
        <form method="POST" action="{{ route('contact.store') }}" class="space-y-5 rounded-xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-charcoal">Nama Lengkap</label>
                    <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required class="w-full rounded-md border border-stone-300 px-3.5 py-3 text-sm outline-none transition focus:border-dwiguna focus:ring-2 focus:ring-orange-100">
                    @error('name')<p class="mt-1.5 text-xs text-orange-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold text-charcoal">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="w-full rounded-md border border-stone-300 px-3.5 py-3 text-sm outline-none transition focus:border-dwiguna focus:ring-2 focus:ring-orange-100">
                    @error('email')<p class="mt-1.5 text-xs text-orange-800">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="subject" class="mb-1.5 block text-sm font-semibold text-charcoal">Subjek</label>
                <input id="subject" name="subject" value="{{ old('subject') }}" required class="w-full rounded-md border border-stone-300 px-3.5 py-3 text-sm outline-none transition focus:border-dwiguna focus:ring-2 focus:ring-orange-100">
                @error('subject')<p class="mt-1.5 text-xs text-orange-800">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="message" class="mb-1.5 block text-sm font-semibold text-charcoal">Pesan</label>
                <textarea id="message" name="message" rows="6" required class="w-full rounded-md border border-stone-300 px-3.5 py-3 text-sm outline-none transition focus:border-dwiguna focus:ring-2 focus:ring-orange-100">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1.5 text-xs text-orange-800">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="rounded-md bg-dwiguna px-6 py-3 text-sm font-bold text-white transition hover:bg-dwiguna-dark">Kirim Pesan</button>
        </form>
    </section>
@endsection
