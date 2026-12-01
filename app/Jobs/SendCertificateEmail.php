<?php

namespace App\Jobs;

use App\Enums\CertificateStatus;
use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\EmailLog;
use App\Support\EmailSubject;
use App\Support\MailConfiguration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class SendCertificateEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var int */
    public $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public string $dispatchKey;

    public function __construct(public Certificate $certificate, ?string $dispatchKey = null)
    {
        $this->dispatchKey = $dispatchKey ?? Str::uuid()->toString();
    }

    public function handle(): void
    {
        $this->certificate->loadMissing('event');
        $registration = $this->certificate->registration()->firstOrFail();
        $this->certificate->setRelation('registration', $registration);

        $log = EmailLog::query()->firstOrCreate(
            ['dispatch_key' => $this->dispatchKey],
            [
                'certificate_id' => $this->certificate->getKey(),
                'mailable' => CertificateMail::class,
                'recipient' => $this->certificate->registration->email,
                'subject' => EmailSubject::certificate($this->certificate->event),
                'status' => EmailStatus::Queued,
            ],
        );

        $log->update([
            'recipient' => $registration->email,
            'subject' => EmailSubject::certificate($this->certificate->event),
            'status' => EmailStatus::Queued,
            'error' => null,
        ]);

        if ($this->certificate->status === CertificateStatus::Cancelled
            || $this->certificate->cancelled_at !== null
            || $registration->status === RegistrationStatus::Cancelled
            || $registration->cancelled_at !== null) {
            $log->update([
                'status' => EmailStatus::Failed,
                'attempts' => $this->attempts(),
                'error' => 'Sertifikat atau pendaftaran sudah dibatalkan. Email tidak dikirim.',
            ]);

            return;
        }

        if (! $this->certificate->pdf_path || ! Storage::exists($this->certificate->pdf_path)) {
            $exception = new RuntimeException('PDF sertifikat tidak ditemukan. Email tidak dikirim agar penerima tidak menerima pesan tanpa lampiran.');

            $log->update([
                'status' => EmailStatus::Failed,
                'attempts' => $this->attempts(),
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        try {
            Mail::to($this->certificate->registration->email)
                ->send(new CertificateMail($this->certificate));

            $simulated = MailConfiguration::isSimulated();

            if (! $simulated) {
                $this->certificate->update([
                    'status' => CertificateStatus::Sent,
                    'sent_at' => now(),
                ]);
            }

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
