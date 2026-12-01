@extends('layouts.public')

@section('title', 'Jelajah Event — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Jelajah Event</p>
            <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_auto] lg:items-end">
                <div>
                    <h1 class="max-w-3xl font-display text-4xl leading-tight text-charcoal sm:text-5xl">Temukan kegiatan yang tepat untuk Anda.</h1>
                    <p class="mt-4 max-w-2xl text-[15px] leading-7 text-stone-600">Cari berdasarkan kata kunci, kategori, lokasi, tanggal, dan status pendaftaran.</p>
                </div>
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-stone-400">{{ $events->total() }} event ditemukan</p>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12" x-data="{ loading: false }">
        @if ($featuredEvent)
            <a href="{{ route('events.show', $featuredEvent) }}" class="group reveal mb-12 grid border border-stone-200 bg-white md:grid-cols-[1.1fr_.9fr]">
                <div class="aspect-[16/10] overflow-hidden bg-stone-100 md:aspect-auto md:min-h-[360px]">
                    @if ($featuredEvent->posterUrl())
                        <img src="{{ $featuredEvent->posterUrl() }}" alt="{{ $featuredEvent->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-stone-100 font-display text-6xl text-stone-300">DW</div>
                    @endif
                </div>
                <div class="flex flex-col justify-center p-7 sm:p-10">
                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-400">
                        <span class="text-dwiguna-dark">Event Unggulan</span>
                        @if ($featuredEvent->is_demo)
                            <span class="text-orange-800">Contoh demo</span>
                        @endif
                    </div>
                    <h2 class="mt-4 font-display text-3xl leading-tight text-charcoal transition group-hover:text-dwiguna-dark sm:text-4xl">{{ $featuredEvent->title }}</h2>
                    <p class="mt-4 line-clamp-3 text-sm leading-7 text-stone-600">{{ $featuredEvent->excerpt(180) }}</p>
                    <p class="mt-6 text-sm font-medium text-charcoal">{{ $featuredEvent->starts_at->translatedFormat('d F Y, H:i') }} WIB</p>
                    <p class="mt-1 text-sm text-stone-500">{{ $featuredEvent->venue }}</p>
                    <span class="mt-8 inline-flex w-fit border-b border-stone-300 pb-1 text-xs font-semibold uppercase tracking-[0.16em] text-charcoal transition group-hover:border-dwiguna hover:text-dwiguna-dark group-hover:text-dwiguna-dark">Lihat detail event</span>
                </div>
            </a>
        @endif

        <form method="GET" action="{{ route('events.index') }}" @submit="loading = true" class="reveal mb-10 border border-stone-200 bg-white p-5 sm:p-6">
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="q">Kata Kunci</label>
                    <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Nama event, lokasi..." class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="category">Kategori</label>
                    <select id="category" name="category" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="">Semua kategori</option>
                        @foreach (($publicCategories ?? collect()) as $category)
                            <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="city">Kota</label>
                    <input id="city" name="city" value="{{ $filters['city'] }}" placeholder="Contoh: Bandung" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="tag">Koleksi</label>
                    <select id="tag" name="tag" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="">Semua event</option>
                        <option value="featured" @selected($filters['tag'] === 'featured')>Event Unggulan</option>
                        <option value="trending" @selected($filters['tag'] === 'trending')>Event Trending</option>
                        <option value="popular" @selected($filters['tag'] === 'popular')>Event Populer</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="date_from">Dari Tanggal</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="date_to">Sampai</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="status">Status</label>
                    <select id="status" name="status" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="">Semua status</option>
                        <option value="open" @selected($filters['status'] === 'open')>Pendaftaran dibuka</option>
                        <option value="closed" @selected($filters['status'] === 'closed')>Pendaftaran ditutup</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500" for="sort">Urutkan</label>
                    <select id="sort" name="sort" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Tanggal terdekat</option>
                        <option value="latest" @selected($filters['sort'] === 'latest')>Tanggal terbaru</option>
                        <option value="popular" @selected($filters['sort'] === 'popular')>Terpopuler</option>
                        <option value="title" @selected($filters['sort'] === 'title')>Judul A–Z</option>
                    </select>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-5">
                <p class="text-xs text-stone-500">Menampilkan hasil berdasarkan filter yang dipilih.</p>
                <div class="flex gap-2">
                    <a href="{{ route('events.index') }}" class="border border-stone-300 px-4 py-2.5 text-sm font-medium text-stone-600 transition hover:border-stone-400 hover:text-charcoal">Reset</a>
                    <button type="submit" class="bg-dwiguna px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Terapkan Filter</button>
                </div>
            </div>
        </form>

        <div class="relative">
            <div x-show="loading" x-cloak x-transition.opacity.duration.150ms class="absolute inset-0 z-10 grid gap-px border border-stone-200 bg-stone-200 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (range(1, 6) as $item)
                    <div class="bg-white p-5">
                        <div class="skeleton aspect-[16/10]"></div>
                        <div class="skeleton mt-4 h-3 w-1/3"></div>
                        <div class="skeleton mt-3 h-5 w-4/5"></div>
                        <div class="skeleton mt-3 h-3 w-full"></div>
                        <div class="skeleton mt-2 h-3 w-2/3"></div>
                    </div>
                @endforeach
            </div>

            <div :class="loading ? 'opacity-30' : 'opacity-100'" class="grid gap-px border border-stone-200 bg-stone-200 transition-opacity duration-200 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($events as $event)
                    <x-event-card :event="$event" class="border-0" style="--reveal-delay: {{ $loop->index * 50 }}ms" />
                @empty
                    <div class="col-span-full bg-white p-12 text-center">
                        <p class="font-display text-2xl text-charcoal">Tidak ada event yang cocok</p>
                        <p class="mt-2 text-sm text-stone-500">Coba ubah kata kunci atau filter pencarian Anda.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="mt-10">{{ $events->links() }}</div>
    </div>
@endsection
