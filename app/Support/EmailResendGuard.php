<?php

namespace App\Support;

use App\Enums\EmailStatus;
use App\Models\EmailLog;
use Illuminate\Validation\ValidationException;

final class EmailResendGuard
{
    public static function ensureAllowed(?EmailLog $latestLog): void
    {
        if ($latestLog === null || $latestLog->created_at === null) {
            return;
        }

        if ($latestLog->status !== EmailStatus::Failed
            && $latestLog->created_at->greaterThan(now()->subSeconds(60))) {
            throw ValidationException::withMessages([
                'email' => 'Email terakhir baru saja diproses. Tunggu beberapa saat sebelum mengirim ulang.',
            ]);
        }
    }
}
