<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    /**
     * Record a management action with enough context to explain it later.
     *
     * @param  array<string, mixed>  $details
     */
    public function log(string $action, array $details = [], ?User $actor = null): AuditLog
    {
        return AuditLog::query()->create([
            'user_id' => $actor?->id ?? auth()->id(),
            'action' => $action,
            'details' => $details,
            'created_at' => now(),
        ]);
    }
}
