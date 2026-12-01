<?php

use App\Enums\EventStatus;
use App\Jobs\SendTicketEmail;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\Queue;

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Peserta Dwiguna',
        'email' => 'peserta@example.com',
        'phone' => '081234567890',
        'agree' => '1',
    ], $overrides);
}

function publishedEvent(array $overrides = []): Event
{
    return Event::factory()->create(array_merge([
        'status' => EventStatus::Published,
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ], $overrides));
}

test('registers a participant and queues the ticket email', function () {
    Queue::fake();

    $event = publishedEvent();

    $this->post(route('registration.store', $event), registrationPayload())
        ->assertRedirect(route('registration.success'));

    $this->assertDatabaseHas('registrations', [
        'event_id' => $event->getKey(),
        'email' => 'peserta@example.com',
        'name' => 'Peserta Dwiguna',
    ]);

    $registration = Registration::query()->where('email', 'peserta@example.com')->firstOrFail();

    expect($registration->ticket)->not->toBeNull();

    Queue::assertPushed(SendTicketEmail::class, 1);
});

test('the registration form only asks for participant contact details', function () {
    $event = publishedEvent();

    $this->get(route('registration.create', $event))
        ->assertOk()
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="phone"', false)
        ->assertDontSee('name="institution"', false)
        ->assertDontSee('name="class_identity"', false)
        ->assertDontSee('name="ticket_type_id"', false);
});

test('rejects a duplicate email for the same event', function () {
    $event = publishedEvent();
    Registration::factory()->for($event)->create(['email' => 'peserta@example.com']);

    $this->post(route('registration.store', $event), registrationPayload())
        ->assertSessionHasErrors('email');

    $this->assertDatabaseCount('registrations', 1);
});

test('rejects registration when the event is full', function () {
    $event = publishedEvent(['capacity' => 1]);
    Registration::factory()->for($event)->create(['email' => 'pertama@example.com']);

    $this->post(route('registration.store', $event), registrationPayload([
        'email' => 'kedua@example.com',
    ]))->assertSessionHasErrors('event');

    $this->assertDatabaseCount('registrations', 1);
});

test('rejects registration after the deadline', function () {
    $event = publishedEvent(['registration_deadline' => now()->subMinute()]);

    $this->post(route('registration.store', $event), registrationPayload())
        ->assertSessionHasErrors('event');

    $this->assertDatabaseCount('registrations', 0);
});

test('requires the participant to agree to the terms', function () {
    $event = publishedEvent();

    $this->post(route('registration.store', $event), registrationPayload(['agree' => null]))
        ->assertSessionHasErrors('agree');

    $this->assertDatabaseCount('registrations', 0);
});
