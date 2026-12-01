@extends('layouts.admin')

@section('heading', 'Detail Pendaftaran')
@section('subheading', $registration->code.' — '.$registration->event->title)

@section('content')
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.registrations.index') }}" class="border border-stone-300 px-4 py-2 text-sm font-medium text-charcoal transition hover:border-stone-400">← Kembali</a>
        @if ($registration->ticket)
            <form method="POST" action="{{ route('admin.registrations.resend', $registration) }}">
                @csrf
                <button class="bg-dwiguna px-4 py-2 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Kirim Ulang Tiket</button>
            </form>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            <section class="border border-stone-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 pb-5">
                    <div>
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Pendaftar</p>
                        <h2 class="mt-2 font-display text-3xl text-charcoal">{{ $registration->name }}</h2>
                    </div>
                    <span class="inline-flex border px-2.5 py-1 text-[11px] font-medium {{ $registration->status->badgeClass() }}">{{ $registration->status->label() }}</span>
                </div>
                <dl class="mt-5 grid gap-x-8 gap-y-5 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Kode Registrasi' => $registration->code,
                        'Email' => $registration->email,
                        'Telepon' => $registration->phone,
                        'Institusi' => $registration->institution ?: '-',
                        'Kelas/Jabatan' => $registration->class_identity ?: '-',
                        'Kategori Tiket' => $registration->ticketType?->name ?? 'Reguler',
                        'Event' => $registration->event->title,
                        'Tanggal Daftar' => $registration->created_at->translatedFormat('d F Y, H:i'),
                    ] as $label => $value)
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-[0.14em] text-stone-400">{{ $label }}</dt>
                            <dd class="mt-1 font-medium text-charcoal">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <form method="POST" action="{{ route('admin.registrations.update', $registration) }}" class="mt-6 border-t border-stone-200 pt-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="{{ $registration->status->value }}">
                    <input type="hidden" name="notes" value="{{ $registration->notes }}">
                    <label for="email" class="mb-1.5 block text-sm font-medium text-charcoal">Email Peserta</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input id="email" name="email" type="email" value="{{ old('email', $registration->email) }}" required maxlength="254" autocomplete="email" @disabled($registration->status === \App\Enums\RegistrationStatus::Cancelled || $registration->cancelled_at !== null) class="min-w-0 flex-1 border border-stone-300 px-3 py-2.5 text-sm outline-none focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30 disabled:bg-stone-100 disabled:text-stone-500">
                        <button class="bg-charcoal px-4 py-2.5 text-sm font-medium text-white transition hover:bg-black disabled:cursor-not-allowed disabled:opacity-50" @disabled($registration->status === \App\Enums\RegistrationStatus::Cancelled || $registration->cancelled_at !== null)>Simpan & Kirim Tiket</button>
                    </div>
                    <p class="mt-2 text-xs leading-5 text-stone-500">Mengubah alamat akan memperbarui data pendaftaran dan mengantrekan tiket ke email terbaru.</p>
                </form>

                @if (is_array($registration->custom_fields) && $registration->custom_fields !== [])
                    <div class="mt-6 border-t border-stone-200 pt-5">
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Data Tambahan</p>
                        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                            @foreach ($registration->custom_fields as $key => $value)
                                <div><dt class="text-[11px] uppercase tracking-[0.12em] text-stone-400">{{ $key }}</dt><dd class="mt-1 font-medium text-charcoal">{{ is_scalar($value) ? $value : '-' }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </section>

            <section class="border border-stone-200 bg-white p-6">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Riwayat Kehadiran</p>
                <div class="mt-4 divide-y divide-stone-200 border-y border-stone-200">
                    @forelse ($registration->attendances as $attendance)
                        <div class="flex items-center justify-between gap-3 py-3 text-sm">
                            <div><span class="font-medium text-charcoal">{{ $attendance->mode->label() }}</span><span class="ml-2 text-xs text-stone-400">{{ $attendance->scanned_at->translatedFormat('d F Y, H:i:s') }}</span></div>
                            <span class="text-xs font-medium text-emerald-700">Terverifikasi</span>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-stone-400">Belum ada check-in atau check-out.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="border border-stone-200 bg-white p-6">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Perbarui Status</p>
                <form method="POST" action="{{ route('admin.registrations.update', $registration) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="status" class="mb-1.5 block text-sm font-medium text-charcoal">Status</label>
                        <select id="status" name="status" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                            @php
                                $registrationCancelled = $registration->status === \App\Enums\RegistrationStatus::Cancelled || $registration->cancelled_at !== null;
                                $statusOptions = $registrationCancelled
                                    ? [\App\Enums\RegistrationStatus::Cancelled]
                                    : array_values(array_filter(
                                        \App\Enums\RegistrationStatus::cases(),
                                        fn ($option) => $option !== \App\Enums\RegistrationStatus::Cancelled,
                                    ));
                            @endphp
                            @foreach ($statusOptions as $status)
                                <option value="{{ $status->value }}" @selected($registration->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        @if ($registrationCancelled)
                            <p class="mt-2 text-xs leading-5 text-rose-700">Pendaftaran dibatalkan. Gunakan pendaftaran baru jika peserta ingin mengikuti event ini kembali.</p>
                        @endif
                    </div>
                    <div>
                        <label for="notes" class="mb-1.5 block text-sm font-medium text-charcoal">Catatan Panitia</label>
                        <textarea id="notes" name="notes" rows="4" class="w-full border border-stone-300 px-3 py-2.5 text-sm outline-none focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('notes', $registration->notes) }}</textarea>
                    </div>
                    <button class="w-full bg-charcoal px-4 py-2.5 text-sm font-medium text-white transition hover:bg-black">Simpan</button>
                </form>
            </section>

            <section class="border border-stone-200 bg-white p-6">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-stone-400">Tiket & Sertifikat</p>
                <div class="mt-4 divide-y divide-stone-200 border-y border-stone-200 text-sm">
                    <div class="flex justify-between gap-3 py-3"><span class="text-stone-500">Tiket</span><span class="font-medium text-charcoal">{{ $registration->ticket?->status->label() ?? 'Belum terbit' }}</span></div>
                    <div class="flex justify-between gap-3 py-3"><span class="text-stone-500">Sertifikat</span><span class="font-medium text-charcoal">{{ $registration->certificate?->status->label() ?? 'Belum tersedia' }}</span></div>
                </div>
                @if ($registration->ticket)
                    <a href="{{ route('admin.tickets.show', $registration->ticket) }}" class="mt-4 block border border-stone-300 px-4 py-2.5 text-center text-sm font-medium text-charcoal transition hover:border-dwiguna hover:text-dwiguna-dark">Lihat Tiket</a>
                @endif
                @if ($ticketEmailLog)
                    <div class="mt-4 border-t border-stone-200 pt-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-stone-500">Status email tiket</span>
                            <x-badge :color="match ($ticketEmailLog->status->value) { 'sent' => 'green', 'failed' => 'red', 'simulated' => 'blue', default => 'yellow' }" :label="$ticketEmailLog->status->label()" />
                        </div>
                        <p class="mt-2 break-all text-xs text-stone-500">{{ $ticketEmailLog->recipient }}</p>
                        @if ($ticketEmailLog->error)
                            <p class="mt-2 text-xs leading-5 text-rose-700">{{ $ticketEmailLog->error }}</p>
                        @endif
                    </div>
                @endif
            </section>
        </aside>
    </div>
@endsection
