@extends('layouts.admin')

@section('heading', 'Log Email')
@section('subheading', 'Pantau status pengiriman tiket dan sertifikat.')

@section('content')
    @if ($errors->any())
        <div class="mb-5 border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="mb-5 border border-stone-200 bg-white p-5">
        <h2 class="text-sm font-medium">Identitas pengirim</h2>
        <p class="mt-1 font-mono text-xs text-stone-600">{{ $mailFromLabel }}</p>
        @if ($mailIssues !== [])
            <ul class="mt-3 list-disc pl-5 text-xs leading-5 text-amber-700">
                @foreach ($mailIssues as $issue)<li>{{ $issue }}</li>@endforeach
            </ul>
        @else
            <p class="mt-3 text-xs text-emerald-700">Konfigurasi email siap digunakan.</p>
        @endif
    </section>

    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <select name="status" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <option value="">Semua Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Filter</button>
    </form>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Penerima</th><th class="px-4 py-3">Subjek</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Percobaan</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $log->recipient }}</p>
                                <p class="text-xs text-stone-400">{{ $log->registration?->name ?? $log->certificate?->registration?->name ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $log->subject }}</td>
                            <td class="px-4 py-3 text-xs">{{ class_basename($log->mailable) }}</td>
                            <td class="px-4 py-3"><x-badge :color="match ($log->status->value) { 'sent' => 'green', 'failed' => 'red', 'simulated' => 'blue', default => 'yellow' }" :label="$log->status->label()" /></td>
                            <td class="px-4 py-3 text-xs">{{ $log->attempts }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.email-logs.retry', $log) }}">@csrf<button class="border border-stone-300 px-2.5 py-1 text-xs font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Kirim Ulang</button></form>
                            </td>
                        </tr>
                        @if ($log->error)
                            <tr class="bg-rose-50/50"><td colspan="7" class="px-4 py-2 font-mono text-[11px] text-rose-700">{{ Str::limit($log->error, 300) }}</td></tr>
                        @endif
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-stone-400">Belum ada email tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $logs->links() }}</div>
@endsection
