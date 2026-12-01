@extends('layouts.admin')

@section('heading', 'Detail Event')
@section('subheading', $event->title)

@section('content')
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.events.edit', $event) }}" class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Sunting Event</a>
        @if (! $event->is_demo || app()->environment('local', 'testing'))
            <a href="{{ route('events.show', $event) }}" target="_blank" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">Lihat di Website ↗</a>
        @elseif ($event->is_demo)
            <p class="self-center text-sm font-medium text-amber-700">Event demo tidak ditampilkan saat production.</p>
        @endif
        @if ($event->is_demo && app()->environment('local', 'testing'))
            <p class="self-center text-sm font-medium text-amber-700">Contoh demo tampil di lokal dan tersembunyi di production.</p>
        @endif
        <form method="POST" action="{{ route('admin.scanner-accesses.store') }}">
            @csrf
            <button type="submit" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">Buat &amp; Buka Scanner</button>
        </form>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="border border-stone-200 bg-white p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-2xl text-charcoal">{{ $event->title }}</h2>
                    <x-badge :color="$event->status->value === 'published' ? 'green' : 'yellow'" :label="$event->status->label()" />
                </div>
                <p class="mt-2 text-xs text-stone-400">{{ $event->starts_at->translatedFormat('d F Y, H:i') }} – {{ $event->ends_at->translatedFormat('d F Y, H:i') }} WIB · {{ $event->venue }}</p>
                <div class="event-prose mt-5 text-sm">{!! \App\Support\HtmlSanitizer::sanitize($event->description) !!}</div>
            </section>

            @foreach ([
                ['Jadwal', $event->schedules, fn ($item) => $item->starts_at.'–'.$item->ends_at.' | '.$item->title],
                ['Narasumber', $event->speakers, fn ($item) => $item->name.' ('.$item->role.')'],
                ['FAQ', $event->faqs, fn ($item) => $item->question.' — '.\Illuminate\Support\Str::limit($item->answer, 120)],
            ] as [$title, $items, $formatter])
                <section class="border border-stone-200 bg-white p-6">
                    <h2 class="font-display text-xl text-charcoal">{{ $title }}</h2>
                    <ul class="mt-3 divide-y divide-stone-200 text-sm">
                        @forelse ($items as $item)
                            <li class="py-2 text-stone-600">{{ $formatter($item) }}</li>
                        @empty
                            <li class="py-2 text-sm text-stone-400">Belum ditambahkan.</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>

        <aside class="space-y-6">
            <section class="border border-stone-200 bg-white p-6">
                <h2 class="font-display text-xl text-charcoal">Ringkasan</h2>
                @foreach ([
                    'Kategori' => $event->category?->name ?? '-',
                    'Kapasitas' => $event->capacity.' peserta',
                    'Batas Daftar' => $event->registration_deadline->translatedFormat('d M Y, H:i'),
                    'Pendaftar' => $event->registrations_count.' orang',
                    'Tiket Terbit' => $event->tickets_count.' tiket',
                    'Check-in' => $event->check_ins_count.' orang',
                ] as $label => $value)
                    <div class="flex justify-between border-b border-stone-200 py-2 text-sm last:border-0"><span class="text-stone-500">{{ $label }}</span><span class="font-medium">{{ $value }}</span></div>
                @endforeach
            </section>
        </aside>
    </div>
@endsection
