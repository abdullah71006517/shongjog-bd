<?php
// বাংলা মন্তব্য: API এর উত্তর এখান থেকে যায়। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Controllers;
use Shongjog\Core\{Database, Session, View, Geography};
use Shongjog\Repositories\Queries;
use Shongjog\Services\{GapService, RecommendationService, AllocationService};
use Shongjog\Policies\Policy;

final class ApiController {
    // বাংলা: body এর কাজ এখানে হয়।
    private function body(): array {
        $raw = file_get_contents('php://input') ?: '';
        $json = json_decode($raw, true);
        return is_array($json) ? $json : $_POST;
    }

    // বাংলা: csrf এর কাজ এখানে হয়।
    private function csrf(): void {
        if (!Session::checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? null)) {
            View::errorJson('CSRF', 'Session check failed', 419);
        }
    }

    // বাংলা: rate এর কাজ এখানে হয়।
    private function rate(string $bucket, int $limit = 120): void {
        $window = gmdate('Y-m-d H:i:00');
        $key = $bucket . ':' . ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        try {
            $hits = Database::store()->increment('rate_limits', ['bucket' => $key, 'window_start' => $window], 'hits');
        } catch (\Throwable) {
            $hits = 0;
        }
        if ($hits > $limit) View::errorJson('RATE_LIMITED', 'Too many requests', 429);
    }

    // বাংলা: events এর কাজ এখানে হয়।
    public function events(): void {
        $this->rate('api');
        View::json(Queries::events());
    }

    // বাংলা: mapSummary এর কাজ এখানে হয়।
    public function mapSummary(): void {
        $this->rate('api');
        View::json(Queries::mapData(!Session::user()));
    }

    // বাংলা: shortages এর কাজ এখানে হয়।
    public function shortages(): void {
        $this->rate('api');
        $out = [];
        foreach (Database::all('needs', ['status' => 'approved'], [], 200) as $need) {
            $g = GapService::forNeed((int)$need['id']);
            $out[] = [
                'need_id' => (int)$need['id'],
                'area' => $g['need']['area_name'],
                'item' => $g['need']['item_name'],
                'approved' => $g['approved'],
                'delivered' => $g['delivered'],
                'incoming' => $g['incoming'],
                'gap' => $g['gap'],
                'unit' => $g['need']['unit'],
            ];
        }
        View::json($out);
    }

    /** Home aid ledger figures, same shape the ledger card renders. */
    // বাংলা: ledger এর কাজ এখানে হয়।
    public function ledger(): void {
        $this->rate('api');
        View::json(GapService::ledgerSummary());
    }

    // বাংলা: recommendations এর কাজ এখানে হয়।
    public function recommendations(): void {
        $u = Session::user();
        if (!$u) View::errorJson('UNAUTHORIZED', 'Log in required', 401);
        View::json(RecommendationService::suggestions(10));
    }

    // বাংলা: createIncident এর কাজ এখানে হয়।
    public function createIncident(): void {
        $this->rate('incident', 30);
        $this->csrf();
        try {
            $r = WebController::createIncident($this->body(), null, Session::user());
            View::json($r, 201, 'Incident submitted as unverified');
        } catch (\InvalidArgumentException $e) {
            View::errorJson('VALIDATION', $e->getMessage(), 422);
        }
    }

    // বাংলা: sync এর কাজ এখানে হয়।
    public function sync(): void {
        $this->rate('sync', 60);
        $this->csrf();
        $in = $this->body();
        $uuid = trim((string)($in['client_uuid'] ?? ''));
        if (!$uuid) View::errorJson('VALIDATION', 'client_uuid required', 422);
        $existing = Database::one('sync_records', ['client_uuid' => $uuid]);
        if ($existing) {
            View::json(['client_uuid' => $uuid, 'server_id' => $existing['server_id'], 'status' => 'already_synced']);
        }
        try {
            if (($in['type'] ?? 'incident') !== 'incident') View::errorJson('VALIDATION', 'Unsupported sync type', 422);
            $r = WebController::createIncident($in, null, Session::user());
            if (empty($r['duplicate_sync'])) {
                Database::insert('sync_records', [
                    'client_uuid' => $uuid,
                    'user_id' => Session::user()['id'] ?? null,
                    'record_type' => 'incident',
                    'server_id' => $r['id'] ?? null,
                    'status' => 'synced',
                    'created_at' => now_utc(),
                ]);
            }
            View::json(['client_uuid' => $uuid, 'reference' => $r['reference'], 'tracking_code' => $r['code'], 'status' => 'synced'], 201, 'Synced');
        } catch (\InvalidArgumentException $e) {
            View::errorJson('VALIDATION', $e->getMessage(), 422);
        }
    }

    // বাংলা: createAllocation এর কাজ এখানে হয়।
    public function createAllocation(): void {
        $this->csrf();
        $u = Session::user();
        if (!$u || !Policy::can($u, 'allocation.request')) View::errorJson('FORBIDDEN', 'Forbidden', 403);
        $in = $this->body();
        try {
            $id = AllocationService::request(
                (int)($in['need_id'] ?? 0),
                (int)($in['lot_id'] ?? 0),
                (float)($in['quantity'] ?? 0),
                (int)$u['id'],
                $in['eta'] ?? null,
                $in['idempotency_key'] ?? null
            );
            View::json(['allocation_id' => $id, 'status' => 'requested'], 201);
        } catch (\Throwable $e) {
            View::errorJson('VALIDATION', $e->getMessage(), 422);
        }
    }

    /** Geography counts and cascading picker data. */
    // বাংলা: geographyCounts এর কাজ এখানে হয়।
    public function geographyCounts(): void {
        $this->rate('api');
        View::json([
            'counts' => Geography::counts(),
            'source' => 'nuhil/bangladesh-geocode',
            'licence' => 'BBS geocodes through UN OCHA COD AB under CC BY IGO. Repository MIT.',
        ]);
    }

    // বাংলা: geographyChildren এর কাজ এখানে হয়।
    public function geographyChildren(): void {
        $this->rate('api');
        $parent = isset($_GET['parent_id']) && $_GET['parent_id'] !== '' ? (int)$_GET['parent_id'] : null;
        $rows = Geography::children($parent);
        View::json(array_map(fn(array $row): array => self::areaPayload($row), $rows));
    }

    // বাংলা: geographySearch এর কাজ এখানে হয়।
    public function geographySearch(): void {
        $this->rate('api');
        $rows = Geography::searchUnions((string)($_GET['q'] ?? ''), 20);
        View::json(array_map(fn(array $row): array => self::areaPayload($row), $rows));
    }

    // বাংলা: areaPayload এর কাজ এখানে হয়।
    private static function areaPayload(array $row): array {
        return [
            'id' => (int)$row['id'],
            'level' => $row['level'],
            'name' => $row['name_en'],
            'name_bn' => $row['name_bn'],
            'bbs_code' => $row['bbs_code'] ?? null,
            'path' => $row['path_en'] ?? $row['name_en'],
            'lat' => $row['lat'] ?? null,
            'lng' => $row['lng'] ?? null,
        ];
    }

    // বাংলা: API ঠিক আছে কিনা বলে।
    public function health(): void {
        try {
            Database::store()->ping();
            View::json(['status' => 'ok', 'time_utc' => now_utc(), 'geography' => Geography::counts()]);
        } catch (\Throwable) {
            View::errorJson('DB', 'Database unavailable', 503);
        }
    }
}
