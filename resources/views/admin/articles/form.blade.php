@extends('layouts.admin')

@section('heading', $article->exists ? 'Sunting Artikel' : 'Artikel Baru')
@section('subheading', 'Tulis informasi untuk publikasi website.')

@section('content')
    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if ($article->exists) @method('PUT') @endif

        <section class="border border-stone-200 bg-white p-6">
            <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="title" class="mb-1 block text-sm font-medium">Judul Artikel <span class="text-rose-500">*</span></label>
                    <input id="title" name="title" value="{{ old('title', $article->title) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label for="slug" class="mb-1 block text-sm font-medium">Slug</label>
                    <input id="slug" name="slug" value="{{ old('slug', $article->slug) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label for="article_category_id" class="mb-1 block text-sm font-medium">Kategori</label>
                    <select id="article_category_id" name="article_category_id" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="">— Pilih Kategori —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('article_category_id', $article->article_category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="excerpt" class="mb-1 block text-sm font-medium">Ringkasan</label>
                    <textarea id="excerpt" name="excerpt" rows="3" maxlength="500" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('excerpt', $article->excerpt) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label for="body" class="mb-1 block text-sm font-medium">Isi Artikel <span class="text-rose-500">*</span></label>
                    <textarea id="body" name="body" rows="12" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('body', $article->body) }}</textarea>
                    <p class="mt-1 text-xs text-stone-400">Boleh menggunakan HTML sederhana seperti &lt;p&gt;, &lt;strong&gt;, dan &lt;ul&gt;.</p>
                </div>
                <div>
                    <label for="thumbnail" class="mb-1 block text-sm font-medium">Gambar Sampul</label>
                    <input id="thumbnail" type="file" name="thumbnail" accept="image/*" class="w-full text-sm">
                    @if ($article->thumbnailUrl())<img src="{{ $article->thumbnailUrl() }}" alt="Sampul saat ini" class="mt-2 h-24 object-cover">@endif
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                    <select id="status" name="status" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $article->status?->value ?? 'draft') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <label for="published_at" class="mb-1 mt-3 block text-sm font-medium">Tanggal Publikasi</label>
                    <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.articles.index') }}" class="border border-stone-300 px-5 py-3 text-sm font-semibold text-stone-600">Batal</a>
            <button type="submit" class="bg-dwiguna px-6 py-3 text-sm font-semibold text-white">{{ $article->exists ? 'Simpan Perubahan' : 'Simpan Artikel' }}</button>
        </div>
    </form>
@endsection
