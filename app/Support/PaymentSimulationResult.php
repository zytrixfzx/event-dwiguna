<?php

namespace App\Support;

use App\Enums\PaymentFailureReason;

final readonly class PaymentSimulationResult
{
    public function __construct(
        public bool $successful,
        public ?PaymentFailureReason $failureReason = null,
    ) {}
}
