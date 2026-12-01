<?php

namespace App\Actions;

use App\Enums\PaymentFailureReason;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Jobs\SendTicketEmail;
use App\Models\Payment;
use App\Models\Registration;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SimulateDemoPayment
{
    public function __construct(
        private readonly IssueTicket $issueTicket,
        private readonly PaymentGateway $paymentGateway,
    ) {}

    public function handle(
        Payment $payment,
        PaymentMethod $method,
        bool $success,
        ?PaymentFailureReason $failureReason = null,
    ): Payment {
        $lock = Cache::lock('demo-payment-'.$payment->getKey(), 15);

        if (! $lock->block(5)) {
            throw ValidationException::withMessages([
                'payment' => 'Simulasi pembayaran sedang diproses. Silakan coba beberapa saat lagi.',
            ]);
        }

        try {
            return DB::transaction(function () use ($payment, $method, $success, $failureReason): Payment {
                /** @var Payment $lockedPayment */
                $lockedPayment = Payment::query()
                    ->whereKey($payment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPayment->status === PaymentStatus::Paid) {
                    return $lockedPayment;
                }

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
                    ->whereKeyNot($lockedPayment->getKey())
                    ->paid()
                    ->first();

                if ($paidPayment instanceof Payment) {
                    return $paidPayment;
                }

                if ($lockedPayment->status !== PaymentStatus::Pending) {
                    return $lockedPayment;
                }

                if ($lockedPayment->isExpired()) {
                    $lockedPayment->update(['status' => PaymentStatus::Expired]);
                    ActivityLogger::log('payment.expired', $lockedPayment, [
                        'code' => $lockedPayment->code,
                    ], 'Transaksi simulasi kedaluwarsa: '.$lockedPayment->code);

                    return $lockedPayment;
                }

                $outcome = $this->paymentGateway->simulate($lockedPayment, $method, $success, $failureReason);

                if (! $outcome->successful) {
                    $lockedPayment->update([
                        'status' => PaymentStatus::Failed,
                        'method' => $method,
                        'paid_at' => null,
                        'failure_reason' => ($outcome->failureReason ?? PaymentFailureReason::SimulationError)->value,
                    ]);

                    ActivityLogger::log('payment.failed', $lockedPayment, [
                        'code' => $lockedPayment->code,
                        'method' => $method->value,
                        'reason' => $lockedPayment->failure_reason,
                    ], 'Simulasi pembayaran gagal: '.$lockedPayment->code);

                    return $lockedPayment;
                }

                $lockedPayment->update([
                    'status' => PaymentStatus::Paid,
                    'method' => $method,
                    'paid_at' => now(),
                    'failure_reason' => null,
                ]);

                Payment::query()
                    ->where('registration_id', $registration->getKey())
                    ->whereKeyNot($lockedPayment->getKey())
                    ->pending()
                    ->update([
                        'status' => PaymentStatus::Failed,
                        'failure_reason' => PaymentFailureReason::Superseded->value,
                    ]);

                $registration->update(['status' => RegistrationStatus::Confirmed]);
                $this->issueTicket->handle($registration);

                ActivityLogger::log('payment.paid', $lockedPayment, [
                    'code' => $lockedPayment->code,
                    'method' => $method->value,
                    'amount' => $lockedPayment->amount,
                ], 'Simulasi pembayaran lunas: '.$lockedPayment->code);

                ActivityLogger::log('registration.confirmed', $registration, [
                    'event_id' => $registration->event_id,
                    'code' => $registration->code,
                    'payment_code' => $lockedPayment->code,
                ], 'Pendaftaran dikonfirmasi setelah pembayaran simulasi: '.$registration->name);

                SendTicketEmail::dispatch($registration)->afterCommit();

                return $lockedPayment;
            });
        } finally {
            $lock->release();
        }
    }
}
