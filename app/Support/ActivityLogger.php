<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

final class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function log(
        string $action,
        ?Model $subject = null,
        array $meta = [],
        ?string $description = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description ?? $action,
            'meta' => $meta,
            'ip' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
