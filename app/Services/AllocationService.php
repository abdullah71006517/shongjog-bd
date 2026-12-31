<?php
// বাংলা মন্তব্য: ত্রাণ বরাদ্দের হিসাব আর নিয়ম এখানে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Services;
use Shongjog\Core\Database;

/**
 * Allocation lifecycle with atomic stock reservation.
 *
 * Reservation uses one guarded atomic update on the stock lot. The guard
 * requires quantity_available to cover the allocation, so two approvals
 * racing for the same lot cannot both reserve. Multi document work runs
 * in a transaction on replica set deployments, with the guarded update
 * as the safety net where transactions are unavailable.
 */
final class AllocationService {
    public const TRANSITIONS = [
        'requested' => ['approved', 'rejected', 'cancelled'],
        'approved' => ['reserved', 'cancelled'],
        'reserved' => ['dispatched', 'cancelled'],
        'dispatched' => ['in_transit', 'received_pending_verification', 'cancelled'],
        'in_transit' => ['received_pending_verification', 'cancelled'],
        'received_pending_verification' => ['verified_delivered', 'in_transit'],
        'verified_delivered' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    // বাংলা: request এর কাজ এখানে হয়।
    public static function request(int $needId, int $lotId, float $qty, ?int $actor, ?string $eta = null, ?string $idem = null): int {
        if ($qty <= 0) throw new \InvalidArgumentException('Quantity must be greater than zero');
        if ($idem) {
            $existing = Database::one('allocations', ['idempotency_key' => $idem]);
            if ($existing) return (int)$existing['id'];
        }
        $need = Database::one('needs', ['id' => $needId]);
        if (!$need || $need['status'] !== 'approved') throw new \InvalidArgumentException('Approved need required');
        $lot = Database::one('inventory_lots', ['id' => $lotId]);
        if (!$lot) throw new \InvalidArgumentException('Stock lot not found');
        if ((int)$lot['item_id'] !== (int)$need['item_id']) throw new \InvalidArgumentException('Item does not match need');
        if (($lot['condition_status'] ?? 'good') !== 'good') throw new \InvalidArgumentException('Stock condition is not suitable');
        if (!empty($lot['expiry_date']) && $lot['expiry_date'] < date('Y-m-d')) throw new \InvalidArgumentException('Stock is expired');
        $org = Database::one('organizations', ['id' => (int)$lot['org_id']]);
        if (!$org || $org['status'] !== 'verified') throw new \InvalidArgumentException('Organization is not verified');
        $now = gmdate('Y-m-d H:i:s');
        $id = Database::insert('allocations', [
            'need_id' => $needId,
            'lot_id' => $lotId,
            'org_id' => (int)$lot['org_id'],
            'quantity' => $qty,
            'status' => 'requested',
            'requested_by' => $actor,
            'approved_by' => null,
            'eta' => $eta,
            'carrier' => null,
            'dispatch_ref' => null,
            'dispatched_qty' => 0,
            'idempotency_key' => $idem,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditService::log($actor, 'allocation.requested', 'allocation', $id, null, "qty=$qty need=$needId");
        return $id;
    }

    /** Approve and reserve in one guarded atomic step. */
    // বাংলা: approveAndReserve এর কাজ এখানে হয়।
    public static function approveAndReserve(int $allocId, int $actor): void {
        Database::tx(function () use ($allocId, $actor) {
            $allocation = Database::one('allocations', ['id' => $allocId]);
            if (!$allocation) throw new \InvalidArgumentException('Allocation not found');
            if ($allocation['status'] !== 'requested') throw new \InvalidArgumentException('Only requested allocations can be approved');
            $qty = (float)$allocation['quantity'];
            $now = gmdate('Y-m-d H:i:s');
            $lot = Database::updateOneAtomic(
                'inventory_lots',
                ['id' => (int)$allocation['lot_id'], 'quantity_available' => ['$gte' => $qty]],
                ['updated_at' => $now],
                ['quantity_available' => -$qty, 'quantity_reserved' => $qty]
            );
            if (!$lot) throw new \RuntimeException('Insufficient available stock. Reservation prevented.');
            $changed = Database::updateOneAtomic(
                'allocations',
                ['id' => $allocId, 'status' => 'requested'],
                ['status' => 'reserved', 'approved_by' => $actor, 'updated_at' => $now]
            );
            if (!$changed) {
                Database::updateOneAtomic(
                    'inventory_lots',
                    ['id' => (int)$allocation['lot_id']],
                    ['updated_at' => $now],
                    ['quantity_available' => $qty, 'quantity_reserved' => -$qty]
                );
                throw new \RuntimeException('Allocation changed while approving. Try again.');
            }
            AuditService::log($actor, 'allocation.approved_reserved', 'allocation', $allocId, 'requested', 'reserved');
            AuditService::notify(null, 'ngo', 'Allocation approved', "Allocation #$allocId reserved for dispatch", '/allocations');
        });
    }

    // বাংলা: dispatch এর কাজ এখানে হয়।
    public static function dispatch(int $allocId, int $actor, string $carrier = '', ?string $eta = null): void {
        Database::tx(function () use ($allocId, $actor, $carrier, $eta) {
            $allocation = Database::one('allocations', ['id' => $allocId]);
            if (!$allocation) throw new \InvalidArgumentException('Allocation not found');
            if ($allocation['status'] !== 'reserved') throw new \InvalidArgumentException('Only reserved allocations can be dispatched');
            $qty = (float)$allocation['quantity'];
            $now = gmdate('Y-m-d H:i:s');
            $lot = Database::updateOneAtomic(
                'inventory_lots',
                ['id' => (int)$allocation['lot_id'], 'quantity_reserved' => ['$gte' => $qty]],
                ['updated_at' => $now],
                ['quantity_reserved' => -$qty]
            );
            if (!$lot) throw new \RuntimeException('Reserved stock mismatch');
            $ref = 'DSP-' . strtoupper(bin2hex(random_bytes(4)));
            $set = [
                'status' => 'in_transit',
                'dispatched_qty' => $qty,
                'carrier' => $carrier !== '' ? $carrier : ($allocation['carrier'] ?? null),
                'dispatch_ref' => $ref,
                'updated_at' => $now,
            ];
            if ($eta !== null) $set['eta'] = $eta;
            Database::update('allocations', ['id' => $allocId], $set);
            AuditService::log($actor, 'allocation.dispatched', 'allocation', $allocId, 'reserved', "in_transit ref=$ref");
        });
    }

    // বাংলা: receive এর কাজ এখানে হয়।
    public static function receive(int $allocId, float $qty, ?int $actor, string $note = '', ?string $idem = null): int {
        if ($qty <= 0) throw new \InvalidArgumentException('Received quantity must be greater than zero');
        if ($idem) {
            $existing = Database::one('delivery_receipts', ['idempotency_key' => $idem]);
            if ($existing) return (int)$existing['id'];
        }
        $allocation = Database::one('allocations', ['id' => $allocId]);
        if (!$allocation) throw new \InvalidArgumentException('Allocation not found');
        if (!in_array($allocation['status'], ['dispatched', 'in_transit', 'received_pending_verification'], true)) {
            throw new \InvalidArgumentException('Allocation is not in transit');
        }
        $already = Database::sum('delivery_receipts', [
            'allocation_id' => $allocId,
            'status' => ['$in' => ['received_pending_verification', 'verified_delivered']],
        ], 'received_qty');
        if ($already + $qty > (float)$allocation['dispatched_qty'] + 0.0001) {
            throw new \InvalidArgumentException('Receipt exceeds dispatched quantity');
        }
        $id = Database::insert('delivery_receipts', [
            'allocation_id' => $allocId,
            'received_qty' => $qty,
            'status' => 'received_pending_verification',
            'received_by' => $actor,
            'verified_by' => null,
            'evidence_note' => $note,
            'idempotency_key' => $idem,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'verified_at' => null,
        ]);
        Database::update('allocations', ['id' => $allocId], [
            'status' => 'received_pending_verification',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        AuditService::log($actor, 'delivery.received_pending', 'delivery_receipt', $id, null, "qty=$qty");
        return $id;
    }

    // বাংলা: verifyReceipt এর কাজ এখানে হয়।
    public static function verifyReceipt(int $receiptId, int $actor): void {
        Database::tx(function () use ($receiptId, $actor) {
            $receipt = Database::one('delivery_receipts', ['id' => $receiptId]);
            if (!$receipt) throw new \InvalidArgumentException('Receipt not found');
            if ($receipt['status'] !== 'received_pending_verification') throw new \InvalidArgumentException('Receipt is not pending verification');
            $now = gmdate('Y-m-d H:i:s');
            Database::update('delivery_receipts', ['id' => $receiptId], [
                'status' => 'verified_delivered',
                'verified_by' => $actor,
                'verified_at' => $now,
            ]);
            $allocation = Database::one('allocations', ['id' => (int)$receipt['allocation_id']]);
            $verified = Database::sum('delivery_receipts', [
                'allocation_id' => (int)$receipt['allocation_id'],
                'status' => 'verified_delivered',
            ], 'received_qty');
            $dispatched = (float)($allocation['dispatched_qty'] ?? 0);
            $status = $verified >= $dispatched - 0.0001 ? 'verified_delivered' : 'in_transit';
            Database::update('allocations', ['id' => (int)$receipt['allocation_id']], [
                'status' => $status,
                'updated_at' => $now,
            ]);
            if ($verified < $dispatched) {
                AuditService::log($actor, 'delivery.partial_discrepancy', 'allocation', (int)$receipt['allocation_id'], null, "verified=$verified dispatched=$dispatched remainder outstanding");
            }
            AuditService::log($actor, 'delivery.verified', 'delivery_receipt', $receiptId, 'received_pending_verification', 'verified_delivered');
        });
    }

    // বাংলা: cancel এর কাজ এখানে হয়।
    public static function cancel(int $allocId, int $actor): void {
        Database::tx(function () use ($allocId, $actor) {
            $allocation = Database::one('allocations', ['id' => $allocId]);
            if (!$allocation) throw new \InvalidArgumentException('Allocation not found');
            if (in_array($allocation['status'], ['verified_delivered', 'cancelled'], true)) {
                throw new \InvalidArgumentException('Allocation cannot be cancelled now');
            }
            $now = gmdate('Y-m-d H:i:s');
            if ($allocation['status'] === 'reserved') {
                $qty = (float)$allocation['quantity'];
                Database::updateOneAtomic(
                    'inventory_lots',
                    ['id' => (int)$allocation['lot_id'], 'quantity_reserved' => ['$gte' => $qty]],
                    ['updated_at' => $now],
                    ['quantity_available' => $qty, 'quantity_reserved' => -$qty]
                );
            }
            Database::update('allocations', ['id' => $allocId], ['status' => 'cancelled', 'updated_at' => $now]);
            AuditService::log($actor, 'allocation.cancelled', 'allocation', $allocId, $allocation['status'], 'cancelled');
        });
    }
}
