@extends('layouts.admin')

@section('heading', 'Akses Scanner Dibuat')
@section('subheading', $access->label)

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        @if ($token)
            <section class="border border-emerald-200 bg-emerald-50 p-6" x-data="{ copied: false, copyError: '' }">
                <h2 class="font-display text-2xl text-charcoal text-emerald-800">Simpan tautan ini sekarang</h2>
                <p class="mt-2 text-sm leading-6 text-emerald-700">Token mentah hanya ditampilkan sekali. Setelah halaman ini ditutup, tautan tidak dapat dilihat kembali.</p>
                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <input id="scanner-url" x-ref="url" type="text" readonly value="{{ route('scanner.show', $token) }}" class="min-w-0 flex-1 border border-emerald-300 bg-white px-3 py-2 font-mono text-xs" @focus="$el.select()">
                    <button type="button" class="bg-emerald-700 px-4 py-2 text-sm font-semibold text-white" @click="async () => { try { await navigator.clipboard.writeText($refs.url.value); copied = true; copyError = ''; } catch (e) { $refs.url.select(); copied = document.execCommand('copy'); copyError = copied ? '' : 'Salin gagal. Pilih dan salin tautan secara manual.'; } }">Salin Tautan</button>
                </div>
                <p class="mt-2 text-xs font-medium text-emerald-700" x-show="copied" x-cloak>Tautan tersalin.</p>
                <p class="mt-2 text-xs font-medium text-rose-700" x-show="copyError" x-cloak x-text="copyError"></p>
                <a href="{{ route('scanner.show', $token) }}" target="_blank" class="mt-4 inline-block border border-emerald-400 bg-white px-4 py-2 text-sm font-semibold text-emerald-700">Buka Scanner ↗</a>
            </section>
        @else
            <div class="border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Token tidak ditampilkan ulang. Buat akses baru jika memerlukan tautan scanner.</div>
        @endif

        <section class="border border-stone-200 bg-white p-6">
            <h2 class="font-display text-xl text-charcoal">Detail Akses</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                @foreach ([
                    'Label' => $access->label,
                    'Event' => $access->event?->title ?? 'Semua Event',
                    'Dibuat' => $access->created_at->translatedFormat('d F Y, H:i'),
                    'Berlaku Hingga' => $access->expires_at?->translatedFormat('d F Y, H:i') ?? 'Sampai dicabut',
                    'Terakhir Dipakai' => $access->last_used_at?->translatedFormat('d F Y, H:i') ?? '-',
                    'Status' => $access->isValid() ? 'Aktif' : 'Nonaktif',
                ] as $label => $value)
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">{{ $label }}</dt><dd class="mt-1 font-medium">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.scanner-accesses.index') }}" class="border border-stone-300 px-5 py-2.5 text-sm font-semibold text-stone-600">Kembali ke Daftar</a>
            @if ($access->isValid())
                <form method="POST" action="{{ route('admin.scanner-accesses.destroy', $access) }}" onsubmit="return confirm('Cabut akses scanner ini?')">@csrf @method('DELETE')<button class="bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white">Cabut Akses</button></form>
            @elseif ($access->revoked_at !== null && ($access->expires_at === null || $access->expires_at->isFuture()))
                <form method="POST" action="{{ route('admin.scanner-accesses.activate', $access) }}" onsubmit="return confirm('Aktifkan kembali akses scanner ini?')">@csrf<button class="bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white">Aktifkan Kembali</button></form>
            @endif
        </div>
    </div>
@endsection
