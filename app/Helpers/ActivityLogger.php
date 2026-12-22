<?php

namespace App\Helpers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    public static function log(
        string $module,
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): ?ActivityLog {
        $resolvedUserId = $userId ?? Auth::id();
        if ($resolvedUserId !== null && !User::whereKey($resolvedUserId)->exists()) {
            $resolvedUserId = null;
        }

        try {
            return ActivityLog::create([
                'user_id'     => $resolvedUserId,
                'module'      => $module,
                'action'      => strtoupper($action),
                'description' => $description,
                'old_values'  => $oldValues,
                'new_values'  => $newValues,
                'ip_address'  => Request::ip(),
                'user_agent'  => Request::userAgent(),
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ActivityLogger skipped due to error: ' . $e->getMessage());
            return null;
        }
    }
}
