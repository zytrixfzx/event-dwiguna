<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Attended = 'attended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Confirmed => 'Terkonfirmasi',
            self::Attended => 'Hadir',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Confirmed => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Attended => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Cancelled => 'bg-stone-100 text-stone-700 ring-stone-500/20',
        };
    }
}
