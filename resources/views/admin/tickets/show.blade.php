@extends('layouts.admin')

@section('heading', 'Detail Tiket')
@section('subheading', $ticket->registration->code.' — '.$ticket->registration->name)

@section('content')
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.tickets.index') }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">← Kembali</a>
        @php
            $registrationCancelled = $ticket->registration->status === \App\Enums\RegistrationStatus::Cancelled || $ticket->registration->cancelled_at !== null;
            $ticketCancelled = $ticket->status === \App\Enums\TicketStatus::Cancelled || $ticket->cancelled_at !== null;
        @endphp
        @if ($ticketCancelled && ! $registrationCancelled)
            <form method="POST" action="{{ route('admin.tickets.activate', $ticket) }}">@csrf<button class="bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Aktifkan Kembali</button></form>
        @elseif (! $ticketCancelled)
            <form method="POST" action="{{ route('admin.tickets.cancel', $ticket) }}" onsubmit="return confirm('Batalkan tiket ini?')">@csrf<button class="bg-rose-600 px-4 py-2 text-sm font-semibold text-white">Batalkan Tiket</button></form>
        @endif
        @if (! $ticketCancelled && ! $registrationCancelled)
            <form method="POST" action="{{ route('admin.tickets.resend', $ticket) }}">@csrf<button class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Kirim Ulang Email</button></form>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="border border-stone-200 bg-white p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display text-2xl text-charcoal">{{ $ticket->event->title }}</h2>
                <span class="inline-flex border px-2.5 py-1 text-[11px] font-medium {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span>
            </div>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                @foreach ([
                    'Kode Registrasi' => $ticket->registration->code,
                    'Peserta' => $ticket->registration->name,
                    'Status Pendaftaran' => $ticket->registration->status->label(),
                    'Email' => $ticket->registration->email,
                    'Event' => $ticket->event->title,
                    'Diterbitkan' => $ticket->issued_at?->translatedFormat('d F Y, H:i') ?? '-',
                    'Dibatalkan' => $ticket->cancelled_at?->translatedFormat('d F Y, H:i') ?? '-',
                ] as $label => $value)
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">{{ $label }}</dt><dd class="mt-1 font-medium">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-6 border-t border-stone-200 pt-5">
                <h3 class="text-sm font-medium">Riwayat Scan</h3>
                <div class="mt-3 divide-y divide-stone-200">
                    @forelse ($ticket->attendances as $attendance)
                        <div class="flex justify-between py-2 text-sm"><span class="font-medium">{{ $attendance->mode->label() }}</span><span class="text-xs text-stone-500">{{ $attendance->scanned_at->translatedFormat('d F Y, H:i:s') }}</span></div>
                    @empty
                        <p class="py-2 text-sm text-stone-400">Belum ada pemindaian.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <aside class="border border-stone-200 bg-white p-6 text-center" x-data="{ copied: false }">
            <h2 class="font-display text-xl text-charcoal">QR Tiket</h2>
            <p class="mt-1 text-xs text-stone-400">QR hanya memuat token unik, tanpa data pribadi.</p>
            <img src="{{ \App\Support\QrCode::dataUri(\App\Support\QrCode::payload((string) $ticket->token), 280) }}" alt="QR tiket {{ $ticket->registration->code }}" class="mx-auto mt-5 h-56 w-56">
            <div class="mt-5 flex gap-2">
                <input id="ticket-payload" type="text" readonly value="{{ \App\Support\QrCode::payload((string) $ticket->token) }}" class="min-w-0 flex-1 border border-stone-300 bg-stone-50 px-2 py-2 font-mono text-[10px]">
                <button type="button" class="bg-charcoal px-3 py-2 text-xs font-semibold text-white" @click="navigator.clipboard.writeText(document.getElementById('ticket-payload').value); copied = true">Salin</button>
            </div>
            <p class="mt-2 text-xs text-emerald-600" x-show="copied" x-cloak>Tersalin.</p>
        </aside>
    </div>
@endsection
