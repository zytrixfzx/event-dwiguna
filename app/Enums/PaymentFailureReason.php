<?php

namespace App\Enums;

enum PaymentFailureReason: string
{
    case Rejected = 'rejected';
    case CancelledByParticipant = 'cancelled_by_participant';
    case CancelledByAdmin = 'cancelled_by_admin';
    case SimulationError = 'simulation_error';
    case Superseded = 'superseded';

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $reason): array => ['value' => $reason->value, 'label' => $reason->label()],
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::Rejected => 'Simulasi ditolak oleh metode demo',
            self::CancelledByParticipant => 'Peserta membatalkan simulasi',
            self::CancelledByAdmin => 'Transaksi dibatalkan oleh administrator',
            self::SimulationError => 'Simulasi mengalami kendala',
            self::Superseded => 'Digantikan oleh percobaan simulasi berikutnya',
        };
    }
}
