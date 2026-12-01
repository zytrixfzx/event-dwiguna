<?php

namespace App\Actions;

use App\Enums\PaymentFailureReason;
use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Support\PaymentSimulationResult;

/**
 * Boundary for payment providers. The demo implementation resolves the outcome
 * locally; a real gateway adapter can replace it without touching controllers.
 */
interface PaymentGateway
{
    public function simulate(
        Payment $payment,
        PaymentMethod $method,
        bool $requestedSuccess,
        ?PaymentFailureReason $failureReason,
    ): PaymentSimulationResult;
}
