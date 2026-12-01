@extends('layouts.admin')

@section('heading', 'Sertifikat')
@section('subheading', 'Sertifikat kehadiran yang diterbitkan otomatis maupun manual.')

@section('content')
    @if ($errors->any())
        <div class="mb-5 border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            <p class="font-semibold">Sertifikat tidak diterbitkan:</p>
            <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <select name="event_id" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <option value="">Semua Event</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected($filters['event_id'] === $event->id)>{{ $event->title }}</option>
            @endforeach
        </select>
        <select name="status" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
            <option value="">Semua Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="bg-charcoal px-4 py-2 text-sm font-medium text-white transition hover:bg-black">Filter</button>
    </form>

    <form method="POST" action="{{ route('admin.certificates.store') }}" class="mb-5 flex flex-col gap-3 border border-stone-200 bg-white p-5 sm:flex-row sm:items-end">
        @csrf
        <div class="min-w-0 flex-1">
            <label for="registration_id" class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">Terbitkan untuk peserta</label>
            <select id="registration_id" name="registration_id" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                <option value="">Pilih peserta tanpa sertifikat...</option>
                @forelse ($eligibleParticipants as $participant)
                    <option value="{{ $participant->id }}" @selected(old('registration_id') == $participant->id)>{{ $participant->name }} — {{ $participant->event->title }} ({{ $participant->code }})</option>
                @empty
                    <option value="" disabled>Belum ada peserta yang bisa diterbitkan</option>
                @endforelse
            </select>
        </div>
        <button class="bg-dwiguna px-5 py-2.5 text-sm font-semibold text-white" @disabled($eligibleParticipants->isEmpty())>Terbitkan Sertifikat</button>
        <p class="w-full text-xs text-stone-400">Sertifikat hanya diterbitkan bila kehadiran lengkap dan template aktif tersedia.</p>
    </form>

    <div class="overflow-hidden border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">
                    <tr><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Diterbitkan</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($certificates as $certificate)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-dwiguna-dark">{{ $certificate->number }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $certificate->registration->name }}</p>
                                <p class="text-xs text-stone-400">{{ $certificate->registration->code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $certificate->event->title }}</td>
                            <td class="px-4 py-3"><x-badge :color="match ($certificate->status->value) { 'issued' => 'blue', 'sent' => 'green', 'cancelled' => 'red', default => 'slate' }" :label="$certificate->status->label()" /></td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $certificate->issued_at?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.certificates.show', $certificate) }}" class="border border-stone-300 px-2.5 py-1 text-xs font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-stone-400">Belum ada sertifikat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $certificates->links() }}</div>
@endsection
