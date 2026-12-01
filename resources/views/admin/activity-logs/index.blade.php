@extends('layouts.admin')

@section('heading', 'Log Aktivitas')
@section('subheading', 'Riwayat perubahan dan aksi penting dalam sistem.')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <select name="action" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <option value="">Semua Aksi</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ $action }}</option>
            @endforeach
        </select>
        <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Filter</button>
    </form>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Aksi</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Pengguna</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-stone-50">
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-stone-500">{{ $log->created_at->translatedFormat('d M Y, H:i:s') }}</td>
                            <td class="px-4 py-3"><span class="bg-stone-100 px-2 py-1 font-mono text-[11px] font-semibold text-stone-600">{{ $log->action }}</span></td>
                            <td class="px-4 py-3">{{ $log->description }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->user?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-stone-400">Belum ada aktivitas tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $logs->links() }}</div>
@endsection
