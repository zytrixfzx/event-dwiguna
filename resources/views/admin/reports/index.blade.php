@extends('layouts.admin')

@section('heading', 'Laporan & Ekspor')
@section('subheading', 'Ringkasan pendaftaran, kehadiran, dan sertifikat per periode.')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap items-end gap-2 border border-stone-200 bg-white p-4">
        <div>
            <label for="from" class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Dari</label>
            <input id="from" type="date" name="from" value="{{ old('from', request('from', now()->subMonth()->toDateString())) }}" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        </div>
        <div>
            <label for="to" class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Sampai</label>
            <input id="to" type="date" name="to" value="{{ old('to', request('to', now()->toDateString())) }}" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        </div>
        <div>
            <label for="event_id" class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Event</label>
            <select id="event_id" name="event_id" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                <option value="">Semua Event</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected((int) request('event_id', 0) === $event->id)>{{ $event->title }}</option>
                @endforeach
            </select>
        </div>
        <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Terapkan</button>
        <div class="ml-auto flex gap-2">
            <a href="{{ route('admin.reports.excel', request()->query()) }}" class="bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Unduh Excel</a>
            <a href="{{ route('admin.reports.pdf', request()->query()) }}" class="bg-rose-600 px-4 py-2 text-sm font-semibold text-white">Unduh PDF</a>
        </div>
    </form>

    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['Pendaftaran', $summary['registrations'], '📋', 'bg-dwiguna'],
            ['Catatan Absensi', $summary['attendances'], '✅', 'bg-emerald-500'],
            ['Sertifikat', $summary['certificates'], '🎓', 'bg-violet-500'],
        ] as [$label, $value, $icon, $color])
            <div class="border border-stone-200 bg-white p-5">
                <div class="flex items-start justify-between">
                    <div><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">{{ $label }}</p><p class="mt-2 font-display text-3xl text-charcoal">{{ $value }}</p></div>
                    <span class="flex h-10 w-10 items-center justify-center text-lg {{ $color }}">{{ $icon }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <section class="mt-6 overflow-hidden border border-stone-200 bg-white">
        <div class="border-b border-stone-200 px-5 py-4"><h2 class="font-display text-xl text-charcoal">10 Pendaftaran Terbaru</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Tanggal</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($registrations as $row)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-dwiguna-dark">{{ $row['code'] }}</td>
                            <td class="px-4 py-3 text-xs">{{ $row['event'] }}</td>
                            <td class="px-4 py-3">{{ $row['name'] }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $row['email'] }}</td>
                            <td class="px-4 py-3 text-xs">{{ $row['status'] }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $row['registered_at'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-stone-400">Tidak ada data pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
