<?php

namespace App\Models;

use Database\Factories\EventScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $event_id
 * @property string|null $day
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property string $title
 * @property string|null $description
 * @property int $sort_order
 */
#[Fillable(['event_id', 'day', 'starts_at', 'ends_at', 'title', 'description', 'sort_order'])]
class EventSchedule extends Model
{
    /** @use HasFactory<EventScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime:H:i',
            'ends_at' => 'datetime:H:i',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
