<?php
// বাংলা মন্তব্য: কোথায় আগে সাহায্য দরকার তার পরামর্শ দেয়। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Services;
use Shongjog\Core\Database;
use Shongjog\Repositories\Queries;

final class RecommendationService {
    /** Rules based suggestions with a plain reason. A person approves before anything moves. */
    // বাংলা: suggestions এর কাজ এখানে হয়।
    public static function suggestions(int $limit = 10): array {
        $out = [];
        foreach (GapService::priorityQueue(50) as $g) {
            $need = $g['need'];
            $lots = Database::all('inventory_lots', [
                'item_id' => (int)$need['item_id'],
                'quantity_available' => ['$gt' => 0],
                'condition_status' => 'good',
            ], ['quantity_available' => -1]);
            $orgs = Queries::mapById('organizations', array_column($lots, 'org_id'));
            $warehouses = Queries::mapById('warehouses', array_column($lots, 'warehouse_id'));
            $usable = [];
            foreach ($lots as $lot) {
                $org = $orgs[(int)$lot['org_id']] ?? null;
                if (!$org || $org['status'] !== 'verified') continue;
                if (!empty($lot['expiry_date']) && $lot['expiry_date'] < date('Y-m-d')) continue;
                $lot['org_name'] = $org['name'];
                $lot['warehouse_name'] = $warehouses[(int)($lot['warehouse_id'] ?? 0)]['name'] ?? null;
                $usable[] = $lot;
                if (count($usable) >= 3) break;
            }
            if (!$usable) continue;
            $lot = $usable[0];
            $suggest = min($g['gap'], (float)$lot['quantity_available']);
            $score = ($need['priority'] === 'critical' ? 40 : ($need['priority'] === 'high' ? 30 : 15))
                + min(30, $g['gap'] / max(1, (float)$need['quantity']) * 30)
                + (!empty($need['deadline']) && $need['deadline'] <= date('Y-m-d', strtotime('+3 days')) ? 20 : 5);
            $out[] = [
                'need_id' => (int)$need['id'],
                'lot_id' => (int)$lot['id'],
                'item' => $need['item_name'],
                'area' => $need['area_name'],
                'event' => $need['event_title'],
                'gap' => $g['gap'],
                'delivered' => $g['delivered'],
                'incoming' => $g['incoming'],
                'suggested_qty' => $suggest,
                'unit' => $need['unit'],
                'org' => $lot['org_name'],
                'warehouse' => $lot['warehouse_name'] ?? 'Not set',
                'available' => (float)$lot['quantity_available'],
                'priority' => $need['priority'],
                'deadline' => $need['deadline'] ?? null,
                'score' => round($score, 1),
                'why' => 'Approved need ' . num($g['approved']) . ' ' . $need['unit']
                    . '. Verified delivered ' . num($g['delivered'])
                    . '. Qualifying incoming ' . num($g['incoming'])
                    . '. Remaining gap ' . num($g['gap']) . '. '
                    . $lot['org_name'] . ' has ' . num($lot['quantity_available'])
                    . ' compatible units in date. Priority is ' . $need['priority']
                    . (!empty($need['deadline']) ? ', required by ' . $need['deadline'] : '')
                    . '. Pledges were not counted. Human approval is required before reservation or dispatch.',
                'freshness' => $need['updated_at'] ?? null,
                'requires_human_approval' => true,
            ];
            if (count($out) >= $limit) break;
        }
        usort($out, fn($a, $b) => $b['score'] <=> $a['score']);
        return $out;
    }
}
