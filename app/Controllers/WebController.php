<?php
// বাংলা মন্তব্য: ওয়েব পেজের সব কাজ এখানে, লগইন থেকে অ্যাডমিন পর্যন্ত। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Controllers;
use Shongjog\Core\{Database, Session, View, I18n, Geography};
use Shongjog\Repositories\Queries;
use Shongjog\Services\{GapService, AllocationService, RecommendationService, AuditService, UploadService, TotpService};
use Shongjog\Validators\Validator;
use Shongjog\Policies\Policy;

final class WebController {
    // বাংলা: user এর কাজ এখানে হয়।
    private function user(): ?array { return Session::user(); }
    // বাংলা: csrf এর কাজ এখানে হয়।
    private function csrf(): void {
        if (!Session::checkCsrf($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new \RuntimeException('Session check failed. Reload the page and try again.', 419);
        }
    }
    // বাংলা: needLogin এর কাজ এখানে হয়।
    private function needLogin(): array {
        $u = $this->user();
        if (!$u) { flash('info', 'Please log in first.'); redirect('/login'); }
        return $u;
    }

    // বাংলা: হোম পেজ দেখায়।
    public function home(): void {
        $facilities = Database::all('facilities', ['status' => 'open'], ['id' => 1]);
        $areas = Queries::mapById('areas', array_column($facilities, 'area_id'));
        foreach ($facilities as &$facility) {
            $area = $areas[(int)($facility['area_id'] ?? 0)] ?? null;
            $facility['area_name'] = $area['path_en'] ?? '';
        }
        unset($facility);
        View::render('home', [
            'stats' => Queries::stats(),
            'geography' => Geography::counts(),
            'events' => array_slice(Queries::events(), 0, 4),
            'updates' => Database::all('public_updates', ['status' => 'published'], ['created_at' => -1], 5),
            'facilities' => $facilities,
            'ledger' => GapService::ledgerSummary(),
            'poster' => Queries::posterData(),
            'divisions' => Queries::divisions(),
        ], 'Home');
    }

    // বাংলা: কমান্ড সেন্টার দেখায়।
    public function command(): void {
        $areas = Queries::areaCards();
        $total = 0.0;
        foreach ($areas as $a) $total += $a['gap'];
        $sector = (string)($_GET['sector'] ?? '');
        $priority = GapService::priorityQueue(30);
        if ($sector) $priority = array_values(array_filter($priority, fn($g) => $g['need']['sector'] === $sector));
        View::render('command', [
            'stats' => Queries::stats(),
            'geography' => Geography::counts(),
            'areas' => $areas,
            'totalGap' => $total,
            'events' => Queries::events(),
            'filterEvent' => (string)($_GET['event'] ?? ''),
            'filterSector' => $sector,
            'priority' => $priority,
            'recs' => RecommendationService::suggestions(6),
            'mapData' => Queries::mapData(!$this->user()),
            'poster' => Queries::posterData(),
            'divisions' => Queries::divisions(),
        ], 'Command Center');
    }

    // বাংলা: guidance এর কাজ এখানে হয়।
    public function guidance(): void {
        View::render('simple', [
            'heading' => 'Emergency guidance / জরুরি নির্দেশনা',
            'bodyHtml' => '<p><strong>In danger now? Call 999.</strong></p>'
                . '<p>Follow official warnings. Move to higher ground or an approved shelter when told. Keep away from floodwater and fallen power lines.</p>'
                . '<p>Report needs with an approximate area. Never publish your exact home location. Assistance is free. Report anyone asking for payment.</p>'
                . '<p class="mut">SHONGJOG BD supports coordination. It does not issue official warnings and does not replace DDM, BMD, FFWC or local authorities.</p>',
        ], 'Emergency guidance');
    }

    // বাংলা: credits এর কাজ এখানে হয়।
    public function credits(): void {
        View::render('credits', ['geography' => Geography::counts()], 'Credits');
    }

    // বাংলা: lang এর কাজ এখানে হয়।
    public function lang(): void {
        I18n::set((string)($_GET['l'] ?? 'en'));
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('/')));
        exit;
    }

    // Auth
    // বাংলা: loginForm এর কাজ এখানে হয়।
    public function loginForm(): void { View::render('auth', ['mode' => 'login'], 'Log in'); }
    // বাংলা: registerForm এর কাজ এখানে হয়।
    public function registerForm(): void { View::render('auth', ['mode' => 'register'], 'Register'); }
    // বাংলা: forgotForm এর কাজ এখানে হয়।
    public function forgotForm(): void { View::render('auth', ['mode' => 'forgot'], 'Reset password'); }

    // বাংলা: নতুন অ্যাকাউন্ট খোলে।
    public function register(): void {
        $this->csrf();
        $name = Validator::str($_POST, 'name', 190, true);
        $email = Validator::email((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        Validator::password($pass);
        if (Database::one('users', ['email' => $email])) throw new \InvalidArgumentException('An account with this email already exists');
        $id = Database::insert('users', [
            'name' => $name,
            'email' => $email,
            'phone' => Validator::str($_POST, 'phone', 40) ?: null,
            'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
            'role' => 'public',
            'org_id' => null,
            'area_id' => null,
            'lang' => 'en',
            'mfa_secret' => null,
            'mfa_enabled' => 0,
            'status' => 'active',
            'created_at' => now_utc(),
        ]);
        AuditService::log($id, 'user.registered', 'user', $id);
        flash('success', 'Account created. You can now log in.');
        redirect('/login');
    }

    // বাংলা: লগইন যাচাই করে।
    public function login(): void {
        $this->csrf();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $recent = Database::count('login_attempts', [
            'email' => $email,
            'success' => 0,
            'created_at' => ['$gte' => gmdate('Y-m-d H:i:s', time() - 900)],
        ]);
        if ($recent >= 8) throw new \RuntimeException('Too many failed attempts. Try again in 15 minutes.', 429);
        $u = Database::one('users', ['email' => $email, 'status' => 'active']);
        $ok = $u && password_verify($pass, (string)$u['password_hash']);
        Database::insert('login_attempts', [
            'email' => $email,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'success' => $ok ? 1 : 0,
            'created_at' => now_utc(),
        ]);
        if (!$ok) throw new \InvalidArgumentException('Email or password is incorrect');
        if (!empty($u['mfa_enabled']) && !TotpService::verify((string)$u['mfa_secret'], (string)($_POST['mfa'] ?? ''))) {
            throw new \InvalidArgumentException('MFA code is required or incorrect');
        }
        Session::login($u);
        AuditService::log((int)$u['id'], 'user.login', 'user', (int)$u['id']);
        flash('success', 'Welcome, ' . $u['name'] . '.');
        redirect('/command');
    }

    // বাংলা: লগইন থেকে বের করে।
    public function logout(): void { $this->csrf(); Session::logout(); redirect('/'); }

    // বাংলা: forgot এর কাজ এখানে হয়।
    public function forgot(): void {
        $this->csrf();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $u = Database::one('users', ['email' => $email]);
        if ($u) {
            $token = bin2hex(random_bytes(32));
            Database::insert('password_resets', [
                'user_id' => (int)$u['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
                'used_at' => null,
                'created_at' => now_utc(),
            ]);
            $link = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('/reset?token=' . $token);
            @mail($email, 'SHONGJOG BD password reset', "Reset your password within one hour:\n$link\nIf you did not request this, ignore this email.");
        }
        flash('info', 'If the account exists, a reset link has been sent.');
        redirect('/login');
    }

    // বাংলা: resetForm এর কাজ এখানে হয়।
    public function resetForm(): void {
        View::render('simple', [
            'heading' => 'Set a new password',
            'bodyHtml' => '<form method="post" action="' . url('/reset') . '"><input type="hidden" name="_csrf" value="' . e(Session::csrf()) . '"><input type="hidden" name="token" value="' . e($_GET['token'] ?? '') . '"><div class="field"><label>New password, 10 characters or more</label><input type="password" name="password" required minlength="10"></div><button class="btn primary">Save password</button></form>',
        ], 'Reset password');
    }

    // বাংলা: reset এর কাজ এখানে হয়।
    public function reset(): void {
        $this->csrf();
        $token = (string)($_POST['token'] ?? '');
        $pass = (string)($_POST['password'] ?? '');
        Validator::password($pass);
        $r = Database::one('password_resets', [
            'token_hash' => hash('sha256', $token),
            'used_at' => null,
            'expires_at' => ['$gte' => now_utc()],
        ]);
        if (!$r) throw new \InvalidArgumentException('Reset link is invalid or expired');
        Database::update('users', ['id' => (int)$r['user_id']], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
        Database::update('password_resets', ['id' => (int)$r['id']], ['used_at' => now_utc()]);
        flash('success', 'Password updated. Log in again.');
        redirect('/login');
    }

    // বাংলা: mfaSetup এর কাজ এখানে হয়।
    public function mfaSetup(): void {
        $this->csrf();
        $this->needLogin();
        $secret = TotpService::secret();
        Session::start();
        $_SESSION['mfa_pending'] = $secret;
        View::render('admin', $this->adminData() + ['mfaSecret' => $secret], 'Admin');
    }

    // বাংলা: mfaConfirm এর কাজ এখানে হয়।
    public function mfaConfirm(): void {
        $this->csrf();
        $u = $this->needLogin();
        Session::start();
        $secret = (string)($_SESSION['mfa_pending'] ?? '');
        if (!$secret || !TotpService::verify($secret, (string)($_POST['code'] ?? ''))) throw new \InvalidArgumentException('MFA code incorrect');
        Database::update('users', ['id' => (int)$u['id']], ['mfa_secret' => $secret, 'mfa_enabled' => 1]);
        unset($_SESSION['mfa_pending']);
        AuditService::log((int)$u['id'], 'user.mfa_enabled', 'user', (int)$u['id']);
        flash('success', 'MFA enabled.');
        redirect('/admin');
    }

    // Incidents
    // বাংলা: reportForm এর কাজ এখানে হয়।
    public function reportForm(): void {
        View::render('report', ['events' => Queries::events(), 'divisions' => Queries::divisions()], 'Report incident');
    }

    // বাংলা: নতুন ঘটনা রিপোর্ট নেয়।
    public function report(): void {
        $this->csrf();
        $result = self::createIncident($_POST, $_FILES['evidence'] ?? null, $this->user());
        flash('success', 'Report received. Reference: ' . $result['reference'] . '. Tracking code: ' . $result['code'] . '. Save both. Status: unverified.');
        redirect('/track');
    }

    // বাংলা: createIncident এর কাজ এখানে হয়।
    public static function createIncident(array $in, ?array $file, ?array $user): array {
        $desc = Validator::str($in, 'description', 3000, true);
        $areaId = Validator::int($in, 'area_id', true, 1);
        $eventId = Validator::int($in, 'event_id', false, 1);
        $area = Database::one('areas', ['id' => $areaId]);
        if (!$area) throw new \InvalidArgumentException('Choose a valid union');
        if ($eventId && !Database::one('events', ['id' => $eventId])) throw new \InvalidArgumentException('Invalid event');
        $cat = Validator::enum($in, 'category', ['flood', 'fire', 'landslide', 'cyclone', 'earthquake', 'medical', 'road_blocked', 'shelter', 'water', 'food', 'other'], 'other');
        $lat = Validator::coord($in, 'lat', 20, 27);
        $lng = Validator::coord($in, 'lng', 88, 93);
        if ($lat === null && isset($area['lat'])) $lat = $area['lat'] !== null ? (float)$area['lat'] : null;
        if ($lng === null && isset($area['lng'])) $lng = $area['lng'] !== null ? (float)$area['lng'] : null;
        $clientUuid = trim((string)($in['client_uuid'] ?? '')) ?: null;
        if ($clientUuid) {
            $existing = Database::one('incidents', ['client_uuid' => $clientUuid]);
            if ($existing) return ['reference' => $existing['reference'], 'code' => '(already synced)', 'duplicate_sync' => true];
        }
        $evidence = $file ? UploadService::storeEvidence($file) : null;
        $ref = 'SHG-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $code = strtoupper(bin2hex(random_bytes(4)));
        $duplicates = Database::all('incidents', [
            'area_id' => $areaId,
            'category' => $cat,
            'created_at' => ['$gte' => gmdate('Y-m-d H:i:s', time() - 86400)],
        ], ['id' => -1], 1);
        $observed = null;
        if (!empty($in['observed_at'])) {
            $ts = strtotime((string)$in['observed_at']);
            if ($ts && $ts <= time() + 3600) $observed = gmdate('Y-m-d H:i:s', $ts);
        }
        $now = now_utc();
        $id = Database::insert('incidents', [
            'reference' => $ref,
            'tracking_hash' => password_hash($code, PASSWORD_DEFAULT),
            'client_uuid' => $clientUuid,
            'event_id' => $eventId,
            'area_id' => $areaId,
            'category' => $cat,
            'description' => $desc,
            'lat' => $lat,
            'lng' => $lng,
            'observed_at' => $observed,
            'status' => 'submitted',
            'severity' => 'medium',
            'source' => trim((string)($in['source'] ?? 'web')) ?: 'web',
            'reporter_name' => Validator::str($in, 'reporter_name', 190) ?: null,
            'reporter_contact' => Validator::str($in, 'reporter_contact', 190) ?: null,
            'evidence_path' => $evidence,
            'duplicate_of_id' => $duplicates[0]['id'] ?? null,
            'verified_by' => null,
            'verified_at' => null,
            'review_reason' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditService::log($user['id'] ?? null, 'incident.submitted', 'incident', $id, null, $ref);
        AuditService::notify(null, 'responder', 'New incident report', "$ref needs triage", '/incidents');
        return ['id' => $id, 'reference' => $ref, 'code' => $code];
    }

    // বাংলা: trackForm এর কাজ এখানে হয়।
    public function trackForm(): void { View::render('track', [], 'Track report'); }

    // বাংলা: রিপোর্টের অবস্থা খোঁজে।
    public function track(): void {
        $this->csrf();
        $ref = strtoupper(trim((string)($_POST['reference'] ?? '')));
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $r = Database::one('incidents', ['reference' => $ref]);
        if (!$r || !password_verify($code, (string)$r['tracking_hash'])) throw new \InvalidArgumentException('Reference or tracking code is incorrect');
        $r['area_name'] = Queries::areaPath(isset($r['area_id']) ? (int)$r['area_id'] : null);
        View::render('track', ['result' => $r, 'ref' => $ref], 'Track report');
    }

    // বাংলা: ঘটনার তালিকা দেখায়।
    public function incidents(): void {
        $rows = Database::all('incidents', [], ['updated_at' => -1], 200);
        $areas = Queries::mapById('areas', array_column($rows, 'area_id'));
        foreach ($rows as &$row) {
            $area = $areas[(int)($row['area_id'] ?? 0)] ?? null;
            $row['area_name'] = $area['path_en'] ?? '';
            if (!$this->user()) {
                $row['description'] = 'Details restricted. Public map shows summary status only.';
                $row['evidence_path'] = null;
            }
        }
        unset($row);
        View::render('incidents', ['rows' => $rows], 'Incidents');
    }

    // বাংলা: verifyIncident এর কাজ এখানে হয়।
    public function verifyIncident(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'incident.verify');
        $id = Validator::int($_POST, 'id', true, 1);
        $status = Validator::enum($_POST, 'status', ['submitted', 'triage', 'needs_clarification', 'verified', 'rejected', 'duplicate_linked', 'closed'], 'triage');
        $old = Database::one('incidents', ['id' => $id]);
        if (!$old) throw new \InvalidArgumentException('Incident not found');
        $set = [
            'status' => $status,
            'review_reason' => Validator::str($_POST, 'reason', 255) ?: null,
            'verified_by' => (int)$u['id'],
            'verified_at' => now_utc(),
            'updated_at' => now_utc(),
        ];
        if (!empty($_POST['severity'])) $set['severity'] = (string)$_POST['severity'];
        Database::update('incidents', ['id' => $id], $set);
        AuditService::log((int)$u['id'], 'incident.' . $status, 'incident', $id, $old['status'], $status, Validator::str($_POST, 'reason', 255) ?: null);
        flash('success', 'Incident decision saved.');
        redirect('/incidents');
    }

    // বাংলা: evidence এর কাজ এখানে হয়।
    public function evidence(): void {
        $u = $this->needLogin();
        Policy::require($u, 'incident.verify');
        $f = basename((string)($_GET['f'] ?? ''));
        $path = __DIR__ . '/../../storage/private/uploads/' . $f;
        if (!$f || !is_file($path)) throw new \RuntimeException('Evidence not found', 404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="evidence"');
        readfile($path);
        exit;
    }

    // Needs
    // বাংলা: প্রয়োজনের তালিকা দেখায়।
    public function needs(): void {
        $needs = Database::all('needs', [], [], 200);
        $rank = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        usort($needs, function (array $a, array $b) use ($rank): int {
            $byPriority = ($rank[$a['priority']] ?? 3) <=> ($rank[$b['priority']] ?? 3);
            if ($byPriority !== 0) return $byPriority;
            return strcmp((string)($a['deadline'] ?? '9999'), (string)($b['deadline'] ?? '9999'));
        });
        $rows = [];
        foreach ($needs as $need) $rows[] = GapService::forNeed((int)$need['id']);
        View::render('needs', [
            'rows' => $rows,
            'events' => Queries::events(),
            'divisions' => Queries::divisions(),
            'organizations' => Database::all('organizations', [], ['name' => 1]),
            'items' => Queries::items(),
        ], 'Needs and shortages');
    }

    // বাংলা: createNeed এর কাজ এখানে হয়।
    public function createNeed(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'need.create');
        $itemId = Validator::int($_POST, 'item_id', true, 1);
        $item = Database::one('items', ['id' => $itemId]);
        if (!$item) throw new \InvalidArgumentException('Invalid item');
        $areaId = Validator::int($_POST, 'area_id', true, 1);
        if (!Database::one('areas', ['id' => $areaId])) throw new \InvalidArgumentException('Choose a valid union');
        $qty = Validator::qty($_POST);
        $priority = Validator::enum($_POST, 'priority', ['critical', 'high', 'medium', 'low'], 'high');
        $deadline = Validator::date($_POST, 'deadline');
        $now = now_utc();
        $id = Database::insert('needs', [
            'event_id' => Validator::int($_POST, 'event_id', true, 1),
            'area_id' => $areaId,
            'item_id' => $itemId,
            'quantity' => $qty,
            'unit' => $item['unit'],
            'priority' => $priority,
            'deadline' => $deadline,
            'status' => 'submitted',
            'assessor_id' => (int)$u['id'],
            'affected_households' => Validator::int($_POST, 'affected_households', false, 0),
            'affected_population' => Validator::int($_POST, 'affected_population', false, 0),
            'evidence_note' => Validator::str($_POST, 'evidence_note', 2000) ?: null,
            'version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        Database::insert('need_versions', [
            'need_id' => $id,
            'version' => 1,
            'quantity' => $qty,
            'priority' => $priority,
            'deadline' => $deadline,
            'changed_by' => (int)$u['id'],
            'reason' => 'Initial assessment',
            'created_at' => $now,
        ]);
        AuditService::log((int)$u['id'], 'need.submitted', 'need', $id);
        flash('success', 'Assessment submitted for command approval.');
        redirect('/needs');
    }

    // বাংলা: approveNeed এর কাজ এখানে হয়।
    public function approveNeed(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'need.approve');
        $id = Validator::int($_POST, 'id', true, 1);
        Database::update('needs', ['id' => $id], ['status' => 'approved', 'updated_at' => now_utc()]);
        AuditService::log((int)$u['id'], 'need.approved', 'need', $id);
        flash('success', 'Need approved. It now counts in the shortage ledger.');
        redirect('/needs');
    }

    // Inventory, offers, organizations
    // বাংলা: মজুদের তালিকা দেখায়।
    public function inventory(): void {
        $lots = Database::all('inventory_lots', [], ['updated_at' => -1]);
        $orgs = Queries::mapById('organizations', array_column($lots, 'org_id'));
        $items = Queries::mapById('items', array_column($lots, 'item_id'));
        $warehouses = Queries::mapById('warehouses', array_column($lots, 'warehouse_id'));
        foreach ($lots as &$lot) {
            $lot['org_name'] = $orgs[(int)$lot['org_id']]['name'] ?? '';
            $lot['org_status'] = $orgs[(int)$lot['org_id']]['status'] ?? '';
            $lot['item_name'] = $items[(int)$lot['item_id']]['name_en'] ?? '';
            $lot['warehouse_name'] = $warehouses[(int)($lot['warehouse_id'] ?? 0)]['name'] ?? null;
        }
        unset($lot);
        $offers = Database::all('offers', [], ['created_at' => -1]);
        $offerOrgs = Queries::mapById('organizations', array_column($offers, 'org_id'));
        $offerItems = Queries::mapById('items', array_column($offers, 'item_id'));
        foreach ($offers as &$offer) {
            $offer['org_name'] = $offerOrgs[(int)$offer['org_id']]['name'] ?? '';
            $offer['item_name'] = $offerItems[(int)$offer['item_id']]['name_en'] ?? '';
        }
        unset($offer);
        View::render('inventory', ['lots' => $lots, 'offers' => $offers, 'items' => Queries::items()], 'Inventory');
    }

    // বাংলা: createLot এর কাজ এখানে হয়।
    public function createLot(): void {
        $this->csrf();
        $u = $this->needLogin();
        if (empty($u['org_id'])) throw new \RuntimeException('Your account is not linked to an organization', 403);
        $org = Database::one('organizations', ['id' => (int)$u['org_id']]);
        if (!$org || $org['status'] !== 'verified') throw new \RuntimeException('Only verified organizations can publish trusted stock', 403);
        $itemId = Validator::int($_POST, 'item_id', true, 1);
        $item = Database::one('items', ['id' => $itemId]);
        if (!$item) throw new \InvalidArgumentException('Invalid item');
        $warehouseName = Validator::str($_POST, 'warehouse', 190);
        $warehouseId = null;
        if ($warehouseName) {
            $warehouse = Database::one('warehouses', ['org_id' => (int)$u['org_id'], 'name' => $warehouseName]);
            $warehouseId = $warehouse['id'] ?? Database::insert('warehouses', [
                'org_id' => (int)$u['org_id'],
                'name' => $warehouseName,
                'area_id' => null,
                'lat' => null,
                'lng' => null,
                'created_at' => now_utc(),
            ]);
        }
        $now = now_utc();
        $id = Database::insert('inventory_lots', [
            'org_id' => (int)$u['org_id'],
            'warehouse_id' => $warehouseId,
            'item_id' => $itemId,
            'quantity_available' => Validator::qty($_POST),
            'quantity_reserved' => 0,
            'unit' => $item['unit'],
            'expiry_date' => Validator::date($_POST, 'expiry_date'),
            'condition_status' => 'good',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditService::log((int)$u['id'], 'inventory.published', 'inventory_lot', $id);
        flash('success', 'Stock lot published.');
        redirect('/inventory');
    }

    // বাংলা: createOffer এর কাজ এখানে হয়।
    public function createOffer(): void {
        $this->csrf();
        $u = $this->needLogin();
        if (empty($u['org_id'])) throw new \RuntimeException('Your account is not linked to an organization', 403);
        $itemId = Validator::int($_POST, 'item_id', true, 1);
        $item = Database::one('items', ['id' => $itemId]);
        if (!$item) throw new \InvalidArgumentException('Invalid item');
        $id = Database::insert('offers', [
            'org_id' => (int)$u['org_id'],
            'item_id' => $itemId,
            'quantity' => Validator::qty($_POST),
            'unit' => $item['unit'],
            'status' => 'pledged',
            'available_until' => Validator::date($_POST, 'available_until'),
            'note' => null,
            'created_at' => now_utc(),
        ]);
        AuditService::log((int)$u['id'], 'offer.pledged', 'offer', $id);
        flash('success', 'Pledge recorded. It does not reduce any shortage.');
        redirect('/inventory');
    }

    // বাংলা: সংস্থার তালিকা দেখায়।
    public function organizations(): void {
        View::render('organizations', ['rows' => Database::all('organizations', [], ['created_at' => -1])], 'Organizations');
    }

    // বাংলা: createOrg এর কাজ এখানে হয়।
    public function createOrg(): void {
        $this->csrf();
        $id = Database::insert('organizations', [
            'name' => Validator::str($_POST, 'name', 190, true),
            'type' => Validator::enum($_POST, 'type', ['ngo', 'government', 'business', 'hospital', 'university', 'community', 'supplier', 'logistics', 'volunteer_group'], 'ngo'),
            'status' => 'pending',
            'contact_email' => Validator::str($_POST, 'contact_email', 190) ?: null,
            'phone' => null,
            'service_area' => Validator::str($_POST, 'service_area', 190) ?: null,
            'sectors' => Validator::str($_POST, 'sectors', 255) ?: null,
            'verified_until' => null,
            'created_at' => now_utc(),
        ]);
        AuditService::log($this->user()['id'] ?? null, 'organization.registered', 'organization', $id);
        flash('success', 'Organization submitted for verification.');
        redirect('/organizations');
    }

    // বাংলা: orgStatus এর কাজ এখানে হয়।
    public function orgStatus(): void {
        $this->csrf();
        $u = $this->needLogin();
        if ($u['role'] !== 'admin') throw new \RuntimeException('Forbidden', 403);
        $id = Validator::int($_POST, 'id', true, 1);
        $status = Validator::enum($_POST, 'status', ['verified', 'pending', 'suspended'], 'pending');
        Database::update('organizations', ['id' => $id], [
            'status' => $status,
            'verified_until' => $status === 'verified' ? date('Y-m-d', strtotime('+1 year')) : null,
        ]);
        AuditService::log((int)$u['id'], 'organization.' . $status, 'organization', $id);
        flash('success', 'Organization status updated.');
        redirect('/organizations');
    }

    // Allocations
    // বাংলা: বরাদ্দের তালিকা দেখায়।
    public function allocations(): void {
        $rows = Database::all('allocations', [], ['updated_at' => -1], 200);
        $needs = Queries::mapById('needs', array_column($rows, 'need_id'));
        $items = Queries::mapById('items', array_map(fn($n) => $n['item_id'] ?? null, $needs));
        $areas = Queries::mapById('areas', array_map(fn($n) => $n['area_id'] ?? null, $needs));
        $orgs = Queries::mapById('organizations', array_column($rows, 'org_id'));
        foreach ($rows as &$row) {
            $need = $needs[(int)$row['need_id']] ?? [];
            $row['item_name'] = $items[(int)($need['item_id'] ?? 0)]['name_en'] ?? '';
            $row['unit'] = $need['unit'] ?? '';
            $area = $areas[(int)($need['area_id'] ?? 0)] ?? null;
            $row['area_name'] = $area['path_en'] ?? '';
            $row['org_name'] = $orgs[(int)$row['org_id']]['name'] ?? '';
            $receipts = Database::all('delivery_receipts', ['allocation_id' => (int)$row['id']], ['id' => 1]);
            $row['receipts'] = $receipts;
            $row['verified_qty'] = 0.0;
            $row['pending_qty'] = 0.0;
            foreach ($receipts as $receipt) {
                if ($receipt['status'] === 'verified_delivered') $row['verified_qty'] += (float)$receipt['received_qty'];
                if ($receipt['status'] === 'received_pending_verification') $row['pending_qty'] += (float)$receipt['received_qty'];
            }
        }
        unset($row);
        $approvedNeeds = Database::all('needs', ['status' => 'approved'], ['id' => -1]);
        $needItems = Queries::mapById('items', array_column($approvedNeeds, 'item_id'));
        $needAreas = Queries::mapById('areas', array_column($approvedNeeds, 'area_id'));
        foreach ($approvedNeeds as &$need) {
            $need['item_name'] = $needItems[(int)$need['item_id']]['name_en'] ?? '';
            $need['area_name'] = $needAreas[(int)$need['area_id']]['path_en'] ?? '';
        }
        unset($need);
        $lots = Database::all('inventory_lots', ['quantity_available' => ['$gt' => 0]], ['id' => -1]);
        $lotItems = Queries::mapById('items', array_column($lots, 'item_id'));
        $lotOrgs = Queries::mapById('organizations', array_column($lots, 'org_id'));
        foreach ($lots as &$lot) {
            $lot['item_name'] = $lotItems[(int)$lot['item_id']]['name_en'] ?? '';
            $lot['org_name'] = $lotOrgs[(int)$lot['org_id']]['name'] ?? '';
        }
        unset($lot);
        View::render('allocations', ['rows' => $rows, 'needs' => $approvedNeeds, 'lots' => $lots], 'Allocations');
    }

    // বাংলা: requestAllocation এর কাজ এখানে হয়।
    public function requestAllocation(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'allocation.request');
        $id = AllocationService::request(
            Validator::int($_POST, 'need_id', true, 1),
            Validator::int($_POST, 'lot_id', true, 1),
            Validator::qty($_POST),
            (int)$u['id'],
            Validator::date($_POST, 'eta'),
            trim((string)($_POST['idempotency_key'] ?? '')) ?: null
        );
        flash('success', "Allocation request #$id created. Command approval is still required.");
        redirect('/allocations');
    }

    // বাংলা: approveAllocation এর কাজ এখানে হয়।
    public function approveAllocation(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'allocation.approve');
        AllocationService::approveAndReserve(Validator::int($_POST, 'id', true, 1), (int)$u['id']);
        flash('success', 'Approved and stock reserved.');
        redirect('/allocations');
    }

    // বাংলা: dispatchAllocation এর কাজ এখানে হয়।
    public function dispatchAllocation(): void {
        $this->csrf();
        $u = $this->needLogin();
        $id = Validator::int($_POST, 'id', true, 1);
        $allocation = Database::one('allocations', ['id' => $id]);
        Policy::require($u, 'allocation.dispatch', $allocation ?: []);
        AllocationService::dispatch($id, (int)$u['id'], Validator::str($_POST, 'carrier', 190), Validator::date($_POST, 'eta'));
        flash('success', 'Dispatched. It counts as incoming, not delivered.');
        redirect('/allocations');
    }

    // বাংলা: receiveAllocation এর কাজ এখানে হয়।
    public function receiveAllocation(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'delivery.receive');
        AllocationService::receive(Validator::int($_POST, 'id', true, 1), Validator::qty($_POST), (int)$u['id'], Validator::str($_POST, 'note', 1000));
        flash('success', 'Receipt recorded and pending verification. Gap is unchanged until verified.');
        redirect('/allocations');
    }

    // বাংলা: verifyReceipt এর কাজ এখানে হয়।
    public function verifyReceipt(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'delivery.verify');
        AllocationService::verifyReceipt(Validator::int($_POST, 'receipt_id', true, 1), (int)$u['id']);
        flash('success', 'Delivery verified. Shortage recalculated.');
        redirect('/allocations');
    }

    // বাংলা: cancelAllocation এর কাজ এখানে হয়।
    public function cancelAllocation(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'allocation.approve');
        AllocationService::cancel(Validator::int($_POST, 'id', true, 1), (int)$u['id']);
        flash('success', 'Allocation cancelled. Reserved stock was released where applicable.');
        redirect('/allocations');
    }

    // Tasks, feedback, reports, audit, admin
    // বাংলা: কাজের তালিকা দেখায়।
    public function tasks(): void {
        $u = $this->user();
        $rows = ($u && $u['role'] === 'volunteer')
            ? Database::all('tasks', ['assignee_id' => (int)$u['id']], ['due_at' => 1])
            : Database::all('tasks', [], ['created_at' => -1], 200);
        $areas = Queries::mapById('areas', array_column($rows, 'area_id'));
        $users = Queries::mapById('users', array_column($rows, 'assignee_id'));
        foreach ($rows as &$row) {
            $row['area_name'] = $areas[(int)($row['area_id'] ?? 0)]['path_en'] ?? null;
            $row['assignee_name'] = $users[(int)($row['assignee_id'] ?? 0)]['name'] ?? null;
        }
        unset($row);
        View::render('tasks', [
            'rows' => $rows,
            'divisions' => Queries::divisions(),
            'users' => Database::all('users', ['status' => 'active'], ['name' => 1]),
        ], 'Tasks');
    }

    // বাংলা: createTask এর কাজ এখানে হয়।
    public function createTask(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'task.create');
        $now = now_utc();
        $id = Database::insert('tasks', [
            'event_id' => null,
            'area_id' => Validator::int($_POST, 'area_id', false, 1),
            'title' => Validator::str($_POST, 'title', 255, true),
            'description' => Validator::str($_POST, 'description', 2000) ?: null,
            'assignee_id' => Validator::int($_POST, 'assignee_id', false, 1),
            'org_id' => null,
            'status' => 'assigned',
            'priority' => Validator::enum($_POST, 'priority', ['critical', 'high', 'medium', 'low'], 'medium'),
            'due_at' => null,
            'safety_note' => Validator::str($_POST, 'safety_note', 1000) ?: null,
            'created_by' => (int)$u['id'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditService::log((int)$u['id'], 'task.created', 'task', $id);
        flash('success', 'Task created.');
        redirect('/tasks');
    }

    // বাংলা: taskStatus এর কাজ এখানে হয়।
    public function taskStatus(): void {
        $this->csrf();
        $u = $this->needLogin();
        $id = Validator::int($_POST, 'id', true, 1);
        $task = Database::one('tasks', ['id' => $id]);
        if (!$task) throw new \InvalidArgumentException('Task not found');
        if ($u['role'] === 'volunteer' && (int)($task['assignee_id'] ?? 0) !== (int)$u['id']) throw new \RuntimeException('Forbidden', 403);
        $status = Validator::enum($_POST, 'status', ['open', 'assigned', 'accepted', 'in_progress', 'completed', 'rejected', 'escalated'], 'accepted');
        Database::update('tasks', ['id' => $id], ['status' => $status, 'updated_at' => now_utc()]);
        AuditService::log((int)$u['id'], 'task.' . $status, 'task', $id, $task['status'], $status);
        flash('success', 'Task updated.');
        redirect('/tasks');
    }

    // বাংলা: মতামত নেয়।
    public function feedback(): void {
        $u = $this->user();
        $rows = [];
        if ($u && in_array($u['role'], ['admin', 'command'], true)) {
            $rows = Database::all('feedback_cases', [], ['created_at' => -1], 100);
        } elseif ($u && $u['role'] === 'responder') {
            $rows = Database::all('feedback_cases', ['is_sensitive' => 0], ['created_at' => -1], 100);
        }
        View::render('feedback', ['rows' => $rows, 'divisions' => Queries::divisions()], 'Feedback');
    }

    // বাংলা: createFeedback এর কাজ এখানে হয়।
    public function createFeedback(): void {
        $this->csrf();
        $cat = Validator::enum($_POST, 'category', ['feedback', 'missing_aid', 'delivery_complaint', 'suspected_diversion', 'organization_dispute', 'safeguarding'], 'feedback');
        $ref = 'FBK-' . strtoupper(bin2hex(random_bytes(3)));
        $now = now_utc();
        $id = Database::insert('feedback_cases', [
            'reference' => $ref,
            'category' => $cat,
            'event_id' => null,
            'area_id' => Validator::int($_POST, 'area_id', false, 1),
            'description' => Validator::str($_POST, 'description', 3000, true),
            'contact' => Validator::str($_POST, 'contact', 190) ?: null,
            'is_sensitive' => $cat === 'safeguarding' ? 1 : 0,
            'status' => 'open',
            'reviewer_id' => null,
            'resolution' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditService::log($this->user()['id'] ?? null, 'feedback.submitted', 'feedback_case', $id, null, $ref);
        flash('success', "Feedback received. Reference: $ref");
        redirect('/feedback');
    }

    // বাংলা: reviewFeedback এর কাজ এখানে হয়।
    public function reviewFeedback(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'feedback.review');
        $id = Validator::int($_POST, 'id', true, 1);
        $case = Database::one('feedback_cases', ['id' => $id]);
        if (!$case) throw new \InvalidArgumentException('Case not found');
        if (!empty($case['is_sensitive'])) Policy::require($u, 'feedback.sensitive');
        $status = Validator::enum($_POST, 'status', ['open', 'in_review', 'resolved', 'closed'], 'in_review');
        Database::update('feedback_cases', ['id' => $id], [
            'status' => $status,
            'reviewer_id' => (int)$u['id'],
            'resolution' => Validator::str($_POST, 'resolution', 2000) ?: null,
            'updated_at' => now_utc(),
        ]);
        AuditService::log((int)$u['id'], 'feedback.' . $status, 'feedback_case', $id);
        flash('success', 'Case updated.');
        redirect('/feedback');
    }

    // বাংলা: রিপোর্ট দেখায়।
    public function reports(): void {
        $rows = [];
        foreach (Database::all('needs', ['status' => 'approved'], ['id' => 1]) as $need) {
            $rows[] = GapService::forNeed((int)$need['id']);
        }
        View::render('reports', ['rows' => $rows, 'stats' => Queries::stats()], 'Reports');
    }

    // বাংলা: exportCsv এর কাজ এখানে হয়।
    public function exportCsv(): void {
        $u = $this->needLogin();
        Policy::require($u, 'report.export');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="shongjog-needs-ledger.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['event', 'area', 'item', 'sector', 'unit', 'approved', 'verified_delivered', 'qualifying_incoming', 'remaining_gap', 'priority', 'deadline', 'exported_at_utc']);
        foreach (Database::all('needs', ['status' => 'approved']) as $needRow) {
            $g = GapService::forNeed((int)$needRow['id']);
            $n = $g['need'];
            fputcsv($out, [$n['event_title'], $n['area_name'], $n['item_name'], $n['sector'], $n['unit'], $g['approved'], $g['delivered'], $g['incoming'], $g['gap'], $n['priority'], $n['deadline'] ?? null, now_utc()]);
        }
        fclose($out);
        AuditService::log((int)$u['id'], 'report.exported', 'report', null);
        exit;
    }

    // বাংলা: audit এর কাজ এখানে হয়।
    public function audit(): void {
        $u = $this->needLogin();
        Policy::require($u, 'audit.view');
        $rows = Database::all('audit_events', [], ['id' => -1], 300);
        $users = Queries::mapById('users', array_column($rows, 'actor_id'));
        foreach ($rows as &$row) {
            $row['actor_name'] = $users[(int)($row['actor_id'] ?? 0)]['name'] ?? null;
        }
        unset($row);
        View::render('audit', ['rows' => $rows], 'Audit');
    }

    // বাংলা: adminData এর কাজ এখানে হয়।
    private function adminData(): array {
        $users = Database::all('users', [], ['id' => 1]);
        $orgs = Queries::mapById('organizations', array_column($users, 'org_id'));
        foreach ($users as &$user) {
            $user['org_name'] = $orgs[(int)($user['org_id'] ?? 0)]['name'] ?? null;
        }
        unset($user);
        return [
            'users' => $users,
            'roles' => Policy::ROLES,
            'divisions' => Queries::divisions(),
            'organizations' => Database::all('organizations', [], ['name' => 1]),
            'items' => Queries::items(),
            'presentationExists' => \Shongjog\Services\PresentationService::exists(),
        ];
    }

    // বাংলা: অ্যাডমিন পেজ দেখায়।
    public function admin(): void {
        $u = $this->needLogin();
        if ($u['role'] !== 'admin') throw new \RuntimeException('Forbidden', 403);
        View::render('admin', $this->adminData(), 'Admin');
    }

    // বাংলা: adminRole এর কাজ এখানে হয়।
    public function adminRole(): void {
        $this->csrf();
        $u = $this->needLogin();
        if ($u['role'] !== 'admin') throw new \RuntimeException('Forbidden', 403);
        $id = Validator::int($_POST, 'id', true, 1);
        $role = Validator::enum($_POST, 'role', Policy::ROLES, 'public');
        $old = Database::one('users', ['id' => $id]);
        $set = ['role' => $role];
        if (array_key_exists('org_id', $_POST)) $set['org_id'] = Validator::int($_POST, 'org_id', false, 1);
        Database::update('users', ['id' => $id], $set);
        AuditService::log((int)$u['id'], 'user.role_changed', 'user', $id, $old['role'] ?? null, $role);
        flash('success', 'Role updated. User must log in again for it to apply.');
        redirect('/admin');
    }

    // বাংলা: createEvent এর কাজ এখানে হয়।
    public function createEvent(): void {
        $this->csrf();
        $u = $this->needLogin();
        Policy::require($u, 'event.create');
        $now = now_utc();
        $id = Database::insert('events', [
            'title' => Validator::str($_POST, 'title', 255, true),
            'hazard' => Validator::enum($_POST, 'hazard', ['flood', 'cyclone', 'landslide', 'earthquake', 'fire', 'other'], 'other'),
            'status' => Validator::enum($_POST, 'status', ['draft', 'active', 'closed'], 'draft'),
            'area_id' => Validator::int($_POST, 'area_id', false, 1),
            'starts_at' => $now,
            'source' => Validator::str($_POST, 'source', 255) ?: null,
            'owner_id' => (int)$u['id'],
            'description' => Validator::str($_POST, 'description', 2000) ?: null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditService::log((int)$u['id'], 'event.created', 'event', $id);
        flash('success', 'Event created.');
        redirect('/admin');
    }

    // বাংলা: createItem এর কাজ এখানে হয়।
    public function createItem(): void {
        $this->csrf();
        $u = $this->needLogin();
        if ($u['role'] !== 'admin') throw new \RuntimeException('Forbidden', 403);
        $code = strtolower(Validator::str($_POST, 'code', 60, true));
        if (!preg_match('/^[a-z0-9_]+$/', $code)) throw new \InvalidArgumentException('Code must use lowercase letters, numbers and underscore');
        Database::insert('items', [
            'code' => $code,
            'name_en' => Validator::str($_POST, 'name_en', 190, true),
            'name_bn' => Validator::str($_POST, 'name_bn', 190) ?: null,
            'sector' => Validator::str($_POST, 'sector', 60, true),
            'unit' => Validator::str($_POST, 'unit', 40, true),
        ]);
        flash('success', 'Item added.');
        redirect('/admin');
    }

    // বাংলা: নোটিফিকেশন দেখায়।
    public function notifications(): void {
        $u = $this->needLogin();
        $rows = Database::all('notifications', [
            '$or' => [['user_id' => (int)$u['id']], ['role' => $u['role']]],
        ], ['id' => -1], 100);
        View::render('notifications', ['rows' => $rows], 'Notifications');
    }

    // বাংলা: readNotification এর কাজ এখানে হয়।
    public function readNotification(): void {
        $this->csrf();
        $u = $this->needLogin();
        Database::update('notifications', [
            'id' => Validator::int($_POST, 'id', true, 1),
            '$or' => [['user_id' => (int)$u['id']], ['role' => $u['role']]],
        ], ['is_read' => 1]);
        redirect('/notifications');
    }

    /** Create a role account with a password chosen by the administrator. */
    // বাংলা: adminCreateUser এর কাজ এখানে হয়।
    public function adminCreateUser(): void {
        $this->csrf();
        $u = $this->needLogin();
        if ($u['role'] !== 'admin') throw new \RuntimeException('Forbidden', 403);
        $name = Validator::str($_POST, 'name', 190, true);
        $email = Validator::email((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        Validator::password($pass);
        $role = Validator::enum($_POST, 'role', Policy::ROLES, 'public');
        $orgId = Validator::int($_POST, 'org_id', false, 1);
        if ($orgId !== null && !Database::one('organizations', ['id' => $orgId])) throw new \InvalidArgumentException('Invalid organization');
        if (Database::one('users', ['email' => $email])) throw new \InvalidArgumentException('An account with this email already exists');
        $id = Database::insert('users', [
            'name' => $name,
            'email' => $email,
            'phone' => Validator::str($_POST, 'phone', 40) ?: null,
            'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
            'role' => $role,
            'org_id' => $orgId,
            'area_id' => null,
            'lang' => 'en',
            'mfa_secret' => null,
            'mfa_enabled' => 0,
            'status' => 'active',
            'created_at' => now_utc(),
        ]);
        AuditService::log((int)$u['id'], 'user.created_by_admin', 'user', $id, null, $role);
        flash('success', 'Account created for ' . $name . ' with role ' . $role . '. Share the password through a safe channel.');
        redirect('/admin');
    }

    /** Presentation records, created and removed only by an administrator. */
    // বাংলা: adminPresentation এর কাজ এখানে হয়।
    public function adminPresentation(): void {
        $this->csrf();
        $u = $this->needLogin();
        if ($u['role'] !== 'admin') throw new \RuntimeException('Forbidden', 403);
        $action = Validator::enum($_POST, 'action', ['create', 'remove'], 'create');
        if ($action === 'create') {
            $result = \Shongjog\Services\PresentationService::create((int)$u['id']);
            flash('success', $result['created']
                ? 'Presentation data created. Ledger approved 800, verified delivered 350, qualifying incoming 150, remaining gap 300, pledged not counted 300.'
                : 'Presentation data is already in place. Nothing was duplicated.');
        } else {
            $result = \Shongjog\Services\PresentationService::remove((int)$u['id']);
            flash('success', $result['removed']
                ? 'Presentation data removed. Figures return to honest zero.'
                : 'No presentation data was found. Nothing changed.');
        }
        redirect('/admin');
    }
}
