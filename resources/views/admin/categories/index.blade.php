@extends('layouts.admin')

@section('heading', 'Kategori Event')
@section('subheading', 'Kelola kategori yang tersedia saat membuat event.')

@section('content')
    <div class="mb-5 flex justify-end"><a href="{{ route('admin.categories.create') }}" class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white">+ Kategori Baru</a></div>
    <div class="overflow-hidden border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500"><tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Slug</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3"><div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full" style="background:{{ $category->color }}"></span><span class="font-semibold">{{ $category->name }}</span></div><p class="mt-1 text-xs text-stone-400">{{ $category->description }}</p></td>
                        <td class="px-4 py-3 text-xs text-stone-500">{{ $category->slug }}</td>
                        <td class="px-4 py-3 text-xs">{{ $category->events_count }}</td>
                        <td class="px-4 py-3"><x-badge :color="$category->is_active ? 'green' : 'slate'" :label="$category->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2 text-xs">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="border border-stone-200 px-2 py-1 font-medium">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="border border-rose-200 bg-rose-50 px-2.5 py-1 font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-stone-400">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
