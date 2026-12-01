<?php

use App\Actions\ChangeRegistrationStatus;
use App\Enums\CertificateStatus;
use App\Enums\EmailStatus;
use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use App\Enums\PaymentFailureReason;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Jobs\SendCertificateEmail;
use App\Jobs\SendTicketEmail;
use App\Mail\TicketMail;
use App\Models\Certificate;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function integrityRegistrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Peserta Integritas',
        'email' => 'integritas@example.com',
        'phone' => '081234567890',
        'institution' => 'SMK TI Dwiguna',
        'class_identity' => 'XII RPL 1',
        'agree' => '1',
    ], $overrides);
}

function integrityPublishedEvent(array $overrides = []): Event
{
    return Event::factory()->create(array_merge([
        'status' => EventStatus::Published,
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ], $overrides));
}

test('a cancelled participant can register again with the same email and phone', function () {
    $event = integrityPublishedEvent();

    $this->post(route('registration.store', $event), integrityRegistrationPayload())
        ->assertRedirect(route('registration.success'));

    $registration = Registration::query()->firstOrFail();

    app(ChangeRegistrationStatus::class)->handle($registration, RegistrationStatus::Cancelled, 'Dibatalkan untuk pengujian');

    $this->post(route('registration.store', $event), integrityRegistrationPayload())
        ->assertRedirect(route('registration.success'));

    expect(Registration::query()->count())->toBe(2)
        ->and(Registration::query()->active()->count())->toBe(1);
});

test('admin cannot reactivate a cancelled registration', function () {
    $registration = Registration::factory()->cancelled()->create(['cancelled_at' => now()]);

    expect(fn () => app(ChangeRegistrationStatus::class)->handle($registration, RegistrationStatus::Confirmed))
        ->toThrow(ValidationException::class, 'tidak dapat diaktifkan kembali');
});

test('paid registration cannot be manually confirmed before a successful demo payment', function () {
    $event = integrityPublishedEvent(['payment_mode' => EventPaymentMode::Paid]);
    $ticketType = TicketType::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->create([
        'status' => RegistrationStatus::Pending,
        'ticket_type_id' => $ticketType->getKey(),
    ]);

    expect(fn () => app(ChangeRegistrationStatus::class)->handle($registration, RegistrationStatus::Confirmed))
        ->toThrow(ValidationException::class, 'harus sesuai dengan hasil simulasi');

    expect($registration->fresh()->status)->toBe(RegistrationStatus::Pending);
});

test('a paid registration cannot be returned to pending status', function () {
    $event = integrityPublishedEvent(['payment_mode' => EventPaymentMode::Paid]);
    $ticketType = TicketType::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->create([
        'status' => RegistrationStatus::Confirmed,
        'ticket_type_id' => $ticketType->getKey(),
    ]);
    Payment::factory()->for($registration)->create([
        'status' => PaymentStatus::Paid,
        'ticket_type_id' => $ticketType->getKey(),
    ]);

    expect(fn () => app(ChangeRegistrationStatus::class)->handle($registration, RegistrationStatus::Pending))
        ->toThrow(ValidationException::class, 'harus sesuai dengan hasil simulasi');

    expect($registration->fresh()->status)->toBe(RegistrationStatus::Confirmed);
});

test('cancelling a registration fails its pending payment attempt', function () {
    $event = integrityPublishedEvent(['payment_mode' => EventPaymentMode::Paid]);
    $ticketType = TicketType::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->create([
        'status' => RegistrationStatus::Pending,
        'ticket_type_id' => $ticketType->getKey(),
    ]);
    $payment = Payment::factory()->for($registration)->create([
        'status' => PaymentStatus::Pending,
        'ticket_type_id' => $ticketType->getKey(),
    ]);

    app(ChangeRegistrationStatus::class)->handle($registration, RegistrationStatus::Cancelled);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($payment->fresh()->failure_reason)->toBe(PaymentFailureReason::CancelledByAdmin->value);
});

test('admin cannot activate a ticket whose registration is cancelled', function () {
    $event = integrityPublishedEvent();
    $registration = Registration::factory()->for($event)->cancelled()->create(['cancelled_at' => now()]);
    $ticket = Ticket::factory()->for($registration)->create([
        'event_id' => $event->getKey(),
        'status' => TicketStatus::Cancelled,
        'cancelled_at' => now(),
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.tickets.activate', $ticket))
        ->assertSessionHasErrors('ticket');

    expect($ticket->fresh()->status)->toBe(TicketStatus::Cancelled);
});

test('admin cannot resend a ticket email for a cancelled registration', function () {
    $event = integrityPublishedEvent();
    $registration = Registration::factory()->for($event)->cancelled()->create(['cancelled_at' => now()]);
    $ticket = Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.tickets.resend', $ticket))
        ->assertSessionHasErrors('email');

    expect(EmailLog::query()->count())->toBe(0);
});

test('ticket email job refuses to send after the registration was cancelled', function () {
    Mail::fake();

    $event = integrityPublishedEvent();
    $registration = Registration::factory()->for($event)->cancelled()->create([
        'email' => 'batal@example.com',
        'cancelled_at' => now(),
    ]);
    Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    (new SendTicketEmail($registration))->handle();

    $log = EmailLog::query()->firstOrFail();

    expect($log->status)->toBe(EmailStatus::Failed)
        ->and($log->error)->toContain('dibatalkan');

    Mail::assertNothingSent();
});

test('certificate email job refuses to send after cancellation', function () {
    Mail::fake();

    $registration = Registration::factory()->cancelled()->create(['cancelled_at' => now()]);
    $certificate = Certificate::factory()->for($registration)->create([
        'status' => CertificateStatus::Cancelled,
        'cancelled_at' => now(),
    ]);

    (new SendCertificateEmail($certificate))->handle();

    $log = EmailLog::query()->firstOrFail();

    expect($log->status)->toBe(EmailStatus::Failed)
        ->and($log->error)->toContain('dibatalkan');

    Mail::assertNothingSent();
});

test('an invalid email log retry does not overwrite the previous failure', function () {
    $log = EmailLog::factory()->create([
        'mailable' => TicketMail::class,
        'status' => EmailStatus::Failed,
        'error' => 'Error lama',
        'dispatch_key' => (string) Str::uuid(),
        'registration_id' => null,
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.email-logs.retry', $log))
        ->assertSessionHasErrors('email');

    expect($log->fresh()->status)->toBe(EmailStatus::Failed)
        ->and($log->fresh()->error)->toBe('Error lama');
});

test('changing a certificate status out of cancelled clears the cancellation marker', function () {
    Storage::fake();

    $certificate = Certificate::factory()->create([
        'status' => CertificateStatus::Cancelled,
        'cancelled_at' => now(),
    ]);
    $path = 'certificates/audit.pdf';
    Storage::put($path, '%PDF-1.4');
    $certificate->update(['pdf_path' => $path]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->put(route('admin.certificates.update', $certificate), [
            'status' => CertificateStatus::Issued->value,
        ])
        ->assertSessionHasNoErrors();

    expect($certificate->fresh()->status)->toBe(CertificateStatus::Issued)
        ->and($certificate->fresh()->cancelled_at)->toBeNull();
});

test('public ticket pdf download is rejected for a cancelled registration', function () {
    $event = integrityPublishedEvent();
    $registration = Registration::factory()->for($event)->create();
    Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    app(ChangeRegistrationStatus::class)->handle($registration, RegistrationStatus::Cancelled);

    $this->post(route('tickets.download'), [
        'code' => $registration->code,
        'email' => $registration->email,
    ])->assertForbidden();
});

test('the open event filter excludes events that are already full', function () {
    $full = integrityPublishedEvent([
        'title' => 'Event Penuh Dwiguna',
        'capacity' => 1,
    ]);
    Registration::factory()->for($full)->create();

    $open = integrityPublishedEvent([
        'title' => 'Event Terbuka Dwiguna',
        'capacity' => 5,
    ]);

    $this->get(route('events.index', ['status' => 'open']))
        ->assertOk()
        ->assertDontSee('Event Penuh Dwiguna')
        ->assertSee('Event Terbuka Dwiguna');

    $this->get(route('events.index', ['status' => 'closed']))
        ->assertOk()
        ->assertSee('Event Penuh Dwiguna');
});
