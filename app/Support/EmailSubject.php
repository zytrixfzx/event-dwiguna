<?php

namespace App\Support;

use App\Models\Event;

final class EmailSubject
{
    public static function ticket(Event $event): string
    {
        return 'Tiket digital Anda: '.$event->title;
    }

    public static function certificate(Event $event): string
    {
        return 'Sertifikat kehadiran Anda: '.$event->title;
    }
}
