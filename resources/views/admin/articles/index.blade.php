@extends('layouts.admin')

@section('heading', 'Artikel & Informasi')
@section('subheading', 'Kelola berita, pengumuman, dan dokumentasi kegiatan.')

@section('content')
    <div class="mb-5 flex justify-end"><a href="{{ route('admin.articles.create') }}" class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white">+ Artikel Baru</a></div>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Judul</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Diterbitkan</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($articles as $article)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($article->thumbnailUrl())<img src="{{ $article->thumbnailUrl() }}" alt="" class="h-10 w-14 object-cover">@endif
                                    <div><p class="font-semibold">{{ $article->title }}</p><p class="font-mono text-xs text-stone-400">{{ $article->slug }}</p></div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $article->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3"><x-badge :color="$article->status === \App\Enums\ArticleStatus::Published ? 'green' : 'slate'" :label="$article->status->label()" /></td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $article->published_at?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2 text-xs">
                                    <a href="{{ route('articles.show', $article) }}" target="_blank" class="border border-stone-300 px-2.5 py-1 font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Lihat</a>
                                    <a href="{{ route('admin.articles.edit', $article) }}" class="border border-stone-300 px-2.5 py-1 font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Edit</a>
                                    <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" onsubmit="return confirm('Hapus artikel ini?')">@csrf @method('DELETE')<button class="border border-rose-200 bg-rose-50 px-2.5 py-1 font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-stone-400">Belum ada artikel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $articles->links() }}</div>
@endsection
