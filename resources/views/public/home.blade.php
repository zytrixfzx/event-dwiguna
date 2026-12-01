@extends('layouts.public')

@section('title', 'EVENT DWIGUNA — Temukan event berikutnya')

@section('content')
    <section class="reference-hero" style="background-image: linear-gradient(90deg, rgb(0 0 0 / 62%), rgb(0 0 0 / 18%)), url('{{ asset('images/school/home-hero.jpg') }}'); background-position: center; background-size: cover;">
        <div class="reference-hero-inner">
            <p>Selamat Datang di EVENT DWIGUNA</p>
            <h1>EVENT DWIGUNA</h1>
            <div class="reference-hero-phrases">
                <span>Temukan event pilihan</span>
                <span>Daftar dengan mudah</span>
                <span>Dapatkan tiket QR</span>
            </div>
            <p class="reference-hero-description">Temukan kegiatan terbaru, daftarkan diri tanpa akun, lalu simpan tiket dan informasi event Anda dalam satu platform.</p>
            <a href="{{ route('events.index') }}">Jelajahi Event</a>
        </div>
    </section>

    <section class="premium-platform" id="tentang">
        <div class="premium-section-heading reveal">
            <p class="premium-eyebrow">LEBIH DARI SEKADAR TIKET</p>
            <h2>Pengalaman event yang<br><span>terasa lebih mudah.</span></h2>
            <p>Satu platform untuk merencanakan kehadiran, menikmati acara, dan menyimpan setiap pencapaian.</p>
        </div>
        <div class="premium-platform-grid">
            <article class="premium-platform-card reveal" style="--reveal-delay: 0ms">
                <span class="premium-feature-index">01</span>
                <span class="premium-feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M5 6.5h14v11H5zM8 3.5v6M16 3.5v6M8 14h3m2 0h3m-8 3h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <h3>Temukan yang berarti</h3>
                <p>Jelajahi kegiatan pilihan, lihat detailnya, dan tentukan pengalaman berikutnya.</p>
                <a href="{{ route('events.index') }}" aria-label="Jelajahi semua event">Jelajahi event <span aria-hidden="true">↗</span></a>
            </article>
            <article class="premium-platform-card premium-platform-card-featured reveal" style="--reveal-delay: 80ms">
                <span class="premium-feature-index">02</span>
                <span class="premium-feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v6H4zM14 15h2v2h-2zm4 0h2v6h-2zm-4 4h2v2h-2z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                </span>
                <h3>Semua tiket di satu tempat</h3>
                <p>Daftar tanpa akun dan terima tiket QR personal langsung melalui email.</p>
                <a href="{{ route('tickets.check') }}">Temukan tiket <span aria-hidden="true">↗</span></a>
            </article>
            <article class="premium-platform-card reveal" style="--reveal-delay: 160ms">
                <span class="premium-feature-index">03</span>
                <span class="premium-feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 3.5 14.5 9l6 1-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9L3.5 10l6-1L12 3.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                </span>
                <h3>Simpan pencapaian</h3>
                <p>Lengkapi check-in dan check-out untuk menerima sertifikat digital.</p>
                <a href="{{ route('information.index') }}">Pelajari lebih lanjut <span aria-hidden="true">↗</span></a>
            </article>
        </div>
    </section>

    @if ($featuredEvent)
        <section class="premium-featured">
            <div class="premium-featured-inner">
                <div class="premium-featured-copy reveal">
                    <p class="premium-eyebrow">PILIHAN UNTUK ANDA</p>
                    <h2>Tempat yang tepat.<br><span>Waktu yang tepat.</span></h2>
                    <p>Jangan lewatkan event pilihan berikut. Amankan tempat Anda dan biarkan kami mengurus tiketnya.</p>
                    <a href="{{ route('events.show', $featuredEvent) }}" class="premium-text-link">Lihat detail event <span aria-hidden="true">↗</span></a>
                </div>
                <a href="{{ route('events.show', $featuredEvent) }}" class="premium-featured-event reveal" style="--reveal-delay: 120ms">
                    <div class="premium-featured-event-poster">
                        @if ($featuredEvent->posterUrl())
                            <img src="{{ $featuredEvent->posterUrl() }}" alt="{{ $featuredEvent->title }}" loading="lazy">
                        @else
                            <div class="premium-poster-placeholder premium-poster-placeholder-wide">
                                <span class="premium-poster-mark">DW</span>
                                <span class="premium-poster-label">MAKE IT<br>MEMORABLE</span>
                            </div>
                        @endif
                        <span class="premium-featured-event-label">FEATURED EVENT</span>
                    </div>
                    <div class="premium-featured-event-details">
                        <span class="premium-event-category">{{ $featuredEvent->category?->name ?? 'Event' }}</span>
                        @if ($featuredEvent->is_demo)
                            <span class="ml-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-orange-800">Contoh demo</span>
                        @endif
                        <h3>{{ $featuredEvent->title }}</h3>
                        <p>{{ $featuredEvent->excerpt(150) }}</p>
                        <div><span>{{ $featuredEvent->starts_at->translatedFormat('d F Y · H:i') }} WIB</span><strong>Lihat event <span aria-hidden="true">↗</span></strong></div>
                    </div>
                </a>
            </div>
        </section>
    @endif

    <section class="premium-upcoming" id="event">
        <div class="premium-upcoming-heading reveal">
            <div>
                <p class="premium-eyebrow">MASUK KE KALENDER ANDA</p>
                <h2>Event yang akan datang</h2>
            </div>
            <a href="{{ route('events.index') }}" class="premium-text-link">Lihat semua event <span aria-hidden="true">↗</span></a>
        </div>
        <div class="premium-event-grid">
            @forelse ($upcomingEvents as $event)
                <x-event-card :event="$event" class="premium-event-card" style="--reveal-delay: {{ $loop->index * 80 }}ms" />
            @empty
                <div class="premium-empty-events">
                    <span class="premium-empty-events-icon" aria-hidden="true">✳</span>
                    <h3>Belum ada agenda yang dipublikasikan.</h3>
                    <p>Silakan kembali lagi nanti untuk menemukan event berikutnya.</p>
                    <a href="{{ route('calendar.index') }}" class="premium-button premium-button-small">Buka kalender <span aria-hidden="true">↗</span></a>
                </div>
            @endforelse
        </div>
    </section>

    <section class="premium-steps" id="cara-kerja">
        <div class="premium-steps-heading reveal">
            <p class="premium-eyebrow">SESEDERHANA ITU</p>
            <h2>Dari penasaran<br>jadi <span>hadir.</span></h2>
        </div>
        <div class="premium-steps-grid">
            <article class="premium-step reveal" style="--reveal-delay: 0ms">
                <span>01</span>
                <div class="premium-step-line"></div>
                <h3>Pilih event</h3>
                <p>Temukan event yang menarik dan baca semua detailnya.</p>
            </article>
            <article class="premium-step reveal" style="--reveal-delay: 100ms">
                <span>02</span>
                <div class="premium-step-line"></div>
                <h3>Daftar & simpan tiket</h3>
                <p>Isi beberapa detail. Tiket QR akan dikirim ke email Anda.</p>
            </article>
            <article class="premium-step reveal" style="--reveal-delay: 200ms">
                <span>03</span>
                <div class="premium-step-line"></div>
                <h3>Hadir & nikmati</h3>
                <p>Tunjukkan QR saat masuk dan pulang untuk melengkapi absensi.</p>
            </article>
        </div>
    </section>

    @if ($publicFaqs->isNotEmpty())
        <section class="premium-faq">
            <div class="premium-faq-intro reveal">
                <p class="premium-eyebrow">PUNYA PERTANYAAN?</p>
                <h2>Hal-hal yang<br>ingin Anda <span>ketahui.</span></h2>
                <p>Jawaban ringkas agar Anda bisa fokus pada event yang dinanti.</p>
                <a href="{{ route('information.index') }}" class="premium-text-link">Kunjungi pusat bantuan <span aria-hidden="true">↗</span></a>
            </div>
            <div class="premium-faq-list reveal" x-data="{ open: 0 }" style="--reveal-delay: 100ms">
                @foreach ($publicFaqs as $faq)
                    <article>
                        <button type="button" @click="open === {{ $loop->index }} ? open = null : open = {{ $loop->index }}" :aria-expanded="open === {{ $loop->index }}">
                            <span>{{ $faq->question }}</span>
                            <span class="premium-faq-toggle" x-text="open === {{ $loop->index }} ? '−' : '+'">+</span>
                        </button>
                        <div x-show="open === {{ $loop->index }}" x-cloak x-transition.opacity.duration.200ms>{!! nl2br(e($faq->answer)) !!}</div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="premium-cta">
        <div class="premium-cta-decoration" aria-hidden="true"></div>
        <div class="premium-cta-content reveal">
            <p class="premium-eyebrow">SEBUAH MOMEN MENUNGGU</p>
            <h2>Event berikutnya<br>bisa jadi <span>favorit Anda.</span></h2>
            <a href="{{ route('events.index') }}" class="premium-button premium-button-light">Temukan event <span aria-hidden="true">↗</span></a>
        </div>
        <span class="premium-cta-mark" aria-hidden="true">DW</span>
    </section>
@endsection
