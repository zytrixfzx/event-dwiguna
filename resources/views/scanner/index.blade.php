@extends('layouts.scanner')

@section('content')
    <div id="ticket-scanner" x-data="ticketScanner" data-scan-url="{{ route('scanner.scan') }}">
        <section class="border border-stone-200 bg-white p-6">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-dwiguna-dark">{{ $access->event ? 'Event Terkait' : 'Scanner Global' }}</p>
            <h1 class="mt-3 font-display text-3xl leading-tight text-charcoal">{{ $access->event?->title ?? 'Semua Event' }}</h1>
            @if ($access->event)
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Waktu</dt>
                        <dd class="mt-1 text-stone-600">{{ $access->event->starts_at->translatedFormat('d F Y, H:i') }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Lokasi / ruang</dt>
                        <dd class="mt-1 font-medium text-charcoal">{{ $access->event->venue }}</dd>
                    </div>
                </dl>
            @endif
            <p class="mt-4 border-l-2 border-stone-200 pl-3 text-xs leading-6 text-stone-500">
                @if ($access->event)
                    Akses ini hanya dapat memindai tiket untuk event ini dan berlaku hingga {{ $access->expires_at->translatedFormat('d F Y, H:i') }} WIB.
                @else
                    Akses ini dapat memindai tiket terdaftar dari semua event dan berlaku sampai dicabut.
                @endif
            </p>
            <p class="mt-3 text-xs text-stone-500">Label scanner: {{ $access->label }}</p>
        </section>

        <section class="mt-4 border border-stone-200 bg-white p-4" x-data="{ copied: false, copyError: '' }">
            <label for="scanner-url" class="mb-1.5 block text-sm font-medium text-charcoal">Tautan scanner</label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input id="scanner-url" x-ref="url" type="text" readonly value="{{ request()->fullUrl() }}" class="min-w-0 flex-1 border border-stone-300 bg-white px-3 py-2 font-mono text-xs" @focus="$el.select()">
                <button type="button" class="bg-dwiguna px-4 py-2 text-sm font-semibold text-white" @click="async () => { try { await navigator.clipboard.writeText($refs.url.value); copied = true; copyError = ''; } catch (e) { $refs.url.select(); copied = document.execCommand('copy'); copyError = copied ? '' : 'Salin gagal. Pilih dan salin tautan secara manual.'; } }">Salin Tautan</button>
            </div>
            <p class="mt-2 text-xs font-medium text-dwiguna-dark" x-show="copied" x-cloak>Tautan tersalin.</p>
            <p class="mt-2 text-xs font-medium text-rose-700" x-show="copyError" x-cloak x-text="copyError"></p>
        </section>

        <section class="mt-6 border border-stone-200 bg-white p-6">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-400">Pemindaian</p>
            <h2 class="mt-2 font-display text-2xl text-charcoal">Arahkan kamera ke QR tiket</h2>
            <p class="mt-2 text-sm leading-6 text-stone-500">Kamera tetap aktif setelah tiket diproses untuk memindai peserta berikutnya. Input tiket tersedia sebagai cadangan.</p>

            <div class="relative mt-5 overflow-hidden border border-stone-800 bg-charcoal" x-show="camera" x-cloak x-transition.opacity.duration.200ms>
                <video id="ticket-scanner-video" class="mx-auto max-h-80 w-full object-contain" autoplay playsinline muted></video>
                <div class="pointer-events-none absolute inset-4 border border-dwiguna/60"></div>
                <div class="pointer-events-none absolute inset-x-8 top-10 h-px animate-scan bg-dwiguna -[0_0_14px_rgba(223,93,28,0.8)]"></div>
                <p class="relative px-4 py-2 text-center text-xs text-stone-300">Arahkan QR ke bingkai kamera.</p>
            </div>

            <template x-if="error">
                <div class="mt-5 border-l-2 border-stone-400 bg-stone-100 px-4 py-3 text-sm text-stone-800" x-text="error" x-transition.opacity.duration.200ms></div>
            </template>

            <form class="mt-5 space-y-4" @submit.prevent="submit">
                <fieldset>
                    <legend class="mb-2 block text-sm font-medium text-charcoal">Jenis absensi</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="border px-3 py-2.5 text-sm font-semibold transition" :class="mode === 'check_in' ? 'border-dwiguna bg-orange-50 text-dwiguna-dark' : 'border-stone-300 text-stone-600 hover:border-stone-400'" :aria-pressed="mode === 'check_in'" @click="mode = 'check_in'">Absensi Masuk</button>
                        <button type="button" class="border px-3 py-2.5 text-sm font-semibold transition" :class="mode === 'check_out' ? 'border-dwiguna bg-orange-50 text-dwiguna-dark' : 'border-stone-300 text-stone-600 hover:border-stone-400'" :aria-pressed="mode === 'check_out'" @click="mode = 'check_out'">Absensi Pulang</button>
                    </div>
                </fieldset>
                <div>
                    <label for="payload" class="mb-1.5 block text-sm font-medium text-charcoal">Payload QR Tiket</label>
                    <input id="payload" type="text" x-model="payload" required autocomplete="off" placeholder="DWGTICKET:..." class="w-full border border-stone-300 px-3.5 py-3 font-mono text-xs outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="flex-1 bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark disabled:opacity-70" :class="busy ? 'animate-pulse' : ''" :disabled="busy" x-text="busy ? 'Memproses...' : 'Proses Tiket'">Proses Tiket</button>
                    <button type="button" class="border border-stone-300 px-5 py-3 text-sm font-semibold text-charcoal transition hover:border-stone-400" @click="camera ? stopCamera() : startCamera()" x-text="camera ? 'Matikan Kamera' : 'Gunakan Kamera'">Gunakan Kamera</button>
                </div>
            </form>

            <template x-if="result">
                <div class="mt-5 border px-4 py-4 animate-fade-up" :class="result.ok ? 'border-orange-200 bg-orange-50' : 'border-stone-300 bg-stone-100'" x-transition.opacity.duration.200ms>
                    <p class="text-sm font-semibold" :class="result.ok ? 'text-orange-900' : 'text-stone-800'" x-text="result.message"></p>
                    <template x-if="result.participant">
                        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                            <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Peserta</dt><dd class="mt-1 font-medium text-charcoal" x-text="result.participant"></dd></div>
                            <div><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Event</dt><dd class="mt-1 text-charcoal" x-text="result.event"></dd></div>
                            <div class="sm:col-span-2"><dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400">Waktu</dt><dd class="mt-1 text-charcoal" x-text="result.time"></dd></div>
                            <template x-if="result.photo">
                                <div class="sm:col-span-2">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400" x-text="result.photo_label || 'Foto'"></dt>
                                    <dd class="mt-2"><img :src="result.photo" :alt="result.photo_label || 'Foto event'" class="h-32 w-full border border-stone-200 object-cover"></dd>
                                </div>
                            </template>
                        </dl>
                    </template>
                </div>
            </template>
        </section>

        <p class="mt-6 text-center text-xs leading-6 text-stone-400">Absensi pulang hanya berhasil setelah absensi masuk. Setiap pemindaian dicatat dalam log aktivitas. Jangan bagikan tautan ini kepada peserta.</p>
    </div>
@endsection


