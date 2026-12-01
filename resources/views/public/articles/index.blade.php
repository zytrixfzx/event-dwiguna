@extends('layouts.public')

@section('title', 'Artikel & Informasi — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Informasi</p>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Artikel & berita.</h1>
            <p class="mt-4 max-w-2xl text-[15px] leading-7 text-stone-600">Kabar terbaru, pengumuman, dan dokumentasi kegiatan sekolah.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($articles as $article)
                <article class="group border border-stone-200 bg-white transition hover:border-stone-300">
                    <a href="{{ route('articles.show', $article) }}" class="block aspect-[16/10] overflow-hidden bg-stone-100">
                        @if ($article->thumbnailUrl())
                            <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]" loading="lazy">
                        @else
                            <div class="flex h-full items-center justify-center font-display text-4xl text-stone-300">DW</div>
                        @endif
                    </a>
                    <div class="p-5">
                        <div class="flex items-center justify-between gap-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">
                            <span class="text-dwiguna-dark">{{ $article->category?->name ?? 'Artikel' }}</span>
                            <span>{{ $article->published_at?->translatedFormat('d M Y') }}</span>
                        </div>
                        <h2 class="mt-3 font-display text-2xl leading-tight text-charcoal"><a href="{{ route('articles.show', $article) }}" class="transition hover:text-dwiguna-dark">{{ $article->title }}</a></h2>
                        <p class="mt-3 line-clamp-3 text-sm leading-7 text-stone-600">{{ $article->excerpt }}</p>
                        <a href="{{ route('articles.show', $article) }}" class="mt-5 inline-flex border-b border-dwiguna/35 pb-0.5 text-xs font-semibold uppercase tracking-[0.14em] text-dwiguna-dark transition hover:border-dwiguna hover:text-dwiguna-dark">Baca selengkapnya</a>
                    </div>
                </article>
            @empty
                <p class="col-span-full border border-dashed border-stone-300 bg-white p-10 text-center text-sm text-stone-500">Belum ada artikel yang dipublikasikan.</p>
            @endforelse
        </div>
        <div class="mt-10">{{ $articles->links() }}</div>
    </div>
@endsection
