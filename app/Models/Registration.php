<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Support\RegistrationIdentity;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $event_id
 * @property string $code
 * @property string $name
 * @property string $email
 * @property int|null $ticket_type_id
 * @property string $phone
 * @property string|null $email_normalized
 * @property string|null $phone_normalized
 * @property string|null $institution
 * @property string|null $class_identity
 * @property array<string, mixed>|null $custom_fields
 * @property string|null $notes
 * @property Carbon $registered_at
 * @property Carbon|null $cancelled_at
 * @property RegistrationStatus $status
 * @property-read Event $event
 * @property-read TicketType|null $ticketType
 * @property-read Ticket|null $ticket
 * @property-read Certificate|null $certificate
 * @property-read Collection<int, Payment> $payments
 * @property-read Payment|null $latestPayment
 * @property-read Payment|null $paidPayment
 */
#[Fillable([
    'event_id', 'ticket_type_id', 'code', 'name', 'email', 'email_normalized',
    'phone', 'phone_normalized', 'institution', 'class_identity',
    'custom_fields', 'status', 'notes',
])]
#[Hidden(['custom_fields'])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Registration $registration): void {
            if ($registration->email_normalized === null) {
                $registration->email_normalized = RegistrationIdentity::normalizeEmail((string) $registration->email);
            }

            if ($registration->phone_normalized === null) {
                $registration->phone_normalized = RegistrationIdentity::normalizePhone((string) $registration->phone);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'custom_fields' => 'array',
            'registered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => RegistrationStatus::class,
        ];
    }

    /**
     * @param  Builder<Registration>  $query
     * @return Builder<Registration>
     */
    /**
     * @param  Builder<Registration>  $query
     * @return Builder<Registration>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $nested): void {
            $nested->where('status', '!=', RegistrationStatus::Cancelled)
                ->orWhereNull('status');
        });
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<TicketType, $this> */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    /** @return HasOne<Ticket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    /** @return HasOne<Certificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<Payment, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latest();
    }

    /** @return HasOne<Payment, $this> */
    public function paidPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', PaymentStatus::Paid);
    }

    /** @return HasManyThrough<Attendance, Ticket, $this> */
    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(Attendance::class, Ticket::class, 'registration_id', 'ticket_id');
    }

    public function maskedName(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $firstName = $parts[0] ?? '';

        if (count($parts) < 2) {
            return $firstName;
        }

        return $firstName.' '.mb_substr((string) $parts[1], 0, 1).'.';
    }

    public function maskedEmail(): string
    {
        [$local, $domain] = array_pad(explode('@', $this->email, 2), 2, '');

        return mb_substr($local, 0, 2).str_repeat('•', max(1, mb_strlen($local) - 2)).'@'.$domain;
    }
}
