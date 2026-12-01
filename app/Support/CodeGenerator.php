<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Support\Str;

final class CodeGenerator
{
    public static function registrationCode(): string
    {
        return 'DWG-'.now()->format('Y').'-'.Str::upper(Str::random(8));
    }

    public static function paymentCode(): string
    {
        return 'DWGPAY-'.now()->format('Y').'-'.Str::upper(Str::random(12));
    }

    public static function token(): string
    {
        return Str::random(64);
    }

    public static function tokenHash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function certificateNumber(Event $event, int $sequence): string
    {
        $year = ($event->starts_at ?? now())->format('Y');

        return 'DWG-CERT-'.$year.'-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
