<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, array|string|null $details = null, ?int $adminId = null): void
    {
        try {
            DB::insert('admin_activity_logs', [
                'admin_id' => $adminId ?? Auth::id(),
                'action' => mb_substr($action, 0, 100),
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $details,
                'ip_hash' => PHP_SAPI === 'cli' ? 'cli' : Request::ipHash(),
                'created_at' => now_utc(),
            ]);
        } catch (\Throwable $e) {
            error_log('Audit failure: ' . $e->getMessage());
        }
    }

    /** Store a full snapshot of a record before it changes. */
    public static function revision(string $entityType, int $entityId, array $data): void
    {
        DB::insert('content_revisions', [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'admin_id' => Auth::id(),
            'created_at' => now_utc(),
        ]);
    }
}
