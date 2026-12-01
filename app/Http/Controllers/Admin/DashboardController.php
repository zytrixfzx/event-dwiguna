<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ScannerAccess;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

final class DashboardController extends Controller
{
    public function index(): View
    {
        $registrationTrend = Registration::query()
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(6))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date');

        return view('admin.dashboard', [
            'stats' => [
                'totalEvents' => Event::count(),
                'publishedEvents' => Event::query()->published()->count(),
                'upcomingEvents' => Event::query()->upcoming()->visible()->whereIn('status', [
                    EventStatus::Published,
                    EventStatus::RegistrationClosed,
                ])->count(),
                'ongoingEvents' => Event::where('status', EventStatus::Ongoing)->count(),
                'totalParticipants' => Registration::query()
                    ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Attended])
                    ->count(),
                'totalTicketsSold' => Ticket::query()->where('status', '!=', TicketStatus::Cancelled)->count(),
                'checkIns' => Attendance::query()->checkIns()->count(),
                'activeScannerAccesses' => ScannerAccess::query()
                    ->whereNull('revoked_at')
                    ->where(fn ($query) => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now()))
                    ->count(),
            ],
            'registrationTrend' => $registrationTrend,
            'recentActivities' => ActivityLog::query()
                ->with('user')
                ->latest()
                ->limit(8)
                ->get(),
            'upcomingEvents' => Event::query()
                ->upcoming()
                ->visible()
                ->with('category')
                ->withCount('registrations')
                ->orderBy('starts_at')
                ->limit(5)
                ->get(),
            'recentEvents' => Event::query()
                ->with('category')
                ->latest()
                ->limit(5)
                ->get(),
            'recentRegistrations' => Registration::query()
                ->with(['event', 'ticket'])
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }
}
