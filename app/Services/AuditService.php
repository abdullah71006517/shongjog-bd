<?php
declare(strict_types=1);
namespace Shongjog\Services;
use Shongjog\Core\Database;

final class AuditService {
    public static function log(?int $actor, string $action, string $type, ?int $id, ?string $before = null, ?string $after = null, ?string $reason = null): void {
        try {
            Database::insert('audit_events', [
                'actor_id' => $actor,
                'action' => $action,
                'target_type' => $type,
                'target_id' => $id,
                'before_ref' => $before,
                'after_ref' => $after,
                'reason' => $reason,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }

    public static function notify(?int $userId, ?string $role, string $title, string $body = '', string $link = ''): void {
        try {
            Database::insert('notifications', [
                'user_id' => $userId,
                'role' => $role,
                'title' => $title,
                'body' => $body,
                'link' => $link,
                'is_read' => 0,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }
}
