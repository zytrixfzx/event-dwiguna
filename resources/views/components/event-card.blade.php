@props(['event' => null, 'layout' => 'default'])

@php
    $eventUrl = route('events.show', $event);
    $registeredCount = $event->registrations_count ?? $event->registeredCount();
    $registrationOpen = $event->status === \App\Enums\EventStatus::Published
        && now()->lessThanOrEqualTo($event->registration_deadline)
        && $registeredCount < $event->capacity;
    $highlight = match (true) {
        $event->is_featured => 'Unggulan',
        $event->is_trending => 'Trending',
        $event->is_popular => 'Populer',
        default => null,
    };
    $isHorizontal = $layout === 'horizontal';
@endphp

<article {{ $attributes->merge(['class' => 'premium-event-card group reveal flex h-full flex-col overflow-hidden border border-stone-200 bg-white transition duration-300 hover:border-orange-200 hover:shadow-[0_24px_60px_-32px_rgba(41,37,36,0.28)] '.($isHorizontal ? 'sm:flex-row' : '')]) }}>
    <a href="{{ $eventUrl }}" class="premium-event-poster relative block overflow-hidden bg-orange-50 {{ $isHorizontal ? 'aspect-[16/10] sm:w-72 sm:shrink-0 sm:aspect-auto' : 'aspect-[16/10]' }}">
        @if ($event->posterUrl())
            <img src="{{ $event->posterUrl() }}" alt="{{ $event->title }}" loading="lazy" class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:scale-[1.04]">
        @else
            <div class="premium-event-poster-empty flex h-full min-h-[220px] w-full items-center justify-center text-5xl font-display text-orange-300 transition duration-500 group-hover:scale-105">DW</div>
        @endif
        @if ($highlight)
            <span class="premium-event-badge absolute left-4 top-4 bg-white/95 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-charcoal backdrop-blur-sm">{{ $highlight }}</span>
        @endif
        @if ($event->is_demo)
            <span class="absolute right-4 top-4 bg-orange-50 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-orange-800">Contoh demo</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5 sm:p-6">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">
            <span>{{ $event->category?->name ?? 'Event' }}</span>
            @if ($event->is_demo)
                <span class="text-orange-800">Contoh demo</span>
            @endif
        </div>

        <p class="mt-3 text-sm font-semibold text-dwiguna-dark">{{ $event->starts_at->translatedFormat('d F Y') }} · {{ $event->starts_at->format('H:i') }} WIB</p>

        <h3 class="mt-2 font-display text-2xl font-semibold leading-snug text-charcoal">
            <a href="{{ $eventUrl }}" class="transition hover:text-dwiguna-dark">{{ $event->title }}</a>
        </h3>

        <p class="mt-3 line-clamp-2 text-sm leading-7 text-stone-600">{{ $event->excerpt() }}</p>

        <div class="mt-auto flex items-end justify-between gap-4 pt-6">
            <div class="text-xs text-stone-500">
                <p>{{ $event->venue }}</p>
                <p class="mt-1 {{ $registrationOpen ? 'text-dwiguna-dark' : 'text-stone-400' }}">{{ $registrationOpen ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</p>
            </div>
            <a href="{{ $eventUrl }}" class="premium-event-link link-underline shrink-0 pb-0.5 text-xs font-semibold uppercase tracking-[0.14em] text-charcoal transition group-hover:text-dwiguna-dark">Lihat detail <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</article>
