<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Active = 'active';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::CheckedIn => 'Sudah Check-in',
            self::CheckedOut => 'Sudah Check-out',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::CheckedIn => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::CheckedOut => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Cancelled => 'bg-stone-100 text-stone-700 ring-stone-500/20',
        };
    }
}
