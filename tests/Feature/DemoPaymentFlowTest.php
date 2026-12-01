<?php

use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use App\Enums\PaymentFailureReason;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Jobs\SendTicketEmail;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

function demoPaymentRegistrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Peserta Pembayaran Demo',
        'email' => 'pembayaran-demo@example.com',
        'phone' => '081234567890',
        'agree' => '1',
    ], $overrides);
}

/**
 * @return array{Event, TicketType}
 */
function demoPaidEventAndType(): array
{
    $event = Event::factory()->create([
        'status' => EventStatus::Published,
        'payment_mode' => EventPaymentMode::Paid,
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ]);

    $ticketType = TicketType::factory()->for($event)->create([
        'name' => 'VIP',
        'price' => 50000,
        'capacity' => 10,
    ]);

    return [$event, $ticketType];
}

function demoPaymentRecord(Event $event, TicketType $ticketType): Payment
{
    $registration = Registration::factory()->for($event)->create([
        'status' => RegistrationStatus::Pending,
        'ticket_type_id' => $ticketType->getKey(),
    ]);

    return Payment::factory()->for($registration)->create([
        'amount' => 50000,
        'ticket_type_id' => $ticketType->getKey(),
    ]);
}

function checkoutSession(Payment $payment): array
{
    return ['registration_success_id' => $payment->registration_id];
}

test('free registration receives an immediate ticket without checkout', function () {
    Queue::fake();

    $event = Event::factory()->create([
        'status' => EventStatus::Published,
        'payment_mode' => EventPaymentMode::Free,
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ]);

    $this->post(route('registration.store', $event), demoPaymentRegistrationPayload())
        ->assertRedirect(route('registration.success'));

    $registration = Registration::query()->firstOrFail();

    expect($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and(Ticket::query()->where('registration_id', $registration->getKey())->exists())->toBeTrue()
        ->and(Payment::query()->count())->toBe(0);

    Queue::assertPushed(SendTicketEmail::class, 1);
});

test('legacy paid events now register participants for free and issue tickets immediately', function () {
    Queue::fake();

    [$event, $ticketType] = demoPaidEventAndType();

    $this->post(route('registration.store', $event), demoPaymentRegistrationPayload([
        'ticket_type_id' => $ticketType->getKey(),
    ]))->assertRedirect(route('registration.success'));

    $registration = Registration::query()->firstOrFail();

    expect($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->ticket_type_id)->toBeNull()
        ->and(Payment::query()->count())->toBe(0)
        ->and(Ticket::query()->where('registration_id', $registration->getKey())->count())->toBe(1);

    Queue::assertPushed(SendTicketEmail::class, 1);
});

test('successful checkout confirms the paid registration and issues one ticket', function () {
    Queue::fake();

    [$event, $ticketType] = demoPaidEventAndType();
    $payment = demoPaymentRecord($event, $ticketType);

    $this->withSession(checkoutSession($payment))
        ->post(route('checkout.simulate', $payment), [
            'outcome' => 'success',
            'method' => 'qris_demo',
        ])
        ->assertRedirect(route('registration.success'));

    $payment->refresh();
    $registration = $payment->registration->refresh();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->ticket_type_id)->toBe($ticketType->getKey())
        ->and(Ticket::query()->where('registration_id', $registration->getKey())->count())->toBe(1);

    Queue::assertPushed(SendTicketEmail::class, 1);
});

test('failed checkout records the reason without issuing a ticket', function () {
    Queue::fake();

    [$event, $ticketType] = demoPaidEventAndType();
    $payment = demoPaymentRecord($event, $ticketType);

    $this->from(route('checkout.show', $payment))
        ->withSession(checkoutSession($payment))
        ->post(route('checkout.simulate', $payment), [
            'outcome' => 'failure',
            'method' => 'ewallet_demo',
            'failure_reason' => PaymentFailureReason::Rejected->value,
        ])
        ->assertRedirect(route('checkout.show', $payment));

    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and($payment->failure_reason)->toBe(PaymentFailureReason::Rejected->value)
        ->and(Ticket::query()->count())->toBe(0);

    Queue::assertNotPushed(SendTicketEmail::class);
});

test('checkout requires a failure reason when simulating a failed payment', function () {
    [$event, $ticketType] = demoPaidEventAndType();
    $payment = demoPaymentRecord($event, $ticketType);

    $this->withSession(checkoutSession($payment))
        ->post(route('checkout.simulate', $payment), [
            'outcome' => 'failure',
            'method' => 'bank_transfer_demo',
        ])
        ->assertSessionHasErrors('failure_reason');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

test('expired checkout can be retried as a new payment attempt', function () {
    [$event, $ticketType] = demoPaidEventAndType();
    $payment = demoPaymentRecord($event, $ticketType);
    $payment->update(['expires_at' => now()->subMinute(), 'status' => PaymentStatus::Expired]);

    $this->withSession(checkoutSession($payment))
        ->get(route('checkout.show', $payment))
        ->assertOk()
        ->assertSee('Buat Percobaan Simulasi Baru');

    $this->withSession(checkoutSession($payment))
        ->post(route('checkout.retry', $payment))
        ->assertRedirect();

    expect(Payment::query()->count())->toBe(2)
        ->and(Payment::query()->where('attempt', 2)->firstOrFail()->status)->toBe(PaymentStatus::Pending);
});

test('checkout routes are private to the registration session', function () {
    [$event, $ticketType] = demoPaidEventAndType();
    $payment = demoPaymentRecord($event, $ticketType);

    $this->get(route('checkout.show', $payment))->assertNotFound();
    $this->actingAs(User::factory()->create())
        ->get(route('checkout.show', $payment))
        ->assertNotFound();

    $this->post(route('checkout.simulate', $payment), [
        'outcome' => 'success',
        'method' => 'qris_demo',
    ])->assertForbidden();
});

test('repeated checkout success is idempotent', function () {
    Queue::fake();

    [$event, $ticketType] = demoPaidEventAndType();
    $payment = demoPaymentRecord($event, $ticketType);
    $payload = ['outcome' => 'success', 'method' => 'qris_demo'];

    $this->withSession(checkoutSession($payment))
        ->post(route('checkout.simulate', $payment), $payload)
        ->assertRedirect(route('registration.success'));
    $this->withSession(checkoutSession($payment))
        ->post(route('checkout.simulate', $payment), $payload)
        ->assertRedirect(route('registration.success'));

    expect(Ticket::query()->where('registration_id', $payment->registration_id)->count())->toBe(1)
        ->and(Payment::query()->where('status', PaymentStatus::Paid)->count())->toBe(1);

    Queue::assertPushed(SendTicketEmail::class, 1);
});

test('guests and non admins cannot access payment history', function () {
    $this->get(route('admin.payments.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('admin.payments.index'))
        ->assertForbidden();
});

test('admins can view payment history and transaction details', function () {
    $payment = Payment::factory()->create([
        'amount' => 50000,
        'code' => 'DWGPAY-DEMO-0001',
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee('DWGPAY-DEMO-0001');

    $this->get(route('admin.payments.show', $payment))
        ->assertOk()
        ->assertSee('DWGPAY-DEMO-0001')
        ->assertSee('Simulasi');
});
