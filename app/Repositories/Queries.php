<?php
// বাংলা মন্তব্য: ডাটা খোঁজার প্রশ্নগুলো এখানে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Repositories;
use Shongjog\Core\{Database, Geography};
use Shongjog\Services\GapService;

/**
 * Read models built from documents. Related names are resolved in PHP
 * from small lookup sets, so no query ever scans the full union list.
 */
final class Queries {
    // বাংলা: stats এর কাজ এখানে হয়।
    public static function stats(): array {
        return [
            'active_events' => Database::count('events', ['status' => 'active']),
            'incidents' => Database::count('incidents'),
            'verified_incidents' => Database::count('incidents', ['status' => 'verified']),
            'approved_needs' => Database::count('needs', ['status' => 'approved']),
            'orgs_verified' => Database::count('organizations', ['status' => 'verified']),
            'open_feedback' => Database::count('feedback_cases', ['status' => 'open']),
            'in_transit' => Database::count('allocations', ['status' => ['$in' => ['dispatched', 'in_transit', 'received_pending_verification']]]),
        ];
    }

    // বাংলা: geographyCounts এর কাজ এখানে হয়।
    public static function geographyCounts(): array {
        return Geography::counts();
    }

    /** Lookup map of id to document for one collection. */
    // বাংলা: mapById এর কাজ এখানে হয়।
    public static function mapById(string $collection, array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map(fn($v) => $v === null ? null : (int)$v, $ids))));
        if (!$ids) return [];
        $map = [];
        foreach (Database::all($collection, ['id' => ['$in' => $ids]]) as $row) {
            $map[(int)$row['id']] = $row;
        }
        return $map;
    }

    // বাংলা: areaName এর কাজ এখানে হয়।
    public static function areaName(?int $areaId): string {
        if (!$areaId) return '';
        $area = Database::one('areas', ['id' => $areaId]);
        return $area ? (string)$area['name_en'] : '';
    }

    // বাংলা: areaPath এর কাজ এখানে হয়।
    public static function areaPath(?int $areaId): string {
        if (!$areaId) return '';
        $area = Database::one('areas', ['id' => $areaId]);
        return $area ? (string)($area['path_en'] ?? $area['name_en']) : '';
    }

    /**
     * One card per area that carries an approved need, with live gap
     * totals and real coordinates from the geography reference set.
     */
    // বাংলা: areaCards এর কাজ এখানে হয়।
    public static function areaCards(): array {
        $needs = Database::all('needs', ['status' => 'approved'], ['id' => 1]);
        if (!$needs) return [];
        $areas = self::mapById('areas', array_column($needs, 'area_id'));
        $events = self::mapById('events', array_column($needs, 'event_id'));
        $grouped = [];
        foreach ($needs as $need) {
            $grouped[(int)$need['area_id']][] = $need;
        }
        $out = [];
        foreach ($grouped as $areaId => $areaNeeds) {
            $area = $areas[$areaId] ?? null;
            if (!$area) continue;
            $approved = $delivered = $incoming = $gap = 0.0;
            $top = [];
            $priority = 'medium';
            $eventTitle = '';
            foreach ($areaNeeds as $need) {
                $g = GapService::forNeed((int)$need['id']);
                $approved += $g['approved'];
                $delivered += $g['delivered'];
                $incoming += $g['incoming'];
                $gap += $g['gap'];
                $top[] = $g['need']['item_name'] . ': gap ' . num($g['gap']) . ' ' . $g['need']['unit'];
                if ($need['priority'] === 'critical') $priority = 'critical';
                elseif ($need['priority'] === 'high' && $priority !== 'critical') $priority = 'high';
                $eventTitle = $events[(int)$need['event_id']]['title'] ?? $eventTitle;
            }
            $out[] = [
                'id' => $areaId,
                'name' => $area['name_en'],
                'name_bn' => $area['name_bn'],
                'level' => $area['level'],
                'path' => $area['path_en'] ?? $area['name_en'],
                'bbs_code' => $area['bbs_code'] ?? null,
                'lat' => isset($area['lat']) && $area['lat'] !== null ? (float)$area['lat'] : null,
                'lng' => isset($area['lng']) && $area['lng'] !== null ? (float)$area['lng'] : null,
                'event' => $eventTitle,
                'approved' => $approved,
                'delivered' => $delivered,
                'incoming' => $incoming,
                'gap' => $gap,
                'top' => array_slice($top, 0, 3),
                'priority' => $priority,
                'updated' => fmt_dt($area['updated_at'] ?? null),
                'stale' => is_stale($area['updated_at'] ?? null),
            ];
        }
        return $out;
    }

    // বাংলা: mapData এর কাজ এখানে হয়।
    public static function mapData(bool $public = false): array {
        $incidents = Database::all('incidents', [], ['updated_at' => -1], 200);
        $areas = self::mapById('areas', array_column($incidents, 'area_id'));
        $incidentRows = [];
        foreach ($incidents as $incident) {
            $area = $areas[(int)($incident['area_id'] ?? 0)] ?? null;
            $lat = $incident['lat'] ?? ($area['lat'] ?? null);
            $lng = $incident['lng'] ?? ($area['lng'] ?? null);
            $row = [
                'reference' => $incident['reference'],
                'category' => $incident['category'],
                'description' => $incident['description'],
                'status' => $incident['status'],
                'lat' => $lat !== null ? (float)$lat : null,
                'lng' => $lng !== null ? (float)$lng : null,
                'area' => $area['path_en'] ?? ($area['name_en'] ?? ''),
                'stale' => is_stale($incident['updated_at'] ?? null),
                'updated' => fmt_dt($incident['updated_at'] ?? null),
            ];
            if ($public) {
                if ($row['lat'] !== null) $row['lat'] = round($row['lat'], 2);
                if ($row['lng'] !== null) $row['lng'] = round($row['lng'], 2);
                $row['description'] = 'Public view. Details are restricted.';
            }
            $incidentRows[] = $row;
        }
        $facilities = [];
        foreach (Database::all('facilities', ['status' => 'open']) as $facility) {
            $facilities[] = [
                'name' => $facility['name'],
                'type' => $facility['type'],
                'status' => $facility['status'],
                'capacity' => $facility['capacity'] ?? null,
                'lat' => isset($facility['lat']) && $facility['lat'] !== null ? (float)$facility['lat'] : null,
                'lng' => isset($facility['lng']) && $facility['lng'] !== null ? (float)$facility['lng'] : null,
            ];
        }
        $cards = self::areaCards();
        if ($public) {
            foreach ($cards as &$card) {
                if ($card['lat'] !== null) $card['lat'] = round($card['lat'], 2);
                if ($card['lng'] !== null) $card['lng'] = round($card['lng'], 2);
            }
            unset($card);
        }
        return ['areas' => $cards, 'incidents' => $incidentRows, 'facilities' => $facilities];
    }

    // বাংলা: divisions এর কাজ এখানে হয়।
    public static function divisions(): array {
        return Database::all('areas', ['level' => 'division'], ['name_en' => 1]);
    }

    // বাংলা: events এর কাজ এখানে হয়।
    public static function events(): array {
        $events = Database::all('events', [], ['created_at' => -1]);
        $areas = self::mapById('areas', array_column($events, 'area_id'));
        foreach ($events as &$event) {
            $area = $areas[(int)($event['area_id'] ?? 0)] ?? null;
            $event['area_name'] = $area['path_en'] ?? ($area['name_en'] ?? '');
        }
        unset($event);
        return $events;
    }

    // বাংলা: items এর কাজ এখানে হয়।
    public static function items(): array {
        return Database::all('items', [], ['sector' => 1, 'name_en' => 1]);
    }

    /**
     * District poster status from approved needs. A district with no
     * approved need stays neutral. Covered means approved need with
     * no remaining gap. Critical means a critical priority gap or at
     * least half the approved need still missing. High means any
     * other remaining gap.
     */
    // বাংলা: districtStatus এর কাজ এখানে হয়।
    public static function districtStatus(): array {
        $byDistrict = [];
        foreach (Database::all('needs', ['status' => 'approved'], ['id' => 1]) as $need) {
            $area = Database::one('areas', ['id' => (int)$need['area_id']]);
            $district = (string)($area['district_name'] ?? '');
            if ($district === '') continue;
            $g = GapService::forNeed((int)$need['id']);
            $row = $byDistrict[$district] ?? ['approved' => 0.0, 'delivered' => 0.0, 'incoming' => 0.0, 'gap' => 0.0, 'critical' => false, 'needs' => 0];
            $row['approved'] += $g['approved'];
            $row['delivered'] += $g['delivered'];
            $row['incoming'] += $g['incoming'];
            $row['gap'] += $g['gap'];
            $row['needs']++;
            if (($need['priority'] ?? '') === 'critical' && $g['gap'] > 0) $row['critical'] = true;
            $byDistrict[$district] = $row;
        }
        foreach ($byDistrict as &$row) {
            $row['status'] = $row['gap'] <= 0 ? 'covered'
                : (($row['critical'] || ($row['approved'] > 0 && $row['gap'] / $row['approved'] >= 0.5)) ? 'critical' : 'high');
        }
        unset($row);
        return $byDistrict;
    }

    /** Poster map data: shapes, per district status, division counts. */
    // বাংলা: posterData এর কাজ এখানে হয়।
    public static function posterData(): array {
        $file = __DIR__ . '/../../assets/geo/districts.json';
        $geo = json_decode((string)@file_get_contents($file), true);
        $shapes = is_array($geo['districts'] ?? null) ? $geo['districts'] : [];
        $status = self::districtStatus();
        $divisions = [];
        $withRecords = 0;
        foreach ($shapes as &$shape) {
            $row = $status[$shape['name']] ?? null;
            $shape['status'] = $row['status'] ?? 'none';
            $shape['approved'] = $row['approved'] ?? 0.0;
            $shape['delivered'] = $row['delivered'] ?? 0.0;
            $shape['incoming'] = $row['incoming'] ?? 0.0;
            $shape['gap'] = $row['gap'] ?? 0.0;
            $shape['needs'] = $row['needs'] ?? 0;
            $div = (string)$shape['division'];
            $divisions[$div] ??= ['name' => $div, 'records' => 0, 'total' => 0];
            $divisions[$div]['total']++;
            if ($row) { $divisions[$div]['records']++; $withRecords++; }
        }
        unset($shape);
        $order = ['Dhaka', 'Chattogram', 'Rajshahi', 'Khulna', 'Barishal', 'Sylhet', 'Rangpur', 'Mymensingh'];
        $divisionRows = [];
        foreach ($order as $name) if (isset($divisions[$name])) $divisionRows[] = $divisions[$name];
        return [
            'shapes' => $shapes,
            'divisions' => $divisionRows,
            'withRecords' => $withRecords,
            'total' => count($shapes),
            'source' => is_array($geo) ? (string)($geo['source'] ?? '') : '',
        ];
    }
}
