<?php
// বাংলা মন্তব্য: টেস্টের জন্য মেমোরিতে ডাটা রাখে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Repositories;
use Shongjog\Core\Collections;

/**
 * In memory document store. JsonStore wraps it for production
 * persistence, and tests use it directly.
 */
final class InMemoryStore implements Store {
    /** @var array<string,array<int,array>> collection to id to document */
    private array $data = [];
    /** @var array<string,int> */
    private array $sequences = [];

    // বাংলা: নতুন তথ্য যোগ করে।
    public function insert(string $collection, array $document): int {
        if (!isset($document['id']) || $document['id'] === null) {
            $document['id'] = $this->nextId($collection);
        }
        $document['id'] = (int)$document['id'];
        $this->sequences[$collection] = max($this->sequences[$collection] ?? 0, $document['id']);
        if (isset($this->data[$collection][$document['id']])) {
            throw new \RuntimeException('Duplicate id in ' . $collection);
        }
        $this->checkUnique($collection, $document, null);
        $this->data[$collection][$document['id']] = $document;
        return $document['id'];
    }

    // বাংলা: upsertMany এর কাজ এখানে হয়।
    public function upsertMany(string $collection, array $documents): int {
        $written = 0;
        foreach ($documents as $document) {
            $id = (int)$document['id'];
            $this->sequences[$collection] = max($this->sequences[$collection] ?? 0, $id);
            $this->data[$collection][$id] = $document;
            $written++;
        }
        return $written;
    }

    // বাংলা: একটি তথ্য খোঁজে।
    public function findOne(string $collection, array $filter = []): ?array {
        $rows = $this->find($collection, $filter, [], 1);
        return $rows[0] ?? null;
    }

    // বাংলা: তথ্য খোঁজে।
    public function find(string $collection, array $filter = [], array $sort = [], int $limit = 0, int $offset = 0): array {
        $rows = [];
        foreach ($this->data[$collection] ?? [] as $document) {
            if (self::matches($document, $filter)) $rows[] = $document;
        }
        if ($sort) {
            usort($rows, function (array $a, array $b) use ($sort): int {
                foreach ($sort as $field => $direction) {
                    $cmp = self::compare($a[$field] ?? null, $b[$field] ?? null);
                    if ($cmp !== 0) return $direction < 0 ? -$cmp : $cmp;
                }
                return self::compare($a['id'] ?? null, $b['id'] ?? null);
            });
        }
        if ($offset > 0) $rows = array_slice($rows, $offset);
        if ($limit > 0) $rows = array_slice($rows, 0, $limit);
        return array_values($rows);
    }

    // বাংলা: কয়টি তথ্য আছে গোনে।
    public function count(string $collection, array $filter = []): int {
        $n = 0;
        foreach ($this->data[$collection] ?? [] as $document) {
            if (self::matches($document, $filter)) $n++;
        }
        return $n;
    }

    // বাংলা: তথ্য বদলায়।
    public function update(string $collection, array $filter, array $set, array $inc = []): int {
        $modified = 0;
        foreach ($this->data[$collection] ?? [] as $id => $document) {
            if (!self::matches($document, $filter)) continue;
            $next = self::apply($document, $set, $inc);
            if ($next !== $document) {
                $this->checkUnique($collection, $next, $id);
                $this->data[$collection][$id] = $next;
                $modified++;
            }
        }
        return $modified;
    }

    // বাংলা: updateOneAtomic এর কাজ এখানে হয়।
    public function updateOneAtomic(string $collection, array $filter, array $set, array $inc = []): ?array {
        foreach ($this->data[$collection] ?? [] as $id => $document) {
            if (!self::matches($document, $filter)) continue;
            $next = self::apply($document, $set, $inc);
            $this->checkUnique($collection, $next, $id);
            $this->data[$collection][$id] = $next;
            return $next;
        }
        return null;
    }

    // বাংলা: তথ্য মুছে ফেলে।
    public function delete(string $collection, array $filter): int {
        $deleted = 0;
        foreach ($this->data[$collection] ?? [] as $id => $document) {
            if (self::matches($document, $filter)) { unset($this->data[$collection][$id]); $deleted++; }
        }
        return $deleted;
    }

    // বাংলা: increment এর কাজ এখানে হয়।
    public function increment(string $collection, array $filter, string $field, array $setOnInsert = []): int {
        $existing = $this->findOne($collection, $filter);
        if ($existing) {
            $updated = $this->updateOneAtomic($collection, ['id' => $existing['id']], [], [$field => 1]);
            return (int)$updated[$field];
        }
        $document = array_merge($filter, $setOnInsert, [$field => 1]);
        $this->insert($collection, $document);
        return 1;
    }

    // বাংলা: ensureCollections এর কাজ এখানে হয়।
    public function ensureCollections(): void {
        foreach (Collections::names() as $name) {
            $this->data[$name] ??= [];
        }
    }

    // বাংলা: সব কাজ একসাথে সফল বা বাতিল করে।
    public function transaction(callable $work): mixed {
        $snapshotData = $this->data;
        $snapshotSequences = $this->sequences;
        try {
            return $work();
        } catch (\Throwable $e) {
            $this->data = $snapshotData;
            $this->sequences = $snapshotSequences;
            throw $e;
        }
    }

    // বাংলা: ping এর কাজ এখানে হয়।
    public function ping(): void {
    }

    /** State export for local verification harnesses. Not used in production. */
    // বাংলা: exportState এর কাজ এখানে হয়।
    public function exportState(): array {
        return ['data' => $this->data, 'sequences' => $this->sequences];
    }

    // বাংলা: importState এর কাজ এখানে হয়।
    public function importState(array $state): void {
        $this->data = $state['data'] ?? [];
        $this->sequences = $state['sequences'] ?? [];
    }

    // বাংলা: nextId এর কাজ এখানে হয়।
    private function nextId(string $collection): int {
        $this->sequences[$collection] = ($this->sequences[$collection] ?? 0) + 1;
        return $this->sequences[$collection];
    }

    // বাংলা: checkUnique এর কাজ এখানে হয়।
    private function checkUnique(string $collection, array $document, ?int $ignoreId): void {
        $definitions = Collections::definitions();
        foreach ($definitions[$collection]['indexes'] ?? [] as $index) {
            if (empty($index['unique'])) continue;
            $fields = array_keys($index['keys']);
            $values = [];
            $allNull = true;
            foreach ($fields as $field) {
                $values[$field] = $document[$field] ?? null;
                if ($values[$field] !== null) $allNull = false;
            }
            if ($allNull && !empty($index['sparse'])) continue;
            foreach ($this->data[$collection] ?? [] as $id => $other) {
                if ($ignoreId !== null && $id === $ignoreId) continue;
                $same = true;
                foreach ($fields as $field) {
                    if (!self::equals($other[$field] ?? null, $values[$field])) { $same = false; break; }
                }
                if ($same) throw new \RuntimeException('Duplicate value for unique index on ' . $collection . ' (' . implode(', ', $fields) . ')');
            }
        }
    }

    // বাংলা: apply এর কাজ এখানে হয়।
    private static function apply(array $document, array $set, array $inc): array {
        foreach ($set as $field => $value) $document[$field] = $value;
        foreach ($inc as $field => $value) $document[$field] = ($document[$field] ?? 0) + $value;
        return $document;
    }

    // বাংলা: matches এর কাজ এখানে হয়।
    public static function matches(array $document, array $filter): bool {
        foreach ($filter as $field => $condition) {
            if ($field === '$or') {
                $any = false;
                foreach ($condition as $sub) if (self::matches($document, $sub)) { $any = true; break; }
                if (!$any) return false;
                continue;
            }
            if ($field === '$and') {
                foreach ($condition as $sub) if (!self::matches($document, $sub)) return false;
                continue;
            }
            $value = $document[$field] ?? null;
            if (is_array($condition) && self::isOperatorArray($condition)) {
                foreach ($condition as $operator => $operand) {
                    $ok = match ($operator) {
                        '$in' => self::inList($value, $operand),
                        '$nin' => !self::inList($value, $operand),
                        '$ne' => !self::equals($value, $operand),
                        '$gt' => self::compare($value, $operand) > 0,
                        '$gte' => self::compare($value, $operand) >= 0,
                        '$lt' => self::compare($value, $operand) < 0,
                        '$lte' => self::compare($value, $operand) <= 0,
                        '$exists' => array_key_exists($field, $document) === (bool)$operand,
                        '$regex' => self::regexMatch($value, (string)$operand, (string)($condition['$options'] ?? '')),
                        '$options' => true,
                        default => throw new \InvalidArgumentException('Unsupported operator ' . $operator),
                    };
                    if (!$ok) return false;
                }
                continue;
            }
            if (!self::equals($value, $condition)) return false;
        }
        return true;
    }

    // বাংলা: regexMatch এর কাজ এখানে হয়।
    private static function regexMatch(mixed $value, string $pattern, string $options): bool {
        if (!is_string($value) && !is_numeric($value)) return false;
        $flags = str_contains($options, 'i') ? 'iu' : 'u';
        return preg_match('~' . str_replace('~', '\\~', $pattern) . '~' . $flags, (string)$value) === 1;
    }

    // বাংলা: isOperatorArray এর কাজ এখানে হয়।
    private static function isOperatorArray(array $condition): bool {
        foreach (array_keys($condition) as $key) {
            if (is_string($key) && str_starts_with($key, '$')) return true;
        }
        return false;
    }

    // বাংলা: inList এর কাজ এখানে হয়।
    private static function inList(mixed $value, array $list): bool {
        foreach ($list as $item) if (self::equals($value, $item)) return true;
        return false;
    }

    // বাংলা: equals এর কাজ এখানে হয়।
    private static function equals(mixed $a, mixed $b): bool {
        if (is_numeric($a) && is_numeric($b) && !is_string($a) && !is_string($b)) return (float)$a === (float)$b;
        if (is_numeric($a) && is_numeric($b) && (is_int($a) || is_float($a) || is_int($b) || is_float($b))) return (float)$a === (float)$b;
        return $a === $b;
    }

    // বাংলা: compare এর কাজ এখানে হয়।
    private static function compare(mixed $a, mixed $b): int {
        if ($a === null && $b === null) return 0;
        if ($a === null) return -1;
        if ($b === null) return 1;
        if (is_numeric($a) && is_numeric($b)) return (float)$a <=> (float)$b;
        return strcmp((string)$a, (string)$b) <=> 0;
    }
}
