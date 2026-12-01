@extends('layouts.admin')

@section('heading', 'Akses Scanner')
@section('subheading', 'Satu scanner untuk tiket semua event.')

@section('content')
    <div class="mb-5 flex justify-end">
        <form method="POST" action="{{ route('admin.scanner-accesses.store') }}">
            @csrf
            <button type="submit" class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white">Buat &amp; Buka Scanner</button>
        </form>
    </div>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Label</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Berlaku Hingga</th><th class="px-4 py-3">Terakhir Dipakai</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($accesses as $access)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3 font-semibold">{{ $access->label }}</td>
                            <td class="px-4 py-3 text-xs">{{ $access->event?->title ?? 'Semua Event' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $access->expires_at?->translatedFormat('d M Y, H:i') ?? 'Sampai dicabut' }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $access->last_used_at?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                            <td class="px-4 py-3"><x-badge :color="$access->is_valid ? 'green' : 'slate'" :label="$access->is_valid ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2 text-xs">
                                    <a href="{{ route('admin.scanner-accesses.show', $access) }}" class="border border-stone-300 px-2.5 py-1 font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Detail</a>
                                    @if ($access->is_valid)
                                        <form method="POST" action="{{ route('admin.scanner-accesses.destroy', $access) }}" onsubmit="return confirm('Cabut akses scanner ini?')">@csrf @method('DELETE')<button class="border border-rose-200 bg-rose-50 px-2.5 py-1 font-medium text-rose-700 transition hover:bg-rose-100">Cabut</button></form>
                                    @elseif ($access->revoked_at !== null && ($access->expires_at === null || $access->expires_at->isFuture()))
                                        <form method="POST" action="{{ route('admin.scanner-accesses.activate', $access) }}" onsubmit="return confirm('Aktifkan kembali akses scanner ini?')">@csrf<button class="border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700 transition hover:bg-emerald-100">Aktifkan</button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-stone-400">Belum ada akses scanner dibuat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
