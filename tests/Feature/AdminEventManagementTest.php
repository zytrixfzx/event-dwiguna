<?php

use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;

function adminEventPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Konferensi Kreatif Dwiguna',
        'slug' => 'konferensi-kreatif-dwiguna',
        'description' => 'Pertemuan komunitas kreatif.',
        'venue' => 'Aula Dwiguna',
        'address' => 'Jalan Dwiguna',
        'city' => 'Bandung',
        'starts_at' => now()->addDays(20)->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDays(20)->addHours(3)->format('Y-m-d H:i:s'),
        'registration_deadline' => now()->addDays(19)->format('Y-m-d H:i:s'),
        'capacity' => 100,
        'status' => EventStatus::Draft->value,
        'payment_mode' => EventPaymentMode::Free->value,
    ], $overrides);
}

test('admin event creation always uses free tickets and ignores paid categories', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.events.store'), adminEventPayload([
            'payment_mode' => EventPaymentMode::Paid->value,
            'ticket_types' => [
                [
                    'name' => 'Reguler',
                    'description' => 'Tiket umum',
                    'price' => 50000,
                    'capacity' => 75,
                    'is_active' => '1',
                ],
            ],
        ]))
        ->assertRedirect();

    $event = Event::query()->where('slug', 'konferensi-kreatif-dwiguna')->firstOrFail();

    expect($event->payment_mode)->toBe(EventPaymentMode::Free)
        ->and($event->ticketTypes()->count())->toBe(0);
});

test('publishing an event does not require ticket categories', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::factory()->create([
        'payment_mode' => EventPaymentMode::Paid,
        'status' => EventStatus::Draft,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.events.publish', $event))
        ->assertSessionHas('success', 'Event berhasil dipublikasikan.');

    expect($event->fresh()->status)->toBe(EventStatus::Published);
});

test('updating a legacy paid event makes it free without deleting existing ticket history', function () {
    $event = Event::factory()->create(['payment_mode' => EventPaymentMode::Paid]);
    $ticketType = $event->ticketTypes()->create([
        'name' => 'Riwayat kategori',
        'price' => 25000,
        'is_active' => true,
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->put(route('admin.events.update', $event), adminEventPayload([
            'title' => $event->title,
            'slug' => $event->slug,
            'payment_mode' => EventPaymentMode::Paid->value,
        ]))
        ->assertRedirect();

    expect($event->fresh()->payment_mode)->toBe(EventPaymentMode::Free)
        ->and($ticketType->fresh()->is_active)->toBeTrue();
});

test('events with registration history cannot be deleted', function () {
    $event = Event::factory()->create();
    Registration::factory()->for($event)->create();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->delete(route('admin.events.destroy', $event))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('events', ['id' => $event->getKey()]);
});
