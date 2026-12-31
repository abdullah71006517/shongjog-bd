<?php
// বাংলা মন্তব্য: ডাটা রাখার নিয়ম বা ইন্টারফেস। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Repositories;

/**
 * Document store contract.
 *
 * Production uses JsonStore on a JSON file, so shared cPanel
 * hosting needs no database server at all.
 * Tests and local verification use InMemoryStore with the same semantics.
 *
 * Filters are associative arrays. A value is either a literal for equality
 * or an operator array using $in, $nin, $ne, $gt, $gte, $lt, $lte,
 * $exists. Top level $or and $and take a list of filters.
 * Sort is an associative array of field to 1 or minus 1.
 * Every document carries an integer id.
 */
interface Store {
    /** Insert one document. Assigns the next integer id when id is absent. Returns the id. */
    // বাংলা: নতুন তথ্য যোগ করে।
    public function insert(string $collection, array $document): int;
    /** Insert or replace many documents by id. Used for reference data loads. Returns the count written. */
    // বাংলা: upsertMany এর কাজ এখানে হয়।
    public function upsertMany(string $collection, array $documents): int;
    // বাংলা: একটি তথ্য খোঁজে।
    public function findOne(string $collection, array $filter = []): ?array;
    /** @return array<int,array> */
    // বাংলা: তথ্য খোঁজে।
    public function find(string $collection, array $filter = [], array $sort = [], int $limit = 0, int $offset = 0): array;
    // বাংলা: কয়টি তথ্য আছে গোনে।
    public function count(string $collection, array $filter = []): int;
    /** Update every matching document. Returns the number modified. */
    // বাংলা: তথ্য বদলায়।
    public function update(string $collection, array $filter, array $set, array $inc = []): int;
    /**
     * Atomic conditional update of one document, the findOneAndUpdate path.
     * The filter carries the guard, for example a quantity floor.
     * Returns the updated document, or null when no document matched the guard.
     */
    // বাংলা: updateOneAtomic এর কাজ এখানে হয়।
    public function updateOneAtomic(string $collection, array $filter, array $set, array $inc = []): ?array;
    /** Delete every matching document. Returns the number deleted. */
    // বাংলা: তথ্য মুছে ফেলে।
    public function delete(string $collection, array $filter): int;
    /** Increment a counter document and return its new value. Atomic upsert. */
    // বাংলা: increment এর কাজ এখানে হয়।
    public function increment(string $collection, array $filter, string $field, array $setOnInsert = []): int;
    /** Create collections and indexes from Collections definitions. Safe to repeat. */
    // বাংলা: ensureCollections এর কাজ এখানে হয়।
    public function ensureCollections(): void;
    /** Run work in a transaction when the deployment supports it, with a plain fallback. */
    // বাংলা: সব কাজ একসাথে সফল বা বাতিল করে।
    public function transaction(callable $work): mixed;
    /** Cheap liveness check. Throws when the store is unreachable. */
    // বাংলা: ping এর কাজ এখানে হয়।
    public function ping(): void;
}
