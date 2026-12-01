@extends('layouts.admin')

@section('heading', 'Detail Sertifikat')
@section('subheading', $certificate->number)

@section('content')
    @if ($errors->any())
        <div class="mb-5 border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.certificates.index') }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">← Kembali</a>
        @if ($certificate->pdf_path)
            <a href="{{ route('admin.certificates.download', $certificate) }}" class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Unduh PDF</a>
            <form method="POST" action="{{ route('admin.certificates.resend', $certificate) }}">@csrf<button class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">Kirim Ulang Email</button></form>
        @else
            <form method="POST" action="{{ route('admin.certificates.issue', $certificate) }}">@csrf<button class="bg-dwiguna px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Terbitkan Sekarang</button></form>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="border border-stone-200 bg-white p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display text-2xl text-charcoal">Sertifikat Kehadiran</h2>
                <x-badge :color="match ($certificate->status->value) { 'issued' => 'blue', 'sent' => 'green', 'cancelled' => 'red', default => 'slate' }" :label="$certificate->status->label()" />
            </div>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                @foreach ([
                    'Nomor' => $certificate->number,
                    'Peserta' => $certificate->registration->name,
                    'Email' => $certificate->registration->email,
                    'Event' => $certificate->event->title,
                    'Template' => $certificate->template?->name ?? '-',
                    'Diterbitkan' => $certificate->issued_at?->translatedFormat('d F Y, H:i') ?? '-',
                    'Terkirim' => $certificate->sent_at?->translatedFormat('d F Y, H:i') ?? '-',
                    'Dibatalkan' => $certificate->cancelled_at?->translatedFormat('d F Y, H:i') ?? '-',
                ] as $label => $value)
                    <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">{{ $label }}</dt><dd class="mt-1 font-medium">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <a href="{{ route('admin.registrations.show', $certificate->registration) }}" class="mt-5 inline-block text-sm font-semibold text-dwiguna-dark hover:underline">Lihat detail pendaftaran →</a>
        </section>

        <aside class="border border-stone-200 bg-white p-6">
            <h2 class="font-display text-xl text-charcoal">Perbarui Status</h2>
            <form method="POST" action="{{ route('admin.certificates.update', $certificate) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <select name="status" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    @foreach (\App\Enums\CertificateStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected($certificate->status === $status)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button class="w-full bg-charcoal px-4 py-2.5 text-sm font-semibold text-white">Simpan Status</button>
            </form>
            <p class="mt-4 text-xs leading-5 text-stone-400">Sertifikat otomatis diterbitkan setelah peserta melakukan check-in dan check-out pada event yang mewajibkan kehadiran lengkap.</p>
        </aside>
    </div>

    <section class="mt-6 border border-stone-200 bg-white p-6">
        <h2 class="font-display text-xl text-charcoal">Riwayat Email Sertifikat</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 text-stone-500"><tr><th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Percobaan</th><th class="px-3 py-2">Catatan</th></tr></thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($emailLogs as $log)
                        <tr>
                            <td class="px-3 py-2">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-3 py-2"><x-badge :color="match ($log->status->value) { 'sent' => 'green', 'failed' => 'red', 'simulated' => 'blue', default => 'yellow' }" :label="$log->status->label()" /></td>
                            <td class="px-3 py-2">{{ $log->attempts }}</td>
                            <td class="px-3 py-2 text-stone-500">{{ $log->error ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-stone-400">Belum ada riwayat email.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
