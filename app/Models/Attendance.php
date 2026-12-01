<?php

namespace App\Models;

use App\Enums\ScanMode;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $event_id
 * @property int $ticket_id
 * @property ScanMode $mode
 * @property Carbon $scanned_at
 */
#[Fillable(['event_id', 'ticket_id', 'scanner_access_id', 'mode'])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'mode' => ScanMode::class,
            'scanned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<ScannerAccess, $this> */
    public function scannerAccess(): BelongsTo
    {
        return $this->belongsTo(ScannerAccess::class);
    }

    /**
     * @param  Builder<Attendance>  $query
     * @return Builder<Attendance>
     */
    #[Scope]
    protected function checkIns(Builder $query): Builder
    {
        return $query->where('mode', ScanMode::CheckIn);
    }

    /**
     * @param  Builder<Attendance>  $query
     * @return Builder<Attendance>
     */
    #[Scope]
    protected function checkOuts(Builder $query): Builder
    {
        return $query->where('mode', ScanMode::CheckOut);
    }
}
