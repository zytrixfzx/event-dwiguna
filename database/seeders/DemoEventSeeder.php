<?php

namespace Database\Seeders;

use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventFaq;
use App\Models\EventSchedule;
use App\Models\EventSpeaker;
use App\Models\TicketType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoEventSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed realistic sample events for demonstration only.
     *
     * These records are explicitly marked as demo data and must never be
     * presented as official events.
     */
    public function run(): void
    {
        $categories = [
            'festival' => ['Festival', 'Festival budaya, musik, dan kreativitas.', '#ea580c'],
            'exhibition' => ['Exhibition', 'Pameran karya, teknologi, dan produk siswa.', '#0ea5e9'],
            'competition' => ['Competition', 'Lomba dan kompetisi akademik maupun non-akademik.', '#e11d48'],
            'workshop' => ['Workshop', 'Pelatihan praktis dan workshop keterampilan.', '#7c3aed'],
            'seminar' => ['Seminar', 'Seminar, talkshow, dan sesi ilmiah.', '#0d9488'],
            'training' => ['Training', 'Program pelatihan dan pengembangan kapasitas.', '#d97706'],
            'other-events' => ['Other Events', 'Kegiatan lain yang diselenggarakan di lingkungan Dwiguna.', '#65a30d'],
        ];

        foreach ($categories as $slug => [$name, $description, $color]) {
            EventCategory::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'color' => $color, 'is_active' => true],
            );
        }

        $categoryIds = EventCategory::query()->whereIn('slug', array_keys($categories))->pluck('id', 'slug');
        $events = $this->events();

        DB::transaction(function () use ($events, $categoryIds): void {
            foreach ($events as $data) {
                $startsAt = now()->addDays($data['days_from_now'])->setTime($data['hour'], 0);
                $endsAt = $startsAt->copy()->addHours($data['duration_hours']);
                $registrationDeadline = $startsAt->copy()->subDays($data['deadline_days_before']);

                $event = Event::query()->updateOrCreate(
                    ['slug' => $data['slug']],
                    [
                        'event_category_id' => $categoryIds->get($data['category']),
                        'title' => $data['title'],
                        'description' => $data['description'],
                        'poster_path' => 'images/events/'.$data['slug'].'.svg',
                        'venue' => $data['venue'],
                        'address' => $data['address'],
                        'city' => $data['city'],
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'registration_deadline' => $registrationDeadline,
                        'capacity' => $data['capacity'],
                        'is_featured' => $data['is_featured'],
                        'is_trending' => $data['is_trending'],
                        'is_popular' => $data['is_popular'],
                        'is_demo' => true,
                        'requires_attendance_for_certificate' => true,
                        'status' => $data['status'],
                        'payment_mode' => EventPaymentMode::Free,
                        'terms' => 'Data contoh untuk demonstrasi. Peserta wajib hadir sesuai jadwal dan menunjukkan tiket digital saat check-in serta check-out.',
                        'organizer' => 'Panitia Demo Dwiguna Eventhub',
                        'contact_name' => 'Panitia Demo',
                        'contact_email' => 'demo@event-dwiguna.test',
                    ],
                );

                if (! $event->wasRecentlyCreated) {
                    continue;
                }

                $this->seedNestedData($event, $data);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedNestedData(Event $event, array $data): void
    {
        TicketType::query()->create([
            'event_id' => $event->getKey(),
            'name' => 'Reguler',
            'description' => 'Tiket masuk standar untuk peserta.',
            'price' => 0,
            'capacity' => max(1, (int) ($data['capacity'] * 0.8)),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        TicketType::query()->create([
            'event_id' => $event->getKey(),
            'name' => 'VIP',
            'description' => 'Tempat duduk depan dan akses sesi khusus.',
            'price' => 0,
            'capacity' => max(1, (int) ($data['capacity'] * 0.2)),
            'is_active' => true,
            'sort_order' => 2,
        ]);

        foreach ($data['sessions'] as $index => [$title, $description]) {
            EventSchedule::query()->create([
                'event_id' => $event->getKey(),
                'day' => 'Hari 1',
                'starts_at' => sprintf('%02d:00', 8 + ($index * 2)),
                'ends_at' => sprintf('%02d:00', 9 + ($index * 2)),
                'title' => $title,
                'description' => $description,
                'sort_order' => $index + 1,
            ]);
        }

        EventSpeaker::query()->create([
            'event_id' => $event->getKey(),
            'name' => $data['speaker'][0],
            'role' => $data['speaker'][1],
            'bio' => $data['speaker'][2],
            'sort_order' => 1,
        ]);

        foreach ($this->faqs($data['title']) as $index => $faq) {
            EventFaq::query()->create([
                'event_id' => $event->getKey(),
                'question' => $faq['question'],
                'answer' => $faq['answer'],
                'sort_order' => $index + 1,
            ]);
        }
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    private function faqs(string $title): array
    {
        return [
            [
                'question' => 'Apakah pendaftaran '.$title.' gratis?',
                'answer' => 'Pendaftaran dan tiket untuk event ini tidak dipungut biaya.',
            ],
            [
                'question' => 'Apa yang perlu disiapkan peserta?',
                'answer' => 'Siapkan tiket digital berupa QR code dan hadir maksimal 15 menit sebelum kegiatan dimulai.',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function events(): array
    {
        return [
            [
                'slug' => 'dwiguna-festival',
                'title' => 'Dwiguna Festival',
                'category' => 'festival',
                'description' => '<p>Festival tahunan yang menampilkan pertunjukan musik, pameran karya siswa, dan bazaar kreatif. Kegiatan ini menjadi ruang temu bagi siswa, alumni, dan masyarakat sekitar.</p><p>Nikmati deretan penampilan, stan kuliner, serta sesi foto bersama di area festival.</p>',
                'venue' => 'Lapangan Utama SMK TI Dwiguna',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 15,
                'hour' => 9,
                'duration_hours' => 8,
                'deadline_days_before' => 4,
                'capacity' => 500,
                'vip_price' => 50000,
                'status' => EventStatus::Published,
                'is_featured' => true,
                'is_trending' => false,
                'is_popular' => false,
                'sessions' => [
                    ['Pembukaan Festival', 'Sambutan panitia dan penampilan perdana.'],
                    ['Konser & Bazaar', 'Pertunjukan musik dan pameran stan kreatif siswa.'],
                ],
                'speaker' => ['Rangga Pratama', 'Penyelenggara Festival', 'Koordinator kegiatan budaya dan komunitas kreatif Dwiguna.'],
            ],
            [
                'slug' => 'technology-expo',
                'title' => 'Technology Expo',
                'category' => 'exhibition',
                'description' => '<p>Pameran teknologi yang menampilkan prototipe, aplikasi, dan inovasi buatan siswa. Pengunjung dapat mencoba langsung produk-produk yang dikembangkan selama satu tahun ajaran.</p><p>Tersedia sesi demo perangkat, robotika, dan pengenalan kecerdasan buatan.</p>',
                'venue' => 'Aula Besar SMK TI Dwiguna',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 20,
                'hour' => 8,
                'duration_hours' => 6,
                'deadline_days_before' => 2,
                'capacity' => 300,
                'vip_price' => 35000,
                'status' => EventStatus::Published,
                'is_featured' => true,
                'is_trending' => false,
                'is_popular' => false,
                'sessions' => [
                    ['Walkthrough Pameran', 'Pengenalan stan dan prototipe siswa.'],
                    ['Demo Teknologi', 'Sesi praktik langsung bersama tim pengembang muda.'],
                ],
                'speaker' => ['Nadia Safitri', 'Kepala Program Teknik', 'Mendampingi pengembangan proyek teknologi dan kompetisi siswa.'],
            ],
            [
                'slug' => 'coding-competition',
                'title' => 'Coding Competition',
                'category' => 'competition',
                'description' => '<p>Kompetisi pemrograman yang menguji logika, kecepatan, dan kerjasama tim. Peserta akan menyelesaikan serangkaian tantangan algoritma dalam format hackathon.</p><p>Pemenang mendapatkan sertifikat dan hadiah dari mitra industri teknologi.</p>',
                'venue' => 'Lab Komputer 2',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 6,
                'hour' => 8,
                'duration_hours' => 5,
                'deadline_days_before' => 2,
                'capacity' => 120,
                'vip_price' => 20000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => true,
                'is_popular' => false,
                'sessions' => [
                    ['Briefing & Pembagian Soal', 'Penjelasan aturan dan format penilaian.'],
                    ['Hackathon', 'Pengerjaan tantangan secara berkelompok.'],
                ],
                'speaker' => ['Farhan Maulana', 'Juri Kompetisi', 'Pengembang perangkat lunak dan pembina klub coding sekolah.'],
            ],
            [
                'slug' => 'web-development-workshop',
                'title' => 'Web Development Workshop',
                'category' => 'workshop',
                'description' => '<p>Workshop praktis membangun situs web modern mulai dari HTML, CSS, JavaScript, hingga deployment sederhana. Peserta akan membuat satu proyek kecil yang bisa langsung dipamerkan.</p><p>Peserta diminta membawa laptop sendiri dan memiliki editor teks terpasang.</p>',
                'venue' => 'Lab Multimedia',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 2,
                'hour' => 13,
                'duration_hours' => 4,
                'deadline_days_before' => 1,
                'capacity' => 60,
                'vip_price' => 15000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => true,
                'is_popular' => false,
                'sessions' => [
                    ['Dasar Frontend', 'Mengenal struktur halaman dan styling responsif.'],
                    ['Deploy Pertama', 'Mempublikasikan proyek sederhana ke hosting gratis.'],
                ],
                'speaker' => ['Alya Ramadhani', 'Instruktur Web', 'Frontend developer dan mentor proyek web siswa Dwiguna.'],
            ],
            [
                'slug' => 'seminar-teknologi',
                'title' => 'Seminar Teknologi',
                'category' => 'seminar',
                'description' => '<p>Seminar terbuka yang membahas tren teknologi terkini, mulai dari kecerdasan buatan, keamanan digital, hingga peluang karier di industri teknologi.</p><p>Sesi tanya jawab tersedia di akhir acara bersama narasumber dari praktisi industri.</p>',
                'venue' => 'Aula Kecil',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 25,
                'hour' => 9,
                'duration_hours' => 3,
                'deadline_days_before' => 5,
                'capacity' => 200,
                'vip_price' => 25000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => true,
                'sessions' => [
                    ['Tren Teknologi', 'Gambaran industri teknologi dan kompetensi yang dibutuhkan.'],
                    ['Tanya Jawab', 'Diskusi terbuka bersama praktisi dan siswa.'],
                ],
                'speaker' => ['Dimas Anggara', 'Praktisi Teknologi', 'Insinyur perangkat lunak dengan pengalaman di produk digital skala besar.'],
            ],
            [
                'slug' => 'mobile-legends-tournament',
                'title' => 'Mobile Legends Tournament',
                'category' => 'competition',
                'description' => '<p>Turnamen esports tingkat sekolah dengan format tim lima orang. Pertandingan berlangsung secara knockout dengan babak final yang ditayangkan di layar besar.</p><p>Pendaftaran dibuka untuk tim yang sudah memiliki nama dan daftar anggota lengkap.</p>',
                'venue' => 'Aula Olahraga',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 9,
                'hour' => 10,
                'duration_hours' => 6,
                'deadline_days_before' => 3,
                'capacity' => 150,
                'vip_price' => 30000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => true,
                'is_popular' => false,
                'sessions' => [
                    ['Pendaftaran Tim', 'Verifikasi anggota dan briefing aturan pertandingan.'],
                    ['Babak Penyisihan', 'Pertandingan knockout menuju babak final.'],
                ],
                'speaker' => ['Rizky Ananda', 'Wasit Turnamen', 'Koordinator komunitas esports dan wasit pertandingan sekolah.'],
            ],
            [
                'slug' => 'career-day',
                'title' => 'Career Day',
                'category' => 'seminar',
                'description' => '<p>Hari karier yang menghadirkan perwakilan industri untuk berbagi pengalaman tentang jalur karier, dunia kerja, dan persiapan setelah lulus.</p><p>Peserta dapat mengikuti simulasi wawancara dan konsultasi portofolio secara langsung.</p>',
                'venue' => 'Aula Besar SMK TI Dwiguna',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 12,
                'hour' => 8,
                'duration_hours' => 5,
                'deadline_days_before' => 3,
                'capacity' => 250,
                'vip_price' => 20000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => false,
                'sessions' => [
                    ['Talkshow Karier', 'Berbagi cerita dari profesional di bidang teknologi.'],
                    ['Konsultasi Portofolio', 'Sesi pendampingan membuat portofolio menarik.'],
                ],
                'speaker' => ['Sarah Wijaya', 'HR Partner', 'Praktisi sumber daya manusia yang sering membina siswa SMK.'],
            ],
            [
                'slug' => 'job-fair',
                'title' => 'Job Fair',
                'category' => 'other-events',
                'description' => '<p>Pameran lowongan dan magang yang mempertemukan siswa serta alumni dengan mitra industri. Pengunjung dapat mengirimkan berkas lamaran langsung di stan perusahaan.</p><p>Ada sesi simulasi wawancara dan pemeriksaan CV bersama konselor karier.</p>',
                'venue' => 'Koridor Sekolah',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 32,
                'hour' => 9,
                'duration_hours' => 5,
                'deadline_days_before' => 4,
                'capacity' => 400,
                'vip_price' => 15000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => true,
                'sessions' => [
                    ['Pembukaan Job Fair', 'Pengenalan mitra dan cara mengikuti proses rekrutmen.'],
                    ['Sesi Lamaran', 'Pertemuan langsung dengan perwakilan perusahaan.'],
                ],
                'speaker' => ['Budi Setiawan', 'Konselor Karier', 'Pendamping karier siswa dan koordinator kerja sama industri.'],
            ],
            [
                'slug' => 'art-creative-exhibition',
                'title' => 'Art & Creative Exhibition',
                'category' => 'exhibition',
                'description' => '<p>Pameran karya seni, desain, fotografi, dan karya kreatif lain yang dibuat oleh siswa. Setiap karya dilengkapi cerita singkat tentang proses pembuatannya.</p><p>Pengunjung dapat memberikan apresiasi melalui kartu voting yang disediakan panitia.</p>',
                'venue' => 'Galeri Dwiguna',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 38,
                'hour' => 10,
                'duration_hours' => 7,
                'deadline_days_before' => 5,
                'capacity' => 220,
                'vip_price' => 20000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => true,
                'sessions' => [
                    ['Pembukaan Pameran', 'Sambutan dan tur singkat bersama kurator siswa.'],
                    ['Tur Karya', 'Penjelasan karya dan sesi apresiasi pengunjung.'],
                ],
                'speaker' => ['Citra Maharani', 'Kurator Siswa', 'Koordinator pameran seni dan komunitas kreatif sekolah.'],
            ],
            [
                'slug' => 'entrepreneurship-fair',
                'title' => 'Entrepreneurship Fair',
                'category' => 'other-events',
                'description' => '<p>Pameran kewirausahaan siswa yang menampilkan produk dan layanan buatan mereka. Peserta belajar memulai usaha kecil, menghitung modal, dan memasarkan produk.</p><p>Stan terbaik akan mendapatkan sertifikat dan pendampingan lanjutan dari guru pembimbing.</p>',
                'venue' => 'Lapangan Depan',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => 45,
                'hour' => 8,
                'duration_hours' => 6,
                'deadline_days_before' => 6,
                'capacity' => 180,
                'vip_price' => 10000,
                'status' => EventStatus::Published,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => false,
                'sessions' => [
                    ['Pitching Usaha', 'Pengenalan produk dan model usaha siswa.'],
                    ['Bazaar', 'Transaksi simulasi dan sesi masukan dari pengunjung.'],
                ],
                'speaker' => ['Ibu Kartika', 'Guru Pembimbing', 'Pembina kewirausahaan dan kegiatan bazaar sekolah.'],
            ],
            [
                'slug' => 'leadership-training',
                'title' => 'Leadership Training',
                'category' => 'training',
                'description' => '<p>Pelatihan kepemimpinan untuk pengurus organisasi siswa dan calon pemimpin kelas. Materi meliputi komunikasi, kerja tim, dan pengambilan keputusan.</p><p>Kegiatan ini sudah selesai dan ditampilkan sebagai contoh dokumentasi event lampau.</p>',
                'venue' => 'Ruang Pelatihan',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => -25,
                'hour' => 8,
                'duration_hours' => 6,
                'deadline_days_before' => 3,
                'capacity' => 80,
                'vip_price' => 10000,
                'status' => EventStatus::Completed,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => false,
                'sessions' => [
                    ['Fondasi Kepemimpinan', 'Mengenal peran dan tanggung jawab pemimpin siswa.'],
                    ['Simulasi Kepemimpinan', 'Latihan komunikasi dan pengambilan keputusan berkelompok.'],
                ],
                'speaker' => ['Pak Haryanto', 'Fasilitator', 'Pembina organisasi siswa dan pelatih kepemimpinan remaja.'],
            ],
            [
                'slug' => 'english-competition',
                'title' => 'English Competition',
                'category' => 'competition',
                'description' => '<p>Kompetisi bahasa Inggris yang terdiri dari babak speech dan storytelling. Peserta dinilai dari pengucapan, ekspresi, serta keberanian menyampaikan ide.</p><p>Kegiatan ini sudah selesai dan menjadi contoh arsip kompetisi sebelumnya.</p>',
                'venue' => 'Ruang Audio Visual',
                'address' => 'Jl. Dwiguna No. 12, Bandung',
                'city' => 'Bandung',
                'days_from_now' => -12,
                'hour' => 9,
                'duration_hours' => 4,
                'deadline_days_before' => 4,
                'capacity' => 70,
                'vip_price' => 10000,
                'status' => EventStatus::Completed,
                'is_featured' => false,
                'is_trending' => false,
                'is_popular' => false,
                'sessions' => [
                    ['Babak Penyisihan', 'Penampilan pidato dan cerita pendek dari peserta.'],
                    ['Babak Final', 'Penampilan finalis dan pengumuman pemenang.'],
                ],
                'speaker' => ['Ibu Ratna Dewi', 'Juri Bahasa', 'Guru bahasa Inggris dan pembina klub debat sekolah.'],
            ],
        ];
    }
}
