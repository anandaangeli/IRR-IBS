<?php

namespace App\Services;

use App\Models\IrrActivityLog;
use App\Models\IrrDocument;

class AuditLogService
{
    public static function record(string $event, string $description, ?IrrDocument $doc = null, ?array $old = null, ?array $new = null): IrrActivityLog
    {
        $user = request()->user();
        $req = app()->runningInConsole() ? null : request();

        return IrrActivityLog::create([
            'irr_document_id' => $doc?->id,
            'user_id' => $user?->id,
            'user_nik' => $user?->nik,
            'user_name' => $user?->name,
            'event_type' => $event,
            'description' => $description,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
        ]);
    }
}
