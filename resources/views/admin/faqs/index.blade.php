@extends('layouts.admin')

@section('heading', 'FAQ')
@section('subheading', 'Kelola pertanyaan yang ditampilkan di halaman Informasi.')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="border border-stone-200 bg-white p-6">
            <h2 class="font-display text-xl text-charcoal">Tambah FAQ</h2>
            <form method="POST" action="{{ route('admin.faqs.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="question" class="mb-1 block text-sm font-medium">Pertanyaan</label>
                    <input id="question" name="question" value="{{ old('question') }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label for="answer" class="mb-1 block text-sm font-medium">Jawaban</label>
                    <textarea id="answer" name="answer" rows="5" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('answer') }}</textarea>
                </div>
                <div>
                    <label for="sort_order" class="mb-1 block text-sm font-medium">Urutan</label>
                    <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $faqs->count() + 1) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-orange-600" checked> Aktif ditampilkan</label>
                <button class="w-full bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white">Tambah FAQ</button>
            </form>
        </section>

        <section class="space-y-4 xl:col-span-2">
            @forelse ($faqs as $faq)
                <details class="border border-stone-200 bg-white p-5">
                    <summary class="cursor-pointer text-sm font-semibold">{{ $faq->sort_order }}. {{ $faq->question }}</summary>
                    <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Pertanyaan</label>
                            <input name="question" value="{{ old('question', $faq->question) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Jawaban</label>
                            <textarea name="answer" rows="4" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('answer', $faq->answer) }}</textarea>
                        </div>
                        <div class="flex flex-wrap items-end gap-3">
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Urutan</label>
                                <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $faq->sort_order) }}" class="w-24 border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                            </div>
                            <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-orange-600" @checked($faq->is_active)> Aktif</label>
                            <button class="ml-auto bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Simpan</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" class="mt-3 border-t border-stone-200 pt-3" onsubmit="return confirm('Hapus FAQ ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-xs font-semibold text-rose-600 hover:underline">Hapus FAQ</button>
                    </form>
                </details>
            @empty
                <div class="border border-dashed border-stone-300 bg-white p-10 text-center text-sm text-stone-400">Belum ada FAQ.</div>
            @endforelse
        </section>
    </div>
@endsection
