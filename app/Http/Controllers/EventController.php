<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class EventController extends Controller
{
    private const OPEN_CAPACITY_SQL = '(SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id AND (registrations.status != ? OR registrations.status IS NULL)) < capacity';

    private const FULL_CAPACITY_SQL = '(SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id AND (registrations.status != ? OR registrations.status IS NULL)) >= capacity';

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $city = trim((string) $request->query('city', ''));
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $status = (string) $request->query('status', '');
        $tag = (string) $request->query('tag', '');
        $sort = (string) $request->query('sort', 'oldest');

        $tag = in_array($tag, ['featured', 'trending', 'popular'], true) ? $tag : '';
        $sort = in_array($sort, ['oldest', 'latest', 'popular', 'title'], true) ? $sort : 'oldest';

        $hasFilters = $query !== '' || $category !== '' || $city !== '' || $dateFrom !== ''
            || $dateTo !== '' || $status !== '' || $tag !== '' || $sort !== 'oldest';

        $featuredEvent = $hasFilters
            ? null
            : Event::query()->published()->featured()->with('category')->first();

        $events = Event::query()
            ->visible()
            ->with('category')
            ->withCount(['registrations' => fn ($builder) => $builder->active()])
            ->when($featuredEvent !== null, fn ($builder) => $builder->whereKeyNot($featuredEvent->getKey()))
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($nested) use ($query): void {
                    $nested->where('title', 'like', '%'.$query.'%')
                        ->orWhere('description', 'like', '%'.$query.'%')
                        ->orWhere('venue', 'like', '%'.$query.'%')
                        ->orWhere('city', 'like', '%'.$query.'%');
                });
            })
            ->when($category !== '', fn ($builder) => $builder->whereHas('category', fn ($nested) => $nested->where('slug', $category)))
            ->when($city !== '', fn ($builder) => $builder->where('city', 'like', '%'.$city.'%'))
            ->when($dateFrom !== '', fn ($builder) => $builder->whereDate('starts_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($builder) => $builder->whereDate('starts_at', '<=', $dateTo))
            ->when($status === 'open', fn ($builder) => $builder
                ->where('status', EventStatus::Published)
                ->where('registration_deadline', '>=', now())
                ->whereRaw(self::OPEN_CAPACITY_SQL, [RegistrationStatus::Cancelled->value]))
            ->when($status === 'closed', fn ($builder) => $builder
                ->where(function ($nested): void {
                    $nested->where('status', '!=', EventStatus::Published)
                        ->orWhere('registration_deadline', '<', now())
                        ->orWhereRaw(self::FULL_CAPACITY_SQL, [RegistrationStatus::Cancelled->value]);
                }))
            ->when($tag === 'featured', fn ($builder) => $builder->featured())
            ->when($tag === 'trending', fn ($builder) => $builder->trending())
            ->when($tag === 'popular', fn ($builder) => $builder->popular())
            ->when($sort === 'oldest', fn ($builder) => $builder->orderBy('starts_at'))
            ->when($sort === 'latest', fn ($builder) => $builder->orderByDesc('starts_at'))
            ->when($sort === 'popular', fn ($builder) => $builder->orderByDesc('registrations_count'))
            ->when($sort === 'title', fn ($builder) => $builder->orderBy('title'))
            ->paginate(9)
            ->withQueryString();

        return view('public.events.index', [
            'events' => $events,
            'publicCategories' => EventCategory::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'filters' => [
                'q' => $query,
                'category' => $category,
                'city' => $city,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'status' => $status,
                'tag' => $tag,
                'sort' => $sort,
            ],
            'featuredEvent' => $featuredEvent,
        ]);
    }

    public function show(Event $event): View
    {
        abort_unless(
            $event->status->isVisible()
                && (! $event->is_demo || app()->environment('local', 'testing')),
            404,
            'Event tidak ditemukan.',
        );

        $event->load([
            'category',
            'schedules',
            'speakers',
            'faqs',
            'gallery',
        ]);

        $registeredCount = $event->registeredCount();

        return view('public.events.show', [
            'event' => $event,
            'confirmedCount' => $registeredCount,
            'availableTickets' => $event->availableCapacity(),
            'relatedEvents' => Event::query()
                ->visible()
                ->whereKeyNot($event->getKey())
                ->with('category')
                ->when($event->event_category_id, fn ($builder) => $builder->where('event_category_id', $event->event_category_id))
                ->orderBy('starts_at')
                ->limit(3)
                ->get(),
            'mapUrl' => 'https://www.google.com/maps?q='.urlencode($event->address ?: $event->venue).'&output=embed',
        ]);
    }
}
