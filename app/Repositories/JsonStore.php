<?php
declare(strict_types=1);
namespace Shongjog\Repositories;
use Shongjog\Core\ReferenceData;

/**
 * JSON file document store for shared cPanel hosting.
 * No MySQL, no MongoDB, no installer form and no config edit:
 * extract the zip, open the site, and the first visit seeds
 * database/data.json with geography, items, users and operations records.
 * Every later write is file locked and atomically replaced,
 * so concurrent users cannot corrupt the JSON file.
 */
final class JsonStore implements Store {
    private InMemoryStore $inner;
    private string $file;
    private mixed $lockHandle = null;
    private int $txDepth = 0;
    private bool $dirty = false;

    public function __construct(?string $file = null) {
        $this->file = $file ?: __DIR__ . '/../../database/data.json';
        $dir = dirname($this->file);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Database folder could not be created. Set the database folder permission to 755, or 775 if your host requires it.');
        }
        $lockFile = $dir . '/.data.lock';
        $this->lockHandle = fopen($lockFile, 'c');
        if ($this->lockHandle === false || !flock($this->lockHandle, LOCK_EX)) {
            throw new \RuntimeException('Database lock could not be opened. Set the database folder permission to 755, or 775 if your host requires it.');
        }
        $this->inner = new InMemoryStore();
        if (is_file($this->file) && filesize($this->file) > 2) {
            $state = json_decode((string)file_get_contents($this->file), true);
            if (!is_array($state) || !isset($state['data']) || !is_array($state['data'])) {
                throw new \RuntimeException('database/data.json is damaged. Restore a backup copy, or delete the file and reload to restore the shipped operations data.');
            }
            $this->inner->importState($state);
            $this->inner->ensureCollections();
            if ($this->inner->count('users') === 0) $this->seed();
        } else {
            $this->seed();
        }
    }

    public function __destruct() {
        if ($this->lockHandle) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
            $this->lockHandle = null;
        }
    }

    private function seed(): void {
        $seedFile = dirname($this->file) . '/seed.json';
        if (is_file($seedFile)) {
            $state = json_decode((string)file_get_contents($seedFile), true);
            if (is_array($state) && isset($state['data']) && is_array($state['data'])) {
                $this->inner->importState($state);
                $this->inner->ensureCollections();
                if ($this->inner->count('users') > 0) { $this->save(); return; }
            }
        }
        $this->inner->ensureCollections();
        ReferenceData::install($this, 'System Admin', 'admin@shongjog.org.bd', 'Admin@2026');
        $this->save();
    }

    private function save(): void {
        $json = json_encode($this->inner->exportState(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) throw new \RuntimeException('Database could not be encoded as JSON.');
        $tmp = $this->file . '.tmp.' . getmypid();
        if (file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new \RuntimeException('Database file could not be written. Set the database folder permission to 755, or 775 if your host requires it.');
        }
        @chmod($tmp, 0644);
        if (!rename($tmp, $this->file)) {
            @unlink($tmp);
            throw new \RuntimeException('Database file could not be replaced. Check database folder permission.');
        }
        @chmod($this->file, 0644);
        $this->dirty = false;
    }

    private function changed(): void {
        $this->dirty = true;
        if ($this->txDepth === 0) $this->save();
    }

    public function insert(string $collection, array $document): int {
        $id = $this->inner->insert($collection, $document);
        $this->changed();
        return $id;
    }
    public function upsertMany(string $collection, array $documents): int {
        $n = $this->inner->upsertMany($collection, $documents);
        $this->changed();
        return $n;
    }
    public function findOne(string $collection, array $filter = []): ?array {
        return $this->inner->findOne($collection, $filter);
    }
    public function find(string $collection, array $filter = [], array $sort = [], int $limit = 0, int $offset = 0): array {
        return $this->inner->find($collection, $filter, $sort, $limit, $offset);
    }
    public function count(string $collection, array $filter = []): int {
        return $this->inner->count($collection, $filter);
    }
    public function update(string $collection, array $filter, array $set, array $inc = []): int {
        $n = $this->inner->update($collection, $filter, $set, $inc);
        if ($n > 0) $this->changed();
        return $n;
    }
    public function updateOneAtomic(string $collection, array $filter, array $set, array $inc = []): ?array {
        $row = $this->inner->updateOneAtomic($collection, $filter, $set, $inc);
        if ($row !== null) $this->changed();
        return $row;
    }
    public function delete(string $collection, array $filter): int {
        $n = $this->inner->delete($collection, $filter);
        if ($n > 0) $this->changed();
        return $n;
    }
    public function increment(string $collection, array $filter, string $field, array $setOnInsert = []): int {
        $value = $this->inner->increment($collection, $filter, $field, $setOnInsert);
        $this->changed();
        return $value;
    }
    public function ensureCollections(): void {
        $this->inner->ensureCollections();
    }
    public function transaction(callable $work): mixed {
        $this->txDepth++;
        try {
            $result = $this->inner->transaction($work);
        } catch (\Throwable $e) {
            $this->txDepth--;
            $this->dirty = false;
            throw $e;
        }
        $this->txDepth--;
        if ($this->txDepth === 0 && $this->dirty) $this->save();
        return $result;
    }
    public function ping(): void {
        if (!is_file($this->file)) throw new \RuntimeException('JSON database file is missing.');
    }
}
