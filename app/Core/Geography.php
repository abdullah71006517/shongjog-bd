<?php
// বাংলা মন্তব্য: বিভাগ জেলা উপজেলা ইউনিয়নের তথ্য এখানে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Core;

/**
 * Real Bangladesh geography from database/geography.json.
 *
 * Source dataset: nuhil/bangladesh-geocode on GitHub. Official names,
 * BBS codes and coordinates come from Bangladesh Bureau of Statistics
 * geocodes published by UN OCHA as the COD AB dataset under CC BY IGO.
 * Bangla names and the union list were collected from bangladesh.gov.bd
 * sources. Repository licence is MIT. Full credit sits on the credits page.
 *
 * Area ids encode the level so one integer works in every form:
 * division 1000000 plus source id, district 2000000 plus source id,
 * upazila 3000000 plus source id, union 4000000 plus source id.
 */
final class Geography {
    private static ?array $data = null;

    // বাংলা: data এর কাজ এখানে হয়।
    public static function data(): array {
        if (self::$data !== null) return self::$data;
        $file = __DIR__ . '/../../database/geography.json';
        $decoded = json_decode((string)file_get_contents($file), true);
        if (!is_array($decoded)) throw new \RuntimeException('Geography data could not be read');
        self::$data = $decoded;
        return self::$data;
    }

    // বাংলা: counts এর কাজ এখানে হয়।
    public static function counts(): array {
        $data = self::data();
        return [
            'divisions' => count($data['divisions']),
            'districts' => count($data['districts']),
            'upazilas' => count($data['upazilas']),
            'unions' => count($data['unions']),
        ];
    }

    // বাংলা: areaId এর কাজ এখানে হয়।
    public static function areaId(string $level, int $sourceId): int {
        return match ($level) {
            'division' => 1000000 + $sourceId,
            'district' => 2000000 + $sourceId,
            'upazila' => 3000000 + $sourceId,
            'union' => 4000000 + $sourceId,
            default => throw new \InvalidArgumentException('Unknown area level'),
        };
    }

    /**
     * Build one area document per division, district, upazila and union.
     * Ancestor names and ids are stored on each document so lists and
     * map cards never need a join across 4540 unions.
     */
    // বাংলা: documents এর কাজ এখানে হয়।
    public static function documents(): array {
        $data = self::data();
        $now = gmdate('Y-m-d H:i:s');
        $divisions = [];
        $districts = [];
        $upazilas = [];
        $documents = [];

        foreach ($data['divisions'] as [$id, $name, $nameBn, $bbs, $lat, $lng]) {
            $doc = [
                'id' => self::areaId('division', (int)$id),
                'level' => 'division',
                'source_id' => (int)$id,
                'parent_id' => null,
                'name_en' => $name,
                'name_bn' => $nameBn,
                'bbs_code' => $bbs ?: null,
                'lat' => $lat,
                'lng' => $lng,
                'division_id' => self::areaId('division', (int)$id),
                'division_name' => $name,
                'district_id' => null,
                'district_name' => null,
                'upazila_id' => null,
                'upazila_name' => null,
                'path_en' => $name,
                'path_bn' => $nameBn,
                'updated_at' => $now,
            ];
            $divisions[(int)$id] = $doc;
            $documents[] = $doc;
        }

        foreach ($data['districts'] as [$id, $divisionId, $name, $nameBn, $bbs, $lat, $lng]) {
            $division = $divisions[(int)$divisionId];
            $doc = [
                'id' => self::areaId('district', (int)$id),
                'level' => 'district',
                'source_id' => (int)$id,
                'parent_id' => $division['id'],
                'name_en' => $name,
                'name_bn' => $nameBn,
                'bbs_code' => $bbs ?: null,
                'lat' => $lat,
                'lng' => $lng,
                'division_id' => $division['id'],
                'division_name' => $division['name_en'],
                'district_id' => self::areaId('district', (int)$id),
                'district_name' => $name,
                'upazila_id' => null,
                'upazila_name' => null,
                'path_en' => $name . ', ' . $division['name_en'],
                'path_bn' => $nameBn . ', ' . $division['name_bn'],
                'updated_at' => $now,
            ];
            $districts[(int)$id] = $doc;
            $documents[] = $doc;
        }

        foreach ($data['upazilas'] as [$id, $districtId, $name, $nameBn, $bbs, $lat, $lng]) {
            $district = $districts[(int)$districtId];
            $doc = [
                'id' => self::areaId('upazila', (int)$id),
                'level' => 'upazila',
                'source_id' => (int)$id,
                'parent_id' => $district['id'],
                'name_en' => $name,
                'name_bn' => $nameBn,
                'bbs_code' => $bbs ?: null,
                'lat' => $lat,
                'lng' => $lng,
                'division_id' => $district['division_id'],
                'division_name' => $district['division_name'],
                'district_id' => $district['id'],
                'district_name' => $district['name_en'],
                'upazila_id' => self::areaId('upazila', (int)$id),
                'upazila_name' => $name,
                'path_en' => $name . ', ' . $district['path_en'],
                'path_bn' => $nameBn . ', ' . $district['path_bn'],
                'updated_at' => $now,
            ];
            $upazilas[(int)$id] = $doc;
            $documents[] = $doc;
        }

        foreach ($data['unions'] as [$id, $upazilaId, $name, $nameBn, $bbs, $lat, $lng]) {
            $upazila = $upazilas[(int)$upazilaId];
            $documents[] = [
                'id' => self::areaId('union', (int)$id),
                'level' => 'union',
                'source_id' => (int)$id,
                'parent_id' => $upazila['id'],
                'name_en' => $name,
                'name_bn' => $nameBn,
                'bbs_code' => $bbs ?: null,
                'lat' => $lat,
                'lng' => $lng,
                'division_id' => $upazila['division_id'],
                'division_name' => $upazila['division_name'],
                'district_id' => $upazila['district_id'],
                'district_name' => $upazila['district_name'],
                'upazila_id' => $upazila['id'],
                'upazila_name' => $upazila['name_en'],
                'path_en' => $name . ', ' . $upazila['path_en'],
                'path_bn' => $nameBn . ', ' . $upazila['path_bn'],
                'updated_at' => $now,
            ];
        }

        return $documents;
    }

    /** Children of one parent area, or all divisions when parent is null. */
    // বাংলা: children এর কাজ এখানে হয়।
    public static function children(?int $parentId): array {
        if ($parentId === null) {
            return Database::all('areas', ['level' => 'division'], ['name_en' => 1]);
        }
        return Database::all('areas', ['parent_id' => $parentId], ['name_en' => 1]);
    }

    /**
     * Search unions by English name, Bangla name or BBS code.
     * Matching runs in the areas collection seeded into the JSON
     * database on first visit, so the picker never ships 4540
     * options to the browser.
     */
    // বাংলা: searchUnions এর কাজ এখানে হয়।
    public static function searchUnions(string $query, int $limit = 20): array {
        $query = trim($query);
        if (mb_strlen($query) < 2) return [];
        $pattern = preg_quote($query, '/');
        $regex = ['$regex' => $pattern, '$options' => 'i'];
        return Database::all('areas', [
            'level' => 'union',
            '$or' => [
                ['name_en' => $regex],
                ['name_bn' => $regex],
                ['bbs_code' => $regex],
                ['path_en' => $regex],
            ],
        ], ['name_en' => 1], max(1, min($limit, 50)));
    }
}
