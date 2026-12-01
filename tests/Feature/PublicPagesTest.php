<?php

use App\Enums\ArticleStatus;
use App\Models\ArticleCategory;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventSchedule;
use App\Models\Faq;
use App\Models\Gallery;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;

test('public pages render successfully', function (string $route) {
    $this->get(route($route))->assertOk();
})->with([
    'home',
    'events.index',
    'categories.index',
    'calendar.index',
    'information.index',
    'articles.index',
    'about',
    'contact',
    'school.contact',
    'tickets.check',
]);

test('gallery is removed from public navigation while photos remain in admin', function () {
    $gallery = Gallery::factory()->create(['title' => 'Foto tetap tersimpan']);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('/galeri');

    $this->get('/galeri')->assertNotFound();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.galleries.index'))
        ->assertOk()
        ->assertSee($gallery->title);

    $this->assertModelExists($gallery);
});

test('the homepage uses EVENT DWIGUNA event content', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('EVENT DWIGUNA')
        ->assertSee('Selamat Datang di EVENT DWIGUNA')
        ->assertSee('Jelajahi Event')
        ->assertSee('Event yang akan datang')
        ->assertDontSee('SMK TI Dwiguna', false);
});

test('legacy school information pages are no longer public routes', function (string $page) {
    $this->get('/'.$page)->assertNotFound();
})->with([
    'profile-sekolah',
    'sejarah-singkat',
    'visi-dan-misi',
    'akreditasi',
    'sambutan-kepala-sekolah',
    'struktur-organisasi',
    'manajemen-perkantoran-dan-layanan-bisnis',
    'pengembangan-perangkat-lunak-dan-gim',
    'teknik-kendaraan-ringan-otomotif',
    'teknik-dan-bisnis-sepeda-motor',
    'gtk',
    'berita-terbaru',
    'kegiatan-siswa',
    'prestasi-siswa',
    'fasilitas-prasarana',
    'kerjasama-industri',
    'kurikulum-pembelajaran',
    'alumni',
]);

test('the registration success page requires a completed registration', function () {
    $this->get(route('registration.success'))->assertRedirect(route('tickets.check'));

    $event = Event::factory()->create();
    $registration = Registration::factory()->for($event)->create();
    Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    $this->withSession([
        'registration_success_id' => $registration->getKey(),
        'registration_success_email' => $registration->email,
    ])->get(route('registration.success'))
        ->assertOk();
});

test('event, category and article detail pages render successfully', function () {
    $event = Event::factory()->create();
    $category = EventCategory::factory()->create();
    $articleCategory = ArticleCategory::factory()->create();
    $article = $articleCategory->articles()->create([
        'title' => 'Berita Dwiguna',
        'slug' => 'berita-dwiguna',
        'body' => '<p>Isi berita.</p>',
        'status' => ArticleStatus::Published,
        'published_at' => now(),
    ]);

    $this->get(route('events.show', $event))->assertOk();
    $this->get(route('categories.show', $category))->assertOk();
    $this->get(route('articles.show', $article))->assertOk();
    $this->get(route('registration.create', $event))->assertOk();
});

test('event detail page formats schedule times', function () {
    $event = Event::factory()->create();

    EventSchedule::factory()->for($event)->create([
        'starts_at' => '08:15:00',
        'ends_at' => '10:45:00',
        'title' => 'Sesi Pembukaan',
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('08:15')
        ->assertSee('10:45')
        ->assertSee('Sesi Pembukaan');
});

test('the homepage displays active frequently asked questions', function () {
    Faq::factory()->create([
        'question' => 'Bagaimana cara mendaftar?',
        'answer' => 'Isi formulir pada halaman event.',
        'is_active' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Bagaimana cara mendaftar?');
});
