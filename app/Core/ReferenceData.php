<?php
// বাংলা মন্তব্য: প্রথমবারের প্রাথমিক তথ্য তৈরি করে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Core;
use Shongjog\Repositories\Store;

/**
 * Reference data loaded at install time: real geography and the item
 * taxonomy. Operational collections start empty. The only account the
 * installer creates is the administrator entered by the operator.
 */
final class ReferenceData {
    // বাংলা: items এর কাজ এখানে হয়।
    public static function items(): array {
        return [
            ['code' => 'water_kit', 'name_en' => 'Drinking water kit', 'name_bn' => 'পানির কিট', 'sector' => 'WASH', 'unit' => 'kits'],
            ['code' => 'food_pack', 'name_en' => 'Food pack', 'name_bn' => 'খাবারের প্যাক', 'sector' => 'Food Security', 'unit' => 'packs'],
            ['code' => 'blanket', 'name_en' => 'Blanket', 'name_bn' => 'কম্বল', 'sector' => 'Shelter', 'unit' => 'units'],
            ['code' => 'medical_kit', 'name_en' => 'Medical kit', 'name_bn' => 'চিকিৎসা কিট', 'sector' => 'Health', 'unit' => 'kits'],
            ['code' => 'hygiene_kit', 'name_en' => 'Hygiene kit', 'name_bn' => 'স্বাস্থ্য কিট', 'sector' => 'WASH', 'unit' => 'kits'],
            ['code' => 'shelter_kit', 'name_en' => 'Emergency shelter kit', 'name_bn' => 'আশ্রয় কিট', 'sector' => 'Shelter', 'unit' => 'kits'],
        ];
    }

    /**
     * Create collections and indexes, load geography and items, then
     * create the administrator account from operator input.
     * Returns counts for the installer summary.
     */
    // বাংলা: install এর কাজ এখানে হয়।
    public static function install(Store $store, string $adminName, string $adminEmail, string $adminPassword): array {
        $store->ensureCollections();
        $areas = $store->upsertMany('areas', Geography::documents());

        $itemCount = 0;
        foreach (self::items() as $item) {
            if ($store->findOne('items', ['code' => $item['code']])) continue;
            $store->insert('items', $item);
            $itemCount++;
        }

        if (!$store->findOne('config_settings', ['setting_key' => 'freshness_hours'])) {
            $store->insert('config_settings', [
                'setting_key' => 'freshness_hours',
                'setting_value' => '24',
                'updated_by' => null,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $adminId = null;
        $existing = $store->findOne('users', ['email' => $adminEmail]);
        if ($existing) {
            $adminId = (int)$existing['id'];
        } else {
            $adminId = $store->insert('users', [
                'name' => $adminName,
                'email' => $adminEmail,
                'phone' => null,
                'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
                'role' => 'admin',
                'org_id' => null,
                'area_id' => null,
                'lang' => 'en',
                'mfa_secret' => null,
                'mfa_enabled' => 0,
                'status' => 'active',
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $store->insert('audit_events', [
            'actor_id' => $adminId,
            'action' => 'system.installed',
            'target_type' => 'system',
            'target_id' => null,
            'before_ref' => null,
            'after_ref' => 'Geography and item taxonomy loaded. Operational collections start empty.',
            'reason' => null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return [
            'areas' => $areas,
            'geography' => Geography::counts(),
            'items' => $store->count('items'),
            'admin_id' => $adminId,
        ];
    }
}
