@extends('layouts.admin')

@section('title', 'Dashboard Admin — EVENT DWIGUNA')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan event, pendaftaran, tiket, dan akses scanner.')

@section('content')
    <div class="grid gap-px border border-stone-200 bg-stone-200 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Event', 'value' => $stats['totalEvents'], 'note' => $stats['publishedEvents'].' dipublikasikan'],
            ['label' => 'Peserta Terdaftar', 'value' => $stats['totalParticipants'], 'note' => 'Pendaftar aktif'],
            ['label' => 'Tiket Terbit', 'value' => $stats['totalTicketsSold'], 'note' => 'Tidak termasuk tiket batal'],
            ['label' => 'Check-in', 'value' => $stats['checkIns'], 'note' => 'Tiket sudah dipindai'],
            ['label' => 'Akses Scanner Aktif', 'value' => $stats['activeScannerAccesses'], 'note' => 'Akses yang belum dicabut atau kedaluwarsa'],
        ] as $card)
            <div class="reveal bg-white p-5 transition duration-300 hover:bg-stone-50/70" style="--reveal-delay: {{ $loop->index * 60 }}ms">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-stone-400">{{ $card['label'] }}</p>
                @if (($card['animated'] ?? true) === true)
                    <p class="mt-3 font-display text-4xl leading-none tabular-nums text-charcoal" x-data="statCounter({{ (int) $card['value'] }})" x-text="display">{{ $card['value'] }}</p>
                @else
                    <p class="mt-3 font-display text-3xl leading-none tabular-nums text-charcoal">{{ $card['value'] }}</p>
                @endif
                <p class="mt-2 text-xs leading-5 text-stone-500">{{ $card['note'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <section class="reveal border border-stone-200 bg-white p-5 sm:p-6" style="--reveal-delay: 100ms">
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Tren Pendaftaran</p>
            <h2 class="mt-2 font-display text-2xl text-charcoal">7 hari terakhir</h2>
            <div class="mt-6 flex h-52 items-end gap-3">
                @php($max = max(1, $registrationTrend->max() ?: 1))
                @foreach ($registrationTrend as $date => $total)
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <span class="text-[11px] font-medium text-stone-500 transition group-hover:text-dwiguna-dark">{{ $total }}</span>
                        <div class="w-full origin-bottom bg-dwiguna/75 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:bg-dwiguna" style="height: {{ max(4, ($total / $max) * 140) }}px; transition-delay: {{ $loop->index * 40 }}ms"></div>
                        <span class="text-[10px] uppercase tracking-[0.08em] text-stone-400">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('D') }}</span>
                    </div>
                @endforeach
                @if ($registrationTrend->isEmpty())
                    <p class="mx-auto self-center text-sm text-stone-400">Belum ada pendaftaran pada periode ini.</p>
                @endif
            </div>
        </section>

        <section class="reveal border border-stone-200 bg-white p-5 sm:p-6" style="--reveal-delay: 160ms">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Event Mendatang</p>
                    <h2 class="mt-2 font-display text-2xl text-charcoal">Jadwal terdekat</h2>
                </div>
                <a href="{{ route('admin.events.index') }}" class="text-xs font-medium uppercase tracking-[0.14em] text-dwiguna-dark transition hover:text-charcoal">Semua</a>
            </div>
            <div class="mt-5 divide-y divide-stone-200 border-y border-stone-200">
                @forelse ($upcomingEvents as $event)
                    <a href="{{ route('admin.events.show', $event) }}" class="group block py-4 transition duration-200 hover:bg-stone-50 hover:pl-1">
                        <p class="font-medium leading-snug text-charcoal transition group-hover:text-dwiguna-dark">{{ $event->title }}</p>
                        <p class="mt-1 text-xs text-stone-500">{{ $event->starts_at->translatedFormat('d M Y, H:i') }} WIB · {{ $event->registrations_count }} peserta</p>
                    </a>
                @empty
                    <p class="py-5 text-sm text-stone-400">Belum ada event mendatang.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="reveal border border-stone-200 bg-white p-5 sm:p-6" style="--reveal-delay: 180ms">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Pendaftaran Terbaru</p>
                    <h2 class="mt-2 font-display text-2xl text-charcoal">Peserta baru</h2>
                </div>
                <a href="{{ route('admin.registrations.index') }}" class="text-xs font-medium uppercase tracking-[0.14em] text-dwiguna-dark transition hover:text-charcoal">Semua</a>
            </div>
            <div class="mt-5 divide-y divide-stone-200 border-y border-stone-200">
                @forelse ($recentRegistrations as $registration)
                    <a href="{{ route('admin.registrations.show', $registration) }}" class="group flex items-start justify-between gap-4 py-4">
                        <span class="min-w-0">
                            <span class="block font-medium leading-snug text-charcoal transition group-hover:text-dwiguna-dark">{{ $registration->name }}</span>
                            <span class="mt-1 block truncate text-xs text-stone-500">{{ $registration->email }} · {{ $registration->event->title }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-stone-400">{{ $registration->created_at->translatedFormat('d M Y') }}</span>
                    </a>
                @empty
                    <p class="py-5 text-sm text-stone-400">Belum ada pendaftaran.</p>
                @endforelse
            </div>
        </section>

    </div>

    <div class="reveal mt-6 border border-stone-200 bg-white p-5 sm:p-6" style="--reveal-delay: 200ms">
        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Aktivitas Terbaru</p>
        <h2 class="mt-2 font-display text-2xl text-charcoal">Log sistem terkini</h2>
        <div class="mt-5 divide-y divide-stone-200 border-y border-stone-200">
            @forelse ($recentActivities as $log)
                <div class="flex flex-wrap items-start justify-between gap-3 py-4 text-sm transition duration-200 hover:bg-stone-50/50">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="border border-stone-200 bg-stone-50 px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-stone-500">{{ $log->action }}</span>
                            <span class="text-charcoal">{{ $log->description }}</span>
                        </div>
                    </div>
                    <div class="text-xs text-stone-400">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <p class="py-5 text-sm text-stone-400">Belum ada aktivitas tercatat.</p>
            @endforelse
        </div>
    </div>
@endsection
