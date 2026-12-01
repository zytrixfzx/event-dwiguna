@extends('layouts.admin')

@section('heading', 'Tiket Peserta')
@section('subheading', 'Pantau tiket yang telah diterbitkan dan status kehadirannya.')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau kode registrasi..." class="min-w-56 flex-1 border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        <select name="status" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
            <option value="">Semua Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Filter</button>
    </form>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Diterbitkan</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-stone-50/70">
                            <td class="px-4 py-3">
                                <p class="font-medium text-charcoal">{{ $ticket->registration->name }}</p>
                                <p class="font-mono text-xs text-stone-400">{{ $ticket->registration->code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $ticket->event->title }}</td>
                            <td class="px-4 py-3"><span class="inline-flex border px-2.5 py-1 text-[11px] font-medium {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span></td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $ticket->issued_at?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2 text-xs">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="border border-stone-300 px-2.5 py-1 font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Detail</a>
                                    @if ($ticket->status === \App\Enums\TicketStatus::Cancelled)
                                        <form method="POST" action="{{ route('admin.tickets.activate', $ticket) }}">@csrf<button class="border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700 transition hover:bg-emerald-100">Aktifkan</button></form>
                                    @else
                                        <form method="POST" action="{{ route('admin.tickets.cancel', $ticket) }}" onsubmit="return confirm('Batalkan tiket ini?')">@csrf<button class="border border-rose-200 bg-rose-50 px-2.5 py-1 font-medium text-rose-700 transition hover:bg-rose-100">Batalkan</button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-stone-400">Belum ada tiket yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $tickets->links() }}</div>
@endsection
