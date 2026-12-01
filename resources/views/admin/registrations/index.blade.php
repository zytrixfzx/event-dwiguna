@extends('layouts.admin')

@section('heading', 'Pendaftaran')
@section('subheading', 'Kelola peserta dan status pendaftaran event.')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama, email, atau kode..." class="min-w-56 flex-1 border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        <select name="event_id" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
            <option value="">Semua Event</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected($filters['event_id'] === $event->id)>{{ $event->title }}</option>
            @endforeach
        </select>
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
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Peserta</th>
                        <th class="px-4 py-3">Event</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Tiket</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($registrations as $registration)
                        <tr class="hover:bg-stone-50/70">
                            <td class="px-4 py-3 font-mono text-xs font-medium text-dwiguna-dark">{{ $registration->code }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-charcoal">{{ $registration->name }}</p>
                                <p class="text-xs text-stone-400">{{ $registration->email }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $registration->event->title }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex border px-2.5 py-1 text-[11px] font-medium {{ $registration->status->badgeClass() }}">{{ $registration->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $registration->ticket?->status->label() ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $registration->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.registrations.show', $registration) }}" class="border border-stone-300 px-2.5 py-1 text-xs font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-stone-400">Belum ada pendaftaran yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $registrations->links() }}</div>
@endsection
