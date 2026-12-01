<?php

namespace App\Support;

use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class EventCalendar
{
    /**
     * @param  Collection<int, Event>  $events
     * @return array<int, array<int, array{date: CarbonInterface, events: Collection<int, Event>, currentMonth: bool}>>
     */
    public static function matrix(CarbonInterface $month, Collection $events): array
    {
        $start = $month->copy()->startOfMonth()->startOfWeek(CarbonInterface::SUNDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY);
        $eventsByDate = $events->groupBy(
            fn ($event): string => $event->starts_at->toDateString(),
        );

        $weeks = [];
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo($end)) {
            $week = [];

            for ($day = 0; $day < 7; $day++) {
                $date = $cursor->copy();
                $week[] = [
                    'date' => $date,
                    'events' => $eventsByDate->get($date->toDateString(), collect()),
                    'currentMonth' => $date->month === $month->month,
                ];

                $cursor = $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return $weeks;
    }
}
