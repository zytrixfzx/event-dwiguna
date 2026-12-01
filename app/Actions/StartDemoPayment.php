<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Jobs\ExpirePendingPayment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\TicketType;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;

final class StartDemoPayment
{
    public function handle(
        Registration $registration,
        TicketType $ticketType,
        ?Payment $previousPayment = null,
    ): Payment {
        $amount = $previousPayment->amount ?? $ticketType->price;
        $attempt = ($previousPayment->attempt ?? 0) + 1;
        $expiresAt = now()->addMinutes((int) config('payments.demo_expiry_minutes', 30));

        $payment = Payment::query()->create([
            'registration_id' => $registration->getKey(),
            'event_id' => $registration->event_id,
            'ticket_type_id' => $ticketType->getKey(),
            'code' => CodeGenerator::paymentCode(),
            'attempt' => $attempt,
            'amount' => $amount,
            'currency' => 'IDR',
            'status' => PaymentStatus::Pending,
            'expires_at' => $expiresAt,
            'meta' => [
                'mode' => 'demo_payment',
                'simulation' => true,
                'ticket_type_name' => $ticketType->name,
            ],
        ]);

        ActivityLogger::log('payment.created', $payment, [
            'registration_id' => $registration->getKey(),
            'attempt' => $attempt,
            'amount' => $amount,
        ], 'Transaksi simulasi dibuat: '.$payment->code);

        ExpirePendingPayment::dispatch($payment)
            ->delay($expiresAt)
            ->afterCommit();

        return $payment;
    }
}
