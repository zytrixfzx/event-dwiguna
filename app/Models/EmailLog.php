<?php

namespace App\Models;

use App\Enums\EmailStatus;
use Database\Factories\EmailLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $dispatch_key
 * @property int|null $registration_id
 * @property int|null $certificate_id
 * @property string $mailable
 * @property string $recipient
 * @property string|null $subject
 * @property EmailStatus $status
 * @property int $attempts
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property-read Registration|null $registration
 * @property-read Certificate|null $certificate
 */
#[Fillable([
    'dispatch_key', 'registration_id', 'certificate_id', 'mailable', 'recipient',
    'subject', 'status', 'attempts', 'error', 'sent_at',
])]
class EmailLog extends Model
{
    /** @use HasFactory<EmailLogFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => EmailStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Registration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** @return BelongsTo<Certificate, $this> */
    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }
}
