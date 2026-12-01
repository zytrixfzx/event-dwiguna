<?php

use App\Actions\IssueCertificate;
use App\Enums\ScanMode;
use App\Jobs\GenerateCertificate;
use App\Jobs\SendCertificateEmail;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ScannerAccess;
use App\Models\Ticket;
use App\Models\User;
use App\Support\CodeGenerator;
use App\Support\QrCode;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

function scannerAccessFor(Event $event): ScannerAccess
{
    return ScannerAccess::factory()->for($event)->create();
}

function ticketFor(Event $event): Ticket
{
    $registration = Registration::factory()->for($event)->create();

    return Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);
}

test('admin creates a global scanner link and opens the camera directly', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.scanner-accesses.index'))
        ->assertOk()
        ->assertSee(route('admin.scanner-accesses.store'), false)
        ->assertSee('Buat &amp; Buka Scanner', false)
        ->assertDontSee('<select', false)
        ->assertDontSee('name="event_id"', false)
        ->assertDontSee('/admin/scanner-accesses/create');

    $this->actingAs($admin)
        ->get(route('admin.events.show', $event))
        ->assertOk()
        ->assertSee(route('admin.scanner-accesses.store'), false)
        ->assertSee('Buat &amp; Buka Scanner', false);

    $this->actingAs($admin)
        ->get('/admin/scanner-accesses/create')
        ->assertNotFound();

    $response = $this->actingAs($admin)
        ->post(route('admin.scanner-accesses.store'), [
            'event_id' => $event->getKey(),
        ])
        ->assertRedirect();

    $location = $response->headers->get('Location');
    $token = basename((string) parse_url($location, PHP_URL_PATH));

    $response->assertRedirect(route('scanner.show', $token));

    $access = ScannerAccess::query()->firstOrFail();

    expect($access->event_id)->toBeNull()
        ->and($access->label)->toBe('Scanner Semua Event')
        ->and($access->expires_at)->toBeNull()
        ->and($access->event)->toBeNull()
        ->and($access->token_hash)->toBe(CodeGenerator::tokenHash($token));

    $this->assertDatabaseMissing('scanner_accesses', [
        'id' => $access->getKey(),
        'token_hash' => $token,
    ]);

    $this->get($location)
        ->assertOk()
        ->assertSee('Semua Event')
        ->assertSee('Kamera langsung aktif')
        ->assertDontSee($event->title);

    $this->actingAs($admin)
        ->get(route('admin.scanner-accesses.index'))
        ->assertOk()
        ->assertSee('Semua Event')
        ->assertSee('Sampai dicabut');

    $this->actingAs($admin)
        ->get(route('admin.scanner-accesses.show', $access))
        ->assertOk()
        ->assertSee('Sampai dicabut')
        ->assertDontSee($token);
});

test('admin can create the global scanner when no events exist', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.scanner-accesses.store'))
        ->assertRedirect();

    $access = ScannerAccess::query()->firstOrFail();

    expect($access->isValid())->toBeTrue()
        ->and($access->event_id)->toBeNull()
        ->and($access->expires_at)->toBeNull();

    $this->assertDatabaseCount('events', 0);
});

test('global scanner checks in and checks out tickets from multiple events', function () {
    Queue::fake();

    $admin = User::factory()->create(['is_admin' => true]);
    $firstEvent = Event::factory()->create(['title' => 'Event Pertama']);
    $secondEvent = Event::factory()->create(['title' => 'Event Kedua']);
    $firstTicket = ticketFor($firstEvent);
    $secondTicket = ticketFor($secondEvent);

    $response = $this->actingAs($admin)
        ->post(route('admin.scanner-accesses.store'))
        ->assertRedirect();

    $token = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $access = ScannerAccess::query()->firstOrFail();

    expect($access->event_id)->toBeNull()
        ->and($access->expires_at)->toBeNull();

    $this->get(route('scanner.show', $token))->assertOk();

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $firstTicket->token),
        'mode' => ScanMode::CheckIn->value,
    ])->assertOk()->assertJsonPath('event', $firstEvent->title);

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $secondTicket->token),
        'mode' => ScanMode::CheckIn->value,
    ])->assertOk()->assertJsonPath('event', $secondEvent->title);

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $firstTicket->token),
        'mode' => ScanMode::CheckOut->value,
    ])->assertOk()->assertJsonPath('event', $firstEvent->title);

    expect(Attendance::query()->where('ticket_id', $firstTicket->getKey())->count())->toBe(2)
        ->and(Attendance::query()->where('ticket_id', $secondTicket->getKey())->count())->toBe(1);

    $this->assertDatabaseHas('attendances', [
        'ticket_id' => $firstTicket->getKey(),
        'event_id' => $firstEvent->getKey(),
    ]);

    $this->assertDatabaseHas('attendances', [
        'ticket_id' => $secondTicket->getKey(),
        'event_id' => $secondEvent->getKey(),
    ]);
});

test('creating a global scanner rotates the token and invalidates old scanner sessions', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::factory()->create();
    $ticket = ticketFor($event);
    $firstResponse = $this->actingAs($admin)
        ->post(route('admin.scanner-accesses.store'))
        ->assertRedirect();

    $firstToken = basename((string) parse_url($firstResponse->headers->get('Location'), PHP_URL_PATH));
    $access = ScannerAccess::query()->firstOrFail();
    $this->get(route('scanner.show', $firstToken))->assertOk();

    $secondResponse = $this->actingAs($admin)
        ->post(route('admin.scanner-accesses.store'))
        ->assertRedirect();

    $secondToken = basename((string) parse_url($secondResponse->headers->get('Location'), PHP_URL_PATH));

    expect($secondToken)->not->toBe($firstToken)
        ->and($access->fresh()->token_hash)->toBe(CodeGenerator::tokenHash($secondToken))
        ->and(ScannerAccess::query()->whereNull('event_id')->count())->toBe(1);

    $this->get(route('scanner.show', $firstToken))
        ->assertNotFound();

    $this->withSession([
        'scanner_access_id' => $access->getKey(),
        'scanner_token_hash' => CodeGenerator::tokenHash($firstToken),
    ])->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $ticket->token),
        'mode' => ScanMode::CheckIn->value,
    ])->assertNotFound();

    $this->get(route('scanner.show', $secondToken))->assertOk();

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $ticket->token),
        'mode' => ScanMode::CheckIn->value,
    ])->assertOk();
});

test('scanner records check-in and check-out and queues certificate generation', function () {
    Queue::fake();

    $event = Event::factory()->create(['requires_attendance_for_certificate' => true]);
    $ticket = ticketFor($event);
    $access = scannerAccessFor($event);

    $this->withSession(['scanner_access_id' => $access->getKey()]);

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $ticket->token),
        'mode' => ScanMode::CheckIn->value,
    ])->assertOk()->assertJsonPath('ok', true);

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->getKey(),
        'status' => 'checked_in',
    ]);

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $ticket->token),
        'mode' => ScanMode::CheckOut->value,
    ])->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('participant', $ticket->registration->name);

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->getKey(),
        'status' => 'checked_out',
    ]);

    expect(Attendance::query()->where('ticket_id', $ticket->getKey())->count())->toBe(2);

    Queue::assertPushed(GenerateCertificate::class, 1);
});

test('rejects check-out before check-in', function () {
    $event = Event::factory()->create();
    $ticket = ticketFor($event);
    $access = scannerAccessFor($event);

    $this->withSession(['scanner_access_id' => $access->getKey()]);

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $ticket->token),
        'mode' => ScanMode::CheckOut->value,
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Peserta belum melakukan check-in.');

    $this->assertDatabaseCount('attendances', 0);
});

test('rejects a duplicate check-in', function () {
    $event = Event::factory()->create();
    $ticket = ticketFor($event);
    $access = scannerAccessFor($event);

    $this->withSession(['scanner_access_id' => $access->getKey()]);

    foreach ([1, 2] as $attempt) {
        $response = $this->postJson(route('scanner.scan'), [
            'payload' => QrCode::payload((string) $ticket->token),
            'mode' => ScanMode::CheckIn->value,
        ]);

        $attempt === 1
            ? $response->assertOk()->assertJsonPath('ok', true)
            : $response->assertUnprocessable()->assertJsonPath('ok', false);
    }

    expect(Attendance::query()->where('ticket_id', $ticket->getKey())->count())->toBe(1);
});

test('rejects a ticket from another event', function () {
    $accessEvent = Event::factory()->create();
    $otherEvent = Event::factory()->create();
    $ticket = ticketFor($otherEvent);
    $access = scannerAccessFor($accessEvent);

    $this->withSession(['scanner_access_id' => $access->getKey()]);

    $this->postJson(route('scanner.scan'), [
        'payload' => QrCode::payload((string) $ticket->token),
        'mode' => ScanMode::CheckIn->value,
    ])->assertUnprocessable()->assertJsonPath('ok', false);

    $this->assertDatabaseCount('attendances', 0);
});

test('opens the scanner page for a valid token', function () {
    $event = Event::factory()->create();
    $token = CodeGenerator::token();

    ScannerAccess::factory()->for($event)->create([
        'token_hash' => CodeGenerator::tokenHash($token),
    ]);

    $this->get(route('scanner.show', $token))
        ->assertOk()
        ->assertSee($event->title)
        ->assertSee('Absensi Masuk')
        ->assertSee('Absensi Pulang');
});

test('shows a clear message when a scanner token has no matching access', function () {
    $this->get(route('scanner.show', CodeGenerator::token()))
        ->assertNotFound()
        ->assertSeeText('Tautan scanner tidak ditemukan atau sudah tidak berlaku.');
});

test('shows a clear message when a scanner access has expired', function () {
    $event = Event::factory()->create();
    $token = CodeGenerator::token();

    ScannerAccess::factory()->for($event)->expired()->create([
        'token_hash' => CodeGenerator::tokenHash($token),
    ]);

    $this->get(route('scanner.show', $token))
        ->assertNotFound()
        ->assertSeeText('Tautan scanner tidak ditemukan atau sudah tidak berlaku.');
});

test('issues a certificate only after complete attendance', function () {
    Storage::fake();
    Queue::fake([SendCertificateEmail::class]);

    $event = Event::factory()->create(['requires_attendance_for_certificate' => false]);
    CertificateTemplate::factory()->create();
    $ticket = ticketFor($event);
    $access = scannerAccessFor($event);
    $registration = $ticket->registration;

    Attendance::factory()
        ->for($ticket)
        ->for($event)
        ->create([
            'mode' => ScanMode::CheckIn,
            'scanner_access_id' => $access->getKey(),
        ]);

    $action = app(IssueCertificate::class);

    expect(fn () => $action->handle($registration))
        ->toThrow(RuntimeException::class, 'check-in dan check-out');

    $this->assertDatabaseCount('certificates', 0);

    Attendance::factory()
        ->for($ticket)
        ->for($event)
        ->checkOut()
        ->create([
            'scanner_access_id' => $access->getKey(),
        ]);

    $certificate = $action->handle($registration);

    $this->assertDatabaseHas('certificates', [
        'id' => $certificate->getKey(),
        'registration_id' => $registration->getKey(),
        'status' => 'issued',
    ]);

    Storage::assertExists($certificate->pdf_path);

    Queue::assertPushed(SendCertificateEmail::class, 1);

    expect(Certificate::query()->where('registration_id', $registration->getKey())->count())->toBe(1);
});
