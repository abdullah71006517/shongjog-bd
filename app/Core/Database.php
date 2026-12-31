<?php
// বাংলা মন্তব্য: JSON ডাটাবেসের সাথে যোগাযোগ এখান থেকে হয়। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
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

    // বাংলা: store এর কাজ এখানে হয়।
    public static function store(): Store {
        if (self::$store) return self::$store;
        $cfg = Config::all();
        $path = (string)($cfg['json_database'] ?? '');
        self::$store = new JsonStore($path !== '' ? $path : null);
        return self::$store;
    }

    // বাংলা: setStore এর কাজ এখানে হয়।
    public static function setStore(?Store $store): void {
        self::$store = $store;
    }

    // বাংলা: নতুন তথ্য যোগ করে।
    public static function insert(string $collection, array $document): int {
        return self::store()->insert($collection, $document);
    }

    // বাংলা: one এর কাজ এখানে হয়।
    public static function one(string $collection, array $filter = []): ?array {
        return self::store()->findOne($collection, $filter);
    }

    // বাংলা: all এর কাজ এখানে হয়।
    public static function all(string $collection, array $filter = [], array $sort = [], int $limit = 0): array {
        return self::store()->find($collection, $filter, $sort, $limit);
    }

    // বাংলা: কয়টি তথ্য আছে গোনে।
    public static function count(string $collection, array $filter = []): int {
        return self::store()->count($collection, $filter);
    }

    // বাংলা: তথ্য মুছে ফেলে।
    public static function delete(string $collection, array $filter): int {
        return self::store()->delete($collection, $filter);
    }

    // বাংলা: তথ্য বদলায়।
    public static function update(string $collection, array $filter, array $set, array $inc = []): int {
        return self::store()->update($collection, $filter, $set, $inc);
    }

    // বাংলা: updateOneAtomic এর কাজ এখানে হয়।
    public static function updateOneAtomic(string $collection, array $filter, array $set, array $inc = []): ?array {
        return self::store()->updateOneAtomic($collection, $filter, $set, $inc);
    }

    // বাংলা: tx এর কাজ এখানে হয়।
    public static function tx(callable $work): mixed {
        return self::store()->transaction($work);
    }

    /** Sum one numeric field over matching documents. */
    // বাংলা: sum এর কাজ এখানে হয়।
    public static function sum(string $collection, array $filter, string $field): float {
        $total = 0.0;
        foreach (self::all($collection, $filter) as $row) {
            $total += (float)($row[$field] ?? 0);
        }
        return $total;
    }
}
