<?php

namespace App\Enums;

enum CertificateStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Sent = 'sent';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Diterbitkan',
            self::Sent => 'Terkirim',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
