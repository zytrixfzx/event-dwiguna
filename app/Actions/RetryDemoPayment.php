<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\TicketType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RetryDemoPayment
{
    public function __construct(private readonly StartDemoPayment $startDemoPayment) {}

    public function handle(Payment $payment): Payment
    {
        $lock = Cache::lock('demo-payment-retry-'.$payment->getKey(), 15);

        if (! $lock->block(5)) {
            throw ValidationException::withMessages([
                'payment' => 'Perbaharui simulasi sedang diproses. Silakan coba beberapa saat lagi.',
            ]);
        }

        try {
            return DB::transaction(function () use ($payment): Payment {
                /** @var Payment $lockedPayment */
                $lockedPayment = Payment::query()
                    ->whereKey($payment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var Registration $registration */
                $registration = Registration::query()
                    ->whereKey($lockedPayment->registration_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($registration->status === RegistrationStatus::Cancelled || $registration->cancelled_at !== null) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pendaftaran peserta sudah dibatalkan.',
                    ]);
                }

                $paidPayment = Payment::query()
                    ->where('registration_id', $registration->getKey())
                    ->paid()
                    ->first();

                if ($paidPayment instanceof Payment) {
                    return $paidPayment;
                }

                if (! in_array($lockedPayment->status, [PaymentStatus::Failed, PaymentStatus::Expired], true)) {
                    return $lockedPayment;
                }

                /** @var TicketType $ticketType */
                $ticketType = TicketType::query()
                    ->whereKey($lockedPayment->ticket_type_id)
                    ->firstOrFail();

                return $this->startDemoPayment->handle($registration, $ticketType, $lockedPayment);
            });
        } finally {
            $lock->release();
        }
    }
}
