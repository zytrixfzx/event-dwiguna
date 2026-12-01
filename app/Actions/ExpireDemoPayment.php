<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class ExpireDemoPayment
{
    public function handle(Payment $payment): bool
    {
        $lock = Cache::lock('demo-payment-'.$payment->getKey(), 15);

        if (! $lock->block(5)) {
            return false;
        }

        try {
            return DB::transaction(function () use ($payment): bool {
                /** @var Payment $lockedPayment */
                $lockedPayment = Payment::query()
                    ->whereKey($payment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPayment->status !== PaymentStatus::Pending || ! $lockedPayment->isExpired()) {
                    return false;
                }

                $lockedPayment->update(['status' => PaymentStatus::Expired]);

                ActivityLogger::log('payment.expired', $lockedPayment, [
                    'code' => $lockedPayment->code,
                    'expired_at' => $lockedPayment->expires_at->toIso8601String(),
                ], 'Transaksi simulasi kedaluwarsa: '.$lockedPayment->code);

                return true;
            });
        } finally {
            $lock->release();
        }
    }
}
