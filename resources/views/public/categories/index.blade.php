@extends('layouts.public')

@section('title', 'Kategori Event — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Kategori</p>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Jelajahi event berdasarkan kategori.</h1>
            <p class="mt-4 max-w-2xl text-[15px] leading-7 text-stone-600">Pilih bidang yang Anda minati untuk menemukan kegiatan yang relevan.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12">
        <div class="grid gap-px border border-stone-200 bg-stone-200 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($categories as $category)
                <a href="{{ route('categories.show', $category) }}" class="group bg-white p-6 transition hover:bg-stone-50">
                    <span class="inline-flex h-10 w-10 items-center justify-center border text-sm font-semibold" style="border-color: {{ $category->color }}40; color: {{ $category->color }}; background-color: {{ $category->color }}12">{{ mb_substr($category->name, 0, 1) }}</span>
                    <h2 class="mt-5 font-display text-2xl text-charcoal transition group-hover:text-dwiguna-dark">{{ $category->name }}</h2>
                    <p class="mt-2 line-clamp-2 text-sm leading-6 text-stone-500">{{ $category->description }}</p>
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">{{ $category->events_count }} event</p>
                </a>
            @empty
                <p class="col-span-full bg-white p-10 text-center text-sm text-stone-500">Belum ada kategori yang ditampilkan.</p>
            @endforelse
        </div>
    </div>
@endsection
