<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $registration_id
 * @property int $event_id
 * @property string $token_hash
 * @property string|null $token
 * @property Carbon|null $issued_at
 * @property Carbon|null $cancelled_at
 * @property TicketStatus $status
 * @property-read Registration $registration
 * @property-read Event $event
 */
#[Fillable(['registration_id', 'event_id', 'token_hash', 'token', 'status', 'issued_at'])]
#[Hidden(['token', 'token_hash'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => TicketStatus::class,
        ];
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

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceFor(string $mode): ?Attendance
    {
        return $this->attendances->firstWhere('mode', $mode);
    }

    public function checkedInAt(): ?Carbon
    {
        return $this->attendanceFor('check_in')?->scanned_at;
    }

    public function checkedOutAt(): ?Carbon
    {
        return $this->attendanceFor('check_out')?->scanned_at;
    }
}
