<?php

use App\Mail\TicketMail;
use App\Jobs\SendTicketEmail;
use App\Jobs\SendCertificateEmail;
use App\Mail\CertificateMail;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\Certificate;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

it('sends the QR and event poster as inline email images', function () {
    Storage::fake('public');

    $posterPath = 'events/poster.png';
    Storage::disk('public')->put(
        $posterPath,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/YcQAAAAASUVORK5CYII=', true),
    );

    $event = Event::factory()->create(['poster_path' => $posterPath]);
    $registration = Registration::factory()->for($event)->create();
    Ticket::factory()->for($registration)->create(['event_id' => $event->id]);

    Mail::mailer('array')->to($registration->email)->send(new TicketMail($registration));

    $transport = Mail::mailer('array')->getSymfonyTransport();
    expect($transport)->toBeInstanceOf(ArrayTransport::class);

    $email = $transport->messages()->first()->getOriginalMessage();
    expect($email)->toBeInstanceOf(Email::class);

    $html = $email->getHtmlBody();
    $inlineImages = collect($email->getAttachments())
        ->filter(fn (DataPart $part): bool => str_starts_with($part->getContentType(), 'image/'));

    expect($inlineImages)->toHaveCount(extension_loaded('gd') ? 2 : 1);
    expect($html)->not->toContain('localhost');

    foreach ($inlineImages as $inlineImage) {
        expect($inlineImage->getDisposition())->toBe('inline');
        expect($html)->toContain('cid:'.$inlineImage->getContentId());
    }
});

it('sends a queued ticket to the latest registration email address', function () {
    Mail::fake();

    $event = Event::factory()->create();
    $registration = Registration::factory()->for($event)->create([
        'email' => 'first@example.test',
        'email_normalized' => 'first@example.test',
    ]);
    Ticket::factory()->for($registration)->create(['event_id' => $event->getKey()]);
    $staleRegistration = Registration::query()->findOrFail($registration->getKey());
    $queuedJob = new SendTicketEmail($staleRegistration);

    $registration->update([
        'email' => 'second@example.test',
        'email_normalized' => 'second@example.test',
    ]);

    $queuedJob->handle();

    Mail::assertSent(
        TicketMail::class,
        fn (TicketMail $mail): bool => $mail->hasTo('second@example.test'),
    );

    $this->assertDatabaseHas('email_logs', [
        'registration_id' => $registration->getKey(),
        'recipient' => 'second@example.test',
    ]);
});

it('sends a queued certificate to the latest registration email address', function () {
    Mail::fake();
    Storage::fake();

    $event = Event::factory()->create();
    $registration = Registration::factory()->for($event)->create([
        'email' => 'first@example.test',
        'email_normalized' => 'first@example.test',
    ]);
    $certificate = Certificate::factory()
        ->for($event)
        ->for($registration)
        ->create(['pdf_path' => 'certificates/latest-email.pdf']);
    Storage::put($certificate->pdf_path, 'test pdf contents');

    $staleCertificate = Certificate::query()
        ->with(['event', 'registration'])
        ->findOrFail($certificate->getKey());
    $queuedJob = new SendCertificateEmail($staleCertificate);

    $registration->update([
        'email' => 'second@example.test',
        'email_normalized' => 'second@example.test',
    ]);

    $queuedJob->handle();

    Mail::assertSent(
        CertificateMail::class,
        fn (CertificateMail $mail): bool => $mail->hasTo('second@example.test'),
    );

    $this->assertDatabaseHas('email_logs', [
        'certificate_id' => $certificate->getKey(),
        'recipient' => 'second@example.test',
    ]);
});
