<?php

use App\Enums\RegistrationStatus;
use App\Jobs\SendTicketEmail;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('admin can update a participant email and queues a ticket for the new address', function () {
    Queue::fake([SendTicketEmail::class]);

    $event = Event::factory()->create();
    $registration = Registration::factory()->for($event)->create([
        'email' => 'first@example.test',
        'email_normalized' => 'first@example.test',
    ]);
    Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->put(route('admin.registrations.update', $registration), [
            'status' => RegistrationStatus::Confirmed->value,
            'notes' => '',
            'email' => 'Second@Example.test',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->getKey(),
        'email' => 'second@example.test',
        'email_normalized' => 'second@example.test',
    ]);

    Queue::assertPushed(
        SendTicketEmail::class,
        fn (SendTicketEmail $job): bool => $job->registration->is($registration),
    );
});

test('admin cannot change a participant email to one already used for the event', function () {
    Queue::fake([SendTicketEmail::class]);

    $event = Event::factory()->create();
    $registration = Registration::factory()->for($event)->create([
        'email' => 'first@example.test',
        'email_normalized' => 'first@example.test',
    ]);
    Registration::factory()->for($event)->create([
        'email' => 'taken@example.test',
        'email_normalized' => 'taken@example.test',
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->from(route('admin.registrations.show', $registration))
        ->put(route('admin.registrations.update', $registration), [
            'status' => RegistrationStatus::Confirmed->value,
            'notes' => '',
            'email' => 'Taken@Example.test',
        ])
        ->assertSessionHasErrors('email');

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->getKey(),
        'email' => 'first@example.test',
    ]);

    Queue::assertNotPushed(SendTicketEmail::class);
});
