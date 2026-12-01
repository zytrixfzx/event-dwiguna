<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScanMode;
use App\Models\Attendance;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $eventId = (int) $request->query('event_id', 0);
        $mode = (string) $request->query('mode', '');

        return view('admin.attendances.index', [
            'attendances' => Attendance::query()
                ->with(['event', 'ticket.registration'])
                ->when($eventId > 0, fn ($builder) => $builder->where('event_id', $eventId))
                ->when($mode !== '', fn ($builder) => $builder->where('mode', $mode))
                ->latest('scanned_at')
                ->paginate(25)
                ->withQueryString(),
            'events' => Event::query()->orderBy('starts_at', 'desc')->get(['id', 'title']),
            'modes' => ScanMode::cases(),
            'filters' => ['event_id' => $eventId, 'mode' => $mode],
        ]);
    }
}
