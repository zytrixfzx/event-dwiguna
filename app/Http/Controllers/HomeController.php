<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Faq;
use Illuminate\Contracts\View\View;

final class HomeController extends Controller
{
    public function index(): View
    {
        $upcomingEvents = Event::query()
            ->published()
            ->upcoming()
            ->with('category')
            ->withCount(['registrations' => fn ($query) => $query->active()])
            ->orderBy('starts_at')
            ->limit(4)
            ->get();

        $featuredEvent = $upcomingEvents->first(fn (Event $event): bool => $event->is_featured)
            ?? $upcomingEvents->first();

        return view('public.home', [
            'featuredEvent' => $featuredEvent,
            'upcomingEvents' => $upcomingEvents
                ->reject(fn (Event $event): bool => $featuredEvent !== null && $event->is($featuredEvent))
                ->values(),
            'publicFaqs' => Faq::query()
                ->active()
                ->orderBy('sort_order')
                ->limit(6)
                ->get(),
        ]);
    }
}
