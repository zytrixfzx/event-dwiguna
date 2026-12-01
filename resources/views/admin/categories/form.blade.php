@extends('layouts.admin')

@section('heading', $category->exists ? 'Sunting Kategori' : 'Kategori Baru')

@section('content')
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="max-w-2xl border border-stone-200 bg-white p-6">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="space-y-5">
            <div>
                <label class="mb-1 block text-sm font-medium" for="name">Nama Kategori</label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="slug">Slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('description', $category->description) }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="color">Warna</label>
                <div class="flex items-center gap-3"><input id="color" type="color" name="color" value="{{ old('color', $category->color ?: '#f97316') }}" class="h-10 w-16 border border-stone-300"><span class="text-xs text-stone-400">Digunakan pada badge kategori di website.</span></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-orange-600" @checked(old('is_active', $category->is_active))> Aktif ditampilkan</label>
        </div>
        <div class="mt-7 flex gap-3">
            <a href="{{ route('admin.categories.index') }}" class="border border-stone-300 px-5 py-2.5 text-sm font-semibold text-stone-600">Batal</a>
            <button type="submit" class="bg-dwiguna px-5 py-2.5 text-sm font-semibold text-white">Simpan</button>
        </div>
    </form>
@endsection
