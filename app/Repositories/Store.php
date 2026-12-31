<?php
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
    public function insert(string $collection, array $document): int;
    /** Insert or replace many documents by id. Used for reference data loads. Returns the count written. */
    public function upsertMany(string $collection, array $documents): int;
    public function findOne(string $collection, array $filter = []): ?array;
    /** @return array<int,array> */
    public function find(string $collection, array $filter = [], array $sort = [], int $limit = 0, int $offset = 0): array;
    public function count(string $collection, array $filter = []): int;
    /** Update every matching document. Returns the number modified. */
    public function update(string $collection, array $filter, array $set, array $inc = []): int;
    /**
     * Atomic conditional update of one document, the findOneAndUpdate path.
     * The filter carries the guard, for example a quantity floor.
     * Returns the updated document, or null when no document matched the guard.
     */
    public function updateOneAtomic(string $collection, array $filter, array $set, array $inc = []): ?array;
    /** Delete every matching document. Returns the number deleted. */
    public function delete(string $collection, array $filter): int;
    /** Increment a counter document and return its new value. Atomic upsert. */
    public function increment(string $collection, array $filter, string $field, array $setOnInsert = []): int;
    /** Create collections and indexes from Collections definitions. Safe to repeat. */
    public function ensureCollections(): void;
    /** Run work in a transaction when the deployment supports it, with a plain fallback. */
    public function transaction(callable $work): mixed;
    /** Cheap liveness check. Throws when the store is unreachable. */
    public function ping(): void;
}
