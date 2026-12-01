<?php

namespace App\Models;

use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int|null $event_category_id
 * @property string $title
 * @property string $slug
 * @property string $description
 * @property string|null $poster_path
 * @property string $venue
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon $registration_deadline
 * @property int $capacity
 * @property bool $is_featured
 * @property bool $is_trending
 * @property bool $is_popular
 * @property bool $is_demo
 * @property bool $requires_attendance_for_certificate
 * @property string|null $address
 * @property string|null $city
 * @property array<int, array<string, mixed>>|null $custom_fields
 * @property int $registrations_count
 * @property EventStatus $status
 * @property EventPaymentMode $payment_mode
 * @property-read EventCategory|null $category
 * @property-read Collection<int, TicketType> $ticketTypes
 * @property-read Collection<int, Payment> $payments
 */
#[Fillable([
    'event_category_id', 'title', 'slug', 'description', 'poster_path', 'venue',
    'address', 'city', 'latitude', 'longitude', 'starts_at', 'ends_at',
    'registration_deadline', 'capacity', 'is_featured', 'is_trending', 'is_popular',
    'is_demo', 'requires_attendance_for_certificate', 'status', 'payment_mode', 'terms', 'custom_fields',
    'organizer', 'contact_name', 'contact_email',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'capacity' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_featured' => 'boolean',
            'is_trending' => 'boolean',
            'is_popular' => 'boolean',
            'is_demo' => 'boolean',
            'requires_attendance_for_certificate' => 'boolean',
            'status' => EventStatus::class,
            'payment_mode' => EventPaymentMode::class,
            'custom_fields' => 'array',
        ];
    }

    /** @return BelongsTo<EventCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'event_category_id');
    }

    /** @return HasMany<TicketType, $this> */
    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class)->orderBy('sort_order');
    }

    /** @return HasMany<EventSchedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(EventSchedule::class)->orderBy('sort_order');
    }

    /** @return HasMany<EventSpeaker, $this> */
    public function speakers(): HasMany
    {
        return $this->hasMany(EventSpeaker::class)->orderBy('sort_order');
    }

    /** @return HasMany<EventFaq, $this> */
    public function faqs(): HasMany
    {
        return $this->hasMany(EventFaq::class)->orderBy('sort_order');
    }

    /** @return HasMany<EventGallery, $this> */
    public function gallery(): HasMany
    {
        return $this->hasMany(EventGallery::class)->orderBy('sort_order');
    }

    /** @return HasMany<Registration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<ScannerAccess, $this> */
    public function scannerAccesses(): HasMany
    {
        return $this->hasMany(ScannerAccess::class);
    }

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** @return HasMany<Certificate, $this> */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query
            ->where('status', EventStatus::Published)
            ->when(
                ! app()->environment('local', 'testing'),
                fn (Builder $builder): Builder => $builder->where('is_demo', false),
            );
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function visible(Builder $query): Builder
    {
        return $query->whereIn('status', [
            EventStatus::Published,
            EventStatus::RegistrationClosed,
            EventStatus::Ongoing,
            EventStatus::Completed,
        ])->when(
            ! app()->environment('local', 'testing'),
            fn (Builder $builder): Builder => $builder->where('is_demo', false),
        );
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function featured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function popular(Builder $query): Builder
    {
        return $query->where('is_popular', true);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function trending(Builder $query): Builder
    {
        return $query->where('is_trending', true);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function demo(Builder $query): Builder
    {
        return $query->where('is_demo', true);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function upcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function past(Builder $query): Builder
    {
        return $query->where('ends_at', '<', now());
    }

    public function registeredCount(): int
    {
        return $this->registrations()->active()->count();
    }

    public function availableCapacity(): int
    {
        return max(0, $this->capacity - $this->registeredCount());
    }

    public function isRegistrationOpen(): bool
    {
        return (! $this->is_demo || app()->environment('local', 'testing'))
            && $this->status === EventStatus::Published
            && now()->lessThanOrEqualTo($this->registration_deadline)
            && $this->availableCapacity() > 0;
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? Storage::url($this->poster_path) : null;
    }

    public function excerpt(int $limit = 140): string
    {
        $text = str_replace('</p><p>', ' ', $this->description);
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?: '');

        return Str::limit($text, $limit);
    }
}
