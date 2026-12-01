<?php

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;

test('explore events filters by keyword, category, and city', function () {
    $category = EventCategory::factory()->create(['name' => 'Workshop', 'slug' => 'workshop']);
    Event::factory()->for($category, 'category')->create([
        'title' => 'Workshop Unik Bandung',
        'slug' => 'workshop-unik-bandung',
        'city' => 'Bandung',
        'starts_at' => now()->addDays(5),
    ]);
    Event::factory()->create([
        'title' => 'Career Day Jakarta',
        'slug' => 'career-day-jakarta',
        'city' => 'Jakarta',
        'starts_at' => now()->addDays(8),
    ]);

    $this->get(route('events.index', [
        'q' => 'unik',
        'category' => 'workshop',
        'city' => 'Bandung',
    ]))
        ->assertOk()
        ->assertSee('Workshop Unik Bandung')
        ->assertDontSee('Career Day Jakarta');
});

test('explore events filters by collection flag and sorts by nearest date', function () {
    Event::factory()->create([
        'title' => 'Event Dekat',
        'slug' => 'event-dekat',
        'starts_at' => now()->addDays(2),
    ]);
    $trending = Event::factory()->trending()->create([
        'title' => 'Event Trending Khusus',
        'slug' => 'event-trending-khusus',
        'starts_at' => now()->addDays(10),
    ]);

    $filtered = $this->get(route('events.index', ['tag' => 'trending']))
        ->assertOk()
        ->viewData('events')
        ->getCollection();

    expect($filtered->pluck('id')->all())->toBe([$trending->getKey()]);

    $sorted = $this->get(route('events.index', ['sort' => 'oldest']))
        ->assertOk()
        ->viewData('events')
        ->getCollection();

    expect($sorted->first()->title)->toBe('Event Dekat');
});

test('the featured hero event is excluded from the paginated results', function () {
    $category = EventCategory::factory()->create();
    Event::factory()->count(12)->for($category, 'category')->create(['starts_at' => now()->addDays(20)]);
    $featured = Event::factory()->featured()->create([
        'title' => 'Event Unggulan Utama',
        'slug' => 'event-unggulan-utama',
        'starts_at' => now()->addDays(1),
    ]);

    $response = $this->get(route('events.index'))->assertOk();
    $events = $response->viewData('events');

    expect($events->total())->toBe(12)
        ->and($events->getCollection())->toHaveCount(9)
        ->and($events->getCollection()->pluck('id')->all())->not->toContain($featured->getKey());

    $this->get(route('events.index', ['page' => 2]))->assertOk();
});

test('an admin can clear the demo flag when updating an event', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::factory()->demo()->create(['is_featured' => true]);

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), [
            'title' => $event->title,
            'slug' => $event->slug,
            'description' => $event->description,
            'venue' => $event->venue,
            'city' => $event->city,
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'ends_at' => $event->ends_at->format('Y-m-d H:i:s'),
            'registration_deadline' => $event->registration_deadline->format('Y-m-d H:i:s'),
            'capacity' => $event->capacity,
            'status' => $event->status->value,
        ])
        ->assertRedirect(route('admin.events.edit', $event));

    $updated = $event->fresh();

    expect($updated->is_demo)->toBeFalse()
        ->and($updated->is_featured)->toBeFalse();
});
