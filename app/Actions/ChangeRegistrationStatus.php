<?php

namespace App\Actions;

use App\Enums\CertificateStatus;
use App\Enums\EventPaymentMode;
use App\Enums\PaymentFailureReason;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\Certificate;
use App\Models\Registration;
use App\Models\Ticket;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChangeRegistrationStatus
{
    public function handle(Registration $registration, RegistrationStatus $status, ?string $notes = null): Registration
    {
        if ($status === RegistrationStatus::Cancelled) {
            return $this->cancel($registration, $notes);
        }

        if ($registration->status === RegistrationStatus::Cancelled || $registration->cancelled_at !== null) {
            throw ValidationException::withMessages([
                'status' => 'Pendaftaran yang dibatalkan tidak dapat diaktifkan kembali. Silakan daftar ulang.',
            ]);
        }

        return DB::transaction(function () use ($registration, $status, $notes): Registration {
            $lockedRegistration = Registration::query()
                ->whereKey($registration->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $isPaidEvent = $lockedRegistration->event()
                ->where('payment_mode', EventPaymentMode::Paid->value)
                ->exists();
            $hasPaidPayment = $lockedRegistration->payments()->paid()->exists();

            if ($isPaidEvent && (
                (in_array($status, [RegistrationStatus::Confirmed, RegistrationStatus::Attended], true) && ! $hasPaidPayment)
                || ($status === RegistrationStatus::Pending && $hasPaidPayment)
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Status pendaftaran event berbayar harus sesuai dengan hasil simulasi pembayarannya.',
                ]);
            }

            $lockedRegistration->forceFill([
                'status' => $status,
                'notes' => $notes,
                'cancelled_at' => null,
            ])->save();

            ActivityLogger::log('registration.updated', $lockedRegistration, [
                'status' => $status->value,
            ], 'Pendaftaran diperbarui: '.$lockedRegistration->code);

            return $lockedRegistration->refresh();
        });
    }

    public function cancel(Registration $registration, ?string $notes = null): Registration
    {
        return DB::transaction(function () use ($registration, $notes): Registration {
            $lockedRegistration = Registration::query()
                ->whereKey($registration->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRegistration->forceFill([
                'status' => RegistrationStatus::Cancelled,
                'notes' => $notes,
                'cancelled_at' => $lockedRegistration->cancelled_at ?? now(),
                'email_normalized' => $this->cancelledIdentity(
                    (string) $lockedRegistration->email_normalized,
                    $lockedRegistration->getKey(),
                ),
                'phone_normalized' => $this->cancelledIdentity(
                    (string) $lockedRegistration->phone_normalized,
                    $lockedRegistration->getKey(),
                ),
            ])->save();

            $lockedRegistration->payments()->pending()->update([
                'status' => PaymentStatus::Failed->value,
                'failure_reason' => PaymentFailureReason::CancelledByAdmin->value,
            ]);

            $this->cancelTicket($lockedRegistration);
            $this->cancelCertificate($lockedRegistration);

            ActivityLogger::log('registration.cancelled', $lockedRegistration, [
                'event_id' => $lockedRegistration->event_id,
                'code' => $lockedRegistration->code,
                'status' => RegistrationStatus::Cancelled->value,
            ], 'Pendaftaran dibatalkan: '.$lockedRegistration->code);

            return $lockedRegistration->refresh();
        });
    }

    public function markCertificateCancelled(Certificate $certificate): Certificate
    {
        return DB::transaction(fn (): Certificate => $this->markCertificateCancelledLocked($certificate));
    }

    private function cancelTicket(Registration $registration): void
    {
        /** @var Ticket|null $ticket */
        $ticket = Ticket::query()
            ->where('registration_id', $registration->getKey())
            ->lockForUpdate()
            ->first();

        if ($ticket === null || $ticket->status === TicketStatus::Cancelled) {
            return;
        }

        $ticket->forceFill([
            'status' => TicketStatus::Cancelled,
            'cancelled_at' => $ticket->cancelled_at ?? now(),
        ])->save();

        ActivityLogger::log('ticket.cancelled', $ticket, [
            'registration_id' => $registration->getKey(),
        ], 'Tiket dibatalkan: #'.$ticket->getKey());
    }

    private function cancelCertificate(Registration $registration): void
    {
        /** @var Certificate|null $certificate */
        $certificate = Certificate::query()
            ->where('registration_id', $registration->getKey())
            ->first();

        if ($certificate !== null) {
            $this->markCertificateCancelledLocked($certificate);
        }
    }

    private function markCertificateCancelledLocked(Certificate $certificate): Certificate
    {
        /** @var Certificate $lockedCertificate */
        $lockedCertificate = Certificate::query()
            ->whereKey($certificate->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedCertificate->status === CertificateStatus::Cancelled && $lockedCertificate->cancelled_at !== null) {
            return $lockedCertificate;
        }

        $lockedCertificate->update([
            'status' => CertificateStatus::Cancelled,
            'cancelled_at' => $lockedCertificate->cancelled_at ?? now(),
        ]);

        ActivityLogger::log('certificate.cancelled', $lockedCertificate, [
            'registration_id' => $lockedCertificate->registration_id,
            'number' => $lockedCertificate->number,
        ], 'Sertifikat dibatalkan: '.$lockedCertificate->number);

        return $lockedCertificate->refresh();
    }

    /**
     * Keep the original identity searchable while freeing the unique index for re-registration.
     */
    private function cancelledIdentity(string $value, int $registrationId): string
    {
        $marker = '##cancelled-'.$registrationId;

        return str_ends_with($value, $marker) ? $value : $value.$marker;
    }
}
