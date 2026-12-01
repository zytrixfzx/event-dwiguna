@extends('layouts.admin')

@section('heading', 'Galeri Kegiatan')
@section('subheading', 'Unggah dan kelola dokumentasi foto kegiatan sekolah.')

@section('content')
    <section class="mb-6 border border-stone-200 bg-white p-6">
        <h2 class="font-display text-xl text-charcoal">Tambah Foto</h2>
        <form method="POST" action="{{ route('admin.galleries.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 md:grid-cols-2">
            @csrf
            <div>
                <label for="title" class="mb-1 block text-sm font-medium">Judul Foto</label>
                <input id="title" name="title" value="{{ old('title') }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            </div>
            <div>
                <label for="event_id" class="mb-1 block text-sm font-medium">Event Terkait</label>
                <select id="event_id" name="event_id" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <option value="">— Tidak ada —</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected(old('event_id') == $event->id)>{{ $event->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="caption" class="mb-1 block text-sm font-medium">Keterangan</label>
                <input id="caption" name="caption" value="{{ old('caption') }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            </div>
            <div>
                <label for="image" class="mb-1 block text-sm font-medium">Berkas Gambar <span class="text-rose-500">*</span></label>
                <input id="image" type="file" name="image" accept="image/*" required class="w-full text-sm">
            </div>
            <div>
                <label for="sort_order" class="mb-1 block text-sm font-medium">Urutan</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', 0) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-orange-600" checked> Aktif ditampilkan</label>
            </div>
            <div class="md:col-span-2"><button class="bg-dwiguna px-5 py-2.5 text-sm font-semibold text-white">Unggah Foto</button></div>
        </form>
    </section>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($galleries as $gallery)
            <details class="overflow-hidden border border-stone-200 bg-white">
                <summary class="cursor-pointer p-3">
                    <img src="{{ $gallery->url() }}" alt="{{ $gallery->title }}" class="aspect-video w-full object-cover" loading="lazy">
                    <p class="mt-3 text-sm font-semibold">{{ $gallery->title }}</p>
                    <p class="text-xs text-stone-400">{{ $gallery->event?->title ?? 'Tanpa event' }} • Urutan {{ $gallery->sort_order }}</p>
                </summary>
                <form method="POST" action="{{ route('admin.galleries.update', $gallery) }}" enctype="multipart/form-data" class="space-y-3 border-t border-stone-200 p-4">
                    @csrf
                    @method('PUT')
                    <input name="title" value="{{ old('title', $gallery->title) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <select name="event_id" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="">— Tidak ada —</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected(old('event_id', $gallery->event_id) == $event->id)>{{ $event->title }}</option>
                        @endforeach
                    </select>
                    <input name="caption" value="{{ old('caption', $gallery->caption) }}" placeholder="Keterangan" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <div class="flex gap-2">
                        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $gallery->sort_order) }}" class="w-24 border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <input type="file" name="image" accept="image/*" class="min-w-0 flex-1 text-xs">
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-orange-600" @checked($gallery->is_active)> Aktif</label>
                    <div class="flex gap-2">
                        <button class="flex-1 bg-charcoal px-3 py-2 text-xs font-semibold text-white">Simpan</button>
                        <button form="delete-gallery-{{ $gallery->id }}" type="submit" class="bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">Hapus</button>
                    </div>
                </form>
                <form id="delete-gallery-{{ $gallery->id }}" method="POST" action="{{ route('admin.galleries.destroy', $gallery) }}" class="hidden" onsubmit="return confirm('Hapus foto ini?')">
                    @csrf
                    @method('DELETE')
                </form>
            </details>
        @empty
            <p class="col-span-full border border-dashed border-stone-300 bg-white p-10 text-center text-sm text-stone-400">Belum ada foto di galeri.</p>
        @endforelse
    </div>
    <div class="mt-5">{{ $galleries->links() }}</div>
@endsection
