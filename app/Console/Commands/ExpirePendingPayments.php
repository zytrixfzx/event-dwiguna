<?php

namespace App\Console\Commands;

use App\Actions\ExpireDemoPayment;
use App\Models\Payment;
use Illuminate\Console\Command;

final class ExpirePendingPayments extends Command
{
    /** @var string */
    protected $signature = 'payments:expire-pending';

    /** @var string */
    protected $description = 'Menandai transaksi simulasi pending yang sudah melewati batas waktu.';

    public function handle(ExpireDemoPayment $action): int
    {
        $expiredCount = 0;

        foreach (Payment::query()
            ->pending()
            ->where('expires_at', '<=', now())
            ->lazyById(100) as $payment) {
            if ($action->handle($payment)) {
                $expiredCount++;
            }
        }

        $this->info($expiredCount.' transaksi simulasi kedaluwarsa ditandai.');

        return self::SUCCESS;
    }
}
