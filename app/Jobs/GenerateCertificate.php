<?php

namespace App\Jobs;

use App\Actions\IssueCertificate;
use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class GenerateCertificate implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var int */
    public $tries = 3;

    /** @var array<int, int> */
    public $backoff = [10, 60, 300];

    /** @var int */
    public $uniqueFor = 3600;

    public function __construct(public Registration $registration) {}

    public function uniqueId(): string
    {
        return 'certificate-registration-'.$this->registration->getKey();
    }

    public function handle(IssueCertificate $action): void
    {
        $action->handle($this->registration);
    }
}
