<?php

namespace App\Actions;

use App\Enums\PaymentFailureReason;
use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Support\PaymentSimulationResult;

final class DemoPaymentGateway implements PaymentGateway
{
    public function simulate(
        Payment $payment,
        PaymentMethod $method,
        bool $requestedSuccess,
        ?PaymentFailureReason $failureReason,
    ): PaymentSimulationResult {
        return new PaymentSimulationResult(
            $requestedSuccess,
            $requestedSuccess ? null : ($failureReason ?? PaymentFailureReason::SimulationError),
        );
    }
}
