<?php
// বাংলা মন্তব্য: কোন কোন টেবিল বা কালেকশন আছে তার তালিকা। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Core;

/**
 * Collection and unique index definitions for the JSON store.
 * database/collections.json mirrors this file for review outside PHP.
 * Unique indexes marked sparse allow many documents with a null value,
 * which matches optional keys such as client_uuid and idempotency_key.
 */
final class Collections {
    // বাংলা: definitions এর কাজ এখানে হয়।
    public static function definitions(): array {
        return [
            'organizations' => ['indexes' => [
                ['keys' => ['status' => 1, 'created_at' => -1]],
            ]],
            'areas' => ['indexes' => [
                ['keys' => ['level' => 1, 'parent_id' => 1, 'name_en' => 1]],
                ['keys' => ['bbs_code' => 1], 'sparse' => true],
                ['keys' => ['name_en' => 1]],
            ]],
            'users' => ['indexes' => [
                ['keys' => ['email' => 1], 'unique' => true],
                ['keys' => ['role' => 1, 'status' => 1]],
            ]],
            'events' => ['indexes' => [
                ['keys' => ['status' => 1, 'created_at' => -1]],
                ['keys' => ['area_id' => 1]],
            ]],
            'incidents' => ['indexes' => [
                ['keys' => ['reference' => 1], 'unique' => true],
                ['keys' => ['client_uuid' => 1], 'unique' => true, 'sparse' => true],
                ['keys' => ['event_id' => 1, 'status' => 1]],
                ['keys' => ['area_id' => 1, 'category' => 1, 'created_at' => -1]],
                ['keys' => ['updated_at' => -1]],
            ]],
            'items' => ['indexes' => [
                ['keys' => ['code' => 1], 'unique' => true],
                ['keys' => ['sector' => 1, 'name_en' => 1]],
            ]],
            'needs' => ['indexes' => [
                ['keys' => ['event_id' => 1, 'status' => 1, 'priority' => 1]],
                ['keys' => ['area_id' => 1, 'status' => 1]],
                ['keys' => ['item_id' => 1, 'status' => 1]],
            ]],
            'need_versions' => ['indexes' => [
                ['keys' => ['need_id' => 1, 'version' => 1]],
            ]],
            'warehouses' => ['indexes' => [
                ['keys' => ['org_id' => 1, 'name' => 1]],
            ]],
            'inventory_lots' => ['indexes' => [
                ['keys' => ['item_id' => 1, 'org_id' => 1]],
                ['keys' => ['quantity_available' => 1]],
            ]],
            'offers' => ['indexes' => [
                ['keys' => ['item_id' => 1, 'status' => 1]],
            ]],
            'allocations' => ['indexes' => [
                ['keys' => ['need_id' => 1, 'status' => 1]],
                ['keys' => ['lot_id' => 1]],
                ['keys' => ['idempotency_key' => 1], 'unique' => true, 'sparse' => true],
                ['keys' => ['updated_at' => -1]],
            ]],
            'delivery_receipts' => ['indexes' => [
                ['keys' => ['allocation_id' => 1, 'status' => 1]],
                ['keys' => ['idempotency_key' => 1], 'unique' => true, 'sparse' => true],
            ]],
            'tasks' => ['indexes' => [
                ['keys' => ['assignee_id' => 1, 'status' => 1]],
                ['keys' => ['created_at' => -1]],
            ]],
            'notifications' => ['indexes' => [
                ['keys' => ['user_id' => 1, 'id' => -1]],
                ['keys' => ['role' => 1, 'id' => -1]],
            ]],
            'feedback_cases' => ['indexes' => [
                ['keys' => ['reference' => 1], 'unique' => true],
                ['keys' => ['status' => 1, 'created_at' => -1]],
            ]],
            'audit_events' => ['indexes' => [
                ['keys' => ['created_at' => -1]],
                ['keys' => ['target_type' => 1, 'target_id' => 1]],
            ]],
            'facilities' => ['indexes' => [
                ['keys' => ['status' => 1, 'area_id' => 1]],
            ]],
            'public_updates' => ['indexes' => [
                ['keys' => ['status' => 1, 'created_at' => -1]],
            ]],
            'login_attempts' => ['indexes' => [
                ['keys' => ['email' => 1, 'success' => 1, 'created_at' => -1]],
            ]],
            'password_resets' => ['indexes' => [
                ['keys' => ['token_hash' => 1]],
                ['keys' => ['user_id' => 1]],
            ]],
            'sync_records' => ['indexes' => [
                ['keys' => ['client_uuid' => 1], 'unique' => true],
            ]],
            'source_records' => ['indexes' => [
                ['keys' => ['status' => 1]],
            ]],
            'config_settings' => ['indexes' => [
                ['keys' => ['setting_key' => 1], 'unique' => true],
            ]],
            'rate_limits' => ['indexes' => [
                ['keys' => ['bucket' => 1, 'window_start' => 1], 'unique' => true],
            ]],
            'counters' => ['indexes' => []],
        ];
    }

    // বাংলা: names এর কাজ এখানে হয়।
    public static function names(): array {
        return array_keys(self::definitions());
    }
}
