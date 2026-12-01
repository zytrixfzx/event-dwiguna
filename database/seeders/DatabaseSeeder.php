<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Models\ArticleCategory;
use App\Models\CertificateTemplate;
use App\Models\EventCategory;
use App\Models\Faq;
use App\Models\WebsiteSetting;
use App\Support\Settings;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the initial, real reference data of the application.
     */
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        foreach ([
            'Kompetisi' => 'Lomba dan kompetisi dalam berbagai bidang.',
            'Seminar' => 'Seminar, talkshow, dan sesi ilmiah.',
            'Lokakarya' => 'Pelatihan praktis dan pengembangan keterampilan.',
            'Festival' => 'Festival budaya, musik, dan kreativitas.',
            'Pameran' => 'Pameran karya, teknologi, dan produk kreatif.',
            'Pelatihan' => 'Program pelatihan dan pengembangan kapasitas.',
            'Kegiatan' => 'Kegiatan dan pertemuan komunitas.',
            'Lainnya' => 'Beragam kegiatan dan acara.',
        ] as $name => $description) {
            EventCategory::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'is_active' => true],
            );
        }

        foreach (['Berita', 'Kegiatan', 'Pengumuman'] as $name) {
            ArticleCategory::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }

        $settings = [
            'site_name' => ['EVENT DWIGUNA', 'branding'],
            'school_name' => ['EVENT DWIGUNA', 'contact'],
            'tagline' => ['Temukan event, daftar, dan kelola kehadiran dalam satu platform.', 'branding'],
            'school_address' => ['', 'contact'],
            'school_phone' => ['', 'contact'],
            'school_email' => ['', 'contact'],
            'facebook_url' => ['', 'social'],
            'instagram_url' => ['', 'social'],
            'youtube_url' => ['', 'social'],
            'tiktok_url' => ['', 'social'],
            'google_maps_embed' => ['', 'contact'],
            'hero_image' => ['', 'branding'],
            'about_text' => [
                'EVENT DWIGUNA adalah platform untuk mempublikasikan event, mengelola pendaftaran peserta, mencatat kehadiran, dan menerbitkan sertifikat digital.',
                'about',
            ],
            'privacy_note' => ['Data peserta hanya digunakan untuk administrasi event terkait.', 'about'],
        ];

        foreach ($settings as $key => [$value, $group]) {
            WebsiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group, 'type' => 'text'],
            );
        }

        CertificateTemplate::query()->updateOrCreate(
            ['name' => 'Sertifikat Dwiguna Standar'],
            [
                'content' => '<div class="certificate"><p>Diberikan kepada</p><h1>{{ participant_name }}</h1><p>Atas kehadiran dan partisipasi dalam</p><h2>{{ event_title }}</h2><p>yang diselenggarakan pada {{ event_date }} di {{ event_venue }}.</p><p class="number">Nomor: {{ certificate_number }}</p></div>',
                'is_active' => true,
            ],
        );

        foreach ([
            ['Bagaimana cara mendaftar event?', 'Buka halaman detail event, lalu klik tombol Daftar Sekarang. Isi formulir dengan data yang benar dan tiket akan dikirim ke email Anda.'],
            ['Apakah pendaftaran memerlukan akun?', 'Tidak. Pengunjung dapat mendaftar sebagai tamu tanpa membuat akun.'],
            ['Kapan tiket dikirim?', 'Tiket dikirim otomatis ke email setelah pendaftaran berhasil dibuat. Jika belum diterima, periksa folder spam atau gunakan halaman Cek Tiket.'],
            ['Bagaimana cara check-in?', 'Tunjukkan QR code tiket kepada pengelola scanner di lokasi acara. Pengelola akan memindai tiket Anda untuk check-in dan check-out.'],
            ['Kapan sertifikat dikirim?', 'Sertifikat dikirim otomatis setelah check-in dan check-out berhasil serta ketentuan kehadiran terpenuhi.'],
        ] as $index => [$question, $answer]) {
            Faq::query()->updateOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }

        ArticleCategory::query()->where('slug', 'berita')->first()?->articles()->updateOrCreate(
            ['slug' => 'selamat-datang-di-dwiguna-eventhub'],
            [
                'title' => 'Selamat Datang di EVENT DWIGUNA',
                'excerpt' => 'Platform event untuk pendaftaran peserta, tiket QR, absensi, dan sertifikat digital.',
                'body' => '<p>EVENT DWIGUNA membantu penyelenggara mengelola publikasi event, pendaftaran peserta, tiket QR, pencatatan kehadiran, dan sertifikat digital.</p>',
                'status' => ArticleStatus::Published,
                'published_at' => now(),
            ],
        );

        Settings::flush();
    }
}
