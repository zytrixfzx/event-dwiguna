<?php

use App\Actions\IssueCertificate;
use App\Enums\CertificateStatus;
use App\Enums\EmailStatus;
use App\Enums\ScanMode;
use App\Jobs\GenerateCertificate;
use App\Mail\CertificateMail;
use App\Models\Article;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ScannerAccess;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Support\EmailSubject;
use App\Support\QrCode;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function auditRegistrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Peserta Audit',
        'email' => 'audit@example.com',
        'phone' => '081234567890',
        'agree' => '1',
    ], $overrides);
}

test('draft events are not publicly visible', function () {
    $event = Event::factory()->draft()->create();

    $this->get(route('events.show', $event))->assertNotFound();
});

test('articles scheduled for the future are not publicly visible', function () {
    $article = Article::factory()->create(['published_at' => now()->addDay()]);

    $this->get(route('articles.show', $article))->assertNotFound();
});

test('public event and article content strips executable html while preserving formatting', function () {
    $unsafeContent = '<p>Isi aman</p><script>alert(1)</script><a href="javascript:alert(2)" onclick="alert(3)">tautan aman</a>';
    $event = Event::factory()->create([
        'description' => $unsafeContent,
        'terms' => $unsafeContent,
    ]);
    $article = Article::factory()->create(['body' => $unsafeContent]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('<p>Isi aman</p>', false)
        ->assertSee('tautan aman')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('onclick=', false)
        ->assertDontSee('alert(', false);

    $this->get(route('articles.show', $article))
        ->assertOk()
        ->assertSee('<p>Isi aman</p>', false)
        ->assertSee('tautan aman')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('onclick=', false)
        ->assertDontSee('alert(', false);
});

test('invalid calendar months are rejected', function () {
    $this->get(route('calendar.index', ['month' => '2026-13']))->assertNotFound();
});

test('registration ignores inactive legacy ticket types', function () {
    $event = Event::factory()->create([
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create(['is_active' => false]);

    $this->post(route('registration.store', $event), auditRegistrationPayload([
        'ticket_type_id' => $ticketType->getKey(),
    ]))->assertRedirect(route('registration.success'));

    $registration = Registration::query()->firstOrFail();

    expect($registration->ticket_type_id)->toBeNull()
        ->and($registration->ticket)->not->toBeNull();
});

test('registration ignores full legacy ticket type quotas', function () {
    $event = Event::factory()->create([
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create(['capacity' => 1]);
    Registration::factory()->for($event)->create([
        'email' => 'pertama@example.com',
        'ticket_type_id' => $ticketType->getKey(),
    ]);

    $this->post(route('registration.store', $event), auditRegistrationPayload([
        'email' => 'kedua@example.com',
        'phone' => '081234567891',
        'ticket_type_id' => $ticketType->getKey(),
    ]))->assertRedirect(route('registration.success'));

    $registration = Registration::query()->where('email', 'kedua@example.com')->firstOrFail();

    expect($registration->ticket_type_id)->toBeNull()
        ->and($registration->ticket)->not->toBeNull();
    $this->assertDatabaseCount('registrations', 2);
});

test('registration rejects a duplicate phone number with a different email', function () {
    $event = Event::factory()->create([
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ]);
    Registration::factory()->for($event)->create([
        'email' => 'other@example.com',
        'phone' => '081234567890',
    ]);

    $this->post(route('registration.store', $event), auditRegistrationPayload())
        ->assertSessionHasErrors('email');

    $this->assertDatabaseCount('registrations', 1);
});

test('ticket email log records a simulated delivery with the canonical subject', function () {
    $event = Event::factory()->create([
        'capacity' => 10,
        'registration_deadline' => now()->addDays(2),
    ]);

    $this->post(route('registration.store', $event), auditRegistrationPayload())
        ->assertRedirect(route('registration.success'));

    $log = EmailLog::query()->firstOrFail();

    expect($log->status)->toBe(EmailStatus::Simulated)
        ->and($log->subject)->toBe(EmailSubject::ticket($event))
        ->and($log->sent_at)->toBeNull();
});

test('revoked scanner access cannot scan tickets', function () {
    $event = Event::factory()->create();
    $access = ScannerAccess::factory()->for($event)->create(['revoked_at' => now()]);
    $registration = Registration::factory()->for($event)->create();
    $ticket = Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    $this->withSession(['scanner_access_id' => $access->getKey()])
        ->postJson(route('scanner.scan'), [
            'payload' => QrCode::payload((string) $ticket->token),
            'mode' => ScanMode::CheckIn->value,
        ])
        ->assertNotFound();
});

test('certificate generation is idempotent and logs the email once', function () {
    Storage::fake();

    $event = Event::factory()->create(['requires_attendance_for_certificate' => true]);
    CertificateTemplate::factory()->create();
    $registration = Registration::factory()->for($event)->create();
    $ticket = Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    foreach ([ScanMode::CheckIn, ScanMode::CheckOut] as $mode) {
        Attendance::factory()->for($ticket)->for($event)->create(['mode' => $mode]);
    }

    $action = app(IssueCertificate::class);
    $first = $action->handle($registration->fresh());
    $second = $action->handle($registration->fresh());

    expect($second->getKey())->toBe($first->getKey())
        ->and(Certificate::query()->count())->toBe(1)
        ->and(EmailLog::query()->where('mailable', CertificateMail::class)->count())->toBe(1);

    Storage::assertExists($first->pdf_path);
});

test('admin can queue a certificate for an eligible participant', function () {
    Queue::fake();

    $event = Event::factory()->create(['requires_attendance_for_certificate' => true]);
    $registration = Registration::factory()->for($event)->create();
    $ticket = Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);

    foreach ([ScanMode::CheckIn, ScanMode::CheckOut] as $mode) {
        Attendance::factory()->for($ticket)->for($event)->create(['mode' => $mode]);
    }

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.certificates.store'), ['registration_id' => $registration->getKey()])
        ->assertSessionHas('success');

    Queue::assertPushed(GenerateCertificate::class, 1);
});

test('admin cannot mark a certificate sent without a confirmed email delivery', function () {
    $certificate = Certificate::factory()->create([
        'status' => CertificateStatus::Issued,
        'pdf_path' => null,
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->put(route('admin.certificates.update', $certificate), ['status' => 'sent'])
        ->assertSessionHasErrors('status');

    $this->assertDatabaseHas('certificates', [
        'id' => $certificate->getKey(),
        'status' => CertificateStatus::Issued->value,
    ]);
});

test('unverified admins cannot open the admin dashboard', function () {
    $user = User::factory()->unverified()->create(['is_admin' => true]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('success page does not expose a registration from another session', function () {
    $registration = Registration::factory()->create();

    $this->withSession(['registration_success_id' => $registration->getKey()])
        ->get(route('registration.success'))
        ->assertNotFound();
});

test('password reset invalidates existing sessions by rehashing the new password', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password')]);

    $this->app['request']->merge(['password' => 'new-password']);
    event(new PasswordReset($user));

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue()
        ->and(Hash::check('old-password', $user->password))->toBeFalse();
});
