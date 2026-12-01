@extends('layouts.public')

@section('title', $category->name.' — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <a href="{{ route('categories.index') }}" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500 transition hover:text-dwiguna-dark">← Semua Kategori</a>
            <div class="mt-6 flex items-start gap-4">
                <span class="flex h-12 w-12 items-center justify-center border text-lg font-semibold" style="border-color: {{ $category->color }}40; color: {{ $category->color }}; background-color: {{ $category->color }}12">{{ mb_substr($category->name, 0, 1) }}</span>
                <div>
                    <h1 class="font-display text-4xl leading-tight text-charcoal sm:text-5xl">{{ $category->name }}</h1>
                    <p class="mt-3 max-w-2xl text-[15px] leading-7 text-stone-600">{{ $category->description }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <x-event-card :event="$event" />
            @empty
                <p class="col-span-full border border-dashed border-stone-300 bg-white p-10 text-center text-sm text-stone-500">Belum ada event pada kategori ini.</p>
            @endforelse
        </div>
        <div class="mt-10">{{ $events->links() }}</div>
    </div>
@endsection
