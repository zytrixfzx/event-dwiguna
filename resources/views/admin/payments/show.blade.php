@extends('layouts.admin')

@section('heading', 'Detail Pembayaran Demo')
@section('subheading', $payment->code)

@section('content')
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.payments.index') }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">← Kembali ke Riwayat</a>
        <a href="{{ route('admin.registrations.show', $payment->registration) }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">Lihat Pendaftaran</a>
    </div>

    <div class="mb-5 border border-orange-200 bg-orange-50 px-4 py-3 text-xs leading-6 text-orange-900">
        <strong class="uppercase tracking-[0.08em]">Demo Payment / Simulasi.</strong> Transaksi ini hanya simulasi pada aplikasi. Bukan bukti transfer, bukan bukti pembayaran resmi, dan tidak melibatkan uang sungguhan atau gateway eksternal.
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            <section class="border border-stone-200 bg-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 pb-5">
                    <div>
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Ringkasan Transaksi Simulasi</p>
                        <p class="mt-2 font-mono text-xs text-stone-500">{{ $payment->code }} · Percobaan ke-{{ $payment->attempt }}</p>
                    </div>
                    <x-badge :color="match ($payment->status->value) { 'paid' => 'green', 'failed' => 'red', 'expired' => 'slate', default => 'yellow' }" :label="$payment->status->label()" />
                </div>
                <dl class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                    <div><dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">Jumlah Simulasi</dt><dd class="mt-1 font-display text-3xl text-dwiguna-dark">{{ $payment->amountLabel() }}</dd></div>
                    <div><dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">Metode Demo</dt><dd class="mt-1 text-sm font-medium text-charcoal">{{ $payment->method?->label() ?? 'Belum dipilih' }}</dd></div>
                    <div><dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">Dibuat</dt><dd class="mt-1 text-sm text-charcoal">{{ $payment->created_at->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                    <div><dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">Kedaluwarsa</dt><dd class="mt-1 text-sm text-charcoal">{{ $payment->expires_at->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                    <div><dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">Dikonfirmasi (Demo)</dt><dd class="mt-1 text-sm text-charcoal">{{ $payment->paid_at?->translatedFormat('d F Y, H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">Alasan Gagal</dt><dd class="mt-1 text-sm text-charcoal">{{ $payment->failureReasonLabel() ?? '—' }}</dd></div>
                </dl>
            </section>

            @if ($payment->meta)
                <section class="border border-stone-200 bg-white p-6">
                    <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Metadata Simulasi</p>
                    <pre class="mt-3 overflow-x-auto border border-stone-200 bg-stone-50 p-4 text-xs leading-6 text-stone-600">{{ json_encode($payment->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="border border-stone-200 bg-white p-6">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Peserta & Event</p>
                <div class="mt-4 divide-y divide-stone-200 border-y border-stone-200">
                    @foreach ([
                        'Nama' => $payment->registration?->name ?? '-',
                        'Email' => $payment->registration?->email ?? '-',
                        'Kode Registrasi' => $payment->registration?->code ?? '-',
                        'Event' => $payment->event?->title ?? '-',
                        'Kategori Tiket' => $payment->ticketType?->name ?? '-',
                        'Status Pendaftaran' => $payment->registration?->status?->label() ?? '-',
                        'Tiket QR' => $payment->registration?->ticket ? 'Terbit' : 'Belum terbit',
                    ] as $label => $value)
                        <div class="flex justify-between gap-3 py-3 text-sm"><span class="text-stone-500">{{ $label }}</span><span class="text-right font-medium text-charcoal">{{ $value }}</span></div>
                    @endforeach
                </div>
            </section>
            <section class="border border-stone-200 bg-stone-50 p-5 text-xs leading-6 text-stone-600">
                <p class="font-medium uppercase tracking-[0.14em] text-stone-500">Catatan administrasi</p>
                <p class="mt-2">Status lunas pada transaksi ini berasal dari simulasi internal. Jangan gunakan sebagai dasar penerimaan uang atau pencairan dana.</p>
            </section>
        </aside>
    </div>
@endsection
