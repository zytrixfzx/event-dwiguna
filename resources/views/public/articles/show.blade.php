@extends('layouts.public')

@section('title', $article->title.' — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 sm:py-16">
            <a href="{{ route('articles.index') }}" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500 transition hover:text-dwiguna-dark">← Kembali ke Artikel</a>
            <div class="mt-5 flex flex-wrap gap-x-4 gap-y-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">
                <span class="text-dwiguna-dark">{{ $article->category?->name ?? 'Artikel' }}</span>
                <span>{{ $article->published_at?->translatedFormat('d F Y') }}</span>
            </div>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">{{ $article->title }}</h1>
        </div>
    </section>

    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-12">
        @if ($article->thumbnailUrl())
            <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->title }}" class="aspect-[16/9] w-full border border-stone-200 object-cover">
        @endif

        @if ($article->excerpt)
            <p class="mt-8 border-l-2 border-dwiguna pl-5 text-lg leading-8 text-stone-700">{{ $article->excerpt }}</p>
        @endif

        <div class="event-prose mt-8 text-[15px]">{!! \App\Support\HtmlSanitizer::sanitize($article->body) !!}</div>

        <div class="mt-12 border border-stone-200 bg-white p-6">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-stone-400">Bagikan informasi ini</p>
            <div class="mt-3 flex flex-wrap gap-3">
                <a class="border border-stone-300 px-3 py-2 text-xs font-semibold uppercase tracking-[0.12em] text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener">Facebook</a>
                <a class="border border-stone-300 px-3 py-2 text-xs font-semibold uppercase tracking-[0.12em] text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark" href="https://wa.me/?text={{ urlencode($article->title.' '.url()->current()) }}" target="_blank" rel="noopener">WhatsApp</a>
            </div>
        </div>

        @if ($relatedArticles->isNotEmpty())
            <div class="mt-14 border-t border-stone-200 pt-10">
                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Artikel Lainnya</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    @foreach ($relatedArticles as $related)
                        <a href="{{ route('articles.show', $related) }}" class="border border-stone-200 bg-white p-4 transition hover:border-stone-300">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">{{ $related->category?->name ?? 'Artikel' }}</p>
                            <p class="mt-2 text-sm font-medium leading-6 text-charcoal">{{ $related->title }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
