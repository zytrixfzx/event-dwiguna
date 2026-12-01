<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case RegistrationClosed = 'registration_closed';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }

    public function isVisible(): bool
    {
        return in_array($this, [
            self::Published,
            self::RegistrationClosed,
            self::Ongoing,
            self::Completed,
        ], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Dipublikasikan',
            self::RegistrationClosed => 'Pendaftaran Ditutup',
            self::Ongoing => 'Sedang Berlangsung',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Published => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::RegistrationClosed => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Ongoing => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Completed => 'bg-stone-100 text-stone-700 ring-stone-500/20',
            self::Cancelled => 'bg-stone-100 text-stone-700 ring-stone-500/20',
            self::Draft => 'bg-stone-100 text-stone-700 ring-stone-500/20',
        };
    }
}
