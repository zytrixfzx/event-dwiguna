@extends('layouts.admin')

@section('heading', 'Absensi Peserta')
@section('subheading', 'Catatan check-in dan check-out dari seluruh scanner.')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <select name="event_id" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <option value="">Semua Event</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected($filters['event_id'] === $event->id)>{{ $event->title }}</option>
            @endforeach
        </select>
        <select name="mode" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <option value="">Semua Mode</option>
            @foreach ($modes as $mode)
                <option value="{{ $mode->value }}" @selected($filters['mode'] === $mode->value)>{{ $mode->label() }}</option>
            @endforeach
        </select>
        <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Filter</button>
    </form>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Mode</th><th class="px-4 py-3">Kode Registrasi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($attendances as $attendance)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $attendance->scanned_at->translatedFormat('d M Y, H:i:s') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $attendance->ticket->registration->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $attendance->event->title }}</td>
                            <td class="px-4 py-3"><x-badge :color="$attendance->mode === \App\Enums\ScanMode::CheckIn ? 'blue' : 'green'" :label="$attendance->mode->label()" /></td>
                            <td class="px-4 py-3 font-mono text-xs text-stone-500">{{ $attendance->ticket->registration->code }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-stone-400">Belum ada catatan absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $attendances->links() }}</div>
@endsection
