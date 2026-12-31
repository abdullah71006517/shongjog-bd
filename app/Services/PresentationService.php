<?php
// বাংলা মন্তব্য: উপস্থাপনার তথ্য সাজানোর কাজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Services;
use Shongjog\Core\Database;

/**
 * Presentation data for a live walkthrough, created only when an
 * administrator runs the action in Admin. The shipped product starts
 * with empty operational data. Every record created here carries
 * source presentation and a visible Presentation label, runs through
 * the real allocation lifecycle, and can be removed in one action,
 * which restores the honest zero figures. Running create twice does
 * not duplicate the set. Audit events stay, because the audit log is
 * the record that presentation data was created and removed.
 */
final class PresentationService {
    public const SOURCE = 'presentation';

    // বাংলা: exists এর কাজ এখানে হয়।
    public static function exists(): bool {
        return Database::one('events', ['source' => self::SOURCE]) !== null;
    }

    /** Create the linked set, or return the existing set summary. */
    // বাংলা: create এর কাজ এখানে হয়।
    public static function create(int $adminId): array {
        $existing = Database::one('events', ['source' => self::SOURCE]);
        if ($existing) return ['created' => false, 'event_id' => (int)$existing['id']] + self::summary();

        $item = Database::one('items', ['code' => 'food_pack']) ?: Database::one('items', []);
        if (!$item) throw new \RuntimeException('Item taxonomy is empty. Run the installer first.');
        $union = self::presentationUnion();
        if (!$union) throw new \RuntimeException('Geography is empty. Run the installer first.');
        $now = gmdate('Y-m-d H:i:s');
        $deadline = gmdate('Y-m-d', time() + 14 * 86400);
        $eta = gmdate('Y-m-d H:i:s', time() + 2 * 86400);

        return Database::tx(function () use ($adminId, $item, $union, $now, $deadline, $eta) {
            $orgId = Database::insert('organizations', [
                'name' => 'Presentation Relief Organization',
                'type' => 'ngo',
                'status' => 'verified',
                'contact_email' => null,
                'phone' => null,
                'service_area' => $union['district_name'] ?? null,
                'sectors' => 'Food security',
                'verified_until' => gmdate('Y-m-d', time() + 365 * 86400),
                'source' => self::SOURCE,
                'created_at' => $now,
            ]);
            AuditService::log($adminId, 'organization.verified', 'organization', $orgId, null, 'presentation');

            $eventId = Database::insert('events', [
                'title' => 'Presentation flood response',
                'hazard' => 'flood',
                'status' => 'active',
                'area_id' => (int)$union['id'],
                'starts_at' => $now,
                'source' => self::SOURCE,
                'owner_id' => $adminId,
                'description' => 'Presentation records for a live walkthrough. Remove them from Admin after the presentation.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            AuditService::log($adminId, 'event.created', 'event', $eventId, null, 'presentation');

            $incidentId = Database::insert('incidents', [
                'reference' => 'SHG-PRESENTATION',
                'tracking_hash' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
                'client_uuid' => 'presentation-incident',
                'event_id' => $eventId,
                'area_id' => (int)$union['id'],
                'category' => 'flood',
                'description' => 'Presentation incident. Floodwater has cut road access and households need food packs.',
                'lat' => $union['lat'] ?? null,
                'lng' => $union['lng'] ?? null,
                'reporter_name' => 'Presentation reporter',
                'reporter_contact' => null,
                'status' => 'verified',
                'verified_by' => $adminId,
                'verified_at' => $now,
                'duplicate_of_id' => null,
                'observed_at' => $now,
                'severity' => 'high',
                'review_reason' => 'Presentation verification',
                'evidence_path' => null,
                'source' => self::SOURCE,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            AuditService::log($adminId, 'incident.verified', 'incident', $incidentId, 'unverified', 'verified');

            $needId = Database::insert('needs', [
                'event_id' => $eventId,
                'area_id' => (int)$union['id'],
                'item_id' => (int)$item['id'],
                'quantity' => 800,
                'unit' => $item['unit'],
                'priority' => 'high',
                'deadline' => $deadline,
                'status' => 'approved',
                'assessor_id' => $adminId,
                'affected_households' => 800,
                'affected_population' => 3200,
                'evidence_note' => 'Presentation assessment. One food pack per affected household.',
                'version' => 1,
                'source' => self::SOURCE,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            Database::insert('need_versions', [
                'need_id' => $needId, 'version' => 1, 'quantity' => 800,
                'priority' => 'high', 'deadline' => $deadline,
                'changed_by' => $adminId, 'reason' => 'Presentation assessment approved',
                'created_at' => $now,
            ]);
            AuditService::log($adminId, 'need.approved', 'need', $needId, 'submitted', 'approved');

            $warehouseId = Database::insert('warehouses', [
                'org_id' => $orgId,
                'name' => 'Presentation warehouse',
                'area_id' => (int)$union['id'],
                'lat' => null, 'lng' => null,
                'source' => self::SOURCE,
                'created_at' => $now,
            ]);
            $lotId = Database::insert('inventory_lots', [
                'org_id' => $orgId,
                'warehouse_id' => $warehouseId,
                'item_id' => (int)$item['id'],
                'quantity_available' => 650,
                'quantity_reserved' => 0,
                'unit' => $item['unit'],
                'expiry_date' => gmdate('Y-m-d', time() + 180 * 86400),
                'condition_status' => 'good',
                'source' => self::SOURCE,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            AuditService::log($adminId, 'inventory.published', 'inventory_lot', $lotId, null, 'presentation');

            $offerId = Database::insert('offers', [
                'org_id' => $orgId,
                'item_id' => (int)$item['id'],
                'quantity' => 300,
                'unit' => $item['unit'],
                'status' => 'pledged',
                'available_until' => $deadline,
                'note' => 'Presentation pledge. Shown for transparency, never counted in the gap.',
                'source' => self::SOURCE,
                'created_at' => $now,
            ]);
            AuditService::log($adminId, 'offer.pledged', 'offer', $offerId, null, 'presentation');

            $allocId = AllocationService::request($needId, $lotId, 500, $adminId, $eta, 'presentation-allocation');
            AllocationService::approveAndReserve($allocId, $adminId);
            AllocationService::dispatch($allocId, $adminId, 'Presentation boat', $eta);
            $receiptId = AllocationService::receive($allocId, 350, $adminId, 'Presentation receipt at the union distribution point.', 'presentation-receipt');
            AllocationService::verifyReceipt($receiptId, $adminId);

            $taskId = Database::insert('tasks', [
                'event_id' => $eventId,
                'area_id' => (int)$union['id'],
                'title' => 'Presentation task. Confirm the remaining distribution list',
                'description' => 'Presentation task for the walkthrough. The remaining gap still needs a second allocation.',
                'assignee_id' => $adminId,
                'org_id' => $orgId,
                'status' => 'assigned',
                'priority' => 'high',
                'due_at' => null,
                'safety_note' => 'Travel by boat only with a life jacket.',
                'created_by' => $adminId,
                'source' => self::SOURCE,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            AuditService::log($adminId, 'task.created', 'task', $taskId, null, 'presentation');

            $feedbackId = Database::insert('feedback_cases', [
                'reference' => 'FBK-PRESENTATION',
                'category' => 'missing_aid',
                'event_id' => $eventId,
                'area_id' => (int)$union['id'],
                'description' => 'Presentation feedback. A household on the far bank has not received a food pack yet.',
                'contact' => null,
                'is_sensitive' => 0,
                'status' => 'open',
                'reviewer_id' => null,
                'resolution' => null,
                'source' => self::SOURCE,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            AuditService::log($adminId, 'feedback.submitted', 'feedback_case', $feedbackId, null, 'presentation');

            AuditService::notify(null, 'command', 'Presentation data ready', 'Presentation records are in place for the walkthrough.', '/command');
            AuditService::log($adminId, 'presentation.created', 'event', $eventId, null, 'ledger approved 800 delivered 350 incoming 150 gap 300 pledged 300');

            return ['created' => true, 'event_id' => $eventId] + self::summary();
        });
    }

    /** Delete only the labelled presentation records. */
    // বাংলা: remove এর কাজ এখানে হয়।
    public static function remove(int $adminId): array {
        $event = Database::one('events', ['source' => self::SOURCE]);
        if (!$event) return ['removed' => false, 'deleted' => 0];
        $eventId = (int)$event['id'];
        $deleted = 0;
        Database::tx(function () use ($adminId, $eventId, &$deleted) {
            $needIds = array_column(Database::all('needs', ['source' => self::SOURCE]), 'id');
            $allocIds = [];
            foreach ($needIds as $needId) {
                foreach (Database::all('allocations', ['need_id' => (int)$needId]) as $alloc) $allocIds[] = (int)$alloc['id'];
            }
            foreach ($allocIds as $allocId) {
                $deleted += Database::delete('delivery_receipts', ['allocation_id' => $allocId]);
                $deleted += Database::delete('notifications', ['body' => 'Allocation #' . $allocId . ' reserved for dispatch']);
            }
            foreach ($needIds as $needId) {
                $deleted += Database::delete('allocations', ['need_id' => (int)$needId]);
                $deleted += Database::delete('need_versions', ['need_id' => (int)$needId]);
            }
            foreach (['needs', 'inventory_lots', 'offers', 'warehouses', 'tasks', 'feedback_cases', 'incidents', 'organizations'] as $collection) {
                $deleted += Database::delete($collection, ['source' => self::SOURCE]);
            }
            $deleted += Database::delete('notifications', ['title' => 'Presentation data ready']);
            $deleted += Database::delete('events', ['id' => $eventId, 'source' => self::SOURCE]);
            AuditService::log($adminId, 'presentation.removed', 'event', $eventId, 'presentation', 'removed ' . $deleted . ' records');
        });
        return ['removed' => true, 'deleted' => $deleted];
    }

    // বাংলা: summary এর কাজ এখানে হয়।
    public static function summary(): array {
        $ledger = GapService::ledgerSummary();
        return [
            'approvedNeed' => $ledger['approvedNeed'],
            'verifiedDelivered' => $ledger['verifiedDelivered'],
            'qualifyingIncoming' => $ledger['qualifyingIncoming'],
            'pledged' => $ledger['pledged'],
            'gap' => $ledger['gap'],
            'unit' => $ledger['unit'],
        ];
    }

    // বাংলা: presentationUnion এর কাজ এখানে হয়।
    private static function presentationUnion(): ?array {
        $unions = Database::all('areas', ['level' => 'union', 'district_name' => 'Sunamganj'], ['id' => 1], 1);
        if ($unions) return $unions[0];
        $unions = Database::all('areas', ['level' => 'union'], ['id' => 1], 1);
        return $unions[0] ?? null;
    }
}
