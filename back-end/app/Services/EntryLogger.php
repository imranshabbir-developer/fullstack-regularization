<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class EntryLogger
{
    public static function write(
        string $event,
        string $description,
        ?User $user = null,
        ?int $applicationId = null,
        ?string $table = null,
        ?int $recordId = null,
        ?array $old = null,
        ?array $new = null,
        ?string $auditableType = null,
    ): void {
        $request = request();

        DB::table('audit_logs')->insert([
            'auditable_type' => $auditableType,
            'auditable_id'   => $recordId,
            'application_id' => $applicationId,
            'table_name'     => $table,
            'event'          => $event,
            'old_values'     => $old === null ? null : json_encode($old, JSON_UNESCAPED_UNICODE),
            'new_values'     => $new === null ? null : json_encode($new, JSON_UNESCAPED_UNICODE),
            'user_id'        => $user?->id,
            'user_name'      => $user?->name,
            'user_role'      => $user?->primaryRole()?->code,
            'ip_address'     => $request?->ip(),
            'user_agent'     => mb_substr((string) $request?->userAgent(), 0, 255),
            'url'            => mb_substr((string) $request?->fullUrl(), 0, 500),
            'method'         => $request?->method(),
            'description'    => $description,
            'created_at'     => now(),
        ]);
    }
}
