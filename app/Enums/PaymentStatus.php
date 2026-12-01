<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';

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

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Paid => 'Lunas (Demo)',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Paid => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::Failed => 'bg-stone-100 text-stone-700 ring-stone-500/20',
            self::Expired => 'bg-stone-100 text-stone-700 ring-stone-500/20',
        };
    }
}
