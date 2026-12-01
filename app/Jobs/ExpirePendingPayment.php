<?php

namespace App\Jobs;

use App\Actions\ExpireDemoPayment;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ExpirePendingPayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var int */
    public $tries = 3;

    public function __construct(public Payment $payment) {}

    public function handle(ExpireDemoPayment $action): void
    {
        $action->handle($this->payment);
    }
}
