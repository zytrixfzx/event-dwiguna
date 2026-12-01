<?php

namespace App\Models;

use App\Enums\PaymentFailureReason;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $registration_id
 * @property int $event_id
 * @property int|null $ticket_type_id
 * @property string $code
 * @property int $attempt
 * @property string $amount
 * @property string $currency
 * @property PaymentMethod|null $method
 * @property PaymentStatus $status
 * @property Carbon $expires_at
 * @property Carbon|null $paid_at
 * @property string|null $failure_reason
 * @property array<string, mixed>|null $meta
 * @property-read Registration $registration
 * @property-read Event $event
 * @property-read TicketType|null $ticketType
 */
#[Fillable([
    'registration_id', 'event_id', 'ticket_type_id', 'code', 'attempt', 'amount',
    'currency', 'method', 'status', 'expires_at', 'paid_at', 'failure_reason', 'meta',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'attempt' => 'integer',
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<Registration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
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

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Pending);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function paid(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Paid);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function failed(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Failed);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function expired(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Expired);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->lessThanOrEqualTo(now());
    }

    public function amountLabel(): string
    {
        return 'Rp'.number_format((float) $this->amount, 0, ',', '.');
    }

    public function failureReasonLabel(): ?string
    {
        if ($this->failure_reason === null) {
            return null;
        }

        return PaymentFailureReason::tryFrom($this->failure_reason)?->label() ?? $this->failure_reason;
    }
}
