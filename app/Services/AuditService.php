<?php

namespace App\Services;

class AuditService
{
    public function record(?int $actor, string $action, string $type, ?int $id, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        db_connect()->table('audit_logs')->insert([
            'actor_id' => $actor, 'action' => $action, 'target_type' => $type, 'target_id' => $id,
            'before_data' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'after_data' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'reason' => $reason, 'request_id' => bin2hex(random_bytes(16)), 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
