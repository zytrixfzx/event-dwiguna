<?php

namespace App\Enums;

enum EmailStatus: string
{
    case Queued = 'queued';
    case Simulated = 'simulated';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antrian',
            self::Simulated => 'Simulasi',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
        };
    }
}
