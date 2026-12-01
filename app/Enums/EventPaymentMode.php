<?php

namespace App\Enums;

enum EventPaymentMode: string
{
    case Free = 'free';
    case Paid = 'paid';

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $mode): array => ['value' => $mode->value, 'label' => $mode->label()],
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Gratis',
            self::Paid => 'Berbayar (Simulasi)',
        };
    }
}
