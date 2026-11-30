<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(string $event, ?Organisation $organisation = null, ?User $actor = null, ?Model $subject = null, array $metadata = [], ?Request $request = null): AuditLog
    {
        return AuditLog::create([
            'organisation_id' => $organisation?->id,
            'actor_id' => $actor?->id,
            'event' => $event,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
