<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteUnreferencedFile;
use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\EventCategory;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class EventController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $categoryId = (int) $request->query('category_id', 0);

        return view('admin.events.index', [
            'events' => Event::query()
                ->with('category')
                ->withCount('registrations')
                ->when($query !== '', fn ($builder) => $builder->where('title', 'like', '%'.$query.'%'))
                ->when($status !== '', fn ($builder) => $builder->where('status', $status))
                ->when($categoryId > 0, fn ($builder) => $builder->where('event_category_id', $categoryId))
                ->latest('starts_at')
                ->paginate(15)
                ->withQueryString(),
            'categories' => EventCategory::query()->orderBy('name')->get(),
            'statuses' => EventStatus::options(),
            'filters' => ['q' => $query, 'status' => $status, 'category_id' => $categoryId],
        ]);
    }

    public function create(): View
    {
        return view('admin.events.form', [
            'event' => (new Event([
                'status' => EventStatus::Draft,
                'payment_mode' => EventPaymentMode::Free,
                'capacity' => 100,
                'starts_at' => now()->addWeek(),
                'ends_at' => now()->addWeek()->addHours(3),
                'registration_deadline' => now()->addDays(5),
            ]))->setRelation('schedules', collect())
                ->setRelation('speakers', collect())
                ->setRelation('faqs', collect())
                ->setRelation('gallery', collect())
                ->setRelation('ticketTypes', collect()),
            'categories' => EventCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => EventStatus::options(),
        ]);
    }

    public function store(SaveEventRequest $request, DeleteUnreferencedFile $deleteUnreferencedFile): RedirectResponse
    {
        $data = $this->dataFromRequest($request);

        $posterPath = null;

        if ($request->hasFile('poster')) {
            $storedPath = $request->file('poster')->store('events', 'public');

            if (! is_string($storedPath)) {
                throw new RuntimeException('Gagal menyimpan poster event.');
            }

            $posterPath = $storedPath;
            $data['poster_path'] = $storedPath;
        }

        try {
            $event = DB::transaction(function () use ($data, $request, $deleteUnreferencedFile): Event {
                $event = Event::query()->create($data);
                $this->syncNested($event, $request->validated(), $deleteUnreferencedFile);

                return $event;
            });
        } catch (Throwable $exception) {
            if ($posterPath !== null) {
                Storage::disk('public')->delete($posterPath);
            }

            throw $exception;
        }

        ActivityLogger::log('event.created', $event, ['status' => $event->status->value], 'Event dibuat: '.$event->title);

        return redirect()->route('admin.events.edit', $event)->with('success', 'Event berhasil dibuat.');
    }

    public function show(Event $event): View
    {
        return view('admin.events.show', [
            'event' => $event->load([
                'category',
                'schedules',
                'speakers',
                'faqs',
                'gallery',
                'ticketTypes',
            ])->loadCount([
                'registrations',
                'tickets',
                'attendances as check_ins_count' => fn ($query) => $query->checkIns(),
            ]),
        ]);
    }

    public function edit(Event $event): View
    {
        return view('admin.events.form', [
            'event' => $event->load(['schedules', 'speakers', 'faqs', 'gallery', 'ticketTypes']),
            'categories' => EventCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => EventStatus::options(),
        ]);
    }

    public function update(
        SaveEventRequest $request,
        Event $event,
        DeleteUnreferencedFile $deleteUnreferencedFile,
    ): RedirectResponse {
        $data = $this->dataFromRequest($request);

        $oldPosterPath = $event->poster_path;
        $newPosterPath = null;

        if ($request->hasFile('poster')) {
            $storedPath = $request->file('poster')->store('events', 'public');

            if (! is_string($storedPath)) {
                throw new RuntimeException('Gagal menyimpan poster event.');
            }

            $newPosterPath = $storedPath;
            $data['poster_path'] = $storedPath;
        }

        try {
            DB::transaction(function () use ($data, $request, $event, $oldPosterPath, $deleteUnreferencedFile): void {
                if ($oldPosterPath !== null && $oldPosterPath !== ($data['poster_path'] ?? null)) {
                    DB::afterCommit(fn () => $deleteUnreferencedFile->handle($oldPosterPath));
                }

                $event->update($data);
                $this->syncNested($event, $request->validated(), $deleteUnreferencedFile);
            });
        } catch (Throwable $exception) {
            if ($newPosterPath !== null) {
                Storage::disk('public')->delete($newPosterPath);
            }

            throw $exception;
        }

        ActivityLogger::log('event.updated', $event, ['status' => $event->status->value], 'Event diperbarui: '.$event->title);

        return redirect()->route('admin.events.edit', $event)->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(Event $event, DeleteUnreferencedFile $deleteUnreferencedFile): RedirectResponse
    {
        if ($event->registrations()->exists() || $event->payments()->exists()) {
            return back()->with(
                'error',
                'Event dengan riwayat pendaftaran atau transaksi tidak dapat dihapus. Jadikan draft agar data tetap tersimpan.',
            );
        }

        $title = $event->title;
        $filePaths = $this->eventFilePaths($event);

        DB::transaction(function () use ($event, $title, $filePaths, $deleteUnreferencedFile): void {
            ActivityLogger::log('event.deleted', $event, [], 'Event dihapus: '.$title);
            $event->delete();
            DB::afterCommit(fn () => $deleteUnreferencedFile->handleMany($filePaths));
        });

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus.');
    }

    public function publish(Event $event): RedirectResponse
    {
        $event->update(['status' => EventStatus::Published]);
        ActivityLogger::log('event.published', $event, [], 'Event dipublikasikan: '.$event->title);

        $message = $event->is_demo
            ? (app()->environment('local', 'testing')
                ? 'Event demo dipublikasikan dengan label Contoh demo.'
                : 'Status diperbarui, tetapi event demo tetap disembunyikan dari website publik.')
            : 'Event berhasil dipublikasikan.';

        return back()->with('success', $message);
    }

    public function unpublish(Event $event): RedirectResponse
    {
        $event->update(['status' => EventStatus::Draft]);
        ActivityLogger::log('event.unpublished', $event, [], 'Event dijadikan draft: '.$event->title);

        return back()->with('success', 'Event berhasil dijadikan draft.');
    }

    /**
     * @return array<int, string>
     */
    private function eventFilePaths(Event $event): array
    {
        $event->loadMissing(['speakers', 'gallery', 'certificates']);

        return collect([$event->poster_path])
            ->merge($event->speakers->pluck('photo_path'))
            ->merge($event->gallery->pluck('path'))
            ->merge($event->certificates->pluck('pdf_path'))
            ->filter(fn ($path): bool => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataFromRequest(SaveEventRequest $request): array
    {
        $data = $request->safe()->except(['poster', 'schedules', 'speakers', 'faqs', 'ticket_types']);

        foreach ([
            'is_featured',
            'is_trending',
            'is_popular',
            'is_demo',
            'requires_attendance_for_certificate',
        ] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        $data['payment_mode'] = EventPaymentMode::Free->value;
        $data['is_demo'] = false;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncNested(Event $event, array $validated, DeleteUnreferencedFile $deleteUnreferencedFile): void
    {
        foreach (['schedules', 'speakers', 'faqs'] as $relation) {
            if (! array_key_exists($relation, $validated)) {
                continue;
            }

            $removedPaths = $relation === 'speakers'
                ? $event->speakers()->pluck('photo_path')->filter(fn ($path): bool => is_string($path) && $path !== '')->all()
                : [];

            $event->{$relation}()->delete();

            if ($removedPaths !== []) {
                DB::afterCommit(fn () => $deleteUnreferencedFile->handleMany($removedPaths));
            }

            foreach ($validated[$relation] as $index => $item) {
                $item['sort_order'] = $index + 1;
                $event->{$relation}()->create($item);
            }
        }

    }
}
