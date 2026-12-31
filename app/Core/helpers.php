<?php
declare(strict_types=1);
use Shongjog\Core\{I18n, Session};

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function t(string $k): string {
    return I18n::t($k);
}

function url(string $path = '/'): string {
    $base = rtrim((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/');
    $dir = dirname($base);
    if ($dir === '/' || $dir === '\\' || $dir === '.') $dir = '';
    return $dir . '/' . ltrim($path, '/');
}

function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $msg): void {
    Session::start();
    $_SESSION['_flash'][] = [$type, $msg];
}

function flashes(): array {
    Session::start();
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function now_utc(): string {
    return gmdate('Y-m-d H:i:s');
}

function fmt_dt(?string $utc): string {
    if (!$utc) return 'Not set';
    try {
        $d = new DateTime($utc, new DateTimeZone('UTC'));
        $d->setTimezone(new DateTimeZone('Asia/Dhaka'));
        return $d->format('d M Y, h:i A') . ' (Dhaka)';
    } catch (Throwable) {
        return $utc;
    }
}

function num(mixed $v): string {
    return number_format((float)$v, ((float)$v == floor((float)$v) ? 0 : 2));
}

function badge(string $s): string {
    $map = [
        'verified' => 'green',
        'verified_delivered' => 'green',
        'approved' => 'teal',
        'active' => 'teal',
        'dispatched' => 'blue',
        'in_transit' => 'blue',
        'submitted' => 'amber',
        'triage' => 'amber',
        'pending' => 'amber',
        'received_pending_verification' => 'amber',
        'critical' => 'red',
        'high' => 'red',
        'rejected' => 'red',
        'cancelled' => 'grey',
        'stale' => 'grey',
        'pledged' => 'grey',
    ];
    $c = $map[$s] ?? 'grey';
    return '<span class="badge b-' . $c . '">' . e(str_replace('_', ' ', ucfirst($s))) . '</span>';
}

function is_stale(?string $updated, int $hours = 24): bool {
    if (!$updated) return true;
    return strtotime($updated . ' UTC') < time() - $hours * 3600;
}

/**
 * Cascading geography picker in the confirmed design. Division options
 * render on the server. District, upazila and union options load from
 * the geography endpoint, so the browser never receives all 4540
 * unions at once. Union search covers the full national list.
 */
function area_picker(array $divisions, string $name = 'area_id', bool $required = true, string $label = 'Union', bool $standalone = false): string {
    $id = 'picker-' . preg_replace('/[^a-z0-9]+/', '-', $name) . '-' . bin2hex(random_bytes(3));
    $bn = I18n::lang() === 'bn';
    $options = '<option value="">' . ($bn ? 'বিভাগ বাছুন' : 'Choose division') . '</option>';
    foreach ($divisions as $division) {
        $options .= '<option value="' . e($division['id']) . '" data-path="' . e($division['path_en'] ?? $division['name_en']) . '">' . e($division['name_en']) . ' · ' . e($division['name_bn']) . '</option>';
    }
    $cls = $standalone ? 'picker' : 'picker picker-inline';
    return '<div class="' . $cls . '" data-area-picker data-required="' . ($required ? '1' : '0') . '">'
        . '<h3>' . ($bn ? 'বিভাগ, জেলা, উপজেলা, ইউনিয়ন' : 'Division, district, upazila, union') . '</h3>'
        . '<p class="mut small">' . ($bn ? 'বিভাগ, জেলা, উপজেলা, তারপর ইউনিয়ন বেছে নিন।' : 'Choose division, district, upazila, then union.') . '</p>'
        . '<div class="field" style="margin-top:14px"><label for="' . $id . '-search">' . ($bn ? 'ইউনিয়ন খুঁজুন' : 'Search unions') . '</label>'
        . '<input id="' . $id . '-search" type="search" data-union-search placeholder="' . ($bn ? 'ইউনিয়নের নাম লিখুন' : 'Type a union name') . '" autocomplete="off">'
        . '<ul class="search-results" data-search-results hidden></ul></div>'
        . '<div class="picker-grid">'
        . '<div class="field"><label for="' . $id . '-division">' . t('division') . '</label>'
        . '<select id="' . $id . '-division" data-level="division">' . $options . '</select></div>'
        . '<div class="field"><label for="' . $id . '-district">' . t('district') . '</label>'
        . '<select id="' . $id . '-district" data-level="district" disabled><option value="">' . ($bn ? 'আগে বিভাগ বাছুন' : 'Choose division first') . '</option></select></div>'
        . '<div class="field"><label for="' . $id . '-upazila">' . t('upazila') . '</label>'
        . '<select id="' . $id . '-upazila" data-level="upazila" disabled><option value="">' . ($bn ? 'আগে জেলা বাছুন' : 'Choose district first') . '</option></select></div>'
        . '<div class="field"><label for="' . $id . '-union">' . e($bn ? 'ইউনিয়ন' : $label) . ($required ? ' <span class="req">*</span>' : '') . '</label>'
        . '<select id="' . $id . '-union" data-level="union" disabled><option value="">' . ($bn ? 'আগে উপজেলা বাছুন' : 'Choose upazila first') . '</option></select></div>'
        . '</div>'
        . '<input type="hidden" name="' . e($name) . '" data-area-value value="">'
        . '<div class="chosen" data-area-chosen aria-live="polite"><span class="mut">' . ($bn ? 'কোনো ইউনিয়ন বাছা হয়নি। ওপরে খুঁজুন অথবা ধাপে ধাপে বাছুন।' : 'No union chosen yet. Search above or choose step by step.') . '</span></div>'
        . '</div>';
}
