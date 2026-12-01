@extends('layouts.public')

@section('title', $event->title.' — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    @php
        $canRegister = $event->status === \App\Enums\EventStatus::Published
            && now()->lessThanOrEqualTo($event->registration_deadline)
            && $availableTickets > 0;
    @endphp

    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 sm:py-14 lg:grid-cols-[1.15fr_.85fr] lg:items-end">
            <div>
                <a href="{{ route('events.index') }}" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500 transition hover:text-dwiguna-dark">← Kembali ke Jelajah Event</a>
                <div class="mt-5 flex flex-wrap items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500">
                    <span class="text-dwiguna-dark">{{ $event->category?->name ?? 'Event' }}</span>
                    <span>{{ $event->status->label() }}</span>
                    @if ($event->is_demo)<span class="text-orange-800">Contoh demo</span>@endif
                    @if ($event->is_trending)<span>Trending</span>@endif
                    @if ($event->is_popular)<span>Populer</span>@endif
                </div>
                <h1 class="mt-4 max-w-4xl font-display text-4xl leading-tight text-charcoal sm:text-5xl">{{ $event->title }}</h1>
                @if ($event->is_demo)
                    <p class="mt-3 text-sm font-medium text-orange-800">Event contoh untuk demonstrasi. Pendaftaran dan tiket di lingkungan lokal merupakan data demo.</p>
                @endif
                <dl class="mt-8 grid gap-5 border-t border-stone-200 pt-6 text-sm sm:grid-cols-3">
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Tanggal</dt><dd class="mt-1 font-medium text-charcoal">{{ $event->starts_at->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Lokasi</dt><dd class="mt-1 font-medium text-charcoal">{{ $event->venue }}</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Peserta</dt><dd class="mt-1 font-medium text-charcoal">{{ $confirmedCount }}/{{ $event->capacity }} terdaftar</dd></div>
                </dl>
            </div>
            <div class="border border-stone-200 bg-white">
                @if ($event->posterUrl())
                    <img src="{{ $event->posterUrl() }}" alt="{{ $event->title }}" class="aspect-[4/3] w-full object-cover">
                @else
                    <div class="flex aspect-[4/3] items-center justify-center bg-stone-100 font-display text-6xl text-stone-300">DW</div>
                @endif
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-10 sm:px-6 sm:py-12 lg:grid-cols-[1fr_340px]">
        <div class="space-y-10 lg:pr-2">
            <section class="reveal">
                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Tentang Event</p>
                <div class="event-prose mt-5">{!! \App\Support\HtmlSanitizer::sanitize($event->description) !!}</div>

                @if ($event->terms)
                    <div class="mt-10 border-t border-stone-200 pt-10">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Ketentuan Peserta</p>
                        <div class="event-prose mt-5">{!! \App\Support\HtmlSanitizer::sanitize($event->terms) !!}</div>
                    </div>
                @endif
            </section>

            @if ($event->schedules->isNotEmpty())
                <section class="reveal border-t border-stone-200 pt-10">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Jadwal Acara</p>
                    <div class="mt-5 divide-y divide-stone-200 border-y border-stone-200">
                        @foreach ($event->schedules as $schedule)
                            <div class="grid gap-2 py-4 sm:grid-cols-[140px_1fr] sm:gap-6">
                                <div class="text-sm">
                                    <p class="font-medium text-charcoal">{{ $schedule->starts_at->format('H:i') }}@if ($schedule->ends_at)–{{ $schedule->ends_at->format('H:i') }}@endif</p>
                                    @if ($schedule->day)<p class="text-stone-400">{{ $schedule->day }}</p>@endif
                                </div>
                                <div>
                                    <p class="font-medium text-charcoal">{{ $schedule->title }}</p>
                                    @if ($schedule->description)<p class="mt-1 text-sm leading-7 text-stone-600">{{ $schedule->description }}</p>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($event->speakers->isNotEmpty())
                <section class="reveal border-t border-stone-200 pt-10">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Narasumber</p>
                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        @foreach ($event->speakers as $speaker)
                            <div class="flex gap-4 border border-stone-200 p-4">
                                @if ($speaker->photoUrl())
                                    <img src="{{ $speaker->photoUrl() }}" alt="{{ $speaker->name }}" class="h-16 w-16 object-cover">
                                @else
                                    <span class="flex h-16 w-16 items-center justify-center bg-stone-100 font-display text-xl text-stone-500">{{ mb_substr($speaker->name, 0, 1) }}</span>
                                @endif
                                <div>
                                    <p class="font-semibold text-charcoal">{{ $speaker->name }}</p>
                                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-dwiguna-dark">{{ $speaker->role }}</p>
                                    @if ($speaker->bio)<p class="mt-2 text-sm leading-6 text-stone-500">{{ $speaker->bio }}</p>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($event->gallery->isNotEmpty())
                <section class="reveal border-t border-stone-200 pt-10">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Galeri Event</p>
                    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($event->gallery as $photo)
                            <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?? $event->title }}" loading="lazy" class="aspect-square w-full object-cover">
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($event->faqs->isNotEmpty())
                <section class="reveal border-t border-stone-200 pt-10" x-data="{ open: null }">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">FAQ Event</p>
                    <div class="mt-5 divide-y divide-stone-200 border-y border-stone-200">
                        @foreach ($event->faqs as $faq)
                            <div>
                                <button type="button" class="flex w-full items-start justify-between gap-4 py-4 text-left" @click="open === {{ $loop->index }} ? open = null : open = {{ $loop->index }}">
                                    <span class="font-medium text-charcoal">{{ $faq->question }}</span>
                                    <span class="text-stone-400" x-text="open === {{ $loop->index }} ? '−' : '+'">+</span>
                                </button>
                                <p class="pb-4 pr-8 text-sm leading-7 text-stone-600" x-show="open === {{ $loop->index }}" x-cloak x-transition.opacity.duration.150ms>{!! nl2br(e($faq->answer)) !!}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <div class="reveal border border-stone-200 bg-white p-6 lg:sticky lg:top-24">
                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Pendaftaran</p>
                <dl class="mt-5 space-y-4 text-sm">
                    <div><dt class="text-stone-500">Batas daftar</dt><dd class="mt-1 font-medium text-charcoal">{{ $event->registration_deadline->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                    <div><dt class="text-stone-500">Sisa kuota</dt><dd class="mt-1 font-medium text-charcoal">{{ $availableTickets }} dari {{ $event->capacity }}</dd></div>
                    <div><dt class="text-stone-500">Harga tiket</dt><dd class="mt-1 font-medium text-charcoal">Gratis</dd></div>
                </dl>

                <div class="mt-5">
                    <div class="h-1.5 overflow-hidden bg-stone-100">
                        <div class="h-full bg-dwiguna" style="width: {{ min(100, ($confirmedCount / max(1, $event->capacity)) * 100) }}%"></div>
                    </div>
                </div>

                @if ($canRegister)
                    <a href="{{ route('registration.create', $event) }}" class="mt-6 block bg-dwiguna px-5 py-3.5 text-center text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Daftar Sekarang</a>
                @else
                    <button type="button" disabled class="mt-6 w-full cursor-not-allowed border border-stone-200 bg-stone-100 px-5 py-3.5 text-sm font-semibold text-stone-400">Pendaftaran Ditutup</button>
                @endif

                <p class="mt-4 text-center text-xs leading-6 text-stone-500">Tiket QR dikirim ke email setelah pendaftaran.</p>

                <div class="mt-6 border-t border-stone-200 pt-5">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Lokasi</p>
                    <p class="mt-2 text-sm leading-7 text-stone-600">{{ $event->address ?: $event->venue }}</p>
                    <iframe class="mt-3 h-44 w-full border-0 grayscale-[20%]" src="{{ $mapUrl }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi event"></iframe>
                </div>

                @if ($event->contact_name || $event->contact_email)
                    <div class="mt-5 border-t border-stone-200 pt-5 text-sm text-stone-600">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Kontak Panitia</p>
                        @if ($event->contact_name)<p class="mt-2">{{ $event->contact_name }}</p>@endif
                        @if ($event->contact_email)<p>{{ $event->contact_email }}</p>@endif
                    </div>
                @endif
            </div>

        </aside>
    </div>

    @if ($relatedEvents->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pb-10">
            <x-section-heading class="reveal" title="Event Terkait" />
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($relatedEvents as $related)
                    <x-event-card :event="$related" style="--reveal-delay: {{ $loop->index * 80 }}ms" />
                @endforeach
            </div>
        </section>
    @endif
@endsection
