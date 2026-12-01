<?php

namespace App\Jobs;

use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Mail\TicketMail;
use App\Models\EmailLog;
use App\Models\Registration;
use App\Support\EmailSubject;
use App\Support\MailConfiguration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class SendTicketEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var int */
    public $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public string $dispatchKey;

    public function __construct(public Registration $registration, ?string $dispatchKey = null)
    {
        $this->dispatchKey = $dispatchKey ?? Str::uuid()->toString();
    }

    public function handle(): void
    {
        $this->registration = Registration::query()
            ->with(['event', 'ticket', 'ticketType'])
            ->findOrFail($this->registration->getKey());

        if ($this->registration->status === RegistrationStatus::Cancelled
            || $this->registration->cancelled_at !== null
            || $this->registration->ticket?->status === TicketStatus::Cancelled) {
            $cancelledLog = EmailLog::query()->firstOrCreate(
                ['dispatch_key' => $this->dispatchKey],
                [
                    'registration_id' => $this->registration->getKey(),
                    'mailable' => TicketMail::class,
                    'recipient' => $this->registration->email,
                    'subject' => EmailSubject::ticket($this->registration->event),
                    'status' => EmailStatus::Queued,
                ],
            );

            $cancelledLog->update([
                'recipient' => $this->registration->email,
                'subject' => EmailSubject::ticket($this->registration->event),
                'status' => EmailStatus::Failed,
                'attempts' => $this->attempts(),
                'error' => 'Pendaftaran atau tiket sudah dibatalkan. Email tidak dikirim.',
            ]);

            return;
        }

        $log = EmailLog::query()->firstOrCreate(
            ['dispatch_key' => $this->dispatchKey],
            [
                'registration_id' => $this->registration->getKey(),
                'mailable' => TicketMail::class,
                'recipient' => $this->registration->email,
                'subject' => EmailSubject::ticket($this->registration->event),
                'status' => EmailStatus::Queued,
            ],
        );

        $log->update([
        'recipient' => $this->registration->email,
        'subject' => EmailSubject::ticket($this->registration->event),
        'status' => EmailStatus::Queued,
        'error' => null,
        ]);

        try {
            Mail::to($this->registration->email)->send(new TicketMail($this->registration));

            $simulated = MailConfiguration::isSimulated();

            $log->update([
                'status' => $simulated ? EmailStatus::Simulated : EmailStatus::Sent,
                'attempts' => $this->attempts(),
                'sent_at' => $simulated ? null : now(),
                'error' => $simulated ? MailConfiguration::simulationReason() : null,
            ]);
        } catch (Throwable $exception) {
            $log->update([
                'status' => EmailStatus::Failed,
                'attempts' => $this->attempts(),
                'error' => mb_strimwidth($exception->getMessage(), 0, 1000),
            ]);

            throw $exception;
        }
    }
}
