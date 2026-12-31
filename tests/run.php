<?php
// বাংলা মন্তব্য: সব টেস্ট এখানে, php tests/run.php দিলে চলবে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
/**
 * Acceptance tests: php tests/run.php
 *
 * Runs against InMemoryStore, which JsonStore wraps in production.
 * Production uses the JSON file database. The scenario
 * figures below are test fixtures created inside this file only.
 * Nothing here is loaded by the installer.
 */
require __DIR__ . '/../app/bootstrap.php';

use Shongjog\Core\{Database, Geography, ReferenceData, Collections, Config};
use Shongjog\Repositories\{InMemoryStore, JsonStore, Queries};
use Shongjog\Services\{GapService, AllocationService, RecommendationService, TotpService, PresentationService, AuditService};
use Shongjog\Policies\Policy;
use Shongjog\Controllers\WebController;

$store = new InMemoryStore();
Database::setStore($store);

$pass = 0;
$fail = 0;
function check(string $name, bool $cond, string $detail = ''): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "PASS  $name\n"; }
    else { $fail++; echo "FAIL  $name  $detail\n"; }
}
function throws(callable $fn): bool {
    try { $fn(); return false; } catch (Throwable) { return true; }
}

// Geography reference data
$counts = Geography::counts();
check('Geography counts are 8 divisions, 64 districts, 495 upazilas, 4540 unions',
    $counts === ['divisions' => 8, 'districts' => 64, 'upazilas' => 495, 'unions' => 4540],
    json_encode($counts));
$documents = Geography::documents();
$byId = [];
foreach ($documents as $doc) $byId[$doc['id']] = $doc;
$orphans = 0;
foreach ($documents as $doc) {
    if ($doc['parent_id'] !== null && !isset($byId[$doc['parent_id']])) $orphans++;
}
check('Geography hierarchy has no orphan areas', $orphans === 0 && count($documents) === 5107);
$unions = array_filter($documents, fn($d) => $d['level'] === 'union');
$withBbs = count(array_filter($unions, fn($d) => !empty($d['bbs_code'])));
$withCoords = count(array_filter($unions, fn($d) => $d['lat'] !== null && $d['lng'] !== null));
check('Union BBS codes and coordinates cover 4390 unions', $withBbs === 4390 && $withCoords === 4390, "$withBbs $withCoords");
check('Union area ids sit in the union range', Geography::areaId('union', 1) === 4000001 && Geography::areaId('division', 6) === 1000006);

// Install path: reference data plus one administrator, operations empty
$summary = ReferenceData::install($store, 'Test Admin', 'admin@example.org', 'TestAdminPass1');
check('Installer loads geography and item taxonomy', $summary['areas'] === 5107 && $summary['items'] === 6);
check('Operational collections start empty',
    Database::count('needs') === 0 && Database::count('incidents') === 0
    && Database::count('organizations') === 0 && Database::count('allocations') === 0
    && Database::count('events') === 0 && Database::count('offers') === 0);
check('Installer creates exactly one account, the administrator',
    Database::count('users') === 1 && Database::one('users')['role'] === 'admin');
$admin = Database::one('users', ['email' => 'admin@example.org']);
check('Administrator password is hashed and verifies',
    password_verify('TestAdminPass1', $admin['password_hash']) && !str_contains($admin['password_hash'], 'TestAdminPass1'));

// Picker data
$divisions = Geography::children(null);
$dhaka = Database::one('areas', ['level' => 'division', 'name_en' => 'Dhaka']);
$dhakaDistricts = Geography::children((int)$dhaka['id']);
$oneUpazila = Database::one('areas', ['level' => 'upazila', 'name_en' => 'Savar']);
$savarUnions = Geography::children((int)$oneUpazila['id']);
check('Picker cascade returns divisions, then districts, then unions',
    count($divisions) === 8 && count($dhakaDistricts) === 13 && count($savarUnions) > 0 && count($savarUnions) < 100,
    count($divisions) . ' ' . count($dhakaDistricts) . ' ' . count($savarUnions));
$search = Geography::searchUnions('Subil');
$searchBbs = Geography::searchUnions('BD20194095');
check('Union search works by name and by BBS code',
    count($search) >= 1 && $search[0]['name_en'] === 'Subil' && count($searchBbs) === 1);

// Test fixtures for the acceptance scenario
$now = gmdate('Y-m-d H:i:s');
$unionA = (int)$search[0]['id'];
$orgId = Database::insert('organizations', [
    'name' => 'Test Relief Org', 'type' => 'ngo', 'status' => 'verified',
    'contact_email' => 'org@example.org', 'service_area' => 'Cumilla', 'sectors' => 'WASH',
    'verified_until' => date('Y-m-d', strtotime('+1 year')), 'created_at' => $now,
]);
$mkUser = function (string $role, ?int $org = null) use ($now): int {
    return Database::insert('users', [
        'name' => 'Test ' . $role, 'email' => $role . '@example.org', 'phone' => null,
        'password_hash' => password_hash('TestPass1234', PASSWORD_DEFAULT), 'role' => $role,
        'org_id' => $org, 'area_id' => null, 'lang' => 'en', 'mfa_secret' => null,
        'mfa_enabled' => 0, 'status' => 'active', 'created_at' => $now,
    ]);
};
$users = [
    'command' => $mkUser('command'),
    'responder' => $mkUser('responder'),
    'ngo' => $mkUser('ngo', $orgId),
    'volunteer' => $mkUser('volunteer', $orgId),
];
$eventId = Database::insert('events', [
    'title' => 'Test flood event', 'hazard' => 'flood', 'status' => 'active', 'area_id' => $unionA,
    'starts_at' => $now, 'source' => 'Test fixture', 'owner_id' => $users['command'],
    'description' => 'Fixture event for acceptance tests.', 'created_at' => $now, 'updated_at' => $now,
]);
$waterItem = Database::one('items', ['code' => 'water_kit']);
$needWater = Database::insert('needs', [
    'event_id' => $eventId, 'area_id' => $unionA, 'item_id' => (int)$waterItem['id'],
    'quantity' => 800, 'unit' => 'kits', 'priority' => 'critical',
    'deadline' => date('Y-m-d', strtotime('+5 days')), 'status' => 'approved',
    'assessor_id' => $users['responder'], 'affected_households' => 640, 'affected_population' => 2600,
    'evidence_note' => 'Fixture assessment', 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
]);
$warehouseId = Database::insert('warehouses', [
    'org_id' => $orgId, 'name' => 'Test warehouse', 'area_id' => $unionA,
    'lat' => null, 'lng' => null, 'created_at' => $now,
]);
$lotWater = Database::insert('inventory_lots', [
    'org_id' => $orgId, 'warehouse_id' => $warehouseId, 'item_id' => (int)$waterItem['id'],
    'quantity_available' => 0, 'quantity_reserved' => 0, 'unit' => 'kits',
    'expiry_date' => date('Y-m-d', strtotime('+180 days')), 'condition_status' => 'good',
    'created_at' => $now, 'updated_at' => $now,
]);
Database::insert('offers', [
    'org_id' => $orgId, 'item_id' => (int)$waterItem['id'], 'quantity' => 300, 'unit' => 'kits',
    'status' => 'pledged', 'available_until' => date('Y-m-d', strtotime('+7 days')),
    'note' => 'Fixture pledge', 'created_at' => $now,
]);
$allocWater = Database::insert('allocations', [
    'need_id' => $needWater, 'lot_id' => $lotWater, 'org_id' => $orgId, 'quantity' => 500,
    'status' => 'in_transit', 'requested_by' => $users['ngo'], 'approved_by' => $users['command'],
    'eta' => date('Y-m-d', strtotime('+1 day')), 'carrier' => 'Test carrier',
    'dispatch_ref' => 'DSP-TEST01', 'dispatched_qty' => 500, 'idempotency_key' => null,
    'created_at' => $now, 'updated_at' => $now,
]);
Database::insert('delivery_receipts', [
    'allocation_id' => $allocWater, 'received_qty' => 350, 'status' => 'verified_delivered',
    'received_by' => $users['responder'], 'verified_by' => $users['command'],
    'evidence_note' => 'Fixture signed receipt', 'idempotency_key' => null,
    'created_at' => $now, 'verified_at' => $now,
]);

// Gap rules
$g = GapService::forNeed($needWater);
check('AT-03 gap 800 minus 350 minus 150 equals 300',
    $g['approved'] == 800 && $g['delivered'] == 350 && $g['incoming'] == 150 && $g['gap'] == 300,
    json_encode($g));
check('AT-04 pledge 300 does not reduce gap', $g['pledged_not_counted'] == 300 && $g['gap'] == 300);
check('AT-05 dispatched remainder tracked as incoming separately', $g['incoming'] == 150 && $g['delivered'] == 350);
check('AT-07 partial delivery: 350 of 500 verified, 150 outstanding', $g['delivered'] == 350);
check('Gap formula floor at zero', GapService::calculate(100, 80, 50) == 0.0);
check('Gap formula example 800, 500, 0 equals 300', GapService::calculate(800, 500, 0) == 300.0);

// Incidents
$r = WebController::createIncident(['area_id' => $unionA, 'category' => 'flood', 'description' => 'Test report'], null, null);
$inc = Database::one('incidents', ['reference' => $r['reference']]);
check('AT-01 incident gets reference, starts unverified, uses real union coordinates',
    $inc && $inc['status'] === 'submitted' && abs((float)$inc['lat'] - 23.619451) < 0.0001);
check('AT-01 invalid coordinates rejected',
    throws(fn() => WebController::createIncident(['area_id' => $unionA, 'category' => 'flood', 'description' => 'x', 'lat' => '999', 'lng' => '91'], null, null)));
check('AT-01 empty description rejected',
    throws(fn() => WebController::createIncident(['area_id' => $unionA, 'category' => 'flood', 'description' => ''], null, null)));
check('AT-01 unknown area rejected',
    throws(fn() => WebController::createIncident(['area_id' => 4999999, 'category' => 'flood', 'description' => 'x'], null, null)));

// Map data
$map = Queries::mapData(true);
check('AT-02 map areas and legend data present with real path',
    count($map['areas']) >= 1 && isset($map['areas'][0]['gap']) && str_contains($map['areas'][0]['path'], 'Cumilla'));
$publicIncident = $map['incidents'][0] ?? [];
check('AT-02 public map coarsens coordinates and hides detail',
    !isset($publicIncident['reporter_contact'])
    && ($publicIncident['description'] ?? '') === 'Public view. Details are restricted.'
    && abs(($publicIncident['lat'] ?? 0) * 100 - round(($publicIncident['lat'] ?? 0) * 100)) < 0.001);

// Over allocation guard
$blanketItem = Database::one('items', ['code' => 'blanket']);
$needBlanket = Database::insert('needs', [
    'event_id' => $eventId, 'area_id' => $unionA, 'item_id' => (int)$blanketItem['id'],
    'quantity' => 100, 'unit' => 'units', 'priority' => 'high',
    'deadline' => date('Y-m-d', strtotime('+5 days')), 'status' => 'approved',
    'assessor_id' => $users['responder'], 'affected_households' => null, 'affected_population' => null,
    'evidence_note' => null, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
]);
$lotBlanket = Database::insert('inventory_lots', [
    'org_id' => $orgId, 'warehouse_id' => $warehouseId, 'item_id' => (int)$blanketItem['id'],
    'quantity_available' => 80, 'quantity_reserved' => 0, 'unit' => 'units',
    'expiry_date' => null, 'condition_status' => 'good', 'created_at' => $now, 'updated_at' => $now,
]);
$big = AllocationService::request($needBlanket, $lotBlanket, 1080, $users['ngo']);
check('AT-06 over allocation reservation blocked',
    throws(fn() => AllocationService::approveAndReserve($big, $users['command'])));
$lotAfter = Database::one('inventory_lots', ['id' => $lotBlanket]);
check('AT-06 stock unchanged after blocked reservation', (float)$lotAfter['quantity_available'] == 80.0);

// Full lifecycle
$alloc = AllocationService::request($needBlanket, $lotBlanket, 80, $users['ngo'], date('Y-m-d', strtotime('+1 day')), 'test-idem-1');
$allocAgain = AllocationService::request($needBlanket, $lotBlanket, 80, $users['ngo'], null, 'test-idem-1');
check('Idempotency: same key returns same allocation', $alloc === $allocAgain);
$g2 = GapService::forNeed($needBlanket);
check('Requested allocation does not reduce gap', $g2['gap'] == 100);
AllocationService::approveAndReserve($alloc, $users['command']);
$g2 = GapService::forNeed($needBlanket);
check('Reserved stock does not reduce gap', $g2['gap'] == 100 && $g2['incoming'] == 0);
$lotReserved = Database::one('inventory_lots', ['id' => $lotBlanket]);
check('Atomic reservation moved quantity to reserved',
    (float)$lotReserved['quantity_available'] == 0.0 && (float)$lotReserved['quantity_reserved'] == 80.0);
AllocationService::dispatch($alloc, $users['ngo'], 'Test carrier', date('Y-m-d', strtotime('+1 day')));
$g2 = GapService::forNeed($needBlanket);
check('AT-05 dispatched counts as incoming 80, gap 20', $g2['incoming'] == 80 && $g2['gap'] == 20, json_encode($g2));
$receipt = AllocationService::receive($alloc, 50, $users['responder'], 'signed');
$g2 = GapService::forNeed($needBlanket);
check('Unverified receipt does not count as delivered', $g2['delivered'] == 0);
check('Receipt exceeding dispatched rejected',
    throws(fn() => AllocationService::receive($alloc, 100, $users['responder'])));
check('Zero and negative receipt rejected',
    throws(fn() => AllocationService::receive($alloc, 0, $users['responder']))
    && throws(fn() => AllocationService::receive($alloc, -5, $users['responder'])));
AllocationService::verifyReceipt($receipt, $users['command']);
$g2 = GapService::forNeed($needBlanket);
check('AT-07 verified partial: delivered 50, incoming 30, gap 20',
    $g2['delivered'] == 50 && $g2['incoming'] == 30 && $g2['gap'] == 20, json_encode($g2));

// RBAC
check('AT-08 NGO cannot approve allocations', !Policy::can(['role' => 'ngo', 'org_id' => $orgId], 'allocation.approve'));
check('AT-08 NGO cannot manage other org stock', !Policy::can(['role' => 'ngo', 'org_id' => 999], 'inventory.manage', ['org_id' => $orgId]));
check('AT-08 volunteer cannot verify delivery', !Policy::can(['role' => 'volunteer'], 'delivery.verify'));
check('AT-08 public cannot view audit', !Policy::can(['role' => 'public'], 'audit.view'));
check('AT-08 command can approve', Policy::can(['role' => 'command'], 'allocation.approve'));

// Offline sync dedupe
$uuid = 'test-uuid-' . bin2hex(random_bytes(4));
$a = WebController::createIncident(['area_id' => $unionA, 'category' => 'water', 'description' => 'offline draft', 'client_uuid' => $uuid], null, null);
$b = WebController::createIncident(['area_id' => $unionA, 'category' => 'water', 'description' => 'offline draft', 'client_uuid' => $uuid], null, null);
check('AT-09 offline sync dedupes by client_uuid', $a['reference'] === $b['reference']);

// Freshness
check('AT-10 stale detection', is_stale(gmdate('Y-m-d H:i:s', time() - 72 * 3600)) && !is_stale(gmdate('Y-m-d H:i:s')));

// Suggestions
Database::insert('inventory_lots', [
    'org_id' => $orgId, 'warehouse_id' => $warehouseId, 'item_id' => (int)$waterItem['id'],
    'quantity_available' => 120, 'quantity_reserved' => 0, 'unit' => 'kits',
    'expiry_date' => date('Y-m-d', strtotime('+90 days')), 'condition_status' => 'good',
    'created_at' => $now, 'updated_at' => $now,
]);
$before = Database::count('allocations');
$recs = RecommendationService::suggestions(5);
$after = Database::count('allocations');
check('AT-11 suggestion explains why and requires human approval',
    count($recs) > 0 && str_contains($recs[0]['why'], 'Human approval') && $recs[0]['requires_human_approval'] === true);
check('AT-11 suggestion creates no allocation or dispatch', $before === $after);

// Accountability figures
Database::update('incidents', ['reference' => $r['reference']], ['status' => 'verified']);
$stats = Queries::stats();
check('AT-12 report stats separate verified from reported',
    $stats['verified_incidents'] >= 1 && $stats['incidents'] > $stats['verified_incidents']);

// Security and store semantics
check('Passwords stored hashed', str_starts_with($admin['password_hash'], '$2y$') || str_starts_with($admin['password_hash'], '$argon'));
check('Injection string treated as data and rejected',
    throws(fn() => WebController::createIncident(['area_id' => '1 OR 1=1', 'category' => 'flood', 'description' => 'x'], null, null)));
check('Expired stock cannot be allocated', throws(function () use ($needBlanket, $orgId, $blanketItem, $now, $users) {
    $expired = Database::insert('inventory_lots', [
        'org_id' => $orgId, 'warehouse_id' => null, 'item_id' => (int)$blanketItem['id'],
        'quantity_available' => 10, 'quantity_reserved' => 0, 'unit' => 'units',
        'expiry_date' => '2020-01-01', 'condition_status' => 'good',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    AllocationService::request($needBlanket, $expired, 10, $users['ngo']);
}));
check('Mismatched item cannot satisfy need',
    throws(fn() => AllocationService::request($needBlanket, $lotWater, 10, $users['ngo'])));
check('Audit trail recorded actions', Database::count('audit_events') >= 5);
check('Unique email index enforced by store', throws(function () use ($now) {
    Database::insert('users', [
        'name' => 'Copy', 'email' => 'admin@example.org', 'password_hash' => 'x', 'role' => 'public',
        'org_id' => null, 'area_id' => null, 'lang' => 'en', 'mfa_secret' => null, 'mfa_enabled' => 0,
        'status' => 'active', 'created_at' => $now,
    ]);
}));
$hits1 = $store->increment('rate_limits', ['bucket' => 'test:127.0.0.1', 'window_start' => '2026-12-31 00:00:00'], 'hits');
$hits2 = $store->increment('rate_limits', ['bucket' => 'test:127.0.0.1', 'window_start' => '2026-12-31 00:00:00'], 'hits');
check('Rate limit counter increments atomically', $hits1 === 1 && $hits2 === 2);
$secret = TotpService::secret();
check('MFA secret generated and wrong code rejected', strlen($secret) >= 16 && !TotpService::verify($secret, '000000'));
$beforeTx = Database::count('tasks');
throws(function () use ($now) {
    Database::tx(function () use ($now) {
        Database::insert('tasks', [
            'event_id' => null, 'area_id' => null, 'title' => 'Rollback task', 'description' => null,
            'assignee_id' => null, 'org_id' => null, 'status' => 'open', 'priority' => 'medium',
            'due_at' => null, 'safety_note' => null, 'created_by' => null,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        throw new RuntimeException('force rollback');
    });
});
check('Transaction rolls back on failure', Database::count('tasks') === $beforeTx);
$collectionsJson = json_decode((string)file_get_contents(__DIR__ . '/../database/collections.json'), true);
check('Collection definitions file matches code definitions',
    ($collectionsJson['collections'] ?? null) == Collections::definitions());
$configExample = (string)file_get_contents(__DIR__ . '/../config/config.example.php');
check('Config example is JSON database, no credentials needed',
    str_contains($configExample, 'json_database') && !str_contains($configExample, 'mongodb'));

// Ledger endpoint figures, district poster and presentation data.
// A fresh store proves the shipped empty state, then the admin
// presentation action, then removal back to honest zero.
$store2 = new InMemoryStore();
Database::setStore($store2);
ReferenceData::install($store2, 'Presentation Admin', 'presenter@example.org', 'PresenterPass1');
$presenter = Database::one('users', ['email' => 'presenter@example.org']);
$ledger0 = GapService::ledgerSummary();
check('Ledger endpoint figures are honest zero on empty data',
    $ledger0['approvedNeed'] == 0 && $ledger0['verifiedDelivered'] == 0
    && $ledger0['qualifyingIncoming'] == 0 && $ledger0['pledged'] == 0 && $ledger0['gap'] == 0
    && $ledger0['source'] === 'backend', json_encode($ledger0));
$poster0 = Queries::posterData();
check('District poster has 64 neutral districts and 8 divisions on empty data',
    $poster0['total'] === 64 && $poster0['withRecords'] === 0 && count($poster0['divisions']) === 8
    && count(array_filter($poster0['shapes'], fn($sh) => $sh['status'] === 'none')) === 64);
check('Presentation data is absent before the admin action', !PresentationService::exists());

$created = PresentationService::create((int)$presenter['id']);
check('Presentation action creates the linked record set',
    $created['created'] === true
    && Database::count('events', ['source' => 'presentation']) === 1
    && Database::count('organizations', ['source' => 'presentation', 'status' => 'verified']) === 1
    && Database::count('incidents', ['source' => 'presentation', 'status' => 'verified']) === 1
    && Database::count('needs', ['source' => 'presentation', 'status' => 'approved']) === 1
    && Database::count('tasks', ['source' => 'presentation']) === 1
    && Database::count('feedback_cases', ['source' => 'presentation']) === 1);
$ledger1 = GapService::ledgerSummary();
check('Presentation ledger reads 800 approved, 350 delivered, 150 incoming, 300 gap, 300 pledged not counted',
    $ledger1['approvedNeed'] == 800 && $ledger1['verifiedDelivered'] == 350
    && $ledger1['qualifyingIncoming'] == 150 && $ledger1['gap'] == 300 && $ledger1['pledged'] == 300,
    json_encode($ledger1));
$poster1 = Queries::posterData();
$sunamganj = null;
foreach ($poster1['shapes'] as $shape) if ($shape['name'] === 'Sunamganj') $sunamganj = $shape;
check('District poster marks the presentation district high gap with division count',
    $poster1['withRecords'] === 1 && $sunamganj !== null && $sunamganj['status'] === 'high'
    && $sunamganj['gap'] == 300);
$reportRows = [];
foreach (Database::all('needs', ['status' => 'approved']) as $needRow) $reportRows[] = GapService::forNeed((int)$needRow['id']);
check('Reports rows reflect presentation figures for CSV export',
    count($reportRows) === 1 && $reportRows[0]['approved'] == 800 && $reportRows[0]['gap'] == 300
    && $reportRows[0]['need']['event_title'] === 'Presentation flood response');
check('Notifications recorded for presentation and allocation approval',
    Database::count('notifications', ['title' => 'Presentation data ready']) === 1
    && Database::count('notifications', ['title' => 'Allocation approved']) === 1);
$again = PresentationService::create((int)$presenter['id']);
check('Presentation action is idempotent, second run duplicates nothing',
    $again['created'] === false && Database::count('needs', ['source' => 'presentation']) === 1
    && GapService::ledgerSummary()['approvedNeed'] == 800);

// Role accounts and policy for the presentation walkthrough.
$orgPres = Database::one('organizations', ['source' => 'presentation']);
$ngoPresId = Database::insert('users', [
    'name' => 'Presentation NGO', 'email' => 'ngo-presenter@example.org',
    'password_hash' => password_hash('NgoPresenter1', PASSWORD_DEFAULT),
    'role' => 'ngo', 'org_id' => (int)$orgPres['id'], 'area_id' => null, 'lang' => 'en',
    'mfa_secret' => null, 'mfa_enabled' => 0, 'status' => 'active', 'created_at' => gmdate('Y-m-d H:i:s'),
]);
$ngoPres = Database::one('users', ['id' => $ngoPresId]);
check('Presentation role account password verifies and policy scopes stock to its organization',
    password_verify('NgoPresenter1', $ngoPres['password_hash'])
    && Policy::can($ngoPres, 'inventory.manage', ['org_id' => (int)$orgPres['id']])
    && !Policy::can($ngoPres, 'inventory.manage', ['org_id' => 999999])
    && !Policy::can($ngoPres, 'allocation.approve'));
check('Safeguarding feedback is sensitive and command only',
    Policy::can(['id' => 1, 'role' => 'command'], 'feedback.sensitive')
    && !Policy::can(['id' => 2, 'role' => 'responder'], 'feedback.sensitive'));
$taskPres = Database::one('tasks', ['source' => 'presentation']);
Database::update('tasks', ['id' => (int)$taskPres['id']], ['status' => 'completed']);
check('Task lifecycle reaches completed', Database::one('tasks', ['id' => (int)$taskPres['id']])['status'] === 'completed');
AuditService::log((int)$presenter['id'], 'presentation.checked', 'event', (int)$created['event_id']);
check('Audit log records presentation actions',
    Database::count('audit_events', ['action' => 'presentation.created']) === 1
    && Database::count('audit_events', ['action' => 'presentation.checked']) === 1);

$removed = PresentationService::remove((int)$presenter['id']);
$ledger2 = GapService::ledgerSummary();
$poster2 = Queries::posterData();
check('Removing presentation data restores honest zero and neutral poster',
    $removed['removed'] === true && $removed['deleted'] >= 10
    && $ledger2['approvedNeed'] == 0 && $ledger2['gap'] == 0 && $ledger2['pledged'] == 0
    && $poster2['withRecords'] === 0 && !PresentationService::exists()
    && Database::count('users') === 2);
check('Audit log keeps the presentation removal record',
    Database::count('audit_events', ['action' => 'presentation.removed']) === 1);
$removedAgain = PresentationService::remove((int)$presenter['id']);
check('Removing presentation data twice is a safe no change', $removedAgain['removed'] === false);

// Installer state: locked only when config and lock both exist.
$stateRoot = sys_get_temp_dir() . '/shongjog_state_' . bin2hex(random_bytes(4));
mkdir($stateRoot . '/config', 0777, true);
mkdir($stateRoot . '/storage', 0777, true);
$stateEmpty = Config::installedAt($stateRoot);
file_put_contents($stateRoot . '/config/config.php', "<?php return [];\n");
$stateConfigOnly = Config::installedAt($stateRoot);
file_put_contents($stateRoot . '/storage/install.lock', "installed\n");
$stateBoth = Config::installedAt($stateRoot);
unlink($stateRoot . '/config/config.php');
$stateLockOnly = Config::installedAt($stateRoot);
unlink($stateRoot . '/storage/install.lock');
rmdir($stateRoot . '/config'); rmdir($stateRoot . '/storage'); rmdir($stateRoot);
check('Installer state needs both config and lock to count as installed',
    $stateEmpty === false && $stateConfigOnly === false && $stateBoth === true && $stateLockOnly === false);
$installerSource = (string)file_get_contents(__DIR__ . '/../install.php');
check('Installer page is a ready check with demo login, no database form',
    str_contains($installerSource, 'SHONGJOG BD is ready')
    && str_contains($installerSource, 'admin@demo.shongjog.local')
    && !str_contains($installerSource, 'db_password')
    && !str_contains($installerSource, 'mongodb'));
check('JSON build needs no installer, first visit auto seeds', Config::installed() === true);
// JsonStore persistence: seed, write, delete, reload from the same file.
$jsonDir = sys_get_temp_dir() . '/shongjog_json_' . bin2hex(random_bytes(4));
mkdir($jsonDir, 0777, true);
$jsonFile = $jsonDir . '/data.json';
$js1 = new JsonStore($jsonFile);
$seededUsers = $js1->count('users');
$tmpId = $js1->insert('tasks', ['title' => 'JSON persistence probe', 'status' => 'open']);
$deletedProbe = $js1->delete('tasks', ['id' => $tmpId]);
unset($js1);
$js2 = new JsonStore($jsonFile);
check('JsonStore seeds demo admin and persists writes across reload',
    $seededUsers === 1 && $deletedProbe === 1
    && $js2->count('users') === 1 && $js2->count('areas') === 5107
    && $js2->count('tasks', ['title' => 'JSON persistence probe']) === 0);
unset($js2);
foreach (glob($jsonDir . '/*') ?: [] as $f) unlink($f);
foreach (glob($jsonDir . '/.*') ?: [] as $f) if (is_file($f)) unlink($f);
rmdir($jsonDir);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
