<?php
// বাংলা মন্তব্য: ঘাটতির হিসাব এখানে হয়, প্রতিশ্রুতি ঘাটতি কমায় না। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Services;
use Shongjog\Core\Database;
use Shongjog\Repositories\Queries;

final class GapService {
    /** Remaining gap is approved minus verified delivered minus qualifying incoming, floored at zero. Pledges and reserved stock never count. */
    // বাংলা: calculate এর কাজ এখানে হয়।
    public static function calculate(float $approved, float $delivered, float $incoming): float {
        return max(0.0, $approved - $delivered - $incoming);
    }

    // বাংলা: forNeed এর কাজ এখানে হয়।
    public static function forNeed(int $needId): array {
        $need = Database::one('needs', ['id' => $needId]);
        if (!$need) throw new \InvalidArgumentException('Need not found');
        $item = Database::one('items', ['id' => (int)$need['item_id']]);
        $area = Database::one('areas', ['id' => (int)$need['area_id']]);
        $event = Database::one('events', ['id' => (int)$need['event_id']]);
        $need['item_name'] = $item['name_en'] ?? '';
        $need['sector'] = $item['sector'] ?? '';
        $need['area_name'] = $area['path_en'] ?? ($area['name_en'] ?? '');
        $need['event_title'] = $event['title'] ?? '';

        $approved = $need['status'] === 'approved' ? (float)$need['quantity'] : 0.0;

        $allocations = Database::all('allocations', ['need_id' => $needId]);
        $allocationIds = array_map(fn($a) => (int)$a['id'], $allocations);
        $receipts = $allocationIds
            ? Database::all('delivery_receipts', ['allocation_id' => ['$in' => $allocationIds], 'status' => 'verified_delivered'])
            : [];
        $verifiedByAllocation = [];
        $delivered = 0.0;
        foreach ($receipts as $receipt) {
            $qty = (float)$receipt['received_qty'];
            $delivered += $qty;
            $key = (int)$receipt['allocation_id'];
            $verifiedByAllocation[$key] = ($verifiedByAllocation[$key] ?? 0.0) + $qty;
        }

        $incoming = 0.0;
        foreach ($allocations as $allocation) {
            if (!in_array($allocation['status'], ['dispatched', 'in_transit', 'received_pending_verification'], true)) continue;
            if (!empty($need['deadline']) && !empty($allocation['eta']) && $allocation['eta'] > $need['deadline']) continue;
            $verifiedPart = $verifiedByAllocation[(int)$allocation['id']] ?? 0.0;
            $incoming += max(0.0, (float)($allocation['dispatched_qty'] ?? 0) - $verifiedPart);
        }

        $pledged = Database::sum('offers', ['item_id' => (int)$need['item_id'], 'status' => 'pledged'], 'quantity');

        return [
            'need' => $need,
            'approved' => $approved,
            'delivered' => $delivered,
            'incoming' => $incoming,
            'pledged_not_counted' => $pledged,
            'gap' => self::calculate($approved, $delivered, $incoming),
        ];
    }

    /**
     * Home aid ledger figures from approved needs only. Figures sum
     * across approved needs. The unit is the shared unit when every
     * approved need uses one unit, otherwise the plain word units and
     * the needs ledger carries the per item rows. Pledges are summed
     * for transparency and never counted in the gap. With no approved
     * need every figure is an honest zero.
     */
    // বাংলা: ledgerSummary এর কাজ এখানে হয়।
    public static function ledgerSummary(): array {
        $needs = Database::all('needs', ['status' => 'approved'], ['id' => 1]);
        $approved = $delivered = $incoming = $pledged = $gap = 0.0;
        $units = [];
        $first = null;
        foreach ($needs as $need) {
            $g = self::forNeed((int)$need['id']);
            $approved += $g['approved'];
            $delivered += $g['delivered'];
            $incoming += $g['incoming'];
            $pledged += $g['pledged_not_counted'];
            $gap += $g['gap'];
            $units[(string)$need['unit']] = true;
            $first ??= $g;
        }
        return [
            'approvedNeed' => $approved,
            'verifiedDelivered' => $delivered,
            'qualifyingIncoming' => $incoming,
            'pledged' => $pledged,
            'gap' => $gap,
            'unit' => count($units) === 1 ? (string)array_key_first($units) : 'units',
            'approvedNeeds' => count($needs),
            'item' => $first['need']['item_name'] ?? null,
            'area' => $first['need']['area_name'] ?? null,
            'updatedAt' => gmdate('Y-m-d H:i:s'),
            'source' => 'backend',
        ];
    }

    // বাংলা: priorityQueue এর কাজ এখানে হয়।
    public static function priorityQueue(int $limit = 50): array {
        $needs = Database::all('needs', ['status' => 'approved']);
        $rank = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        usort($needs, function (array $a, array $b) use ($rank): int {
            $byPriority = ($rank[$a['priority']] ?? 3) <=> ($rank[$b['priority']] ?? 3);
            if ($byPriority !== 0) return $byPriority;
            return strcmp((string)($a['deadline'] ?? '9999'), (string)($b['deadline'] ?? '9999'));
        });
        $out = [];
        foreach (array_slice($needs, 0, max(1, min(200, $limit))) as $need) {
            $g = self::forNeed((int)$need['id']);
            if ($g['gap'] > 0) $out[] = $g;
        }
        return $out;
    }
}
