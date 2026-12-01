<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\EventCalendar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $rawMonth = $request->query('month');
        $rawMonth = is_string($rawMonth) && $rawMonth !== '' ? $rawMonth : now()->format('Y-m');

        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth) === 1, 404);

        $month = Carbon::createFromFormat('!Y-m', $rawMonth) ?: abort(404);
        $month = $month->startOfMonth();

        $events = Event::query()
            ->visible()
            ->with('category')
            ->whereMonth('starts_at', $month->month)
            ->whereYear('starts_at', $month->year)
            ->orderBy('starts_at')
            ->get();

        return view('public.calendar.index', [
            'month' => $month,
            'weeks' => EventCalendar::matrix($month, $events),
            'events' => $events,
        ]);
    }
}
