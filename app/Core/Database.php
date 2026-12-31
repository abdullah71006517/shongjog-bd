<?php
declare(strict_types=1);
namespace Shongjog\Core;
use Shongjog\Repositories\{Store, JsonStore};

/**
 * Single entry point to the document store.
 * Production uses the JSON file store. No database server,
 * no installer form and no config edit are needed on cPanel.
 * Tests inject InMemoryStore through setStore before any query runs.
 */
final class Database {
    private static ?Store $store = null;

    public static function store(): Store {
        if (self::$store) return self::$store;
        $cfg = Config::all();
        $path = (string)($cfg['json_database'] ?? '');
        self::$store = new JsonStore($path !== '' ? $path : null);
        return self::$store;
    }

    public static function setStore(?Store $store): void {
        self::$store = $store;
    }

    public static function insert(string $collection, array $document): int {
        return self::store()->insert($collection, $document);
    }

    public static function one(string $collection, array $filter = []): ?array {
        return self::store()->findOne($collection, $filter);
    }

    public static function all(string $collection, array $filter = [], array $sort = [], int $limit = 0): array {
        return self::store()->find($collection, $filter, $sort, $limit);
    }

    public static function count(string $collection, array $filter = []): int {
        return self::store()->count($collection, $filter);
    }

    public static function delete(string $collection, array $filter): int {
        return self::store()->delete($collection, $filter);
    }

    public static function update(string $collection, array $filter, array $set, array $inc = []): int {
        return self::store()->update($collection, $filter, $set, $inc);
    }

    public static function updateOneAtomic(string $collection, array $filter, array $set, array $inc = []): ?array {
        return self::store()->updateOneAtomic($collection, $filter, $set, $inc);
    }

    public static function tx(callable $work): mixed {
        return self::store()->transaction($work);
    }

    /** Sum one numeric field over matching documents. */
    public static function sum(string $collection, array $filter, string $field): float {
        $total = 0.0;
        foreach (self::all($collection, $filter) as $row) {
            $total += (float)($row[$field] ?? 0);
        }
        return $total;
    }
}
