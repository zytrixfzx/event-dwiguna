<?php

namespace App\Actions;

use App\Enums\CertificateStatus;
use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScanMode;
use App\Jobs\GenerateCertificate;
use App\Jobs\SendCertificateEmail;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EmailLog;
use App\Models\Registration;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class IssueCertificate
{
    public static function dispatchOrQueue(Registration $registration): void
    {
        GenerateCertificate::dispatch($registration)->afterCommit();
    }

    public static function eligibilityError(Registration $registration): ?string
    {
        if ($registration->status === RegistrationStatus::Cancelled || $registration->cancelled_at !== null) {
            return 'Pendaftaran peserta sudah dibatalkan.';
        }

        if (! $registration->attendances()->where('mode', ScanMode::CheckIn)->exists()
            || ! $registration->attendances()->where('mode', ScanMode::CheckOut)->exists()) {
            return 'Sertifikat hanya diterbitkan setelah peserta melakukan check-in dan check-out.';
        }

        return null;
    }

    public function handle(Registration $registration): Certificate
    {
        $error = self::eligibilityError($registration);

        if ($error !== null) {
            throw new RuntimeException($error);
        }

        return DB::transaction(function () use ($registration): Certificate {
            $event = $registration->event;

            /** @var CertificateTemplate|null $template */
            $template = CertificateTemplate::query()->where('is_active', true)->first();

            if ($template === null) {
                throw new RuntimeException('Template sertifikat aktif belum tersedia. Sertifikat tidak diterbitkan.');
            }

            /** @var Certificate $certificate */
            $certificate = Certificate::query()->firstOrCreate(
                ['registration_id' => $registration->getKey()],
                [
                    'event_id' => $event->getKey(),
                    'template_id' => $template->getKey(),
                    'number' => CodeGenerator::certificateNumber($event, $registration->getKey()),
                    'status' => CertificateStatus::Draft,
                ],
            );

            if ($certificate->event_id !== $event->getKey()) {
                throw new RuntimeException('Sertifikat ini terikat pada event lain.');
            }

            if ($certificate->status === CertificateStatus::Cancelled) {
                $certificate->update([
                    'status' => CertificateStatus::Draft,
                    'cancelled_at' => null,
                ]);
            }

            $hasPdf = $certificate->pdf_path !== null && Storage::exists($certificate->pdf_path);

            if (in_array($certificate->status, [CertificateStatus::Issued, CertificateStatus::Sent], true) && $hasPdf) {
                $this->dispatchEmailIfNeeded($certificate);

                return $certificate;
            }

            $content = strtr((string) $template->content, [
                '{{ participant_name }}' => e($registration->name),
                '{{ event_title }}' => e($event->title),
                '{{ event_date }}' => e($event->starts_at->translatedFormat('d F Y')),
                '{{ event_venue }}' => e($event->venue),
                '{{ certificate_number }}' => e($certificate->number),
            ]);

            $pdf = Pdf::loadView('pdf.certificate', [
                'content' => $content,
                'certificate' => $certificate,
                'event' => $event,
                'participantName' => $registration->name,
            ])->setPaper('a4', 'landscape')->output();

            $path = 'certificates/'.$event->starts_at->format('Y').'/'.$certificate->number.'.pdf';

            if (! Storage::put($path, $pdf)) {
                throw new RuntimeException('PDF sertifikat gagal disimpan.');
            }

            $certificate->update([
                'pdf_path' => $path,
                'status' => CertificateStatus::Issued,
                'issued_at' => now(),
                'cancelled_at' => null,
            ]);

            ActivityLogger::log('certificate.issued', $certificate, [
                'event_id' => $event->getKey(),
                'number' => $certificate->number,
            ], 'Sertifikat diterbitkan: '.$certificate->number);

            $this->dispatchEmailIfNeeded($certificate);

            return $certificate->refresh();
        });
    }

    private function dispatchEmailIfNeeded(Certificate $certificate): void
    {
        /** @var EmailLog|null $latestLog */
        $latestLog = EmailLog::query()
            ->where('certificate_id', $certificate->getKey())
            ->where('mailable', CertificateMail::class)
            ->latest()
            ->first();

        if ($latestLog !== null && $latestLog->status !== EmailStatus::Failed) {
            return;
        }

        SendCertificateEmail::dispatch($certificate)->afterCommit();
    }
}
