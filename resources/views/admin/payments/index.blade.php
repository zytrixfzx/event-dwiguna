@extends('layouts.admin')

@section('heading', 'Pembayaran Demo')
@section('subheading', 'Pantau seluruh riwayat dan status transaksi simulasi.')

@section('content')
    <div class="mb-5 border border-orange-200 bg-orange-50 px-4 py-3 text-xs leading-6 text-orange-900">
        <strong class="uppercase tracking-[0.08em]">DEMO PAYMENT / Simulasi.</strong> Seluruh transaksi di halaman ini adalah simulasi. Tidak ada uang sungguhan, gateway, atau rekening asli. Data ini bukan bukti pembayaran resmi.
    </div>

    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode, nama, atau email" class="min-w-56 flex-1 border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
        <select name="status" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
            <option value="">Semua Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status['value'] }}" @selected($filters['status'] === $status['value'])>{{ $status['label'] }}</option>
            @endforeach
        </select>
        <select name="method" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
            <option value="">Semua Metode</option>
            @foreach ($methods as $method)
                <option value="{{ $method['value'] }}" @selected($filters['method'] === $method['value'])>{{ $method['label'] }}</option>
            @endforeach
        </select>
        <select name="event_id" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-dwiguna">
            <option value="">Semua Event</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected($filters['event_id'] === $event->id)>{{ $event->title }}</option>
            @endforeach
        </select>
        <button class="bg-dwiguna px-4 py-2 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Filter</button>
    </form>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Kode Transaksi</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Metode</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($payments as $payment)
                        <tr class="hover:bg-stone-50/70">
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs font-medium text-charcoal">{{ $payment->code }}</p>
                                <p class="text-[11px] text-stone-400">Percobaan #{{ $payment->attempt }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-charcoal">{{ $payment->registration?->name ?? '-' }}</p>
                                <p class="text-xs text-stone-400">{{ $payment->registration?->email ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $payment->event?->title ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-stone-600">{{ $payment->method?->label() ?? 'Belum dipilih' }}</td>
                            <td class="px-4 py-3 font-medium text-charcoal">{{ $payment->amountLabel() }}</td>
                            <td class="px-4 py-3"><x-badge :color="match ($payment->status->value) { 'paid' => 'green', 'failed' => 'red', 'expired' => 'slate', default => 'yellow' }" :label="$payment->status->label()" /></td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $payment->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('admin.payments.show', $payment) }}" class="border border-stone-300 px-2.5 py-1 text-xs font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-stone-400">Belum ada transaksi simulasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $payments->links() }}</div>
@endsection
