<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $event_id
 * @property int $registration_id
 * @property string $number
 * @property int|null $template_id
 * @property string|null $pdf_path
 * @property Carbon|null $issued_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $cancelled_at
 * @property CertificateStatus $status
 * @property-read Event $event
 * @property-read Registration $registration
 */
#[Fillable([
    'event_id', 'registration_id', 'template_id', 'number', 'pdf_path',
    'status', 'issued_at', 'sent_at', 'cancelled_at',
])]
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'issued_at' => 'datetime',
            'sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Registration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** @return BelongsTo<CertificateTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class);
    }

    public function pdfUrl(): ?string
    {
        return $this->pdf_path ? Storage::url($this->pdf_path) : null;
    }
}
