<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoEventSeeder;
use Illuminate\Support\Facades\Storage;

test('the demo seeder creates twelve marked events with unique posters', function () {
    $this->seed(DemoEventSeeder::class);

    $events = Event::query()->demo()->get();

    expect($events)->toHaveCount(12)
        ->and($events->pluck('slug')->unique())->toHaveCount(12)
        ->and($events->pluck('poster_path')->unique())->toHaveCount(12);

    foreach ($events as $event) {
        expect(Storage::disk('public')->exists($event->poster_path))->toBeTrue()
            ->and($event->starts_at)->not->toBeNull()
            ->and($event->registration_deadline)->not->toBeNull();
    }
});

test('the local homepage shows demo events with a clear label', function () {
    $this->seed(DemoEventSeeder::class);

    $response = $this->get(route('home'))->assertOk()
        ->assertSeeText('Contoh demo');

    $featuredEvent = $response->viewData('featuredEvent');

    expect($featuredEvent)->not->toBeNull()
        ->and($response->viewData('upcomingEvents'))->not->toBeEmpty();

    $response->assertSeeText($featuredEvent->title);
});

test('the local explore page shows demo events with a clear label', function () {
    $this->seed(DemoEventSeeder::class);

    $this->get(route('events.index'))
        ->assertOk()
        ->assertSeeText('Contoh demo')
        ->assertSeeText('Dwiguna Festival');
});

test('demo events can be opened and registered in local demo mode', function () {
    $event = Event::factory()->demo()->create([
        'status' => EventStatus::Published,
        'starts_at' => now()->addDays(3),
        'ends_at' => now()->addDays(3)->addHours(2),
        'registration_deadline' => now()->addDays(2),
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSeeText('Contoh demo')
        ->assertSeeText('Daftar Sekarang');

    $this->get(route('registration.create', $event))->assertOk();
});

test('demo events are hidden outside local and testing environments', function () {
    $this->seed(DemoEventSeeder::class);
    $this->app['env'] = 'production';
    $event = Event::query()->demo()->firstOrFail();

    $this->get(route('home'))->assertOk()->assertDontSee('Dwiguna Festival');
    $this->get(route('events.index'))->assertOk()->assertDontSee('Dwiguna Festival');
    $this->get(route('events.show', $event))->assertNotFound();
});

test('admin dashboard and event management make hidden demo events clear', function () {
    $this->seed(DemoEventSeeder::class);
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::query()->demo()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('stats', fn (array $stats): bool => $stats['publishedEvents'] === 10)
        ->assertSeeText('10 dipublikasikan');

    $this->get(route('admin.events.index'))
        ->assertOk()
        ->assertSeeText('Contoh demo — tampil lokal, tersembunyi di production');

    $this->get(route('admin.events.show', $event))
        ->assertOk()
        ->assertSeeText('Contoh demo tampil di lokal dan tersembunyi di production.')
        ->assertSee('Lihat di Website');
});

test('publishing a demo event explains that it stays hidden from the public', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::factory()->demo()->create(['status' => 'draft']);

    $this->actingAs($admin)
        ->post(route('admin.events.publish', $event))
        ->assertRedirect()
        ->assertSessionHas('success', 'Event demo dipublikasikan dengan label Contoh demo.');
});
