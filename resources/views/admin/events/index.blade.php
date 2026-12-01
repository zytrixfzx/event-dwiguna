@extends('layouts.admin')

@section('heading', 'Kelola Event')
@section('subheading', 'Buat, sunting, dan publikasikan kegiatan sekolah.')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama event..." class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <select name="status" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
                <option value="">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected($filters['status'] === $status['value'])>{{ $status['label'] }}</option>
                @endforeach
            </select>
            <select name="category_id" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category_id'] === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Filter</button>
        </form>
        <a href="{{ route('admin.events.create') }}" class="bg-dwiguna px-4 py-2.5 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Buat Event</a>
    </div>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Event</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($events as $event)
                        <tr class="hover:bg-stone-50/70">
                            <td class="px-4 py-3">
                                <p class="flex flex-wrap items-center gap-2 font-medium text-charcoal">
                                    {{ $event->title }}
                                    @if ($event->is_trending)
                                        <span class="border border-rose-200 bg-rose-50 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-[0.1em] text-rose-700">Trending</span>
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-stone-400">{{ $event->venue }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $event->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $event->starts_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $event->registrations_count }}/{{ $event->capacity }}</td>
                            <td class="space-y-1 px-4 py-3">
                                <x-badge :color="match ($event->status->value) { 'published' => 'green', 'ongoing' => 'blue', 'cancelled' => 'red', 'draft' => 'slate', default => 'yellow' }" :label="$event->status->label()" />
                                @if ($event->is_demo)
                                    <p class="text-[11px] font-medium text-amber-700">Contoh demo — tampil lokal, tersembunyi di production</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2 text-xs">
                                    <a href="{{ route('admin.events.show', $event) }}" class="border border-stone-300 px-2.5 py-1 font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Detail</a>
                                    <a href="{{ route('admin.events.edit', $event) }}" class="border border-stone-300 px-2.5 py-1 font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Edit</a>
                                    @if ($event->status->value !== 'published')
                                        <form method="POST" action="{{ route('admin.events.publish', $event) }}">@csrf<button class="border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700 transition hover:bg-emerald-100">Publikasikan</button></form>
                                    @else
                                        <form method="POST" action="{{ route('admin.events.unpublish', $event) }}">@csrf<button class="border border-amber-200 bg-amber-50 px-2.5 py-1 font-medium text-amber-700 transition hover:bg-amber-100">Jadikan Draft</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Hapus event ini? Tindakan tidak dapat dibatalkan.')">@csrf @method('DELETE')<button class="border border-rose-200 bg-rose-50 px-2.5 py-1 font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-stone-400">Belum ada event. Klik “Buat Event” untuk menambahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $events->links() }}</div>
@endsection
