@extends('layouts.public')

@section('title', 'Checkout Simulasi — '.($siteSettings['site_name'] ?? 'DWIGUNA EVENTHUB'))

@section('content')
    <section class="border-b border-stone-200 bg-paper">
        <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-14">
            <a href="{{ route('events.show', $event) }}" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500 transition hover:text-dwiguna-dark">← Kembali ke detail event</a>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <span class="border border-orange-200 bg-orange-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-orange-900">Simulasi</span>
                <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-400">Demo Payment</span>
            </div>
            <h1 class="mt-4 font-display text-4xl leading-tight text-charcoal sm:text-5xl">Checkout pembayaran demo</h1>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-stone-600">Halaman ini hanya mensimulasikan pembayaran untuk demonstrasi. Tidak ada uang sungguhan, gateway, atau rekening asli. Anda tidak akan diminta PIN, password, atau OTP.</p>
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-12" x-data="{ deadline: new Date('{{ $payment->expires_at->toIso8601String() }}').getTime(), remaining: '', tick() { const diff = this.deadline - Date.now(); if (diff <= 0) { this.remaining = 'Waktu habis'; return; } const m = Math.floor(diff / 60000); const s = Math.floor((diff % 60000) / 1000); this.remaining = String(m).padStart(2, '0')+':'+String(s).padStart(2, '0'); }, init() { this.tick(); setInterval(() => this.tick(), 1000); } }">
        <div class="grid gap-8 lg:grid-cols-[1fr_320px]">
            <div class="space-y-6">
                <section class="border border-stone-200 bg-white p-6 sm:p-7">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 pb-5">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Detail Transaksi Simulasi</p>
                            <p class="mt-2 text-sm text-stone-500">Kode: <span class="font-mono font-medium text-charcoal">{{ $payment->code }}</span> · Percobaan ke-{{ $payment->attempt }}</p>
                        </div>
                        <x-badge :color="match ($payment->status->value) { 'paid' => 'green', 'failed' => 'red', 'expired' => 'slate', default => 'yellow' }" :label="$payment->status->label()" />
                    </div>

                    <dl class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Event</dt><dd class="mt-1 text-sm font-medium text-charcoal">{{ $event->title }}</dd><dd class="mt-1 text-xs leading-5 text-stone-500">{{ $event->starts_at->translatedFormat('d F Y, H:i') }} WIB · {{ $event->venue }}</dd></div>
                        <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Peserta</dt><dd class="mt-1 text-sm font-medium text-charcoal">{{ $registration->name }}</dd><dd class="mt-1 text-xs leading-5 text-stone-500">{{ $registration->email }}</dd></div>
                        <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Kategori Tiket</dt><dd class="mt-1 text-sm font-medium text-charcoal">{{ $payment->ticketType?->name ?? 'Reguler' }}</dd></div>
                        <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Batas Waktu</dt><dd class="mt-1 text-sm font-medium text-charcoal" x-text="remaining">{{ $payment->expires_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}</dd><dd class="mt-1 text-xs leading-5 text-stone-500">{{ $payment->expires_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                    </dl>
                </section>

                @if ($payment->status === \App\Enums\PaymentStatus::Pending)
                    <form method="POST" action="{{ route('checkout.simulate', $payment) }}" x-data="{ submitting: false }" @submit="submitting = true" class="border border-stone-200 bg-white p-6 sm:p-7">
                        @csrf
                        <div class="border border-orange-200 bg-orange-50 px-4 py-3 text-xs leading-6 text-orange-900">
                            <strong class="uppercase tracking-[0.08em]">DEMO PAYMENT / Simulasi.</strong> Tombol di bawah hanya mengubah status simulasi pada sistem ini. Jangan gunakan sebagai bukti transaksi sungguhan.
                        </div>

                        @if ($errors->any())
                            <div class="mt-4 border-l-2 border-stone-400 bg-stone-100 px-4 py-3 text-sm text-stone-800">
                                <p class="font-semibold">Mohon periksa kembali:</p>
                                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif

                        <p class="mt-7 text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Metode Demo</p>
                        <p class="mt-2 text-sm text-stone-600">Pilihan ini tidak menghubungkan Anda ke penyedia pembayaran mana pun.</p>
                        <div class="mt-4 space-y-3">
                            @foreach ($methods as $method)
                                <label class="flex cursor-pointer items-start gap-3 border border-stone-200 p-4 transition has-[:checked]:border-dwiguna has-[:checked]:bg-dwiguna-soft/40">
                                    <input type="radio" name="method" value="{{ $method['value'] }}" class="mt-1 h-4 w-4 border-stone-300 text-dwiguna focus:ring-dwiguna/30" @checked(old('method', $methods[0]['value']) === $method['value'])>
                                    <span class="flex-1">
                                        <span class="block text-sm font-semibold text-charcoal">{{ $method['label'] }}</span>
                                        <span class="mt-1 block text-xs leading-5 text-stone-500">{{ $method['description'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-6">
                            <label for="failure_reason" class="mb-1.5 block text-sm font-medium text-charcoal">Alasan jika simulasi gagal <span class="text-xs font-normal text-stone-400">(opsional saat berhasil)</span></label>
                            <select id="failure_reason" name="failure_reason" class="w-full border border-stone-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                                <option value="">— Pilih saat simulasi gagal —</option>
                                @foreach ($failureReasons as $reason)
                                    <option value="{{ $reason['value'] }}" @selected(old('failure_reason') === $reason['value'])>{{ $reason['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mt-7 grid gap-3 border-t border-stone-200 pt-6 sm:grid-cols-2">
                            <button type="submit" name="outcome" value="success" :disabled="submitting" class="bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark disabled:cursor-wait disabled:opacity-70" x-text="submitting ? 'Memproses simulasi...' : 'Simulasikan Berhasil'">Simulasikan Berhasil</button>
                            <button type="submit" name="outcome" value="failure" :disabled="submitting" class="border border-stone-300 bg-white px-5 py-3 text-sm font-semibold text-stone-700 transition hover:bg-stone-50 disabled:cursor-wait disabled:opacity-70" x-text="submitting ? 'Memproses simulasi...' : 'Simulasikan Gagal'">Simulasikan Gagal</button>
                        </div>
                        <p class="mt-4 text-center text-[11px] leading-5 text-stone-500">Setelah simulasi berhasil, tiket QR dan email otomatis diproses oleh sistem.</p>
                    </form>
                @else
                    <section class="border border-stone-200 bg-white p-6 sm:p-7">
                        <div class="border border-orange-200 bg-orange-50 px-4 py-3 text-xs leading-6 text-orange-900">
                            <strong class="uppercase tracking-[0.08em]">DEMO PAYMENT / Simulasi.</strong> Transaksi ini {{ strtolower($payment->status->label()) }}. Tidak ada pembayaran sungguhan yang terjadi.
                        </div>
                        @if ($payment->failureReasonLabel())
                            <p class="mt-4 text-sm text-stone-600">Alasan terakhir: <span class="font-medium text-charcoal">{{ $payment->failureReasonLabel() }}</span></p>
                        @endif
                        @if ($canRetry)
                            <form method="POST" action="{{ route('checkout.retry', $payment) }}" class="mt-6">
                                @csrf
                                <button type="submit" class="bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Buat Percobaan Simulasi Baru</button>
                            </form>
                        @endif
                    </section>
                @endif
            </div>

            <aside class="space-y-4">
                <div class="border border-stone-200 bg-white p-6 lg:sticky lg:top-24">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Total Simulasi</p>
                    <p class="mt-3 font-display text-4xl text-dwiguna-dark">{{ $payment->amountLabel() }}</p>
                    <p class="mt-1 text-xs text-stone-500">IDR · nominal contoh, bukan tagihan sungguhan.</p>
                    <div class="mt-5 space-y-2 border-t border-stone-200 pt-5 text-sm text-stone-600">
                        <p class="flex justify-between gap-4"><span>Status</span><span class="font-medium text-charcoal">{{ $payment->status->label() }}</span></p>
                        <p class="flex justify-between gap-4"><span>Metode</span><span class="font-medium text-charcoal">{{ $payment->method?->label() ?? 'Belum dipilih' }}</span></p>
                        <p class="flex justify-between gap-4"><span>Percobaan</span><span class="font-medium text-charcoal">#{{ $payment->attempt }}</span></p>
                    </div>
                </div>
                <div class="border border-stone-200 bg-stone-50 p-5 text-xs leading-6 text-stone-600">
                    <p class="font-semibold uppercase tracking-[0.14em] text-stone-500">Keamanan simulasi</p>
                    <p class="mt-2">Tidak ada kolom PIN, kata sandi, OTP, nomor rekening, atau data kartu. Jika ada pihak yang meminta informasi tersebut, itu bukan dari sistem ini.</p>
                </div>
            </aside>
        </div>
    </div>
@endsection
