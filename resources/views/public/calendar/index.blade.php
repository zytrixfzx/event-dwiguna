@extends('layouts.public')

@section('title', 'Kalender Event — '.($siteSettings['site_name'] ?? 'EVENT DWIGUNA'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
            <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-dwiguna-dark">Kalender Event</p>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Agenda event dalam satu kalender.</h1>
            <p class="mt-4 max-w-2xl text-[15px] leading-7 text-stone-600">Lihat jadwal event bulan demi bulan dan buka detail kegiatan langsung dari kalender.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <a href="{{ route('calendar.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-stone-600 transition hover:border-stone-400 hover:text-charcoal">← Sebelumnya</a>
                <h2 class="min-w-44 text-center font-display text-3xl text-charcoal">{{ $month->translatedFormat('F Y') }}</h2>
                <a href="{{ route('calendar.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-stone-600 transition hover:border-stone-400 hover:text-charcoal">Berikutnya →</a>
            </div>
            <a href="{{ route('calendar.index') }}" class="text-xs font-semibold uppercase tracking-[0.16em] text-dwiguna-dark">Bulan Ini</a>
        </div>

        <div class="overflow-hidden border border-stone-200 bg-white">
            <div class="grid grid-cols-7 border-b border-stone-200 bg-stone-50 text-center text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-500">
                @foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $day)
                    <div class="py-3">{{ $day }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-7">
                @foreach ($weeks as $week)
                    @foreach ($week as $cell)
                        <div class="min-h-28 border-b border-r border-stone-100 p-2 sm:p-3 {{ $cell['currentMonth'] ? 'bg-white' : 'bg-stone-50/60' }}">
                            <span class="inline-flex h-7 w-7 items-center justify-center text-xs font-semibold {{ $cell['date']->isToday() ? 'bg-dwiguna text-white' : ($cell['currentMonth'] ? 'text-charcoal' : 'text-stone-300') }}">{{ $cell['date']->day }}</span>
                            <div class="mt-2 space-y-1">
                                @foreach ($cell['events']->take(2) as $event)
                                    <a href="{{ route('events.show', $event) }}" class="block truncate border-l border-dwiguna/40 bg-dwiguna-soft px-1.5 py-1 text-[10px] font-medium text-charcoal hover:bg-orange-100/70" title="{{ $event->title }}">{{ $event->starts_at->format('H:i') }} {{ $event->title }}</a>
                                @endforeach
                                @if ($cell['events']->count() > 2)
                                    <p class="px-1 text-[10px] text-stone-400">+{{ $cell['events']->count() - 2 }} lagi</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>

        <div class="mt-14">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">Daftar Bulan Ini</p>
                    <h2 class="mt-2 font-display text-3xl text-charcoal">Event {{ $month->translatedFormat('F Y') }}</h2>
                </div>
            </div>
            <div class="grid gap-px border border-stone-200 bg-stone-200 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($events as $event)
                    <x-event-card :event="$event" class="border-0" style="--reveal-delay: {{ $loop->index * 50 }}ms" />
                @empty
                    <p class="col-span-full bg-white p-8 text-sm text-stone-500">Belum ada event pada bulan ini.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
