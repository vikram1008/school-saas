<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ActivityLogger
{
    /**
     * Record an audit activity log entry.
     */
    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = []
    ): ?ActivityLog {
        try {
            $user = Auth::guard('tenant')->user();

            return ActivityLog::create([
                'user_id' => $user?->id,
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id' => $subject?->getKey(),
                'properties' => ! empty($properties) ? $properties : null,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning("ActivityLogger failed to record log [{$action}]: ".$e->getMessage());

            return null;
        }
    }
}
